-- REVIO database schema for Supabase (PostgreSQL).
-- Run this first in the Supabase SQL Editor, then run seed.sql.
-- Safe to re-run: every object uses IF NOT EXISTS.

create table if not exists users (
  id               bigint generated always as identity primary key,
  full_name        text not null,
  email            text not null unique check (email = lower(email)),
  password_hash    text not null,
  role             text not null default 'examinee' check (role in ('examinee', 'admin')),
  level            text check (level in ('professional', 'subprofessional')),
  exam_date        date,
  is_active        boolean not null default true,
  session_version  int not null default 1,       -- bumped on password change to sign out other devices
  streak_days      int not null default 0,
  last_active_date date,
  created_at       timestamptz not null default now()
);
alter table users add column if not exists email_verified_at timestamptz;   -- set after the 6-digit email code
-- City the examinee chose to share, for Admin > Map. location_at = when they answered; it is set with no city when they declined.
alter table users add column if not exists province    text;
alter table users add column if not exists city        text;
alter table users add column if not exists location_at timestamptz;
alter table users add column if not exists paid_until  timestamptz;   -- end of approved payments; matters only while payment is on

-- One-time 6-digit codes sent by email: account verification, password reset, and admin sign-in. Only a hash is stored.
create table if not exists email_codes (
  id         bigint generated always as identity primary key,
  user_id    bigint not null references users on delete cascade,
  purpose    text not null,
  code_hash  text not null,
  attempts   int not null default 0,
  expires_at timestamptz not null,
  created_at timestamptz not null default now()
);
create index if not exists email_codes_user_idx on email_codes (user_id, purpose, created_at desc);
alter table email_codes drop constraint if exists email_codes_purpose_check;
alter table email_codes add constraint email_codes_purpose_check check (purpose in ('verify', 'reset', 'admin'));

-- GCash and Maya payments typed in by examinees and checked by an admin. amount and days are copied from the settings when sent.
create table if not exists payments (
  id          bigint generated always as identity primary key,
  user_id     bigint not null references users on delete cascade,
  method      text not null check (method in ('gcash', 'maya')),
  reference   text not null,
  amount      int not null,
  days        int not null,
  status      text not null default 'pending' check (status in ('pending', 'approved', 'rejected')),
  note        text,
  created_at  timestamptz not null default now(),
  reviewed_at timestamptz,
  reviewed_by bigint references users on delete set null
);
-- A reference number counts once, and an examinee has one payment waiting at a time.
create unique index if not exists payments_reference_idx on payments (method, reference) where status <> 'rejected';
create unique index if not exists payments_pending_idx on payments (user_id) where status = 'pending';
create index if not exists payments_status_idx on payments (status, created_at desc);

create table if not exists categories (
  id                  bigint generated always as identity primary key,
  name                text not null unique,
  description         text,
  for_professional    boolean not null default true,
  for_subprofessional boolean not null default true,
  sort_order          int not null default 0
);

create table if not exists topics (
  id          bigint generated always as identity primary key,
  category_id bigint not null references categories on delete cascade,
  name        text not null,
  unique (category_id, name)
);

create table if not exists questions (
  id             bigint generated always as identity primary key,
  topic_id       bigint not null references topics on delete restrict,
  difficulty     text not null default 'moderate' check (difficulty in ('easy', 'moderate', 'difficult')),
  stem           text not null,
  choice_a       text not null,
  choice_b       text not null,
  choice_c       text not null,
  choice_d       text not null,
  correct_choice char(1) not null check (correct_choice in ('A', 'B', 'C', 'D')),
  explanation    text,
  in_diagnostic  boolean not null default false,
  is_active      boolean not null default true,
  created_at     timestamptz not null default now()
);
alter table questions add column if not exists figure text;   -- pictures of the question and its choices as JSON, drawn by src/figures.php
create index if not exists questions_topic_idx on questions (topic_id) where is_active;
-- Chatbot search (src/chat.php). Existing databases: run supabase/chat-search.sql.
create index if not exists questions_fts_idx on questions using gin (to_tsvector('english', stem || ' ' || coalesce(explanation, ''))) where is_active;

create table if not exists materials (
  id           bigint generated always as identity primary key,
  category_id  bigint references categories on delete set null,
  topic_id     bigint references topics on delete set null,
  title        text not null,
  body         text,
  file_url     text,
  is_published boolean not null default false,
  created_at   timestamptz not null default now()
);
create index if not exists materials_fts_idx on materials using gin (to_tsvector('english', title || ' ' || coalesce(body, '')));

-- One row per (exam kind, level): question count, time limit, passing score.
create table if not exists exam_configs (
  kind               text not null check (kind in ('diagnostic', 'mock')),
  level              text not null check (level in ('professional', 'subprofessional')),
  question_count     int not null check (question_count between 1 and 300),
  time_limit_minutes int check (time_limit_minutes between 1 and 600),
  passing_score      int not null default 80 check (passing_score between 1 and 100),
  primary key (kind, level)
);

