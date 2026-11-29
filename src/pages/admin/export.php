<?php
// CSV report export. PDF: the Reports page prints to PDF through the browser.
$type = get('type');
if (!in_array($type, ['users', 'attempts', 'kinds', 'categories', 'questions'], true)) redirect('/admin/reports');
$valid = fn(string $d) => DateTimeImmutable::createFromFormat('!Y-m-d', $d) ? $d : null;
$from = $valid(get('from')) ?? date('Y-m-d', strtotime('-29 days'));
$to = $valid(get('to')) ?? date('Y-m-d');
[$headers, $data] = report_data($type, $from, $to);
audit('Exported report', "$type $from to $to");

while (ob_get_level()) ob_end_clean();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="revio-' . $type . '-' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM so Excel reads UTF-8 (₱, ñ)
fputcsv($out, $headers, ',', '"', '');
foreach ($data as $r) {
    // Block spreadsheet formula injection from user-entered text.
    fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'$v" : $v, array_values($r)), ',', '"', '');
}
exit;
