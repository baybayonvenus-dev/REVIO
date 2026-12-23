// End-to-end test: drives the real PHP app over HTTP against a throwaway in-memory Postgres (PGlite).
// It uses HTTPS mode, like the Vercel deployment, and never touches Supabase, email, or Gemini.
// Run: cd tests/e2e, then npm install (first time only), then npm test
import { after, before, test } from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync, spawn } from 'node:child_process';
import crypto from 'node:crypto';
import fs from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import { PGlite } from '@electric-sql/pglite';

const REPO = path.resolve(import.meta.dirname, '../..');
const PASSWORD = 'review-2026';
const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'revio-e2e-'));   // the app's file cache goes here too
const db = new PGlite();
const servers = [], ports = [];   // PHP's local server handles one request at a time, so parallel requests need several
let passwordHash;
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
/** Mail server that hangs up at once: with APP_DEBUG=1 the app then shows the code instead of sending it. */
const mail = net.createServer(socket => { socket.on('error', () => {}); socket.destroy(); });

before(async () => {
  await db.exec(`create role anon; create role authenticated; create role service_role; create schema extensions; create schema storage;
    create table storage.buckets (id text primary key, name text, public boolean);`);
  for (const file of ['schema.sql', 'https-bridge.sql', 'seed.sql']) await db.exec(fs.readFileSync(path.join(REPO, 'supabase', file), 'utf8'));
  passwordHash = execFileSync('php', ['-r', `echo password_hash('${PASSWORD}', PASSWORD_BCRYPT, ['cost' => 4]);`]).toString();
  // Every key .env may hold is set here, because a real environment variable wins over .env.
  const env = { ...process.env, DB_MODE: 'https', DATABASE_URL: 'postgresql://none:none@127.0.0.1:1/none',
    SUPABASE_URL: `http://127.0.0.1:${await listen(bridge)}`, SUPABASE_SERVICE_KEY: 'test', APP_SECRET: crypto.randomBytes(32).toString('hex'), APP_DEBUG: '1',
    SMTP_HOST: '127.0.0.1', SMTP_PORT: String(await listen(mail)), SMTP_USER: 'test@example.test', SMTP_PASS: 'test', GEMINI_API_KEY: '',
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

/** Creates a verified account and signs in through the real login form. */
async function member(email, { role = 'examinee', level = 'professional' } = {}) {
  const { id } = await one('insert into users (full_name, email, password_hash, role, level, email_verified_at) values ($1, $2, $3, $4, $5, now()) returning id',
    ['Test Member', email, passwordHash, role, level]);
  const v = new Visitor();
  const r = await v.post(role === 'admin' ? '/admin/login' : '/login', { email, password: PASSWORD });
  assert.equal(r.to, role === 'admin' ? '/admin' : '/dashboard');
  return Object.assign(v, { id });
}

const expectStatus = (r, status, what) => assert.equal(r.status, status, `${what}: HTTP ${r.status} ${r.html.match(/<pre[^>]*>([^\n]*)/)?.[1] ?? ''}`);
const expectText = (r, text) => assert.ok(text.test(r.html), `page should show ${text}`);   // assert.match would print the whole page
const attemptId = r => Number(r.to?.match(/^\/exam\?id=(\d+)$/)?.[1]);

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
  await v.post('/logout', {});
  assert.equal((await v.get('/dashboard')).to, '/login');
  expectText(await v.post('/login', { email: 'ana@example.test', password: 'wrong-password' }), /Wrong email or password/);
  assert.equal((await v.post('/login', { email: 'ana@example.test', password: PASSWORD })).to, '/dashboard');
});

test('every page opens for the right people only', async () => {
  const guest = new Visitor(), examinee = await member('pages@example.test'), admin = await member('pages-admin@example.test', { role: 'admin' });
  const pages = [
    [guest, ['/', '/features', '/how-it-works', '/about', '/login', '/register', '/forgot', '/reset', '/admin/login']],
    [examinee, ['/dashboard', '/exams', '/mock', '/materials', '/analytics', '/readiness', '/study-plan', '/history', '/mistakes', '/bookmarks', '/profile', '/achievements', '/feedback', '/notifications']],
    [admin, ['', '/users', '/questions', '/categories', '/topics', '/materials', '/announcements', '/achievements', '/mascot', '/exam-settings', '/rules', '/settings', '/attempts', '/feedback', '/reports', '/audit', '/backup'].map(p => '/admin' + p)],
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
    (await v.get('/profile')).html.match(/<strong>(\d+)<\/strong><span>Streak/)[1],
    (await admin.get(`/admin/user?id=${v.id}`)).html.match(/<strong>(\d+)<\/strong><span>Day streak/)[1],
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
