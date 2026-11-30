"""Numerical Ability: every answer is computed with exact fractions."""
from fractions import Fraction as F
import math
from common import fmt, frac, peso, near

BO, FP, WP = 'Basic Operations', 'Fractions and Percent', 'Word Problems'
NAMES = ['Ana', 'Ben', 'Carla', 'Dante', 'Elena', 'Felix', 'Gina', 'Hector', 'Ivy', 'Jose', 'Karen', 'Leo',
         'Mira', 'Nestor', 'Olive', 'Paolo', 'Rosa', 'Sonny', 'Tess', 'Vince', 'Wilma', 'Rico', 'Liza', 'Marco']
PLACE = {'tenth': 'tenths', 'hundredth': 'hundredths', 'whole number': 'ones', 'nearest ten': 'tens', 'hundred': 'hundreds'}
DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']


def nums(b, ans, extra=(), **kw):
    return [fmt(x) for x in near(ans, b.rng, extra, **kw)]


# ---------- Basic Operations ----------
def order_ops(b):
    r = b.rng
    a, x, y, d = r.randint(10, 300), r.randint(3, 25), r.randint(3, 25), r.randint(2, 40)
    ans = a + x * y - d
    b.add(BO, 'easy' if a < 100 else 'moderate', f'Evaluate {a} + {x} × {y} − {d}.', fmt(ans),
          nums(b, ans, [(a + x) * y - d, a + x * (y - d), a + x + y - d]),
          f'Multiply before adding or subtracting: {x} × {y} = {x * y}. Then {a} + {x * y} − {d} = {fmt(ans)}.')


def order_ops2(b):
    r = b.rng
    x, y, z, e = r.randint(2, 20), r.randint(2, 30), r.randint(2, 30), r.randint(2, 12)
    q = r.randint(2, 15)
    d = e * q
    ans = x * (y + z) - d // e
    b.add(BO, 'moderate', f'Evaluate {x} × ({y} + {z}) − {d} ÷ {e}.', fmt(ans),
          nums(b, ans, [x * y + z - q, (x * (y + z) - d) / F(e), x * (y + z) + q]),
          f'Parentheses first: {y} + {z} = {y + z}. Then {x} × {y + z} = {x * (y + z)} and {d} ÷ {e} = {q}. Finally {x * (y + z)} − {q} = {fmt(ans)}.')


def integers(b):
    r = b.rng
    a, c, d, e = r.randint(5, 60), r.randint(2, 15), r.randint(2, 12), r.randint(3, 40)
    ans = -a - (-e) + c * (-d)
    b.add(BO, 'moderate', f'Simplify: −{a} − (−{e}) + {c} × (−{d}).', fmt(ans),
          [fmt(x) for x in near(ans, r, [-a - e - c * d, -a + e + c * d, a + e - c * d], positive=False)],
          f'Subtracting a negative adds: −{a} + {e} = {e - a}. Then {c} × (−{d}) = {-c * d}. So {e - a} + ({-c * d}) = {fmt(ans)}.')


def decimals_add(b):
    r = b.rng
    a, c, d = F(r.randint(100, 9999), 100), F(r.randint(100, 9999), 100), F(r.randint(10, 999), 10)
    ans = a + c - d
    if ans <= 0:
        return
    b.add(BO, 'easy', f'Compute {fmt(a)} + {fmt(c)} − {fmt(d)}.', fmt(ans),
          nums(b, ans, [a + c + d, a - c + d], step=F(1, 10), integer=False),
          f'Line up the decimal points. {fmt(a)} + {fmt(c)} = {fmt(a + c)}; subtract {fmt(d)} to get {fmt(ans)}.')


def decimals_mul(b):
    r = b.rng
    a, c = F(r.randint(11, 99), 10), F(r.randint(11, 99), 100)
    ans = a * c
    b.add(BO, 'moderate', f'Multiply: {fmt(a)} × {fmt(c)}.', fmt(ans),
          [fmt(ans * 10), fmt(ans / 10), fmt(ans + F(1, 10)), fmt(ans * 100)],
          f'Multiply as whole numbers, then count the decimal places: {fmt(a)} has 1 and {fmt(c)} has 2, so the product {fmt(ans)} has 3.')


def decimals_div(b):
    r = b.rng
    q, c = r.randint(12, 95), F(r.randint(2, 40), 100)
    a = q * c
    b.add(BO, 'moderate', f'Divide: {fmt(a)} ÷ {fmt(c)}.', fmt(q),
          [fmt(F(q, 10)), fmt(q * 10), fmt(q + 1), fmt(q - 1)],
          f'Move both decimal points two places to the right: {fmt(a * 100)} ÷ {fmt(c * 100)} = {q}.')


def powers(b):
    r = b.rng
    n, s, c = r.randint(3, 15), r.randint(2, 15), r.randint(1, 50)
    ans = n * n + s - c
    b.add(BO, 'moderate', f'Evaluate {n}² + √{s * s} − {c}.', fmt(ans),
          nums(b, ans, [2 * n + s - c, n * n + s * s - c, n * n - s - c], positive=False),
          f'{n}² = {n * n} and √{s * s} = {s}. Then {n * n} + {s} − {c} = {fmt(ans)}.')


