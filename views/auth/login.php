<?php
ob_start();
?>
<main class="min-h-screen lg:grid lg:grid-cols-[minmax(0,1.05fr)_minmax(440px,.95fr)]">
  <section class="relative hidden overflow-hidden bg-diurs-900 px-12 py-10 text-white lg:flex lg:flex-col lg:justify-between xl:px-20">
    <div class="absolute -right-32 -top-28 h-96 w-96 rounded-full border border-white/10 shadow-[0_0_0_55px_rgba(255,255,255,.025),0_0_0_110px_rgba(255,255,255,.02)]"></div>
    <a class="relative z-10 flex w-fit items-center gap-3" href="<?= h(app_url('/')) ?>">
      <img src="<?= h(app_url('/public/assets/images/site-logo.jpg')) ?>" alt="" class="h-12 w-12 rounded-xl object-cover ring-1 ring-white/20">
      <span><strong class="block font-display text-sm">DIU Research Society</strong><small class="mt-1 block text-[10px] font-semibold tracking-[.18em] text-slate-300">ADMINISTRATION</small></span>
    </a>
    <div class="relative z-10 max-w-xl pb-16">
      <span class="mb-6 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-semibold text-emerald-200"><i class="h-1.5 w-1.5 rounded-full bg-diurs-green"></i>Research. Learn. Create impact.</span>
      <h1 class="font-display text-5xl font-extrabold leading-[1.08] tracking-tight xl:text-6xl">A shared space for <span class="text-emerald-300">research</span> to grow.</h1>
      <p class="mt-6 max-w-lg text-base leading-7 text-slate-300">Sign in to manage the DIURS community and the work that brings it together.</p>
      <div class="mt-12 grid max-w-md grid-cols-2 gap-3">
        <div class="rounded-2xl border border-white/10 bg-white/[.045] p-4"><span class="text-xs text-slate-400">BUILT AROUND</span><strong class="mt-2 block text-sm">Curiosity & collaboration</strong></div>
        <div class="rounded-2xl border border-white/10 bg-white/[.045] p-4"><span class="text-xs text-slate-400">FOR THE DIURS</span><strong class="mt-2 block text-sm">Research community</strong></div>
      </div>
    </div>
    <p class="relative z-10 text-xs text-slate-400">Daffodil International University · Dhaka, Bangladesh</p>
  </section>
  <section class="flex min-h-screen items-center justify-center px-5 py-12 sm:px-8 lg:px-12">
    <div class="w-full max-w-md">
      <a class="mb-10 flex w-fit items-center gap-3 lg:hidden" href="<?= h(app_url('/')) ?>"><img src="<?= h(app_url('/public/assets/images/site-logo.jpg')) ?>" alt="" class="h-11 w-11 rounded-xl object-cover"><span><strong class="block text-sm">DIU Research Society</strong><small class="text-xs text-slate-500">ADMINISTRATION</small></span></a>
      <p class="text-sm font-bold uppercase tracking-[.14em] text-diurs-500">Welcome back</p>
      <h2 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-slate-900">Sign in to your account</h2>
      <p class="mt-2 text-sm leading-6 text-slate-500">Use your verified email address and password.</p>
      <?php if ($notice): ?><div role="status" class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"><?= h($notice) ?></div><?php endif; ?>
      <?php if ($errors): ?><div role="alert" class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"><ul class="list-inside list-disc space-y-1"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form class="mt-8 space-y-5" method="post" action="<?= h(app_url('/login')) ?>" autocomplete="on">
        <?= csrf_field() ?>
        <div><label for="email" class="mb-2 block text-sm font-semibold text-slate-800">Email address</label><input id="email" name="email" type="email" value="<?= h($email) ?>" autocomplete="username" maxlength="254" required class="block w-full rounded-lg border border-slate-300 bg-white p-3.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-diurs-500 focus:ring-4 focus:ring-diurs-100" placeholder="name@diu.edu.bd"></div>
        <div><div class="mb-2 flex items-center justify-between"><label for="password" class="block text-sm font-semibold text-slate-800">Password</label><a class="text-xs font-semibold text-diurs-500 hover:text-diurs-700" href="<?= h(app_url('/forgot-password')) ?>">Forgot password?</a></div><input id="password" name="password" type="password" autocomplete="current-password" maxlength="4096" required class="block w-full rounded-lg border border-slate-300 bg-white p-3.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-diurs-500 focus:ring-4 focus:ring-diurs-100" placeholder="Enter your password"><a class="mt-2 inline-block text-xs font-semibold text-slate-500 hover:text-slate-700" href="<?= h(app_url('/resend-verification')) ?>">Need a new verification email?</a></div>
        <button type="submit" class="w-full rounded-lg bg-diurs-700 px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-diurs-800 focus:outline-none focus:ring-4 focus:ring-diurs-100">Sign in <span aria-hidden="true" class="ml-1">→</span></button>
      </form>
      <p class="mt-7 text-center text-sm text-slate-600">New to DIURS admin? <a class="font-bold text-diurs-500 hover:text-diurs-700" href="<?= h(app_url('/signup')) ?>">Create an account</a></p>
      <p class="mt-12 text-center text-xs text-slate-400"><a class="hover:text-slate-700" href="<?= h(app_url('/')) ?>">← Back to the public website</a></p>
    </div>
  </section>
</main>
<?php $content = ob_get_clean(); $title = 'Sign in'; require __DIR__ . '/layout.php'; ?>
