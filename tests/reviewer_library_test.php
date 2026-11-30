<?php
declare(strict_types=1);
require __DIR__ . '/../src/app.php';
$errors = [];
$check = function (bool $ok, string $message) use (&$errors): void { if (!$ok) $errors[] = $message; };
if (!function_exists('reviewer_resources') || !function_exists('practice_filter')) {
    fwrite(STDERR, "Reviewer metadata, filters, and mixed-practice selection are not implemented.\n"); exit(1);
}
$resources = reviewer_resources();
$years = array_column($resources, 'year');
foreach (range(2020, 2025) as $year) $check(in_array($year, $years, true), "Missing verified year $year");
$fixtures = [['file_url' => null, 'title' => 'Existing lesson']];
foreach ($resources as $i => $r) {
    $check(!empty($r['publisher']) && !empty($r['source_url']) && !empty($r['summary']), "Resource $i provenance");
    $check(in_array($r['kind'], ['practice', 'guide', 'archive'], true), "Resource $i type");
    $fixtures[] = ['file_url' => $r['file_url'], 'title' => $r['title']];
}
$check(count(reviewer_filter_materials($fixtures, 'lesson', '')) === 1, 'Lessons must exclude attachments');
$check(count(reviewer_filter_materials($fixtures, '', '2020')) >= 1, '2020 filter must find a documented source');
foreach (reviewer_filter_materials($fixtures, '', '2020') as $m) $check(reviewer_metadata((string)$m['file_url'])['year'] === 2020, 'Year filter leaked another year');
foreach (reviewer_filter_materials($fixtures, 'practice', '') as $m) $check(reviewer_metadata((string)$m['file_url'])['kind'] === 'practice', 'Practice filter included guidance');
$check(count(reviewer_filter_materials($fixtures, '', '1999')) === 0, 'Unknown year must return no results');
$check(count(reviewer_filter_materials($fixtures, '', '')) === count($fixtures), 'No filter must preserve existing materials');
[$where, $params] = practice_filter('professional', 0, 0, '');
$check(str_contains($where, 'c.for_professional') && !str_contains($where, ':cat'), 'Mixed practice must enforce level and allow all categories');
[$where, $params] = practice_filter('subprofessional', 4, 8, 'difficult');
$check(str_contains($where, 'c.for_subprofessional') && $params === ['cat' => 4, 'topic' => 8, 'diff' => 'difficult'], 'Subject practice must retain topic, difficulty and level filters');
foreach ([[-1, 0, 'category'], [0, -1, 'topic']] as [$categoryId, $topicId, $filter]) {
    try {
        practice_filter('professional', $categoryId, $topicId, '');
        $check(false, "Practice must reject a negative $filter ID");
    } catch (InvalidArgumentException) {
        // Invalid selections must not fall back to mixed practice.
    }
}
$check(count(reviewer_bank_slugs('/assets/reviewers/revio-practice-600.pdf')) === 5, 'Complete reviewer must read all five subjects in the app');
$check(reviewer_bank_slugs('/assets/reviewers/revio-clerical-120.pdf') === ['clerical'], 'Subject reviewer must read its own subject');
foreach (['/assets/reviewers/revio-secret-120.pdf', '/assets/reviewers/revio-../verbal-1.pdf', 'https://example.com/revio-verbal-120.pdf'] as $url) {
    $check(reviewer_bank_slugs($url) === [], "Unknown attachment must not load a bank: $url");
}
$check(count(reviewer_bank('/assets/reviewers/revio-verbal-120.pdf')['verbal'] ?? []) === 120, 'Verbal reader must show 120 questions');
$check(reviewer_embed_url('https://drive.google.com/file/d/abc_1-2/view') === 'https://drive.google.com/file/d/abc_1-2/preview', 'Drive PDFs must embed');
$check(reviewer_embed_url('https://www.csc.gov.ph/x.pdf') === null, 'Other hosts must not embed');
if ($errors) { fwrite(STDERR, implode("\n", $errors) . "\n"); exit(1); }
echo "Reviewer provenance, year/format filters, and mixed/subject practice checks passed.\n";
