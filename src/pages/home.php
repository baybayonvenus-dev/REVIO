<?php
// Public landing page.
if ($user) redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
$layout = 'public';
$title = 'Prepare Smarter. Achieve More.';
// [subject, question, choices, index of the right choice, explanation]
$quiz = [
    ['Numerical Ability', 'A bag costs ₱800. It has a 15% discount. How much do you pay?', ['₱640', '₱680', '₱700', '₱785'], 1, '15% of ₱800 is ₱120, and ₱800 − ₱120 = ₱680.'],
    ['Verbal Ability', 'Which word is closest in meaning to DILIGENT?', ['Careless', 'Silent', 'Hardworking', 'Wealthy'], 2, 'A diligent person works with steady care and effort.'],
    ['Analytical Ability', 'What number comes next? 3, 6, 12, 24, …', ['30', '36', '42', '48'], 3, 'Each number is double the one before it: 24 × 2 = 48.'],
    ['General Information', 'What is Republic Act No. 6713 about?', ['Conduct of public officials and employees', 'Clean air', 'Data privacy', 'Solid waste'], 0, 'RA 6713 is the Code of Conduct and Ethical Standards for Public Officials and Employees.'],
];
$faq = [
    'Is REVIO free?' => 'Creating an account is free. ' . (payment_on() ? 'Current price: ' . price_note() : 'All reviews and exams are free right now.'),
    'Are these the actual exam questions?' => 'No. They are practice questions that follow the subject areas of the Civil Service Examination.',
    'Can I use it on my phone?' => 'Yes. REVIO works in the browser of a phone, tablet, or computer. There is nothing to install.',
    'How do I know that I am ready?' => 'Your readiness score looks at your mock exam results, how steady they are, and your mastery of each subject.',
    'Is REVIO part of the Civil Service Commission?' => 'No. For official schedules, requirements, and results, visit csc.gov.ph.',
];
?>
<section class="lh">
  <div class="lh-main">
  <?= hero_art() ?>

  <div class="lh-copy">
    <h1><span class="t-navy">Prepare Smarter.</span><span class="t-red">Achieve More.</span></h1>
    <svg class="swoosh" viewBox="0 0 280 22" aria-hidden="true"><path d="M5 16C80 3 200 2 275 11" stroke="#ffc933" stroke-width="7" fill="none" stroke-linecap="round"/></svg>
    <p>An Adaptive Web-Based Civil Service Examination Review and <span style="white-space:nowrap">Self-Assessment</span> Platform.</p>
  </div>
  <div class="lh-actions"><a class="button button-lg" href="/register"><?= icon('play', 22) ?>Start Reviewing</a><a class="button button-outline button-lg" href="/features"><?= icon('grid', 22) ?>Explore Features</a></div>
  <ul class="lh-facts"><li><?= icon('check', 18) ?>Free account</li><li><?= icon('check', 18) ?>10,000+ questions</li><li><?= icon('check', 18) ?>Both exam levels</li></ul>
  </div>
  <div class="lh-cards feature-cards">
    <a class="feature-card" href="/features#adaptive" style="--c:#1f5af0"><?= art('feat-adaptive', 'Adaptive learning') ?><h3>Adaptive <br>Learning</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
    <a class="feature-card" href="/features#plan" style="--c:#e8394a"><?= art('feat-plan', 'Personalized study plan') ?><h3>Personalized <br>Study Plan</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
    <a class="feature-card" href="/features#readiness" style="--c:#ffc933"><?= art('feat-readiness', 'Exam readiness') ?><h3>Exam <br>Readiness</h3><span class="feature-go"><?= icon('arrow-right', 18) ?></span></a>
  </div>
</section>

<?= marquee() ?>

