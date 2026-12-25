<?php
// Database backup (download) and recovery instructions. Restore runs from the command line only,
// so a stolen admin session cannot overwrite the database from the browser.
$title = 'Backup';
if (is_post()) {
    $dump = ['app' => 'revio', 'generated_at' => date('c'), 'tables' => []];
    foreach (BACKUP_TABLES as $t) $dump['tables'][$t] = rows("select * from $t order by 1");
    audit('Downloaded backup');
    $gz = gzencode(json_encode($dump, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/gzip');
    header('Content-Disposition: attachment; filename="revio-backup-' . date('Ymd-His') . '.json.gz"');
    header('Content-Length: ' . strlen($gz));
    echo $gz;
    exit;
}
$counts = [];
foreach (BACKUP_TABLES as $t) $counts[$t] = (int)val("select count(*) from $t");
$last = row("select l.created_at, u.full_name from audit_logs l left join users u on u.id = l.admin_id where l.action = 'Downloaded backup' order by l.created_at desc limit 1");
?>
<?= heading('database', 'Backup and recovery', $last ? 'Last backup ' . fmt_date($last['created_at'], 'M j, Y g:i A') . ' by ' . ($last['full_name'] ?? 'unknown') : 'No backup downloaded yet') ?>
<?= cover('navy', 'fox-coach', 'Backup and recovery', $last ? 'Last backup ' . fmt_date($last['created_at'], 'M j, Y g:i A') : 'No backup downloaded yet', '<form method="post">' . csrf_field() . '<button class="button button-yellow">' . icon('download') . 'Download backup</button></form>') ?>
<div class="grid">
  <section class="card">
    <h2><?= icon('download') ?>What is saved</h2>
    <p style="margin-bottom:16px">Saves every table as one compressed file (.json.gz). The file contains password hashes and personal data: store it somewhere private.</p>
    <p style="margin-top:16px"><small>Vercel limits a download to 4.5 MB. For a large database, use <code>pg_dump</code> with your Supabase connection string, or Supabase's daily backups on the Pro plan.</small></p>
  </section>
  <section class="card">
    <h2><?= icon('shield') ?>Recover</h2>
    <ol style="margin:0;padding-left:20px">
      <li>Create an empty Supabase project and run <code>supabase/schema.sql</code> (not seed.sql).</li>
      <li>Put its connection string in <code>.env</code> as <code>DATABASE_URL</code>.</li>
      <li>Run <code>php scripts/restore.php revio-backup-….json.gz</code>.</li>
    </ol>
  </section>
</div>
<section class="card">
  <h2><?= icon('list') ?>Records per table</h2>
  <div class="facts"><?php foreach ($counts as $t => $n): ?><div><span><?= e(str_replace('_', ' ', $t)) ?></span><strong><?= $n ?></strong></div><?php endforeach; ?></div>
</section>
