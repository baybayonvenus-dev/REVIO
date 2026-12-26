// End-to-end test: drives the real PHP app over HTTP against a throwaway in-memory Postgres (PGlite).
// It uses HTTPS mode, like the Vercel deployment, and never touches Supabase, email, or Gemini.
// Run: cd tests/e2e, then npm install (first time only), then npm test
import { after, before, test } from 'node:test';
import assert from 'node:assert/strict';
import { execFile, execFileSync, spawn } from 'node:child_process';
import crypto from 'node:crypto';
import fs from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import { promisify } from 'node:util';
import { PGlite } from '@electric-sql/pglite';

const REPO = path.resolve(import.meta.dirname, '../..');
const PASSWORD = 'review-2026';
const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'revio-e2e-'));   // the app's file cache goes here too
const db = new PGlite();
const servers = [], ports = [];   // PHP's local server handles one request at a time, so parallel requests need several
let passwordHash, appEnv;
let fault = null;   // { match, ran }: lose the next query that matches, before it runs or after (only the reply is lost)
let slow = null;    // queries that match wait 40 ms first, which widens any gap between "check" and "write"

const sql = async (text, params) => (await db.query(text, params)).rows;
const one = async (text, params) => (await sql(text, params))[0];
const listen = server => new Promise(done => server.listen(0, '127.0.0.1', () => done(server.address().port)));

/** Stands in for Supabase's POST /rest/v1/rpc/revio_sql. */
const bridge = http.createServer(async (req, res) => {
  let body = '';
  for await (const chunk of req) body += chunk;
  const { q, mode } = JSON.parse(body);
  const reply = (status, data) => { res.writeHead(status, { 'content-type': 'application/json' }); res.end(JSON.stringify(data)); };
  if (slow?.test(q)) await new Promise(done => setTimeout(done, 40));
  const lost = fault?.match.test(q) ? fault : null;
  if (lost) fault = null;
  try {
    const data = lost && !lost.ran ? null : (await db.query('select public.revio_sql($1, $2) as r', [q, mode])).rows[0].r;
    lost ? reply(500, { code: '08006', message: 'simulated outage' }) : reply(200, data);
  } catch (e) {
    reply(400, { code: e.code, message: e.message });
  }
});
/** Stands in for Google's token endpoint: the test uses the claims themselves as the sign-in code. */
const google = http.createServer(async (req, res) => {
  let body = '';
  for await (const chunk of req) body += chunk;
  const form = new URLSearchParams(body), ok = form.get('client_secret') === 'google-secret' && form.get('code') !== 'bad';
  res.writeHead(ok ? 200 : 400, { 'content-type': 'application/json' });
  res.end(JSON.stringify(ok ? { id_token: `x.${Buffer.from(form.get('code')).toString('base64url')}.x` } : { error: 'invalid_grant' }));
});
/** Mail server that hangs up at once: with APP_DEBUG=1 the app then shows the code instead of sending it. */
const mail = net.createServer(socket => { socket.on('error', () => {}); socket.destroy(); });

before(async () => {
  await db.exec(`create role anon; create role authenticated; create role service_role; create schema extensions; create schema storage;
    create table storage.buckets (id text primary key, name text, public boolean);`);
  for (const file of ['schema.sql', 'https-bridge.sql', 'seed.sql']) await db.exec(fs.readFileSync(path.join(REPO, 'supabase', file), 'utf8'));
  await db.exec("insert into settings (key, value) values ('admin_email_code', '0') on conflict (key) do update set value = '0'");   // its own test turns it on
  passwordHash = execFileSync('php', ['-r', `echo password_hash('${PASSWORD}', PASSWORD_BCRYPT, ['cost' => 4]);`]).toString();
  // Every key .env may hold is set here, because a real environment variable wins over .env.
  const env = appEnv = { ...process.env, DB_MODE: 'https', DATABASE_URL: 'postgresql://none:none@127.0.0.1:1/none',
    SUPABASE_URL: `http://127.0.0.1:${await listen(bridge)}`, SUPABASE_SERVICE_KEY: 'test', APP_SECRET: crypto.randomBytes(32).toString('hex'), APP_DEBUG: '1',
    SMTP_HOST: '127.0.0.1', SMTP_PORT: String(await listen(mail)), SMTP_USER: 'test@example.test', SMTP_PASS: 'test', GEMINI_API_KEY: '',
    GOOGLE_CLIENT_ID: 'google-id', GOOGLE_CLIENT_SECRET: 'google-secret', GOOGLE_TOKEN_URL: `http://127.0.0.1:${await listen(google)}`,
    TMP: temp, TEMP: temp, TMPDIR: temp };
  const log = fs.openSync(path.join(temp, 'php.log'), 'a');
  for (let i = 0; i < 4; i++) {
    const probe = net.createServer();
    const port = await listen(probe);
    await new Promise(done => probe.close(done));
    servers.push(spawn('php', ['-S', `127.0.0.1:${port}`, 'api/index.php'], { cwd: REPO, env, stdio: ['ignore', log, log] }));
    ports.push(port);
  }
  for (const port of ports) {
    for (let wait = 0; ; wait++) {
      try { await fetch(`http://127.0.0.1:${port}/login`); break; } catch (e) {
        if (wait > 100) throw e;
        await new Promise(done => setTimeout(done, 50));
      }
    }
  }
}, { timeout: 60_000 });

after(async () => {
  await Promise.all(servers.map(s => new Promise(done => { s.on('exit', done); s.kill(); })));
  bridge.closeAllConnections();
  bridge.close();
  google.closeAllConnections();
  google.close();
  mail.close();
  await db.close();
  fs.rmSync(temp, { recursive: true, force: true, maxRetries: 5 });
});

/** One visitor: keeps cookies and sends the page's CSRF token with every form. */
class Visitor {
  static turn = 0;
  cookies = new Map();
  constructor(ip = '203.0.113.1') { this.ip = ip; }

  async send(url, form) {
    const res = await fetch(`http://127.0.0.1:${ports[Visitor.turn++ % ports.length]}${url}`, {
      method: form ? 'POST' : 'GET', redirect: 'manual', body: form && new URLSearchParams(form),
      headers: { cookie: [...this.cookies].map(c => c.join('=')).join('; '), 'x-forwarded-for': this.ip },
    });
    for (const line of res.headers.getSetCookie()) {
      const [, name, value] = line.match(/^([^=]+)=([^;]*)/);
      this.code = decodeURIComponent(value).match(/Code: (\d{6})/)?.[1] ?? this.code;   // the emailed code, shown because APP_DEBUG=1
      value === '' || value === 'deleted' ? this.cookies.delete(name) : this.cookies.set(name, value);
    }
    return { status: res.status, to: res.headers.get('location'), html: await res.text() };
  }
  get(url) { return this.send(url); }
  async post(url, form) {
    this.csrf ??= (await this.get('/login')).html.match(/name="_csrf" value="(\w+)"/)[1];
    return this.send(url, { _csrf: this.csrf, ...form });
  }
  /** Message the next page will show. */
  flash() { return decodeURIComponent(this.cookies.get('revio_flash') ?? ''); }
}

