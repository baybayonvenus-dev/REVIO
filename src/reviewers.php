<?php
// Editorial provenance for seeded attachments; existing administrator uploads need no catalog entry.
declare(strict_types=1);

function reviewer_resources(): array
{
    static $resources;
    return $resources ??= json_decode(file_get_contents(__DIR__ . '/../data/reviewers/resources.json'), true, 512, JSON_THROW_ON_ERROR);
}

function reviewer_metadata(string $fileUrl): ?array
{
    static $byUrl;
    $byUrl ??= array_column(reviewer_resources(), null, 'file_url');
    return $byUrl[$fileUrl] ?? null;
}

/** Year means the documented source year, never the date of an assumed past examination. */
function reviewer_filter_materials(array $materials, string $format, string $year): array
{
    return array_values(array_filter($materials, function (array $m) use ($format, $year): bool {
        $url = (string)($m['file_url'] ?? '');
        $meta = reviewer_metadata($url);
        if ($format === 'lesson' && $url !== '') return false;
        if ($format === 'pdf' && ($meta['format'] ?? strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION))) !== 'pdf') return false;
        if (in_array($format, ['practice', 'guide', 'archive'], true) && ($meta['kind'] ?? '') !== $format) return false;
        if ($year === 'undated' && ($meta['year'] ?? null) !== null) return false;
        if ($year !== '' && $year !== 'undated' && (string)($meta['year'] ?? '') !== $year) return false;
        return true;
    }));
}

/** Subject banks behind an original REVIO PDF (the same JSON the PDF is built from), so the app can show it as a page. */
function reviewer_bank_slugs(string $fileUrl): array
{
    $slugs = ['verbal', 'numerical', 'analytical', 'clerical', 'general'];
    if (!preg_match('#^/assets/reviewers/revio-([a-z]+)-\d+\.pdf$#', $fileUrl, $m)) return [];
    return $m[1] === 'practice' ? $slugs : array_values(array_intersect($slugs, [$m[1]]));
}

function reviewer_bank(string $fileUrl): array
{
    $bank = [];
    foreach (reviewer_bank_slugs($fileUrl) as $slug) {
        $bank[$slug] = json_decode(file_get_contents(__DIR__ . "/../data/reviewers/$slug.json"), true, 512, JSON_THROW_ON_ERROR);
    }
    return $bank;
}

/** Google Drive file links open in Drive's own embeddable viewer; other hosts may refuse framing. */
function reviewer_embed_url(string $fileUrl): ?string
{
    return preg_match('#^https://drive\.google\.com/file/d/([\w-]+)/#', $fileUrl, $m) ? "https://drive.google.com/file/d/$m[1]/preview" : null;
}

/**
 * Splits a plain-text lesson into display blocks: numbered or "Step n:" lines become a list,
 * "Tip:" paragraphs become a tip, and "Label: text" paragraphs get a heading with worked
 * calculations (sentences with "=" and a digit) pulled out as examples.
 */
function lesson_blocks(string $body): array
{
    $blocks = [];
    foreach (preg_split('/\R\s*\R/', trim($body)) ?: [] as $para) {
        $lines = preg_split('/\R/', trim($para));
        $intro = [];
        $items = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^(?:\d+[.)]|Step\s+\d+:|[-•])\s+(.+)$/u', $line, $m)) $items[] = $m[1];
            elseif ($items) $items[count($items) - 1] .= ' ' . $line;
            else $intro[] = $line;
        }
        if ($items) {
            $blocks[] = ['type' => 'list', 'title' => rtrim(implode(' ', $intro), ': '), 'items' => $items];
            continue;
        }
        $text = implode(' ', $intro);
        if ($text === '') continue;
        if (preg_match('/^(Tip|Note|Remember|Tandaan)\s*:\s*(.+)$/iu', $text, $m)) {
            $blocks[] = ['type' => 'tip', 'title' => ucfirst($m[1]), 'text' => $m[2]];
            continue;
        }
        $title = preg_match('/^([^.:=]{3,48}):\s+(.+)$/u', $text, $m) ? $m[1] : '';
        if ($title !== '') $text = $m[2];
        // Split after a sentence end, but not after "..." or inside numbers like 0.15.
        $sentences = preg_split('/(?<=[^.][.!?])\s+(?=[A-Z0-9"“])/u', $text);
        if ($title === '' && preg_match('/^([^=]{3,40}?)\s*=/u', $sentences[0], $m)) $title = $m[1];
        $isExample = fn(string $s): bool => str_contains($s, '=') && preg_match('/\d/', $s) === 1;
        $examples = array_values(array_filter($sentences, $isExample));
        $rest = array_values(array_filter($sentences, fn($s) => !$isExample($s)));
        if ($title === '' && !$rest) [$rest, $examples] = [$sentences, []];   // all numbers, no rule: keep as text
        $blocks[] = ['type' => 'point', 'title' => $title, 'text' => implode(' ', $rest), 'examples' => $examples];
    }
    return $blocks;
}

/** Adds the generated bank (data/bank/*.json, or only the named file) in batches; re-running inserts only questions that are missing. */
function import_question_bank(string $only = '*', int $batch = 250): int
{
    $before = (int)val('select count(*) from questions');
    foreach (glob(ROOT . "/data/bank/$only.json") ?: [] as $file) {
        $items = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $category = $items[0]['category'];
        if ($category === LOGIC_CATEGORY) {
            q("insert into categories (name, description, for_professional, for_subprofessional, sort_order)
                values (?, 'Pattern puzzles for the abstract reasoning test. Not part of the mock exams.', false, false, 6) on conflict (name) do nothing", [LOGIC_CATEGORY]);
        }
        if (in_array(basename($file, '.json'), ['logic', 'assumptions'], true)) {   // topics that seed.sql does not have
            foreach (array_unique(array_column($items, 'topic')) as $topic) {
                q('insert into topics (category_id, name) select id, ? from categories where name = ? on conflict (category_id, name) do nothing', [$topic, $category]);
            }
        }
        foreach (array_chunk($items, $batch) as $chunk) {
            $values = [];
            foreach ($chunk as $q) {
                $fields = [$q['category'], $q['topic'], $q['difficulty'], $q['stem'], ...array_values($q['choices']), $q['correct_choice'], $q['explanation'], $q['figure'] ?? null];
                $values[] = '(' . implode(', ', array_map('sql_literal', $fields)) . ')';
            }
            db()->exec('insert into questions (topic_id, difficulty, stem, choice_a, choice_b, choice_c, choice_d, correct_choice, explanation, figure)
                select t.id, v.difficulty, v.stem, v.a, v.b, v.c, v.d, v.correct, v.explanation, v.figure
                from (values ' . implode(",\n", $values) . ') as v(category, topic, difficulty, stem, a, b, c, d, correct, explanation, figure)
                join categories c on c.name = v.category join topics t on t.category_id = c.id and t.name = v.topic
                where not exists (select 1 from questions e where e.topic_id = t.id and e.stem = v.stem
                    and e.choice_a = v.a and e.choice_b = v.b and e.choice_c = v.c and e.choice_d = v.d
                    and e.figure is not distinct from v.figure)');
        }
    }
    cache_clear();
    return (int)val('select count(*) from questions') - $before;
}
