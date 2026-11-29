<?php
// Public landing page.
if ($user) redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
$layout = 'public';
$title = 'Prepare Smarter. Achieve More.';
$art = fn(string $name, string $alt, int $size) => is_file(ROOT . "/assets/img/$name.webp")
    ? '<img src="' . asset("img/$name.webp") . '" width="' . $size . '" height="' . $size . '" alt="' . e($alt) . '" loading="lazy" decoding="async">'
    : mascot_img('fox-tip', $size);
$rays = '';
for ($i = 0; $i < 12; $i++) $rays .= '<path d="M-7 -60 0 -118 7 -60z" transform="rotate(' . ($i * 30) . ')"/>';
$features = [
    ['target', 'violet', 'Diagnostic Test', 'Find your starting level in every subject before you review.'],
    ['clipboard', 'red', 'Practice Tests', 'Category-based practice by difficulty, with instant scoring.'],
    ['clock', 'amber', 'Timed Mock Exams', 'Full-length exams under real time limits and passing scores.'],
    ['cpu', 'orange', 'Adaptive Learning', 'Questions follow your weak topics and past mistakes.'],
    ['chart', 'blue', 'Performance Analytics', 'See your mastery per subject, strengths, and weaknesses.'],
    ['award', 'green', 'Badges and Streaks', 'Stay consistent with study streaks, milestones, and Revi the fox.'],
];
?>
<section class="landing-hero">
  <div class="landing-copy">
    <h1><span class="t-navy">Prepare Smarter.</span><span class="t-red">Achieve More.</span></h1>
    <svg class="swoosh" viewBox="0 0 280 22" aria-hidden="true"><path d="M5 16C80 3 200 2 275 11" stroke="#ffc933" stroke-width="7" fill="none" stroke-linecap="round"/></svg>
    <p>An Adaptive Web-Based Civil Service Examination Review and Self-Assessment Platform.</p>
    <div class="actions"><a class="button button-lg" href="/register"><?= icon('play', 22) ?>Start Reviewing</a><a class="button button-outline button-lg" href="#features"><?= icon('grid', 22) ?>Explore Features</a></div>
  </div>
  <div class="landing-art" aria-hidden="true">
    <img class="landing-photo" src="<?= asset('img/hero-student.webp') ?>" width="960" height="640" alt="" fetchpriority="high">
    <svg class="sun" viewBox="-130 -130 260 260"><g fill="#ffc933" opacity=".95"><circle r="50"/><?= $rays ?></g></svg>
    <?= flag_waves('flag-waves landing-waves', false) ?>
    <img class="landing-fox" src="<?= asset('img/fox-coach.webp') ?>" width="400" height="400" alt="">
  </div>
</section>

<section class="feature-cards">
  <a class="feature-card" href="#features" style="--c:#1f5af0"><?= $art('feat-adaptive', 'Adaptive learning', 120) ?><h3>Adaptive<br>Learning</h3></a>
  <a class="feature-card" href="#how" style="--c:#e8394a"><?= $art('feat-plan', 'Personalized study plan', 120) ?><h3>Personalized<br>Study Plan</h3></a>
  <a class="feature-card" href="#about" style="--c:#ffc933"><?= $art('feat-readiness', 'Exam readiness', 120) ?><h3>Exam<br>Readiness</h3></a>
</section>

<section class="landing-section" id="features">
  <div class="section-head"><span class="eyebrow">Features</span><h2>Everything you need to pass</h2><p>Built for the Professional and Subprofessional Civil Service Examination.</p></div>
  <div class="feature-grid">
  <?php foreach ($features as [$ic, $tone, $name, $line]): ?>
    <div class="card"><?= tone_tile($ic, $tone) ?><h3><?= e($name) ?></h3><p><?= e($line) ?></p></div>
  <?php endforeach; ?>
  </div>
</section>

<section class="landing-section" id="how">
  <div class="section-head"><span class="eyebrow">How it works</span><h2>Three steps to exam-ready</h2></div>
  <div class="grid grid-3">
    <div class="card"><span class="step-num">1</span><h3 style="margin:12px 0 4px">Create your account</h3><p>Sign up, confirm the 6-digit code we email you, and choose your exam level.</p></div>
    <div class="card"><span class="step-num">2</span><h3 style="margin:12px 0 4px">Take the diagnostic</h3><p>REVIO measures your mastery in every subject and finds your weak topics.</p></div>
    <div class="card"><span class="step-num">3</span><h3 style="margin:12px 0 4px">Follow your plan</h3><p>Daily topics, adaptive sets, and mock exams until your readiness score says go.</p></div>
  </div>
</section>

<section class="landing-section about-grid" id="about">
  <div>
    <span class="eyebrow">About REVIO</span>
    <h2 style="font-size:34px;margin-bottom:12px">Your partner in Civil Service Exam preparation</h2>
    <p style="font-size:17px;font-weight:600">REVIO is an adaptive review and self-assessment platform. It learns from every answer, recommends what to study next, and tells you when you are ready to take the examination.</p>
  </div>
  <div class="card">
    <h2><?= icon('layers') ?>Exam coverage</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Subject</th><th>Professional</th><th>Subprofessional</th></tr></thead>
      <tbody>
        <?php foreach ([['Verbal Ability', 1, 1], ['Numerical Ability', 1, 1], ['Analytical Ability', 1, 0], ['Clerical Ability', 0, 1], ['General Information', 1, 1]] as [$name, $pro, $sub]): ?>
          <tr><td><?= e($name) ?></td><td><?= $pro ? icon('check', 18) : '—' ?></td><td><?= $sub ? icon('check', 18) : '—' ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</section>

<section class="cta-band">
  <?= mascot_img('fox-cheer', 180) ?>
  <div><h2>Ready to start your review?</h2><p>Join REVIO for free and get your personalized study plan today.</p>
    <a class="button button-yellow button-lg" href="/register"><?= icon('play', 22) ?>Start Reviewing</a></div>
</section>
