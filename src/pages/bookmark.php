<?php
// Toggle a bookmark. POST only.
if (!is_post()) redirect('/bookmarks');
$qid = (int)post('question_id');
if (val('delete from bookmarks where user_id = ? and question_id = ? returning question_id', [$user['id'], $qid])) {
    flash('Bookmark removed.');
} elseif (val('select 1 from questions where id = ?', [$qid])) {
    q('insert into bookmarks (user_id, question_id) values (?, ?) on conflict do nothing', [$user['id'], $qid]);
    flash('Question bookmarked.');
}
redirect(safe_back(post('back'), '/bookmarks'));
