-- REVIO starter data. Run after schema.sql. Safe to re-run.
-- The sample questions only demonstrate the system. Admins load the real question bank
-- through Admin > Questions, following current Civil Service Commission coverage.

insert into categories (name, description, for_professional, for_subprofessional, sort_order) values
  ('Verbal Ability',      'Vocabulary, grammar, and reading comprehension.',              true,  true,  1),
  ('Numerical Ability',   'Basic operations, fractions, percent, and word problems.',     true,  true,  2),
  ('Analytical Ability',  'Number and letter series, logic, and data interpretation.',   true,  false, 3),
  ('Clerical Ability',    'Filing, spelling, and clerical checking.',                     false, true,  4),
  ('General Information', 'Philippine Constitution, RA 6713, peace and human rights, and environmental management.', true, true, 5)
on conflict (name) do nothing;

insert into topics (category_id, name)
select c.id, t.name
from (values
  ('Verbal Ability', 'Vocabulary'),
  ('Verbal Ability', 'Grammar and Correct Usage'),
  ('Verbal Ability', 'Reading Comprehension'),
  ('Numerical Ability', 'Basic Operations'),
  ('Numerical Ability', 'Fractions and Percent'),
  ('Numerical Ability', 'Word Problems'),
  ('Analytical Ability', 'Number and Letter Series'),
  ('Analytical Ability', 'Logical Reasoning'),
  ('Analytical Ability', 'Data Interpretation'),
  ('Clerical Ability', 'Alphabetical Filing'),
  ('Clerical Ability', 'Spelling'),
  ('Clerical Ability', 'Clerical Checking'),
  ('General Information', 'Philippine Constitution'),
  ('General Information', 'RA 6713 (Code of Conduct)'),
  ('General Information', 'Peace and Human Rights'),
  ('General Information', 'Environmental Management')
) as t(category, name)
join categories c on c.name = t.category
on conflict (category_id, name) do nothing;

