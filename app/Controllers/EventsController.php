<?php
declare(strict_types=1);

function events_slug(string $value): string
{
    return trim(substr(preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($value))) ?? '', 0, 180), '-');
}

function events_upload_directory(): string
{
    return DIURS_ROOT . '/storage/event-images';
}

function events_delete_image_file(string $name): void
{
    if (preg_match('/^[a-f0-9]{36}\.webp$/', $name)) {
        $path = events_upload_directory() . '/' . $name;
        if (is_file($path)) @unlink($path);
    }
}

function events_image_url(int $id): string
{
    return app_url('/event-image/' . $id);
}

function events_format_date(string $value, string $format): string
{
    return (new DateTimeImmutable($value, new DateTimeZone('Asia/Dhaka')))->format($format);
}

function events_is_upcoming(string $value): bool
{
    return new DateTimeImmutable($value, new DateTimeZone('Asia/Dhaka')) >= new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
}

function events_save_uploaded_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) > 8 * 1024 * 1024) {
        throw new InvalidArgumentException('Each image must be under 8 MB and upload successfully.');
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    $info = @getimagesize($tmp);
    $mime = (string) ($info['mime'] ?? '');
    if (!$info || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !function_exists('imagewebp')) {
        throw new InvalidArgumentException('Upload JPG, PNG or WebP images.');
    }
    if ((int) $info[0] < 1 || (int) $info[1] < 1 || (int) $info[0] > 12000 || (int) $info[1] > 12000 || (int) $info[0] * (int) $info[1] > 30000000) {
        throw new InvalidArgumentException('Image dimensions are too large to process.');
    }
    $source = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmp),
        'image/png' => @imagecreatefrompng($tmp),
        'image/webp' => @imagecreatefromwebp($tmp),
        default => false,
    };
    if (!$source) throw new InvalidArgumentException('This image could not be processed. Try another file.');
    $width = imagesx($source); $height = imagesy($source);
    if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000 || $width * $height > 50000000) {
        imagedestroy($source);
        throw new InvalidArgumentException('Image dimensions are too large to process.');
    }
    $scale = min(1, 1800 / $width, 1400 / $height);
    $outWidth = max(1, (int) round($width * $scale)); $outHeight = max(1, (int) round($height * $scale));
    $output = imagecreatetruecolor($outWidth, $outHeight);
    imagealphablending($output, false); imagesavealpha($output, true);
    $transparent = imagecolorallocatealpha($output, 0, 0, 0, 127);
    imagefilledrectangle($output, 0, 0, $outWidth, $outHeight, $transparent);
    imagecopyresampled($output, $source, 0, 0, 0, 0, $outWidth, $outHeight, $width, $height);
    $name = bin2hex(random_bytes(18)) . '.webp';
    $directory = events_upload_directory();
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        imagedestroy($source); imagedestroy($output); throw new RuntimeException('Image storage is unavailable.');
    }
    $saved = imagewebp($output, $directory . '/' . $name, 78);
    imagedestroy($source); imagedestroy($output);
    if (!$saved) throw new RuntimeException('Could not optimize and store the image.');
    return $name;
}

function events_render_editor(array $event, array $images, array $user, ?string $error = null): never
{
    $event['content_html'] = notices_sanitize_html((string) ($event['content_html'] ?? ''));
    ob_start(); require DIURS_ROOT . '/views/auth/events-editor.php';
    $content = (string) ob_get_clean();
    $title = empty($event['id']) ? 'Add event or story' : 'Edit event or story';
    $eventsActive = true;
    require DIURS_ROOT . '/views/auth/forms-layout.php'; exit;
}

function events_public_images(PDO $pdo, int $eventId): array
{
    $query = $pdo->prepare('SELECT id, alt_text FROM event_images WHERE event_id=:id ORDER BY sort_order,id');
    $query->execute(['id' => $eventId]); return $query->fetchAll();
}

function events_cleanup_unreferenced(PDO $pdo, array $names): void
{
    foreach (array_unique($names) as $name) {
        $check = $pdo->prepare('SELECT id FROM event_images WHERE stored_name=:name'); $check->execute(['name' => $name]);
        if (!$check->fetchColumn()) events_delete_image_file($name);
    }
}

