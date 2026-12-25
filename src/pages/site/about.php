<?php
// Public About page.
$layout = 'public';
$title = 'About';
?>
<section class="page-hero">
  <div>
    <span class="eyebrow">About REVIO</span>
    <h1>Your partner in <em>Civil Service</em> exam preparation</h1>
    <p class="lead-lg">REVIO is an Adaptive Web-Based Civil Service Examination Review and Self-Assessment Platform. It helps Filipino examinees review smarter and walk into the exam with confidence.</p>
    <div class="actions"><a class="button button-lg" href="/register"><?= icon('play', 22) ?>Start Reviewing</a><a class="button button-outline button-lg" href="/how-it-works"><?= icon('list', 22) ?>How it works</a></div>
  </div>
  <div class="hero-img"><img src="<?= photo('about-hero', 'login-student') ?>" width="1200" height="800" alt="Proud young professional holding a certificate" fetchpriority="high"><?= mascot_img('fox-wave', 180) ?></div>
</section>

<?= marquee() ?>

<div class="container">
  <section class="landing-section">
    <div class="pops pops-3">
      <article class="pop hue-red rise"><?= art('feat-readiness', '', 200) ?><h3>Our mission</h3><p>Give every Civil Service examinee a personal, adaptive reviewer that shows what to study and when they are ready.</p></article>
      <article class="pop hue-amber rise"><?= art('feat-badges', '', 200) ?><h3>Our vision</h3><p>More Filipinos passing the Civil Service Examination and building careers in public service.</p></article>
      <article class="pop hue-violet rise"><?= art('feat-analytics', '', 200) ?><h3>Our approach</h3><p>Clear, explainable rules: diagnostic results, mastery levels, adaptive practice, and an honest readiness score.</p></article>
    </div>
    <div class="facts-band rise">
      <div><strong>5</strong><span>subject areas</span></div>
      <div><strong>2</strong><span>exam levels</span></div>
      <div><strong>80%</strong><span>passing mark target</span></div>
      <div><strong>24/7</strong><span>online access</span></div>
    </div>
  </section>

  <section class="panel panel-full hue-blue rise" id="revi">
    <div class="panel-art"><?= mascot_img('fox-wave', 340) ?></div>
    <div>
      <span class="eyebrow">Meet Revi</span>
      <h2>Your review buddy</h2>
      <p>Revi the fox wears the REVIO uniform and stays with you from your first diagnostic to your last mock exam.</p>
      <ul class="checks">
        <li><?= icon('check', 18) ?>Tips that match how you are doing</li>
        <li><?= icon('check', 18) ?>Celebrates high scores, streaks, and badges</li>
        <li><?= icon('check', 18) ?>Helps you bounce back after a tough set</li>
      </ul>
      <button type="button" class="button button-yellow button-lg" data-chat-open><?= icon('chat', 22) ?>Chat with Revi</button>
    </div>
  </section>

  <section class="landing-section" id="coverage">
    <div class="section-head rise"><span class="eyebrow">What we cover</span><h2>Built around the exam</h2><p>General Information includes the 1987 Constitution, RA 6713, peace and human rights, and environmental protection.</p></div>
    <?= subject_cards() ?>
  </section>

  <?= cta_band() ?>
</div>
