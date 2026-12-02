<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/bootstrap.php';

try {
    $pdo = db();
    if ((int) $pdo->query("SELECT GET_LOCK('diurs_initial_super_admin', 10)")->fetchColumn() !== 1) {
        fwrite(STDERR, "Could not acquire the one-time setup lock. Try again.\n");
        exit(1);
    }
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'")->fetchColumn();
    if ($count > 0) {
        $pdo->query("SELECT RELEASE_LOCK('diurs_initial_super_admin')");
        fwrite(STDERR, "A super admin already exists. This setup command can only be used once.\n");
        exit(1);
    }

    fwrite(STDOUT, "First super admin full name: ");
    $fullName = trim((string) fgets(STDIN));
    fwrite(STDOUT, "Email address: ");
    $email = strtolower(trim((string) fgets(STDIN)));
    fwrite(STDOUT, "Password (8–72 characters, uppercase, lowercase, number): ");
    if (function_exists('shell_exec') && stripos(PHP_OS, 'WIN') !== 0) {
        shell_exec('stty -echo');
    }
    $password = rtrim((string) fgets(STDIN), "\r\n");
    if (function_exists('shell_exec') && stripos(PHP_OS, 'WIN') !== 0) {
        shell_exec('stty echo');
    }
    fwrite(STDOUT, "\n");

    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[a-z]/', $password)
        || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        fwrite(STDERR, "Invalid input. No account was created.\n");
        exit(1);
    }

    $pdo->beginTransaction();
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'")->fetchColumn();
    if ($count > 0) {
        $pdo->rollBack();
        $pdo->query("SELECT RELEASE_LOCK('diurs_initial_super_admin')");
        fwrite(STDERR, "A super admin already exists.\n");
        exit(1);
    }
    $statement = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role, email_verified_at) VALUES (:full_name, :email, :password_hash, 'super_admin', UTC_TIMESTAMP())");
    $statement->execute(['full_name' => $fullName, 'email' => $email, 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
    $pdo->commit();
    $pdo->query("SELECT RELEASE_LOCK('diurs_initial_super_admin')");
    fwrite(STDOUT, "Super admin account created and email marked verified. Sign in at " . rtrim(env_value('APP_URL', 'http://localhost:8080/diurs'), '/') . "/login\n");
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isset($pdo) && $pdo instanceof PDO) {
        try { $pdo->query("SELECT RELEASE_LOCK('diurs_initial_super_admin')"); } catch (Throwable) {}
    }
    fwrite(STDERR, "Setup failed: " . $exception->getMessage() . "\n");
    exit(1);
}
