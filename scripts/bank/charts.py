"""Chart questions for Data Interpretation: bar, line and pie charts and tables, drawn by src/figures.php.

Every value in a bar or line chart lies on a grid line, so it can be read exactly. Answers are computed from the data.
tests/chart_bank_test.php works every answer out again from the chart data and the question text.
"""
from fractions import Fraction as F

from logic3d import add

TOPIC = 'Data Interpretation'
MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']
# (title of one group, what is counted, title of two groups, their names)
OFFICES, TEAMS, BRANCHES = ('Office A', 'Office B'), ('Team A', 'Team B'), ('Branch A', 'Branch B')
COUNTS = [('Visitors at a provincial museum', 'visitors', 'Visitors at two museum branches', BRANCHES), ('Applications received by a city hall', 'applications', 'Applications received by two offices', OFFICES),
          ('Books borrowed from a public library', 'books', 'Books borrowed at two library branches', BRANCHES), ('Patients seen at a health center', 'patients', 'Patients seen at two clinic branches', BRANCHES),
          ('Permits issued by a municipal office', 'permits', 'Permits issued by two offices', OFFICES), ('Trees planted by volunteers', 'trees', 'Trees planted by two teams', TEAMS),
          ('Certificates printed by a records office', 'certificates', 'Certificates printed by two offices', OFFICES), ('Calls answered by a help desk', 'calls', 'Calls answered by two teams', TEAMS),
          ('Meals served by a school canteen', 'meals', 'Meals served by two canteen branches', BRANCHES)]
PLACES = {'office': ['Records', 'Treasury', 'Permits', 'Welfare', 'Health', 'Budget'], 'province': ['Bataan', 'Cavite', 'Laguna', 'Quezon', 'Rizal', 'Tarlac'],
          'city': ['Baguio', 'Cebu', 'Davao', 'Iloilo', 'Manila', 'Naga']}
PIES = [('Monthly budget of a family', '₱', ['Food', 'Rent', 'School', 'Travel', 'Savings'], [20000, 24000, 30000, 36000, 40000]),
        ('Yearly budget of a small office', '₱', ['Salaries', 'Supplies', 'Repairs', 'Training', 'Travel'], [400000, 500000, 600000, 800000]),
        ('Budget of a town fiesta', '₱', ['Food', 'Stage', 'Prizes', 'Music', 'Safety'], [60000, 80000, 100000, 120000]),
        ('How employees go to work', ' employees', ['Jeepney', 'Bus', 'Train', 'Walk', 'Car'], [200, 400, 600, 800]),
        ('Favorite sport of students', ' students', ['Basketball', 'Volleyball', 'Badminton', 'Chess', 'Swimming'], [200, 300, 500, 900]),
        ('Waste collected in a barangay', ' kilograms', ['Food', 'Paper', 'Plastic', 'Glass', 'Metal'], [400, 600, 1000, 1200])]


def three(r, answer, tempting, step, show, top=None):
    """Three wrong numbers as text: likely mistakes first, then values one to three steps away."""
    pool = [n for n in dict.fromkeys(tempting) if n > 0 and n != answer and F(n).denominator == 1][:2]
    near = [n for n in (answer + k * step for k in (-3, -2, -1, 1, 2, 3)) if n > 0 and n != answer and n not in pool and (top is None or n <= top)]
    r.shuffle(near)
    return [show(int(n)) for n in (pool + near)[:3]]


NUM = '{:,}'.format
PCT = '{}%'.format


def axis(r, series, n):
    """Values on grid lines: [grid step, top of the axis, one list of values per series]."""
    g = r.choice([5, 10, 20, 25, 50, 100, 200])
    lines = r.choice([5, 6, 8])
    values = [[g * r.randint(1, lines) for _ in range(n)] for _ in range(series)]
    return g, g * lines, values


