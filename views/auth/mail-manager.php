<?php
$mailUrl = static fn(array $params = []): string => app_url('/admin/mail' . ($params ? '?' . http_build_query($params) : ''));
$params = ['tab' => $tab];
if ($campaignId) {
    $params['campaign'] = $campaignId;
} elseif ($tab === 'forms' && $form) {
    $params['form'] = $form['id'];
    if ($fieldId) {
        $params['field'] = $fieldId;
    }
} elseif ($reply) {
    $params['reply'] = $reply['id'];
}
$canCompose = !$error && ($tab === 'students' || ($tab === 'forms' && $form && $fieldId) || $reply);
$showSearch = !$error && !$reply && !($tab === 'forms' && $form && !$fieldId);
$panel = 'mail-panel';
?>
<link rel="stylesheet" href="<?= h(app_url('/public/assets/css/mail-manager.css')) ?>?v=<?= filemtime(DIURS_ROOT . '/public/assets/css/mail-manager.css') ?>">
<script src="<?= h(app_url('/public/assets/js/mail-manager.js')) ?>?v=<?= filemtime(DIURS_ROOT . '/public/assets/js/mail-manager.js') ?>" defer></script>

<div class="mail-manager">
    <h1>Mail management</h1>
    <nav class="mail-tabs" aria-label="Mail management">
        <?php foreach (['students'=>'Students','forms'=>'Form submissions','contacts'=>'Contact messages','history'=>'History'] as $key=>$label): ?>
            <a href="<?= h($mailUrl(['tab'=>$key])) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($notice): ?><p class="mail-notice" role="status"><?= h($notice) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="mail-error" role="alert"><?= h($error) ?></p><?php endif; ?>

    <?php if ($tab === 'history' && !$error): ?>
        <?php if (!$worker || $worker['stale']): ?>
            <p class="mail-error" role="status">No recent queue worker activity. Check the cPanel cron job if deliveries are pending.</p>
        <?php elseif ($worker['last_error']): ?>
            <p class="mail-error" role="status"><?= h($worker['last_error']) ?></p>
        <?php else: ?>
            <p>Queue last checked <?= h(contact_message_date($worker['checked_at'])) ?>.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($tab === 'history' && $campaign): ?>
        <section class="<?= $panel ?>">
            <a href="<?= h($mailUrl(['tab'=>'history'])) ?>">All campaigns</a>
            <h2><?= h($campaign['subject']) ?></h2>
            <p><?= h($campaign['source_label']) ?> · Created by <?= h($campaign['author'] ?? 'Former admin') ?> · <?= h(contact_message_date($campaign['created_at'])) ?></p>
            <div class="mail-actions">
                <?php foreach ($statuses as $key=>$label): ?>
                    <span class="mail-pill" data-status="<?= h($key) ?>"><?= h($label) ?> <?= (int) ($summary[$key] ?? 0) ?></span>
                <?php endforeach; ?>
            </div>
            <details><summary>View message</summary><div class="mail-rich"><?= $campaign['body_html'] ?></div></details>
            <?php if ($campaign['source'] !== 'contacts'): ?>
                <a class="mail-primary" href="<?= h($mailUrl(['tab'=>$campaign['source'],'campaign'=>$campaignId])) ?>">Send to remaining recipients</a>
            <?php endif; ?>
        </section>
    <?php elseif ($tab === 'forms' && $form): ?>
        <section class="<?= $panel ?>">
            <?php if (!$campaign): ?><a href="<?= h($mailUrl(['tab'=>'forms'])) ?>">All forms</a><?php endif; ?>
            <h2><?= h($form['title']) ?></h2>
            <?php if (!$fields): ?>
                <p>No email fields are available for this form.</p>
            <?php elseif (!$campaign && count($fields) > 1): ?>
                <form action="<?= h($mailUrl()) ?>" method="get" class="mail-actions">
                    <input type="hidden" name="tab" value="forms"><input type="hidden" name="form" value="<?= (int) $form['id'] ?>">
                    <label for="mail-field">Recipient email field</label>
                    <select id="mail-field" name="field" required>
                        <option value="">Choose an email field</option>
                        <?php foreach ($fields as $field): ?>
                            <option value="<?= (int) $field['id'] ?>" <?= (int) $field['id'] === $fieldId ? 'selected' : '' ?>><?= h($field['field_label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Show submissions</button>
                </form>
            <?php endif; ?>
        </section>
    <?php elseif ($reply): ?>
        <section class="<?= $panel ?>">
            <a href="<?= h($mailUrl(['tab'=>'contacts'])) ?>">All contact messages</a>
            <h2><?= h($reply['subject']) ?></h2>
            <p><?= h($reply['full_name']) ?> · <?= h($reply['email']) ?> · <?= h(contact_message_date($reply['created_at'])) ?></p>
            <blockquote><?= nl2br(h($reply['message'])) ?></blockquote>
            <?php if (mail_address($reply['email']) === null): ?>
                <p class="mail-error">This message has an invalid sender address.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($campaign && $tab !== 'history' && !$error): ?>
        <section class="<?= $panel ?>">
            <a href="<?= h($mailUrl(['tab'=>'history','campaign'=>$campaignId])) ?>">Back to campaign history</a>
            <h2>Continue <?= h($campaign['subject']) ?></h2>
            <p>Addresses already queued for this campaign are excluded. The subject and message stay the same for each batch.</p>
        </section>
    <?php endif; ?>

    <?php if ($showSearch): ?>
    <section class="<?= $panel ?>" id="mail-results" data-search="<?= h($search) ?>">
        <h2><?= $tab === 'history' ? ($campaign ? 'Recipient delivery history' : 'Campaign history') : ($tab === 'forms' && !$form ? 'Choose a form' : ($tab === 'contacts' ? 'Choose a message' : 'Choose recipients')) ?></h2>
        <form class="mail-actions" id="mail-search" method="get" action="<?= h($mailUrl()) ?>">
            <?php foreach ($params as $key=>$value): ?><input type="hidden" name="<?= h($key) ?>" value="<?= h((string) $value) ?>"><?php endforeach; ?>
            <label for="mail-q">Search</label>
            <input type="search" id="mail-q" name="q" maxlength="150" value="<?= h($search) ?>">
            <?php if ($tab === 'history' && $campaign): ?>
                <label for="mail-status">Delivery status</label>
                <select id="mail-status" name="status">
                    <option value="">All statuses</option>
                    <?php foreach ($statuses as $key=>$label): ?>
                        <option value="<?= h($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <button type="submit">Search</button>
        </form>
        <?php if (!$rows): ?>
            <p>No results found.</p>
        <?php else: ?>
            <div class="mail-table"><table>
            <?php if ($tab === 'history' && $campaign): ?>
                <thead><tr><th scope="col">Recipient</th><th scope="col">Status</th><th scope="col">Attempts</th><th scope="col">Last update</th></tr></thead><tbody>
                <?php foreach ($rows as $row): ?>
                    <tr><td><?= h($row['recipient_name']) ?><small><?= h($row['email']) ?></small></td>
                        <td><span class="mail-pill" data-status="<?= h($row['status']) ?>"><?= h($statuses[$row['status']]) ?></span>
                            <?php if ($row['last_error']): ?><small><?= h($row['last_error']) ?></small><?php endif; ?></td>
                        <td><?= (int) $row['attempts'] ?></td><td><?= h(contact_message_date($row['sent_at'] ?? $row['attempted_at'] ?? $row['created_at'])) ?></td></tr>
                <?php endforeach; ?>
            <?php elseif ($tab === 'history'): ?>
                <thead><tr><th scope="col">Subject</th><th scope="col">Source</th><th scope="col">Recipients</th><th scope="col">Created</th></tr></thead><tbody>
                <?php foreach ($rows as $row): ?>
                    <tr><td><a href="<?= h($mailUrl(['tab'=>'history','campaign'=>$row['id']])) ?>"><?= h($row['subject']) ?></a></td>
                        <td><?= h($row['source_label']) ?></td><td><?= (int) $row['total'] ?></td><td><?= h(contact_message_date($row['created_at'])) ?></td></tr>
                <?php endforeach; ?>
            <?php elseif ($tab === 'forms' && !$form): ?>
                <thead><tr><th scope="col">Form</th><th scope="col">Status</th></tr></thead><tbody>
                <?php foreach ($rows as $row): ?>
                    <tr><td><a href="<?= h($mailUrl(['tab'=>'forms','form'=>$row['id']])) ?>"><?= h($row['title']) ?></a></td><td><?= h(ucfirst($row['status'])) ?></td></tr>
                <?php endforeach; ?>
            <?php else: ?>
                <thead><tr>
                    <?php if ($tab !== 'contacts'): ?><th scope="col"><input type="checkbox" id="mail-page-select" aria-label="Select eligible recipients on this page"></th><?php endif; ?>
                    <th scope="col"><?= $tab === 'contacts' ? 'Sender' : 'Recipient' ?></th>
                    <th scope="col"><?= h(['contacts'=>'Subject','students'=>'Student ID','forms'=>'Submitted'][$tab]) ?></th>
                    <th scope="col"><?= $tab === 'contacts' ? 'Action' : 'Email status' ?></th>
                </tr></thead><tbody>
                <?php foreach ($rows as $row): $problem = mail_recipient_problem($row); ?>
                    <tr>
                    <?php if ($tab !== 'contacts'): ?>
                        <td><input type="checkbox" class="mail-recipient" value="<?= (int) $row['id'] ?>" aria-label="Select <?= h($row['name']) ?>" <?= $problem !== '' ? 'disabled' : '' ?>></td>
                    <?php endif; ?>
                    <td><?= h($row['name']) ?><small><?= h($row['email'] ?? '') ?></small></td>
                    <td><?php if ($tab === 'forms'): ?>
                        <a href="<?= h(app_url('/admin/forms/' . $sourceId . '/submissions/' . (int) $row['id'])) ?>"><?= h(contact_message_date($row['detail'])) ?></a>
                        <?php else: ?><?= h($row['detail']) ?><?php endif; ?></td>
                    <td><?php if ($tab === 'contacts'): ?>
                        <a href="<?= h($mailUrl(['tab'=>'contacts','reply'=>$row['id']])) ?>">View and reply</a>
                    <?php else: ?><?= h($problem ?: ($tab === 'students' ? 'Verified' : 'Valid format')) ?><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody></table></div>
        <?php endif; ?>
        <nav class="mail-pagination" aria-label="Results pagination">
            <span><?= number_format($count) ?> results · Page <?= $page ?> of <?= $pages ?></span>
            <div class="mail-actions">
                <?php foreach ([$page-1=>'Previous',$page+1=>'Next'] as $number=>$label): ?>
                    <?php if ($number >= 1 && $number <= $pages): ?>
                        <a data-mail-page href="<?= h($mailUrl($params + ['q'=>$search,'status'=>$status,'page'=>$number])) ?>"><?= h($label) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </nav>
    </section>
    <?php endif; ?>

    <?php if ($canCompose && (!$reply || mail_address($reply['email']) !== null)): ?>
    <section class="<?= $panel ?>">
        <h2><?= $reply ? 'Write a reply' : ($campaign ? 'Queue another batch' : 'Compose email') ?></h2>
        <noscript><p class="mail-error">Enable JavaScript to compose and queue mail.</p></noscript>
        <form id="mail-compose" method="post" action="<?= h($mailUrl($params)) ?>" data-reply="<?= (int) ($reply['id'] ?? 0) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="request_token" value="<?= h($requestToken) ?>">
            <input type="hidden" name="body">
            <?php if (!$reply): ?>
                <div class="mail-actions">
                    <label for="mail-mode">Recipients to queue</label>
                    <select id="mail-mode" name="mode">
                        <option value="selected">Checked recipients</option>
                        <?php foreach ([50,100,500,1000] as $size): ?><option value="<?= $size ?>">Next <?= number_format($size) ?> eligible</option><?php endforeach; ?>
                        <option value="all">All eligible results (up to 1,000)</option>
                    </select>
                    <button type="button" id="mail-clear">Clear checked recipients</button>
                </div>
                <p id="mail-selection" role="status"></p>
                <label id="mail-consent"><input type="checkbox" name="consent" value="1"> I confirm these recipients opted in to receive this email. For mass mailings, I have confirmed double opt-in.</label>
            <?php endif; ?>
            <?php if (!$campaign): ?>
                <label for="mail-subject">Subject</label>
                <input id="mail-subject" name="subject" maxlength="180" required value="<?= h($reply ? 'Re: ' . $reply['subject'] : '') ?>">
                <span id="mail-body-label">Message</span>
                <div class="mail-toolbar" role="group" aria-label="Message formatting">
                    <?php foreach (['bold'=>'Bold','italic'=>'Italic','underline'=>'Underline','h2'=>'Heading','h3'=>'Subheading','insertUnorderedList'=>'Bullets','insertOrderedList'=>'Numbered list','createLink'=>'Link','removeFormat'=>'Clear formatting'] as $command=>$label): ?>
                        <button type="button" data-format="<?= h($command) ?>"><?= h($label) ?></button>
                    <?php endforeach; ?>
                </div>
                <div id="mail-editor" class="mail-rich" role="textbox" aria-multiline="true" aria-labelledby="mail-body-label" contenteditable="true"></div>
            <?php endif; ?>
            <p id="mail-submit-feedback" role="alert" hidden></p>
            <button class="mail-primary" type="submit" disabled><?= $reply ? 'Queue reply' : 'Queue email' ?></button>
        </form>
    </section>
    <?php endif; ?>
</div>
