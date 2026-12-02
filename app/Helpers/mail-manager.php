<?php
declare(strict_types=1);

function mail_address(mixed $value): ?string
{
    $email = strtolower(trim((string) $value));
    return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
}

function mail_clean_body(string $html): string
{
    if (strlen($html) > 60000 || !mb_check_encoding($html, 'UTF-8')) {
        throw new DomainException('Use up to 60 KB of formatted message text.');
    }
    $doc = new DOMDocument();
    $doc->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>',
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $allowed = ['p','div','br','b','strong','i','em','u','strike','s','h2','h3','ul','ol','li','blockquote','a'];
    $render = static function (DOMNode $node) use (&$render, $allowed): string {
        if ($node instanceof DOMText) {
            return h($node->nodeValue ?? '');
        }
        if (!$node instanceof DOMElement) {
            return '';
        }
        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script','style','iframe','object','svg','math','template'], true)) {
            return '';
        }
        $body = '';
        foreach ($node->childNodes as $child) {
            $body .= $render($child);
        }
        if (!in_array($tag, $allowed, true)) {
            return $body;
        }
        if ($tag === 'br') {
            return '<br>';
        }
        $attributes = '';
        if ($tag === 'a') {
            $url = trim($node->getAttribute('href'));
            if (!preg_match('~^https?://~i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
                return $body;
            }
            $attributes = ' href="' . h($url) . '"';
        }
        return '<' . $tag . $attributes . '>' . $body . '</' . $tag . '>';
    };
    $body = $doc->getElementsByTagName('body')->item(0);
    return $body === null ? '' : $render($body);
}

function mail_query(PDO $pdo, string $sql, array $args = []): PDOStatement
{
    $statement = $pdo->prepare($sql);
    $statement->execute($args);
    return $statement;
}

function mail_source(PDO $pdo, string $source, int $sourceId, int $fieldId): string
{
    if ($source === 'students') {
        return 'Students';
    }
    if ($source === 'contacts') {
        return 'Contact messages';
    }
    if ($source === 'forms') {
        $label = mail_query($pdo, "SELECT f.title FROM forms f JOIN form_fields e ON e.form_id=f.id
            WHERE f.id=? AND e.id=? AND e.field_type='email'", [$sourceId, $fieldId])->fetchColumn();
        if ($label !== false) {
            return (string) $label;
        }
    }
    throw new DomainException('Choose a form and a valid email field.');
}

/** Current source records only. Each form recipient is tied to an explicitly selected email field. */
function mail_audience(string $source, int $sourceId, int $fieldId): array
{
    return match ($source) {
        'students' => ["SELECT id, full_name AS name, email, student_id AS detail,
            CASE WHEN is_active=0 THEN 'Inactive account' WHEN email_verified_at IS NULL THEN 'Unverified email' ELSE '' END AS problem FROM students", []],
        'forms' => ["SELECT s.id, COALESCE(u.full_name, CONCAT('Submission #',s.id)) AS name,
            v.email, s.submitted_at AS detail, '' AS problem FROM form_submissions s
            LEFT JOIN users u ON u.id=s.user_id LEFT JOIN (
                SELECT v.submission_id, MAX(v.value) AS email FROM form_submission_values v
                JOIN form_fields e ON e.id=v.field_id AND e.field_type='email'
                WHERE v.field_id=? GROUP BY v.submission_id
            ) v ON v.submission_id=s.id WHERE s.form_id=?", [$fieldId, $sourceId]],
        'contacts' => ["SELECT id, full_name AS name, email, subject AS detail, '' AS problem FROM contact_messages", []],
        default => throw new DomainException('Choose a recipient source.'),
    };
}

function mail_audience_filter(string $source, int $sourceId, int $fieldId, string $search, int $campaignId): array
{
    [$audience, $args] = mail_audience($source, $sourceId, $fieldId);
    $sql = "FROM ($audience) a WHERE 1=1";
    if ($search !== '') {
        $sql .= " AND LOCATE(?, CONCAT_WS(' ',a.name,a.email,a.detail)) > 0";
        $args[] = $search;
    }
    if ($campaignId > 0) {
        $sql .= " AND NOT EXISTS (SELECT 1 FROM mail_deliveries d
            WHERE d.campaign_id=? AND d.email=LOWER(REGEXP_REPLACE(a.email, '^[[:space:]]+|[[:space:]]+$', '')))
            AND NOT EXISTS (SELECT 1 FROM mail_deliveries d WHERE d.campaign_id=? AND d.recipient_id=a.id)";
        $args[] = $campaignId;
        $args[] = $campaignId;
    }
    return [$sql, $args];
}

function mail_recipient_problem(array $row): string
{
    return $row['problem'] ?: (mail_address($row['email']) === null ? 'Missing or invalid email' : '');
}

function mail_next_recipients(PDO $pdo, string $sql, array $args, array $ids, int $limit, bool $oldestFirst): array
{
    if ($ids) {
        $sql .= ' AND a.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $args = array_merge($args, $ids);
    }
    $comparison = $oldestFirst ? '>' : '<';
    $direction = $oldestFirst ? 'ASC' : 'DESC';
    $cursor = $oldestFirst ? 0 : PHP_INT_MAX;
    $selected = [];
    do {
        $rows = mail_query($pdo, "SELECT a.* $sql AND a.id $comparison ? ORDER BY a.id $direction LIMIT 500",
            [...$args, $cursor])->fetchAll();
        foreach ($rows as $row) {
            $cursor = $row['id'];
            if (mail_recipient_problem($row) !== '') {
                continue;
            }
            $selected[mail_address($row['email'])] ??= $row;
            if (count($selected) >= $limit) {
                return $selected;
            }
        }
    } while (count($rows) === 500);
    return $selected;
}