/** Creates a verified account and signs in through the real login form. located: false = never asked for a city. */
async function member(email, { role = 'examinee', level = 'professional', located = true } = {}) {
  const { id } = await one('insert into users (full_name, email, password_hash, role, level, email_verified_at, location_at) values ($1, $2, $3, $4, $5, now(), case when $6 then now() end) returning id',
    ['Test Member', email, passwordHash, role, level, located]);
  const v = new Visitor();
  const r = await v.post(role === 'admin' ? '/admin/login' : '/login', { email, password: PASSWORD });
  assert.equal(r.to, role === 'admin' ? '/admin' : '/dashboard');
  return Object.assign(v, { id });
}

const expectStatus = (r, status, what) => assert.equal(r.status, status, `${what}: HTTP ${r.status} ${r.html.match(/<pre[^>]*>([^\n]*)/)?.[1] ?? ''}`);
const expectText = (r, text) => assert.ok(text.test(r.html), `page should show ${text}`);   // assert.match would print the whole page
const attemptId = r => Number(r.to?.match(/^\/exam\?id=(\d+)$/)?.[1]);

/** Adds a question bank with the real script. The bridge runs in this process, so the script must not block it. */
const importBank = async name => (await promisify(execFile)('php', ['scripts/import-bank.php', name], { cwd: REPO, env: appEnv })).stdout;
/** Questions of an attempt, in the order the examinee gets them. */
const served = id => sql('select q.id, q.correct_choice, q.figure, q.difficulty, t.name as topic, c.name as category from attempts a, unnest(a.question_ids) with ordinality s(id, no) join questions q on q.id = s.id join topics t on t.id = q.topic_id join categories c on c.id = t.category_id where a.id = $1 order by s.no', [id]);

/** Starts a 10-item practice set and returns its answer form: 7 right, 1 wrong, 2 blank. */
async function startPractice(v, form = {}) {
  const id = attemptId(await v.post('/start', { kind: 'practice', count: '10', ...form }));
  await v.post(`/exam?id=${id}`, { action: 'begin', minutes: '20' });
  const items = await sql('select q.id, q.correct_choice from attempts a, unnest(a.question_ids) s(id) join questions q on q.id = s.id where a.id = $1', [id]);
  assert.equal(items.length, 10);
  const answers = Object.fromEntries(items.slice(0, 7).map(q => [`q[${q.id}]`, q.correct_choice]));
  answers[`q[${items[7].id}]`] = items[7].correct_choice === 'A' ? 'B' : 'A';
  return { id, url: `/exam?id=${id}`, answers };
}
const savedAnswers = async id => Number((await one('select count(*) as n from answers where attempt_id = $1', [id])).n);
async function expectScored(v, id) {
  expectStatus(await v.get(`/result?id=${id}`), 200, 'result page');
  const a = await one('select submitted_at, score, total, percent::float as percent from attempts where id = $1', [id]);
  assert.ok(a.submitted_at, 'the attempt is finished');
  assert.deepEqual([a.score, a.total, a.percent, await savedAnswers(id)], [7, 10, 70, 10]);
}

test('sign-up: register, confirm the emailed code, pick a level, sign in again', async () => {
  const v = new Visitor();
  let r = await v.post('/register', { full_name: 'Ana Cruz', email: 'ana@example.test', password: PASSWORD, password_confirm: PASSWORD });
  assert.equal(r.to, '/verify');
  const code = v.code;
  assert.equal((await v.get('/dashboard')).to, '/verify', 'an unconfirmed account cannot enter');
  r = await v.post('/verify', { code: code === '000000' ? '111111' : '000000' });
  expectText(r, /That code is not correct/);
  assert.equal((await v.post('/verify', { code })).to, '/level');
  assert.equal((await v.post('/level', { level: 'professional', exam_date: '' })).to, '/exams');
  assert.equal((await v.get('/exams')).to, '/location', 'asked once where they live');
  assert.equal((await v.post('/location', { action: 'skip' })).to, '/exams');
  expectStatus(await v.get('/exams'), 200, 'practice page');
  await v.post('/logout', {});
  assert.equal((await v.get('/dashboard')).to, '/login');
  expectText(await v.post('/login', { email: 'ana@example.test', password: 'wrong-password' }), /Wrong email or password/);
  assert.equal((await v.post('/login', { email: 'ana@example.test', password: PASSWORD })).to, '/dashboard');
});

test('Google sign-in: new, existing, unconfirmed, and refused accounts', async () => {
  const signIn = async (claims, v = new Visitor()) => {
    const to = new URL((await v.get('/google')).to), ask = Object.fromEntries(to.searchParams);
    assert.equal(to.origin, 'https://accounts.google.com');
    assert.deepEqual([ask.client_id, ask.response_type, ask.scope], ['google-id', 'code', 'openid email profile']);
    assert.match(ask.redirect_uri, /^http:\/\/127\.0\.0\.1:\d+\/google\/callback$/);
    const code = typeof claims === 'string' ? claims : JSON.stringify({ aud: 'google-id', email_verified: true, name: 'Gia Reyes', ...claims });
    const r = await v.get('/google/callback?' + new URLSearchParams({ code, state: ask.state }));
    return Object.assign(v, { to: r.to });
  };
  const refused = async (claims, reason, page = '/login') => {
    const v = await signIn(claims);
    assert.equal(v.to, page);
    assert.match(v.flash(), reason);
    expectText(await v.get(page), new RegExp(`<div class="errors" role="alert">[^<]*${reason.source}`));   // stays on the page, not only a toast
    assert.ok(!v.cookies.has('revio_session'));
  };
  const account = email => one('select * from users where email = $1', [email]);
  for (const page of ['/login', '/register']) expectText(await new Visitor().get(page), /href="\/google"/);
  assert.ok(!/href="\/google"/.test((await new Visitor().get('/admin/login')).html), 'not for admins');
  assert.ok(!/href="\/google"/.test((await new Visitor().get('/')).html), 'the landing page stays simple');
  for (const page of ['/', '/features', '/how-it-works', '/about']) expectText(await new Visitor().get(page), new RegExp(`<nav class="tabbar"[^]*href="${page}" class="active"`));   // phone tab bar

  let v = await signIn({ email: 'Gia@gmail.com' });
  assert.equal(v.to, '/dashboard');
  assert.equal((await v.get('/dashboard')).to, '/level', 'no emailed code; the level comes next');
  const gia = await account('gia@gmail.com');
  assert.ok(gia.email_verified_at && gia.full_name === 'Gia Reyes');
  await signIn({ email: 'gia@gmail.com' });
  assert.equal((await sql("select 1 from users where email = 'gia@gmail.com'")).length, 1);

  await member('school@example.test');
  v = await signIn({ email: 'school@example.test', hd: 'example.test' });
  expectStatus(await v.get('/dashboard'), 200, 'the same account, opened with Google');
  assert.equal((await new Visitor().post('/login', { email: 'school@example.test', password: PASSWORD })).to, '/dashboard', 'the password still works');

  const squatter = new Visitor();
  await squatter.post('/register', { full_name: 'Not Owner', email: 'owner@gmail.com', password: PASSWORD, password_confirm: PASSWORD });
  v = await signIn({ email: 'owner@gmail.com' });
  assert.equal((await v.get('/dashboard')).to, '/level');
  assert.equal((await squatter.get('/dashboard')).to, '/login', 'the session of the person who never confirmed the email ends');
  expectText(await new Visitor().post('/login', { email: 'owner@gmail.com', password: PASSWORD }), /Wrong email or password/);

  await member('google-admin@gmail.com', { role: 'admin' });
  await refused({ email: 'google-admin@gmail.com' }, /already an administrator account/, '/admin/login');
  await member('google-off@gmail.com');
  await sql("update users set is_active = false where email = 'google-off@gmail.com'");
  await refused({ email: 'google-off@gmail.com' }, /deactivated/);
  await refused({ email: 'someone@yahoo.test' }, /cannot confirm who owns/);
  await refused({ email: 'gia@gmail.com', email_verified: false }, /cannot confirm who owns/);
  await refused({ email: 'gia@gmail.com', aud: 'another-app' }, /could not confirm/);
  await refused('bad', /could not confirm/);

  v = new Visitor();
  await v.get('/google');
  const claims = JSON.stringify({ aud: 'google-id', email_verified: true, email: 'gia@gmail.com' });
  assert.equal((await v.get('/google/callback?' + new URLSearchParams({ code: claims, state: 'forged' }))).to, '/login');
  assert.match(v.flash(), /expired/);
  assert.ok(!v.cookies.has('revio_session'), 'a sign-in this browser did not start is refused');
});

