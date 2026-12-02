<?php
declare(strict_types=1);

$requestUriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (str_ends_with(rtrim($requestUriPath, '/'), '/api/research/summarize')) {
    // Buffer bootstrap notices too, so the JSON handler can discard any stray output.
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ob_start();
}

require_once dirname(__DIR__) . '/config/bootstrap.php';

$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
$basePath = rtrim(dirname($scriptPath), '/');
$basePath = $basePath === '/' ? '' : $basePath;
$assetBasePath = str_ends_with($scriptPath, '/public/index.php')
    ? $basePath
    : $basePath . '/public';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($basePath !== '' && str_starts_with($path, $basePath)) {
    $path = substr($path, strlen($basePath)) ?: '/';
}
$path = rtrim($path, '/') ?: '/';
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
require_once dirname(__DIR__) . '/app/Controllers/AuthController.php';
require_once dirname(__DIR__) . '/app/Controllers/StudentAuthController.php';
require_once dirname(__DIR__) . '/app/Controllers/ContactController.php';
require_once dirname(__DIR__) . '/app/Controllers/FormsController.php';
require_once dirname(__DIR__) . '/app/Controllers/NoticesController.php';
require_once dirname(__DIR__) . '/app/Controllers/EventsController.php';
$studentsControllerPath = dirname(__DIR__) . '/app/Controllers/StudentsController.php';
if (is_file($studentsControllerPath)) {
    require_once $studentsControllerPath;
}
require_once dirname(__DIR__) . '/app/Controllers/ResearchSummarizerController.php';
if (handle_research_summarizer_request($path, $method)) {
    exit;
}
if (handle_notices_request($path, $method)) {
    exit;
}
if (handle_events_request($path, $method)) {
    exit;
}
if (function_exists('handle_students_request') && handle_students_request($path, $method)) {
    exit;
}
if (handle_forms_request($path, $method)) {
    exit;
}
if ($path === '/admin/mail') {
    $mailController = DIURS_ROOT . '/app/Controllers/MailManagerController.php';
    $mailHelper = DIURS_ROOT . '/app/Helpers/mail-manager.php';
    if (!is_readable($mailController) || !is_readable($mailHelper)) {
        require_role(['super_admin', 'general_admin']);
        error_log('DIURS mail manager: the controller or helper is missing or unreadable.');
        http_response_code(503);
        exit('Mail management installation is incomplete. Upload the mail manager files and try again.');
    }
    require_once $mailController;
    handle_mail_manager($path, $method);
    exit;
}
if (handle_contact_request($path, $method)) {
    exit;
}
if (handle_student_auth_request($path, $method)) {
    exit;
}
if (handle_auth_request($path, $method)) {
    exit;
}
$projectRoot = dirname(__DIR__);
$committeeRoot = $projectRoot . '/executive-committees';
$committeeDirectories = glob($committeeRoot . '/*', GLOB_ONLYDIR) ?: [];
$executiveCommittees = [];
foreach ($committeeDirectories as $committeeDirectory) {
    $committeeSlug = basename($committeeDirectory);
    if (!preg_match('/^[a-z0-9][a-z0-9 _-]*$/i', $committeeSlug)) {
        continue;
    }
    $committeeTitle = preg_replace('/[-_]+/', ' ', $committeeSlug);
    $executiveCommittees[] = [
        'slug' => $committeeSlug,
        'title' => ucwords($committeeTitle),
    ];
}
usort($executiveCommittees, static fn(array $left, array $right): int => strnatcasecmp($left['slug'], $right['slug']));

