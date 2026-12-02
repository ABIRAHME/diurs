<?php
declare(strict_types=1);

function students_admin_page(string $view, array $data, array $user, string $title): never
{
    extract($data, EXTR_SKIP);
    ob_start();
    require DIURS_ROOT . '/views/auth/' . $view . '.php';
    $content = (string) ob_get_clean();
    $studentsActive = true;
    require DIURS_ROOT . '/views/auth/forms-layout.php';
    exit;
}

function students_flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash']['students_notice'] = $message;
        return null;
    }
    $value = $_SESSION['_flash']['students_notice'] ?? null;
    unset($_SESSION['_flash']['students_notice']);
    return is_string($value) ? $value : null;
}

function students_form_values(array $source): array
{
    return [
        'full_name' => trim((string) ($source['full_name'] ?? '')),
        'student_id' => trim((string) ($source['student_id'] ?? '')),
        'department_name' => trim((string) ($source['department_name'] ?? '')),
        'email' => strtolower(trim((string) ($source['email'] ?? ''))),
        'is_active' => isset($source['is_active']) && (string) $source['is_active'] === '1' ? 1 : 0,
    ];
}

function students_validate(array $student): array
{
    $errors = [];
    if (mb_strlen($student['full_name']) < 2 || mb_strlen($student['full_name']) > 120 || preg_match('/[\x00-\x1F\x7F]/u', $student['full_name'])) {
        $errors[] = 'Enter a name using 2 to 120 characters.';
    }
    if ($student['student_id'] === '' || mb_strlen($student['student_id']) > 40 || preg_match('/[\x00-\x1F\x7F]/u', $student['student_id'])) {
        $errors[] = 'Enter a student ID using up to 40 characters.';
    }
    if ($student['department_name'] === '' || mb_strlen($student['department_name']) > 120 || preg_match('/[\x00-\x1F\x7F]/u', $student['department_name'])) {
        $errors[] = 'Enter a department using up to 120 characters.';
    }
    if (strlen($student['email']) > 254 || !filter_var($student['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    return $errors;
}

function students_render_editor(array $user, array $student, array $errors = []): never
{
    students_admin_page('students-editor', compact('user', 'student', 'errors'), $user, 'Edit student');
}

function handle_students_request(string $path, string $method): bool
{
    if (!str_starts_with($path, '/admin/students')) {
        return false;
    }
    $user = require_role(['super_admin', 'general_admin']);
    $pdo = db();

    if (preg_match('~^/admin/students/(\d+)/(edit|delete)$~', $path, $match)) {
        $id = (int) $match[1];
        $action = $match[2];
        if ($action === 'edit') {
            $query = $pdo->prepare('SELECT id, full_name, student_id, department_name, email, email_verified_at, is_active, created_at FROM students WHERE id = :id LIMIT 1');
            $query->execute(['id' => $id]);
            $existingStudent = $query->fetch();
            if (!is_array($existingStudent)) { http_response_code(404); exit('Student account not found.'); }
            if ($method === 'GET') students_render_editor($user, $existingStudent);
        }
        if ($action === 'edit' && $method === 'POST') {
            verify_csrf();
            $student = array_merge($existingStudent, students_form_values($_POST));
            $student['id'] = $id;
            $emailChanged = strtolower((string) $existingStudent['email']) !== $student['email'];
            $errors = students_validate($student);
            if ($errors !== []) students_render_editor($user, $student, $errors);
            try {
                $statement = $pdo->prepare('UPDATE students SET full_name = :full_name, student_id = :student_id, department_name = :department_name, email = :email, email_verified_at = CASE WHEN LOWER(email) <> LOWER(:email_check) THEN NULL ELSE email_verified_at END, is_active = :is_active, session_version = session_version + 1 WHERE id = :id');
                $statement->execute([
                    'full_name' => $student['full_name'],
                    'student_id' => $student['student_id'],
                    'department_name' => $student['department_name'],
                    'email' => $student['email'],
                    'email_check' => $student['email'],
                    'is_active' => $student['is_active'],
                    'id' => $id,
                ]);
                if ($statement->rowCount() === 0) {
                    $exists = $pdo->prepare('SELECT 1 FROM students WHERE id = :id');
                    $exists->execute(['id' => $id]);
                    if (!$exists->fetchColumn()) { http_response_code(404); exit('Student account not found.'); }
                }
                if ($emailChanged) {
                    $pdo->prepare('DELETE FROM student_email_verification_tokens WHERE student_id = :id')->execute(['id' => $id]);
                }
                students_flash($emailChanged
                    ? 'Student account updated. The new email must be verified before the student can sign in.'
                    : 'Student account updated.');
                redirect_to('/admin/students');
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    $errors[] = 'That student ID or email address is already in use.';
                    students_render_editor($user, $student, $errors);
                }
                error_log('Student account update failed: ' . $exception->getMessage());
                $errors[] = 'Could not update this account. Please try again.';
                students_render_editor($user, $student, $errors);
            }
        }
        if ($action === 'delete' && $method === 'POST') {
            verify_csrf();
            $statement = $pdo->prepare('DELETE FROM students WHERE id = :id');
            $statement->execute(['id' => $id]);
            students_flash($statement->rowCount() ? 'Student account deleted.' : 'Student account was already removed.');
            redirect_to('/admin/students');
        }
        if (!in_array($method, ['GET', 'POST'], true)) {
            http_response_code(405); header('Allow: GET, POST'); exit;
        }
    }

    if ($path === '/admin/students' && $method === 'GET') {
        $search = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = ' WHERE full_name LIKE :name OR student_id LIKE :sid OR department_name LIKE :department OR email LIKE :email';
            $needle = '%' . $search . '%';
            $params = ['name' => $needle, 'sid' => $needle, 'department' => $needle, 'email' => $needle];
        }
        $count = $pdo->prepare('SELECT COUNT(*) FROM students' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;
        $query = $pdo->prepare('SELECT id, full_name, student_id, department_name, email, email_verified_at, is_active, created_at FROM students' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
        $query->execute($params);
        $students = $query->fetchAll();
        $stats = $pdo->query('SELECT COUNT(*) total, SUM(is_active = 1) active, SUM(email_verified_at IS NOT NULL) verified FROM students')->fetch() ?: ['total' => 0, 'active' => 0, 'verified' => 0];
        students_admin_page('students-list', compact('user', 'students', 'search', 'page', 'pages', 'total', 'stats'), $user, 'Students');
    }
    if ($path === '/admin/students' && $method !== 'GET') {
        http_response_code(405); header('Allow: GET'); exit;
    }
    http_response_code(404);
    exit('Student management page not found.');
}
