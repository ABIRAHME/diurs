<?php
declare(strict_types=1);

function notices_slug(string $value): string
{
    $slug = strtolower(trim($value));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim(substr($slug, 0, 180), '-');
}

function notices_sanitize_html(string $html): string
{
    $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'code', 'pre', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'a', 'hr'];
    if (!class_exists(DOMDocument::class)) {
        return nl2br(h(trim(strip_tags($html))), false);
    }
    $document = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $root = $document->getElementsByTagName('div')->item(0);
    if (!$root) return '';
    $clean = static function (DOMNode $node) use (&$clean, $allowed): string {
        if ($node instanceof DOMText) return h($node->nodeValue ?? '');
        if (!$node instanceof DOMElement) {
            $out = '';
            foreach ($node->childNodes as $child) $out .= $clean($child);
            return $out;
        }
        $tag = strtolower($node->tagName);
        if (!in_array($tag, $allowed, true)) {
            $out = '';
            foreach ($node->childNodes as $child) $out .= $clean($child);
            return $out;
        }
        $attributes = '';
        if ($tag === 'a') {
            $href = trim($node->getAttribute('href'));
            if (preg_match('~^(https?://|mailto:|/)~i', $href)) {
                $attributes = ' href="' . h($href) . '" rel="noopener noreferrer"';
            }
        }
        if (in_array($tag, ['br', 'hr'], true)) return '<' . $tag . '>';
        $out = '';
        foreach ($node->childNodes as $child) $out .= $clean($child);
        return '<' . $tag . $attributes . '>' . $out . '</' . $tag . '>';
    };
    $output = '';
    foreach ($root->childNodes as $child) $output .= $clean($child);
    return trim($output);
}

function notices_admin_shell(string $content, string $title, array $user): never
{
    $noticesActive = true;
    require DIURS_ROOT . '/views/auth/forms-layout.php';
    exit;
}

function notices_flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) { $_SESSION['_notice_flash'][$key] = $message; return null; }
    $value = $_SESSION['_notice_flash'][$key] ?? null;
    unset($_SESSION['_notice_flash'][$key]);
    return is_string($value) ? $value : null;
}

function notices_form_choices(PDO $pdo): array
{
    return $pdo->query("SELECT id, title, slug FROM forms WHERE status='published' ORDER BY title")->fetchAll();
}

function notices_render_editor(array $notice, array $forms, array $user, ?string $error = null): never
{
    $notice['content_html'] = notices_sanitize_html((string) ($notice['content_html'] ?? ''));
    ob_start();
    require DIURS_ROOT . '/views/auth/notices-editor.php';
    notices_admin_shell((string) ob_get_clean(), empty($notice['id']) ? 'Create notice' : 'Edit notice', $user);
}

function handle_notices_request(string $path, string $method): bool
{
    if (!str_starts_with($path, '/admin/notices')) return false;
    $user = require_role(['super_admin', 'general_admin']);
    $pdo = db();

    if ($path === '/admin/notices' && $method === 'GET') {
        $notices = $pdo->query("SELECT n.*, f.title AS form_title FROM notices n LEFT JOIN forms f ON f.id=n.form_id ORDER BY n.updated_at DESC")->fetchAll();
        $success = notices_flash('success');
        $error = notices_flash('error');
        ob_start(); require DIURS_ROOT . '/views/auth/notices-list.php';
        notices_admin_shell((string) ob_get_clean(), 'Notices', $user);
    }
    if ($path === '/admin/notices/create' && $method === 'GET') {
        $notice = ['id' => 0, 'title' => '', 'slug' => '', 'content_html' => '', 'button_label' => '', 'button_url' => '', 'form_id' => null, 'status' => 'draft'];
        notices_render_editor($notice, notices_form_choices($pdo), $user);
    }
    if ($path === '/admin/notices/create' && $method === 'POST') {
        verify_csrf();
        $notice = $_POST + ['id' => 0, 'status' => 'draft'];
        $notice['id'] = 0;
        return notices_save($pdo, $notice, $user, true);
    }
    if (preg_match('~^/admin/notices/(\d+)(?:/(edit|publish|unpublish|delete))?$~', $path, $match)) {
        $id = (int) $match[1];
        $action = $match[2] ?? '';
        $query = $pdo->prepare('SELECT * FROM notices WHERE id=:id');
        $query->execute(['id' => $id]);
        $notice = $query->fetch();
        if (!$notice) { http_response_code(404); exit('Notice not found.'); }
        if ($action === 'edit' && $method === 'GET') notices_render_editor($notice, notices_form_choices($pdo), $user);
        if ($action === '' && $method === 'POST') {
            verify_csrf();
            $notice = array_merge($notice, $_POST);
            $notice['id'] = $id;
            return notices_save($pdo, $notice, $user, false);
        }
        if (in_array($action, ['publish', 'unpublish', 'delete'], true) && $method === 'POST') {
            verify_csrf();
            if ($action === 'delete') {
                $pdo->prepare('DELETE FROM notices WHERE id=:id')->execute(['id' => $id]);
                notices_flash('success', 'Notice deleted.');
            } elseif ($action === 'publish') {
                $pdo->prepare("UPDATE notices SET status='published', published_at=COALESCE(published_at, UTC_TIMESTAMP()) WHERE id=:id")->execute(['id' => $id]);
                notices_flash('success', 'Notice published on the homepage.');
            } else {
                $pdo->prepare("UPDATE notices SET status='unpublished' WHERE id=:id")->execute(['id' => $id]);
                notices_flash('success', 'Notice unpublished.');
            }
            redirect_to('/admin/notices');
        }
    }
    http_response_code(404);
    exit('Notice page not found.');
}