test('/ping reaches the database every time, so the free Supabase project stays active', async () => {
  const guest = new Visitor();
  expectText(await guest.get('/ping'), /^ok$/);
  fault = { match: /from settings/, ran: false };
  expectStatus(await guest.get('/ping'), 500, 'ping while the database is down');
  fault = null;
  const { crons } = JSON.parse(fs.readFileSync(path.join(REPO, 'vercel.json'), 'utf8'));
  assert.ok(crons.length >= 3 && crons.every(c => c.path === '/ping' && /^\d+ \d+ \* \* \*$/.test(c.schedule)), 'a few calls a day, each once a day (Hobby plan limit)');
});

test('every page opens for the right people only', async () => {
  const guest = new Visitor(), examinee = await member('pages@example.test'), admin = await member('pages-admin@example.test', { role: 'admin' });
  const pages = [
    [guest, ['/', '/features', '/how-it-works', '/about', '/privacy', '/terms', '/login', '/register', '/forgot', '/reset', '/admin/login']],
    [examinee, ['/dashboard', '/exams', '/mock', '/materials', '/analytics', '/readiness', '/study-plan', '/history', '/mistakes', '/bookmarks', '/profile', '/achievements', '/feedback', '/notifications', '/location', '/payment']],
    [admin, ['', '/users', '/questions', '/categories', '/topics', '/materials', '/announcements', '/achievements', '/mascot', '/exam-settings', '/rules', '/settings', '/attempts', '/feedback', '/reports', '/audit', '/backup', '/map', '/payments', '/payment-setup', '/account'].map(p => '/admin' + p)],
  ];
  await Promise.all(pages.flatMap(([v, urls]) => urls.map(async url => expectStatus(await v.get(url), 200, url))));
  assert.equal((await guest.get('/dashboard')).to, '/login');
  assert.equal((await guest.get('/admin/users')).to, '/admin/login');
  assert.equal((await examinee.get('/admin/users')).to, '/dashboard');
  expectStatus(await examinee.send('/feedback', { reason: 'Suggestion', message: 'no token' }), 419, 'form without a CSRF token');
});

test('practice set: start, submit, score, streak', async () => {
  const v = await member('practice@example.test');
  const set = await startPractice(v);
  assert.equal((await v.post(set.url, set.answers)).to, `/result?id=${set.id}`);
  await expectScored(v, set.id);
  expectText(await v.get('/dashboard'), /Study streak<\/span><strong>1 day</);
  expectText(await v.get('/dashboard'), /name="category_id" value="\d+"/);   // subject cards start a practice set
});

test('badges: earned after a set, progress is shown, late badges reach old work, subjects follow the level', async () => {
  const v = await member('badges@example.test'), admin = await member('badges-admin@example.test', { role: 'admin' });
  const owned = async () => (await sql('select a.name from user_achievements ua join achievements a on a.id = ua.achievement_id where ua.user_id = $1 order by a.name', [v.id])).map(r => r.name);
  const step = async name => (await v.get('/achievements')).html.match(new RegExp(`<div class="step-info">\\s*<strong>${name}</strong>[\\s\\S]*?</div>\\s*(?=<label|</div>)`))?.[0] ?? '';
  let r = await v.get('/achievements');
  expectText(r, /Earn your first badge!/);
  expectText(r, /Start here/);
  assert.ok(!r.html.includes('Clerical Scout'), 'no Clerical badges at the Professional level');

  const set = await startPractice(v, { category_id: String((await one("select id from categories where name = 'Verbal Ability'")).id) });
  await v.post(set.url, set.answers);
  assert.match(v.flash(), /New badge: First Step!/);
  assert.deepEqual(await owned(), ['First Step']);
  assert.match(await step('First Step'), /Earned/);
  assert.match(await step('Verbal Scout'), /width:70%[\s\S]*7 \/ 10 right answers[\s\S]*3 more to go/);
  assert.match(await step('Verbal Master'), /10 \/ 100 answers[\s\S]*70% right so far/);
  expectText(await v.get('/achievements'), /Almost there/);

  // Answer the wrong and blank ones right in a second set: 3 mistakes fixed, 10 different questions right, one perfect set.
  const again = await one(`insert into attempts (user_id, kind, level, question_ids, time_limit_minutes) select user_id, 'practice', level, question_ids, 20 from attempts where id = $1 returning id`, [set.id]);
  await v.post(`/exam?id=${again.id}`, Object.fromEntries((await served(again.id)).map(q => [`q[${q.id}]`, q.correct_choice])));
  assert.deepEqual(await owned(), ['First Step', 'Perfect Set', 'Subject Master', 'Verbal Scout']);
  assert.match(await step('Verbal Warrior'), /10 \/ 50 right answers/);   // 17 right answers, but only 10 different questions
  assert.match(await step('Comeback Kid'), /3 \/ 10 mistakes fixed/);

  // A badge the admin adds later is given as soon as the page opens, once.
  const late = { action: 'save', name: 'Verbal Sprout', icon: 'swords', description: 'Get 5 verbal questions right.', rule: 'correct', subject: 'Verbal Ability', threshold: '5', is_active: '1' };
  expectStatus(await admin.post('/admin/achievements', late), 303, 'new badge');
  expectText(await v.get('/achievements'), /New: Verbal Sprout!/);
  assert.ok(!(await v.get('/achievements')).html.includes('New: '), 'announced one time');
  assert.ok((await owned()).includes('Verbal Sprout'));
  await sql("delete from achievements where name = 'Verbal Sprout'");

  await sql("update users set level = 'subprofessional' where id = $1", [v.id]);
  r = await v.get('/achievements');
  expectText(r, /Clerical Scout/);
  assert.ok(!r.html.includes('Analytical Scout') && !r.html.includes('Chart Scout'), 'no Analytical badges at the Subprofessional level');
});

