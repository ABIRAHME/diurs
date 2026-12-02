<?php $notice = students_flash(); ?>
<div class="mb-7"><a href="<?= h(app_url('/admin/students')) ?>" class="students-back">← Back to students</a><p class="mt-5 text-sm font-semibold text-diurs-500">STUDENT ACCOUNT</p><h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-slate-900">Edit student</h1><p class="mt-2 text-sm text-slate-500">Update profile information and account access.</p></div>
<?php if ($notice): ?><div class="students-toast" role="status" aria-live="polite" data-toast><?= h($notice) ?><button type="button" aria-label="Dismiss notification" data-toast-close>×</button></div><?php endif; ?>
<?php if ($errors): ?><div class="students-errors" role="alert"><strong>Review these details</strong><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="students-editor" method="post" action="<?= h(app_url('/admin/students/' . (int) $student['id'] . '/edit')) ?>">
  <?= csrf_field() ?>
  <div class="students-editor-heading"><div><h2>Profile details</h2><p>Created <?= h((new DateTimeImmutable((string) $student['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('M j, Y')) ?></p></div><span class="students-pill <?= (bool) $student['is_active'] ? 'is-active' : 'is-inactive' ?>"><i></i><?= (bool) $student['is_active'] ? 'Active account' : 'Suspended account' ?></span></div>
  <div class="students-fields">
    <label>Full name<input name="full_name" value="<?= h((string) $student['full_name']) ?>" maxlength="120" required autocomplete="name"></label>
    <label>Student ID<input name="student_id" value="<?= h((string) $student['student_id']) ?>" maxlength="40" required></label>
    <label>Department<input name="department_name" value="<?= h((string) $student['department_name']) ?>" maxlength="120" required></label>
    <label>Email address<input type="email" name="email" value="<?= h((string) $student['email']) ?>" maxlength="254" required autocomplete="email"><small>Changing the email address will require the student to verify it again.</small></label>
  </div>
  <div class="students-access"><div><strong>Account access</strong><p>Suspending an account signs the student out and prevents future logins.</p></div><label class="students-toggle"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" <?= (bool) $student['is_active'] ? 'checked' : '' ?>><span>Active</span></label></div>
  <div class="students-editor-footer"><a href="<?= h(app_url('/admin/students')) ?>">Cancel</a><button type="submit">Save changes</button></div>
</form>
<script src="<?= h(app_url('/public/assets/js/students-admin.js')) ?>?v=<?= filemtime(DIURS_ROOT . '/public/assets/js/students-admin.js') ?>" defer></script>
