<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function auth_render(string $page, array $data = []): never
{
    header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; script-src 'self'");
    extract($data, EXTR_SKIP);
    require DIURS_ROOT . '/views/auth/' . $page . '.php';
    exit;
}

function auth_flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function auth_mailer(): PHPMailer
{
    $autoload = DIURS_ROOT . '/storage/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Composer dependencies have not been installed.');
    }
    require_once $autoload;
    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = env_value('MAIL_HOST', '');
    $mailer->SMTPAuth = true;
    $mailer->Username = env_value('MAIL_USERNAME', '');
    $mailer->Password = env_value('MAIL_PASSWORD', '');
    $mailer->Port = (int) env_value('MAIL_PORT', '587');
    $encryption = strtolower((string) env_value('MAIL_ENCRYPTION', 'tls'));
    if ($encryption === 'ssl') {
        $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } else {
        $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    }
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->setFrom(env_value('MAIL_FROM_ADDRESS', 'no-reply@example.com'), env_value('MAIL_FROM_NAME', 'DIU Research Society'));
    return $mailer;
}

function send_verification_email(string $email, string $name, string $token): bool
{
    try {
        $mailer = auth_mailer();
        $verifyUrl = rtrim(env_value('APP_URL', 'http://localhost:8080/diurs'), '/') . '/verify-email?token=' . rawurlencode($token);
        $mailer->addAddress($email, $name);
        $mailer->isHTML(true);
        $mailer->Subject = 'Verify your DIURS account';
        $safeName = h($name);
        $safeUrl = h($verifyUrl);
        $mailer->Body = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#172033"><h2>Verify your DIURS account</h2><p>Hello ' . $safeName . ',</p><p>Confirm your email address to activate your DIU Research Society account.</p><p><a style="display:inline-block;background:#0b5cad;color:#fff;padding:13px 20px;border-radius:8px;text-decoration:none" href="' . $safeUrl . '">Verify email address</a></p><p>This link expires in 24 hours and can only be used once.</p><p>If you did not create this account, you can ignore this email.</p></div>';
        $mailer->AltBody = "Hello {$name}, verify your DIURS account using this link: {$verifyUrl}\nThe link expires in 24 hours.";
        return $mailer->send();
    } catch (Throwable $exception) {
        error_log('DIURS verification email failed: ' . $exception->getMessage());
        return false;
    }
}

function send_password_reset_email(string $email, string $name, string $token): bool
{
    try {
        $mailer = auth_mailer();
        $resetUrl = rtrim(env_value('APP_URL', 'http://localhost:8080/diurs'), '/') . '/reset-password?token=' . rawurlencode($token);
        $mailer->addAddress($email, $name);
        $mailer->isHTML(true);
        $mailer->Subject = 'Reset your DIURS password';
        $safeName = h($name);
        $safeUrl = h($resetUrl);
        $mailer->Body = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#172033"><h2>Reset your DIURS password</h2><p>Hello ' . $safeName . ',</p><p>We received a request to reset the password for your DIU Research Society account.</p><p><a style="display:inline-block;background:#0b5cad;color:#fff;padding:13px 20px;border-radius:8px;text-decoration:none" href="' . $safeUrl . '">Choose a new password</a></p><p>This link expires in 30 minutes and can only be used once. If you did not request this change, ignore this email; your password will stay the same.</p></div>';
        $mailer->AltBody = "Hello {$name}, reset your DIURS password using this link: {$resetUrl}\nThe link expires in 30 minutes.";
        return $mailer->send();
    } catch (Throwable $exception) {
        error_log('DIURS password reset email failed: ' . $exception->getMessage());
        return false;
    }
}

function create_verification_token(PDO $pdo, int $userId): string
{
    $rawToken = bin2hex(random_bytes(32));
    $statement = $pdo->prepare('INSERT INTO email_verification_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR)) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), created_at = UTC_TIMESTAMP()');
    $statement->execute(['user_id' => $userId, 'token_hash' => hash('sha256', $rawToken)]);
    return $rawToken;
}

function create_password_reset_token(PDO $pdo, int $userId): string
{
    $rawToken = bin2hex(random_bytes(32));
    $statement = $pdo->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE)) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), created_at = UTC_TIMESTAMP()');
    $statement->execute(['user_id' => $userId, 'token_hash' => hash('sha256', $rawToken)]);
    return $rawToken;
}

function auth_login_limits(PDO $pdo, string $email): bool
{
    $emailHash = hash('sha256', strtolower(trim($email)));
    $ipHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $statement = $pdo->prepare('SELECT SUM(email_hash = :email_hash) AS email_count, SUM(ip_hash = :ip_hash) AS ip_count FROM auth_login_attempts WHERE attempted_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)');
    $statement->execute(['email_hash' => $emailHash, 'ip_hash' => $ipHash]);
    $counts = $statement->fetch() ?: [];
    $pdo->prepare('INSERT INTO auth_login_attempts (email_hash, ip_hash) VALUES (:email_hash, :ip_hash)')->execute(['email_hash' => $emailHash, 'ip_hash' => $ipHash]);
    $allowed = (int) ($counts['email_count'] ?? 0) < 8 && (int) ($counts['ip_count'] ?? 0) < 120;
    if (random_int(1, 100) === 1) {
        $pdo->exec('DELETE FROM auth_login_attempts WHERE attempted_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)');
    }
    return $allowed;
}