def groups(r, time_only=False):
    """(unit, units, in/on, names)"""
    kind = r.choice(['month', 'day'] if time_only else ['month', 'day', 'office', 'province', 'city'])
    if kind == 'month':
        n = r.choice([5, 6])
        first = r.randint(0, 12 - n)
        return 'month', 'months', 'in', MONTHS[first:first + n]
    if kind == 'day':
        return 'day', 'days', 'on', DAYS
    return kind, {'office': 'offices', 'province': 'provinces', 'city': 'cities'}[kind], 'at', r.sample(PLACES[kind], 5)


def one_series(b, kind):
    r = b.rng
    title, noun, *_ = r.choice(COUNTS)
    unit, units, _, names = groups(r, kind == 'line')
    time = unit in ('month', 'day')
    if not time:
        title = {'office': 'Requests handled by each office', 'province': 'Scholars from each province', 'city': 'Volunteers from each city'}[unit]
        noun = title.split()[0].lower()
    g, top, [v] = axis(r, 1, len(names))
    at = dict(zip(names, v))
    q = dict(t=kind, c=f'{title}, by {unit}' if time else title, x=[n[:3] if time else n for n in names], s=[['', v]], m=top, g=g)
    read = 'Read the chart: ' + ', '.join(f'{n} {x:,}' for n, x in at.items()) + '. '
    a, z = r.sample(names, 2)
    total = sum(v)
    ask = r.choice(['best', 'more', 'total', 'average', 'percent', 'ratio', 'count', 'jump', 'jump'])
    if ask == 'best':
        most = r.random() < 0.5
        x = (max if most else min)(v)
        if v.count(x) > 1:
            return
        name = names[v.index(x)]
        return add(b, TOPIC, 'easy', f'Which {unit} had the {"most" if most else "fewest"} {noun}?', name, r.sample([n for n in names if n != name], 3),
                   f'{read}The {"highest" if most else "lowest"} point is {name} with {x:,} {noun}.', q)
    if ask == 'more' and at[a] > at[z]:
        d = at[a] - at[z]
        return add(b, TOPIC, 'easy', f'How many more {noun} did {a} have than {z}?', NUM(d), three(r, d, [at[a], at[a] + at[z]], g, NUM),
                   f'{a} had {at[a]:,} and {z} had {at[z]:,}. {at[a]:,} − {at[z]:,} = {d:,}.', q)
    if ask == 'total':
        return add(b, TOPIC, 'moderate', f'What is the total number of {noun} for the {len(v)} {units}?', NUM(total), three(r, total, [total - v[-1]], g, NUM),
                   f'{read}Add them: {" + ".join(map(NUM, v))} = {total:,}.', q)
    if ask == 'average' and total % len(v) == 0:
        m = total // len(v)
        return add(b, TOPIC, 'moderate', f'What is the average number of {noun} per {unit}?', NUM(m), three(r, m, [sorted(v)[len(v) // 2], F(total, len(v) - 1)], max(1, g // 5), NUM),
                   f'{read}The total is {total:,}. Divide by {len(v)} {units}: {total:,} ÷ {len(v)} = {m:,}.', q)
    if ask == 'percent' and time and at[a] != at[z] and names.index(a) < names.index(z):
        d = abs(at[z] - at[a])
        p = F(100 * d, at[a])
        if p.denominator != 1 or p > 200:
            return
        up = at[z] > at[a]
        return add(b, TOPIC, 'difficult', f'By what percent did the number of {noun} {"increase" if up else "decrease"} from {a} to {z}?', PCT(p), three(r, int(p), [F(100 * d, at[z]), 100 - p], 5, PCT, None if up else 100),
                   f'{a} had {at[a]:,} and {z} had {at[z]:,}. The change is {d:,}. Divide by the starting number: {d:,} ÷ {at[a]:,} = {p}%.', q)
    if ask == 'ratio' and at[a] != at[z]:
        t = F(at[a], at[z])
        say = lambda x: f'{x.numerator}:{x.denominator}'
        wrong = [x for x in dict.fromkeys([1 / t, F(at[a], at[a] + at[z]), t + 1, F(t.numerator + 1, t.denominator), F(t.numerator, t.denominator + 1)]) if x != t]
        return add(b, TOPIC, 'moderate', f'What is the ratio of the {noun} of {a} to the {noun} of {z}?', say(t), [say(x) for x in wrong[:3]],
                   f'{a} had {at[a]:,} and {z} had {at[z]:,}. Divide both by {at[a] // t.numerator:,}: {say(t)}. Keep the same order as in the question.', q)
    if ask == 'count':
        line = g * r.randint(2, top // g - 2)
        n = sum(x > line for x in v)
        if 0 < n < len(v):
            return add(b, TOPIC, 'easy', f'How many {units} had more than {line:,} {noun}?', n, three(r, n, [sum(x >= line for x in v), len(v) - n], 1, str, len(v)),
                       f'{read}Count only the values above {line:,}: ' + ', '.join(f'{k}' for k, x in at.items() if x > line) + f'. That is {n}.', q)
    if ask == 'jump' and time:
        up = r.random() < 0.6
        change = [(y - x) * (1 if up else -1) for x, y in zip(v, v[1:])]
        if max(change) <= 0 or change.count(max(change)) > 1:
            return
        pairs = [f'{x} to {y}' for x, y in zip(names, names[1:])]
        k = change.index(max(change))
        return add(b, TOPIC, 'moderate', f'Between which two {units} in a row did the number of {noun} {"rise" if up else "fall"} the most?', pairs[k], r.sample([p for i, p in enumerate(pairs) if i != k], 3),
                   f'{read}From {pairs[k]} the number changed by {change[k]:,}. No other step {"up" if up else "down"} is that large.', q)


def two_series(b, kind):
    r = b.rng
    _, noun, title, (first, second) = r.choice(COUNTS)
    unit, units, prep, names = groups(r, True)
    g, top, [v, w] = axis(r, 2, len(names))
    if v == w:
        return
    q = dict(t=kind, c=f'{title}, by {unit}', x=[n[:3] for n in names], s=[[first, v], [second, w]], m=top, g=g)
    if kind == 'line' and any(x == y for x, y in zip(v, w)):   # two dots on one spot would hide each other
        return
    rows = list(zip(names, v, w))
    name, x, y = r.choice(rows)
    ask = r.choice(['gap', 'both', 'total', 'count', 'percent'])
    if ask == 'gap':
        gaps = [abs(i - j) for i, j in zip(v, w)]
        if gaps.count(max(gaps)) > 1:
            return
        k = gaps.index(max(gaps))
        return add(b, TOPIC, 'moderate', f'Which {unit} had the largest difference between {first} and {second}?', names[k], r.sample([n for n in names if n != names[k]], 3),
                   'Find the difference for each ' + unit + ': ' + ', '.join(f'{n} {d:,}' for n, d in zip(names, gaps)) + f'. The largest is {names[k]}.', q)
    if ask == 'both':
        return add(b, TOPIC, 'easy', f'How many {noun} did {first} and {second} have together {prep} {name}?', NUM(x + y), three(r, x + y, [max(x, y), abs(x - y)], g, NUM),
                   f'{name}: {first} had {x:,} and {second} had {y:,}. {x:,} + {y:,} = {x + y:,}.', q)
    if ask == 'total':
        who, u, other = r.choice([(first, v, w), (second, w, v)])
        return add(b, TOPIC, 'moderate', f'What is the total number of {noun} of {who} for the {len(u)} {units}?', NUM(sum(u)), three(r, sum(u), [sum(other)], g, NUM),
                   f'Use only the {who} color: {" + ".join(map(NUM, u))} = {sum(u):,}.', q)
    if ask == 'count':
        n = sum(i > j for i, j in zip(v, w))
        if 0 < n < len(v):
            return add(b, TOPIC, 'easy', f'{prep.capitalize()} how many {units} did {first} have more {noun} than {second}?', n, three(r, n, [len(v) - n, sum(i >= j for i, j in zip(v, w))], 1, str, len(v)),
                       f'{first} is higher {prep} ' + ', '.join(m for m, i, j in rows if i > j) + f'. That is {n}.', q)
    if ask == 'percent':
        p = F(100 * x, x + y)
        if p.denominator == 1 and x != y:
            return add(b, TOPIC, 'difficult', f'What percent of all {noun} {prep} {name} came from {first}?', PCT(p), three(r, int(p), [100 - p, F(100 * x, y)], 5, PCT, 95),
                       f'{name}: {first} had {x:,} and {second} had {y:,}, so the total is {x + y:,}. {x:,} ÷ {x + y:,} = {p}%.', q)


def pie(b):
    r = b.rng
    title, unit, names, wholes = r.choice(PIES)
    names = r.sample(names, r.choice([4, 5]))
    cuts = sorted(r.sample(range(1, 20), len(names) - 1))
    v = [5 * (j - i) for i, j in zip([0, *cuts], [*cuts, 20])]
    if min(v) < 10:   # a thinner slice has no room for its label
        return
    at = dict(zip(names, v))
    whole = r.choice(wholes)
    money = (lambda n: f'₱{n:,}') if unit == '₱' else (lambda n: f'{n:,}{unit}')
    q = dict(t='pie', c=title, x=names, v=v)
    a, z = r.sample(names, 2)
    ask = r.choice(['share', 'share', 'larger', 'both', 'whole', 'angle'])
    part = whole * at[a] // 100
    step = whole // 20
    if ask == 'share':
        return add(b, TOPIC, 'easy', f'The whole circle is {money(whole)}. How much is the share of {a}?', money(part), three(r, part, [whole - part], step, money),
                   f'{a} is {at[a]}% of the circle. {at[a]}% of {money(whole)} = {at[a] / 100:g} × {whole:,} = {money(part)}.', q)
    if ask == 'larger' and at[a] > at[z]:
        d = whole * (at[a] - at[z]) // 100
        return add(b, TOPIC, 'moderate', f'The whole circle is {money(whole)}. How much larger is the share of {a} than the share of {z}?', money(d), three(r, d, [part, part + whole * at[z] // 100], step, money),
                   f'{a} is {at[a]}% and {z} is {at[z]}%. The difference is {at[a] - at[z]}%. {at[a] - at[z]}% of {money(whole)} = {money(d)}.', q)
    if ask == 'both':
        p = at[a] + at[z]
        return add(b, TOPIC, 'easy', f'What percent of the whole do {a} and {z} take together?', PCT(p), three(r, p, [100 - p], 5, PCT, 100), f'{a} is {at[a]}% and {z} is {at[z]}%. {at[a]} + {at[z]} = {p}%.', q)
    if ask == 'whole':
        return add(b, TOPIC, 'difficult', f'The share of {a} is {money(part)}. How much is the whole circle?', money(whole), three(r, whole, [whole - part, whole + part], step * 2, money),
                   f'{a} is {at[a]}% of the circle. Divide the share by its percent: {part:,} ÷ {at[a] / 100:g} = {money(whole)}.', q)
    if ask == 'angle':
        d = at[a] * 36 // 10
        return add(b, TOPIC, 'moderate', f'How many degrees is the angle of the {a} slice?', f'{d}°', three(r, d, [at[a], 180 - d], 18, '{}°'.format, 340),
                   f'The full circle is 360°. {a} is {at[a]}%, and {at[a]}% of 360° = {at[a] / 100:g} × 360 = {d}°.', q)


def table(b):
    r = b.rng
    noun = r.choice(COUNTS)[1]
    n = r.choice([3, 4])
    if r.random() < 0.7:
        first = r.randint(0, 12 - n)
        unit, prep, cols = 'month', 'in', MONTHS[first:first + n]
    else:
        unit, prep, cols = 'day', 'on', DAYS[:n]
    unit2, places = r.choice([('branch', [f'Branch {c}' for c in 'ABCD']), ('team', [f'Team {c}' for c in 'ABCD']), ('office', [f'Office {c}' for c in 'ABCD'])])
    rows = [[r.randint(4, 40) * 5 for _ in cols] for _ in places]
    by_row = [sum(x) for x in rows]
    by_col = [sum(x) for x in zip(*rows)]
    total = sum(by_row)
    q = dict(t='table', c=f'Number of {noun} by {unit2} and {unit}', h=[unit2.capitalize(), *(c[:3] for c in cols)], r=[[p, *x] for p, x in zip(places, rows)])
    i, k = r.randrange(4), r.randrange(n)
    ask = r.choice(['row', 'column', 'average', 'change', 'percent', 'lowest'])
    if ask in ('row', 'lowest'):
        names, sums, what = (places, by_row, unit2) if ask == 'row' or n < 4 else (cols, by_col, unit)
        x = (max if ask == 'row' else min)(sums)
        if sums.count(x) > 1:
            return
        name = names[sums.index(x)]
        return add(b, TOPIC, 'moderate', f'Which {what} had the {"highest" if ask == "row" else "lowest"} total?', name, [m for m in names if m != name],
                   f'Add the numbers of each {what}: ' + ', '.join(f'{m} {s:,}' for m, s in zip(names, sums)) + f'. The {"highest" if ask == "row" else "lowest"} is {name}.', q)
    if ask == 'column':
        x = [row[k] for row in rows]
        return add(b, TOPIC, 'easy', f'What is the total number of {noun} {prep} {cols[k]}?', NUM(by_col[k]), three(r, by_col[k], [by_row[k], by_col[k] - x[-1]], 10, NUM),
                   f'Add the {cols[k]} column: {" + ".join(map(NUM, x))} = {by_col[k]:,}.', q)
    if ask == 'average' and by_row[i] % n == 0:
        m = by_row[i] // n
        return add(b, TOPIC, 'moderate', f'What is the average number of {noun} per {unit} for {places[i]}?', NUM(m), three(r, m, [F(by_col[0], 4)], 5, NUM),
                   f'{places[i]}: {" + ".join(map(NUM, rows[i]))} = {by_row[i]:,}. Divide by {n}: {by_row[i]:,} ÷ {n} = {m:,}.', q)
    if ask == 'change' and by_col[0] != by_col[-1]:
        d = abs(by_col[-1] - by_col[0])
        return add(b, TOPIC, 'moderate', f'By how much did the total number of {noun} {"rise" if by_col[-1] > by_col[0] else "fall"} from {cols[0]} to {cols[-1]}?', NUM(d), three(r, d, [abs(rows[0][-1] - rows[0][0])], 10, NUM),
                   f'Total for {cols[0]}: {by_col[0]:,}. Total for {cols[-1]}: {by_col[-1]:,}. The difference is {d:,}.', q)
    if ask == 'percent':
        p = F(100 * by_row[i], total)
        if p.denominator == 1:
            return add(b, TOPIC, 'difficult', f'What percent of all {noun} in the table came from {places[i]}?', PCT(p), three(r, int(p), [100 - p], 5, PCT, 95),
                       f'{places[i]} had {by_row[i]:,} and the whole table has {total:,}. {by_row[i]:,} ÷ {total:,} = {p}%.', q)


def build(bank):
    makers = [lambda b: one_series(b, 'bar'), lambda b: two_series(b, 'bar'), lambda b: one_series(b, 'line'), lambda b: two_series(b, 'line'), pie, table]
    for n, maker in enumerate(makers, 1):   # 40 of each
        bank.fill(TOPIC, 40 * n, [maker])
