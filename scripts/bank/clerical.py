"""Clerical Ability: filing order and record checks are computed; spelling uses a curated word list."""
from common import fmt

AF, SP, CC = 'Alphabetical Filing', 'Spelling', 'Clerical Checking'

SURNAME_GROUPS = [
    ['Santos', 'Santiago', 'Santillan', 'Santa Maria', 'San Juan', 'Sandoval', 'Sanchez'],
    ['Cruz', 'Cruzado', 'Dela Cruz', 'De Leon', 'Del Rosario', 'Delgado', 'De Guzman'],
    ['Reyes', 'Reynoso', 'Remigio', 'Recto', 'Regalado', 'Relova', 'Retuya'],
    ['Garcia', 'Garces', 'Gargantiel', 'Garrido', 'Galang', 'Gallardo', 'Gamboa'],
    ['Mendoza', 'Mendez', 'Mendiola', 'Menor', 'Mercado', 'Merino', 'Medina'],
    ['Bautista', 'Basco', 'Bausa', 'Bayani', 'Baltazar', 'Banaag', 'Barrera'],
    ['Torres', 'Torralba', 'Tolentino', 'Tomas', 'Tan', 'Tanedo', 'Tanchico'],
    ['Villanueva', 'Villamor', 'Villar', 'Villa', 'Villareal', 'Vinluan', 'Viray'],
    ['Lim', 'Lima', 'Limbo', 'Lindo', 'Lino', 'Lising', 'Litonjua'],
    ['Ocampo', 'Ocaya', 'Ochoa', 'Olivar', 'Olaguer', 'Ong', 'Ortega'],
    ['Pascual', 'Pasion', 'Paredes', 'Padilla', 'Pacheco', 'Panganiban', 'Pangilinan'],
    ['Aquino', 'Aquilino', 'Aragon', 'Arceo', 'Arellano', 'Aranas', 'Abad'],
]
FIRST = ['Maria', 'Mario', 'Marco', 'Mark', 'Ana', 'Andres', 'Angela', 'Antonio', 'Jose', 'Josefa', 'Juan', 'Juana', 'Rosa',
         'Rosario', 'Ramon', 'Ricardo', 'Liza', 'Luis', 'Lorna', 'Carlo', 'Carmen', 'Cesar', 'Elena', 'Eduardo', 'Emma',
         'Felipe', 'Gloria', 'Grace', 'Isabel', 'Jaime', 'Nestor', 'Nora', 'Pedro', 'Paula', 'Teresa', 'Victor', 'Vilma']
MIDDLE = 'ABCDEFGLMNPRST'


def file_key(name):
    surname, first, middle = name
    return (surname.replace(' ', '').replace('-', '').lower(), first.lower(), middle)


def show(name):
    return f'{name[0]}, {name[1]} {name[2]}.'


RULE = 'File by surname, then first name, then middle initial; ignore spaces within surnames.'


def names4(r):
    group = r.choice(SURNAME_GROUPS)
    out = set()
    mode = r.choice(['spread', 'same_surname', 'same_first'])
    while len(out) < 4:
        if mode == 'same_surname' and len(out) < 2:
            s = group[0]
        elif mode == 'same_first' and len(out) < 2:
            s, f = group[1], 'Maria'
            out.add((s, f, r.choice(MIDDLE)))
            continue
        else:
            s = r.choice(group)
        out.add((s, r.choice(FIRST), r.choice(MIDDLE)))
    names = list(out)
    if len({file_key(n) for n in names}) < 4:
        return None, mode
    return names, mode


def filing_rank(b):
    r = b.rng
    names, mode = names4(r)
    if not names:
        return
    order = sorted(names, key=file_key)
    pos = r.choice([0, 0, 1, 2, 3, 3])
    word = {0: 'first', 1: 'second', 2: 'third', 3: 'last'}[pos]
    shuffled = r.sample(names, 4)
    b.add(AF, 'moderate' if mode != 'spread' else 'easy',
          f'{RULE} Which name should be filed {word}? ' + '; '.join(show(n) for n in shuffled), show(order[pos]),
          [show(n) for n in names if n != order[pos]],
          'Correct filing order: ' + '; '.join(show(n) for n in order) + f'. The {word} is {show(order[pos])}.')


def filing_order(b):
    r = b.rng
    names, mode = names4(r)
    if not names:
        return
    order = sorted(names, key=file_key)
    labels = {n: 'ABCD'[i] for i, n in enumerate(r.sample(names, 4))}
    listing = '; '.join(f'({labels[n]}) {show(n)}' for n in sorted(names, key=lambda n: labels[n]))
    right = ', '.join(labels[n] for n in order)
    wrong = set()
    while len(wrong) < 3:
        p = r.sample(order, 4)
        text = ', '.join(labels[n] for n in p)
        if text != right:
            wrong.add(text)
    b.add(AF, 'difficult' if mode != 'spread' else 'moderate', f'{RULE} Arrange the names in filing order: {listing}', right, sorted(wrong),
          'Compare surnames letter by letter, then first names, then middle initials: ' + '; '.join(show(n) for n in order) + f'. Order: {right}.')


