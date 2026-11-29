<?php
// Public Features page.
$layout = 'public';
$title = 'Features';
$sections = [
    ['diagnostic', 'feat-diagnostic', '#7048e8', 'Diagnostic Test', 'Know where you stand', 'Before you review, REVIO measures what you already know so you do not waste time.',
        ['Covers every subject of your exam level', 'Spreads items evenly across categories', 'Sets your starting mastery for each topic']],
    ['adaptive', 'feat-adaptive', '#1f5af0', 'Adaptive Learning', 'Practice that adapts to you', 'Every adaptive set is built from your own answers, so each session targets what you need most.',
        ['Most questions come from your weak and new topics', 'Questions you missed come back until you get them right', 'Difficulty rises as your mastery improves']],
    ['mock', 'feat-mock', '#e8394a', 'Practice Tests & Mock Exams', 'Train under real exam conditions', 'Practice one subject at a time, then take full mock exams that follow the actual exam format.',
        ['Category practice by difficulty and number of items', 'Full mock exams with real time limits and an 80% passing mark', 'Countdown timer, question navigator, and auto-submit']],
    ['readiness', 'feat-analytics', '#f5a400', 'Analytics & Readiness', 'See your progress clearly', 'Charts and a readiness score show exactly how close you are to passing.',
        ['Mastery for every subject and topic', 'Score trends, strengths, and weaknesses', 'A readiness score with clear next steps']],
    ['plan', 'feat-materials', '#12a15e', 'Study Plan & Review Materials', 'Know what to study each day', 'REVIO turns your weak topics into a day-by-day plan that counts down to your exam date.',
        ['A 14-day plan with daily focus topics and mock exam days', 'Review lessons for every subject, with practice at the end', 'Saved questions and mistake review in one place']],
    ['badges', 'feat-badges', '#f7761f', 'Badges, Streaks & Revi', 'Stay motivated every day', 'Small wins add up. REVIO rewards consistency and keeps you company along the way.',
        ['Study streaks and achievement badges', 'Revi the fox shares tips and cheers you on', 'Reminders for your exam date and streak']],
];
?>
<section class="page-hero">
  <div>
    <span class="eyebrow">Features</span>
    <h1>Everything you need to <em>pass</em> the Civil Service Exam</h1>
    <p class="lead-lg">Diagnostic tests, adaptive practice, timed mock exams, and a readiness score, built for Professional and Subprofessional examinees.</p>
    <div class="actions"><a class="button button-lg" href="/register"><?= icon('play', 22) ?>Start Reviewing</a><a class="button button-outline button-lg" href="/how-it-works"><?= icon('list', 22) ?>How it works</a></div>
  </div>
  <div class="hero-img"><img src="<?= photo('features-hero') ?>" width="1200" height="800" alt="Student reviewing with a laptop and phone" fetchpriority="high"><?= flag_waves('flag-waves', false) ?><?= mascot_img('fox-tip', 180) ?></div>
</section>

<div class="container">
  <?php foreach ($sections as $i => [$id, $img, $color, $eyebrow, $heading, $text, $points]): ?>
  <section class="split <?= $i % 2 ? 'reverse' : '' ?>" id="<?= $id ?>">
    <div class="split-art" style="--c:<?= $color ?>"><?= art($img, $eyebrow, 270) ?></div>
    <div>
      <span class="eyebrow"><?= e($eyebrow) ?></span>
      <h2><?= e($heading) ?></h2>
      <p><?= e($text) ?></p>
      <ul class="checks"><?php foreach ($points as $pt): ?><li><?= icon('check', 18) ?><?= e($pt) ?></li><?php endforeach; ?></ul>
    </div>
  </section>
  <?php endforeach; ?>

  <section class="landing-section">
    <div class="section-head"><span class="eyebrow">For administrators</span><h2>Easy to manage</h2><p>Reviewers and schools run everything from one admin portal.</p></div>
    <div class="feature-grid">
      <div class="card"><?= tone_tile('help', 'blue') ?><h3>Question bank</h3><p>Add questions with answers, explanations, difficulty, and topics.</p></div>
      <div class="card"><?= tone_tile('sliders', 'violet') ?><h3>Exam settings and rules</h3><p>Set items, time limits, passing scores, and the adaptive rules.</p></div>
      <div class="card"><?= tone_tile('chart', 'green') ?><h3>Reports and backups</h3><p>Export reports as CSV or PDF, review audit logs, and back up data.</p></div>
    </div>
  </section>

  <?= cta_band() ?>
</div>
