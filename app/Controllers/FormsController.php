<?php
declare(strict_types=1);

require_once DIURS_ROOT . '/app/Helpers/forms.php';

function forms_admin_render(string $view, array $data = []): never
{
    $user = require_role(['super_admin', 'general_admin']);
    $data['user'] = $user;
    extract($data, EXTR_SKIP);
    require DIURS_ROOT . '/views/auth/' . $view . '.php';
    exit;
}

function forms_slug(string $input): string
{
    $slug = strtolower(trim($input));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim(substr($slug, 0, 180), '-');
}

function forms_field_name(string $input): string
{
    $name = strtolower(trim($input));
    $name = preg_replace('/[^a-z0-9]+/', '_', $name) ?? '';
    return trim(substr($name, 0, 100), '_');
}

function forms_parse_editor_fields(string $json): array
{
    $rows = json_decode($json, true);
    if (!is_array($rows)) throw new InvalidArgumentException('Fields must be a valid list.');
    $fields = []; $seen = [];
    foreach (array_values($rows) as $order => $row) {
        if (!is_array($row)) continue;
        $label = trim((string) ($row['label'] ?? ''));
        $type = (string) ($row['type'] ?? 'text');
        $name = forms_field_name((string) ($row['name'] ?? $label));
        if ($label === '' || mb_strlen($label) > 180) throw new InvalidArgumentException('Each field needs a label of 1 to 180 characters.');
        if (!in_array($type, FORM_FIELD_TYPES, true)) throw new InvalidArgumentException('Choose a supported field type.');
        if ($name === '' || isset($seen[$name])) throw new InvalidArgumentException('Field names must be unique and contain letters, numbers, or underscores.');
        $seen[$name] = true;
        $options = [];
        if (in_array($type, ['select','radio','checkboxes'], true)) {
            foreach ((array) ($row['options'] ?? []) as $option) {
                if (!is_array($option)) continue;
                $optionLabel = trim((string) ($option['label'] ?? ''));
                $optionValue = preg_replace('/[^a-zA-Z0-9_-]+/', '_', strtolower(trim((string) ($option['value'] ?? $optionLabel)))) ?? '';
                if ($optionLabel === '' || $optionValue === '') continue;
                if (isset($options[$optionValue])) throw new InvalidArgumentException('Option values must be unique within a field.');
                $options[$optionValue] = ['label' => mb_substr($optionLabel, 0, 180), 'value' => mb_substr($optionValue, 0, 180), 'order' => count($options)];
            }
            if ($options === []) throw new InvalidArgumentException('Add at least one option to each select, radio, or multiple checkbox field.');
        }
        $rules = [];
        foreach (['min_length','max_length','min','max','max_mb'] as $key) if (($row[$key] ?? '') !== '' && is_numeric($row[$key])) $rules[$key] = $key === 'min' || $key === 'max' ? (float) $row[$key] : (int) $row[$key];
        if (($row['step'] ?? '') !== '') $rules['step'] = preg_match('/^(any|\d+(\.\d+)?)$/', (string) $row['step']) ? (string) $row['step'] : 'any';
        $extensions = array_values(array_unique(array_filter(array_map(static fn($ext) => strtolower(preg_replace('/[^a-z0-9]/i', '', trim((string) $ext))), explode(',', (string) ($row['extensions'] ?? ''))))));
        if ($type === 'file') {
            $allowed = ['jpg','jpeg','png','gif','webp','pdf','doc','docx'];
            $extensions = array_values(array_intersect($extensions ?: ['jpg','jpeg','png','pdf'], $allowed));
            if ($extensions === []) throw new InvalidArgumentException('Choose at least one supported file extension.');
            $rules['extensions'] = $extensions; $rules['max_mb'] = min(20, max(1, (int) ($row['max_mb'] ?? 5)));
        }
        $fields[] = ['id'=>(int)($row['id']??0), 'name'=>$name, 'label'=>$label, 'type'=>$type,
            'placeholder'=>mb_substr(trim((string)($row['placeholder']??'')),0,255), 'help_text'=>mb_substr(trim((string)($row['help']??'')),0,500),
            'default'=>mb_substr((string)($row['default']??''),0,2000), 'required'=>!empty($row['required']), 'active'=>!isset($row['active']) || !empty($row['active']),
            'order'=>$order, 'rules'=>$rules, 'options'=>array_values($options)];
    }
    return $fields;
}