create table if not exists attempts (
  id                 bigint generated always as identity primary key,
  user_id            bigint not null references users on delete cascade,
  kind               text not null check (kind in ('diagnostic', 'practice', 'mock', 'adaptive', 'mistakes', 'bookmarks', 'logic', 'charts', 'assumptions')),
  level              text not null,
  category_id        bigint references categories on delete set null,
  question_ids       bigint[] not null,           -- questions in the order they were served
  time_limit_minutes int,
  started_at         timestamptz not null default now(),
  submitted_at       timestamptz,
  score              int,
  total              int,
  percent            numeric(5, 2)
);
alter table attempts drop constraint if exists attempts_kind_check;   -- older databases do not know the special exams yet
alter table attempts add constraint attempts_kind_check check (kind in ('diagnostic', 'practice', 'mock', 'adaptive', 'mistakes', 'bookmarks', 'logic', 'charts', 'assumptions'));
create index if not exists attempts_user_idx on attempts (user_id, started_at desc);

-- The answer log. Every intelligent feature (mastery, adaptive, plan, readiness) reads from here.
create table if not exists answers (
  id          bigint generated always as identity primary key,
  attempt_id  bigint not null references attempts on delete cascade,
  user_id     bigint not null references users on delete cascade,
  question_id bigint not null references questions on delete cascade,
  chosen      char(1),                            -- null = left blank (counted wrong)
  is_correct  boolean not null,
  answered_at timestamptz not null default now(),
  unique (attempt_id, question_id)
);
create index if not exists answers_user_idx on answers (user_id, answered_at desc);
create index if not exists answers_question_idx on answers (question_id);

create table if not exists bookmarks (
  user_id     bigint not null references users on delete cascade,
  question_id bigint not null references questions on delete cascade,
  created_at  timestamptz not null default now(),
  primary key (user_id, question_id)
);

create table if not exists feedback (
  id          bigint generated always as identity primary key,
  user_id     bigint not null references users on delete cascade,
  question_id bigint references questions on delete set null,  -- null = general feedback
  reason      text not null,
  message     text,
  status      text not null default 'open' check (status in ('open', 'resolved', 'dismissed')),
  admin_note  text,
  created_at  timestamptz not null default now()
);
create index if not exists feedback_status_idx on feedback (status, created_at desc);

create table if not exists announcements (
  id           bigint generated always as identity primary key,
  title        text not null,
  body         text not null,
  is_published boolean not null default true,
  created_at   timestamptz not null default now()
);

create table if not exists achievements (
  id          bigint generated always as identity primary key,
  name        text not null unique,
  description text not null,
  icon        text not null default 'award',
  rule        text not null check (rule in ('attempts', 'streak', 'mock_score', 'mastery', 'diagnostic', 'correct', 'mocks', 'perfect', 'fixed')),
  threshold   int not null default 1,
  is_active   boolean not null default true
);
-- Name of the category or topic a "correct" or "mastery" badge counts; null = all of them.
-- shortcut: a name, not a key, so renaming a category hides its badges until an admin picks the new name in Admin > Badges.
alter table achievements add column if not exists subject text;
alter table achievements drop constraint if exists achievements_rule_check;   -- older databases do not know the newer rules yet
alter table achievements add constraint achievements_rule_check check (rule in ('attempts', 'streak', 'mock_score', 'mastery', 'diagnostic', 'correct', 'mocks', 'perfect', 'fixed'));

create table if not exists user_achievements (
  user_id        bigint not null references users on delete cascade,
  achievement_id bigint not null references achievements on delete cascade,
  earned_at      timestamptz not null default now(),
  primary key (user_id, achievement_id)
);

create table if not exists mascot_messages (
  id        bigint generated always as identity primary key,
  context   text not null check (context in ('dashboard', 'low_score', 'high_score', 'streak', 'tip')),
  message   text not null,
  is_active boolean not null default true
);

create table if not exists settings (
  key   text primary key,
  value text not null
);

create table if not exists audit_logs (
  id         bigint generated always as identity primary key,
  admin_id   bigint references users on delete set null,
  action     text not null,
  details    text,
  created_at timestamptz not null default now()
);
create index if not exists audit_logs_created_idx on audit_logs (created_at desc);

create table if not exists login_attempts (
  id         bigint generated always as identity primary key,
  email      text not null,
  ip         text,
  created_at timestamptz not null default now()
);
create index if not exists login_attempts_email_idx on login_attempts (email, created_at desc);

-- Security: Supabase exposes the public schema through its REST API with the public anon key.
-- RLS with no policies blocks that API completely. The PHP app connects as the table owner,
-- which bypasses RLS, so the app keeps full access.
alter table users             enable row level security;
alter table categories        enable row level security;
alter table topics            enable row level security;
alter table questions         enable row level security;
alter table materials         enable row level security;
alter table exam_configs      enable row level security;
alter table attempts          enable row level security;
alter table answers           enable row level security;
alter table bookmarks         enable row level security;
alter table feedback          enable row level security;
alter table announcements     enable row level security;
alter table achievements      enable row level security;
alter table user_achievements enable row level security;
alter table mascot_messages   enable row level security;
alter table settings          enable row level security;
alter table audit_logs        enable row level security;
alter table login_attempts    enable row level security;
alter table email_codes       enable row level security;
alter table payments          enable row level security;

-- Public bucket for review-material files (PDF and images). Files are readable by URL.
insert into storage.buckets (id, name, public)
values ('materials', 'materials', true)
on conflict (id) do nothing;
