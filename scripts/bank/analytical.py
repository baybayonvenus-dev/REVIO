"""Analytical Ability: series, logic, and data items whose answers are computed."""
from fractions import Fraction as F
import string
from common import fmt, near

SR, LR, DI = 'Number and Letter Series', 'Logical Reasoning', 'Data Interpretation'
A = string.ascii_uppercase
NAMES = ['Ana', 'Ben', 'Carlo', 'Dina', 'Eric', 'Faye', 'Gary', 'Hana', 'Ian', 'Joy', 'Kiko', 'Lea', 'Mon', 'Nina',
         'Omar', 'Pia', 'Quin', 'Rey', 'Sam', 'Tina', 'Ugo', 'Vera', 'Will', 'Yna', 'Zed']
NOUNS = ['managers', 'clerks', 'drivers', 'engineers', 'teachers', 'nurses', 'auditors', 'cashiers', 'guards', 'analysts',
         'artists', 'athletes', 'farmers', 'pilots', 'writers', 'singers', 'dancers', 'painters', 'coaches', 'chefs',
         'voters', 'members', 'volunteers', 'trainees', 'officers', 'students', 'swimmers', 'runners', 'readers', 'gardeners']


def series_q(b, terms, ans, wrong, rule, difficulty):
    shown = ', '.join(str(t) for t in terms)
    b.add(SR, difficulty, f'What comes next in the series? {shown}, ___', str(ans), [str(w) for w in wrong], rule)


def arith(b):
    r = b.rng
    a, d = r.randint(-20, 90), r.choice([x for x in range(-15, 26) if x])
    t = [a + i * d for i in range(5)]
    series_q(b, t, a + 5 * d, [a + 5 * d + d, a + 5 * d - 1, a + 4 * d - d, a + 5 * d + 2],
             f'Each term changes by {d:+d}. {t[-1]} {d:+d} = {a + 5 * d}.', 'easy')


def geom(b):
    r = b.rng
    a, k = r.randint(1, 9), r.choice([2, 3, -2, 4, 5])
    t = [a * k ** i for i in range(5)]
    ans = t[-1] * k
    series_q(b, t, ans, [t[-1] + (t[-1] - t[-2]), ans + k, ans * k, -ans],
             f'Each term is multiplied by {k}. {t[-1]} × {k} = {ans}.', 'moderate' if abs(k) < 4 else 'difficult')


def halving(b):
    r = b.rng
    k = r.choice([2, 3])
    end = r.randint(1, 9)
    t = [end * k ** (5 - i) for i in range(5)]
    ans = t[-1] // k
    series_q(b, t, ans, [t[-1] - (t[-2] - t[-1]), ans + 1, t[-1] * k, ans * 2 if ans * 2 != t[-1] else ans + 3],
             f'Each term is divided by {k}. {t[-1]} ÷ {k} = {ans}.', 'easy')


def growing_diff(b):
    r = b.rng
    a, d, s = r.randint(1, 40), r.randint(1, 9), r.randint(1, 5)
    t = [a]
    for i in range(5):
        t.append(t[-1] + d + i * s)
    ans = t[-1] + d + 5 * s
    diffs = ', '.join(str(d + i * s) for i in range(5))
    series_q(b, t, ans, [ans + s, ans - s, t[-1] + d + 4 * s, ans + 2 * s],
             f'The differences are {diffs}, increasing by {s}. The next difference is {d + 5 * s}, so {t[-1]} + {d + 5 * s} = {ans}.', 'moderate')


