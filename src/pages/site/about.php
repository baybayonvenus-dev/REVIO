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
  <div class="hero-img"><img src="<?= photo('about-hero', 'login-student') ?>" width="1200" height="800" alt="Proud young professional holding a certificate" fetchpriority="high"><?= flag_waves('flag-waves', false) ?><?= mascot_img('fox-wave', 180) ?></div>
</section>

<div class="container">
  <section class="landing-section">
    <div class="feature-grid">
      <div class="card"><?= tone_tile('target', 'blue') ?><h3>Our mission</h3><p>Give every Civil Service examinee a personal, adaptive reviewer that shows what to study and when they are ready.</p></div>
      <div class="card"><?= tone_tile('star', 'amber') ?><h3>Our vision</h3><p>More Filipinos passing the Civil Service Examination and building careers in public service.</p></div>
      <div class="card"><?= tone_tile('cpu', 'violet') ?><h3>Our approach</h3><p>Clear, explainable rules: diagnostic results, mastery levels, adaptive practice, and an honest readiness score.</p></div>
    </div>
    <div class="facts-band">
      <div><strong>5</strong><span>subject areas</span></div>
      <div><strong>2</strong><span>exam levels</span></div>
      <div><strong>80%</strong><span>passing mark target</span></div>
      <div><strong>24/7</strong><span>online access</span></div>
    </div>
  </section>

  <section class="split" id="revi">
    <div class="split-art" style="--c:#f7761f"><?= mascot_img('fox-wave', 270) ?></div>
    <div>
      <span class="eyebrow">Meet Revi</span>
      <h2>Your review buddy</h2>
      <p>Revi the fox wears the REVIO uniform and stays with you from your first diagnostic to your last mock exam. Revi shares study tips, cheers your high scores, and helps you bounce back after a tough set.</p>
      <ul class="checks">
        <li><?= icon('check', 18) ?>Tips that match how you are doing</li>
        <li><?= icon('check', 18) ?>Celebrates streaks and badges</li>
        <li><?= icon('check', 18) ?>Always one click away for help</li>
      </ul>
    </div>
  </section>

  <section class="split reverse" id="coverage">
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
    <div>
      <span class="eyebrow">What we cover</span>
      <h2>Built around the exam</h2>
      <p>Questions and lessons follow the subject areas of the Civil Service Examination. General Information includes:</p>
      <ul class="checks">
        <li><?= icon('check', 18) ?>The 1987 Philippine Constitution</li>
        <li><?= icon('check', 18) ?>RA 6713: Code of Conduct and Ethical Standards</li>
        <li><?= icon('check', 18) ?>Peace and human rights concepts</li>
        <li><?= icon('check', 18) ?>Environmental management and protection</li>
      </ul>
    </div>
  </section>

  <?= cta_band() ?>
</div>