test('text that contains the SQL word "returning" is saved', async () => {
  const v = await member('returning@example.test'), admin = await member('returning-admin@example.test', { role: 'admin' });
  expectStatus(await v.post('/feedback', { reason: 'Suggestion', message: 'I keep returning to this page' }), 303, 'feedback');
  assert.equal((await one('select message from feedback where user_id = $1', [v.id]))?.message, 'I keep returning to this page');
  const { id } = await one('select id from materials order by id limit 1');
  expectStatus(await admin.post('/admin/materials', { action: 'save', id, title: 'Returning officers', body: 'x', is_published: '1' }), 303, 'lesson');
  assert.equal((await one('select title from materials where id = $1', [id])).title, 'Returning officers');
});

test('submit is all or nothing, and can always be repeated', async () => {
  const v = await member('submit@example.test');

  const lostQuery = await startPractice(v);
  fault = { match: /submitted_at = now\(\)/, ran: false };
  expectStatus(await v.post(lostQuery.url, lostQuery.answers), 500, 'submit during an outage');
  assert.equal(await savedAnswers(lostQuery.id), 0, 'nothing is half-saved');
  await v.post(lostQuery.url, lostQuery.answers);
  await expectScored(v, lostQuery.id);

  const lostReply = await startPractice(v);
  fault = { match: /submitted_at = now\(\)/, ran: true };
  expectStatus(await v.post(lostReply.url, lostReply.answers), 500, 'submit whose reply is lost');
  assert.equal((await v.post(lostReply.url, lostReply.answers)).to, `/result?id=${lostReply.id}`);
  await expectScored(v, lostReply.id);

  // Left behind by the old two-step submit: answers saved, attempt still open.
  const halfSaved = await startPractice(v);
  await sql('insert into answers (attempt_id, user_id, question_id, is_correct) select a.id, a.user_id, s.id, false from attempts a, unnest(a.question_ids) s(id) where a.id = $1', [halfSaved.id]);
  await v.post(halfSaved.url, halfSaved.answers);
  await expectScored(v, halfSaved.id);

  const twice = await startPractice(v);
  const both = await Promise.all([v.post(twice.url, twice.answers), v.post(twice.url, twice.answers)]);
  assert.deepEqual(both.map(r => r.to), Array(2).fill(`/result?id=${twice.id}`));
  await expectScored(v, twice.id);
});

test('an unfinished mock or diagnostic reopens only for the level it belongs to', async () => {
  const v = await member('levels@example.test');
  for (const kind of ['mock', 'diagnostic']) {
    await v.post('/level', { level: 'professional' });
    const professional = attemptId(await v.post('/start', { kind }));
    assert.equal(attemptId(await v.post('/start', { kind })), professional, 'same level: reopened');
    await v.post('/level', { level: 'subprofessional' });
    if (kind === 'mock') assert.ok(!/Resume/.test((await v.get('/mock')).html), 'no Resume button for the other level');
    const other = attemptId(await v.post('/start', { kind }));
    assert.notEqual(other, professional);
    assert.equal((await one('select level from attempts where id = $1', [other])).level, 'subprofessional');
  }
});

test('the tab-switch reset keeps the chosen topic and difficulty', async () => {
  const v = await member('reset@example.test');
  const topic = await one(`select t.id, t.category_id, count(*) as n from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id
    where q.is_active and q.difficulty = 'difficult' and c.for_professional group by t.id order by n desc limit 1`);
  assert.ok(Number(topic.n) >= 10, 'the seed has a topic with 10 hard questions');
  const set = await startPractice(v, { category_id: topic.category_id, topic_id: topic.id, difficulty: 'difficult' });
  expectStatus(await v.post(set.url, { action: 'reset' }), 204, 'reset');
  assert.deepEqual(await sql('select q.topic_id, q.difficulty, count(*)::int as n from attempts a, unnest(a.question_ids) s(id) join questions q on q.id = s.id where a.id = $1 group by 1, 2', [set.id]),
    [{ topic_id: topic.id, difficulty: 'difficult', n: 10 }]);

  const mixed = await startPractice(v);
  await v.post(mixed.url, { action: 'reset' });
  assert.ok((await one('select count(distinct q.topic_id)::int as n from attempts a, unnest(a.question_ids) s(id) join questions q on q.id = s.id where a.id = $1', [mixed.id])).n > 1, 'a mixed set stays mixed');
});

test('a broken streak shows 0 everywhere, yesterday\'s streak still counts', async () => {
  const v = await member('streak@example.test'), admin = await member('streak-admin@example.test', { role: 'admin' });
  const shown = async () => [
    (await v.get('/dashboard')).html.match(/Study streak<\/span><strong>(\d+)/)[1],
    (await v.get('/profile')).html.match(/Streak<\/span><strong>(\d+)/)[1],
    (await admin.get(`/admin/user?id=${v.id}`)).html.match(/Day streak<\/span><strong>(\d+)/)[1],
    (await admin.get('/admin/export?type=users')).html.match(/streak@example\.test,.*,(\d+),\d+$/m)[1],
  ];
  const lastActive = days => sql(`update users set streak_days = 7, last_active_date = (now() at time zone 'Asia/Manila')::date - $2::int where id = $1`, [v.id, days]);
  await lastActive(1);
  assert.deepEqual(await shown(), ['7', '7', '7', '7']);
  await lastActive(2);
  assert.deepEqual(await shown(), ['0', '0', '0', '0']);
});

test('deleting a topic that has questions is refused with a message', async () => {
  const admin = await member('topics-admin@example.test', { role: 'admin' });
  const { topic_id } = await one('select topic_id from questions limit 1');
  expectStatus(await admin.post('/admin/topics', { action: 'delete', id: topic_id }), 303, 'delete topic');
  assert.match(admin.flash(), /Cannot delete/);
  assert.ok(await one('select 1 as found from topics where id = $1', [topic_id]));
});