function forms_save_fields(PDO $pdo, int $formId, array $fields): void
{
    $existing = $pdo->prepare('SELECT id, field_name FROM form_fields WHERE form_id = :form_id');
    $existing->execute(['form_id'=>$formId]);
    $ids = [];
    foreach ($fields as $field) {
        $id = $field['id'];
        $params = ['form_id'=>$formId,'field_name'=>$field['name'],'field_label'=>$field['label'],'field_type'=>$field['type'], 'placeholder'=>$field['placeholder'] ?: null,'help_text'=>$field['help_text'] ?: null,'default_value'=>$field['default'] ?: null,'is_required'=>(int)$field['required'],'is_active'=>(int)$field['active'],'sort_order'=>$field['order'],'validation_rules'=>json_encode($field['rules'], JSON_UNESCAPED_UNICODE)];
        if ($id > 0) {
            $check = $pdo->prepare('SELECT id FROM form_fields WHERE id = :id AND form_id = :form_id'); $check->execute(['id'=>$id,'form_id'=>$formId]);
        } else $check = false;
        if ($check && $check->fetchColumn()) {
            $params['id']=$id; $pdo->prepare('UPDATE form_fields SET field_name=:field_name,field_label=:field_label,field_type=:field_type,placeholder=:placeholder,help_text=:help_text,default_value=:default_value,is_required=:is_required,is_active=:is_active,sort_order=:sort_order,validation_rules=:validation_rules WHERE id=:id AND form_id=:form_id')->execute($params);
        } else {
            $pdo->prepare('INSERT INTO form_fields (form_id,field_name,field_label,field_type,placeholder,help_text,default_value,is_required,is_active,sort_order,validation_rules) VALUES (:form_id,:field_name,:field_label,:field_type,:placeholder,:help_text,:default_value,:is_required,:is_active,:sort_order,:validation_rules)')->execute($params);
            $id=(int)$pdo->lastInsertId();
        }
        $ids[]=$id;
        $pdo->prepare('DELETE FROM form_field_options WHERE field_id=:id')->execute(['id'=>$id]);
        $option=$pdo->prepare('INSERT INTO form_field_options (field_id,option_label,option_value,sort_order) VALUES (:field_id,:label,:value,:sort_order)');
        foreach ($field['options'] as $item) $option->execute(['field_id'=>$id,'label'=>$item['label'],'value'=>$item['value'],'sort_order'=>$item['order']]);
    }
    $remove = array_diff(array_map(static fn($field)=>(int)$field['id'], $existing->fetchAll()), $ids);
    if ($remove) {
        $marks=implode(',',array_fill(0,count($remove),'?'));
        $pdo->prepare("DELETE FROM form_fields WHERE form_id=? AND id IN ({$marks})")->execute(array_merge([$formId],array_values($remove)));
    }
}

function forms_attach_response_counts(PDO $pdo, array $fields): array
{
    if($fields===[])return [];$ids=array_map(static fn(array $f):int=>(int)$f['id'],$fields);$marks=implode(',',array_fill(0,count($ids),'?'));$stmt=$pdo->prepare("SELECT field_id,COUNT(*) AS response_count FROM form_submission_values WHERE field_id IN ({$marks}) GROUP BY field_id");$stmt->execute($ids);$counts=[];foreach($stmt->fetchAll() as $row)$counts[(int)$row['field_id']]=(int)$row['response_count'];foreach($fields as &$field)$field['response_count']=$counts[(int)$field['id']]??0;unset($field);return $fields;
}

function forms_admin_shell(string $content, string $title, array $user): never
{
    $formsActive = true;
    require DIURS_ROOT . '/views/auth/forms-layout.php';
    exit;
}

function forms_admin_notice(string $key, ?string $message = null): ?string
{
    if ($message !== null) { $_SESSION['_form_flash'][$key] = $message; return null; }
    $value=$_SESSION['_form_flash'][$key]??null; unset($_SESSION['_form_flash'][$key]); return is_string($value)?$value:null;
}

