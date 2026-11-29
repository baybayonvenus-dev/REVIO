<?php
// Public landing page.
if ($user) redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
$layout = 'public';
$title = 'Prepare Smarter. Achieve More.';
// Philippine-flag sun: 8 rays of 3 beams each, plus 3 stars.
$rays = '';
for ($i = 0; $i < 8; $i++) {
    foreach ([-9 => 70, 0 => 84, 9 => 70] as $tilt => $len) $rays .= '<path d="M-4 -40 0 -' . $len . ' 4 -40z" transform="rotate(' . ($i * 45 + $tilt) . ')"/>';
}
$star = fn($x, $y) => '<path transform="translate(' . $x . ' ' . $y . ') scale(1.3)" d="m0-10 2.4 6.9h7.1l-5.8 4.3 2.2 6.9L0 3.9l-5.9 4.2 2.2-6.9-5.8-4.3h7.1z"/>';
$stars = $star(-88, -70) . $star(0, -94) . $star(88, -70);
?>
<section class="lh">
  <div class="lh-main">
  <div class="lh-art" aria-hidden="true">
    <div class="lh-bg" style="background-image:url(<?= asset('img/hero-student.webp') ?>)"></div>
    <svg class="lh-corner" viewBox="0 0 320 180"><path d="M-10 78C90 40 200 48 320 118" stroke="#ffc933" stroke-width="16" fill="none" stroke-linecap="round"/><path d="M0 180V118C100 84 210 98 300 160C200 128 100 134 0 180Z" fill="#1f5af0"/></svg>
    <svg class="lh-ribbon" viewBox="0 0 1000 300" preserveAspectRatio="none">
      <path d="M0 150C260 40 520 250 1080 90" stroke="#1f5af0" stroke-width="42" fill="none" vector-effect="non-scaling-stroke"/>
      <path d="M0 192C260 82 520 292 1080 132" stroke="#ffffff" stroke-width="30" fill="none" vector-effect="non-scaling-stroke"/>
      <path d="M0 228C260 118 520 328 1080 168" stroke="#e8394a" stroke-width="34" fill="none" vector-effect="non-scaling-stroke"/>
      <path d="M0 256C260 146 520 356 1080 196" stroke="#ffc933" stroke-width="8" fill="none" vector-effect="non-scaling-stroke"/>
    </svg>
    <div class="lh-fox">
      <svg class="lh-sun" viewBox="-110 -110 220 220"><g fill="#ffc933"><circle r="34"/><?= $rays ?></g><g fill="#ffc933"><?= $stars ?></g></svg>
      <svg class="lh-spark" viewBox="0 0 100 100"><g stroke="#ffc933" stroke-width="10" stroke-linecap="round"><path d="M50 8v26"/><path d="M14 30l18 16"/><path d="M84 26 68 44"/></g></svg>
      <img src="<?= asset('img/fox-coach.webp') ?>" width="480" height="480" alt="" fetchpriority="high">
    </div>
  </div>

  <div class="lh-copy">
    <h1><span class="t-navy">Prepare Smarter.</span><span class="t-red">Achieve More.</span></h1>
    <svg class="swoosh" viewBox="0 0 280 22" aria-hidden="true"><path d="M5 16C80 3 200 2 275 11" stroke="#ffc933" stroke-width="7" fill="none" stroke-linecap="round"/></svg>
    <p>An Adaptive Web-Based Civil Service Examination Review and Self-Assessment Platform.</p>
  </div>
  <div class="lh-actions"><a class="button button-lg" href="/register"><?= icon('play', 22) ?>Start Reviewing</a><a class="button button-outline button-lg" href="/features"><?= icon('grid', 22) ?>Explore Features</a></div>
  </div>
  <div class="lh-cards feature-cards">
    <a class="feature-card" href="/features#adaptive" style="--c:#1f5af0"><?= art('feat-adaptive', 'Adaptive learning') ?><h3>Adaptive <br>Learning</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
    <a class="feature-card" href="/features#plan" style="--c:#e8394a"><?= art('feat-plan', 'Personalized study plan') ?><h3>Personalized <br>Study Plan</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
    <a class="feature-card" href="/features#readiness" style="--c:#ffc933"><?= art('feat-readiness', 'Exam readiness') ?><h3>Exam <br>Readiness</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
  </div>
</section>

<div class="container">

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