test('impossible dates are refused, not crashed on', async () => {
  const v = await member('dates@example.test'), admin = await member('dates-admin@example.test', { role: 'admin' });
  expectStatus(await admin.get('/admin/reports?from=2026-02-31&to=0000-01-01'), 200, 'reports');
  expectStatus(await admin.get('/admin/export?type=attempts&from=2026-02-31'), 200, 'export');
  const details = { form: 'details', full_name: 'Test Member', level: 'professional' };
  expectText(await v.post('/profile', { ...details, exam_date: '2027-02-31' }), /Enter a valid date/);
  expectStatus(await v.post('/level', { level: 'professional', exam_date: '2027-02-31' }), 303, 'level wizard');
  assert.equal((await v.post('/profile', { ...details, exam_date: '2027-02-28' })).to, '/profile');
  assert.equal((await one('select exam_date::text as d from users where id = $1', [v.id])).d, '2027-02-28');
});

test('password reset: 5 tries per code even in parallel, 5 codes an hour, then a new password works', async () => {
  await member('forgot@example.test');
  const v = new Visitor('203.0.113.2'), email = 'forgot@example.test', fresh = { password: 'new-pass-2026', password_confirm: 'new-pass-2026' };
  const latest = () => one("select e.id, e.attempts from email_codes e join users u on u.id = e.user_id where u.email = $1 order by e.id desc limit 1", [email]);
  const minuteLater = () => sql("update email_codes set created_at = created_at - interval '61 seconds'");

  await v.post('/forgot', { email });
  const locked = v.code;
  slow = /email_codes/;
  const wrong = Array.from({ length: 24 }, (_, i) => String((Number(locked) + 1 + i) % 1_000_000).padStart(6, '0'));
  const tries = await Promise.all(wrong.map(code => v.post('/reset', { email, code, ...fresh })));
  slow = null;
  assert.equal(tries.filter(r => /That code is not correct/.test(r.html)).length, 5, 'codes that were really checked');
  expectText(await v.post('/reset', { email, code: locked, ...fresh }), /Too many wrong tries/);

  let code;
  for (let sent = 2; sent <= 5; sent++) {
    await minuteLater();
    await v.post('/forgot', { email });
    code = v.code;
  }
  const fifth = await latest();
  await minuteLater();
  await v.post('/forgot', { email });
  assert.equal((await latest()).id, fifth.id, 'the 6th code in an hour is not made');

  assert.equal((await v.post('/reset', { email, code, ...fresh })).to, '/login');
  expectText(await v.post('/login', { email, password: PASSWORD }), /Wrong email or password/);
  assert.equal((await v.post('/login', { email, password: fresh.password })).to, '/dashboard');
});

test('one network can make 100 accounts and send 100 code emails a day', async () => {
  const ip = '203.0.113.3';
  const signUp = (name, v = new Visitor(ip)) => v.post('/register', { full_name: 'New Member', email: `${name}@signup.test`, password: PASSWORD, password_confirm: PASSWORD });
  const first = new Visitor(ip);
  assert.equal((await signUp('first', first)).to, '/verify');
  // Pretend that everything the app logged for this network happened 98 times today.
  await sql(`insert into login_attempts (email, ip) select email, ip from login_attempts, generate_series(1, 97) where ip = $1`, [ip]);
  const replies = await Promise.all(Array.from({ length: 8 }, (_, i) => signUp(`more${i}`)));
  const made = Number((await one("select count(*) as n from users where email like 'more%@signup.test'")).n);
  assert.ok(made <= 2, `${made} accounts made, at most 2 were left`);
  assert.ok(replies.some(r => /Too many new accounts/.test(r.html)));

  const other = new Visitor('203.0.113.4');
  assert.equal((await signUp('elsewhere', other)).to, '/verify', 'other networks are not affected');
  // The same account asks for a new code from the network that is at its limit.
  await sql(`insert into login_attempts (email, ip) select email, ip from login_attempts, generate_series(1, 2) where ip = $1`, [ip]);
  await sql("update email_codes set created_at = created_at - interval '61 seconds'");
  const { id } = await one('select max(id) as id from email_codes');
  other.ip = ip;
  await other.post('/verify', { action: 'resend' });
  assert.match(other.flash(), /Too many codes/);
  assert.equal((await one('select max(id) as id from email_codes')).id, id, 'no new code');
});

test('guests get 15 chat messages an hour', async () => {
  const v = new Visitor('203.0.113.5');
  await v.post('/login', { email: 'chat:ip:203.0.113.5', password: 'x' });   // must not use up a message
  const statuses = [];
  for (let i = 0; i < 16; i++) statuses.push((await v.post('/chat', { message: 'What is REVIO?' })).status);
  assert.deepEqual(statuses, [...Array(15).fill(503), 429]);   // 503: no Gemini key in this test, the message still counts
});

/** Fills in the real settings form with the values it shows, plus changes. */
async function saveSettings(admin, url, changes) {
  const { html } = await admin.get(url);
  const values = {};
  for (const [tag] of html.matchAll(/<input[^>]*>/g)) {
    const at = name => tag.match(new RegExp(`\\b${name}="([^"]*)"`))?.[1];
    if (!at('name') || at('type') === 'hidden' || at('type') === 'file' || (at('type') === 'checkbox' && !/ checked/.test(tag))) continue;
    values[at('name')] = at('value') ?? '';
  }
  return admin.post(url, { ...values, ...changes });
}

test('a question that was answered cannot be deleted, a new one can', async () => {
  const v = await member('answered@example.test'), admin = await member('answered-admin@example.test', { role: 'admin' });
  const set = await startPractice(v);
  await v.post(set.url, set.answers);
  const { question_id: id } = await one('select question_id from answers where attempt_id = $1 limit 1', [set.id]);
  assert.equal((await admin.post('/admin/questions', { action: 'delete', id })).to, `/admin/questions?edit=${id}`, 'opens the question, where it can be turned off');
  assert.match(admin.flash(), /already answered/);
  assert.equal(await savedAnswers(set.id), 10);
  const fresh = (await one("insert into questions (topic_id, stem, choice_a, choice_b, choice_c, choice_d, correct_choice) select id, 'New', 'a', 'b', 'c', 'd', 'A' from topics limit 1 returning id")).id;
  await admin.post('/admin/questions', { action: 'delete', id: fresh });
  assert.equal(await one('select 1 from questions where id = $1', [fresh]), undefined);
});

test('the admin sets how many warnings come before an exam resets', async () => {
  const v = await member('warnings@example.test'), admin = await member('warnings-admin@example.test', { role: 'admin' });
  const { url } = await startPractice(v);
  expectText(await v.get(url), /data-warnings="2"/);
  assert.equal((await saveSettings(admin, '/admin/exam-settings', { exam_warnings: '11' })).to, null, '11 is refused');
  assert.equal((await saveSettings(admin, '/admin/exam-settings', { exam_warnings: '3' })).to, '/admin/exam-settings');
  expectText(await v.get(url), /data-warnings="3"/);
  await saveSettings(admin, '/admin/exam-settings', { exam_warnings: '2' });
});