<div class="container home">
  <section class="landing-section rise" id="try">
    <div class="section-head"><span class="eyebrow">Try it now</span><h2>Can you answer these?</h2><p>Four quick questions. No account needed.</p></div>
    <div class="quiz hue-navy" data-quiz>
      <?php foreach ($quiz as $i => [$subject, $question, $choices, $right, $why]): ?>
      <div class="quiz-q" data-right="<?= $right ?>"<?= $i ? ' hidden' : '' ?>>
        <div class="quiz-top"><span class="eyebrow"><?= e($subject) ?></span><div class="quiz-steps" aria-hidden="true"><?php foreach ($quiz as $n => $q): ?><i<?= $n <= $i ? ' class="on"' : '' ?>></i><?php endforeach; ?></div><strong><?= $i + 1 ?> of <?= count($quiz) ?></strong></div>
        <h3><?= e($question) ?></h3>
        <div class="quiz-choices"><?php foreach ($choices as $n => $c): ?><button type="button" class="hue-<?= ['red', 'amber', 'violet', 'green'][$n] ?>"><b><?= 'ABCD'[$n] ?></b><span><?= e($c) ?></span></button><?php endforeach; ?></div>
        <div class="quiz-foot" role="status"><p data-why="<?= e($why) ?>">Pick one answer.</p><button type="button" class="button button-yellow button-lg quiz-next" hidden><?= $i + 1 < count($quiz) ? 'Next question' : 'See my score' ?><?= icon('arrow-right', 20) ?></button></div>
      </div>
      <?php endforeach; ?>
      <div class="quiz-end" hidden><strong></strong><h3>Nice warm-up!</h3><p>The free diagnostic test checks every subject and shows what to study first.</p><a class="button button-yellow button-lg" href="/register"><?= icon('play', 22) ?>Start my diagnostic</a></div>
    </div>
  </section>

  <section class="landing-section">
    <div class="section-head rise"><span class="eyebrow">Why REVIO</span><h2>A reviewer that learns with you</h2><p>REVIO studies your answers and builds the review around you.</p></div>
    <div class="bento">
      <article class="box box-wide hue-blue adapt rise">
        <div><h3>Practice that adapts</h3><ul class="checks"><li><?= icon('check', 18) ?>Weak topics come first</li><li><?= icon('check', 18) ?>Missed questions come back</li><li><?= icon('check', 18) ?>Harder as you improve</li></ul><div class="tags"><span>Sample progress</span></div></div>
        <div class="adapt-chart" role="img" aria-label="Sample progress by subject: Verbal 84%, Numerical 48%, Analytical 66%, General Information 76%"><?php foreach ([['Verbal', 84, '#35d684'], ['Numerical', 48, '#ff7b88'], ['Analytical', 66, '#ffc933'], ['General', 76, '#ffffff']] as [$t, $p, $color]): ?><div><i><b style="height:<?= $p ?>%;background:<?= $color ?>"><em><?= $p ?>%</em></b></i><span><?= $t ?></span></div><?php endforeach; ?></div>
      </article>
      <article class="box box-center box-mint rise"><?= ring(82, 'Sample', 'green', 150) ?><h3>Know when you're ready</h3><p>One score from your mock exams and mastery.</p></article>
      <article class="box box-navy box-center rise"><?= figure_svg(figure_draw(['t' => 'cells', 'n' => 3, 'i' => [...array_map(fn($i) => ['t' => 'box', 's' => [[['circle', 'triangle', 'square'][intdiv($i, 3)], 50, 52, 30, 0, 'wgk'[$i % 3]]]], range(0, 7)), null]]), 'Sample pattern with a missing figure') ?><h3>Abstract reasoning</h3><p>Find the rule. Pick the missing figure.</p></article>
      <article class="box box-yellow box-center rise"><?= art('feat-mock', '', 120) ?><h3>Timed mock exams</h3><p>Real time limits and an 80% passing mark.</p></article>
      <article class="box box-wide rise"><div><h3>A plan for every day</h3><p>Fourteen days of focus topics that count down to your exam.</p></div>
        <div class="box-days" role="img" aria-label="Sample week in a study plan"><?php foreach (['Mon' => 'book', 'Tue' => 'calculator', 'Wed' => 'cube', 'Thu' => 'briefcase', 'Fri' => 'book', 'Sat' => 'clock', 'Sun' => 'award'] as $d => $ic): ?><span><small><?= $d ?></small><?= icon($ic, 22) ?></span><?php endforeach; ?></div></article>
      <article class="box box-center hue-violet rise"><?= art('feat-badges', '', 120) ?><h3>Streaks and badges</h3><p>Small wins that keep you going.</p></article>
    </div>
    <div class="actions rise" style="justify-content:center;margin-top:24px"><a class="button button-outline" href="/features"><?= icon('grid', 18) ?>See all features</a></div>
  </section>

  <section class="landing-section">
    <div class="section-head rise"><span class="eyebrow">Exam coverage</span><h2>Every subject, both levels</h2></div>
    <?= subject_cards() ?>
  </section>

  <section class="band">
    <div class="section-head rise"><span class="eyebrow">How it works</span><h2>Three steps to exam-ready</h2></div>
    <ol class="path">
      <li class="rise"><span>1</span><h3>Create your account</h3><p>Sign up with Google or your email, then choose your exam level.</p></li>
      <li class="rise"><span>2</span><h3>Take the diagnostic</h3><p>See your level in every subject and find your weak topics.</p></li>
      <li class="rise"><span>3</span><h3>Follow your plan</h3><p>Study daily topics and mock exams until your readiness score says go.</p></li>
    </ol>
  </section>

  <section class="landing-section rise">
    <div class="section-head"><span class="eyebrow">Questions</span><h2>Good to know</h2></div>
    <div class="faq"><?php foreach ($faq as $q => $a): ?><details><summary><?= e($q) ?><?= icon('chevron', 20) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
  </section>

  <div class="rise"><?= cta_band() ?></div>
</div>
