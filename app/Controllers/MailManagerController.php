<?php
declare(strict_types=1);

require_once DIURS_ROOT . '/app/Helpers/mail-manager.php';

function mail_page(PDO $pdo, string $select, string $filter, array $args, string $order): array
{
    $count = (int) mail_query($pdo, "SELECT COUNT(*) $filter", $args)->fetchColumn();
    $pages = max(1, (int) ceil($count / 25));
    $page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
    $offset = ($page - 1) * 25;
    $rows = mail_query($pdo, "SELECT $select $filter ORDER BY $order LIMIT 25 OFFSET $offset", $args)->fetchAll();
    return [$rows, $page, $pages, $count];
}

function mail_queue(PDO $pdo, array $user, ?array $campaign, string $source, int $sourceId, int $fieldId): array
{
    $token = (string) ($_POST['request_token'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/D', $token)) {
        throw new DomainException('Refresh the mail manager and try again.');
    }
    if ($campaign === null) {
        $existing = mail_query($pdo, 'SELECT id FROM mail_campaigns WHERE request_token=? AND created_by=?',
            [$token, $user['id']])->fetchColumn();
        if ($existing) {
            return [(int) $existing, null];
        }
    }

    $mode = (string) ($_POST['mode'] ?? '');
    $ids = [];
    if ($mode === 'selected') {
        $rawIds = json_decode((string) ($_POST['selection'] ?? ''), true);
        if (!is_array($rawIds) || !$rawIds || count($rawIds) > 1000) {
            throw new DomainException('Select between 1 and 1,000 recipients.');
        }
        foreach ($rawIds as $id) {
            if (!is_int($id) || $id < 1) {
                throw new DomainException('The recipient selection is invalid.');
            }
            $ids[$id] = $id;
        }
        $limit = count($ids);
    } elseif ($source !== 'contacts' && in_array($mode, ['50','100','500','1000','all'], true)) {
        $limit = $mode === 'all' ? 1000 : (int) $mode;
    } else {
        throw new DomainException('Choose a valid recipient selection.');
    }

    if ($source === 'contacts' && ($limit !== 1 || $campaign !== null || !isset($ids[$sourceId]))) {
        throw new DomainException('Select a single contact message to reply to.');
    }
    $consent = $source !== 'contacts' && ($_POST['consent'] ?? '') === '1';
    if ($source !== 'contacts' && ($limit > 1 || $campaign !== null) && !$consent) {
        throw new DomainException('Confirm the recipients have agreed to receive this mailing.');
    }

    $label = mail_source($pdo, $source, $sourceId, $fieldId);
    $campaignId = (int) ($campaign['id'] ?? 0);
    if (!$campaignId) {
        $subject = trim((string) ($_POST['subject'] ?? ''));
        if ($subject === '' || !mb_check_encoding($subject, 'UTF-8') || mb_strlen($subject) > 180
            || preg_match('/[\x00-\x1f\x7f]/', $subject)) {
            throw new DomainException('Enter a subject using up to 180 characters.');
        }
        $html = mail_clean_body((string) ($_POST['body'] ?? ''));
        if (!preg_match('/[^\s\p{Z}\x{200B}\x{FEFF}]/u', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'))) {
            throw new DomainException('Write a message before adding it to the queue.');
        }
    }

    $pdo->beginTransaction();
    try {
        if (!$campaignId) {
            mail_query($pdo, 'INSERT INTO mail_campaigns (request_token,source,source_id,field_id,source_label,subject,body_html,created_by,created_at)
                VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP())', [$token,$source,$sourceId,$fieldId,$label,$subject,$html,$user['id']]);
            $campaignId = (int) $pdo->lastInsertId();
        } else {
            mail_query($pdo, 'SELECT id FROM mail_campaigns WHERE id=? FOR UPDATE', [$campaignId])->fetchColumn();
            if (mail_query($pdo, 'SELECT id FROM mail_deliveries WHERE campaign_id=? AND batch_token=? LIMIT 1',
                [$campaignId, $token])->fetchColumn()) {
                $pdo->commit();
                return [$campaignId, null];
            }
        }

        $search = $ids ? '' : mb_substr(trim((string) ($_POST['audience_search'] ?? '')), 0, 150);
        [$filter, $args] = mail_audience_filter($source, $sourceId, $fieldId, $search, $campaignId);
        $recipients = mail_next_recipients($pdo, $filter, $args, $ids, $limit, $source === 'forms');
        if (!$recipients) {
            throw new DomainException('No eligible recipients remain in this selection.');
        }
        $insert = $pdo->prepare('INSERT INTO mail_deliveries
            (campaign_id,batch_token,recipient_id,email,recipient_name,queued_by,consent_confirmed,available_at,created_at)
            VALUES (?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())');
        foreach ($recipients as $email => $row) {
            $insert->execute([$campaignId,$token,$row['id'],$email,$row['name'],$user['id'],(int) $consent]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($campaign === null && $e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) {
            $existing = mail_query($pdo, 'SELECT id FROM mail_campaigns WHERE request_token=? AND created_by=?',
                [$token,$user['id']])->fetchColumn();
            if ($existing) {
                return [(int) $existing, null];
            }
        }
        throw $e;
    }
    return [$campaignId, count($recipients)];
}

function handle_mail_manager(string $path, string $method): bool
{
    if ($path !== '/admin/mail') {
        return false;
    }
    $user = require_role(['super_admin','general_admin']);
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:");
    if (!in_array($method, ['GET','POST'], true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        exit;
    }

    $pdo = db();
    $campaignId = max(0, (int) ($_GET['campaign'] ?? 0));
    $tab = (string) ($_GET['tab'] ?? 'students');
    if (!in_array($tab, ['students','forms','contacts','history'], true)) {
        $tab = 'students';
    }
    $search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 150);
    $formId = max(0, (int) ($_GET['form'] ?? 0));
    $fieldId = max(0, (int) ($_GET['field'] ?? 0));
    $replyId = max(0, (int) ($_GET['reply'] ?? 0));
    $campaign = $reply = $form = $worker = null;
    $fields = $rows = $summary = [];
    $page = $pages = 1;
    $count = 0;
    $status = '';
    $statuses = [
        'queued' => 'Queued', 'sending' => 'Sending', 'retry' => 'Retry scheduled',
        'sent' => 'Accepted by SMTP', 'failed' => 'Failed', 'uncertain' => 'Delivery uncertain',
    ];
    $title = 'Mail management';
    $adminNavActive = 'mail';
    $error = null;
    $notice = auth_flash('mail_queue');
    $source = $tab;
    $sourceId = $source === 'forms' ? $formId : ($source === 'contacts' ? $replyId : 0);
    try {
        mail_query($pdo, 'SELECT id FROM mail_campaigns LIMIT 1');
        if ($campaignId) {
            $campaign = mail_query($pdo, 'SELECT c.*, u.full_name AS author FROM mail_campaigns c
                LEFT JOIN users u ON u.id=c.created_by WHERE c.id=?', [$campaignId])->fetch();
            if (!$campaign) {
                throw new DomainException('This campaign could not be found.');
            }
            $source = $campaign['source'];
            $sourceId = (int) $campaign['source_id'];
            $fieldId = (int) $campaign['field_id'];
            if ($tab !== 'history') {
                $tab = $source;
            }
        }
        if ($tab === 'forms' && $sourceId) {
            $form = mail_query($pdo, 'SELECT id,title FROM forms WHERE id=?', [$sourceId])->fetch();
            if (!$form) {
                throw new DomainException('This form could not be found.');
            }
            $fields = mail_query($pdo, "SELECT id,field_label FROM form_fields
                WHERE form_id=? AND field_type='email' ORDER BY sort_order,id", [$sourceId])->fetchAll();
            if (!$fieldId && count($fields) === 1) {
                $fieldId = (int) $fields[0]['id'];
            }
            if ($fieldId) {
                mail_source($pdo, 'forms', $sourceId, $fieldId);
            }
        }
        if ($tab === 'contacts' && $sourceId) {
            $reply = mail_query($pdo, 'SELECT * FROM contact_messages WHERE id=?', [$sourceId])->fetch();
            if (!$reply) {
                throw new DomainException('This contact message could not be found.');
            }
        }
        if ($method === 'POST') {
            verify_csrf();
            if ($tab === 'history' || ($source === 'forms' && !$fieldId) || ($source === 'contacts' && !$reply)) {
                throw new DomainException('Choose a recipient source before sending.');
            }
            [$queuedCampaign, $queuedCount] = mail_queue($pdo, $user, $campaign, $source, $sourceId, $fieldId);
            auth_flash('mail_queue', $queuedCount === null ? 'This batch is already queued.'
                : number_format($queuedCount) . ' unique eligible recipient(s) queued.');
            header('Content-Type: application/json');
            echo json_encode(['url' => app_url('/admin/mail?tab=history&campaign=' . $queuedCampaign)], JSON_THROW_ON_ERROR);
            exit;
        }

        if ($tab === 'history') {
            $worker = mail_query($pdo, 'SELECT checked_at,last_error,
                checked_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE) AS stale
                FROM mail_worker_health WHERE id=1')->fetch();
        }
        if ($tab === 'history' && $campaign) {
            $summary = mail_query($pdo, 'SELECT status, COUNT(*) AS total FROM mail_deliveries
                WHERE campaign_id=? GROUP BY status', [$campaignId])->fetchAll(PDO::FETCH_KEY_PAIR);
            $filter = "FROM mail_deliveries d WHERE d.campaign_id=? AND LOCATE(?, CONCAT_WS(' ',d.email,d.recipient_name)) > 0";
            $args = [$campaignId, $search];
            $status = (string) ($_GET['status'] ?? '');
            if (isset($statuses[$status])) {
                $filter .= ' AND d.status=?';
                $args[] = $status;
            }
            [$rows,$page,$pages,$count] = mail_page($pdo, 'd.*', $filter, $args, 'd.id DESC');
        } elseif ($tab === 'history') {
            [$rows,$page,$pages,$count] = mail_page($pdo, "c.*, (SELECT COUNT(*) FROM mail_deliveries d WHERE d.campaign_id=c.id) AS total",
                "FROM mail_campaigns c WHERE LOCATE(?, CONCAT_WS(' ',c.subject,c.source_label)) > 0", [$search], 'c.id DESC');
        } elseif ($tab === 'forms' && !$form) {
            [$rows,$page,$pages,$count] = mail_page($pdo, 'id,title,status',
                "FROM forms WHERE LOCATE(?,title)>0", [$search], 'id DESC');
        } elseif (($tab !== 'forms' || $fieldId) && !$reply) {
            [$filter,$args] = mail_audience_filter($source, $sourceId, $fieldId, $search, $campaignId);
            [$rows,$page,$pages,$count] = mail_page($pdo, 'a.*', $filter, $args, 'a.id ' . ($source === 'forms' ? 'ASC' : 'DESC'));
        }
    } catch (DomainException $e) {
        $error = $e->getMessage();
        http_response_code(422);
    } catch (Throwable $e) {
        error_log('Mail manager: ' . $e->getMessage());
        $error = 'Mail management is unavailable. Check the database installation and application logs.';
        http_response_code(503);
    }
    if ($method === 'POST') {
        header('Content-Type: application/json');
        echo json_encode(['error' => $error], JSON_THROW_ON_ERROR);
        exit;
    }

    $requestToken = bin2hex(random_bytes(16));
    ob_start();
    require DIURS_ROOT . '/views/auth/mail-manager.php';
    $content = (string) ob_get_clean();
    require DIURS_ROOT . '/views/auth/forms-layout.php';
    exit;
}