def alternating(b):
    r = b.rng
    a, d1, c, d2 = r.randint(1, 30), r.choice([2, 3, 4, 5, 10]), r.randint(30, 90), r.choice([-1, -2, -3, -5])
    t = []
    for i in range(7):
        t.append(a + (i // 2) * d1 if i % 2 == 0 else c + (i // 2) * d2)
    ans = c + 3 * d2
    series_q(b, t, ans, [a + 4 * d1, ans + d2, ans - d2, t[-1] + d1],
             f'Two series alternate: {", ".join(map(str, t[0::2]))} (adding {d1}) and {", ".join(map(str, t[1::2]))} (adding {d2}). The next term continues the second series: {ans}.', 'difficult')


def powers(b):
    r = b.rng
    kind = r.choice(['sq', 'cube', 'sq+1', 'sq-1'])
    s = r.randint(1, 9)
    f = {'sq': lambda n: n * n, 'cube': lambda n: n ** 3, 'sq+1': lambda n: n * n + 1, 'sq-1': lambda n: n * n - 1}[kind]
    t = [f(n) for n in range(s, s + 5)]
    ans = f(s + 5)
    rule = {'sq': 'perfect squares', 'cube': 'perfect cubes', 'sq+1': 'squares plus 1', 'sq-1': 'squares minus 1'}[kind]
    series_q(b, t, ans, [ans + 1, ans - 2, t[-1] + (t[-1] - t[-2]), f(s + 6)],
             f'The terms are {rule} of {s}, {s + 1}, {s + 2}, …; the next uses {s + 5}: {ans}.', 'moderate')


def fib(b):
    r = b.rng
    t = [r.randint(1, 9), r.randint(1, 12)]
    while len(t) < 6:
        t.append(t[-1] + t[-2])
    ans = t[-1] + t[-2]
    series_q(b, t, ans, [ans + 1, t[-1] * 2, ans - t[-3], ans + t[-3]],
             f'Each term is the sum of the two before it: {t[-2]} + {t[-1]} = {ans}.', 'moderate')


def mul_add(b):
    r = b.rng
    a, k, c = r.randint(1, 6), r.choice([2, 3]), r.choice([1, 2, -1, 3])
    t = [a]
    for _ in range(4):
        t.append(t[-1] * k + c)
    ans = t[-1] * k + c
    series_q(b, t, ans, [t[-1] * k, ans + 1, ans - 2, t[-1] + (t[-1] - t[-2])],
             f'Each term is multiplied by {k} and then {c:+d} is added: {t[-1]} × {k} {c:+d} = {ans}.', 'difficult')


def missing_mid(b):
    r = b.rng
    a, d = r.randint(1, 50), r.randint(2, 15)
    t = [a + i * d for i in range(6)]
    gap = r.randint(1, 4)
    shown = ', '.join('___' if i == gap else str(x) for i, x in enumerate(t))
    b.add(SR, 'easy', f'What number is missing in the series? {shown}', str(t[gap]),
          [str(t[gap] + 1), str(t[gap] - 1), str(t[gap] + d), str(t[gap] - 2)],
          f'The terms increase by {d}. {t[gap - 1]} + {d} = {t[gap]}.')


def letters_skip(b):
    r = b.rng
    start, k = r.randint(0, 10), r.choice([1, 2, 3, 4, 5])
    back = r.random() < 0.3
    idx = [(start + i * k) % 26 for i in range(5)] if not back else [(25 - start - i * k) % 26 for i in range(5)]
    nxt = (idx[-1] + (k if not back else -k)) % 26
    wrong = [(nxt + 1) % 26, (nxt - 1) % 26, (nxt + k) % 26, idx[-1]]
    series_q(b, [A[i] for i in idx], A[nxt], [A[w] for w in wrong],
             f'Each letter moves {k} place{"s" if k > 1 else ""} {"back" if back else "forward"} in the alphabet: {A[idx[-1]]} → {A[nxt]}.', 'easy' if k < 3 else 'moderate')


def letter_pairs(b):
    r = b.rng
    s = r.randint(0, 8)
    t = [A[s + i] + A[25 - s - i] for i in range(4)]
    ans = A[s + 4] + A[21 - s]
    series_q(b, t, ans, [A[s + 4] + A[22 - s], A[s + 5] + A[21 - s], A[21 - s] + A[s + 4], A[s + 4] + A[s + 5]],
             f'The first letters move forward ({", ".join(x[0] for x in t)}) and the second letters move backward ({", ".join(x[1] for x in t)}). Next: {ans}.', 'moderate')


def letter_num(b):
    r = b.rng
    s, k = r.randint(0, 6), r.choice([1, 2, 3])
    t = [f'{A[s + i * k]}{s + i * k + 1}' for i in range(4)]
    n = s + 4 * k
    ans = f'{A[n]}{n + 1}'
    series_q(b, t, ans, [f'{A[n]}{n}', f'{A[n + 1]}{n + 1}', f'{A[n - 1]}{n + 1}', f'{A[n]}{n + 2}'],
             f'Each letter is paired with its position in the alphabet, and the letters skip by {k}. Next: {A[n]} is letter {n + 1}, so {ans}.', 'moderate')


# ---------- Logical Reasoning ----------
def ordering(b):
    r = b.rng
    n = r.choice([4, 5])
    people = r.sample(NAMES, n)
    trait, more, most, least = r.choice([('height', 'taller than', 'tallest', 'shortest'), ('age', 'older than', 'oldest', 'youngest'),
                                         ('speed', 'faster than', 'fastest', 'slowest'), ('score', 'scored higher than', 'highest score', 'lowest score')])
    facts = [f'{people[i]} is {more} {people[i + 1]}' if 'scored' not in more else f'{people[i]} {more} {people[i + 1]}' for i in range(n - 1)]
    r.shuffle(facts)
    ask = r.choice(['top', 'bottom', 'second'])
    if ask == 'top':
        q, ans = f'Who has the {most}?' if 'score' in most else f'Who is the {most}?', people[0]
    elif ask == 'bottom':
        q, ans = f'Who has the {least}?' if 'score' in least else f'Who is the {least}?', people[-1]
    else:
        q, ans = f'Who ranks second from the top in {trait}?', people[1]
    b.add(LR, 'moderate' if n == 4 else 'difficult', '. '.join(facts) + '. ' + q, ans, [p for p in people if p != ans],
          f'Linking the statements gives the order from highest to lowest {trait}: {" > ".join(people)}. The answer is {ans}.')


def code_shift(b):
    r = b.rng
    words = ['CAT', 'DOG', 'MAP', 'PEN', 'BOX', 'SUN', 'CUP', 'HAT', 'BUS', 'KEY', 'CODE', 'FILE', 'DESK', 'BOOK', 'LAMP', 'DATA',
             'MAIL', 'NOTE', 'TASK', 'WORK', 'PLAN', 'GOAL', 'TEAM', 'CASH', 'BANK', 'CITY', 'ROAD', 'TREE', 'RICE', 'FISH']
    w1, w2 = r.sample(words, 2)
    k = r.choice([1, 2, 3, -1, -2, 4])
    enc = lambda w, s: ''.join(A[(A.index(c) + s) % 26] for c in w)
    ans = enc(w2, k)
    b.add(LR, 'moderate', f'If {w1} is written in a code as {enc(w1, k)}, how is {w2} written in the same code?', ans,
          [enc(w2, k + 1), enc(w2, -k), enc(w2, k)[::-1], enc(w2, k - 1) if k != 1 else enc(w2, 2)],
          f'Each letter of {w1} is shifted {abs(k)} place{"s" if abs(k) > 1 else ""} {"forward" if k > 0 else "back"} in the alphabet. Applying the same shift to {w2} gives {ans}.')


def code_number(b):
    r = b.rng
    words = ['BAD', 'CAB', 'FACE', 'BEAD', 'DEAF', 'HIDE', 'JAM', 'LID', 'MILK', 'GOLD', 'FISH', 'BIKE', 'CAKE', 'GLUE', 'HELP', 'IDEA']
    w1, w2 = r.sample(words, 2)
    code = lambda w: '-'.join(str(A.index(c) + 1) for c in w)
    ans = code(w2)
    wrong_codes = ['-'.join(str(A.index(c) + 2) for c in w2), '-'.join(str(26 - A.index(c)) for c in w2), '-'.join(str(A.index(c) + 1) for c in w2[::-1]), '-'.join(str(A.index(c)) for c in w2)]
    b.add(LR, 'easy', f'If {w1} is coded as {code(w1)}, what is the code for {w2}?', ans, wrong_codes,
          f'Each letter is replaced by its position in the alphabet (A = 1, B = 2, …). {w2} becomes {ans}.')


SYLLOGISMS = [
    ('All {x} are {y}. All {y} are {z}.', 'All {x} are {z}.', ['All {z} are {x}.', 'No {x} are {z}.', 'Some {z} are not {y}.']),
    ('All {x} are {y}. No {y} are {z}.', 'No {x} are {z}.', ['All {x} are {z}.', 'Some {x} are {z}.', 'All {z} are {y}.']),
    ('Some {x} are {y}. All {y} are {z}.', 'Some {x} are {z}.', ['All {x} are {z}.', 'No {x} are {z}.', 'All {z} are {x}.']),
    ('All {x} are {y}. Some {z} are {x}.', 'Some {z} are {y}.', ['All {z} are {y}.', 'No {z} are {y}.', 'All {y} are {z}.']),
    ('No {x} are {y}. All {z} are {y}.', 'No {z} are {x}.', ['Some {z} are {x}.', 'All {x} are {z}.', 'All {y} are {z}.']),
    ('All {x} are {y}. {n} is one of the {x}.', '{n} is one of the {y}.', ['{n} is not one of the {y}.', 'All {y} are {x}.', 'Every one of the {y} is {n}.']),
]


def syllogism(b):
    r = b.rng
    x, y, z = r.sample(NOUNS, 3)
    n = r.choice(NAMES)
    prem, good, bad = r.choice(SYLLOGISMS)
    f = lambda s: s.format(x=x, y=y, z=z, n=n)
    b.add(LR, 'moderate', f'Assume these statements are true: {f(prem)} Which conclusion must also be true?', f(good), [f(s) for s in bad],
          f'Only "{f(good)}" follows necessarily from the two statements. The other options either reverse a statement or claim more than the statements support.')


CONDITIONS = [('it rains', 'the outdoor program is moved indoors'), ('the form is incomplete', 'the application is returned'),
              ('the payment is late', 'a penalty is charged'), ('the power fails', 'the generator starts'),
              ('an employee is absent', 'a substitute is assigned'), ('the alarm rings', 'the building is evacuated'),
              ('the report is approved', 'the budget is released'), ('the road is flooded', 'classes are suspended'),
              ('the password is wrong', 'the account is locked'), ('the stock runs out', 'an order is placed'),
              ('the quorum is present', 'the meeting proceeds'), ('the client signs', 'the contract takes effect'),
              ('a typhoon signal is raised', 'the office closes early'), ('the test is passed', 'a certificate is issued'),
              ('the deadline is missed', 'the request is denied'), ('the meter reading is high', 'an inspection is scheduled')]


def neg(s):
    for a, c in [(' is ', ' is not '), (' are ', ' are not '), (' rings', ' does not ring'), (' fails', ' does not fail'),
                 (' starts', ' does not start'), (' leaves', ' does not leave'), (' rains', ' does not rain'), (' runs out', ' does not run out'),
                 (' signs', ' does not sign'), (' takes effect', ' does not take effect'), (' proceeds', ' does not proceed'),
                 (' closes', ' does not close')]:
        if a in s:
            return s.replace(a, c, 1)
    raise ValueError(s)


def conditional(b):
    r = b.rng
    p, q = r.choice(CONDITIONS)
    cap = lambda s: s[0].upper() + s[1:]
    form = r.choice(['mp', 'mt', 'ac', 'da'])
    rule = f'If {p}, then {q}.'
    none = 'No definite conclusion can be drawn.'
    if form == 'mp':
        fact, ans, wrong = cap(p), cap(q) + '.', [cap(neg(q)) + '.', cap(neg(p)) + '.', none]
        why = 'The condition happened, so the result must follow (affirming the condition).'
    elif form == 'mt':
        fact, ans, wrong = cap(neg(q)), cap(neg(p)) + '.', [cap(p) + '.', cap(q) + '.', none]
        why = 'If the condition had happened, the result would have followed. Since the result did not happen, the condition did not happen either.'
    elif form == 'ac':
        fact, ans, wrong = cap(q), none, [cap(p) + '.', cap(neg(p)) + '.', cap(neg(q)) + '.']
        why = 'The result could have other causes, so knowing the result happened does not prove the condition happened.'
    else:
        fact, ans, wrong = cap(neg(p)), none, [cap(neg(q)) + '.', cap(q) + '.', cap(p) + '.']
        why = 'The rule only says what happens when the condition is met. When it is not met, the rule says nothing about the result.'
    b.add(LR, 'difficult' if form in ('ac', 'da') else 'moderate', f'Rule: {rule} Fact: {fact}. What follows?', ans, wrong, why)


def num_analogy(b):
    r = b.rng
    kind = r.choice(['sq', 'cube', 'mul', 'add', 'sq+'])
    a, c = r.sample(range(2, 13), 2)
    k = r.randint(2, 9)
    f = {'sq': lambda n: n * n, 'cube': lambda n: n ** 3, 'mul': lambda n: n * k, 'add': lambda n: n + k + 5, 'sq+': lambda n: n * n + k}[kind]
    desc = {'sq': 'squared', 'cube': 'cubed', 'mul': f'multiplied by {k}', 'add': f'increased by {k + 5}', 'sq+': f'squared plus {k}'}[kind]
    ans = f(c)
    b.add(LR, 'moderate', f'{a} : {f(a)} :: {c} : ___', str(ans), [str(ans + 1), str(ans - 2), str(c * f(a) // a if f(a) % a == 0 else ans + c), str(ans + c)],
          f'The second number is the first {desc}: {a} → {f(a)}, so {c} → {ans}.')


def odd_one(b):
    r = b.rng
    kind = r.choice(['mult', 'prime', 'square', 'even'])
    if kind == 'mult':
        k = r.choice([3, 4, 6, 7, 8, 9, 11, 12])
        good = r.sample([k * i for i in range(2, 15)], 3)
        odd = r.choice([x for x in range(10, 150) if x % k])
        why = f'{", ".join(map(str, good))} are multiples of {k}; {odd} is not.'
    elif kind == 'prime':
        primes = [11, 13, 17, 19, 23, 29, 31, 37, 41, 43, 47, 53, 59, 61, 67, 71, 73, 79, 83, 89, 97]
        good = r.sample(primes, 3)
        odd = r.choice([21, 27, 33, 39, 49, 51, 57, 63, 69, 77, 81, 87, 91, 93])
        why = f'{", ".join(map(str, good))} are prime numbers; {odd} is not prime.'
    elif kind == 'square':
        good = [n * n for n in r.sample(range(4, 20), 3)]
        odd = r.choice([x for x in range(20, 400) if int(x ** 0.5) ** 2 != x])
        why = f'{", ".join(map(str, good))} are perfect squares; {odd} is not.'
    else:
        good = r.sample(range(12, 200, 2), 3)
        odd = r.choice(range(13, 200, 2))
        why = f'{", ".join(map(str, good))} are even; {odd} is odd.'
    b.add(LR, 'easy', f'Which number does not belong with the others: {", ".join(map(str, sorted(good + [odd])))}?', str(odd), [str(g) for g in good], why)


TRIPLES = [(3, 4, 5), (6, 8, 10), (5, 12, 13), (8, 15, 17), (9, 12, 15), (12, 16, 20), (7, 24, 25), (15, 20, 25)]


def direction(b):
    r = b.rng
    a, c, h = r.choice(TRIPLES)
    first = r.choice(['north', 'south', 'east', 'west'])
    turn = r.choice(['right', 'left'])
    order = ['north', 'east', 'south', 'west']
    second = order[(order.index(first) + (1 if turn == 'right' else -1)) % 4]
    name = r.choice(NAMES)
    b.add(LR, 'moderate', f'{name} walks {a} km {first}, then turns {turn} and walks {c} km. How far is {name} from the starting point in a straight line?', f'{h} km',
          [f'{a + c} km', f'{abs(c - a) or a + 1} km', f'{h + 1} km', f'{h - 1} km'],
          f'After turning {turn} from {first}, {name} faces {second}. The two legs form a right angle, so the distance is √({a}² + {c}²) = √{h * h} = {h} km.')


def facing(b):
    r = b.rng
    order = ['north', 'east', 'south', 'west']
    start = r.choice(order)
    turns = [r.choice(['right', 'left', 'around']) for _ in range(r.randint(2, 4))]
    pos = order.index(start)
    for t in turns:
        pos = (pos + {'right': 1, 'left': -1, 'around': 2}[t]) % 4
    ans = order[pos]
    desc = ', then '.join('turns around' if t == 'around' else f'turns {t}' for t in turns)
    b.add(LR, 'easy', f'A guard faces {start}, {desc}. Which direction is the guard facing now?', ans, [d for d in order if d != ans],
          f'Track each turn (right = 90° clockwise, left = 90° counterclockwise, around = 180°). Starting at {start}, the guard ends facing {ans}.')


# ---------- Data Interpretation ----------
MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
SUBJECTS = [('applications received by a municipal office', 'applications'), ('visitors at a provincial museum', 'visitors'),
            ('permits issued by a city hall', 'permits'), ('cars serviced at a repair shop', 'cars'),
            ('books borrowed from a public library', 'books'), ('calls answered by a hotline', 'calls'),
            ('trees planted by volunteers', 'trees'), ('kilograms of recyclables collected', 'kilograms')]


def table(b):
    r = b.rng
    title, unit = r.choice(SUBJECTS)
    start = r.randint(0, 7)
    months = MONTHS[start:start + 5]
    vals = [r.randint(8, 60) * 10 for _ in months]
    if len(set(vals)) < 5:
        return
    data = '; '.join(f'{m}: {v:,}' for m, v in zip(months, vals))
    stem = f'The table shows the number of {title}. {data}. '
    kind = r.choice(['total', 'avg', 'max', 'min', 'diff', 'jump', 'pct'])
    if kind == 'total':
        ans = sum(vals)
        b.add(DI, 'easy', stem + f'What is the total for the five months?', f'{ans:,}', [f'{x:,}' for x in near(ans, r, [sum(vals[:4]), ans - vals[0]], step=10)],
              f'Add the five values: {" + ".join(map(str, vals))} = {ans:,}.')
    elif kind == 'avg':
        total = sum(vals)
        if total % 5:
            return
        ans = total // 5
        b.add(DI, 'moderate', stem + 'What is the monthly average?', f'{ans:,}', [f'{x:,}' for x in near(ans, r, [total // 4, sorted(vals)[2]], step=5)],
              f'Total = {total:,}. Average = {total:,} ÷ 5 = {ans:,}.')
    elif kind in ('max', 'min'):
        target = max(vals) if kind == 'max' else min(vals)
        ans = months[vals.index(target)]
        b.add(DI, 'easy', stem + f'Which month had the {"highest" if kind == "max" else "lowest"} number of {unit}?', ans, [m for m in months if m != ans],
              f'The {"highest" if kind == "max" else "lowest"} value is {target:,}, recorded in {ans}.')
    elif kind == 'diff':
        ans = max(vals) - min(vals)
        b.add(DI, 'easy', stem + 'What is the difference between the highest and lowest monthly values?', f'{ans:,}',
              [f'{x:,}' for x in near(ans, r, [max(vals) - sorted(vals)[1], sorted(vals)[-2] - min(vals)], step=10)],
              f'Highest = {max(vals):,}; lowest = {min(vals):,}. Difference = {ans:,}.')
    elif kind == 'jump':
        jumps = [vals[i + 1] - vals[i] for i in range(4)]
        best = max(jumps)
        if best <= 0 or jumps.count(best) > 1:
            return
        i = jumps.index(best)
        ans = f'{months[i]} to {months[i + 1]}'
        b.add(DI, 'moderate', stem + 'Between which two consecutive months was the increase greatest?', ans,
              [f'{months[j]} to {months[j + 1]}' for j in range(4) if j != i],
              f'The month-to-month changes are {", ".join(f"{j:+d}" for j in jumps)}. The largest increase, {best:+d}, is from {ans}.')
    else:
        i = r.randrange(4)
        old, new = vals[i], vals[i + 1]
        p = F(new - old, old) * 100
        if p.denominator != 1:
            return
        word = 'increase' if p > 0 else 'decrease'
        b.add(DI, 'difficult', stem + f'What is the percent {word} from {months[i]} to {months[i + 1]}?', f'{abs(p)}%',
              [f'{fmt(x)}%' for x in near(abs(p), r, [F(abs(new - old), new) * 100], integer=False)][:5],
              f'Change = {new - old:+,}. Percent {word} = {abs(new - old):,} ÷ {old:,} × 100 = {abs(p)}%.')


BUDGET = ['salaries', 'supplies', 'utilities', 'training', 'maintenance', 'transportation', 'communication', 'equipment']


def budget(b):
    r = b.rng
    items = r.sample(BUDGET, 4)
    cuts = sorted(r.sample(range(1, 20), 3))
    pct = [c * 5 for c in [cuts[0], cuts[1] - cuts[0], cuts[2] - cuts[1], 20 - cuts[2]]]
    total = r.randint(4, 60) * 100000
    data = ', '.join(f'{it} {p}%' for it, p in zip(items, pct))
    stem = f'An office has an annual budget of ₱{total:,}, allocated as follows: {data}. '
    kind = r.choice(['amount', 'diff', 'combined'])
    if kind == 'amount':
        i = r.randrange(4)
        ans = total * pct[i] // 100
        b.add(DI, 'moderate', stem + f'How much is allocated to {items[i]}?', f'₱{ans:,}',
              [f'₱{total * p // 100:,}' for j, p in enumerate(pct) if j != i] + [f'₱{ans + total // 20:,}'],
              f'{pct[i]}% of ₱{total:,} = {pct[i] / 100} × ₱{total:,} = ₱{ans:,}.')
    elif kind == 'diff':
        i, j = r.sample(range(4), 2)
        if pct[i] == pct[j]:
            return
        hi, lo = (i, j) if pct[i] > pct[j] else (j, i)
        ans = total * (pct[hi] - pct[lo]) // 100
        b.add(DI, 'difficult', stem + f'How much more is allocated to {items[hi]} than to {items[lo]}?', f'₱{ans:,}',
              [f'₱{x:,}' for x in [total * pct[hi] // 100, total * (pct[hi] + pct[lo]) // 100, ans + total // 20, abs(ans - total // 20) or total // 10]],
              f'The difference is {pct[hi]}% − {pct[lo]}% = {pct[hi] - pct[lo]}% of ₱{total:,} = ₱{ans:,}.')
    else:
        i, j = r.sample(range(4), 2)
        ans = pct[i] + pct[j]
        b.add(DI, 'easy', stem + f'What percent of the budget goes to {items[i]} and {items[j]} combined?', f'{ans}%',
              [f'{x}%' for x in [100 - ans, ans + 5, abs(pct[i] - pct[j]) or ans + 10, ans - 5 if ans > 5 else ans + 15]],
              f'Add the two shares: {pct[i]}% + {pct[j]}% = {ans}%.')


def two_branches(b):
    r = b.rng
    year = r.choice(['first quarter', 'second quarter', 'third quarter', 'fourth quarter'])
    a = [r.randint(20, 90) * 10 for _ in range(3)]
    c = [r.randint(20, 90) * 10 for _ in range(3)]
    labels = r.choice([('Branch A', 'Branch B'), ('North office', 'South office'), ('Team 1', 'Team 2')])
    stem = (f'Cases resolved in the {year}: {labels[0]} — {a[0]}, {a[1]}, {a[2]} (months 1 to 3); '
            f'{labels[1]} — {c[0]}, {c[1]}, {c[2]}. ')
    kind = r.choice(['more', 'combined', 'month'])
    if kind == 'more':
        if sum(a) == sum(c):
            return
        win = labels[0] if sum(a) > sum(c) else labels[1]
        ans = abs(sum(a) - sum(c))
        b.add(DI, 'moderate', stem + f'For the whole quarter, how many more cases did {win} resolve?', f'{ans:,}',
              [f'{x:,}' for x in near(ans, r, [abs(a[2] - c[2]), sum(a) + sum(c)], step=10)],
              f'{labels[0]} total = {sum(a):,}; {labels[1]} total = {sum(c):,}. Difference = {ans:,}.')
    elif kind == 'combined':
        m = r.randrange(3)
        ans = a[m] + c[m]
        b.add(DI, 'easy', stem + f'How many cases did both offices resolve together in month {m + 1}?', f'{ans:,}',
              [f'{x:,}' for x in near(ans, r, [abs(a[m] - c[m]), a[m] * 2], step=10)],
              f'Month {m + 1}: {a[m]} + {c[m]} = {ans:,}.')
    else:
        gaps = [abs(a[i] - c[i]) for i in range(3)]
        g = max(gaps)
        if gaps.count(g) > 1:
            return
        ans = f'Month {gaps.index(g) + 1}'
        b.add(DI, 'moderate', stem + 'In which month was the gap between the two offices largest?', ans,
              [f'Month {i + 1}' for i in range(3) if f'Month {i + 1}' != ans] + ['The gap was the same every month'],
              f'Monthly gaps: {", ".join(str(x) for x in gaps)}. The largest gap, {g}, is in {ans.lower()}.')


def build(bank):
    bank.fill(SR, 900, [arith, geom, halving, growing_diff, alternating, powers, fib, mul_add, missing_mid, letters_skip, letter_pairs, letter_num])
    bank.fill(LR, 800, [ordering, code_shift, code_number, syllogism, conditional, num_analogy, odd_one, direction, facing])
    bank.fill(DI, 600, [table, budget, two_branches])
