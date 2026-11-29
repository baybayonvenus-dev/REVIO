<?php
// Public landing page.
if ($user) redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
$layout = 'public';
$title = 'Prepare Smarter. Achieve More.';
$rays = '';
for ($i = 0; $i < 12; $i++) $rays .= '<path d="M-7 -60 0 -118 7 -60z" transform="rotate(' . ($i * 30) . ')"/>';
?>
<section class="landing-hero">
  <div class="landing-copy">
    <h1><span class="t-navy">Prepare Smarter.</span><span class="t-red">Achieve More.</span></h1>
    <svg class="swoosh" viewBox="0 0 280 22" aria-hidden="true"><path d="M5 16C80 3 200 2 275 11" stroke="#ffc933" stroke-width="7" fill="none" stroke-linecap="round"/></svg>
    <p>An Adaptive Web-Based Civil Service Examination Review and Self-Assessment Platform.</p>
  </div>
  <div class="landing-art" aria-hidden="true">
    <img class="landing-photo" src="<?= asset('img/hero-student.webp') ?>" width="1200" height="800" alt="" fetchpriority="high">
    <svg class="sun" viewBox="-130 -130 260 260"><g fill="#ffc933" opacity=".95"><circle r="50"/><?= $rays ?></g></svg>
    <?= flag_waves('flag-waves landing-waves', false) ?>
    <img class="landing-fox" src="<?= asset('img/fox-coach.webp') ?>" width="400" height="400" alt="">
  </div>
  <div class="landing-actions actions"><a class="button button-lg" href="/register"><?= icon('play', 22) ?>Start Reviewing</a><a class="button button-outline button-lg" href="/features"><?= icon('grid', 22) ?>Explore Features</a></div>
</section>

<div class="container">
  <section class="feature-cards">
    <a class="feature-card" href="/features#adaptive" style="--c:#1f5af0"><?= art('feat-adaptive', 'Adaptive learning') ?><h3>Adaptive <br>Learning</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
    <a class="feature-card" href="/features#plan" style="--c:#e8394a"><?= art('feat-plan', 'Personalized study plan') ?><h3>Personalized <br>Study Plan</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
    <a class="feature-card" href="/features#readiness" style="--c:#ffc933"><?= art('feat-readiness', 'Exam readiness') ?><h3>Exam <br>Readiness</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
  </section>

  <section class="landing-section">
    <div class="section-head"><span class="eyebrow">Why REVIO</span><h2>A reviewer that knows what you need</h2><p>Most reviewers give everyone the same questions. REVIO studies your answers and builds the review around you.</p></div>
    <div class="feature-grid">
      <div class="card"><?= tone_tile('target', 'violet') ?><h3>Start with a diagnostic</h3><p>Find your level in every subject before you spend hours on topics you already know.</p></div>
      <div class="card"><?= tone_tile('cpu', 'orange') ?><h3>Practice that adapts</h3><p>Each set leans on your weak topics and brings back the questions you missed.</p></div>
      <div class="card"><?= tone_tile('shield', 'blue') ?><h3>Know when you're ready</h3><p>Mock exams and a readiness score tell you when to book your exam.</p></div>
    </div>
    <div class="actions" style="justify-content:center;margin-top:24px"><a class="button button-outline" href="/features"><?= icon('grid', 18) ?>See all features</a><a class="button button-outline" href="/how-it-works"><?= icon('list', 18) ?>How it works</a></div>
  </section>

  <section class="landing-section">
    <div class="section-head"><span class="eyebrow">How it works</span><h2>Three steps to exam-ready</h2></div>
    <div class="grid grid-3">
      <div class="card"><span class="step-num">1</span><h3 style="margin:12px 0 4px">Create your account</h3><p>Sign up, confirm the 6-digit code we email you, and choose your exam level.</p></div>
      <div class="card"><span class="step-num">2</span><h3 style="margin:12px 0 4px">Take the diagnostic</h3><p>REVIO measures your mastery in every subject and finds your weak topics.</p></div>
      <div class="card"><span class="step-num">3</span><h3 style="margin:12px 0 4px">Follow your plan</h3><p>Daily topics, adaptive sets, and mock exams until your readiness score says go.</p></div>
    </div>
  </section>

  <?= cta_band() ?>
</div>