test('the dashboard counts "today" in Manila time', async () => {
  const v = await member('today@example.test'), admin = await member('today-admin@example.test', { role: 'admin' });
  const today = async () => Number((await admin.get('/admin')).html.match(/(\d+) today/)[1]);
  const finishedAt = minutes => sql(`insert into attempts (user_id, kind, level, question_ids, submitted_at, score, total, percent)
    values ($1, 'practice', 'professional', '{}', (date_trunc('day', now() at time zone 'Asia/Manila') + $2 * interval '1 minute') at time zone 'Asia/Manila', 1, 1, 100)`, [v.id, minutes]);
  const start = await today();
  await finishedAt(1);
  assert.equal(await today(), start + 1, 'one minute after midnight in Manila');
  await finishedAt(-1);
  assert.equal(await today(), start + 1, 'one minute before midnight is yesterday');
});

test('an admin can change their own name and password', async () => {
  const admin = await member('account-admin@example.test', { role: 'admin' });
  const other = new Visitor();
  await other.post('/admin/login', { email: 'account-admin@example.test', password: PASSWORD });
  expectText(await admin.post('/admin/account', { form: 'password', current_password: 'nope', new_password: 'better-pass-1', new_password_confirm: 'better-pass-1' }), /Current password is wrong/);
  assert.equal((await admin.post('/admin/account', { form: 'password', current_password: PASSWORD, new_password: 'better-pass-1', new_password_confirm: 'better-pass-1' })).to, '/admin/account');
  expectStatus(await admin.get('/admin'), 200, 'still signed in');
  assert.equal((await other.get('/admin')).to, '/admin/login', 'other devices are signed out');
  await admin.post('/admin/account', { form: 'details', full_name: 'Ada Admin' });
  assert.equal((await one('select full_name from users where id = $1', [admin.id])).full_name, 'Ada Admin');
});

test('making or removing an admin needs your own password', async () => {
  const admin = await member('roles-admin@example.test', { role: 'admin' }), v = await member('roles@example.test');
  const role = async id => (await one('select role from users where id = $1', [id])).role;
  expectText(await admin.get(`/admin/users?manage=${v.id}`), /Make admin/);
  await admin.post('/admin/users', { action: 'role', id: v.id, role: 'admin', password: 'wrong' });
  assert.equal(await role(v.id), 'examinee');
  await v.post('/admin/users', { action: 'role', id: v.id, role: 'admin', password: PASSWORD });
  assert.equal(await role(v.id), 'examinee', 'an examinee cannot promote themselves');
  await admin.post('/admin/users', { action: 'role', id: v.id, role: 'admin', password: PASSWORD });
  assert.equal(await role(v.id), 'admin');
  assert.equal((await v.get('/dashboard')).to, '/login', 'signed out, to come back through the admin sign-in');
  await admin.post('/admin/users', { action: 'role', id: admin.id, role: 'examinee', password: PASSWORD });
  assert.equal(await role(admin.id), 'admin', 'not on yourself');
  await admin.post('/admin/users', { action: 'role', id: v.id, role: 'examinee', password: PASSWORD });
  assert.equal(await role(v.id), 'examinee');
  assert.equal(Number((await one("select count(*) as n from audit_logs where details like $1", [`#${v.id} %`])).n), 2, 'both changes are logged');
  const { id } = await one("insert into users (full_name, email, password_hash) values ('Not Verified', 'unverified@example.test', 'x') returning id");
  await admin.post('/admin/users', { action: 'role', id, role: 'admin', password: PASSWORD });
  assert.equal(await role(id), 'examinee', 'the email must be confirmed first');
});

test('admin sign-in needs the emailed code', async () => {
  const boss = await member('code-admin@example.test', { role: 'admin' });
  await saveSettings(boss, '/admin/settings', { admin_email_code: '1' });
  try {
    const v = new Visitor();
    assert.equal((await v.post('/admin/login', { email: 'code-admin@example.test', password: PASSWORD, remember: '1' })).to, '/admin/code');
    assert.equal((await v.get('/admin')).to, '/admin/login', 'the password alone does not open the portal');
    const forged = new Visitor();
    forged.cookies.set('revio_session', v.cookies.get('revio_admin_step'));
    assert.equal((await forged.get('/admin')).to, '/admin/login', 'the half-way cookie is not a session');
    expectText(await v.post('/admin/code', { code: v.code === '000000' ? '111111' : '000000' }), /not correct/);
    assert.equal((await v.post('/admin/code', { code: v.code })).to, '/admin');
    expectStatus(await v.get('/admin'), 200, 'admin dashboard');
    assert.equal((await new Visitor().get('/admin/code')).to, '/admin/login', 'no password, no code page');
    assert.match((await one("select details from audit_logs where action = 'Signed in' order by id desc limit 1")).details, /203\.0\.113\.1/);
  } finally {
    await saveSettings(boss, '/admin/settings', { admin_email_code: '0' });
  }
});

test('location: asked once, only with consent, shown on the admin map', async () => {
  const v = await member('place@example.test', { located: false }), admin = await member('place-admin@example.test', { role: 'admin' });
  assert.equal((await v.get('/dashboard')).to, '/location');
  assert.match((await v.post('/start', { kind: 'practice' })).to, /^\/exam\?id=/, 'forms and running exams are never interrupted');
  const manila = { action: 'save', province: 'Metro Manila', city: 'Quezon City' };
  expectText(await v.post('/location', manila), /tick the box/);
  expectText(await v.post('/location', { ...manila, city: 'Atlantis', agree: '1' }), /Choose your province and city/);
  assert.equal((await one('select location_at from users where id = $1', [v.id])).location_at, null);
  assert.equal((await v.post('/location', { ...manila, agree: '1' })).to, '/exams');
  await sql("update users set full_name = 'Pin </script><b>Test' where id = $1", [v.id]);

  const map = await admin.get('/admin/map');
  const data = JSON.parse(map.html.match(/<script type="application\/json" id="map-data">(.*?)<\/script>/s)[1]);
  const pin = data.find(p => p.city === 'Quezon City');
  assert.deepEqual([pin.province, pin.n, pin.people], ['Metro Manila', 1, [{ id: v.id, name: 'Pin </script><b>Test' }]]);
  assert.ok(Math.abs(pin.at[0] - 14.63) < 0.1 && Math.abs(pin.at[1] - 121.03) < 0.1);
  expectText(await admin.get('/admin/users?province=Metro+Manila&city=Quezon+City'), /place@example\.test/);
  assert.equal((await v.get('/admin/map')).to, '/dashboard', 'examinees cannot open the map');

  await v.post('/location', { action: 'skip' });
  const { province, city, location_at } = await one('select province, city, location_at from users where id = $1', [v.id]);
  assert.deepEqual([province, city, location_at !== null], [null, null, true], 'removed when they change their mind');
});

