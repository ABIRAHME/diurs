<section class="contact-hero">
  <div class="wrap contact-hero-inner">
    <div class="contact-hero-copy"><span class="eyebrow"><i></i> GET IN TOUCH</span><h1>Let’s start a <span>conversation.</span></h1><p>Have a question, an idea, or want to collaborate? Send a message to the DIURS team.</p></div>
    <div class="contact-hero-mark" aria-hidden="true"><span>DIURS</span><i></i><i></i><i></i></div>
  </div>
</section>
<section class="contact-section">
  <div class="wrap contact-grid">
    <aside class="contact-aside">
      <span class="eyebrow"><i></i> CONTACT DIURS</span>
      <h2>We’d like to hear from you.</h2>
      <p>Share your question or message with the DIU Research Society. Our team will review it through the admin dashboard.</p>
      <div class="contact-detail"><span class="contact-detail-icon" aria-hidden="true">01</span><div><small>ORGANIZATION</small><strong>DIU Research Society</strong></div></div>
      <div class="contact-detail"><span class="contact-detail-icon contact-detail-green" aria-hidden="true">02</span><div><small>UNIVERSITY</small><strong>Daffodil International University</strong></div></div>
      <div class="contact-detail"><span class="contact-detail-icon" aria-hidden="true">03</span><div><small>LOCATION</small><strong>Ashulia, Dhaka, Bangladesh</strong></div></div>
    </aside>
    <div class="contact-form-card">
      <?php if ($contactSuccess): ?><div class="contact-success" role="status"><span aria-hidden="true">✓</span><div><strong>Your message has been received.</strong><p>Thank you for contacting DIURS. The team will review your message.</p></div></div><?php endif; ?>
      <?php if ($contactErrors): ?><div class="contact-errors" role="alert"><strong>Please check the form:</strong><ul><?php foreach ($contactErrors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <div class="contact-form-heading"><span>MESSAGE THE TEAM</span><h2>Send us a message</h2><p>Fields marked with * are required.</p></div>
      <form method="post" action="<?= h($url('/contact-us')) ?>" class="contact-form">
        <?= csrf_field() ?>
        <div class="contact-honeypot" aria-hidden="true"><label for="website">Leave this field blank</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
        <input type="hidden" name="contact_challenge_id" value="<?= h($contactChallenge['id']) ?>">
        <div class="contact-form-row">
          <div class="contact-field"><label for="contact-name">Full name <span>*</span></label><input id="contact-name" name="full_name" type="text" value="<?= h($contactValues['full_name'] ?? '') ?>" autocomplete="name" minlength="2" maxlength="120" required placeholder="Your name"></div>
          <div class="contact-field"><label for="contact-email">Email address <span>*</span></label><input id="contact-email" name="email" type="email" value="<?= h($contactValues['email'] ?? '') ?>" autocomplete="email" maxlength="254" required placeholder="you@example.com"></div>
        </div>
        <div class="contact-field"><label for="contact-subject">Subject <span>*</span></label><input id="contact-subject" name="subject" type="text" value="<?= h($contactValues['subject'] ?? '') ?>" maxlength="150" required placeholder="What is your message about?"></div>
        <div class="contact-field"><label for="contact-message">Message <span>*</span></label><textarea id="contact-message" name="message" rows="6" minlength="10" maxlength="5000" required placeholder="Write your message here..."><?= h($contactValues['message'] ?? '') ?></textarea><small>10–5,000 characters</small></div>
        <div class="contact-human-check"><div><label for="contact-challenge-answer">Quick spam check <span>*</span></label><p>What is <?= h($contactChallenge['question']) ?>?</p></div><input id="contact-challenge-answer" name="contact_challenge_answer" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="2" required autocomplete="off" aria-label="Answer the addition question"></div>
        <button type="submit" class="button contact-submit">Send message <span aria-hidden="true">→</span></button>
      </form>
    </div>
  </div>
</section>