def filing_between(b):
    r = b.rng
    names, _ = names4(r)
    if not names:
        return
    order = sorted(names, key=file_key)
    i = r.randrange(3)
    new = None
    for _ in range(50):
        cand = (r.choice(r.choice(SURNAME_GROUPS)), r.choice(FIRST), r.choice(MIDDLE))
        if file_key(order[i]) < file_key(cand) < file_key(order[i + 1]):
            new = cand
            break
    if not new:
        return
    ans = f'Between {show(order[i])} and {show(order[i + 1])}'
    wrong = [f'Before {show(order[0])}', f'After {show(order[3])}'] + [f'Between {show(order[j])} and {show(order[j + 1])}' for j in range(3) if j != i]
    b.add(AF, 'difficult', f'{RULE} These records are already in filing order: ' + '; '.join(show(n) for n in order) + f'. Where should {show(new)} be filed?', ans, wrong,
          f'{show(new)} comes after {show(order[i])} and before {show(order[i + 1])} when compared surname first, then first name, then middle initial.')


# Common workplace words, American spelling, chosen so simple misspellings are not other valid words.
WORDS = '''accommodate accompany accomplish accumulate achievement acknowledge acquaintance acquire across address adolescent
advertisement aggressive allegiance allotted amateur analysis analyze anniversary announcement apparatus apparent appearance
appreciate approximately argument assessment assistance associate athlete attendance audience authority auxiliary available
bachelor balance bankruptcy beginning believe beneficial bulletin bureau business calendar campaign candidate category cemetery
certificate changeable characteristic chief colleague column commission commitment committee communicate comparative competent
competition concede conceive condemn conference conscience conscientious conscious consensus consistent convenience correspondence
courteous criticism curiosity deceive decision deficient definitely description desirable desperate development difference dilemma
disappear disappoint disastrous discipline dissatisfied eighth eligible eliminate embarrass emphasize employee encouragement
enforceable entrepreneur environment equipment equipped especially exaggerate exceed excellent exercise exhaust exhibit existence
experience explanation extraordinary facilities familiar fascinate finally foreign forty fourth frequently government grammar
grateful guarantee guidance harass height hierarchy hindrance humorous hygiene hypocrisy identical immediately incidentally
independent indispensable inoculate intelligence interrupt irrelevant irresistible knowledge laboratory leisure liaison library
license lieutenant lightning maintenance maneuver manageable mathematics medieval memento millennium miniature minuscule
mischievous misspell mortgage necessary negligence neighbor ninety noticeable nuisance obstacle occasion occasionally occurred
occurrence offered omission omitted opportunity opponent parallel parliament particularly pastime perseverance persistent personnel
persuade pharmaceutical phenomenon physician playwright possession possibility practically precede preference preferred prejudice
presence privilege probably procedure proceed professor prominent pronunciation publicly pursue questionnaire receipt receive
recommend reference referred relevant religious remembrance reminiscent repetition representative resistance restaurant rhythm
ridiculous sacrifice schedule secretary seize separate sergeant similar sincerely souvenir specifically sponsor strength subtle
succeed success sufficient suppress surprise surveillance susceptible technique temperature temporary tendency thorough threshold
tomorrow tournament tragedy transferred truly twelfth tyranny unanimous unnecessary until usually vacuum vegetable vehicle vengeance
warrant weird withhold writing yield accessible acceptable accidentally achieve aggravate allowance ambassador apologize appropriate
arrangement attorney beautiful boundary brilliant buoyant cafeteria catastrophe ceiling collateral commemorate compliance controversy
counterfeit delegate deterrent diligence disbursement dissolve efficiency embassy endeavor exceptionally forfeit freight grievance
hemorrhage inadvertent inconvenience infrastructure initiative inquiry itinerary jeopardy legitimate livelihood merchandise municipal
negotiate ombudsman ordinance peculiar perennial permissible petition plebiscite proprietor quarantine recurrence reimbursement
remittance renaissance requisition rescind resolution salary sanitation scissors scrutiny simultaneous solicitor subpoena substantial
successor superintendent supervisor tariff testimony tranquil transcript treasurer utilize verify voucher'''.split()
WORDSET = set(WORDS)
VOWELS = 'aeiou'
SWAPS = [('ance', 'ence'), ('ence', 'ance'), ('ant', 'ent'), ('ent', 'ant'), ('able', 'ible'), ('ible', 'able'), ('ary', 'ery'),
         ('ery', 'ary'), ('sion', 'tion'), ('cede', 'ceed'), ('ceed', 'cede'), ('ie', 'ei'), ('ei', 'ie')]


