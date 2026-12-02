<?php
declare(strict_types=1);

function student_current(): ?array
{
    return isset($_SESSION['student']) && is_array($_SESSION['student']) ? $_SESSION['student'] : null;
}

function require_student_login(): array
{
    $student = student_current();
    if ($student === null) {
        redirect_to('/student/login');
    }
    $statement = db()->prepare('SELECT id, full_name, student_id, department_name, email, email_verified_at, is_active, session_version FROM students WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $student['id']]);
    $freshStudent = $statement->fetch();
    if (!is_array($freshStudent) || !(bool) $freshStudent['is_active'] || $freshStudent['email_verified_at'] === null
        || (int) ($student['session_version'] ?? 0) !== (int) $freshStudent['session_version']) {
        unset($_SESSION['student']);
        session_regenerate_id(true);
        redirect_to('/student/login');
    }
    $_SESSION['student'] = [
        'id' => (int) $freshStudent['id'],
        'full_name' => $freshStudent['full_name'],
        'student_id' => $freshStudent['student_id'],
        'department_name' => $freshStudent['department_name'],
        'email' => $freshStudent['email'],
        'session_version' => (int) $freshStudent['session_version'],
    ];
    return $_SESSION['student'];
}

function create_student_verification_token(PDO $pdo, int $studentId): string
{
    $token = bin2hex(random_bytes(32));
    $statement = $pdo->prepare('INSERT INTO student_email_verification_tokens (student_id, token_hash, expires_at) VALUES (:student_id, :token_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR)) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), created_at = UTC_TIMESTAMP()');
    $statement->execute(['student_id' => $studentId, 'token_hash' => hash('sha256', $token)]);
    return $token;
}

function create_student_password_reset_token(PDO $pdo, int $studentId): string
{
    $token = bin2hex(random_bytes(32));
    $statement = $pdo->prepare('INSERT INTO student_password_reset_tokens (student_id, token_hash, expires_at) VALUES (:student_id, :token_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE)) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), created_at = UTC_TIMESTAMP()');
    $statement->execute(['student_id' => $studentId, 'token_hash' => hash('sha256', $token)]);
    return $token;
}

function send_student_auth_email(string $email, string $name, string $token, string $kind): bool
{
    $isReset = $kind === 'reset';
    try {
        $mailer = auth_mailer();
        $route = $isReset ? '/student/reset-password' : '/student/verify-email';
        $url = rtrim(env_value('APP_URL', 'http://localhost:8080/diurs'), '/') . $route . '?token=' . rawurlencode($token);
        $safeName = h($name);
        $safeUrl = h($url);
        $mailer->addAddress($email, $name);
        $mailer->isHTML(true);
        $mailer->Subject = $isReset ? 'Reset your DIURS student password' : 'Verify your DIURS student account';
        if ($isReset) {
            $mailer->Body = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#172033"><h2>Reset your student password</h2><p>Hello ' . $safeName . ',</p><p>We received a request to reset your DIURS student account password.</p><p><a style="display:inline-block;background:#0b5cad;color:#fff;padding:13px 20px;border-radius:8px;text-decoration:none" href="' . $safeUrl . '">Choose a new password</a></p><p>This link expires in 30 minutes and can only be used once. Ignore this email if you did not request the change.</p></div>';
            $mailer->AltBody = "Hello {$name}, reset your DIURS student password using this link: {$url}\nThe link expires in 30 minutes.";
        } else {
            $mailer->Body = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#172033"><h2>Verify your student account</h2><p>Hello ' . $safeName . ',</p><p>Confirm your email address to activate your DIURS student account.</p><p><a style="display:inline-block;background:#0b5cad;color:#fff;padding:13px 20px;border-radius:8px;text-decoration:none" href="' . $safeUrl . '">Verify email address</a></p><p>This link expires in 24 hours and can only be used once. Ignore this email if you did not register.</p></div>';
            $mailer->AltBody = "Hello {$name}, verify your DIURS student account using this link: {$url}\nThe link expires in 24 hours.";
        }
        return $mailer->send();
    } catch (Throwable $exception) {
        error_log('DIURS student ' . ($isReset ? 'password reset' : 'verification') . ' email failed: ' . $exception->getMessage());
        return false;
    }
}

function handle_student_auth_request(string $path, string $method): bool
{
    $routes = [
        '/student/login', '/student/signup', '/student/dashboard', '/student/logout',
        '/student/verify-email', '/student/resend-verification',
        '/student/forgot-password', '/student/reset-password',
    ];
    if (!in_array($path, $routes, true)) {
        return false;
    }

    if ($path === '/student/login') {
        if (student_current() !== null) {
            redirect_to('/student/dashboard');
        }
        $errors = [];
        $email = '';
        if ($method === 'POST') {
            verify_csrf();
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) > 4096) {
                $errors[] = 'The email or password is incorrect, or the email address has not been verified.';
            } else {
                $pdo = db();
                $allowed = auth_login_limits($pdo, $email);
                $statement = $pdo->prepare('SELECT id, full_name, student_id, department_name, email, password_hash, email_verified_at, is_active, session_version FROM students WHERE email = :email LIMIT 1');
                $student = false;
                if ($allowed) {
                    $statement->execute(['email' => $email]);
                    $student = $statement->fetch();
                }
                static $dummyHash = null;
                $dummyHash ??= password_hash('DIURS-student-invalid-login-dummy', PASSWORD_DEFAULT);
                $passwordValid = password_verify($password, is_array($student) ? $student['password_hash'] : $dummyHash);
                if (is_array($student) && $passwordValid && (bool) $student['is_active'] && $student['email_verified_at'] !== null) {
                    if (password_needs_rehash($student['password_hash'], PASSWORD_DEFAULT)) {
                        $pdo->prepare('UPDATE students SET password_hash = :password_hash WHERE id = :id')->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $student['id']]);
                    }
                    session_regenerate_id(true);
                    $_SESSION['student'] = [
                        'id' => (int) $student['id'],
                        'full_name' => $student['full_name'],
                        'student_id' => $student['student_id'],
                        'department_name' => $student['department_name'],
                        'email' => $student['email'],
                        'session_version' => (int) $student['session_version'],
                    ];
                    unset($_SESSION['_csrf']);
                    redirect_to('/student/dashboard');
                }
                $errors[] = 'The email or password is incorrect, or the email address has not been verified.';
            }
        }
        auth_render('student-login', ['errors' => $errors, 'email' => $email]);
    }

    if ($path === '/student/signup') {
        if (student_current() !== null) {
            redirect_to('/student/dashboard');
        }
        $errors = [];
        $fullName = $studentId = $departmentName = $email = '';
        if ($method === 'POST') {
            verify_csrf();
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $studentId = trim((string) ($_POST['student_id'] ?? ''));
            $departmentName = trim((string) ($_POST['department_name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $confirmation = (string) ($_POST['password_confirmation'] ?? '');
            if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120 || preg_match('/[\x00-\x1F\x7F]/u', $fullName)) {
                $errors[] = 'Enter a full name between 2 and 120 characters.';
            }
            if ($studentId === '' || mb_strlen($studentId) > 40 || preg_match('/[\x00-\x1F\x7F]/u', $studentId)) {
                $errors[] = 'Enter a valid student ID (up to 40 characters).';
            }
            if ($departmentName === '' || mb_strlen($departmentName) > 120 || preg_match('/[\x00-\x1F\x7F]/u', $departmentName)) {
                $errors[] = 'Enter a department name (up to 120 characters).';
            }
            if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email address.';
            }
            if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
                $errors[] = 'Use 8–72 characters with an uppercase letter, lowercase letter, and number.';
            }
            if (!hash_equals($password, $confirmation)) {
                $errors[] = 'The passwords do not match.';
            }
            if ($errors === []) {
                $pdo = db();
                if (!auth_signup_limit($pdo, $email)) {
                    $errors[] = 'Too many signup attempts. Please try again in a little while.';
                } else {
                    try {
                        $statement = $pdo->prepare('INSERT INTO students (full_name, student_id, department_name, email, password_hash) VALUES (:full_name, :student_id, :department_name, :email, :password_hash)');
                        $statement->execute([
                            'full_name' => $fullName,
                            'student_id' => $studentId,
                            'department_name' => $departmentName,
                            'email' => $email,
                            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        ]);
                        $id = (int) $pdo->lastInsertId();
                        $token = create_student_verification_token($pdo, $id);
                        if (send_student_auth_email($email, $fullName, $token, 'verify')) {
                            auth_render('student-signup-success', ['email' => $email]);
                        }
                        error_log('DIURS student account created but verification email could not be sent for student id ' . $id);
                        $errors[] = 'Your account was created, but we could not send the verification email. Check the SMTP configuration or request a new link later.';
                    } catch (PDOException $exception) {
                        if ($exception->getCode() === '23000') {
                            $errors[] = 'We could not create an account with those details. If you already registered, check your inbox for a verification email.';
                        } else {
                            throw $exception;
                        }
                    }
                }
            }
        }
        auth_render('student-signup', compact('errors', 'fullName', 'studentId', 'departmentName', 'email'));
    }

    if ($path === '/student/verify-email') {
        $token = (string) ($method === 'POST' ? ($_POST['token'] ?? '') : ($_GET['token'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            auth_render('student-verify-result', ['success' => false]);
        }
        if ($method !== 'POST') {
            auth_render('student-verify-confirm', ['token' => $token]);
        }
        verify_csrf();
        $pdo = db();
        $pdo->beginTransaction();
        $statement = $pdo->prepare('SELECT student_id FROM student_email_verification_tokens WHERE token_hash = :token_hash AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $verification = $statement->fetch();
        if ($verification) {
            $pdo->prepare('UPDATE students SET email_verified_at = UTC_TIMESTAMP() WHERE id = :id AND email_verified_at IS NULL')->execute(['id' => $verification['student_id']]);
            $pdo->prepare('DELETE FROM student_email_verification_tokens WHERE student_id = :id')->execute(['id' => $verification['student_id']]);
        }
        $pdo->commit();
        auth_render('student-verify-result', ['success' => (bool) $verification]);
    }

    if ($path === '/student/resend-verification') {
        $notice = null;
        if ($method === 'POST') {
            verify_csrf();
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
                $pdo = db();
                if (auth_signup_limit($pdo, $email)) {
                    $statement = $pdo->prepare('SELECT id, full_name, email FROM students WHERE email = :email AND email_verified_at IS NULL AND is_active = 1 LIMIT 1');
                    $statement->execute(['email' => $email]);
                    $student = $statement->fetch();
                    if (is_array($student)) {
                        $token = create_student_verification_token($pdo, (int) $student['id']);
                        send_student_auth_email($student['email'], $student['full_name'], $token, 'verify');
                    }
                }
            }
            $notice = 'If an unverified student account exists for that email, a new verification link will arrive shortly.';
        }
        auth_render('student-resend-verification', ['notice' => $notice]);
    }

    if ($path === '/student/forgot-password') {
        $notice = null;
        if ($method === 'POST') {
            verify_csrf();
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
                $pdo = db();
                if (auth_signup_limit($pdo, $email)) {
                    $statement = $pdo->prepare('SELECT id, full_name, email FROM students WHERE email = :email AND email_verified_at IS NOT NULL AND is_active = 1 LIMIT 1');
                    $statement->execute(['email' => $email]);
                    $student = $statement->fetch();
                    if (is_array($student)) {
                        $token = create_student_password_reset_token($pdo, (int) $student['id']);
                        send_student_auth_email($student['email'], $student['full_name'], $token, 'reset');
                    }
                }
            }
            $notice = 'If a verified student account exists for that email, a password reset link will arrive shortly.';
        }
        auth_render('student-forgot-password', ['notice' => $notice]);
    }

    if ($path === '/student/reset-password') {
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
                $statement = $pdo->prepare('SELECT student_id FROM student_password_reset_tokens WHERE token_hash = :token_hash AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
                $statement->execute(['token_hash' => hash('sha256', $token)]);
                $reset = $statement->fetch();
                if ($reset) {
                    $update = $pdo->prepare('UPDATE students SET password_hash = :password_hash, session_version = session_version + 1 WHERE id = :id AND is_active = 1 AND email_verified_at IS NOT NULL');
                    $update->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $reset['student_id']]);
                    $updated = $update->rowCount();
                    $pdo->prepare('DELETE FROM student_password_reset_tokens WHERE student_id = :id')->execute(['id' => $reset['student_id']]);
                }
                $pdo->commit();
                auth_render('student-reset-result', ['success' => (bool) $reset && ($updated ?? 0) === 1]);
            }
        }
        auth_render('student-reset-password', ['token' => $token, 'errors' => $errors]);
    }

    if ($path === '/student/logout') {
        if ($method !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        verify_csrf();
        unset($_SESSION['student']);
        session_regenerate_id(true);
        redirect_to('/student/login');
    }

    if ($path === '/student/dashboard') {
        $student = require_student_login();
        auth_render('student-dashboard', ['student' => $student]);
    }
    return true;
}

