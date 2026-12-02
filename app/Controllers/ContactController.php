<?php
declare(strict_types=1);

function render_contact_page(array $errors = [], array $values = [], bool $success = false): never
{
    $contactChallenge = null;
    $_SESSION['_contact_challenges'] = array_filter(
        $_SESSION['_contact_challenges'] ?? [],
        static fn(array $challenge): bool => ($challenge['issued_at'] ?? 0) >= time() - 1800
    );
    if (count($_SESSION['_contact_challenges']) >= 5) {
        array_shift($_SESSION['_contact_challenges']);
    }
    $left = random_int(2, 9);
    $right = random_int(2, 9);
    $contactChallenge = [
        'id' => bin2hex(random_bytes(16)),
        'question' => $left . ' + ' . $right,
    ];
    $_SESSION['_contact_challenges'][$contactChallenge['id']] = [
        'answer' => (string) ($left + $right),
        'issued_at' => time(),
    ];
    $page = 'contact';
    $title = 'Contact Us | DIU Research Society';
    $description = 'Contact the DIU Research Society with a question, idea, or message.';
    $asset = static fn(string $path): string => app_url('/public/assets/' . ltrim($path, '/'));
    $url = static fn(string $path): string => app_url($path);
    $membership = 'https://sites.google.com/diu.edu.bd/diurs/membership';
    $contactErrors = $errors;
    $contactValues = $values;
    $contactSuccess = $success;
    require DIURS_ROOT . '/views/layouts/public.php';
    exit;
}

function contact_message_date(string $value): string
{
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
        ->setTimezone(new DateTimeZone('Asia/Dhaka'))
        ->format('M j, Y · g:i a');
}

function handle_contact_request(string $path, string $method): bool
{
    if ($path === '/contact-us' || $path === '/contact') {
        $errors = [];
        $values = ['full_name' => '', 'email' => '', 'subject' => '', 'message' => ''];
        if ($method === 'POST') {
            verify_csrf();
            $values = [
                'full_name' => trim((string) ($_POST['full_name'] ?? '')),
                'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
                'subject' => trim((string) ($_POST['subject'] ?? '')),
                'message' => trim((string) ($_POST['message'] ?? '')),
            ];
            $honeypot = trim((string) ($_POST['website'] ?? ''));
            if ($honeypot !== '') {
                render_contact_page([], [], true);
            }
            $challengeId = (string) ($_POST['contact_challenge_id'] ?? '');
            $challenge = $_SESSION['_contact_challenges'][$challengeId] ?? null;
            unset($_SESSION['_contact_challenges'][$challengeId]);
            $answer = trim((string) ($_POST['contact_challenge_answer'] ?? ''));
            $elapsed = is_array($challenge) ? time() - (int) $challenge['issued_at'] : 0;
            if (!is_array($challenge) || $elapsed < 3 || $elapsed > 1800
                || !hash_equals((string) $challenge['answer'], $answer)) {
                $errors[] = 'Complete the quick anti-spam check and submit the form again.';
            }
            if (mb_strlen($values['full_name']) < 2 || mb_strlen($values['full_name']) > 120 || preg_match('/[\x00-\x1F\x7F]/u', $values['full_name'])) {
                $errors[] = 'Enter your name using 2 to 120 characters.';
            }
            if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email address.';
            }
            if ($values['subject'] === '' || mb_strlen($values['subject']) > 150 || preg_match('/[\x00-\x1F\x7F]/u', $values['subject'])) {
                $errors[] = 'Enter a subject using up to 150 characters.';
            }
            if (mb_strlen($values['message']) < 10 || mb_strlen($values['message']) > 5000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $values['message'])) {
                $errors[] = 'Write a message between 10 and 5,000 characters.';
            }
            if ($errors === []) {
                $pdo = db();
                $ipHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
                $limit = $pdo->prepare('SELECT COUNT(*) FROM contact_messages WHERE ip_hash = :ip_hash AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)');
                $limit->execute(['ip_hash' => $ipHash]);
                if ((int) $limit->fetchColumn() >= 5) {
                    $errors[] = 'Please wait a little while before sending another message.';
                } else {
                    $statement = $pdo->prepare('INSERT INTO contact_messages (full_name, email, subject, message, ip_hash, created_at) VALUES (:full_name, :email, :subject, :message, :ip_hash, UTC_TIMESTAMP())');
                    $statement->execute($values + ['ip_hash' => $ipHash]);
                    render_contact_page([], [], true);
                }
            }
        }
        render_contact_page($errors, $values);
    }

    if ($path === '/admin/messages/bulk-action') {
        require_role(['super_admin', 'general_admin']);
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        verify_csrf();
        $action = (string) ($_POST['action'] ?? '');
        $rawIds = $_POST['message_ids'] ?? [];
        if (!in_array($action, ['mark_read', 'delete'], true) || !is_array($rawIds) || $rawIds === [] || count($rawIds) > 100) {
            auth_flash('contact_messages_notice', 'Choose at least one message and a valid action.');
            redirect_to('/admin/messages');
        }
        $ids = [];
        foreach ($rawIds as $rawId) {
            $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || $id === null) {
                auth_flash('contact_messages_notice', 'The selected message list was invalid. No changes were made.');
                redirect_to('/admin/messages');
            }
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique($ids));
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $statement = db()->prepare($action === 'delete'
            ? "DELETE FROM contact_messages WHERE id IN ({$placeholders})"
            : "UPDATE contact_messages SET is_read = 1, read_at = UTC_TIMESTAMP() WHERE id IN ({$placeholders}) AND is_read = 0");
        $statement->execute($ids);
        $affected = $statement->rowCount();
        $notice = $action === 'delete'
            ? number_format($affected) . ' message(s) deleted.'
            : number_format($affected) . ' message(s) marked as read.';
        auth_flash('contact_messages_notice', $notice);
        $page = filter_var($_POST['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
        redirect_to('/admin/messages?page=' . (int) $page);
    }

    if ($path === '/admin/messages/mark-read') {
        require_role(['super_admin', 'general_admin']);
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        verify_csrf();
        $pdo = db();
        if (isset($_POST['mark_all']) && $_POST['mark_all'] === '1') {
            $pdo->exec('UPDATE contact_messages SET is_read = 1, read_at = UTC_TIMESTAMP() WHERE is_read = 0');
        } else {
            $messageId = filter_var($_POST['message_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($messageId === false || $messageId === null) {
                http_response_code(400);
                exit('Invalid message.');
            }
            $statement = $pdo->prepare('UPDATE contact_messages SET is_read = 1, read_at = UTC_TIMESTAMP() WHERE id = :id AND is_read = 0');
            $statement->execute(['id' => $messageId]);
        }
        $returnPage = filter_var($_POST['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
        redirect_to('/admin/messages?page=' . (int) $returnPage);
    }

    if ($path === '/admin/messages') {
        $user = require_role(['super_admin', 'general_admin']);
        $pdo = db();
        $perPage = 20;
        $total = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
        $unreadTotal = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $pageNumber = filter_var($_GET['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['default' => 1, 'min_range' => 1]]);
        $pageNumber = min((int) $pageNumber, $pages);
        $offset = ($pageNumber - 1) * $perPage;
        $statement = $pdo->prepare('SELECT id, full_name, email, subject, message, is_read, created_at FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        auth_render('admin-messages', [
            'user' => $user,
            'messages' => $statement->fetchAll(),
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'total' => $total,
            'unreadTotal' => $unreadTotal,
            'notice' => auth_flash('contact_messages_notice'),
        ]);
    }

    return false;
}