function events_save(PDO $pdo, array $event, array $user, bool $create): never
{
    $title = trim((string) ($event['title'] ?? ''));
    $slug = events_slug((string) (($event['slug'] ?? '') !== '' ? $event['slug'] : $title));
    $content = notices_sanitize_html((string) ($event['content_html'] ?? ''));
    $type = ($event['content_type'] ?? 'event') === 'success_story' ? 'success_story' : 'event';
    $venue = trim((string) ($event['venue'] ?? ''));
    $dateInput = trim((string) ($event['event_date'] ?? ''));
    $date = null;
    $status = in_array(($event['intent'] ?? ''), ['draft', 'published'], true) ? (string) $event['intent'] : 'draft';
    if (!$create && !isset($event['intent'])) $status = (string) ($event['status'] ?? 'draft');
    $newFiles = []; $pdo->beginTransaction();
    try {
        if ($title === '' || mb_strlen($title) > 180) throw new InvalidArgumentException('Add a title of up to 180 characters.');
        if ($slug === '') throw new InvalidArgumentException('Enter a valid page URL.');
        if (trim(strip_tags($content)) === '') throw new InvalidArgumentException('Add a description before saving.');
        if ($type === 'event' && $dateInput !== '') {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $dateInput);
            if (!$parsed) throw new InvalidArgumentException('Enter a valid event date and time.');
            $date = $parsed->format('Y-m-d H:i:s');
        } elseif ($type === 'event') {
            throw new InvalidArgumentException('Add the date and time for this event.');
        }
        $duplicate = $pdo->prepare('SELECT id FROM events WHERE slug=:slug AND id<>:id');
        $duplicate->execute(['slug' => $slug, 'id' => (int) ($event['id'] ?? 0)]);
        if ($duplicate->fetchColumn()) throw new InvalidArgumentException('That page URL is already in use.');

        $existing = $create ? [] : events_public_images($pdo, (int) $event['id']);
        $existingById = []; foreach ($existing as $image) $existingById[(int) $image['id']] = $image;
        $removeIds = array_map('intval', (array) ($event['remove_image_ids'] ?? []));
        $removedNames = [];
        foreach ($removeIds as $removeId) if (isset($existingById[$removeId])) {
            $q = $pdo->prepare('SELECT stored_name FROM event_images WHERE id=:id AND event_id=:event'); $q->execute(['id'=>$removeId,'event'=>(int)$event['id']]);
            $removedNames[] = (string) $q->fetchColumn(); $pdo->prepare('DELETE FROM event_images WHERE id=:id AND event_id=:event')->execute(['id'=>$removeId,'event'=>(int)$event['id']]);
        }
        $remaining = count($existing) - count(array_intersect(array_keys($existingById), $removeIds));
        $uploads = $_FILES['images'] ?? null;
        $uploadCount = is_array($uploads['name'] ?? null) ? count(array_filter($uploads['name'], static fn($n) => $n !== '')) : 0;
        if ($remaining + $uploadCount > 8) throw new InvalidArgumentException('Keep up to 8 images on each event or story.');

        if ($create) {
            $insert = $pdo->prepare('INSERT INTO events (title,slug,content_html,content_type,event_date,venue,status,created_by,published_at) VALUES (:title,:slug,:content,:type,:date,:venue,:status,:user,IF(:pub="published",UTC_TIMESTAMP(),NULL))');
            $insert->execute(['title'=>$title,'slug'=>$slug,'content'=>$content,'type'=>$type,'date'=>$date,'venue'=>$venue ?: null,'status'=>$status,'user'=>$user['id'],'pub'=>$status]); $id=(int)$pdo->lastInsertId();
        } else {
            $id=(int)$event['id'];
            $pdo->prepare('UPDATE events SET title=:title,slug=:slug,content_html=:content,content_type=:type,event_date=:date,venue=:venue,status=:status,published_at=IF(:pub="published",COALESCE(published_at,UTC_TIMESTAMP()),published_at) WHERE id=:id')->execute(['title'=>$title,'slug'=>$slug,'content'=>$content,'type'=>$type,'date'=>$date,'venue'=>$venue ?: null,'status'=>$status,'pub'=>$status,'id'=>$id]);
        }
        if ($uploads && $uploadCount) {
            $maxOrder = (int) $pdo->query('SELECT COALESCE(MAX(sort_order),0) FROM event_images WHERE event_id=' . $id)->fetchColumn();
            for ($i=0; $i<count($uploads['name']); $i++) {
                if ($uploads['name'][$i] === '') continue;
                $name = events_save_uploaded_image(['name'=>$uploads['name'][$i], 'tmp_name'=>$uploads['tmp_name'][$i], 'size'=>$uploads['size'][$i], 'error'=>$uploads['error'][$i]]);
                $newFiles[] = $name;
                $pdo->prepare('INSERT INTO event_images (event_id,stored_name,alt_text,sort_order) VALUES (:event,:name,:alt,:sort)')->execute(['event'=>$id,'name'=>$name,'alt'=>mb_substr(trim((string) ($_POST['image_alt'][$i] ?? '')),0,180),'sort'=>++$maxOrder]);
            }
        }
        $pdo->commit(); events_cleanup_unreferenced($pdo, $removedNames);
        events_flash('success', $status === 'published' ? 'Saved and published.' : 'Saved as a draft.'); redirect_to('/admin/events/' . $id . '/edit');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack(); foreach ($newFiles as $file) events_delete_image_file($file);
        if (!$e instanceof InvalidArgumentException) error_log('Event save failed: ' . $e->getMessage());
        $message = $e instanceof InvalidArgumentException ? $e->getMessage() : 'Could not save. Check the URL and image files, then try again.';
        $event = array_merge($event, ['title'=>$title,'slug'=>$slug,'content_html'=>$content,'content_type'=>$type,'event_date'=>$dateInput,'venue'=>$venue,'status'=>$status]);
        events_render_editor($event, isset($id) && !$create ? events_public_images($pdo,(int)$id) : ($existing ?? []), $user, $message);
    }
}