test('payment: off by default; when on, an approved reference number opens access', async () => {
  const admin = await member('pay-admin@example.test', { role: 'admin' }), v = await member('pay@example.test'), rival = await member('pay-rival@example.test');
  const start = who => who.post('/start', { kind: 'practice', count: '10' });
  const pay = (who, reference) => who.post('/payment', { method: 'gcash', reference });
  const status = async () => (await sql('select status from payments where user_id = $1 order by id', [v.id])).map(p => p.status);
  expectText(await v.get('/payment'), /REVIO is free right now/);
  await pay(v, '1234567890123');
  assert.deepEqual(await status(), [], 'no payments while it is off');

  assert.equal((await saveSettings(admin, '/admin/payment-setup', { payment_on: '1' })).to, null, 'cannot switch on without an account to pay to');
  assert.equal((await saveSettings(admin, '/admin/payment-setup', { payment_on: '1', payment_price: '149', payment_days: '30', payment_free_days: '1', gcash_name: 'Juan D.', gcash_number: '09171234567' })).to, '/admin/payment-setup');
  try {
    assert.ok(attemptId(await start(v)), 'the free day still works');
    const running = await startPractice(v);
    await sql("update users set created_at = now() - interval '2 days' where id = any($1)", [[v.id, rival.id]]);
    assert.equal((await start(v)).to, '/payment');
    assert.equal((await v.get('/material?id=1')).to, '/payment');
    assert.equal((await v.post(running.url, running.answers)).to, `/result?id=${running.id}`, 'an exam that already started can be finished');
    expectText(await v.get('/payment'), /149[\s\S]*09171234567/);
    expectText(await pay(v, 'x!'), /reference number/);
    assert.equal((await pay(v, '1234 567 890 123')).to, '/payment');
    assert.deepEqual(await one('select reference, amount, days from payments where user_id = $1', [v.id]), { reference: '1234567890123', amount: 149, days: 30 });
    await pay(v, '9999999999999');
    assert.deepEqual(await status(), ['pending'], 'one waiting payment at a time');
    expectText(await pay(rival, '1234567890123'), /already used/);
    assert.equal((await start(v)).to, '/payment', 'waiting for approval is not access');

    expectText(await admin.get('/admin/payments'), /1234567890123/);
    const { id } = await one('select id from payments where user_id = $1', [v.id]);
    assert.equal((await v.post('/admin/payments', { id, status: 'approved' })).to, '/dashboard', 'an examinee cannot approve');
    assert.deepEqual(await status(), ['pending']);
    await Promise.all([admin.post('/admin/payments', { id, status: 'approved' }), admin.post('/admin/payments', { id, status: 'approved' })]);
    assert.deepEqual(await status(), ['approved']);
    assert.equal((await one("select round(extract(epoch from paid_until - now()) / 86400)::int as days from users where id = $1", [v.id])).days, 30, 'a double click adds the days once');
    assert.ok(attemptId(await start(v)));

    await pay(rival, '5555555555555');
    const second = (await one("select id from payments where reference = '5555555555555'")).id;
    await admin.post('/admin/payments', { id: second, status: 'rejected', note: 'Not found in GCash' });
    expectText(await rival.get('/payment'), /Not found in GCash/);
    assert.equal((await start(rival)).to, '/payment');
  } finally {
    await saveSettings(admin, '/admin/payment-setup', { payment_on: '0' });
  }
  assert.ok(attemptId(await start(rival)), 'free again when switched off');
});

test('the abstract reasoning test gives 100 random picture questions from easy to difficult and stays out of the exam subjects', async () => {
  const v = await member('logic@example.test'), admin = await member('logic-admin@example.test', { role: 'admin' });
  assert.ok(!(await v.get('/exams')).html.includes('Abstract Reasoning Test'), 'hidden while the bank has no logic questions');
  assert.equal((await v.post('/start', { kind: 'logic' })).to, '/logic');
  expectText(await v.get('/logic'), /No abstract reasoning questions yet/);

  assert.match(await importBank('logic'), /Added 3000 questions/);
  assert.match(await importBank('logic'), /Added 0 questions/);
  expectText(await v.get('/exams'), /Abstract Reasoning Test/);

  const id = attemptId(await v.post('/start', { kind: 'logic' })), url = `/exam?id=${id}`;
  const items = await served(id);
  assert.equal(new Set(items.map(q => q.id)).size, 100);
  assert.ok(items.every(q => q.category === 'Abstract Reasoning'));
  const perType = Object.values(Object.groupBy(items, q => q.topic)).map(list => list.length);
  assert.deepEqual(perType, Array(10).fill(10), 'even mix of the ten types');
  const steps = items.map(q => ['easy', 'moderate', 'difficult'].indexOf(q.difficulty));
  assert.deepEqual(steps, [...steps].sort(), 'easy first, difficult last');
  for (const level of [0, 1, 2]) assert.ok(steps.filter(s => s === level).length >= 30, 'every difficulty has its share');
  assert.equal(attemptId(await v.post('/start', { kind: 'logic' })), id, 'an unfinished test opens again');

  await v.post(url, { action: 'begin', minutes: '60' });
  const exam = await v.get(url);
  const pictures = items.reduce((n, q) => n + Object.keys(JSON.parse(q.figure)).length, 0);
  assert.equal(exam.html.match(/<svg[^>]*class="figure"/g).length, pictures, 'every picture is on the page');
  assert.ok(!exam.html.includes('Figure A</span>'), 'picture choices do not fall back to text');

  expectStatus(await v.post(url, { action: 'reset' }), 204, 'reset');
  const fresh = await served(id);
  assert.equal(fresh.length, 100);
  assert.notDeepEqual(fresh.map(q => q.id), items.map(q => q.id), 'a reset brings other questions');

  const answers = Object.fromEntries(fresh.map((q, i) => [`q[${q.id}]`, i < 90 ? q.correct_choice : 'ABCD'['ABCD'.indexOf(q.correct_choice) ^ 1]]));
  assert.equal((await v.post(url, answers)).to, `/result?id=${id}`);
  assert.deepEqual(await one('select score, total from attempts where id = $1', [id]), { score: 90, total: 100 });
  const result = await v.get(`/result?id=${id}`);
  expectText(result, /By question type/);
  expectText(result, /Matrix Patterns/);
  expectText(result, /class="figure"/);
  for (const page of ['/mistakes', '/history?kind=logic']) expectText(await v.get(page), page === '/mistakes' ? /class="figure"/ : /Abstract reasoning test/);
  expectText(await admin.get('/admin/attempts?kind=logic'), /logic@example\.test/);
  expectText(await admin.get(`/admin/questions?edit=${fresh[0].id}`), /class="figure"/);

  // The next test starts with questions this examinee has not answered yet.
  const next = await served(attemptId(await v.post('/start', { kind: 'logic' })));
  const answered = new Set(fresh.map(q => q.id));
  assert.ok(next.every(q => !answered.has(q.id)), 'no repeats while new questions are left');

  // Exam sets, readiness, and subject practice do not change.
  for (const kind of ['diagnostic', 'mock', 'practice']) {
    const other = await member(`logic-${kind}@example.test`);
    assert.ok((await served(attemptId(await other.post('/start', { kind, count: '50' })))).every(q => q.category !== 'Abstract Reasoning'), `${kind} has no logic questions`);
  }
  const readiness = (await v.get('/readiness')).html.replace(/<(a|nav)\b[\s\S]*?<\/\1>/g, '');   // without the menu links
  assert.ok(/Analytical Ability/.test(readiness) && !readiness.includes('Abstract Reasoning'));
});

