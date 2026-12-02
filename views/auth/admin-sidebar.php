<?php
$adminNavActive = $adminNavActive ?? '';
$canManageAdminContent = in_array($user['role'] ?? '', ['super_admin', 'general_admin'], true);
$adminNavItems = [
    ['key' => 'overview', 'label' => 'Overview', 'url' => '/admin', 'icon' => '▦'],
];
if ($canManageAdminContent) {
    $adminNavItems[] = ['key' => 'students', 'label' => 'Students', 'url' => '/admin/students', 'icon' => '♙'];
    $adminNavItems[] = ['key' => 'forms', 'label' => 'Forms', 'url' => '/admin/forms', 'icon' => '▤'];
    $adminNavItems[] = ['key' => 'notices', 'label' => 'Notices', 'url' => '/admin/notices', 'icon' => '◷'];
    $adminNavItems[] = ['key' => 'events', 'label' => 'Events & stories', 'url' => '/admin/events', 'icon' => '▣'];
    $adminNavItems[] = ['key' => 'mail', 'label' => 'Mail management', 'url' => '/admin/mail', 'icon' => '✉'];
    $adminNavItems[] = ['key' => 'messages', 'label' => 'Contact messages', 'url' => '/admin/messages', 'icon' => '✉'];
}
?>
<aside class="fixed inset-y-0 left-0 z-30 hidden w-64 border-r border-slate-200 bg-white lg:block">
  <a href="<?= h(app_url('/admin')) ?>" class="flex h-20 items-center gap-3 border-b border-slate-100 px-6">
    <img src="<?= h(app_url('/public/assets/images/site-logo.jpg')) ?>" alt="" class="h-10 w-10 rounded-lg object-cover">
    <span><strong class="block font-display text-sm text-slate-900">DIURS</strong><small class="text-xs text-slate-500">Admin dashboard</small></span>
  </a>
  <nav class="space-y-1 px-3 py-6" aria-label="Dashboard">
    <?php foreach ($adminNavItems as $item): $isActive = $adminNavActive === $item['key']; ?>
      <a href="<?= h(app_url($item['url'])) ?>" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold <?= $isActive ? 'bg-diurs-50 text-diurs-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
        <span class="grid h-5 w-5 place-items-center text-base" aria-hidden="true"><?= h($item['icon']) ?></span>
        <span><?= h($item['label']) ?></span>
        <?php if ($item['key'] === 'messages' && ($newMessageCount ?? 0) > 0): ?><span class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800"><?= number_format($newMessageCount) ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="absolute inset-x-0 bottom-0 border-t border-slate-100 p-4"><a href="<?= h(app_url('/')) ?>" class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">← View public website</a></div>
</aside>
<nav class="flex gap-2 overflow-x-auto border-b border-slate-200 bg-white px-4 py-2 lg:hidden" aria-label="Admin pages">
  <?php foreach ($adminNavItems as $item): $isActive = $adminNavActive === $item['key']; ?>
    <a href="<?= h(app_url($item['url'])) ?>" class="shrink-0 rounded-lg px-3 py-2 text-sm font-semibold <?= $isActive ? 'bg-diurs-50 text-diurs-700' : 'text-slate-600' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>><?= h($item['label'] === 'Contact messages' ? 'Messages' : $item['label']) ?></a>
  <?php endforeach; ?>
</nav>