if (str_starts_with($path, '/executive-committee-image/')) {
    $imageRoute = substr($path, strlen('/executive-committee-image/'));
    $imageParts = explode('/', $imageRoute, 2);
    $committeeSlug = rawurldecode($imageParts[0] ?? '');
    $fileName = rawurldecode($imageParts[1] ?? '');
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $validCommitteeSlugs = array_column($executiveCommittees, 'slug');
    $allowedImages = in_array($committeeSlug, $validCommitteeSlugs, true)
        ? (glob($committeeRoot . '/' . $committeeSlug . '/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [])
        : [];
    $allowedImages = array_map('basename', $allowedImages);
    $filePath = $committeeRoot . '/' . $committeeSlug . '/' . $fileName;
    $image = basename($fileName) === $fileName
        && in_array($fileName, $allowedImages, true)
        && in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)
            ? @getimagesize($filePath)
            : false;

    if ($image === false || !in_array($image['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
        http_response_code(404);
        exit;
    }

    header('Content-Type: ' . $image['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    readfile($filePath);
    exit;
}

if (str_starts_with($path, '/about-image/')) {
    $fileName = rawurldecode(substr($path, strlen('/about-image/')));
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowedAboutImages = glob($projectRoot . '/about us images/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [];
    $allowedAboutImages = array_map('basename', $allowedAboutImages);
    $filePath = $projectRoot . '/about us images/' . $fileName;
    $image = basename($fileName) === $fileName
        && in_array($fileName, $allowedAboutImages, true)
        && in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)
            ? @getimagesize($filePath)
            : false;

    if ($image === false || !in_array($image['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
        http_response_code(404);
        exit;
    }

    header('Content-Type: ' . $image['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    readfile($filePath);
    exit;
}

if (str_starts_with($path, '/partner-image/')) {
    $fileName = rawurldecode(substr($path, strlen('/partner-image/')));
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $filePath = $projectRoot . '/partners/' . $fileName;
    $image = basename($fileName) === $fileName && in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)
        ? @getimagesize($filePath)
        : false;

    if ($image === false || !in_array($image['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
        http_response_code(404);
        exit;
    }

    header('Content-Type: ' . $image['mime']);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    readfile($filePath);
    exit;
}

if (str_starts_with($path, '/advisor-image/')) {
    $fileName = rawurldecode(substr($path, strlen('/advisor-image/')));
    $filePath = $projectRoot . '/chief advisor/' . $fileName;
    $image = in_array($fileName, ['founder.png', 'convener.png'], true)
        ? @getimagesize($filePath)
        : false;

    if ($image === false || $image['mime'] !== 'image/png') {
        http_response_code(404);
        exit;
    }

    header('Content-Type: image/png');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    readfile($filePath);
    exit;
}

if (str_starts_with($path, '/advisory-panel-image/')) {
    $fileName = rawurldecode(substr($path, strlen('/advisory-panel-image/')));
    $allowedPanelImages = glob($projectRoot . '/advisory panel/*.png') ?: [];
    $allowedPanelImages = array_map('basename', $allowedPanelImages);
    $filePath = $projectRoot . '/advisory panel/' . $fileName;
    $image = basename($fileName) === $fileName && in_array($fileName, $allowedPanelImages, true)
        ? @getimagesize($filePath)
        : false;

    if ($image === false || $image['mime'] !== 'image/png') {
        http_response_code(404);
        exit;
    }

    header('Content-Type: image/png');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=3600');
    readfile($filePath);
    exit;
}

if ($path === '/') {
    $publishedNotices = db()->query("SELECT n.id, n.title, n.slug, n.content_html, n.button_label, n.button_url, n.form_id, n.published_at, f.slug AS form_slug FROM notices n LEFT JOIN forms f ON f.id=n.form_id AND f.status='published' WHERE n.status='published' ORDER BY n.published_at DESC, n.id DESC LIMIT 3")->fetchAll();
    $page = 'home';
    $title = 'DIU Research Society | Research. Learn. Create Impact.';
    $description = 'Discover DIURS, the student research society at Daffodil International University. Learn, collaborate and build research skills.';
} elseif (preg_match('~^/research/summary/([a-f0-9]{32})$~', $path, $researchSummaryMatch)) {
    $researchResult = research_get_session_result($researchSummaryMatch[1]);
    if ($researchResult === null) {
        http_response_code(404);
        $page = '404';
        $title = 'Research analysis unavailable | DIURS';
        $description = 'This research analysis has expired or is no longer available in this browser session.';
    } else {
        $page = 'research-summary';
        $title = 'Research Paper Analysis | DIU Research Society';
        $description = 'Structured research paper analysis and literature review extraction.';
    }
} elseif ($path === '/events') {
    $eventView = in_array($_GET['view'] ?? 'all', ['all', 'upcoming', 'stories'], true) ? (string) ($_GET['view'] ?? 'all') : 'all';
    $eventCondition = match ($eventView) {
        'upcoming' => "AND content_type='event' AND event_date >= DATE_ADD(UTC_TIMESTAMP(), INTERVAL 6 HOUR)",
        'stories' => "AND content_type='success_story'",
        default => '',
    };
    $publicEvents = db()->query("SELECT e.id,e.title,e.slug,e.content_html,e.content_type,e.event_date,e.venue,(SELECT id FROM event_images i WHERE i.event_id=e.id ORDER BY i.sort_order,i.id LIMIT 1) AS cover_image_id,(SELECT alt_text FROM event_images i WHERE i.event_id=e.id ORDER BY i.sort_order,i.id LIMIT 1) AS cover_image_alt FROM events e WHERE e.status='published' {$eventCondition} ORDER BY CASE WHEN e.content_type='event' AND e.event_date>=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 6 HOUR) THEN 0 ELSE 1 END,e.event_date ASC,e.published_at DESC,e.id DESC")->fetchAll();
    $page = 'events';
    $title = 'Events & Success Stories | DIU Research Society';
    $description = 'Explore upcoming events, past programmes and success stories from the DIU Research Society.';
} elseif (preg_match('~^/events/([a-z0-9-]+)$~', $path, $eventMatch)) {
    $eventQuery = db()->prepare("SELECT * FROM events WHERE slug=:slug AND status='published'");
    $eventQuery->execute(['slug'=>$eventMatch[1]]); $publicEvent = $eventQuery->fetch();
    if (!$publicEvent) { http_response_code(404); $page='404'; $title='Event not found | DIURS'; $description='The requested event or story could not be found.'; }
    else { $publicEventImages=events_public_images(db(),(int)$publicEvent['id']); $page='event-detail'; $title=$publicEvent['title'].' | DIU Research Society'; $description=trim(mb_substr(strip_tags((string)$publicEvent['content_html']),0,160)); }
} elseif ($path === '/about-us' || $path === '/about') {
    $page = 'about';
    $title = 'About DIURS | DIU Research Society';
    $description = 'Learn about DIURS, its establishment, mission and vision for a vibrant student research culture at Daffodil International University.';
} elseif ($path === '/advisory-body/chief-advisor') {
    header('Location: ' . $basePath . '/advisory-body/founder-advisor', true, 301);
    exit;
} elseif ($path === '/advisory-body/founder-advisor') {
    $page = 'founder-advisor';
    $title = 'Founder & Advisor | DIU Research Society';
    $description = 'Meet Md. Salman Sohel, founder and advisor of the DIU Research Society.';
} elseif ($path === '/advisory-body/convener') {
    $page = 'convener';
    $title = 'Convener | DIU Research Society';
    $description = 'Meet Md. Khaled Sifullah, convener of the DIU Research Society.';
} elseif ($path === '/advisory-body/advisory-panel') {
    $page = 'advisory-panel';
    $title = 'Advisory Panel | DIU Research Society';
    $description = 'Meet the Daffodil International University faculty and staff serving on the DIU Research Society Advisory Panel.';
} elseif ($path === '/executive-committee' || str_starts_with($path, '/executive-committee/')) {
    $requestedCommittee = $path === '/executive-committee'
        ? null
        : rawurldecode(substr($path, strlen('/executive-committee/')));
    $committeeSlugs = array_column($executiveCommittees, 'slug');
    if ($requestedCommittee !== null && !in_array($requestedCommittee, $committeeSlugs, true)) {
        http_response_code(404);
        $page = '404';
        $title = 'Page not found | DIURS';
        $description = 'The requested page could not be found.';
    } else {
        $selectedCommitteeSlug = $requestedCommittee;
        if ($selectedCommitteeSlug === null && $executiveCommittees !== []) {
            foreach ($executiveCommittees as $committee) {
                if (str_starts_with(strtolower($committee['slug']), 'current')) {
                    $selectedCommitteeSlug = $committee['slug'];
                    break;
                }
            }
            $selectedCommitteeSlug ??= $executiveCommittees[array_key_last($executiveCommittees)]['slug'];
        }
        $selectedCommittee = null;
        foreach ($executiveCommittees as $committee) {
            if ($committee['slug'] === $selectedCommitteeSlug) {
                $selectedCommittee = $committee;
                break;
            }
        }
        $committeeFiles = $selectedCommittee === null
            ? []
            : (glob($committeeRoot . '/' . $selectedCommittee['slug'] . '/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: []);
        sort($committeeFiles, SORT_NATURAL | SORT_FLAG_CASE);
        $committeeImages = array_map('basename', $committeeFiles);
        $page = 'executive-committee';
        $title = ($selectedCommittee['title'] ?? 'Executive Committee Archive') . ' | DIU Research Society';
        $description = 'Browse executive committee member posters from the DIU Research Society.';
    }
} elseif ($path === '/notices') {
    $publicNotices = db()->query("SELECT n.id, n.title, n.slug, n.content_html, n.button_label, n.button_url, n.form_id, n.published_at, f.slug AS form_slug FROM notices n LEFT JOIN forms f ON f.id=n.form_id AND f.status='published' WHERE n.status='published' ORDER BY n.published_at DESC, n.id DESC")->fetchAll();
    $page = 'notices';
    $title = 'Notices & Announcements | DIU Research Society';
    $description = 'Browse the latest notices, opportunities and announcements from the DIU Research Society.';
} elseif (preg_match('~^/notices/([a-z0-9-]+)$~', $path, $noticeMatch)) {
    $noticeQuery = db()->prepare("SELECT n.*, f.slug AS form_slug FROM notices n LEFT JOIN forms f ON f.id=n.form_id AND f.status='published' WHERE n.slug=:slug AND n.status='published'");
    $noticeQuery->execute(['slug' => $noticeMatch[1]]);
    $publishedNotice = $noticeQuery->fetch();
    if (!$publishedNotice) {
        http_response_code(404);
        $page = '404';
        $title = 'Notice not found | DIURS';
        $description = 'The requested notice could not be found.';
    } else {
        $page = 'notice';
        $title = $publishedNotice['title'] . ' | DIU Research Society';
        $description = trim(mb_substr(strip_tags((string) $publishedNotice['content_html']), 0, 160));
    }
} else {
    http_response_code(404);
    $page = '404';
    $title = 'Page not found | DIURS';
    $description = 'The requested page could not be found.';
}

$asset = static fn(string $path): string => $assetBasePath . '/assets/' . ltrim($path, '/');
$url = static fn(string $path): string => $basePath . $path;
$membership = 'https://sites.google.com/diu.edu.bd/diurs/membership';
$advisoryMembers = [
    ['name' => 'Prof. Dr. Liza Sharmin', 'details' => ['Professor, Department of English', 'Dean, Faculty of Humanities & Social Sciences, DIU'], 'photo' => 'Pasted 2026-11-05 at 3.17.46 PM.png'],
    ['name' => 'Prof. Dr. ABM Alnuddin Chowdhury', 'details' => ['Head, Department of Public Health, DIU'], 'photo' => 'Pasted 2026-11-05 at 3.17.51 PM.png'],
    ['name' => 'Prof. Dr. Mohammad Rokibul Kabir', 'details' => ['Head, Department of Accounting, DIU'], 'photo' => 'Pasted 2026-11-05 at 3.17.57 PM.png'],
    ['name' => 'Dr. Omar Faruk', 'details' => ['Senior Assistant Registrar, Office of the Vice Chancellor'], 'photo' => null],
    ['name' => 'Md. Ejaj-Ur-Rahaman', 'details' => ['Assistant Professor, Department of Business Administration'], 'photo' => 'Pasted 2026-11-05 at 3.18.04 PM.png'],
    ['name' => 'Md. Rafiz Uddin', 'details' => ['Lecturer (Senior Scale), Department of English'], 'photo' => null],
    ['name' => 'Dewan Mamun Raza', 'details' => ['Lecturer (Senior Scale), Department of CSE'], 'photo' => 'Pasted 2026-11-05 at 3.18.10 PM.png'],
    ['name' => 'Shayla Sharmin', 'details' => ['Lecturer (Senior Scale), Department of CSE'], 'photo' => 'Pasted 2026-11-05 at 3.18.16 PM.png'],
    ['name' => 'Akibul Islam Chowdhury', 'details' => ['Lecturer (Senior Scale), Department of NFE'], 'photo' => 'Pasted 2026-11-05 at 3.18.23 PM.png'],
    ['name' => 'Israth Jahan Rimu', 'details' => ['Lecturer (Senior Scale), Department of NFE'], 'photo' => null],
    ['name' => 'Sharun Akter Khushbu', 'details' => ['Lecturer, Department of CSE'], 'photo' => 'Pasted 2026-11-05 at 3.18.28 PM.png'],
];
$partnerFiles = glob($projectRoot . '/partners/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [];
sort($partnerFiles, SORT_NATURAL | SORT_FLAG_CASE);
$partners = array_map('basename', $partnerFiles);
$aboutImageFiles = glob($projectRoot . '/about us images/*.{png,jpg,jpeg,webp}', GLOB_BRACE) ?: [];
sort($aboutImageFiles, SORT_NATURAL | SORT_FLAG_CASE);
$aboutImages = array_map('basename', $aboutImageFiles);
require __DIR__ . '/../views/layouts/public.php';