def lcm(b):
    r = b.rng
    x, y = r.randint(4, 40), r.randint(4, 40)
    if x == y:
        return
    ans = math.lcm(x, y)
    b.add(BO, 'easy' if ans < 100 else 'moderate', f'What is the least common multiple (LCM) of {x} and {y}?', fmt(ans),
          nums(b, ans, [x * y, math.gcd(x, y), ans * 2, ans // 2 if ans % 2 == 0 else ans + x]),
          f'The greatest common factor of {x} and {y} is {math.gcd(x, y)}. LCM = {x} × {y} ÷ {math.gcd(x, y)} = {ans}.')


def gcd(b):
    r = b.rng
    g = r.randint(2, 18)
    x, y = g * r.randint(2, 12), g * r.randint(2, 12)
    if x == y:
        return
    ans = math.gcd(x, y)
    b.add(BO, 'easy', f'What is the greatest common factor (GCF) of {x} and {y}?', fmt(ans),
          nums(b, ans, [math.lcm(x, y), ans * 2, ans // 2 if ans > 2 else ans + 3, abs(x - y)]),
          f'{x} = {ans} × {x // ans} and {y} = {ans} × {y // ans}. Since {x // ans} and {y // ans} share no common factor, the GCF is {ans}.')


def linear(b):
    r = b.rng
    a, x, c = r.randint(2, 15), r.randint(-12, 30), r.randint(1, 60)
    rhs = a * x + c
    b.add(BO, 'moderate', f'Solve for x: {a}x + {c} = {rhs}.', fmt(x),
          [fmt(v) for v in near(x, r, [F(rhs + c, a), rhs - c, F(rhs, a)], positive=False)],
          f'Subtract {c} from both sides: {a}x = {rhs - c}. Divide by {a}: x = {fmt(x)}.')


def linear2(b):
    r = b.rng
    a, x, c = r.randint(2, 9), r.randint(2, 40), r.randint(1, 20)
    rhs = a * (x - c)
    b.add(BO, 'difficult', f'Solve for x: {a}(x − {c}) = {rhs}.', fmt(x),
          [fmt(v) for v in near(x, r, [F(rhs, a) - c, rhs + c, F(rhs, a)], positive=False)],
          f'Divide both sides by {a}: x − {c} = {fmt(F(rhs, a))}. Add {c}: x = {fmt(x)}.')


def remainder(b):
    r = b.rng
    d, q = r.randint(3, 25), r.randint(5, 80)
    rem = r.randint(1, d - 1)
    ans = d * q + rem
    b.add(BO, 'moderate', f'When a number is divided by {d}, the quotient is {q} and the remainder is {rem}. What is the number?', fmt(ans),
          nums(b, ans, [d * q - rem, d * (q + rem), q * rem + d]),
          f'Number = divisor × quotient + remainder = {d} × {q} + {rem} = {ans}.')


def rounding(b):
    r = b.rng
    v = F(r.randint(100000, 9999999), 1000)
    places = r.choice([('tenth', F(1, 10)), ('hundredth', F(1, 100)), ('whole number', F(1)), ('nearest ten', F(10)), ('hundred', F(100))])
    name, unit = places
    q = v / unit
    rounded = (math.floor(q) + (1 if q - math.floor(q) >= F(1, 2) else 0)) * unit
    trunc = math.floor(q) * unit
    up = (math.floor(q) + 1) * unit
    label = 'the nearest ten' if name == 'nearest ten' else f'the nearest {name}'
    b.add(BO, 'easy', f'Round {fmt(v)} to {label}.', fmt(rounded),
          [fmt(x) for x in [trunc, up, rounded + unit, rounded - unit, v] if x != rounded],
          f'Look at the digit to the right of the {PLACE[name]} place: round up if it is 5 or more, otherwise keep the digit. {fmt(v)} becomes {fmt(rounded)}.')


def place_value(b):
    r = b.rng
    digits = r.sample('123456789', 7)
    n = int(''.join(digits))
    pos = r.randint(1, 6)
    digit = int(str(n)[-pos - 1])
    ans = digit * 10 ** pos
    names = {1: 'tens', 2: 'hundreds', 3: 'thousands', 4: 'ten thousands', 5: 'hundred thousands', 6: 'millions'}
    b.add(BO, 'easy', f'What is the value of the digit {digit} in {n:,}?', fmt(ans),
          [fmt(digit * 10 ** p) for p in range(0, 7) if p != pos][:5],
          f'The digit {digit} is in the {names[pos]} place, so its value is {digit} × {10 ** pos:,} = {ans:,}.')


def squares_diff(b):
    r = b.rng
    a = r.randint(12, 99)
    c = a - r.randint(1, 9)
    ans = a * a - c * c
    b.add(BO, 'difficult', f'Compute {a}² − {c}² without a calculator.', fmt(ans),
          nums(b, ans, [(a - c) ** 2, a - c, (a + c) * 2]),
          f'Use a² − b² = (a + b)(a − b): ({a} + {c})({a} − {c}) = {a + c} × {a - c} = {ans:,}.')


def average(b):
    r = b.rng
    vals = [r.randint(10, 99) for _ in range(r.randint(4, 6))]
    total = sum(vals)
    vals[-1] += (len(vals) - total % len(vals)) % len(vals)
    total = sum(vals)
    ans = total // len(vals)
    b.add(BO, 'easy', f'What is the average of {", ".join(map(str, vals[:-1]))}, and {vals[-1]}?', fmt(ans),
          nums(b, ans, [total, ans + len(vals), max(vals) - min(vals)]),
          f'Add the numbers to get {total}, then divide by {len(vals)}: {total} ÷ {len(vals)} = {ans}.')


def exponents(b):
    r = b.rng
    base, m, n = r.choice([2, 3, 5, 10]), r.randint(2, 9), r.randint(2, 9)
    op = r.choice(['mul', 'div'])
    if op == 'mul':
        ans = m + n
        b.add(BO, 'moderate', f'Simplify {base}^{m} × {base}^{n} as a single power of {base}. What is the exponent?', fmt(ans),
              [fmt(m * n), fmt(abs(m - n) or m + n + 1), fmt(m + n + 1), fmt(base * (m + n))],
              f'When multiplying powers with the same base, add the exponents: {m} + {n} = {ans}.')
    else:
        if m <= n:
            m, n = n + 1, m
        ans = m - n
        b.add(BO, 'moderate', f'Simplify {base}^{m} ÷ {base}^{n} as a single power of {base}. What is the exponent?', fmt(ans),
              [fmt(m + n), fmt(m * n), fmt(ans + 1), fmt(F(m, n)) if m % n == 0 and m // n != ans else fmt(ans + 2)],
              f'When dividing powers with the same base, subtract the exponents: {m} − {n} = {ans}.')


def missing_factor(b):
    r = b.rng
    a, x = r.randint(3, 40), r.randint(3, 60)
    b.add(BO, 'easy', f'What number makes the statement true? {a} × ___ = {a * x:,}', fmt(x),
          nums(b, x, [a * x - a, x * 10, a + x]),
          f'Divide the product by the known factor: {a * x:,} ÷ {a} = {x}.')


def divisible(b):
    r = b.rng
    k = r.choice([4, 6, 8, 9, 12, 15])
    good = k * r.randint(12, 120)
    bad = []
    while len(bad) < 3:
        x = r.randint(100, 1500)
        if x % k and x not in bad:
            bad.append(x)
    b.add(BO, 'moderate', f'Which number is divisible by {k}?', f'{good:,}', [f'{x:,}' for x in bad],
          f'{good:,} ÷ {k} = {good // k:,} with no remainder. Each of the other numbers leaves a remainder when divided by {k}.')


# ---------- Fractions and Percent ----------
def frac_pair(r):
    while True:
        a, bb, c, d = r.randint(1, 9), r.randint(2, 12), r.randint(1, 9), r.randint(2, 12)
        if a < bb and c < d and bb != d:
            return F(a, bb), F(c, d), (a, bb, c, d)


def frac_add(b):
    x, y, (a, bb, c, d) = frac_pair(b.rng)
    ans = x + y
    b.add(FP, 'easy', f'Add and simplify: {a}/{bb} + {c}/{d}.', frac(ans),
          [frac(F(a + c, bb + d)), frac(ans + F(1, bb * d)), frac(x * y + 1), frac(abs(x - y))],
          f'Use the common denominator {math.lcm(bb, d)}: {frac(x)} + {frac(y)} = {frac(ans)} in lowest terms.')


def frac_sub(b):
    x, y, (a, bb, c, d) = frac_pair(b.rng)
    if x < y:
        x, y, a, bb, c, d = y, x, c, d, a, bb
    if x == y:
        return
    ans = x - y
    b.add(FP, 'easy', f'Subtract and simplify: {a}/{bb} − {c}/{d}.', frac(ans),
          [frac(F(abs(a - c) or 1, abs(bb - d))), frac(x + y), frac(ans + F(1, math.lcm(bb, d))), frac(x * y)],
          f'Rewrite with the common denominator {math.lcm(bb, d)}, subtract the numerators, and simplify: {frac(ans)}.')


def frac_mul(b):
    x, y, (a, bb, c, d) = frac_pair(b.rng)
    ans = x * y
    b.add(FP, 'easy', f'Multiply and simplify: {a}/{bb} × {c}/{d}.', frac(ans),
          [frac(x / y), frac(x + y), frac(F(a * d, bb * c) + 1), frac(ans * 2)],
          f'Multiply numerators and denominators: ({a} × {c})/({bb} × {d}) = {a * c}/{bb * d} = {frac(ans)}.')


def frac_div(b):
    x, y, (a, bb, c, d) = frac_pair(b.rng)
    ans = x / y
    b.add(FP, 'moderate', f'Divide and simplify: {a}/{bb} ÷ {c}/{d}.', frac(ans),
          [frac(x * y), frac(y / x), frac(ans + 1), frac(F(a * c, bb * d) + F(1, 2))],
          f'Multiply by the reciprocal: {a}/{bb} × {d}/{c} = {a * d}/{bb * c} = {frac(ans)}.')


def mixed(b):
    r = b.rng
    w1, w2 = r.randint(1, 9), r.randint(1, 9)
    x, y, _ = frac_pair(r)
    ans = w1 + x + w2 + y
    b.add(FP, 'moderate', f'Add: {frac(w1 + x)} + {frac(w2 + y)}.', frac(ans),
          [frac(ans + 1), frac(ans - 1), frac(w1 + w2 + F(x.numerator + y.numerator, x.denominator + y.denominator)), frac(ans + F(1, 2))],
          f'Add the whole numbers ({w1} + {w2} = {w1 + w2}) and the fractions ({frac(x)} + {frac(y)} = {frac(x + y)}), then combine: {frac(ans)}.')


def frac_of(b):
    r = b.rng
    d = r.randint(2, 12)
    n = r.randint(1, d - 1)
    if math.gcd(n, d) != 1:
        return
    total = d * r.randint(5, 90)
    ans = total * n // d
    b.add(FP, 'easy', f'What is {n}/{d} of {total:,}?', fmt(ans),
          nums(b, ans, [total // d, total - ans, total * d // n if total * d % n == 0 else ans + d]),
          f'Divide by the denominator, then multiply by the numerator: {total:,} ÷ {d} = {total // d:,}; × {n} = {ans:,}.')


def pct_of(b):
    r = b.rng
    p = r.choice([5, 10, 12, 15, 20, 25, 30, 35, 40, 45, 60, 75, 80, 120, 150, 2.5, 7.5, 12.5])
    p = F(str(p))
    base = r.randint(4, 400) * 20
    ans = base * p / 100
    if ans.denominator != 1:
        return
    b.add(FP, 'easy', f'What is {fmt(p)}% of {base:,}?', fmt(ans),
          nums(b, ans, [base * p / 10, base * p / 1000, base - ans]),
          f'Change the percent to a decimal and multiply: {fmt(p / 100)} × {base:,} = {fmt(ans)}.')


def what_pct(b):
    r = b.rng
    p = r.choice([5, 8, 10, 12, 15, 16, 20, 24, 25, 30, 32, 40, 45, 48, 50, 60, 64, 75, 80, 125, 150])
    whole = r.choice([25, 40, 50, 75, 80, 120, 125, 200, 250, 400, 500, 600, 800])
    part = F(whole * p, 100)
    if part.denominator != 1:
        return
    b.add(FP, 'moderate', f'{fmt(part)} is what percent of {whole:,}?', f'{p}%',
          [f'{x}%' for x in near(p, r, [F(whole, part) * 100 if part else p + 5, 100 - p])],
          f'Divide the part by the whole and multiply by 100: {fmt(part)} ÷ {whole:,} × 100 = {p}%.')


def pct_whole(b):
    r = b.rng
    p = r.choice([4, 5, 8, 10, 12, 15, 20, 25, 30, 40, 60, 75])
    whole = r.randint(5, 300) * 20
    part = F(whole * p, 100)
    if part.denominator != 1:
        return
    b.add(FP, 'moderate', f'{fmt(part)} is {p}% of what number?', fmt(whole),
          nums(b, whole, [part * p / 100, part * (100 - p) / 100, part * 100 / (100 - p) if (part * 100) % (100 - p) == 0 else whole + 10]),
          f'Divide the part by the percent written as a decimal: {fmt(part)} ÷ {fmt(F(p, 100))} = {whole:,}.')


def pct_change(b):
    r = b.rng
    old = r.randint(4, 200) * 25
    p = r.choice([4, 5, 8, 10, 12, 15, 20, 25, 30, 40, 50, 60, 75])
    up = r.random() < 0.55
    new = old + old * p // 100 if up else old - old * p // 100
    if (old * p) % 100:
        return
    word = 'increase' if up else 'decrease'
    b.add(FP, 'moderate', f'A price changed from ₱{old:,} to ₱{new:,}. What is the percent {word}?', f'{p}%',
          [f'{fmt(x)}%' for x in near(p, r, [F(abs(new - old) * 100, new), F(abs(new - old), 10)], integer=False)][:5],
          f'Percent {word} = change ÷ original × 100 = {abs(new - old):,} ÷ {old:,} × 100 = {p}%.')


def discount(b):
    r = b.rng
    price = r.randint(6, 400) * 25
    p = r.choice([5, 10, 15, 20, 25, 30, 35, 40, 50])
    sale = F(price * (100 - p), 100)
    b.add(FP, 'easy', f'A ₱{price:,} item is sold at {p}% off. What is the sale price?', peso(sale),
          [peso(x) for x in [price * F(p, 100), price - p, sale + price * F(5, 100), sale - price * F(5, 100)]],
          f'The discount is {p}% of ₱{price:,} = {peso(price * F(p, 100))}. Sale price = ₱{price:,} − {peso(price * F(p, 100))} = {peso(sale)}.')


def successive(b):
    r = b.rng
    p, q = r.choice([10, 20, 25, 30, 40, 50]), r.choice([5, 10, 15, 20, 25])
    single = 100 - F((100 - p) * (100 - q), 100)
    b.add(FP, 'difficult', f'A store gives a {p}% discount and then an extra {q}% off the reduced price. What single discount is equivalent?', f'{fmt(single)}%',
          [f'{p + q}%', f'{fmt(single + 2)}%', f'{fmt(single - 3)}%', f'{fmt(F(p * q, 100))}%'],
          f'After {p}% off, {100 - p}% remains; after {q}% more, {100 - q}% of that remains: {F(100 - p, 100)} × {F(100 - q, 100)} = {fmt(100 - single)}%. The total discount is {fmt(single)}%.')


def convert(b):
    r = b.rng
    d = r.choice([2, 4, 5, 8, 10, 16, 20, 25, 40, 50])
    n = r.randint(1, d - 1)
    if math.gcd(n, d) != 1:
        return
    v = F(n, d)
    mode = r.choice(['dec', 'pct'])
    if mode == 'dec':
        b.add(FP, 'easy', f'Write {n}/{d} as a decimal.', fmt(v),
              [fmt(v * 10), fmt(v / 10), fmt(F(d, n)) if d % n == 0 else fmt(v + F(1, 10)), fmt(v + F(1, 100))],
              f'Divide the numerator by the denominator: {n} ÷ {d} = {fmt(v)}.')
    else:
        b.add(FP, 'easy', f'Write {n}/{d} as a percent.', f'{fmt(v * 100)}%',
              [f'{fmt(v * 10)}%', f'{fmt(v * 1000)}%', f'{fmt(v * 100 + 5)}%', f'{fmt(abs(v * 100 - 5))}%'],
              f'{n} ÷ {d} = {fmt(v)}; multiply by 100 to get {fmt(v * 100)}%.')


def largest(b):
    r = b.rng
    vals = set()
    while len(vals) < 4:
        d = r.randint(3, 15)
        n = r.randint(1, d - 1)
        vals.add(F(n, d))
    vals = list(vals)
    big = max(vals)
    if sum(1 for v in vals if v == big) > 1:
        return
    shown = {v: f'{v.numerator}/{v.denominator}' for v in vals}
    b.add(FP, 'moderate', 'Which fraction has the greatest value?', shown[big], [shown[v] for v in vals if v != big],
          f'Compare as decimals: ' + ', '.join(f'{shown[v]} ≈ {float(v):.3f}' for v in sorted(vals, reverse=True)) + f'. The greatest is {shown[big]}.')


def ratio_split(b):
    r = b.rng
    a, c = r.randint(1, 9), r.randint(1, 9)
    if math.gcd(a, c) != 1 or a == c:
        return
    total = (a + c) * r.randint(10, 400)
    share = total * a // (a + c)
    b.add(FP, 'moderate', f'₱{total:,} is divided between two people in the ratio {a}:{c}. How much does the first person receive?', f'₱{share:,}',
          [f'₱{x:,}' for x in [total - share, total // a if total % a == 0 else share + a, share + total // (a + c), total // 2]],
          f'There are {a} + {c} = {a + c} parts, each worth ₱{total // (a + c):,}. The first person gets {a} part{"s" if a > 1 else ""}: ₱{share:,}.')


def interest(b):
    r = b.rng
    p, rate, t = r.randint(4, 200) * 500, r.choice([2, 3, 4, 5, 6, 8, 10, 12]), r.randint(1, 6)
    i = F(p * rate * t, 100)
    b.add(FP, 'moderate', f'What is the simple interest on ₱{p:,} at {rate}% per year for {t} year{"s" if t > 1 else ""}?', peso(i),
          [peso(x) for x in [p * F(rate, 100), i + p, i * 2 if t > 1 else i + 100, F(p * rate, 100) * (t + 1)] if x != i],
          f'Interest = principal × rate × time = ₱{p:,} × {fmt(F(rate, 100))} × {t} = {peso(i)}.')


def vat(b):
    r = b.rng
    price = r.randint(10, 800) * 25
    total = F(price * 112, 100)
    b.add(FP, 'moderate', f'An item costs ₱{price:,} before 12% VAT. What is the price including VAT?', peso(total),
          [peso(x) for x in [price * F(12, 100), price + 12, price * F(88, 100), total + price * F(1, 100)]],
          f'VAT is 12% of ₱{price:,} = {peso(price * F(12, 100))}. Total = ₱{price:,} + {peso(price * F(12, 100))} = {peso(total)}.')


def proportion(b):
    r = b.rng
    a, c = r.randint(2, 15), r.randint(2, 15)
    k = r.randint(2, 12)
    x = c * k
    bb = a * k
    b.add(FP, 'moderate', f'Solve the proportion {a} : {bb} = {c} : x.', fmt(x),
          nums(b, x, [a * c, bb + c - a, F(c * a, bb) if (c * a) % bb == 0 else x + k]),
          f'Cross-multiply: {a}x = {bb} × {c} = {bb * c}, so x = {bb * c} ÷ {a} = {x}.')


# ---------- Word Problems ----------
def work(b):
    r = b.rng
    a, c = r.randint(2, 30), r.randint(2, 30)
    if a == c:
        return
    t = F(a * c, a + c)
    if (t * 60).denominator != 1:
        return
    hours, minutes = divmod(int(t * 60), 60)
    text = lambda h, m: f'{h} hour{"s" if h != 1 else ""}' + (f' {m} minutes' if m else '') if h else f'{m} minutes'
    wrong = [F(a + c, 2), F(abs(a - c)) or F(1), t + F(1, 2), t * 2]
    opts = []
    for w in wrong:
        if (w * 60).denominator == 1 and w > 0:
            h, m = divmod(int(w * 60), 60)
            opts.append(text(h, m))
    n1, n2 = r.sample(NAMES, 2)
    b.add(WP, 'difficult', f'{n1} can encode a batch of forms in {a} hours; {n2} can do it in {c} hours. Working together, how long will they take?',
          text(hours, minutes), opts,
          f'Combined rate = 1/{a} + 1/{c} = {frac(F(1, a) + F(1, c))} of the job per hour. Time = 1 ÷ {frac(F(1, a) + F(1, c))} = {frac(t)} hours = {text(hours, minutes)}.')


def speed(b):
    r = b.rng
    v, t = r.randint(20, 110), r.choice([F(1, 2), F(3, 2), 2, F(5, 2), 3, 4, 5, F(3, 4)])
    d = v * t
    if F(d).denominator != 1:
        return
    mode = r.choice(['d', 't', 'v'])
    name = r.choice(NAMES)
    if mode == 'd':
        b.add(WP, 'easy', f'{name} drives at {v} km/h for {frac(t)} hours. How far does {name} travel?', f'{fmt(d)} km',
              [f'{fmt(x)} km' for x in near(d, r, [v + t, v / t if F(v / t).denominator == 1 else d + v])],
              f'Distance = speed × time = {v} × {frac(t)} = {fmt(d)} km.')
    elif mode == 't':
        b.add(WP, 'moderate', f'A bus travels {fmt(d)} km at an average speed of {v} km/h. How many hours does the trip take?', f'{frac(t)} hours',
              [f'{frac(x)} hours' for x in near(t, r, [F(v, d) if d else 1, t + 1], step=F(1, 2), integer=False)],
              f'Time = distance ÷ speed = {fmt(d)} ÷ {v} = {frac(t)} hours.')
    else:
        b.add(WP, 'moderate', f'A van covers {fmt(d)} km in {frac(t)} hours. What is its average speed?', f'{v} km/h',
              [f'{fmt(x)} km/h' for x in near(v, r, [d * t if F(d * t).denominator == 1 else v + 5])],
              f'Speed = distance ÷ time = {fmt(d)} ÷ {frac(t)} = {v} km/h.')


def round_trip(b):
    r = b.rng
    v1, v2 = r.randint(20, 90), r.randint(20, 90)
    if v1 == v2:
        return
    avg = F(2 * v1 * v2, v1 + v2)
    if avg.denominator != 1:
        return
    b.add(WP, 'difficult', f'A courier goes to a town at {v1} km/h and returns along the same road at {v2} km/h. What is the average speed for the round trip?', f'{fmt(avg)} km/h',
          [f'{fmt(F(v1 + v2, 2))} km/h', f'{fmt(avg + 2)} km/h', f'{fmt(avg - 3)} km/h', f'{abs(v1 - v2)} km/h'],
          f'For equal distances, average speed = 2 × {v1} × {v2} ÷ ({v1} + {v2}) = {fmt(avg)} km/h, not the simple average of the two speeds.')


def ages(b):
    r = b.rng
    young, k, n = r.randint(3, 20), r.randint(2, 4), r.randint(2, 10)
    old = young * k
    s = old + young + 2 * n
    n1, n2 = r.sample(NAMES, 2)
    b.add(WP, 'difficult', f'{n1} is {k} times as old as {n2}. In {n} years, the sum of their ages will be {s}. How old is {n2} now?', fmt(young),
          nums(b, young, [young + n, F(s, k + 1) if s % (k + 1) == 0 else young + 2, old]),
          f'Let {n2}\'s age be x, so {n1} is {k}x. In {n} years: x + {n} + {k}x + {n} = {s}, so {k + 1}x = {s - 2 * n} and x = {young}.')


def consecutive(b):
    r = b.rng
    n, start = r.choice([3, 4, 5]), r.randint(5, 150)
    step = r.choice([1, 2])
    seq = [start + i * step for i in range(n)]
    if step == 2 and start % 2:
        word = 'odd'
    elif step == 2:
        word = 'even'
    else:
        word = ''
    total = sum(seq)
    label = f'{n} consecutive {word + " " if word else ""}integers'
    b.add(WP, 'moderate', f'The sum of {label} is {total}. What is the largest of them?', fmt(seq[-1]),
          nums(b, seq[-1], [seq[0], seq[-1] + step, total // n]),
          f'The middle value is about {total} ÷ {n}; the integers are {", ".join(map(str, seq))}, so the largest is {seq[-1]}.')


def bills(b):
    r = b.rng
    small, big = r.choice([(20, 50), (20, 100), (50, 100), (100, 500), (50, 200), (100, 200)])
    n_small, n_big = r.randint(2, 30), r.randint(2, 30)
    count, total = n_small + n_big, small * n_small + big * n_big
    b.add(WP, 'difficult', f'A cashier has {count} bills made up of ₱{small} and ₱{big} bills worth ₱{total:,} in all. How many ₱{big} bills are there?', fmt(n_big),
          nums(b, n_big, [n_small, count // 2, n_big + 2]),
          f'If all {count} were ₱{small} bills the total would be ₱{small * count:,}. Each ₱{big} bill adds ₱{big - small}: (₱{total:,} − ₱{small * count:,}) ÷ {big - small} = {n_big}.')


def profit(b):
    r = b.rng
    cost = r.randint(4, 300) * 25
    p = r.choice([5, 10, 12, 15, 20, 25, 30, 40, 50])
    gain = r.random() < 0.7
    sell = cost + cost * p // 100 if gain else cost - cost * p // 100
    if (cost * p) % 100:
        return
    word = 'profit' if gain else 'loss'
    b.add(WP, 'moderate', f'A vendor buys an item for ₱{cost:,} and sells it for ₱{sell:,}. What is the percent {word}?', f'{p}%',
          [f'{fmt(x)}%' for x in near(p, r, [F(abs(sell - cost) * 100, sell)], integer=False)][:5],
          f'{word.capitalize()} = ₱{abs(sell - cost):,}. Percent {word} = {abs(sell - cost):,} ÷ {cost:,} × 100 = {p}%.')


def wages(b):
    r = b.rng
    rate, hours, ot = r.randint(60, 250), r.choice([8, 40, 48]), r.randint(1, 12)
    pay = rate * hours + F(rate * 125, 100) * ot
    b.add(WP, 'difficult', f'An employee earns ₱{rate} per hour for regular work and 125% of that rate for overtime. What is the pay for {hours} regular hours and {ot} overtime hours?', peso(pay),
          [peso(x) for x in [rate * (hours + ot), rate * hours + rate * ot * F(25, 100), pay + rate, rate * hours * F(125, 100)]],
          f'Regular pay = ₱{rate} × {hours} = ₱{rate * hours:,}. Overtime rate = ₱{fmt(F(rate * 125, 100))}, × {ot} = {peso(F(rate * 125, 100) * ot)}. Total = {peso(pay)}.')


def unit_price(b):
    r = b.rng
    packs = []
    while len(packs) < 3:
        n = r.choice([3, 4, 5, 6, 8, 10, 12, 15, 20, 24])
        unit = F(r.randint(80, 400), 10)
        price = n * unit
        if price.denominator == 1 and all(p[2] != unit for p in packs):
            packs.append((n, int(price), unit))
    best = min(packs, key=lambda p: p[2])
    label = lambda p: f'{p[0]} pieces for ₱{p[1]:,}'
    others = [label(p) for p in packs if p != best]
    b.add(WP, 'moderate', 'Which offer gives the lowest price per piece? ' + '; '.join(label(p) for p in r.sample(packs, 3)) + '.',
          label(best), others + ['All offers cost the same per piece'],
          'Divide each price by the number of pieces: ' + '; '.join(f'{label(p)} = {peso(p[2])} each' for p in packs) + f'. The lowest is {label(best)}.')


def rectangle(b):
    r = b.rng
    w, extra = r.randint(3, 40), r.randint(2, 20)
    l = w + extra
    per = 2 * (l + w)
    b.add(WP, 'moderate', f'A rectangular lot is {extra} m longer than it is wide, and its perimeter is {per} m. What is its area?', f'{l * w:,} m²',
          [f'{x:,} m²' for x in [per * 2, (w + 1) * (l + 1), l * l, w * w, l * w + extra]],
          f'Width w satisfies 2(w + w + {extra}) = {per}, so w = {w} m and length = {l} m. Area = {l} × {w} = {l * w:,} m².')


def inheritance(b):
    r = b.rng
    parts = sorted(r.sample(range(1, 8), 3))
    total = sum(parts) * r.randint(5, 200) * 100
    unit = total // sum(parts)
    names = r.sample(NAMES, 3)
    ask = r.randrange(3)
    ans = parts[ask] * unit
    b.add(WP, 'moderate', f'A bonus of ₱{total:,} is shared by {names[0]}, {names[1]}, and {names[2]} in the ratio {parts[0]}:{parts[1]}:{parts[2]}. How much does {names[ask]} receive?', f'₱{ans:,}',
          [f'₱{p * unit:,}' for i, p in enumerate(parts) if i != ask] + [f'₱{total // 3:,}', f'₱{ans + unit:,}'],
          f'Total parts = {sum(parts)}; one part = ₱{total:,} ÷ {sum(parts)} = ₱{unit:,}. {names[ask]} gets {parts[ask]} parts = ₱{ans:,}.')


def calendar(b):
    r = b.rng
    start, n = r.randrange(7), r.randint(10, 400)
    ans = DAYS[(start + n) % 7]
    b.add(WP, 'moderate', f'If today is {DAYS[start]}, what day of the week will it be {n} days from today?', ans,
          [d for d in DAYS if d != ans][:6],
          f'{n} ÷ 7 leaves a remainder of {n % 7}. Count {n % 7} day{"s" if n % 7 != 1 else ""} forward from {DAYS[start]}: {ans}.')


def clock(b):
    r = b.rng
    h, m = r.randint(6, 11), r.choice(range(0, 60, 5))
    dh, dm = r.randint(1, 6), r.choice(range(5, 60, 5))
    start = h * 60 + m
    end = start + dh * 60 + dm
    show = lambda t: f'{((t // 60) - 1) % 12 + 1}:{t % 60:02d} {"AM" if (t // 60) % 24 < 12 else "PM"}'
    b.add(WP, 'easy', f'A seminar starts at {show(start)} and lasts {dh} hour{"s" if dh > 1 else ""} and {dm} minutes. What time does it end?', show(end),
          [show(end + 60), show(end - 60), show(end + 10), show(end - dm)],
          f'Add {dh} hour{"s" if dh > 1 else ""} to {show(start)} to get {show(start + dh * 60)}, then add {dm} minutes: {show(end)}.')


def number_problem(b):
    r = b.rng
    k, x, c = r.randint(2, 9), r.randint(3, 60), r.randint(1, 40)
    total = k * x + c
    b.add(WP, 'easy', f'{k} times a number, increased by {c}, equals {total}. What is the number?', fmt(x),
          nums(b, x, [F(total + c, k) if (total + c) % k == 0 else x + 2, total - c, F(total, k) if total % k == 0 else x + 1]),
          f'Write {k}x + {c} = {total}. Then {k}x = {total - c} and x = {x}.')


def commission(b):
    r = b.rng
    sales, rate = r.randint(10, 500) * 1000, r.choice([2, 3, 4, 5, 6, 7.5, 8, 10, 12])
    rate = F(str(rate))
    c = sales * rate / 100
    b.add(WP, 'easy', f'An agent earns a {fmt(rate)}% commission on sales of ₱{sales:,}. How much is the commission?', peso(c),
          [peso(x) for x in [sales * rate / 10, sales * rate / 1000, c + 1000, sales - c]],
          f'Commission = {fmt(rate)}% × ₱{sales:,} = {fmt(rate / 100)} × ₱{sales:,} = {peso(c)}.')


def budget(b):
    r = b.rng
    salary = r.randint(10, 80) * 1000
    p1, p2 = r.choice([20, 25, 30, 35]), r.choice([10, 15, 20, 25])
    left = salary * F(100 - p1 - p2, 100)
    b.add(WP, 'moderate', f'{r.choice(NAMES)} earns ₱{salary:,} a month and spends {p1}% on rent and {p2}% on food. How much is left?', peso(left),
          [peso(x) for x in [salary * F(p1 + p2, 100), salary - p1 - p2, left + salary * F(5, 100), left - salary * F(5, 100)]],
          f'Rent and food take {p1 + p2}% of the salary, so {100 - p1 - p2}% remains: {fmt(F(100 - p1 - p2, 100))} × ₱{salary:,} = {peso(left)}.')


def workers(b):
    r = b.rng
    w1, d1 = r.randint(2, 20), r.randint(2, 30)
    total = w1 * d1
    w2 = r.choice([x for x in range(2, 41) if total % x == 0 and x != w1] or [w1])
    if w2 == w1:
        return
    d2 = total // w2
    b.add(WP, 'difficult', f'{w1} workers can finish a project in {d1} days. At the same rate, how many days will {w2} workers need?', fmt(d2),
          nums(b, d2, [d1 * w2 // w1 if (d1 * w2) % w1 == 0 else d2 + 2, d1 + w1 - w2 if d1 + w1 - w2 > 0 else d2 + 3]),
          f'The job needs {w1} × {d1} = {total} worker-days. {total} ÷ {w2} workers = {d2} days.')


def convert_units(b):
    r = b.rng
    kind = r.choice(['min', 'cm', 'g', 'sec'])
    if kind == 'min':
        h = F(r.randint(2, 40), 4)
        b.add(WP, 'easy', f'How many minutes are there in {frac(h)} hours?', fmt(h * 60),
              nums(b, h * 60, [h * 100, h * 30]), f'Multiply hours by 60: {frac(h)} × 60 = {fmt(h * 60)} minutes.')
    elif kind == 'cm':
        m = F(r.randint(11, 999), 100)
        b.add(WP, 'easy', f'How many centimeters are there in {fmt(m)} meters?', fmt(m * 100),
              [fmt(m * 10), fmt(m * 1000), fmt(m * 100 + 10), fmt(m * 100 - 1)], f'1 meter = 100 centimeters, so {fmt(m)} × 100 = {fmt(m * 100)} cm.')
    elif kind == 'g':
        kg = F(r.randint(5, 999), 100)
        b.add(WP, 'easy', f'How many grams are there in {fmt(kg)} kilograms?', fmt(kg * 1000),
              [fmt(kg * 100), fmt(kg * 10), fmt(kg * 1000 + 100), fmt(kg * 10000)], f'1 kilogram = 1,000 grams, so {fmt(kg)} × 1,000 = {fmt(kg * 1000)} g.')
    else:
        mnt = r.randint(2, 90)
        b.add(WP, 'easy', f'How many seconds are there in {mnt} minutes?', fmt(mnt * 60),
              nums(b, mnt * 60, [mnt * 100, mnt * 30]), f'Multiply minutes by 60: {mnt} × 60 = {mnt * 60:,} seconds.')


def build(bank):
    bank.fill(BO, 900, [order_ops, order_ops2, integers, decimals_add, decimals_mul, decimals_div, powers, lcm, gcd,
                        linear, linear2, remainder, rounding, place_value, squares_diff, average, exponents, missing_factor, divisible])
    bank.fill(FP, 850, [frac_add, frac_sub, frac_mul, frac_div, mixed, frac_of, pct_of, what_pct, pct_whole, pct_change,
                        discount, successive, convert, largest, ratio_split, interest, vat, proportion])
    bank.fill(WP, 850, [work, speed, round_trip, ages, consecutive, bills, profit, wages, unit_price, rectangle, inheritance,
                        calendar, clock, number_problem, commission, budget, workers, convert_units])
