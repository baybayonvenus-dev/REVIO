-- Full-text indexes for the Revi chatbot (src/chat.php: chat_retrieve). Safe to run more than once.
-- The chatbot works without them; they make lesson and question search fast. Run once in the Supabase SQL Editor.
create index if not exists materials_fts_idx on materials using gin (to_tsvector('english', title || ' ' || coalesce(body, '')));
create index if not exists questions_fts_idx on questions using gin (to_tsvector('english', stem || ' ' || coalesce(explanation, ''))) where is_active;