-- Sample questions: only inserted when the question bank is empty.
insert into questions (topic_id, difficulty, stem, choice_a, choice_b, choice_c, choice_d, correct_choice, explanation, in_diagnostic)
select tp.id, q.difficulty, q.stem, q.a, q.b, q.c, q.d, q.correct, q.explanation, q.diag
from (values
  ('Vocabulary', 'easy', 'Choose the word closest in meaning to METICULOUS.', 'Careless', 'Thorough', 'Hasty', 'Generous', 'B',
   'Meticulous means showing great attention to detail. "Thorough" is the closest meaning.', true),
  ('Vocabulary', 'moderate', 'Choose the word opposite in meaning to BENEVOLENT.', 'Kind', 'Malevolent', 'Generous', 'Charitable', 'B',
   'Benevolent means well-meaning and kind. Malevolent means wishing harm to others, so it is the opposite.', false),
  ('Grammar and Correct Usage', 'moderate', 'Neither the manager nor the employees ___ aware of the new policy.', 'is', 'was', 'were', 'has been', 'C',
   'With "neither ... nor", the verb agrees with the nearer subject. "Employees" is plural, so use "were".', true),
  ('Grammar and Correct Usage', 'easy', 'Which sentence is correct?', 'Each of the students have a book.', 'Each of the students has a book.', 'Each of the students are having a book.', 'Each of the student have a book.', 'B',
   '"Each" is singular, so it takes the singular verb "has".', false),
  ('Reading Comprehension', 'easy', 'Public servants are expected to uphold integrity at all times. Integrity builds public trust, which is essential for effective governance. What is the main idea of the passage?', 'Public servants earn public trust through integrity.', 'Governance needs more employees.', 'Public trust is not important.', 'Integrity is optional for public servants.', 'A',
   'The passage links integrity to public trust and good governance. Option A states this main idea.', true),
  ('Basic Operations', 'easy', 'Compute: 125 + 48 × 2 − 36 ÷ 4', '212', '337', '182', '230', 'A',
   'Multiply and divide first: 48 × 2 = 96 and 36 ÷ 4 = 9. Then 125 + 96 − 9 = 212.', true),
  ('Fractions and Percent', 'easy', 'What is 15% of 840?', '126', '112', '136', '84', 'A',
   '0.15 × 840 = 126.', true),
  ('Fractions and Percent', 'moderate', 'What is 3/4 of 248?', '186', '176', '196', '124', 'A',
   '248 ÷ 4 = 62, and 62 × 3 = 186.', false),
  ('Word Problems', 'moderate', 'A clerk encodes 60 forms in 1.5 hours. At the same rate, how many forms can the clerk encode in 4 hours?', '120', '150', '160', '240', 'C',
   'The rate is 60 ÷ 1.5 = 40 forms per hour. In 4 hours: 40 × 4 = 160 forms.', true),
  ('Word Problems', 'easy', 'A shirt priced at ₱800 is sold at a 25% discount. What is the sale price?', '₱600', '₱625', '₱575', '₱200', 'A',
   'The discount is 0.25 × 800 = ₱200. The sale price is 800 − 200 = ₱600.', false),
  ('Number and Letter Series', 'moderate', 'What number comes next: 2, 6, 12, 20, 30, ___?', '40', '42', '44', '36', 'B',
   'The differences are 4, 6, 8, 10, so the next difference is 12. 30 + 12 = 42.', true),
  ('Number and Letter Series', 'difficult', 'What letter comes next: A, C, F, J, ___?', 'N', 'O', 'P', 'M', 'B',
   'The letters move forward by 2, 3, 4, then 5. J is the 10th letter, and 10 + 5 = 15, which is O.', false),
  ('Logical Reasoning', 'moderate', 'All clerks are employees. Some employees are supervisors. Which statement must be true?', 'All clerks are supervisors.', 'Some clerks are supervisors.', 'All clerks are employees.', 'No clerk is a supervisor.', 'C',
   'Only "All clerks are employees" follows for certain. The premises do not say whether any clerk is a supervisor.', true),
  ('Data Interpretation', 'moderate', 'An office processed 120 applications in January and 150 in February. What is the percent increase?', '20%', '25%', '30%', '15%', 'B',
   'The increase is 150 − 120 = 30. 30 ÷ 120 = 0.25, which is 25%.', true),
  ('Alphabetical Filing', 'easy', 'Which name comes first in alphabetical filing order (last name first)?', 'Santos, Maria', 'Santiago, Jose', 'Santos, Mario', 'Santillan, Ana', 'B',
   'Compare letter by letter: Santi-a-go comes before Santi-l-lan, and both come before Santos.', true),
  ('Spelling', 'easy', 'Which word is spelled correctly?', 'Accomodate', 'Accommodate', 'Acommodate', 'Acomodate', 'B',
   '"Accommodate" has a double c and a double m.', true),
  ('Spelling', 'moderate', 'Which word is spelled correctly?', 'Occurence', 'Occurrence', 'Ocurrence', 'Occurance', 'B',
   '"Occurrence" has a double c, a double r, and ends in -ence.', false),
  ('Clerical Checking', 'moderate', 'Which pair is exactly the same?', 'Reg. No. 4587-B / Reg. No. 4578-B', 'Juan dela Cruz / Juan de la Cruz', 'CSC-ROIV-2026 / CSC-ROIV-2026', '09171234567 / 09171243567', 'C',
   'Only option C matches character for character. The others differ in digit order or spacing.', true),
  ('Philippine Constitution', 'easy', 'Which article of the 1987 Philippine Constitution contains the Bill of Rights?', 'Article II', 'Article III', 'Article VI', 'Article XIII', 'B',
   'Article III of the 1987 Constitution is the Bill of Rights.', true),
  ('Philippine Constitution', 'easy', 'Under the 1987 Constitution, how long is the term of the President of the Philippines?', '4 years', '5 years', '6 years', '8 years', 'C',
   'The President serves one term of six years and is not eligible for reelection (Article VII, Section 4).', false),
  ('RA 6713 (Code of Conduct)', 'easy', 'Republic Act No. 6713 is also known as the:', 'Anti-Graft and Corrupt Practices Act', 'Code of Conduct and Ethical Standards for Public Officials and Employees', 'Civil Service Law', 'Ease of Doing Business Act', 'B',
   'RA 6713 is the Code of Conduct and Ethical Standards for Public Officials and Employees. The Anti-Graft and Corrupt Practices Act is RA 3019.', true),
  ('RA 6713 (Code of Conduct)', 'moderate', 'Under RA 6713, public officials and employees must act on letters and requests from the public within how many working days from receipt?', '5', '10', '15', '30', 'C',
   'Section 5(a) of RA 6713 requires action within fifteen (15) working days from receipt.', false),
  ('Peace and Human Rights', 'easy', 'Which constitutional body investigates human rights violations in the Philippines?', 'Commission on Audit', 'Commission on Human Rights', 'Civil Service Commission', 'Commission on Elections', 'B',
   'The Commission on Human Rights was created under Article XIII of the 1987 Constitution to investigate human rights violations.', true),
  ('Environmental Management', 'easy', 'Republic Act No. 9003 is known as the:', 'Clean Air Act', 'Ecological Solid Waste Management Act of 2000', 'Clean Water Act', 'Philippine Mining Act', 'B',
   'RA 9003 is the Ecological Solid Waste Management Act of 2000. The Clean Air Act is RA 8749 and the Clean Water Act is RA 9275.', true)
) as q(topic, difficulty, stem, a, b, c, d, correct, explanation, diag)
join topics tp on tp.name = q.topic
where not exists (select 1 from questions);

