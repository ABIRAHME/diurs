<?php
declare(strict_types=1);

const FORM_FIELD_TYPES = ['text', 'textarea', 'number', 'email', 'phone', 'password', 'select', 'radio', 'checkbox', 'checkboxes', 'date', 'time', 'datetime-local', 'file', 'url', 'hidden'];

function forms_fetch_fields(PDO $pdo, int $formId): array
{
    $statement = $pdo->prepare('SELECT * FROM form_fields WHERE form_id = :id ORDER BY sort_order, id');
    $statement->execute(['id' => $formId]);
    $fields = $statement->fetchAll();
    if ($fields === []) return [];
    $ids = array_map(static fn(array $field): int => (int) $field['id'], $fields);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $options = $pdo->prepare("SELECT * FROM form_field_options WHERE field_id IN ({$marks}) ORDER BY sort_order, id");
    $options->execute($ids);
    $byField = [];
    foreach ($options->fetchAll() as $option) $byField[(int) $option['field_id']][] = $option;
    foreach ($fields as &$field) {
        $field['options'] = $byField[(int) $field['id']] ?? [];
        $field['validation'] = json_decode((string) ($field['validation_rules'] ?? ''), true) ?: [];
    }
    unset($field);
    return $fields;
}

function forms_sanitize_description(string $html): string
{
    $html = mb_substr($html, 0, 20000);
    if (!class_exists(DOMDocument::class)) return nl2br(h(strip_tags($html)));
    $dom = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $allowed = ['div', 'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'a', 'blockquote'];
    $dropWithContent = ['script','style','iframe','object','embed','svg','math','noscript'];
    $clean = static function (DOMNode $node) use (&$clean, $allowed, $dropWithContent): void {
        for ($child = $node->firstChild; $child !== null;) {
            $next = $child->nextSibling;
            if ($child instanceof DOMElement) {
                if (in_array(strtolower($child->tagName), $dropWithContent, true)) {
                    $node->removeChild($child);
                } elseif (!in_array(strtolower($child->tagName), $allowed, true)) {
                    while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                    $node->removeChild($child);
                } else {
                    $href = strtolower($child->tagName) === 'a' ? trim((string) $child->getAttribute('href')) : '';
                    $alignment = preg_match('/text-align\s*:\s*(left|center|right|justify)\s*;?/i', (string)$child->getAttribute('style'), $alignmentMatch) ? strtolower($alignmentMatch[1]) : '';
                    foreach (iterator_to_array($child->attributes) as $attribute) $child->removeAttribute($attribute->name);
                    if ($alignment !== '' && in_array(strtolower($child->tagName), ['p','div','h2','h3','h4'], true)) $child->setAttribute('style', 'text-align: ' . $alignment . ';');
                    if (strtolower($child->tagName) === 'a') {
                        if (preg_match('~^(https?://|mailto:)~i', $href)) {
                            $child->setAttribute('href', $href);
                            $child->setAttribute('rel', 'nofollow noopener noreferrer');
                        }
                    }
                    $clean($child);
                }
            }
            $child = $next;
        }
    };
    $root = $dom->getElementsByTagName('div')->item(0);
    if ($root) $clean($root);
    $output = '';
    if ($root) foreach ($root->childNodes as $child) $output .= $dom->saveHTML($child);
    return $output;
}

function forms_render_fields(array $fields, array $values = [], array $errors = [], bool $preview = false): string
{
    ob_start();
    foreach ($fields as $field) {
        if (!(bool) $field['is_active']) continue;
        $name = (string) $field['field_name'];
        $type = (string) $field['field_type'];
        $id = 'field-' . (int) $field['id'];
        $label = (string) $field['field_label'];
        $required = (bool) $field['is_required'];
        $value = $type === 'password' ? '' : ($values[$name] ?? $field['default_value'] ?? '');
        $error = $errors[$name] ?? '';
        $validation = $field['validation'] ?? [];
        $common = 'block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100';
        if ($type === 'hidden') { ?><input type="hidden" name="<?= h($name) ?>" value="<?= h((string) $value) ?>"><?php continue; }
        ?><div class="space-y-2" data-form-field="<?= h($name) ?>">
          <?php if (in_array($type, ['radio','checkboxes'], true)): ?><p id="<?= h($id) ?>-label" class="block text-sm font-semibold text-slate-800"><?= h($label) ?><?php if ($required): ?> <span class="text-rose-600" aria-hidden="true">*</span><span class="sr-only"> (required)</span><?php endif; ?></p><?php elseif ($type !== 'checkbox'): ?><label for="<?= h($id) ?>" class="block text-sm font-semibold text-slate-800"><?= h($label) ?><?php if ($required): ?> <span class="text-rose-600" aria-hidden="true">*</span><span class="sr-only"> (required)</span><?php endif; ?></label><?php endif; ?>
          <?php if ($type === 'textarea'): ?><textarea id="<?= h($id) ?>" name="<?= h($name) ?>" rows="4" class="<?= $common ?>" placeholder="<?= h((string) ($field['placeholder'] ?? '')) ?>" <?= isset($validation['min_length']) ? 'minlength="' . h((string)$validation['min_length']) . '"' : '' ?> <?= isset($validation['max_length']) ? 'maxlength="' . h((string)$validation['max_length']) . '"' : '' ?> <?= $required ? 'required' : '' ?> <?= $preview ? 'disabled' : '' ?>><?= h((string) $value) ?></textarea>
          <?php elseif (in_array($type, ['select', 'radio', 'checkboxes', 'checkbox'], true)): ?>
            <?php if ($type === 'select'): ?><select id="<?= h($id) ?>" name="<?= h($name) ?>" class="<?= $common ?>" <?= $required ? 'required' : '' ?> <?= $preview ? 'disabled' : '' ?>><option value="">Choose an option</option><?php foreach ($field['options'] as $option): ?><option value="<?= h($option['option_value']) ?>" <?= (string) $value === $option['option_value'] ? 'selected' : '' ?>><?= h($option['option_label']) ?></option><?php endforeach; ?></select>
            <?php else: ?><fieldset id="<?= h($id) ?>" class="space-y-2" <?= in_array($type, ['radio','checkboxes'], true) ? 'aria-labelledby="' . h($id) . '-label"' : '' ?> <?php if ($required): ?>aria-required="true"<?php endif; ?>><legend class="sr-only"><?= h($label) ?></legend>
              <?php if ($type === 'checkbox'): ?><label class="flex items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm"><input type="checkbox" name="<?= h($name) ?>" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500" <?= $value ? 'checked' : '' ?> <?= $required ? 'required' : '' ?> <?= $preview ? 'disabled' : '' ?>><span><?= h((string) ($field['placeholder'] ?: $label)) ?><?php if ($required): ?> <span class="text-rose-600" aria-hidden="true">*</span><span class="sr-only"> (required)</span><?php endif; ?></span></label>
              <?php else: foreach ($field['options'] as $index => $option): $choiceId = $id . '-' . $index; $checked = $type === 'radio' ? (string) $value === $option['option_value'] : in_array($option['option_value'], (array) $value, true); ?><label for="<?= h($choiceId) ?>" class="flex items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm"><input id="<?= h($choiceId) ?>" type="<?= $type === 'radio' ? 'radio' : 'checkbox' ?>" name="<?= h($name) ?><?= $type === 'checkboxes' ? '[]' : '' ?>" value="<?= h($option['option_value']) ?>" class="mt-0.5 h-4 w-4 border-slate-300 text-blue-700 focus:ring-blue-500" <?= $checked ? 'checked' : '' ?> <?= $required && $type === 'radio' ? 'required' : '' ?> <?= $preview ? 'disabled' : '' ?>><span><?= h($option['option_label']) ?></span></label><?php endforeach; endif; ?>
            </fieldset><?php endif; ?>
          <?php else: $inputType = $type === 'phone' ? 'tel' : ($type === 'datetime-local' ? 'datetime-local' : $type); ?><input id="<?= h($id) ?>" type="<?= h($inputType) ?>" name="<?= h($name) ?>" value="<?= h((string) $value) ?>" class="<?= $common ?>" placeholder="<?= h((string) ($field['placeholder'] ?? '')) ?>" <?php if ($type === 'number'): ?>step="<?= h((string) ($validation['step'] ?? 'any')) ?>"<?php endif; ?> <?php $minimum=$type==='number'?($validation['min']??null):($validation['min_length']??null); $maximum=$type==='number'?($validation['max']??null):($validation['max_length']??null); if($minimum!==null): ?><?= $type === 'number' ? 'min' : 'minlength' ?>="<?= h((string) $minimum) ?>"<?php endif; ?> <?php if($maximum!==null): ?><?= $type === 'number' ? 'max' : 'maxlength' ?>="<?= h((string) $maximum) ?>"<?php endif; ?> <?= $required ? 'required' : '' ?> <?= $preview ? 'disabled' : '' ?> <?= $type === 'file' ? 'accept="' . h(implode(',', array_map(static fn(string $ext): string => '.' . $ext, $validation['extensions'] ?? []))) . '"' : '' ?>><?php endif; ?>
          <?php if (!empty($field['help_text'])): ?><p class="text-xs leading-5 text-slate-500" id="<?= h($id) ?>-help"><?= h($field['help_text']) ?></p><?php endif; ?>
          <?php if ($error !== ''): ?><p class="text-sm font-medium text-rose-700" role="alert"><?= h($error) ?></p><?php endif; ?>
        </div><?php
    }
    return (string) ob_get_clean();
}

function forms_validate_submission(array $fields, array $post, array $files): array
{
    $errors = []; $values = [];
    foreach ($fields as $field) {
        if (!(bool) $field['is_active']) continue;
        $name = (string) $field['field_name']; $type = (string) $field['field_type']; $required = (bool) $field['is_required']; $rules = $field['validation'] ?? [];
        if ($type === 'file') {
            $file = $files[$name] ?? null;
            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { if ($required) $errors[$name] = 'Please choose a file.'; $values[$name] = ''; continue; }
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) { $errors[$name] = 'The file could not be uploaded.'; continue; }
            $max = min(20, max(1, (int) ($rules['max_mb'] ?? 5))) * 1024 * 1024;
            $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)); $allowed = $rules['extensions'] ?? ['pdf', 'jpg', 'jpeg', 'png'];
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
            $mimeMap = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp','pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if ((int) $file['size'] > $max || !in_array($ext, $allowed, true) || !isset($mimeMap[$ext]) || $mime !== $mimeMap[$ext]) { $errors[$name] = 'Choose a permitted file type within the size limit.'; continue; }
            $values[$name] = ['upload' => $file, 'original_name' => mb_substr(basename((string) $file['name']), 0, 255), 'mime' => $mime]; continue;
        }
        $raw = $type === 'hidden' ? (string) ($field['default_value'] ?? '') : ($post[$name] ?? ($type === 'checkboxes' ? [] : ''));
        if ($type === 'checkboxes') {
            $raw = is_array($raw) ? array_values(array_unique(array_map('strval', $raw))) : [];
            $allowed = array_column($field['options'], 'option_value');
            if (array_diff($raw, $allowed)) $errors[$name] = 'Choose valid options.';
            if ($required && $raw === []) $errors[$name] = 'Choose at least one option.';
            $values[$name] = $raw; continue;
        }
        if (is_array($raw)) { $errors[$name] = 'Enter a valid value.'; continue; }
        $value = trim((string) $raw);
        if (mb_strlen($value) > 50000) { $errors[$name] = 'This response is too long.'; continue; }
        if ($type === 'checkbox') $value = isset($post[$name]) ? '1' : '';
        if ($required && $value === '') $errors[$name] = 'This field is required.';
        if ($value !== '') {
            if (in_array($type, ['select', 'radio'], true) && !in_array($value, array_column($field['options'], 'option_value'), true)) $errors[$name] = 'Choose a valid option.';
            if ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) $errors[$name] = 'Enter a valid email address.';
            if ($type === 'url' && !filter_var($value, FILTER_VALIDATE_URL)) $errors[$name] = 'Enter a valid URL.';
            if ($type === 'number' && !is_numeric($value)) $errors[$name] = 'Enter a valid number.';
            if ($type === 'date' && !forms_valid_date($value, 'Y-m-d')) $errors[$name] = 'Enter a valid date.';
            if ($type === 'time' && !forms_valid_date($value, 'H:i')) $errors[$name] = 'Enter a valid time.';
            if ($type === 'datetime-local' && !forms_valid_date($value, 'Y-m-d\TH:i')) $errors[$name] = 'Enter a valid date and time.';
            if ($type === 'password' && strlen($value) > 72) $errors[$name] = 'Use a password of 72 characters or fewer.';
            if ($type === 'number' && is_numeric($value)) {
                if (isset($rules['min']) && (float)$value < (float)$rules['min']) $errors[$name] = 'Enter a value at or above ' . $rules['min'] . '.';
                if (isset($rules['max']) && (float)$value > (float)$rules['max']) $errors[$name] = 'Enter a value at or below ' . $rules['max'] . '.';
            }
            if (in_array($type, ['text','textarea','password','phone'], true)) {
                $len = mb_strlen($value);
                if (isset($rules['min_length']) && $len < (int)$rules['min_length']) $errors[$name] = 'Enter at least ' . (int)$rules['min_length'] . ' characters.';
                if (isset($rules['max_length']) && $len > (int)$rules['max_length']) $errors[$name] = 'Enter no more than ' . (int)$rules['max_length'] . ' characters.';
            }
        }
        $values[$name] = $value;
    }
    return [$errors, $values];
}

function forms_valid_date(string $value, string $format): bool
{
    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    $errors = DateTimeImmutable::getLastErrors();
    return $date instanceof DateTimeImmutable && $date->format($format) === $value
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
}