function auth_signup_limit(PDO $pdo, string $email): bool
{
    $emailHash = hash('sha256', strtolower(trim($email)));
    $ipHash = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $statement = $pdo->prepare('SELECT COUNT(*) FROM auth_login_attempts WHERE ip_hash = :ip_hash AND attempted_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 15 MINUTE)');
    $statement->execute(['ip_hash' => $ipHash]);
    $allowed = (int) $statement->fetchColumn() < 60;
    $pdo->prepare('INSERT INTO auth_login_attempts (email_hash, ip_hash) VALUES (:email_hash, :ip_hash)')->execute(['email_hash' => $emailHash, 'ip_hash' => $ipHash]);
    if (random_int(1, 100) === 1) {
        $pdo->exec('DELETE FROM auth_login_attempts WHERE attempted_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)');
    }
    return $allowed;
}

function handle_auth_request(string $path, string $method): bool
{
    if (!in_array($path, ['/login', '/signup', '/verify-email', '/resend-verification', '/forgot-password', '/reset-password', '/logout', '/admin'], true)) {
        return false;
    }

    if ($path === '/login') {
        if (is_authenticated()) {
            redirect_to('/admin');
        }
        $errors = [];
        $email = '';
        if ($method === 'POST') {
            verify_csrf();
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) > 4096) {
                $errors[] = 'The email or password is incorrect.';
            } else {
                $pdo = db();
                $allowed = auth_login_limits($pdo, $email);
                if ($allowed) {
                    $statement = $pdo->prepare('SELECT id, full_name, email, password_hash, role, email_verified_at, is_active, session_version FROM users WHERE email = :email LIMIT 1');
                    $statement->execute(['email' => $email]);
                    $user = $statement->fetch();
                } else {
                    $user = false;
                }
                static $dummyPasswordHash = null;
                $dummyPasswordHash ??= password_hash('DIURS-invalid-login-dummy-password', PASSWORD_DEFAULT);
                $passwordValid = password_verify($password, is_array($user) ? $user['password_hash'] : $dummyPasswordHash);
                if (is_array($user) && $passwordValid && (bool) $user['is_active']) {
                    if ($user['email_verified_at'] === null) {
                        $errors[] = 'The email or password is incorrect, or the email address has not been verified.';
                    } else {
                        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                            $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user['id']]);
                        }
                        session_regenerate_id(true);
                        $_SESSION['user'] = ['id' => (int) $user['id'], 'full_name' => $user['full_name'], 'email' => $user['email'], 'role' => $user['role'], 'session_version' => (int) $user['session_version']];
                        unset($_SESSION['_csrf']);
                        redirect_to('/admin');
                    }
                } else {
                    $errors[] = 'The email or password is incorrect, or the email address has not been verified.';
                }
            }
        }
        auth_render('login', ['errors' => $errors, 'email' => $email, 'notice' => auth_flash('notice')]);
    }

    if ($path === '/signup') {
        if (is_authenticated()) {
            redirect_to('/admin');
        }
        $errors = [];
        $fullName = '';
        $email = '';
        if ($method === 'POST') {
            verify_csrf();
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $confirmPassword = (string) ($_POST['password_confirmation'] ?? '');
            if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120 || preg_match('/[\x00-\x1F\x7F]/u', $fullName)) {
                $errors[] = 'Enter a name between 2 and 120 characters.';
            }
            if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email address.';
            }
            if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
                $errors[] = 'Use 8–72 characters with an uppercase letter, lowercase letter, and number.';
            }
            if (!hash_equals($password, $confirmPassword)) {
                $errors[] = 'The passwords do not match.';
            }
            if ($errors === []) {
                $pdo = db();
                if (!auth_signup_limit($pdo, $email)) {
                    $errors[] = 'Too many signup attempts. Please try again in a little while.';
                    auth_render('signup', ['errors' => $errors, 'fullName' => $fullName, 'email' => $email]);
                }
                try {
                    $statement = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (:full_name, :email, :password_hash, \'member\')');
                    $statement->execute(['full_name' => $fullName, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
                    $userId = (int) $pdo->lastInsertId();
                    $token = create_verification_token($pdo, $userId);
                    if (send_verification_email($email, $fullName, $token)) {
                        auth_render('signup-success', ['email' => $email]);
                    }
                    error_log('DIURS account created but verification email could not be sent for user id ' . $userId);
                    $errors[] = 'Your account was created, but we could not send the verification email. Please ask an administrator to check the SMTP settings.';
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000') {
                        $errors[] = 'We could not create an account with those details. If you already registered, check your inbox for a verification email.';
                    } else {
                        throw $exception;
                    }
                }
            }
        }
        auth_render('signup', ['errors' => $errors, 'fullName' => $fullName, 'email' => $email]);
    }

    if ($path === '/verify-email') {
        $token = (string) ($method === 'POST' ? ($_POST['token'] ?? '') : ($_GET['token'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            auth_render('verify-result', ['success' => false]);
        }
        if ($method !== 'POST') {
            auth_render('verify-confirm', ['token' => $token]);
        }
        verify_csrf();
        $pdo = db();
        $pdo->beginTransaction();
        $statement = $pdo->prepare('SELECT user_id FROM email_verification_tokens WHERE token_hash = :token_hash AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $verification = $statement->fetch();
        if ($verification) {
            $pdo->prepare('UPDATE users SET email_verified_at = UTC_TIMESTAMP() WHERE id = :id AND email_verified_at IS NULL')->execute(['id' => $verification['user_id']]);
            $pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = :id')->execute(['id' => $verification['user_id']]);
        }
        $pdo->commit();
        auth_render('verify-result', ['success' => (bool) $verification]);
    }

    if ($path === '/resend-verification') {
        $notice = null;
        if ($method === 'POST') {
            verify_csrf();
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
                $pdo = db();
                if (auth_signup_limit($pdo, $email)) {
                    $statement = $pdo->prepare('SELECT id, full_name, email FROM users WHERE email = :email AND email_verified_at IS NULL AND is_active = 1 LIMIT 1');
                    $statement->execute(['email' => $email]);
                    $user = $statement->fetch();
                    if (is_array($user)) {
                        $token = create_verification_token($pdo, (int) $user['id']);
                        send_verification_email($user['email'], $user['full_name'], $token);
                    }
                }
            }
            $notice = 'If an unverified account exists for that email, a new verification link will arrive shortly.';
        }
        auth_render('resend-verification', ['notice' => $notice]);
    }

    if ($path === '/forgot-password') {
        $notice = null;
        if ($method === 'POST') {
            verify_csrf();
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
                $pdo = db();
                if (auth_signup_limit($pdo, $email)) {
                    $statement = $pdo->prepare('SELECT id, full_name, email FROM users WHERE email = :email AND email_verified_at IS NOT NULL AND is_active = 1 LIMIT 1');
                    $statement->execute(['email' => $email]);
                    $user = $statement->fetch();
                    if (is_array($user)) {
                        $token = create_password_reset_token($pdo, (int) $user['id']);
                        send_password_reset_email($user['email'], $user['full_name'], $token);
                    }
                }
            }
            $notice = 'If a verified account exists for that email, a password reset link will arrive shortly.';
        }
        auth_render('forgot-password', ['notice' => $notice]);
    }

    if ($path === '/reset-password') {
        $token = (string) ($method === 'POST' ? ($_POST['token'] ?? '') : ($_GET['token'] ?? ''));
        $errors = [];
        if ($method === 'POST') {
            verify_csrf();
            $password = (string) ($_POST['password'] ?? '');
            $confirmation = (string) ($_POST['password_confirmation'] ?? '');
            if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
                $errors[] = 'This reset link is invalid or has expired. Request a new one.';
            }
            if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
                $errors[] = 'Use 8–72 characters with an uppercase letter, lowercase letter, and number.';
            }
            if (!hash_equals($password, $confirmation)) {
                $errors[] = 'The passwords do not match.';
            }
            if ($errors === []) {
                $pdo = db();
                $pdo->beginTransaction();
                $statement = $pdo->prepare('SELECT user_id FROM password_reset_tokens WHERE token_hash = :token_hash AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
                $statement->execute(['token_hash' => hash('sha256', $token)]);
                $reset = $statement->fetch();
                if ($reset) {
                    $update = $pdo->prepare('UPDATE users SET password_hash = :password_hash, session_version = session_version + 1 WHERE id = :id AND is_active = 1 AND email_verified_at IS NOT NULL');
                    $update->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $reset['user_id']]);
                    $updated = $update->rowCount();
                    $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = :id')->execute(['id' => $reset['user_id']]);
                }
                $pdo->commit();
                auth_render('reset-result', ['success' => (bool) $reset && ($updated ?? 0) === 1]);
            }
        }
        auth_render('reset-password', ['token' => $token, 'errors' => $errors]);
    }

    if ($path === '/logout') {
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        verify_csrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $params['path'], 'domain' => $params['domain'], 'secure' => $params['secure'], 'httponly' => $params['httponly'], 'samesite' => 'Lax']);
        }
        session_destroy();
        redirect_to('/login');
    }

    if ($path === '/admin') {
        $user = require_login();
        $newMessageCount = null;
        if (in_array($user['role'], ['super_admin', 'general_admin'], true)) {
            $newMessageCount = (int) db()->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
        }
        auth_render('dashboard', ['user' => $user, 'newMessageCount' => $newMessageCount]);
    }
    return true;
}