test('the abstract reasoning page starts a short test of one question type and difficulty', async () => {
  await importBank('logic');
  const v = await member('quick@example.test');
  const page = await v.get('/logic');
  const types = await sql("select t.id, t.name from topics t join categories c on c.id = t.category_id where c.name = 'Abstract Reasoning'");
  assert.equal(types.length, 10);
  for (const t of types) assert.ok(page.html.includes(`value="${t.id}"`) && page.html.includes(t.name), `${t.name} is on the page`);
  assert.ok(page.html.match(/class="figure"/g).length >= 40, 'every type shows a sample picture for all, easy, medium and hard');
  assert.equal(page.html.match(/data-have='\{"all":300,"difficult":100,"easy":100,"moderate":100\}'>20 items/g).length, 10, 'every type tells how many questions it has');

  const full = attemptId(await v.post('/start', { kind: 'logic', count: '100' }));
  const chosenType = types.find(t => t.name === 'Matrix Patterns');
  const form = { kind: 'logic', count: '20', topic_id: chosenType.id, difficulty: 'moderate' };
  const id = attemptId(await v.post('/start', form));
  assert.notEqual(id, full, 'a short test does not reopen the full one');
  const chosen = async list => assert.deepEqual(await one("select count(*)::int as n, min(q.topic_id)::int as low, max(q.topic_id)::int as high, string_agg(distinct q.difficulty, ',') as difficulty from questions q where q.id = any($1)", [list.map(q => q.id)]),
    { n: 20, low: Number(chosenType.id), high: Number(chosenType.id), difficulty: 'moderate' });
  await chosen(await served(id));
  expectText(await v.get(`/exam?id=${id}`), /<\/svg>Medium<\/span>/);   // the intro names the chosen difficulty
  await v.post(`/exam?id=${id}`, { action: 'begin', minutes: '20' });
  assert.equal((await v.get(`/exam?id=${id}`)).html.match(/status-amber">Medium</g).length, 20, 'and so does every question');
  await v.post(`/exam?id=${id}`, { action: 'reset' });
  await chosen(await served(id));   // a reset keeps the type and the difficulty

  const mixed = await served(attemptId(await v.post('/start', { kind: 'logic', count: '20' })));
  assert.equal(new Set(mixed.map(q => q.topic)).size, 10, 'a mixed short test has every type');
  await sql("update questions set is_active = false where topic_id = $1 and difficulty = 'easy'", [chosenType.id]);
  assert.equal((await v.post('/start', { kind: 'logic', topic_id: chosenType.id, difficulty: 'easy' })).to, '/logic');   // none are left
  assert.equal(attemptId(await v.post('/start', { kind: 'logic', count: '100' })), full, 'the unfinished full test opens again');
});

test('the difficulty filter on the practice page counts and serves only the chosen difficulty', async () => {
  const v = await member('filter@example.test');
  const page = (await v.get('/exams')).html;
  const subject = await one("select c.id, count(*)::int as n, count(*) filter (where q.difficulty = 'difficult')::int as hard from questions q join topics t on t.id = q.topic_id join categories c on c.id = t.category_id where c.name = 'Verbal Ability' and q.is_active group by c.id");
  const card = page.match(new RegExp(`name="category_id" value="${subject.id}">[\\s\\S]*?</button>`))[0];
  assert.ok(card.includes(`by-all">${subject.n} questions<`) && card.includes(`by-difficult">${subject.hard} questions<`), card);
  for (const difficulty of ['easy', 'moderate', 'difficult']) {
    const id = attemptId(await v.post('/start', { kind: 'practice', count: '10', category_id: subject.id, difficulty }));
    const got = await one("select count(*)::int as n, string_agg(distinct q.difficulty, ',') as difficulty from attempts a join questions q on q.id = any(a.question_ids) where a.id = $1", [id]);
    assert.deepEqual(got, { n: 10, difficulty });
  }
  const mock = attemptId(await v.post('/start', { kind: 'mock' }));
  await v.post(`/exam?id=${mock}`, { action: 'begin' });
  assert.ok(!/status-(green|amber|red)">(Easy|Medium|Hard)</.test((await v.get(`/exam?id=${mock}`)).html), 'a mock exam does not tell the difficulty');
});

test('the chart exam and the assumptions exam use Professional questions and count as Analytical Ability', async () => {
  const v = await member('charts@example.test'), sub = await member('charts-sub@example.test', { level: 'subprofessional' }), admin = await member('charts-admin@example.test', { role: 'admin' });
  const before = (await v.get('/exams')).html;
  assert.ok(!/Chart Exam|Assumptions and Conclusions/.test(before), 'hidden while the bank has no such questions');
  assert.match(await importBank('charts'), /Added 240 questions/);
  assert.match(await importBank('assumptions'), /Added 100 questions/);
  for (const name of ['charts', 'assumptions']) assert.match(await importBank(name), /Added 0 questions/);

  const page = await v.get('/exams');
  for (const text of [/Chart Exam/, /Assumptions and Conclusions/]) {
    expectText(page, text);
    assert.ok(!text.test((await sub.get('/exams')).html), `${text} is a Professional topic`);
  }
  for (const [kind, topic, label] of [['charts', 'Data Interpretation', 'Chart exam'], ['assumptions', 'Assumptions and Conclusions', 'Assumptions exam']]) {
    assert.equal((await sub.post('/start', { kind })).to, '/exams');
    const id = attemptId(await v.post('/start', { kind, count: '50' })), url = `/exam?id=${id}`;
    const items = await served(id);
    assert.equal(new Set(items.map(q => q.id)).size, 50);
    assert.ok(items.every(q => q.topic === topic && q.category === 'Analytical Ability' && (kind !== 'charts' || q.figure)), kind);
    await v.post(url, { action: 'begin', minutes: '60' });
    const exam = (await v.get(url)).html;
    assert.equal((exam.match(/class="figure"|class="figure-table"/g) ?? []).length, kind === 'charts' ? 50 : 0, `${kind}: every chart is on the page`);
    assert.equal((await v.post(url, Object.fromEntries(items.map(q => [`q[${q.id}]`, q.correct_choice])))).to, `/result?id=${id}`);
    expectText(await v.get(`/result?id=${id}`), /By difficulty/);
    expectText(await v.get(`/history?kind=${kind}`), new RegExp(label));
    expectText(await admin.get(`/admin/attempts?kind=${kind}`), /charts@example\.test/);
    const next = await served(attemptId(await v.post('/start', { kind, count: '50' })));
    assert.ok(next.every(q => !items.some(old => old.id === q.id)), `${kind}: new questions first`);
  }
  expectText(await v.get('/analytics'), /Assumptions and Conclusions/);
});
