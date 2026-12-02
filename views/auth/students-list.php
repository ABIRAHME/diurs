<?php
$notice = students_flash();
$studentDate = static function (string $value): string {
    try { return (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Asia/Dhaka'))->format('M j, Y'); }
    catch (Throwable) { return $value; }
};
$pageUrl = static fn(int $number): string => app_url('/admin/students?' . http_build_query(array_filter(['q' => $search, 'page' => $number], static fn($value) => $value !== '' && $value !== null)));
?>
<div class="mb-7">
  <p class="text-sm font-semibold text-diurs-500">ACCOUNT DIRECTORY</p>
  <div class="mt-2 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div><h1 class="font-display text-3xl font-extrabold tracking-tight text-slate-900">Student accounts</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Review student profiles, update account details, and remove accounts when needed.</p></div>
    <span class="w-fit rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600"><?= number_format((int) $stats['total']) ?> total accounts</span>
  </div>
</div>
<?php if ($notice): ?><div class="students-toast" role="status" aria-live="polite" data-toast><?= h($notice) ?><button type="button" aria-label="Dismiss notification" data-toast-close>×</button></div><?php endif; ?>
<div class="mb-5 grid gap-3 sm:grid-cols-3">
  <div class="students-stat"><span class="students-stat-icon students-icon-blue" aria-hidden="true">S</span><div><p>All students</p><strong><?= number_format((int) $stats['total']) ?></strong></div></div>
  <div class="students-stat"><span class="students-stat-icon students-icon-green" aria-hidden="true">✓</span><div><p>Active accounts</p><strong><?= number_format((int) $stats['active']) ?></strong></div></div>
  <div class="students-stat"><span class="students-stat-icon students-icon-violet" aria-hidden="true">@</span><div><p>Email verified</p><strong><?= number_format((int) $stats['verified']) ?></strong></div></div>
</div>
<section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
  <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
    <div><h2 class="font-display text-base font-extrabold text-slate-900">All student accounts</h2><p class="mt-1 text-xs text-slate-500"><?= $search !== '' ? 'Search results for “' . h($search) . '”' : 'Browse and manage registered students' ?></p></div>
    <form method="get" action="<?= h(app_url('/admin/students')) ?>" role="search" class="students-search">
      <label class="sr-only" for="student-search">Search student accounts</label><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
      <input id="student-search" type="search" name="q" value="<?= h($search) ?>" placeholder="Name, ID, department, email">
      <button type="submit">Search</button>
    </form>
  </div>
  <div class="overflow-x-auto"><table class="students-table w-full min-w-[860px] text-left text-sm">
    <thead><tr><th scope="col">Student</th><th scope="col">Student ID</th><th scope="col">Department</th><th scope="col">Account status</th><th scope="col">Joined</th><th scope="col" class="text-right">Actions</th></tr></thead>
    <tbody>
    <?php if (!$students): ?><tr><td colspan="6"><div class="students-empty"><span aria-hidden="true">⌕</span><h3><?= $search !== '' ? 'No matching students' : 'No student accounts yet' ?></h3><p><?= $search !== '' ? 'Try another name, student ID, department, or email.' : 'Registered student accounts will appear here.' ?></p><?php if ($search !== ''): ?><a href="<?= h(app_url('/admin/students')) ?>">Clear search</a><?php endif; ?></div></td></tr><?php else: foreach ($students as $student):
      $initials = mb_strtoupper(mb_substr(trim((string) $student['full_name']), 0, 1));
    ?>
      <tr>
        <td><div class="students-person"><span class="students-avatar" aria-hidden="true"><?= h($initials) ?></span><div class="min-w-0"><p class="students-name"><?= h($student['full_name']) ?></p><a class="students-email" href="mailto:<?= h($student['email']) ?>"><?= h($student['email']) ?></a></div></div></td>
        <td><span class="students-id"><?= h($student['student_id']) ?></span></td>
        <td><span class="students-department"><?= h($student['department_name']) ?></span></td>
        <td><div class="students-statuses"><span class="students-pill <?= (bool) $student['is_active'] ? 'is-active' : 'is-inactive' ?>"><i></i><?= (bool) $student['is_active'] ? 'Active' : 'Suspended' ?></span><span class="students-verified <?= $student['email_verified_at'] !== null ? 'is-verified' : 'is-unverified' ?>"><?= $student['email_verified_at'] !== null ? 'Verified' : 'Unverified' ?></span></div></td>
        <td class="students-date"><?= h($studentDate((string) $student['created_at'])) ?></td>
        <td><div class="students-actions"><a class="students-edit" href="<?= h(app_url('/admin/students/' . (int) $student['id'] . '/edit')) ?>" aria-label="Edit <?= h($student['full_name']) ?>">Edit</a><form method="post" action="<?= h(app_url('/admin/students/' . (int) $student['id'] . '/delete')) ?>" data-delete-form data-student-name="<?= h($student['full_name']) ?>"><?= csrf_field() ?><button class="students-delete" type="submit" aria-label="Delete <?= h($student['full_name']) ?>">Delete</button></form></div></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <div class="students-pagination"><p>Showing <strong><?= $total ? number_format(($page - 1) * 20 + 1) : '0' ?>–<?= number_format(min($page * 20, $total)) ?></strong> of <strong><?= number_format($total) ?></strong> students</p><?php if ($pages > 1): ?><nav aria-label="Student list pages"><a class="<?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= h($pageUrl(max(1, $page - 1))) ?>" <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>← Previous</a><span>Page <?= $page ?> of <?= $pages ?></span><a class="<?= $page >= $pages ? 'is-disabled' : '' ?>" href="<?= h($pageUrl(min($pages, $page + 1))) ?>" <?= $page >= $pages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Next →</a></nav><?php endif; ?></div>
</section>
<script src="<?= h(app_url('/public/assets/js/students-admin.js')) ?>?v=<?= filemtime(DIURS_ROOT . '/public/assets/js/students-admin.js') ?>" defer></script>