insert into exam_configs (kind, level, question_count, time_limit_minutes, passing_score) values
  ('mock',       'professional',    170, 190, 80),  -- 3 h 10 min, like the actual exam
  ('mock',       'subprofessional', 165, 160, 80),  -- 2 h 40 min
  ('diagnostic', 'professional',     40,  60, 80),
  ('diagnostic', 'subprofessional',  40,  60, 80)
on conflict (kind, level) do nothing;

insert into settings (key, value) values
  ('site_name', 'REVIO'),
  ('registration_open', '1'),
  ('session_hours', '12'),
  ('max_login_attempts', '5'),
  ('weak_threshold', '60'),
  ('strong_threshold', '80'),
  ('mastery_window', '20'),
  ('adaptive_size', '20'),
  ('adaptive_weak_share', '70'),
  ('adaptive_mistake_share', '20'),
  ('ready_mock_avg', '80'),
  ('almost_mock_avg', '70'),
  ('min_mocks', '2'),
  ('max_score_sd', '10'),
  ('min_category', '70')
on conflict (key) do nothing;

insert into achievements (name, description, icon, rule, threshold) values
  ('First Step',              'Complete your first exam or practice set.', 'play',      'attempts',   1),
  ('Know Thyself',            'Finish the diagnostic test.',               'target',    'diagnostic', 1),
  ('Practice Makes Progress', 'Complete 10 exams or practice sets.',      'clipboard', 'attempts',   10),
  ('On Fire',                 'Study 3 days in a row.',                    'flame',     'streak',     3),
  ('Week Warrior',            'Study 7 days in a row.',                    'flame',     'streak',     7),
  ('Passing Mark',            'Score 80% or higher on a mock exam.',      'award',     'mock_score', 80),
  ('Subject Master',          'Reach 80% mastery in any category.',       'star',      'mastery',    80)
on conflict (name) do nothing;