def misspellings(w, groups=False):
    """Wrong spellings grouped from most to least realistic: suffix and ie/ei slips, doubled or
    single letters, swapped neighbors, dropped letters, then changed vowels."""
    suffix, double, swap, drop, vowel = set(), set(), set(), set(), set()
    for a, c in SWAPS:
        if a in w:
            suffix.add(w.replace(a, c, 1))
    for i in range(1, len(w) - 1):
        c = w[i]
        if c not in VOWELS and w[i + 1] != c and w[i - 1] != c:
            double.add(w[:i] + c + w[i:])
        if c == w[i + 1]:
            double.add(w[:i] + w[i + 1:])
        if w[i] != w[i + 1]:
            swap.add(w[:i] + w[i + 1] + w[i] + w[i + 2:])
        drop.add(w[:i] + w[i + 1:])
        if c in VOWELS:
            for v in VOWELS:
                if v != c:
                    vowel.add(w[:i] + v + w[i + 1:])
    out, seen = [], {w}
    for g in (suffix, double, swap, drop, vowel):
        ok = sorted(x for x in g if x not in seen and x not in WORDSET and len(x) > 3)
        seen.update(ok)
        out.append(ok)
    return out if groups else [x for g in out for x in g]


def realistic(w, r, n=3):
    picks = []
    for g in misspellings(w, groups=True):
        g = [x for x in g if x not in picks]
        r.shuffle(g)
        picks += g[:n - len(picks)]
        if len(picks) == n:
            break
    return picks


def spell_correct(b):
    r = b.rng
    w = r.choice(WORDS)
    picks = realistic(w, r)
    b.add(SP, 'moderate' if len(w) > 8 else 'easy', 'Which word is spelled correctly?', w, picks,
          f'The correct spelling is "{w}". The other choices add, drop, swap, or change letters.')


def spell_wrong(b):
    r = b.rng
    w = r.choice(WORDS)
    bad = r.choice(realistic(w, r, 2))
    others = r.sample([x for x in WORDS if x != w], 3)
    b.add(SP, 'moderate' if len(w) > 8 else 'easy', 'Which word is misspelled?', bad, others,
          f'"{bad}" is misspelled; the correct spelling is "{w}". The other three words are spelled correctly.')


def spell_sentence(b):
    r = b.rng
    frames = [('The office will ___ the request after review.', ['acknowledge', 'verify', 'rescind', 'negotiate']),
              ('Please attach the official ___ to your claim.', ['receipt', 'certificate', 'voucher', 'transcript', 'questionnaire', 'requisition']),
              ('The ___ approved the budget for next year.', ['committee', 'treasurer', 'superintendent', 'supervisor', 'ombudsman']),
              ('Each ___ must sign the attendance sheet.', ['employee', 'candidate', 'delegate', 'representative', 'colleague']),
              ('The new rule takes effect ___.', ['immediately', 'tomorrow']),
              ('We need more ___ before the inspection.', ['equipment', 'merchandise', 'maintenance', 'guidance', 'assistance'])]
    sent, options = r.choice(frames)
    w = r.choice([o for o in options if o in WORDSET])
    picks = realistic(w, r)
    b.add(SP, 'easy', f'Choose the correctly spelled word to complete the sentence: "{sent}"', w, picks,
          f'"{w}" is the correct spelling; the other choices contain spelling errors.')


# ---------- Clerical Checking ----------
STREETS = ['Rizal St.', 'Mabini Ave.', 'Bonifacio Dr.', 'Luna Rd.', 'Del Pilar St.', 'Quezon Blvd.', 'Aguinaldo Hwy.', 'Burgos St.',
           'Jacinto St.', 'Malvar Ave.', 'Taft Ave.', 'Roxas Blvd.', 'Osmeña St.', 'Magsaysay Dr.', 'Lapu-Lapu St.']
CITIES = ['Quezon City', 'Pasig City', 'Cebu City', 'Davao City', 'Iloilo City', 'Baguio City', 'Tarlac City', 'Naga City',
          'Lipa City', 'Cagayan de Oro', 'San Fernando', 'Dumaguete City', 'Tacloban City', 'Legazpi City', 'Zamboanga City']
SIMILAR = {'m': 'n', 'n': 'm', 'e': 'c', 'c': 'e', 'i': 'l', 'l': 'i', 'a': 'o', 'o': 'a', 'u': 'v', 'v': 'u', 'b': 'd', 'd': 'b',
           '1': '7', '7': '1', '3': '8', '8': '3', '5': '6', '6': '5', '0': '9', '9': '0', '2': '4', '4': '2'}