function events_flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) { $_SESSION['_events_flash'][$key]=$message; return null; }
    $value=$_SESSION['_events_flash'][$key]??null; unset($_SESSION['_events_flash'][$key]); return is_string($value)?$value:null;
}

function handle_events_request(string $path, string $method): bool
{
    if (str_starts_with($path, '/event-image/')) {
        $id=(int)substr($path,strlen('/event-image/')); if($id<1){http_response_code(404);exit;}
        $q=db()->prepare('SELECT i.stored_name,e.status FROM event_images i JOIN events e ON e.id=i.event_id WHERE i.id=:id');$q->execute(['id'=>$id]);$image=$q->fetch();$name=$image['stored_name']??null;$file=is_string($name)?events_upload_directory().'/'.$name:'';
        if(!is_array($image)){http_response_code(404);exit;}
        if($image['status']!=='published')require_role(['super_admin','general_admin']);
        if(!is_string($name)||!preg_match('/^[a-f0-9]{36}\.webp$/',$name)||!is_file($file)){http_response_code(404);exit;}
        header('Content-Type: image/webp');header('X-Content-Type-Options: nosniff');header('Cache-Control: public, max-age=31536000, immutable');header('Content-Length: '.filesize($file));readfile($file);exit;
    }
    if (str_starts_with($path, '/admin/events')) {
        $user=require_role(['super_admin','general_admin']);$pdo=db();
        if($path==='/admin/events'&&$method==='GET'){$events=$pdo->query('SELECT e.*, (SELECT COUNT(*) FROM event_images i WHERE i.event_id=e.id) image_count FROM events e ORDER BY e.updated_at DESC')->fetchAll();$success=events_flash('success');ob_start();require DIURS_ROOT.'/views/auth/events-list.php';$content=(string)ob_get_clean();$title='Events & stories';$eventsActive=true;require DIURS_ROOT.'/views/auth/forms-layout.php';return true;}
        if($path==='/admin/events/create'&&$method==='GET')events_render_editor(['id'=>0,'title'=>'','slug'=>'','content_html'=>'','content_type'=>'event','event_date'=>'','venue'=>'','status'=>'draft'],[],$user);
        if($path==='/admin/events/create'&&$method==='POST'){verify_csrf();events_save($pdo,$_POST+['id'=>0],$user,true);}
        if(preg_match('~^/admin/events/(\d+)(?:/(edit|publish|unpublish|delete))?$~',$path,$m)){
            $id=(int)$m[1];$action=$m[2]??'';$q=$pdo->prepare('SELECT * FROM events WHERE id=:id');$q->execute(['id'=>$id]);$event=$q->fetch();if(!$event){http_response_code(404);exit('Event not found.');}
            if($action==='edit'&&$method==='GET')events_render_editor($event,events_public_images($pdo,$id),$user);
            if($action===''&&$method==='POST'){verify_csrf();events_save($pdo,array_merge($event,$_POST),$user,false);}
            if(in_array($action,['publish','unpublish','delete'],true)&&$method==='POST'){verify_csrf();if($action==='delete'){$images=$pdo->prepare('SELECT stored_name FROM event_images WHERE event_id=:id');$images->execute(['id'=>$id]);$names=$images->fetchAll(PDO::FETCH_COLUMN);$pdo->prepare('DELETE FROM events WHERE id=:id')->execute(['id'=>$id]);events_cleanup_unreferenced($pdo,$names);events_flash('success','Event or story deleted.');}else{$status=$action==='publish'?'published':'unpublished';$pdo->prepare('UPDATE events SET status=:status,published_at=IF(:pub="published",COALESCE(published_at,UTC_TIMESTAMP()),published_at) WHERE id=:id')->execute(['status'=>$status,'pub'=>$status,'id'=>$id]);events_flash('success',$status==='published'?'Published on the public Events page.':'Unpublished.');}redirect_to('/admin/events');}
        }
        http_response_code(404);exit('Events page not found.');
    }
    return false;
}