insert into mascot_messages (context, message)
select * from (values
  ('dashboard',  'Welcome back! A short review today keeps the exam jitters away.'),
  ('dashboard',  'Every question you answer helps me recommend better practice for you.'),
  ('low_score',  'Tough set! Read the explanations. Mistakes are your best teachers.'),
  ('low_score',  'Do not give up. Review your weak topics, then try a smaller set.'),
  ('high_score', 'Great job! You are getting closer to the 80% passing mark.'),
  ('high_score', 'Excellent work! Try a timed mock exam to test your pace.'),
  ('streak',     'Your streak is alive! Keep it going with a quick practice today.'),
  ('tip',        'Tip: In the actual exam, answer the easy items first, then go back to the hard ones.'),
  ('tip',        'Tip: Read every choice before you answer. The first choice that looks right is not always the best one.'),
  ('tip',        'Tip: For number series, check the differences between terms first.')
) as m(context, message)
where not exists (select 1 from mascot_messages);

-- Starter review materials: only inserted when there are none.
insert into materials (category_id, topic_id, title, body, is_published)
select c.id, t.id, m.title, m.body, true
from (values
  ('Verbal Ability', 'Grammar and Correct Usage', 'Subject-Verb Agreement Essentials',
   E'A singular subject takes a singular verb. A plural subject takes a plural verb.\n\n1. "Each", "every", "either", "neither", "everyone", and "nobody" are singular: "Each of the students has a book."\n2. With "either ... or" and "neither ... nor", the verb agrees with the nearer subject: "Neither the manager nor the employees were aware."\n3. Words between the subject and the verb do not change the subject: "The list of requirements is posted."\n\nTip: Find the real subject first, then choose the verb.'),
  ('Numerical Ability', 'Fractions and Percent', 'Order of Operations, Fractions, and Percent',
   E'Order of operations: multiply and divide from left to right first, then add and subtract from left to right. Work inside parentheses before anything else.\n\nPercent of a number: change the percent to a decimal and multiply. 15% of 840 = 0.15 × 840 = 126.\n\nPercent increase = (new − old) ÷ old × 100. From 120 to 150: 30 ÷ 120 × 100 = 25%.\n\nFraction of a number: divide by the denominator, then multiply by the numerator. 3/4 of 248 = 248 ÷ 4 × 3 = 186.'),
  ('Analytical Ability', 'Number and Letter Series', 'Solving Number and Letter Series',
   E'Step 1: Check the differences between terms. 2, 6, 12, 20, 30 has differences 4, 6, 8, 10, so the next difference is 12.\nStep 2: If the differences do not help, check ratios (×2, ×3).\nStep 3: Look for two alternating patterns in odd and even positions.\n\nFor letters, change each letter to its position (A = 1, B = 2, ... Z = 26) and use the same steps.'),
  ('Clerical Ability', 'Alphabetical Filing', 'Alphabetical Filing Rules',
   E'1. File personal names by last name, then first name, then middle name: "Santos, Maria L."\n2. Compare letter by letter: Santiago comes before Santillan because "a" comes before "l".\n3. "Nothing comes before something": "Cruz" comes before "Cruzado".\n4. Ignore punctuation and spaces in prefixes when your office rules say so, and apply one rule consistently.'),
  ('General Information', 'RA 6713 (Code of Conduct)', 'RA 6713: Code of Conduct and Ethical Standards',
   E'Republic Act No. 6713 is the Code of Conduct and Ethical Standards for Public Officials and Employees.\n\nSection 4 lists eight norms of conduct:\n1. Commitment to public interest\n2. Professionalism\n3. Justness and sincerity\n4. Political neutrality\n5. Responsiveness to the public\n6. Nationalism and patriotism\n7. Commitment to democracy\n8. Simple living\n\nSection 5(a) requires public officials and employees to act on letters and requests from the public within fifteen (15) working days from receipt.')
) as m(category, topic, title, body)
join categories c on c.name = m.category
join topics t on t.category_id = c.id and t.name = m.topic
where not exists (select 1 from materials);

insert into announcements (title, body)
select 'Welcome to REVIO', 'Start with the diagnostic test. REVIO uses your results to build your study plan.'
where not exists (select 1 from announcements);