function forms_remove_uploads(PDO $pdo, int $formId, ?int $submissionId = null): void
{
    $sql='SELECT v.value FROM form_submission_values v INNER JOIN form_submissions s ON s.id=v.submission_id WHERE s.form_id=:form';
    $params=['form'=>$formId];
    if($submissionId!==null){$sql.=' AND s.id=:submission';$params['submission']=$submissionId;}
    $statement=$pdo->prepare($sql);$statement->execute($params);$directory=DIURS_ROOT.'/storage/form-uploads/';
    foreach($statement->fetchAll(PDO::FETCH_COLUMN) as $value){$data=json_decode((string)$value,true);$name=is_array($data)?(string)($data['stored_name']??''):'';if(preg_match('/^[a-f0-9]{48}\.(jpg|jpeg|png|gif|webp|pdf|doc|docx)$/',$name)){$path=$directory.$name;if(is_file($path))@unlink($path);}}
}

function forms_submission_upload(PDO $pdo, int $formId, int $submissionId, int $valueId): array|false
{
    $statement=$pdo->prepare('SELECT v.value FROM form_submission_values v INNER JOIN form_submissions s ON s.id=v.submission_id WHERE v.id=:value AND s.id=:submission AND s.form_id=:form');
    $statement->execute(['value'=>$valueId,'submission'=>$submissionId,'form'=>$formId]);$data=json_decode((string)$statement->fetchColumn(),true);
    if(!is_array($data)||!preg_match('/^[a-f0-9]{48}\.(jpg|jpeg|png|gif|webp|pdf|doc|docx)$/',$data['stored_name']??''))return false;
    $path=DIURS_ROOT.'/storage/form-uploads/'.$data['stored_name'];return is_file($path)?['data'=>$data,'path'=>$path]:false;
}

function forms_render_docx_preview(string $file, string $filename): never
{
    $zip=new ZipArchive();$opened=$zip->open($file);if($opened!==true){http_response_code(415);exit('This document could not be previewed.');}
    $stat=$zip->statName('word/document.xml');if(!is_array($stat)||(int)$stat['size']>5000000){$zip->close();http_response_code(415);exit('This document is too large or is not a supported Word document.');}
    $xml=$zip->getFromName('word/document.xml');$zip->close();if(!is_string($xml)){http_response_code(415);exit('This document could not be previewed.');}
    $document=new DOMDocument();$document->resolveExternals=false;$document->substituteEntities=false;$previous=libxml_use_internal_errors(true);$loaded=$document->loadXML($xml,LIBXML_NONET|LIBXML_NOBLANKS);libxml_clear_errors();libxml_use_internal_errors($previous);if(!$loaded){http_response_code(415);exit('This document could not be previewed.');}
    $xpath=new DOMXPath($document);$xpath->registerNamespace('w','http://schemas.openxmlformats.org/wordprocessingml/2006/main');$paragraphs=[];
    foreach($xpath->query('//w:body//w:p')?:[] as $paragraph){$parts=[];foreach($xpath->query('.//w:t|.//w:tab|.//w:br',$paragraph)?:[] as $node){if($node->localName==='tab')$parts[]="\t";elseif($node->localName==='br')$parts[]="\n";else $parts[]=$node->textContent;}$text=implode('',$parts);$paragraphs[]='<p>'.nl2br(h($text),false).'</p>';}
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");header('X-Frame-Options: SAMEORIGIN');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($filename).'</title><style>body{margin:0;background:#f1f5f9;color:#1e293b;font:16px/1.7 system-ui,sans-serif}.page{max-width:850px;min-height:100vh;box-sizing:border-box;margin:24px auto;padding:64px 72px;background:white;box-shadow:0 2px 18px #0f172a18}p{margin:.3em 0 1em;white-space:pre-wrap}@media(max-width:640px){.page{margin:0;padding:28px 22px}}</style><main class="page">'.implode("\n",$paragraphs).'</main></html>';exit;
}

