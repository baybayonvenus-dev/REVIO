<?php
// Creates an attempt and sends the examinee to it. POST only.
if (!is_post()) redirect('/exams');
$kind = post('kind');
$level = $user['level'];
$categoryId = null;
switch ($kind) {
    case 'diagnostic':
    case 'mock':
        $cfg = exam_config($kind, $level);
        $ids = pick_by_category($level, (int)$cfg['question_count'], $kind === 'diagnostic');
        break;
    case 'adaptive':
        $ids = pick_adaptive($user);
        break;
    case 'mistakes':
        $ids = array_slice(wrong_question_ids((int)$user['id'], 30), 0, 30);
        break;
    case 'bookmarks':
        $ids = array_map('intval', array_column(rows('select b.question_id from bookmarks b join questions q on q.id = b.question_id where b.user_id = ? and q.is_active order by b.created_at desc limit 50', [$user['id']]), 'question_id'));
        break;
    case 'practice':
        $categoryId = (int)post('category_id');
        $count = in_array((int)post('count'), [10, 20, 30, 50], true) ? (int)post('count') : 20;
        $where = 'c.id = :cat and ' . level_column($level);
        $params = ['cat' => $categoryId];
        if (post('topic_id') !== '') {
            $where .= ' and t.id = :topic';
            $params['topic'] = (int)post('topic_id');
        }
        if (in_array(post('difficulty'), ['easy', 'moderate', 'difficult'], true)) {
            $where .= ' and q.difficulty = :diff';
            $params['diff'] = post('difficulty');
        }
        $ids = pick($where, $params, $count);
        break;
    default:
        redirect('/exams');
}
// Diagnostic and mock: reopen an unfinished one instead of piling up new copies.
if (in_array($kind, ['diagnostic', 'mock'], true)) {
    $openId = val("select id from attempts where user_id = ? and kind = ? and submitted_at is null order by started_at desc limit 1", [$user['id'], $kind]);
    if ($openId) redirect('/exam?id=' . (int)$openId);
}
if (!$ids) {
    flash('No questions available for that choice yet.', 'error');
    redirect('/exams');
}
// The timer is chosen in the exam's intro pop-up, so every attempt starts without one.
$id = create_attempt($user, $kind, $ids, null, $categoryId ?: null);
redirect('/exam?id=' . $id);
