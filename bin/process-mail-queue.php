<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/bootstrap.php';
require_once DIURS_ROOT . '/app/Controllers/AuthController.php';
require_once DIURS_ROOT . '/app/Helpers/mail-manager.php';

function mail_worker_health(PDO $pdo, ?string $error): void
{
    mail_query($pdo, 'INSERT INTO mail_worker_health (id,checked_at,last_error) VALUES (1,UTC_TIMESTAMP(),?)
        ON DUPLICATE KEY UPDATE checked_at=UTC_TIMESTAMP(),last_error=?', [$error,$error]);
}

function mail_worker_run(PDO $pdo): void
{
    $hourly = max(1, min(10000, (int) env_value('MAIL_QUEUE_HOURLY_LIMIT', '40')));
    $perRun = max(1, min(100, (int) env_value('MAIL_QUEUE_PER_RUN', '3')));
    $interval = max(0, min(30, (int) env_value('MAIL_QUEUE_INTERVAL_SECONDS', '2')));
    $started = microtime(true);

    // Only a worker holding the database lock can leave a row in "sending".
    // A prior process may have died after SMTP accepted it, so do not resend automatically.
    mail_query($pdo, "UPDATE mail_deliveries SET status='uncertain',
        last_error='Worker stopped before recording the SMTP result.' WHERE status='sending'");
    mail_query($pdo, 'DELETE FROM mail_send_attempts WHERE attempted_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY) LIMIT 10000');
    $used = (int) mail_query($pdo, 'SELECT COUNT(*) FROM mail_send_attempts
        WHERE attempted_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR)')->fetchColumn();
    mail_worker_health($pdo, null);
    $mailer = null;
    for ($i = 0; $i < $perRun && $used < $hourly && microtime(true) - $started < 45; $i++) {
        $row = mail_query($pdo, "SELECT d.*, c.subject,c.body_html,c.source,c.source_id,c.field_id
            FROM mail_deliveries d JOIN mail_campaigns c ON c.id=d.campaign_id
            WHERE d.status IN ('queued','retry') AND d.available_at<=UTC_TIMESTAMP()
            ORDER BY d.available_at,d.id LIMIT 1")->fetch();
        if (!$row) {
            break;
        }
        $id = (int) $row['id'];
        [$sql,$args] = mail_audience($row['source'], (int) $row['source_id'], (int) $row['field_id']);
        $current = mail_query($pdo, "SELECT a.* FROM ($sql) a WHERE a.id=?", [...$args,$row['recipient_id']])->fetch();
        if (!$current || mail_recipient_problem($current) !== '' || mail_address($current['email']) !== $row['email']) {
            mail_query($pdo, "UPDATE mail_deliveries SET status='failed',
                last_error='The source address changed or is no longer eligible.' WHERE id=?", [$id]);
            continue;
        }

        if ($mailer === null) {
            if (!env_value('MAIL_HOST') || !env_value('MAIL_USERNAME') || !env_value('MAIL_PASSWORD') || !env_value('MAIL_FROM_ADDRESS')) {
                throw new RuntimeException('SMTP configuration is incomplete.');
            }
            $mailer = auth_mailer();
            $mailer->Timeout = 8;
            $mailer->SMTPKeepAlive = true;
            $smtp = new class extends PHPMailer\PHPMailer\SMTP {
                public string $failedCommand = '';
                public int $failedCode = 0;
                public bool $accepted = false;

                protected function sendCommand($command, $commandstring, $expect)
                {
                    $success = parent::sendCommand($command, $commandstring, $expect);
                    if ($command === 'DATA END' && $success) {
                        $this->accepted = true;
                    }
                    if (!$success && !in_array($command, ['RSET','QUIT'], true)) {
                        $this->failedCommand = $command;
                        $this->failedCode = (int) ($this->getError()['smtp_code'] ?? 0);
                    }
                    return $success;
                }
            };
            $smtp->Timelimit = 8;
            $mailer->setSMTPInstance($smtp);
            $mailer->isHTML(true);
            $replyTo = env_value('MAIL_QUEUE_REPLY_TO');
            if ($replyTo !== null) {
                if (mail_address($replyTo) === null) {
                    throw new RuntimeException('MAIL_QUEUE_REPLY_TO is not a valid email address.');
                }
                $mailer->addReplyTo($replyTo);
            }
        }

        if (!$mailer->smtpConnect()) {
            throw new RuntimeException('SMTP connection or authentication failed.');
        }

        $mailer->clearAllRecipients();
        $mailer->addAddress($row['email'], $row['recipient_name']);
        $mailer->Subject = $row['subject'];
        $mailer->Body = $row['body_html'];
        $mailer->AltBody = trim(html_entity_decode(strip_tags(preg_replace(
            '~<br\s*/?>|</(?:p|div|li|h[23]|blockquote)>~i', "\n", $row['body_html']
        )), ENT_QUOTES, 'UTF-8'));
        $mailer->MessageID = '<diurs-mail-' . hash('sha256', $row['batch_token'] . ':' . $id) . '@'
            . substr(strrchr($mailer->From, '@'), 1) . '>';
        $smtp->accepted = false;
        $smtp->failedCommand = '';
        $smtp->failedCode = 0;

        $pdo->beginTransaction();
        try {
            mail_query($pdo, "UPDATE mail_deliveries SET status='sending', attempts=attempts+1,
                attempted_at=UTC_TIMESTAMP() WHERE id=?", [$id]);
            mail_query($pdo, 'INSERT INTO mail_send_attempts (delivery_id,attempted_at) VALUES (?,UTC_TIMESTAMP())', [$id]);
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        $used++;
        $delay = 0;
        $pause = false;
        $reason = null;
        try {
            $mailer->send();
            $status = 'sent';
        } catch (PHPMailer\PHPMailer\Exception $error) {
            $code = $smtp->failedCode;
            $command = $smtp->failedCommand;
            $pause = $code === 421 || !in_array($command, ['RCPT TO','DATA','DATA END'], true);
            if ($smtp->accepted) {
                $status = 'sent';
            } elseif ($command === 'DATA END' && ($code < 400 || $code >= 600)) {
                $status = 'uncertain';
                $reason = 'SMTP acceptance could not be confirmed after transferring the message.';
                $pause = true;
            } else {
                $retryable = $code === 0 || ($code >= 400 && $code < 500);
                $status = $retryable && (int) $row['attempts'] < 3 ? 'retry' : 'failed';
                $delay = $status === 'retry' ? 300 * (3 ** (int) $row['attempts']) : 0;
                $reason = $code ? 'SMTP returned ' . $code . '.' : 'SMTP connection or message preparation failed.';
            }
            $mailer->smtpClose();
        }
        mail_query($pdo, "UPDATE mail_deliveries SET status=?,last_error=?,
            available_at=TIMESTAMPADD(SECOND,?,UTC_TIMESTAMP()),
            sent_at=CASE WHEN ?='sent' THEN UTC_TIMESTAMP() ELSE NULL END WHERE id=?",
            [$status,$reason,$delay,$status,$id]);
        if ($pause) {
            mail_worker_health($pdo, $reason);
            break;
        }
        if ($interval > 0 && $i + 1 < $perRun && $used < $hourly && microtime(true) - $started + $interval < 45) {
            sleep($interval);
        }
    }
    $mailer?->smtpClose();
}

try {
    $pdo = db();
    $lock = 'diurs.mail.' . substr(hash('sha256', (string) $pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 32);
    if ((int) mail_query($pdo, 'SELECT GET_LOCK(?,0)', [$lock])->fetchColumn() !== 1) {
        exit;
    }
    try {
        mail_worker_run($pdo);
    } catch (Throwable $error) {
        mail_worker_health($pdo, 'Queue processing stopped. Check the server log and SMTP configuration.');
        throw $error;
    } finally {
        mail_query($pdo, 'SELECT RELEASE_LOCK(?)', [$lock]);
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'DIURS mail worker: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
