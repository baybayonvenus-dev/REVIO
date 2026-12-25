<?php
// Public Features page.
$layout = 'public';
$title = 'Features';
$sections = [
    ['diagnostic', 'feat-diagnostic', 'violet', 'Diagnostic Test', 'Know where you stand', 'Before you review, REVIO measures what you already know so you do not waste time.',
        ['Covers every subject of your exam level', 'Spreads items evenly across categories', 'Sets your starting mastery for each topic']],
    ['adaptive', 'feat-adaptive', 'blue', 'Adaptive Learning', 'Practice that adapts to you', 'Every adaptive set is built from your own answers, so each session targets what you need most.',
        ['Most questions come from your weak and new topics', 'Questions you missed come back until you get them right', 'Difficulty rises as your mastery improves']],
    ['mock', 'feat-mock', 'red', 'Practice Tests & Mock Exams', 'Train under real exam conditions', 'Practice one subject at a time, then take full mock exams that follow the actual exam format.',
        ['Category practice by difficulty and number of items', 'Full mock exams with real time limits and an 80% passing mark', 'Countdown timer, question navigator, and auto-submit']],
    ['readiness', 'feat-analytics', 'amber', 'Analytics & Readiness', 'See your progress clearly', 'Charts and a readiness score show exactly how close you are to passing.',
        ['Mastery for every subject and topic', 'Score trends, strengths, and weaknesses', 'A readiness score with clear next steps']],
    ['plan', 'feat-materials', 'green', 'Study Plan & Review Materials', 'Know what to study each day', 'REVIO turns your weak topics into a day-by-day plan that counts down to your exam date.',
        ['A 14-day plan with daily focus topics and mock exam days', 'Review lessons for every subject, with practice at the end', 'Saved questions and mistake review in one place']],
    ['badges', 'feat-badges', 'navy', 'Badges, Streaks & Revi', 'Stay motivated every day', 'Small wins add up. REVIO rewards consistency and keeps you company along the way.',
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
  <div class="hero-img"><img src="<?= photo('features-hero') ?>" width="1200" height="800" alt="Student reviewing with a laptop and phone" fetchpriority="high"><?= mascot_img('fox-tip', 180) ?></div>
</section>

<?= marquee() ?>

<div class="container">
  <div class="panels">
    <?php foreach ($sections as [$id, $img, $tone, $eyebrow, $heading, $text, $points]): ?>
    <section class="panel hue-<?= $tone ?> rise" id="<?= $id ?>">
      <div>
        <span class="eyebrow"><?= e($eyebrow) ?></span>
        <h2><?= e($heading) ?></h2>
        <p><?= e($text) ?></p>
        <ul class="checks"><?php foreach ($points as $pt): ?><li><?= icon('check', 18) ?><?= e($pt) ?></li><?php endforeach; ?></ul>
      </div>
      <div class="panel-art"><?= art($img, '', 340) ?></div>
    </section>
    <?php endforeach; ?>
  </div>

  <?= cta_band() ?>
</div>
