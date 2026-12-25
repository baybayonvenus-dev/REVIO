<?php
// Public How It Works page.
$layout = 'public';
$title = 'How It Works';
try { $price = payment_on() ? 'You can try it first: ' . price_note() : ''; } catch (Throwable) { $price = ''; }   // this page also works while the database is down
$faq = [
    ['Is REVIO free?', $price ?: 'Yes. Create an account with your email, confirm the 6-digit code, and start reviewing.'],
    ['Which exam levels does REVIO cover?', 'Both the Professional and Subprofessional Civil Service Examination. You choose your level after signing up and can change it later.'],
    ['Do I need to install anything?', 'No. REVIO runs in your web browser on a computer, tablet, or phone.'],
    ['Why do I need a 6-digit code?', 'The code proves the email is yours. It keeps accounts safe and lets you reset your password if you forget it.'],
    ['Are these the actual exam questions?', 'No. They are practice questions written to follow the subject areas of the Civil Service Examination. Administrators keep the question bank up to date.'],
    ['How is my readiness score computed?', 'It combines your last three mock exam scores, how consistent they are, and your weakest subject. The Readiness page lists exactly what to improve.'],
];
?>
<section class="page-hero">
  <div>
    <span class="eyebrow">How it works</span>
    <h1>From sign-up to <em>exam-ready</em> in four steps</h1>
    <p class="lead-lg">REVIO learns from every answer you give and turns it into a clear plan: what to study, what to practice, and when you are ready.</p>
    <div class="actions"><a class="button button-lg" href="/register"><?= icon('user-plus', 22) ?>Create Account</a><a class="button button-outline button-lg" href="/features"><?= icon('grid', 22) ?>See features</a></div>
  </div>
  <div class="hero-img"><img src="<?= photo('how-hero', 'login-student') ?>" width="1200" height="800" alt="Students reviewing together" fetchpriority="high"><?= mascot_img('fox-coach', 180) ?></div>
</section>

<?= marquee() ?>

<div class="container">
  <section class="landing-section">
    <div class="section-head"><span class="eyebrow">Your journey</span><h2>Four simple steps</h2></div>
    <div class="pops pops-4">
      <article class="pop pop-step hue-blue rise"><b aria-hidden="true">1</b><?= mascot_img('fox-clipboard', 200) ?><h3>Create your account</h3><p>Sign up with Google or your email, then pick Professional or Subprofessional.</p></article>
      <article class="pop pop-step hue-violet rise"><b aria-hidden="true">2</b><?= art('feat-diagnostic', '', 200) ?><h3>Take the diagnostic</h3><p>Answer a short test across all subjects. REVIO maps your strong and weak topics.</p></article>
      <article class="pop pop-step hue-green rise"><b aria-hidden="true">3</b><?= art('feat-adaptive', '', 200) ?><h3>Practice every day</h3><p>Follow your study plan, read lessons, and answer adaptive sets made for you.</p></article>
      <article class="pop pop-step hue-red rise"><b aria-hidden="true">4</b><?= art('feat-readiness', '', 200) ?><h3>Check your readiness</h3><p>Take timed mock exams. When your readiness score says ready, book your exam.</p></article>
    </div>
  </section>

  <section class="landing-section">
    <div class="section-head"><span class="eyebrow">Inside REVIO</span><h2>How REVIO reads your progress</h2><p>Every topic gets a mastery level from your latest answers. Practice moves you up.</p></div>
    <div class="band-cards">
      <div class="band-card hue-red rise"><h3>Weak</h3><strong>Below 60%</strong><p>These topics get most of your adaptive questions, starting with easier items.</p></div>
      <div class="band-card hue-amber rise"><h3>Developing</h3><strong>60% to 79%</strong><p>Moderate questions build your accuracy toward the passing mark.</p></div>
      <div class="band-card hue-green rise"><h3>Strong</h3><strong>80% and up</strong><p>Harder questions keep you sharp, and the topic appears less often.</p></div>
    </div>
    <div class="panel panel-full hue-navy rise">
      <div class="panel-art"><?= mascot_img('fox-cheer', 340) ?></div>
      <div>
        <span class="eyebrow">Readiness</span>
        <h2>You are ready when you meet all four</h2>
        <ul class="goals">
          <li><strong>2+</strong>mock exams taken</li>
          <li><strong>80%</strong>average or more on your last 3 mock exams</li>
          <li><strong>10</strong>points or less between your scores</li>
          <li><strong>70%</strong>mastery or higher in every subject</li>
        </ul>
      </div>
    </div>
  </section>

  <section class="landing-section">
    <div class="section-head"><span class="eyebrow">FAQ</span><h2>Common questions</h2></div>
    <div class="faq">
      <?php foreach ($faq as $i => [$qn, $ans]): ?>
        <details <?= $i === 0 ? 'open' : '' ?>><summary><?= e($qn) ?><?= icon('chevron', 20) ?></summary><p><?= e($ans) ?></p></details>
      <?php endforeach; ?>
    </div>
  </section>

  <?= cta_band() ?>
</div>