function forms_route_admin(string $path, string $method): bool
{
    if (!str_starts_with($path, '/admin/forms')) return false;
    $user = require_role(['super_admin','general_admin']);
    $pdo=db();
    if ($path === '/admin/forms' && $method === 'GET') {
        $q=trim((string)($_GET['q']??'')); $status=(string)($_GET['status']??''); $page=max(1,(int)($_GET['page']??1)); $per=12;
        $where=[]; $params=[];
        if ($q!=='') {$where[]='(f.title LIKE :q_title OR f.slug LIKE :q_slug)';$params['q_title']=$params['q_slug']='%'.$q.'%';}
        if (in_array($status,['draft','published','unpublished'],true)) {$where[]='f.status=:status';$params['status']=$status;}
        $clause=$where?' WHERE '.implode(' AND ',$where):'';
        $count=$pdo->prepare('SELECT COUNT(*) FROM forms f'.$clause);$count->execute($params);$total=(int)$count->fetchColumn();
        $stmt=$pdo->prepare('SELECT f.*, COUNT(DISTINCT ff.id) field_count, COUNT(DISTINCT fs.id) submission_count FROM forms f LEFT JOIN form_fields ff ON ff.form_id=f.id LEFT JOIN form_submissions fs ON fs.form_id=f.id'.$clause.' GROUP BY f.id ORDER BY f.updated_at DESC LIMIT '.$per.' OFFSET '.(($page-1)*$per));$stmt->execute($params);
        ob_start(); require DIURS_ROOT.'/views/auth/forms-list.php'; forms_admin_shell((string)ob_get_clean(),'Forms',$user);
    }
    if ($path === '/admin/forms/create' && $method === 'GET') {
        $form=['id'=>0,'title'=>'','slug'=>'','description'=>'','status'=>'draft','settings'=>[]]; $fields=[];
        ob_start(); require DIURS_ROOT.'/views/auth/forms-editor.php'; forms_admin_shell((string)ob_get_clean(),'Create form',$user);
    }
    if (preg_match('~^/admin/forms/(\d+)(?:/(edit|preview|publish|unpublish|duplicate|delete|submissions|export|reorder))?(?:/(\d+)(?:/(download|preview|delete))?)?$~', $path, $m)) {
        $id=(int)$m[1]; $action=$m[2]??''; $subId=(int)($m[3]??0); $subAction=$m[4]??'';
        $stmt=$pdo->prepare('SELECT * FROM forms WHERE id=:id');$stmt->execute(['id'=>$id]);$form=$stmt->fetch();
        if (!$form) { http_response_code(404); exit('Form not found.'); }
        if ($action==='' && $method==='POST') {
            verify_csrf();
            try {
                $title=trim((string)($_POST['title']??''));$slug=forms_slug((string)($_POST['slug']??''));
                if ($title===''||mb_strlen($title)>180) throw new InvalidArgumentException('Enter a form title of up to 180 characters.');
                if ($slug==='') throw new InvalidArgumentException('Enter a valid public slug.');
                $fields=forms_parse_editor_fields((string)($_POST['fields_json']??'[]'));
                $pdo->beginTransaction();
                $check=$pdo->prepare('SELECT id FROM forms WHERE slug=:slug AND id<>:id');$check->execute(['slug'=>$slug,'id'=>$id]);if($check->fetchColumn())throw new InvalidArgumentException('That slug is already in use.');
                $intent=(string)($_POST['intent']??'draft');$status=$intent==='current'?(string)$form['status']:(in_array($intent,['draft','published','unpublished'],true)?$intent:'draft');
                if($status==='published'&&$fields===[])throw new InvalidArgumentException('Add at least one field before publishing this form.');
                $settings=['require_login'=>!empty($_POST['require_login']),'allow_multiple'=>!empty($_POST['allow_multiple']),'success_message'=>mb_substr(trim((string)($_POST['success_message']??'Thank you for submitting the form.')),0,1000)];
                $update=$pdo->prepare('UPDATE forms SET title=:title,slug=:slug,description=:description,status=:status,settings=:settings,published_at=IF(:published="published",COALESCE(published_at,UTC_TIMESTAMP()),published_at) WHERE id=:id');
                $update->execute(['title'=>$title,'slug'=>$slug,'description'=>forms_sanitize_description((string)($_POST['description']??'')),'status'=>$status,'settings'=>json_encode($settings),'published'=>$status,'id'=>$id]);
                forms_save_fields($pdo,$id,$fields);$pdo->commit();forms_admin_notice('success','Form saved.');redirect_to('/admin/forms/'.$id.'/edit');
            } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack();$error=$e instanceof InvalidArgumentException?$e->getMessage():'We could not save the form. Please try again.'; if(!$e instanceof InvalidArgumentException)error_log('Form save failed: '.$e->getMessage());$form=array_merge($form,$_POST);$fields=isset($_POST['fields_json'])?(json_decode((string)$_POST['fields_json'],true)?:[]):forms_fetch_fields($pdo,$id); }
            ob_start();require DIURS_ROOT.'/views/auth/forms-editor.php';forms_admin_shell((string)ob_get_clean(),'Edit form',$user);
        }
        if ($action==='edit'&&$method==='GET') {$fields=forms_attach_response_counts($pdo,forms_fetch_fields($pdo,$id));ob_start();require DIURS_ROOT.'/views/auth/forms-editor.php';forms_admin_shell((string)ob_get_clean(),'Edit form',$user);}
        if ($action==='preview'&&$method==='GET') {$fields=forms_fetch_fields($pdo,$id);forms_render_public($form,$fields,[],[],true);}
        if (in_array($action,['publish','unpublish','duplicate','delete','reorder'],true)&&$method==='POST') {
            verify_csrf();
            if($action==='publish'){$n=(int)$pdo->query('SELECT COUNT(*) FROM form_fields WHERE form_id='.$id.' AND is_active=1')->fetchColumn();if($n===0){forms_admin_notice('error','Add at least one active field before publishing.');redirect_to('/admin/forms');}$pdo->prepare("UPDATE forms SET status='published',published_at=COALESCE(published_at,UTC_TIMESTAMP()) WHERE id=:id")->execute(['id'=>$id]);}
            elseif($action==='unpublish')$pdo->prepare("UPDATE forms SET status='unpublished' WHERE id=:id")->execute(['id'=>$id]);
            elseif($action==='delete'){forms_remove_uploads($pdo,$id);$pdo->prepare('DELETE FROM forms WHERE id=:id')->execute(['id'=>$id]);}
            elseif($action==='duplicate'){$pdo->beginTransaction();$pdo->prepare("INSERT INTO forms (title,slug,description,status,settings,created_by) VALUES (:title,:slug,:description,'draft',:settings,:user)")->execute(['title'=>mb_substr($form['title'].' (Copy)',0,180),'slug'=>substr($form['slug'].'-copy-'.bin2hex(random_bytes(3)),0,180),'description'=>$form['description'],'settings'=>$form['settings'],'user'=>$user['id']]);$new=(int)$pdo->lastInsertId();foreach(forms_fetch_fields($pdo,$id) as $field){$pdo->prepare('INSERT INTO form_fields (form_id,field_name,field_label,field_type,placeholder,help_text,default_value,is_required,is_active,sort_order,validation_rules) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute([$new,$field['field_name'],$field['field_label'],$field['field_type'],$field['placeholder'],$field['help_text'],$field['default_value'],$field['is_required'],$field['is_active'],$field['sort_order'],$field['validation_rules']]);$newField=(int)$pdo->lastInsertId();foreach($field['options'] as $option)$pdo->prepare('INSERT INTO form_field_options (field_id,option_label,option_value,sort_order) VALUES (?,?,?,?)')->execute([$newField,$option['option_label'],$option['option_value'],$option['sort_order']]);}$pdo->commit();}
            elseif($action==='reorder'){$ordered=(array)($_POST['order']??[]);$u=$pdo->prepare('UPDATE form_fields SET sort_order=:sort WHERE id=:field AND form_id=:form');foreach(array_values($ordered) as $sort=>$fieldId)$u->execute(['sort'=>$sort,'field'=>(int)$fieldId,'form'=>$id]);}
            forms_admin_notice('success',$action==='delete'?'Form deleted.':'Form updated.');redirect_to('/admin/forms');
        }
        if ($action==='submissions'&&$subId>0&&in_array($subAction,['download','preview'],true)&&$method==='GET') {$upload=forms_submission_upload($pdo,$id,$subId,(int)($_GET['file']??0));if($upload===false){http_response_code(404);exit('File not found.');}$json=$upload['data'];$file=$upload['path'];$filename=str_replace(['"',"\r","\n"],'_',basename((string)($json['original_name']??'document')));$extension=strtolower(pathinfo($filename,PATHINFO_EXTENSION));if($subAction==='preview'&&$extension==='docx')forms_render_docx_preview($file,$filename);$disposition=$subAction==='preview'?'inline':'attachment';if($subAction==='preview')header('X-Frame-Options: SAMEORIGIN');header('Content-Type: '.($json['mime']??'application/octet-stream'));header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');header('Content-Disposition: '.$disposition.'; filename="'.$filename.'"');header('Content-Length: '.filesize($file));readfile($file);exit;}
        if ($action==='submissions'&&$subId>0&&$subAction==='delete'&&$method==='POST') {verify_csrf();forms_remove_uploads($pdo,$id,$subId);$pdo->prepare('DELETE FROM form_submissions WHERE id=:submission AND form_id=:form')->execute(['submission'=>$subId,'form'=>$id]);forms_admin_notice('success','Submission deleted.');redirect_to('/admin/forms/'.$id.'/submissions');}
        if ($action==='submissions'&&$subId>0&&$subAction===''&&$method==='GET') {$s=$pdo->prepare('SELECT s.*,u.full_name FROM form_submissions s LEFT JOIN users u ON u.id=s.user_id WHERE s.id=:submission AND s.form_id=:form');$s->execute(['submission'=>$subId,'form'=>$id]);$submission=$s->fetch();if(!$submission){http_response_code(404);exit('Submission not found.');}$values=$pdo->prepare('SELECT v.*,f.field_label,f.field_type FROM form_submission_values v LEFT JOIN form_fields f ON f.id=v.field_id WHERE v.submission_id=:id ORDER BY v.id');$values->execute(['id'=>$subId]);$answers=$values->fetchAll();ob_start();require DIURS_ROOT.'/views/auth/forms-submission.php';forms_admin_shell((string)ob_get_clean(),'Submission details',$user);}
        if ($action==='submissions'&&$subId===0&&$method==='GET') {$q=trim((string)($_GET['q']??''));$page=max(1,(int)($_GET['page']??1));$per=25;$where='s.form_id=:form';$params=['form'=>$id];if($q!==''){$where.=' AND (CAST(s.id AS CHAR) LIKE :q_id OR u.full_name LIKE :q_name OR u.email LIKE :q_email)';$params['q_id']=$params['q_name']=$params['q_email']='%'.$q.'%';}$count=$pdo->prepare('SELECT COUNT(*) FROM form_submissions s LEFT JOIN users u ON u.id=s.user_id WHERE '.$where);$count->execute($params);$total=(int)$count->fetchColumn();$s=$pdo->prepare('SELECT s.*,u.full_name FROM form_submissions s LEFT JOIN users u ON u.id=s.user_id WHERE '.$where.' ORDER BY s.submitted_at DESC LIMIT '.$per.' OFFSET '.(($page-1)*$per));$s->execute($params);$submissions=$s->fetchAll();ob_start();require DIURS_ROOT.'/views/auth/forms-submissions.php';forms_admin_shell((string)ob_get_clean(),'Submissions',$user);}
        if ($action==='export'&&$method==='GET') {forms_export_csv($pdo,$id,(string)$form['slug']);}
    }
    if ($path==='/admin/forms/create'&&$method==='POST') {
        verify_csrf();try{$title=trim((string)($_POST['title']??''));$slug=forms_slug((string)($_POST['slug']??''));$fields=forms_parse_editor_fields((string)($_POST['fields_json']??'[]'));if($title===''||$slug==='')throw new InvalidArgumentException('Enter a title and valid slug.');$intent=(string)($_POST['intent']??'draft');if($intent==='published'&&$fields===[])throw new InvalidArgumentException('Add at least one field before publishing this form.');$pdo->beginTransaction();$pdo->prepare('INSERT INTO forms (title,slug,description,status,settings,created_by,published_at) VALUES (:title,:slug,:description,:status,:settings,:user,IF(:published="published",UTC_TIMESTAMP(),NULL))')->execute(['title'=>$title,'slug'=>$slug,'description'=>forms_sanitize_description((string)($_POST['description']??'')),'status'=>$intent==='published'?'published':'draft','settings'=>json_encode(['require_login'=>!empty($_POST['require_login']),'allow_multiple'=>!empty($_POST['allow_multiple']),'success_message'=>mb_substr(trim((string)($_POST['success_message']??'Thank you for submitting the form.')),0,1000)]),'user'=>$user['id'],'published'=>$intent]);$id=(int)$pdo->lastInsertId();forms_save_fields($pdo,$id,$fields);$pdo->commit();redirect_to('/admin/forms/'.$id.'/edit');}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e instanceof InvalidArgumentException?$e->getMessage():'Could not create the form. Check the slug is unique and try again.';if(!$e instanceof InvalidArgumentException)error_log('Form create failed: '.$e->getMessage());$form=$_POST+['id'=>0,'status'=>'draft','settings'=>[]];$fields=json_decode((string)($_POST['fields_json']??'[]'),true)?:[];ob_start();require DIURS_ROOT.'/views/auth/forms-editor.php';forms_admin_shell((string)ob_get_clean(),'Create form',$user);}
    }
    http_response_code(404);exit('Form page not found.');
}

function forms_export_csv(PDO $pdo, int $formId, string $slug): never
{
    $fields=forms_fetch_fields($pdo,$formId);$sub=$pdo->prepare('SELECT s.*,u.full_name FROM form_submissions s LEFT JOIN users u ON u.id=s.user_id WHERE s.form_id=:id ORDER BY s.submitted_at DESC');$sub->execute(['id'=>$formId]);$rows=$sub->fetchAll();
    $safe=static fn(string $value):string=>preg_match('/^[\s=+\-@]/u',$value)?"'".$value:$value;
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="'.preg_replace('/[^a-z0-9_-]/i','-', $slug).'-submissions.csv"');header('Cache-Control: no-store');$out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");$headers=['Submission ID','Submitted At','User'];foreach($fields as $field)$headers[]=$field['field_label'];$headers=array_map($safe,$headers);fputcsv($out,$headers,',','"','');
    $values=$pdo->prepare('SELECT v.field_id,v.value,f.field_type FROM form_submission_values v LEFT JOIN form_fields f ON f.id=v.field_id WHERE v.submission_id=:id');foreach($rows as $row){$values->execute(['id'=>$row['id']]);$answers=[];foreach($values->fetchAll() as $answer)$answers[(int)$answer['field_id']]=[$answer['value'],$answer['field_type']??''];$line=[(string)$row['id'],$row['submitted_at'],(string)($row['full_name']??'Guest')];foreach($fields as $field){[$v,$answerType]=$answers[(int)$field['id']]??['',''];$decoded=json_decode((string)$v,true);if($answerType==='password')$v='[secure value]';elseif(is_array($decoded))$v=isset($decoded['original_name'])?$decoded['original_name']:implode(', ',array_map('strval',$decoded));$line[]=$safe((string)$v);}fputcsv($out,$line,',','"','');}
    fclose($out);exit;
}

function forms_render_public(array $form, array $fields, array $errors=[], array $values=[], bool $preview=false, ?string $success=null): never
{
    $title=(string)$form['title'];$description='Submit a response to this DIURS form.';$htmlDescription=(string)($form['description']??'');$settings=json_decode((string)($form['settings']??''),true)?:[];$loginRequired=!$preview&&!empty($settings['require_login'])&&!is_authenticated();$errorList=$errors;$fieldMarkup=forms_render_fields($fields,$values,$errors,$preview);$now=time();$tokens=$_SESSION['_form_tokens'][$form['id']]??[];$_SESSION['_form_tokens'][$form['id']]=array_slice(array_filter($tokens,static fn($issued)=>is_int($issued)&&$issued>=$now-7200),-9,null,true);$token=bin2hex(random_bytes(32));$_SESSION['_form_tokens'][$form['id']][$token]=$now;
    $page='dynamic-form';$url=static fn(string $path):string=>app_url($path);$asset=static fn(string $path):string=>app_url('/public/assets/'.ltrim($path,'/'));$formDynamic=true;
    require DIURS_ROOT.'/views/layouts/public.php';exit;
}

function handle_forms_request(string $path, string $method): bool
{
    if (str_starts_with($path,'/admin/forms')) return forms_route_admin($path,$method);
    if (!preg_match('~^/forms/([a-z0-9-]+)$~',$path,$m)) return false;
    $pdo=db();$stmt=$pdo->prepare('SELECT * FROM forms WHERE slug=:slug');$stmt->execute(['slug'=>$m[1]]);$form=$stmt->fetch();
    if(!$form){http_response_code(404);return true;}
    if($form['status']!=='published') {http_response_code(410);$unavailable=true;require DIURS_ROOT.'/views/public/form-unavailable.php';return true;}
    $fields=forms_fetch_fields($pdo,(int)$form['id']);$settings=json_decode((string)$form['settings'],true)?:[];
    if($method==='POST'){
        verify_csrf();$token=(string)($_POST['_submission_token']??'');$issued=$_SESSION['_form_tokens'][$form['id']][$token]??0;
        if(!preg_match('/^[a-f0-9]{64}$/',$token)||!$issued||time()-(int)$issued>7200){$errors=['_form'=>'This form has expired or was already submitted. Please refresh and try again.'];forms_render_public($form,$fields,$errors,$_POST);}
        if(trim((string)($_POST['website']??''))!==''){unset($_SESSION['_form_tokens'][$form['id']][$token]);forms_render_public($form,$fields,[],[],false,(string)($settings['success_message']??'Thank you for submitting the form.'));}
        if(!empty($settings['require_login'])&&!is_authenticated()){$errors=['_form'=>'Please sign in before submitting this form.'];forms_render_public($form,$fields,$errors,$_POST);}
        if(empty($settings['allow_multiple'])&&is_authenticated()){$dupe=$pdo->prepare('SELECT id FROM form_submissions WHERE form_id=:form AND user_id=:user LIMIT 1');$dupe->execute(['form'=>$form['id'],'user'=>current_user()['id']]);if($dupe->fetchColumn()){$errors=['_form'=>'A response has already been received for your account.'];forms_render_public($form,$fields,$errors,$_POST);}}
        if(empty($settings['allow_multiple'])&&!is_authenticated()&&!empty($_SESSION['_submitted_forms'][$form['id']])){$errors=['_form'=>'A response has already been received from this browser.'];forms_render_public($form,$fields,$errors,$_POST);}
        $ipHash=hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown');$limit=$pdo->prepare('SELECT COUNT(*) FROM form_submissions WHERE form_id=:form AND ip_hash=:ip AND submitted_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 15 MINUTE)');$limit->execute(['form'=>$form['id'],'ip'=>$ipHash]);if((int)$limit->fetchColumn()>=10){$errors=['_form'=>'Too many attempts. Please try again later.'];forms_render_public($form,$fields,$errors,$_POST);}
        [$errors,$values]=forms_validate_submission($fields,$_POST,$_FILES);if($errors){forms_render_public($form,$fields,$errors,$values);}
        $uploadedPaths=[];try{$pdo->beginTransaction();$pdo->prepare('INSERT INTO form_submissions (form_id,user_id,ip_hash,user_agent,submission_token,submitted_at) VALUES (:form,:user,:ip,:agent,:token,UTC_TIMESTAMP())')->execute(['form'=>$form['id'],'user'=>current_user()['id']??null,'ip'=>$ipHash,'agent'=>substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,500),'token'=>hash('sha256',$token)]);$submissionId=(int)$pdo->lastInsertId();$insert=$pdo->prepare('INSERT INTO form_submission_values (submission_id,field_id,field_name,value) VALUES (:submission,:field,:name,:value)');$uploadDir=DIURS_ROOT.'/storage/form-uploads';if(!is_dir($uploadDir)&&!mkdir($uploadDir,0700,true)&&!is_dir($uploadDir))throw new RuntimeException('Upload directory unavailable');foreach($fields as $field){if(!array_key_exists($field['field_name'],$values))continue;$v=$values[$field['field_name']];if(is_array($v)&&isset($v['upload'])){$file=$v['upload'];$stored=bin2hex(random_bytes(24)).'.'.strtolower(pathinfo((string)$file['name'],PATHINFO_EXTENSION));$path=$uploadDir.'/'.$stored;if(!move_uploaded_file((string)$file['tmp_name'],$path))throw new RuntimeException('Could not store upload');$uploadedPaths[]=$path;$v=['stored_name'=>$stored,'original_name'=>$v['original_name'],'mime'=>$v['mime'],'size'=>(int)$file['size']];}$encoded=is_array($v)?json_encode($v,JSON_UNESCAPED_UNICODE):(string)$v;if($field['field_type']==='password')$encoded=password_hash((string)$encoded,PASSWORD_DEFAULT);$insert->execute(['submission'=>$submissionId,'field'=>$field['id'],'name'=>$field['field_name'],'value'=>$encoded]);}$pdo->commit();unset($_SESSION['_form_tokens'][$form['id']][$token]);if(empty($settings['allow_multiple'])&&!is_authenticated())$_SESSION['_submitted_forms'][$form['id']]=true;$success=(string)($settings['success_message']??'Thank you for submitting the form.');forms_render_public($form,$fields,[],[],false,$success);}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();foreach($uploadedPaths as $path)if(is_file($path))@unlink($path);error_log('Form submission failed: '.$e->getMessage());$errors=['_form'=>'We could not save your response. Please try again.'];forms_render_public($form,$fields,$errors,$values);}
    }
    forms_render_public($form,$fields);
    return true;
}
