-- HTTPS bridge: lets REVIO reach Supabase over HTTPS (port 443) when a network blocks
-- the Postgres ports 5432 and 6543 (common on school and office Wi-Fi).
-- Run this ONCE in the Supabase SQL Editor. start.bat then creates the tables for you.
--
-- Security: only the secret (service_role) key may call this function. That key already
-- has full access to your data, so keep it private: .env and Vercel settings only.

create or replace function public.revio_sql(q text, mode text default 'rows')
returns json
language plpgsql
security definer
set search_path = public, extensions
as $$
declare
  result json;
begin
  if mode = 'rows' then
    execute format('select coalesce(json_agg(t), %L::json) from (%s) t', '[]', q) into result;
  elsif mode = 'cte' then
    execute format('with t as (%s) select coalesce(json_agg(t), %L::json) from t', q, '[]') into result;
  else
    execute q;
    result := '[]'::json;
  end if;
  return result;
end
$$;

revoke all on function public.revio_sql(text, text) from public, anon, authenticated;
grant execute on function public.revio_sql(text, text) to service_role;

notify pgrst, 'reload schema';
