<?php
// Runs one real query. Supabase pauses a free project after a week with too few queries, so vercel.json calls this daily.
// When the database is down this answers 500, which shows up as a failed cron job in Vercel.
val('select count(*) from settings');   // not setting(): that one is cached and may skip the database
header('Content-Type: text/plain; charset=utf-8');
exit('ok');