def record(r):
    kind = r.choice(['address', 'account', 'name', 'tin', 'plate', 'email', 'amount', 'date'])
    if kind == 'address':
        return f'{r.randint(1, 2999)} {r.choice(STREETS)}, {r.choice(CITIES)}'
    if kind == 'account':
        return f'{r.randint(1000, 9999)}-{r.randint(1000, 9999)}-{r.randint(10, 99)}'
    if kind == 'name':
        return f'{r.choice(FIRST)} {r.choice(MIDDLE)}. {r.choice(r.choice(SURNAME_GROUPS))}'
    if kind == 'tin':
        return f'{r.randint(100, 999)}-{r.randint(100, 999)}-{r.randint(100, 999)}-000'
    if kind == 'plate':
        return f'{"".join(r.choice("ABCDEFGHJKLMNPRSTUVWXYZ") for _ in range(3))} {r.randint(1000, 9999)}'
    if kind == 'email':
        return f'{r.choice(FIRST).lower()}.{r.choice(r.choice(SURNAME_GROUPS)).lower().replace(" ", "")}@agency.gov.ph'
    if kind == 'amount':
        return f'₱{r.randint(100, 999999):,}.{r.randint(0, 99):02d}'
    return f'{r.choice(["January", "March", "April", "June", "August", "October", "December"])} {r.randint(1, 28)}, {r.randint(2020, 2026)}'


def mutate(r, s):
    for _ in range(50):
        i = r.randrange(len(s))
        c = s[i]
        how = r.choice(['similar', 'swap', 'drop'])
        if how == 'similar' and c.lower() in SIMILAR:
            t = SIMILAR[c.lower()]
            out = s[:i] + (t.upper() if c.isupper() else t) + s[i + 1:]
        elif how == 'swap' and i + 1 < len(s) and s[i] != s[i + 1] and s[i].isalnum() and s[i + 1].isalnum():
            out = s[:i] + s[i + 1] + s[i] + s[i + 2:]
        elif how == 'drop' and c.isalnum() and len(s) > 6:
            out = s[:i] + s[i + 1:]
        else:
            continue
        if out != s:
            return out
    return s + '1'


def exact_match(b):
    r = b.rng
    orig = record(r)
    wrong = set()
    while len(wrong) < 3:
        m = mutate(r, orig)
        if m != orig:
            wrong.add(m)
    b.add(CC, 'moderate', f'Which entry is exactly the same as the original record: "{orig}"?', orig, sorted(wrong),
          f'Compare character by character. Only "{orig}" matches; each other entry has one changed, swapped, or missing character.')


def alike_pair(b):
    r = b.rng
    pairs = []
    good = record(r)
    pairs.append(f'{good}  |  {good}')
    while len(pairs) < 4:
        x = record(r)
        pairs.append(f'{x}  |  {mutate(r, x)}')
    b.add(CC, 'moderate', 'Which pair shows two entries that are exactly alike?', pairs[0], pairs[1:],
          f'In "{pairs[0]}" both sides are identical. Every other pair has a one-character difference.')


def count_alike(b):
    r = b.rng
    n = r.randint(0, 4)
    rows = []
    for i in range(4):
        x = record(r)
        rows.append((x, x) if i < n else (x, mutate(r, x)))
    r.shuffle(rows)
    listing = '; '.join(f'({i + 1}) {a}  |  {c}' for i, (a, c) in enumerate(rows))
    same = [str(i + 1) for i, (a, c) in enumerate(rows) if a == c]
    b.add(CC, 'difficult', f'How many of these pairs are exactly alike? {listing}', str(n), [str(k) for k in range(5) if k != n],
          f'Exactly alike: {", ".join("pair " + s for s in same) if same else "none"}. The others differ by one character, so the count is {n}.')


def which_differs(b):
    r = b.rng
    rows = [record(r) for _ in range(4)]
    k = r.randrange(4)
    copies = [(x, x) for x in rows]
    copies[k] = (rows[k], mutate(r, rows[k]))
    listing = '; '.join(f'({i + 1}) {a}  |  {c}' for i, (a, c) in enumerate(copies))
    b.add(CC, 'moderate', f'Which pair contains a difference? {listing}', f'Pair {k + 1}', [f'Pair {i + 1}' for i in range(4) if i != k],
          f'Pair {k + 1}: "{copies[k][0]}" vs "{copies[k][1]}" differ by one character. The other pairs are identical.')


def build(bank):
    bank.fill(AF, 800, [filing_rank, filing_rank, filing_order, filing_between])
    bank.fill(SP, 700, [spell_correct, spell_correct, spell_wrong, spell_sentence])
    bank.fill(CC, 800, [exact_match, alike_pair, count_alike, which_differs])