function notices_save(PDO $pdo, array $notice, array $user, bool $create): never
{
    $title = trim((string) ($notice['title'] ?? ''));
    $slug = notices_slug((string) (($notice['slug'] ?? '') !== '' ? $notice['slug'] : $title));
    $content = notices_sanitize_html((string) ($notice['content_html'] ?? ''));
    $buttonLabel = mb_substr(trim((string) ($notice['button_label'] ?? '')), 0, 80);
    $buttonUrl = trim((string) ($notice['button_url'] ?? ''));
    $formId = (int) ($notice['form_id'] ?? 0);
    $status = in_array(($notice['intent'] ?? ''), ['draft', 'published'], true) ? (string) $notice['intent'] : 'draft';
    if (!$create && !isset($notice['intent'])) $status = (string) $notice['status'];
    try {
        if ($title === '' || mb_strlen($title) > 180) throw new InvalidArgumentException('Add a headline of up to 180 characters.');
        if ($slug === '') throw new InvalidArgumentException('Enter a valid public URL slug.');
        if (trim(strip_tags($content)) === '') throw new InvalidArgumentException('Add notice details before saving.');
        if ($formId > 0) {
            $form = $pdo->prepare("SELECT id FROM forms WHERE id=:id AND status='published'"); $form->execute(['id' => $formId]);
            if (!$form->fetchColumn()) throw new InvalidArgumentException('Choose an existing published form.');
            if ($buttonLabel === '') throw new InvalidArgumentException('Enter a label for the form button.');
            $buttonUrl = '';
        } elseif ($buttonUrl !== '') {
            if (!preg_match('~^https?://~i', $buttonUrl) || filter_var($buttonUrl, FILTER_VALIDATE_URL) === false) throw new InvalidArgumentException('Enter a complete https:// or http:// button link.');
            if ($buttonLabel === '') throw new InvalidArgumentException('Enter a label for the action button.');
        } else {
            $buttonLabel = '';
        }
        $duplicate = $pdo->prepare('SELECT id FROM notices WHERE slug=:slug AND id<>:id');
        $duplicate->execute(['slug' => $slug, 'id' => (int) ($notice['id'] ?? 0)]);
        if ($duplicate->fetchColumn()) throw new InvalidArgumentException('That notice URL is already in use.');
        if ($create) {
            $pdo->prepare('INSERT INTO notices (title, slug, content_html, button_label, button_url, form_id, status, created_by, published_at) VALUES (:title,:slug,:content,:label,:url,:form,:status,:user,IF(:status_published="published",UTC_TIMESTAMP(),NULL))')->execute(['title'=>$title,'slug'=>$slug,'content'=>$content,'label'=>$buttonLabel ?: null,'url'=>$buttonUrl ?: null,'form'=>$formId ?: null,'status'=>$status,'user'=>$user['id'],'status_published'=>$status]);
            $id = (int) $pdo->lastInsertId();
        } else {
            $id = (int) $notice['id'];
            $pdo->prepare('UPDATE notices SET title=:title,slug=:slug,content_html=:content,button_label=:label,button_url=:url,form_id=:form,status=:status,published_at=IF(:status_published="published",COALESCE(published_at,UTC_TIMESTAMP()),published_at) WHERE id=:id')->execute(['title'=>$title,'slug'=>$slug,'content'=>$content,'label'=>$buttonLabel ?: null,'url'=>$buttonUrl ?: null,'form'=>$formId ?: null,'status'=>$status,'status_published'=>$status,'id'=>$id]);
        }
        notices_flash('success', $status === 'published' ? 'Notice saved and published.' : 'Notice saved as a draft.');
        redirect_to('/admin/notices/' . $id . '/edit');
    } catch (Throwable $exception) {
        if (!$exception instanceof InvalidArgumentException) error_log('Notice save failed: ' . $exception->getMessage());
        $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'We could not save this notice. Check the URL slug and try again.';
        $notice['title'] = $title; $notice['slug'] = $slug; $notice['content_html'] = (string) ($notice['content_html'] ?? '');
        $notice['button_label'] = $buttonLabel; $notice['button_url'] = $buttonUrl; $notice['form_id'] = $formId ?: null; $notice['status'] = $status;
        notices_render_editor($notice, notices_form_choices($pdo), $user, $error);
    }
}
