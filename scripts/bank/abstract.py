"""Abstract Reasoning: flat picture questions about patterns, from easy to difficult.

The formats and rules follow published guides to abstract reasoning tests: series, 3 x 3 matrices, analogies, odd one out, shape groups,
sets A and B, moving shapes, turns and mirrors, overlays, and pattern completion. Easy items change one thing, moderate items change two,
and difficult items change three or use a rule that itself changes. Wrong choices usually break only one part of the rule.
Every item is generated here and its answer is computed; nothing is copied from a reviewer or a past examination.
The picture data is drawn by src/figures.php. tests/logic_bank_test.php solves every item again with separate code.
"""
from common import add

SERIES, MOVING, GROUP, SETS, ODD, MATRIX, ANALOGY, TURN, OVERLAY, COMPLETE = (
    'Figure Series', 'Moving Shapes', 'Shape Groups', 'Set A and Set B', 'Odd One Out', 'Matrix Patterns', 'Figure Analogy',
    'Turns and Mirrors', 'Figure Overlay', 'Pattern Completion')
LEVELS = ('easy', 'moderate', 'difficult')
ROUNDS = (20, 80)   # items for each kind and level; a second round keeps the first 600 questions the same

# Degrees after which a shape looks the same again.
PERIOD = dict(circle=1, square=90, triangle=120, diamond=180, pentagon=72, hexagon=60, star=72, plus=90, arrow=360, half=360, drop=360, flag=360, ell=360)
NAME = dict(half='half circle', ell='L shape', plus='plus sign')
SIDES = dict(triangle=3, square=4, diamond=4, pentagon=5, hexagon=6)
PLAIN = ['circle', 'square', 'triangle', 'diamond', 'star', 'plus']
POINTING = ['arrow', 'half', 'drop', 'flag', 'ell']
FILL = dict(w='white', g='gray', k='black')
RING = [(14, 14), (50, 14), (86, 14), (86, 50), (86, 86), (50, 86), (14, 86), (14, 50)]   # clockwise from the top left corner


def name(shape):
    return NAME.get(shape, shape)


def many(n, shape):
    return f'{n} {name(shape)}' + ('' if n == 1 else 's')


def join(parts):
    parts = list(parts)
    return parts[0] if len(parts) == 1 else ', '.join(parts[:-1]) + (',' if len(parts) > 2 else '') + ' and ' + parts[-1]


def box(shapes=(), lines=(), **more):
    out = dict(t='box', s=[list(s) for s in shapes])
    if lines:
        out['l'] = [list(l) for l in sorted(lines)]
    return {**out, **more}


def cells(items, cols, **more):
    return dict(t='cells', n=cols, i=items, **more)


def look(p):
    """Two pictures with the same look() cannot be told apart."""
    if p['t'] == 'tile':
        return tuple(p['c'])
    return (tuple(sorted((s[0], s[1], s[2], s[3], s[4] % PERIOD[s[0]], s[5]) for s in p['s'])), tuple(map(tuple, p.get('l', ()))))


def put(b, topic, level, stem, key, wrong, explain, q=None):
    """Adds the item when there are three wrong pictures that look different from the answer and from each other."""
    seen, picked = {look(key)}, []
    for w in wrong:
        if look(w) not in seen and len(picked) < 3:
            seen.add(look(w))
            picked.append(w)
    return len(picked) == 3 and add(b, topic, level, stem, key, picked, explain, q)


def fill(b, topic, level, makers, share):
    """Takes the makers in turn until the level has its share of items."""
    target, k = b.count(topic) + share, 0
    while b.count(topic) < target:
        makers[k % len(makers)](b, level)
        k += 1
        if k > 50000:
            raise RuntimeError(f'{topic} {level}: only {b.count(topic)} items')


def nearby(r, values, options):
    """States that differ from the answer in one track first, then in two. options: track -> other values, most tempting first."""
    one = [{**values, t: v} for t, alts in options.items() for v in alts[:3]]
    two = [{**values, t: options[t][0], u: options[u][0]} for t in options for u in options if t < u]
    r.shuffle(one)
    if len(options) == 1:
        return one
    # One wrong part each for two tracks, then both wrong: the answer cannot be found by counting what the choices share.
    a, c = r.sample(list(options), 2)
    x, y = r.choice(options[a][:2]), r.choice(options[c][:2])
    return [{**values, a: x}, {**values, c: y}, {**values, a: x, c: y}] + one + two


# ---------- Figure Series ----------

def turns(r, shape, mode):
    start = 45 * r.randrange(8)
    if mode == 'grow':
        way = r.choice((1, -1))
        steps = [45 * way * k for k in (1, 2, 3, 4)]
        say = f'The {name(shape)} turns {"clockwise" if way > 0 else "counterclockwise"} by 45°, then 90°, then 135°, so the next turn is 180°.'
    elif mode == 'zig':
        way = r.choice((1, -1))
        steps = [90 * way, -45 * way] * 2
        say = f'The {name(shape)} turns 90° {"clockwise" if way > 0 else "counterclockwise"}, then 45° back, again and again.'
    else:
        step = r.choice((45, -45, 90, -90) if mode == 'easy' else (45, -45, 90, -90, 135, -135))
        steps = [step] * 4
        say = f'The {name(shape)} turns {abs(step)}° {"clockwise" if step > 0 else "counterclockwise"} each time.'
    out = [start]
    for s in steps:
        out.append((out[-1] + s) % 360)
    return out, say


def series_box(v):
    count = v.get('count')
    y = 40 if count else 50
    size = 26 if count or 'dot' not in v else 21
    shapes = [[v['shape'], 50, y, size, v.get('turn', 0), v['fill']]]
    if count:
        shapes += [['circle', 50 + round(18 * (i - (count - 1) / 2)), 86, 6, 0, 'k'] for i in range(count)]
    if 'dot' in v:
        shapes.append(['circle', *RING[v['dot']], 8, 0, 'k'])
    if 'mark' in v:
        shapes.append(['square', *RING[v['mark']], 8, 0, 'w'])
    return box(shapes)


SERIES_MIX = {
    'easy': [('turn',), ('dot',), ('count',), ('shape',), ('fill',)],
    'moderate': [('turn', 'dot'), ('turn', 'fill'), ('turn', 'count'), ('shape', 'dot'), ('fill', 'dot'), ('shape', 'count'), ('shape', 'fill')],
    'difficult': [('turn', 'dot', 'fill'), ('grow', 'dot'), ('zig', 'fill', 'dot'), ('shape', 'dot', 'mark'), ('turn', 'zigcount'), ('shape', 'fill', 'dot'), ('grow', 'fill'), ('zig', 'count')],
}


def series(b, level):
    r = b.rng
    tracks = r.choice(SERIES_MIX[level])
    turning = {'turn', 'grow', 'zig'} & set(tracks)
    shape = r.choice(POINTING if turning else PLAIN)
    v = dict(shape=[shape] * 5, fill=[r.choice('wgk')] * 5)
    say, options = [], {}
    if turning:
        mode = turning.pop()
        v['turn'], text = turns(r, shape, level if mode == 'turn' else mode)
        say.append(text)
        t = v['turn'][4]
        options['turn'] = [(t + d) % 360 for d in r.sample((45, -45, 90, -90, 180), 5)]
    if 'shape' in tracks:
        kinds = r.sample(PLAIN, 3 if level != 'easy' or r.random() < 0.6 else 2)
        v['shape'] = [kinds[i % len(kinds)] for i in range(5)]
        say.append(f'The shapes repeat in the order {join(name(k) for k in kinds)}.')
        others = [k for k in kinds if k != v['shape'][4]] + [k for k in PLAIN if k not in kinds]
        options['shape'] = others[:3]
    if 'fill' in tracks:
        order = r.sample('wgk', 3) if level != 'moderate' or 'shape' not in tracks else r.sample('wgk', 2)
        v['fill'] = [order[i % len(order)] for i in range(5)]
        say.append(f'The color repeats in the order {join(FILL[f] for f in order)}.')
        options['fill'] = r.sample([f for f in 'wgk' if f != v['fill'][4]], 2)
    for track, what in (('dot', 'black dot'), ('mark', 'white square')):
        if track in tracks:
            step = r.choice((1, -1, 2, -2) if level != 'difficult' else (1, -1, 2, -2, 3, -3))
            start = r.randrange(8)
            v[track] = [(start + step * i) % 8 for i in range(5)]
            say.append(f'The {what} moves {abs(step)} place{"s" if abs(step) > 1 else ""} {"clockwise" if step > 0 else "counterclockwise"} along the edge each time.')
            options[track] = [(v[track][4] + d) % 8 for d in r.sample((1, -1, 2, -2), 4)]
    if 'mark' in v and any(a == c for a, c in zip(v['dot'], v['mark'])):
        return
    if 'count' in tracks or 'zigcount' in tracks:
        if 'zigcount' in tracks:
            v['count'], text = r.choice((([1, 3, 2, 4, 3], 'up by 2, then down by 1'), ([4, 2, 3, 1, 2], 'down by 2, then up by 1'), ([2, 4, 3, 5, 4], 'up by 2, then down by 1'), ([5, 3, 4, 2, 3], 'down by 2, then up by 1')))
        else:
            v['count'], text = r.choice((([1, 2, 3, 4, 5], 'up by 1'), ([5, 4, 3, 2, 1], 'down by 1')))
        say.append(f'The number of dots goes {text}.')
        n = v['count'][4]
        options['count'] = [c for c in r.sample((n - 1, n + 1, n - 2, n + 2), 4) if 1 <= c <= 5]
    if level == 'easy' and not {'fill', 'shape'} & set(tracks) and r.random() < 0.5:
        v['fill'] = ['w'] * 5
    # In some moderate items an inner box is missing. That is fair only when every change is a steady step.
    gap = r.choice((2, 3)) if level == 'moderate' and set(tracks) <= {'turn', 'dot', 'count'} and r.random() < 0.5 else 4
    at = lambda i: {k: values[i] for k, values in v.items()}
    if gap != 4:
        for track in options:
            shift = {'turn': 360, 'dot': 8, 'count': 99}[track]
            options[track] = [x for x in ((o - v[track][4] + v[track][gap]) % shift for o in options[track]) if track != 'count' or 1 <= x <= 5]
    states = [s for s in nearby(r, at(gap), options) if 'mark' not in s or s['mark'] != s['dot']]
    frames = [None if i == gap else series_box(at(i)) for i in range(5)]
    put(b, SERIES, level, 'Which figure comes next in the series?' if gap == 4 else 'Which figure belongs in the box with the question mark?',
        series_box(at(gap)), [series_box(s) for s in states], ' '.join(say) + ' Figure {L} is the only one that fits.', cells(frames, 5))


# ---------- Moving Shapes ----------

def path(n):
    """Squares along the edge of an n x n board, clockwise from the top left corner."""
    last = n - 1
    return [(x, 0) for x in range(last)] + [(last, y) for y in range(last)] + [(x, last) for x in range(last, 0, -1)] + [(0, y) for y in range(last, 0, -1)]


def moving(b, level):
    r = b.rng
    n = 4 if level == 'difficult' else 3
    way = path(n)
    size = len(way)
    movers = {'easy': 1, 'moderate': 2, 'difficult': 3}[level]
    kinds = r.sample([(s, f) for s in PLAIN for f in 'wk'], movers)
    if len({s for s, _ in kinds}) < movers:
        return
    steps = [r.choice((1, -1, 2, -2, 3, -3)) for _ in kinds]
    if movers > 1 and len(set(steps)) < movers:
        return
    starts = r.sample(range(size), movers)
    spots = [[(p + s * t) % size for p, s in zip(starts, steps)] for t in range(5)]
    if any(len(set(row)) < movers for row in spots):
        return
    cell = 100 / n

    def board(places):
        return box([[s, round((way[p][0] + 0.5) * cell, 1), round((way[p][1] + 0.5) * cell, 1), round(cell * 0.31, 1), 0, f] for (s, f), p in zip(kinds, places)], g=n)
    wrong = []
    for _ in range(40):
        places = list(spots[4])
        for k in r.sample(range(movers), r.choice((1, min(2, movers)))):
            places[k] = (places[k] + r.choice((1, -1, 2, -2))) % size
        if len(set(places)) == movers:
            wrong.append(board(places))
    say = ' '.join(f'The {FILL[f]} {name(s)} moves {abs(d)} square{"s" if abs(d) > 1 else ""} {"clockwise" if d > 0 else "counterclockwise"} along the edge each time.' for (s, f), d in zip(kinds, steps))
    put(b, MOVING, level, 'The shapes move by a fixed rule. Which board comes next?', board(spots[4]), wrong, say + ' Figure {L} shows the next positions.',
        cells([board(row) for row in spots[:4]] + [None], 5))


# ---------- Shape Groups, Set A and Set B: scattered shapes, only the numbers matter ----------

def scatter(r, items):
    """Shapes at random places that do not touch. items: (shape, fill)."""
    slots = r.sample([(x, y) for x in (20, 50, 80) for y in (20, 50, 80)], len(items))
    return box([[s, x + r.randint(-4, 4), y + r.randint(-4, 4), 10, 0, f] for (s, f), (x, y) in zip(items, slots)])


def facts(items):
    """Everything a careful reader could count in one box."""
    out = {'total': len(items), 'even': len(items) % 2}
    for f in 'wk':
        out[f] = sum(1 for i in items if i[1] == f)
    out['k-w'] = out['k'] - out['w']
    out['more'] = (out['k'] > out['w']) - (out['k'] < out['w'])
    kinds = {s: sum(1 for i in items if i[0] == s) for s in PLAIN}
    for s in PLAIN:
        out[s] = kinds[s]
        out['has ' + s] = kinds[s] > 0
        out[s + ' colors'] = ''.join(sorted({i[1] for i in items if i[0] == s}))
        for f in 'wk':
            out[s + f] = items.count((s, f))
        for t in PLAIN:
            if s < t:
                out[f'{s}-{t}'] = kinds[s] - kinds[t]
            if s != t:
                out[f'{s}=2{t}'] = kinds[s] == 2 * kinds[t]
    return out


def shared(boxes):
    """The facts that are the same in every box."""
    all_facts = [facts(x) for x in boxes]
    return {k: v for k, v in all_facts[0].items() if all(f[k] == v for f in all_facts)}


def fits(items, rule):
    f = facts(items)
    return all(f[k] == v for k, v in rule.items())


def group(b, level):
    r = b.rng
    kinds = r.sample(PLAIN, 4)
    color = {k: r.choice('wk') for k in kinds}
    x, y, z, u = kinds
    fixed = lambda counts: [(k, color[k]) for k, c in counts.items() for _ in range(c)]
    mode = {'easy': 'fixed', 'moderate': r.choice(('fixed', 'fixed', 'total')), 'difficult': r.choice(('one more', 'double', 'balance'))}[level]
    if mode == 'fixed':
        used = kinds[:2 if level == 'easy' else 3]
        counts = dict(zip(used, r.choice(((3, 2), (2, 3), (4, 2), (1, 4), (3, 4), (2, 4)) if level == 'easy' else ((3, 2, 1), (2, 3, 2), (4, 1, 2), (2, 2, 3), (1, 3, 3), (3, 3, 2)))))
        make = lambda: fixed(counts)

        def spoil():
            c = dict(counts)
            k = r.choice(used)
            c[k] += r.choice((1, -1))
            if r.random() < 0.4:
                k = r.choice(used)
                c[k] += r.choice((1, -1))
            return None if min(c.values()) < 1 or c == counts else fixed(c)
        say = f'Every box has {join(many(c, k) for k, c in counts.items())}.'
    elif mode == 'total':
        n = r.choice((5, 6, 7))

        def make(n=n):
            return [(k, color[k]) for k in (r.choice(kinds) for _ in range(n))]
        spoil = lambda: make(n + r.choice((1, -1, 2)))
        say = f'The kinds change, but every box has exactly {n} shapes.'
    elif mode == 'balance':
        def make():
            n = r.randint(1, 4)
            return [(r.choice(kinds), f) for f in 'wk' * n]

        def spoil():
            w, k = r.sample(range(1, 5), 2)
            return [(r.choice(kinds), f) for f in 'w' * w + 'k' * k]
        say = 'The number of black shapes is the same as the number of white shapes in every box.'
    else:
        relate = (lambda n: n + 1) if mode == 'one more' else (lambda n: 2 * n)

        def make():
            n = r.randint(1, 3)
            return fixed({x: relate(n), y: n, z: r.randint(0, 2)})

        def spoil():
            a, c = r.randint(1, 5), r.randint(1, 3)
            return None if a == relate(c) else fixed({x: a, y: c, z: r.randint(0, 2)})
        say = f'Every box has {"one more " + name(x) + " than " + name(y) + "s" if mode == "one more" else "twice as many " + name(x) + "s as " + name(y) + "s"}. The number of {name(z)}s does not matter.'
    shown = [make() for _ in range(5)]
    if max(map(len, shown)) > 8:
        return
    rule = shared(shown)
    if mode != 'fixed' and len({tuple(sorted(s)) for s in shown}) < 5:
        return
    key = make()
    wrong = []
    for _ in range(60):
        w = spoil()
        if w and 2 <= len(w) <= 8 and not fits(w, rule) and sorted(w) not in [sorted(o) for o in wrong]:
            wrong.append(w)
    if len(key) > 8 or not fits(key, rule):
        return
    put(b, GROUP, level, 'All five boxes follow the same rule. Which choice follows it too?', scatter(r, key), [scatter(r, w) for w in wrong],
        say + ' Only figure {L} follows this rule. The places of the shapes do not matter.', cells([scatter(r, s) for s in shown], 5))


def sets(b, level):
    r = b.rng
    kinds = r.sample(PLAIN, 4)
    x, others = kinds[0], kinds[1:]
    free = lambda n, pool=kinds: [(r.choice(pool), r.choice('wk')) for _ in range(n)]
    colored = lambda w, k: [(r.choice(kinds), f) for f in 'w' * w + 'k' * k]
    mode = {'easy': ('total', 'kind'), 'moderate': ('black', 'number'), 'difficult': ('more', 'even', 'color')}[level]
    mode = r.choice(mode)
    if mode == 'total':
        n, m = r.sample((3, 4, 5, 6), 2)
        first, second = (lambda: free(n)), (lambda: free(m))
        text = f'Every box in Set A has {n} shapes. Every box in Set B has {m}.'
    elif mode == 'kind':
        y = others[0]
        first, second = (lambda: free(r.randint(2, 4), others[1:]) + free(1, [x])), (lambda: free(r.randint(2, 4), others[1:]) + free(1, [y]))
        text = f'Every box in Set A has a {name(x)}. Every box in Set B has a {name(y)}.'
    elif mode == 'black':
        n, m = r.sample((1, 2, 3, 4), 2)
        first, second = (lambda: colored(r.randint(1, 4), n)), (lambda: colored(r.randint(1, 4), m))
        text = f'Every box in Set A has {n} black shape{"s" if n > 1 else ""}. Every box in Set B has {m}.'
    elif mode == 'number':
        n, m = r.sample((1, 2, 3), 2)
        first, second = (lambda: free(n, [x]) + free(r.randint(1, 4), others)), (lambda: free(m, [x]) + free(r.randint(1, 4), others))
        text = f'Every box in Set A has {many(n, x)}. Every box in Set B has {m}.'
    elif mode == 'more':
        first, second = (lambda: colored(k := r.randint(1, 3), k + r.randint(1, 3))), (lambda: colored((k := r.randint(1, 3)) + r.randint(1, 3), k))
        text = 'Set A always has more black shapes than white shapes. Set B always has more white shapes than black shapes.'
    elif mode == 'even':
        first, second = (lambda: free(r.choice((2, 4, 6)))), (lambda: free(r.choice((3, 5, 7))))
        text = 'Every box in Set A has an even number of shapes. Every box in Set B has an odd number.'
    else:
        first, second = [(lambda f=f: [(x, f)] * r.randint(1, 2) + free(r.randint(2, 4), others)) for f in 'kw']
        text = f'In Set A every {name(x)} is black. In Set B every {name(x)} is white. The other shapes can have any color.'
    shown = [[make() for _ in range(3)] for make in (first, second)]
    if any(len(s) > 8 for row in shown for s in row) or any(len({tuple(sorted(s)) for s in row}) < 3 for row in shown):
        return
    want = r.randrange(2)
    rules = [shared(row) for row in shown]
    key, wrong = (first, second)[want](), [(first, second)[1 - want]() for _ in range(12)]
    # The answer has everything its set shares, and nothing else in the sets may point to a wrong choice.
    if len(key) > 8 or not fits(key, rules[want]) or fits(key, rules[1 - want]):
        return
    wrong = [w for w in wrong if len(w) <= 8 and fits(w, rules[1 - want]) and not fits(w, rules[want])]
    put(b, SETS, level, f'Each set follows its own rule. Which choice belongs to Set {"AB"[want]}?', scatter(r, key), [scatter(r, w) for w in wrong],
        text + ' Only figure {L} fits Set ' + 'AB'[want] + '.', cells([scatter(r, s) for row in shown for s in row], 3, w=['Set A', 'Set B']))


# ---------- Odd One Out ----------

def nested(outer, inner, of, nf):
    return box([[outer, 50, 52, 38, 0, of], [inner, 50, 52, 13, 0, nf]])


def dotted(outer, dots, of='w'):
    """A shape with 1 to 7 dots inside."""
    rows = {1: (1,), 2: (2,), 3: (1, 2), 4: (2, 2), 5: (2, 1, 2), 6: (3, 3), 7: (2, 3, 2)}[dots]
    spots = [(50 + 12 * (i - (n - 1) / 2), 54 + 11 * (k - (len(rows) - 1) / 2)) for k, n in enumerate(rows) for i in range(n)]
    return box([[outer, 50, 51, 41, 0, of]] + [['circle', x, y, 4.5, 0, 'k'] for x, y in spots])


CORNERS = dict(circle=0, triangle=3, square=4, diamond=4, pentagon=5, hexagon=6, star=10, plus=12)


def traits(shapes):
    """Ways in which one of the four shapes could stand out by itself: round, dented, or an odd number of corners."""
    return [[s == 'circle' for s in shapes], [s in ('star', 'plus') for s in shapes], [CORNERS[s] % 2 for s in shapes]]


def lonely(lists, odd):
    """True when at least one fact singles out the odd figure and no fact singles out another one."""
    found = False
    for values in lists:
        for i in range(4):
            rest = {values[j] for j in range(4) if j != i}
            if len(rest) == 1 and values[i] not in rest:
                if i != odd:
                    return False
                found = True
    return found


def odd(b, level):
    r = b.rng
    mode = r.choice({'easy': ('count', 'inside'), 'moderate': ('match', 'corners'), 'difficult': ('mirror', 'corners', 'balance')}[level])
    last = 3   # the odd figure is built last; add() puts it at a random letter
    if mode == 'count':
        n = r.choice((3, 4, 5, 6))
        counts = [n, n, n, n + r.choice((1, -1))]
        kinds = r.sample(PLAIN, 4)
        items = [[(k, r.choice('wk')) for _ in range(c)] for k, c in zip(kinds, counts)]
        dark = [sum(1 for i in x if i[1] == 'k') for x in items]
        light = [c - d for c, d in zip(counts, dark)]
        if not lonely([counts, dark, light, [(d > l) - (d < l) for d, l in zip(dark, light)], [d - l for d, l in zip(dark, light)], [len({i[1] for i in x}) for x in items], *traits(kinds)], last):
            return
        pictures = [scatter(r, x) for x in items]
        text = f'Three figures have {n} shapes. Figure {{L}} has {counts[3]}.'
    elif mode == 'inside':
        outers = r.sample(PLAIN + ['pentagon', 'hexagon'], 4)
        inner = r.sample(PLAIN, 1) * 4 if r.random() < 0.5 else r.sample(PLAIN, 4)
        a, c = r.sample('wgk', 2)
        of = next(f for f in 'wgk' if f not in (a, c))
        if of == 'k' or not lonely([[0, 0, 0, 1], [o == i for o, i in zip(outers, inner)], *traits(outers), *traits(inner)], last):
            return
        pictures = [nested(o, i, of, a if k < 3 else c) for k, (o, i) in enumerate(zip(outers, inner))]
        text = f'The small shape inside is {FILL[a]} in three figures. In figure {{L}} it is {FILL[c]}.'
    elif mode == 'match':
        outers = r.sample(PLAIN + ['hexagon'], 4)
        inner = outers[:3] + [r.choice([s for s in PLAIN if s != outers[3]])]
        if not lonely([[0, 0, 0, 1], *traits(outers), *traits(inner)], last):
            return
        fills = r.choice(('wk', 'wg', 'gk', 'gw'))
        pictures = [nested(o, i, *fills) for o, i in zip(outers, inner)]
        text = f'In three figures the small shape is the same kind as the big shape. In figure {{L}} a {name(inner[3])} is inside a {name(outers[3])}.'
    elif mode == 'corners':
        outers = r.sample(list(SIDES), 4)
        gap = 0 if level == 'moderate' else r.choice((1, -1))
        dots = [SIDES[o] - gap for o in outers]
        dots[3] += r.choice((1, -1, 2) if gap else (1, -1))
        if not 1 <= dots[3] <= 7 or not lonely([dots, [SIDES[o] for o in outers], [SIDES[o] - d for o, d in zip(outers, dots)], *traits(outers)], last):
            return
        fill_ = r.choice('wg')
        pictures = [dotted(o, d, fill_) for o, d in zip(outers, dots)]
        rule = {0: 'the same as', 1: 'one less than', -1: 'one more than'}[gap]
        text = f'In three figures the number of dots is {rule} the number of sides. Figure {{L}} has {SIDES[outers[3]]} sides and {many(dots[3], "dot")}.'
    elif mode == 'balance':
        kinds = r.sample(PLAIN, 3)
        halves = [r.randint(1, 4) for _ in range(3)]
        w, k = r.sample(range(1, 5), 2)
        items = [[(r.choice(kinds), f) for f in 'wk' * n] for n in halves] + [[(r.choice(kinds), f) for f in 'w' * w + 'k' * k]]
        found = [facts(i) for i in items]
        if any(len(i) > 8 for i in items) or not lonely([[f[key] for f in found] for key in found[0]], last):
            return
        pictures = [scatter(r, x) for x in items]
        text = f'Three figures have as many black shapes as white shapes. Figure {{L}} has {k} black and {w} white.'
    else:
        base = tile(r, r.choice((3, 4)), 'wk' if r.random() < 0.5 else 'wgk')
        if not base:
            return
        same = r.sample(turned(base), 3)
        pictures = [dict(t='tile', c=c) for c in same] + [dict(t='tile', c=r.choice(turned(flip(base))))]
        text = 'Three figures are the same figure, only turned. Figure {L} is its mirror image, and no turn makes it match.'
    put(b, ODD, level, 'Which figure does not belong with the others?', pictures[3], pictures[:3], text)


# ---------- Matrix Patterns ----------

def copies(shape, n, f, turn=0):
    spots = {1: ((50, 50),), 2: ((29, 50), (71, 50)), 3: ((50, 28), (27, 70), (73, 70)), 4: ((28, 28), (72, 28), (28, 72), (72, 72)), 5: ((24, 24), (76, 24), (50, 50), (24, 76), (76, 76))}[n]
    return [[shape, x, y, 16, turn, f] for x, y in spots]


def matrix(b, level):
    r = b.rng
    style = r.choice({'easy': ('copies', 'nested'), 'moderate': ('copies', 'nested', 'arrow'), 'difficult': ('copies', 'nested', 'sum')}[level])
    row, col = (lambda y, x: y), (lambda y, x: x)
    up, down = (lambda y, x, k=r.randrange(3): (x + y + k) % 3), (lambda y, x, k=r.randrange(3): (x - y + k) % 3)
    spread = {row: 'is the same along each row', col: 'is the same down each column', up: 'appears once in every row and column', down: 'appears once in every row and column'}
    laws = {'easy': [row, col], 'moderate': [r.choice((up, down)), r.choice((row, col))], 'difficult': [up, down, r.choice((row, col))]}[level]
    r.shuffle(laws)
    kinds = r.sample(PLAIN, 3)
    if style == 'sum':
        # The dots of the first two boxes add up in the third one.
        a = [[r.randint(1, 3), r.randint(1, 3)] for _ in range(3)]
        if len({tuple(x) for x in a}) < 3 or max(map(sum, a)) > 5 or len({sum(x) for x in a}) < 2:
            return
        law = r.choice((up, down))
        value = lambda y, x: dict(shape=kinds[law(y, x)], n=[*a[y], sum(a[y])][x])
        f = r.choice('wgk')
        draw = lambda v: box(copies(v['shape'], v['n'], f))
        options = dict(shape=[k for k in kinds if k != value(2, 2)['shape']], n=[n for n in r.sample((1, 2, 3, 4, 5), 5) if n != sum(a[2])])
        text = 'In every row the number of shapes in the third box is the sum of the first two. Each kind of shape appears once in every row and column.'
    elif style == 'arrow':
        shape = r.choice(POINTING)
        start, across, below = 45 * r.randrange(8), r.choice((45, 90, -45, -90)), r.choice((45, 90, 135, -45, -90))
        fills = r.sample('wgk', 3)
        law = r.choice((row, col))
        value = lambda y, x: dict(turn=(start + across * x + below * y) % 360, fill=fills[law(y, x)])
        draw = lambda v: box([[shape, 50, 50, 32, v['turn'], v['fill']]])
        t = value(2, 2)
        options = dict(turn=[(t['turn'] + d) % 360 for d in r.sample((45, -45, 90, -90, 180), 5)], fill=[f for f in fills if f != t['fill']])
        text = f'Along each row the {name(shape)} turns {abs(across)}° {"clockwise" if across > 0 else "counterclockwise"}. The color {spread[law]}.'
    else:
        parts = (['shape', 'fill', 'n'] if style == 'copies' else ['outer', 'inner', 'fill'])
        parts = parts if level == 'difficult' else r.sample(parts, 2)
        if style == 'nested' and 'outer' not in parts:
            parts[0] = 'outer'
        lists = dict(shape=kinds, outer=kinds, fill=r.sample('wgk', 3), n=r.sample((1, 2, 3), 3), inner=r.sample(PLAIN, 3))
        if style == 'nested':
            lists['fill'] = r.sample('wgk', 3)
        still = dict(shape=r.choice(PLAIN), outer=kinds[0], fill=r.choice('gk'), n=r.choice((1, 2)), inner=r.choice(PLAIN))
        law = dict(zip(parts, laws))
        value = lambda y, x: {p: lists[p][law[p](y, x)] if p in law else still[p] for p in still}
        draw = (lambda v: box(copies(v['shape'], v['n'], v['fill']))) if style == 'copies' else (lambda v: box([[v['outer'], 50, 52, 40, 0, 'w'], [v['inner'], 50, 52, 14, 0, v['fill']]]))
        v = value(2, 2)
        options = {p: r.sample([o for o in lists[p] if o != v[p]], 2) for p in parts}
        title = dict(shape='kind of shape', outer='big shape', inner='small shape', fill='color', n='number of shapes')
        text = ' '.join(f'The {title[p]} {spread[law[p]]}.' if law[p] in (row, col) else f'Each {title[p]} {spread[law[p]]}.' for p in parts)
    grid = [draw(value(y, x)) for y in range(3) for x in range(3)]
    states = nearby(r, value(2, 2), options)
    put(b, MATRIX, level, 'Which figure completes the pattern?', grid[8], [draw(s) for s in states], text + ' Only figure {L} fits both its row and its column.', cells(grid[:8] + [None], 3))


# ---------- Figure Analogy ----------

SWAP = dict(w='k', k='w', g='g')


def analogy(b, level):
    r = b.rng
    mode = r.choice({'easy': ('turn', 'color', 'more'), 'moderate': ('turn+color', 'inside', 'more+color'), 'difficult': ('inside+color', 'mirror', 'turn all')}[level])
    stem = 'The first figure changes into the second. Which figure completes the second pair in the same way?'
    if mode in ('turn', 'color', 'turn+color'):
        a, c = r.sample(POINTING, 2)
        by = r.choice((45, 90, -90, 135, -45)) if 'turn' in mode else 0
        flip_ = 'color' in mode
        f, g = r.choice('wk'), r.choice('wk') if flip_ else r.choice('wgk')   # a gray first pair would hide whether black and white trade places
        draw = lambda s, t, f: box([[s, 50, 50, 34, t % 360, f]])
        p, q = 45 * r.randrange(8), 45 * r.randrange(8)
        change = lambda s, t, f: draw(s, t + by, SWAP[f] if flip_ else f)
        key = change(c, q, g)
        end = SWAP[g] if flip_ else g
        wrong = [draw(c, q + by, SWAP[end] if end != 'g' else 'w'), draw(c, q - by if by else q + 90, end), draw(c, q + by + 180, end), draw(c, q + by + 90, end), draw(c, q, SWAP[end] if end != 'g' else 'k')]
        # The first pair may also look like a flip. A choice that fits the flip would be a second right answer.
        flips = [look(draw(c, 45 * k - q, end)) for k in range(8) if (45 * k - 2 * p - by) % 360 == 0]
        wrong = [w for w in wrong if look(w) not in flips]
        say = [f'turns {abs(by)}° {"clockwise" if by > 0 else "counterclockwise"}'] * bool(by) + [f'changes from {FILL[f]} to {FILL[SWAP[f]]}, so black and white trade places'] * flip_
        text = 'The figure ' + ' and '.join(say) + '.'
        pair = [draw(a, p, f), change(a, p, f), draw(c, q, g)]
    elif mode in ('more', 'more+color'):
        a, c = r.sample(PLAIN, 2)
        by = r.choice((1, -1, 2))
        n, m = r.randint(1, 4), r.randint(1, 4)
        if not (1 <= n + by <= 5 and 1 <= m + by <= 5) or n == m:
            return
        flip_ = 'color' in mode
        f, g = r.choice('wk'), r.choice('wk')
        draw = lambda s, n, f: box(copies(s, n, f))
        end = SWAP[g] if flip_ else g
        key = draw(c, m + by, end)
        # 2 to 4 is also "twice as many", and 2 to 1 is also "half": a choice that fits this would be a second right answer.
        also = [2 * m] * (n + by == 2 * n) + [m // 2] * (n + by == n // 2)
        near = [k for k in r.sample((m + by + 1, m + by - 1, m), 3) if 1 <= k <= 5 and k != m + by and k not in also]
        if not near:
            return
        wrong = [draw(c, m + by, SWAP[end]), draw(c, near[0], end), draw(c, near[0], SWAP[end]), draw(a, m + by, end)]
        text = f'The second figure has {abs(by)} shape{"s" if abs(by) > 1 else ""} {"more" if by > 0 else "fewer"} than the first' + (', and black and white trade places.' if flip_ else '.')
        pair = [draw(a, n, f), draw(a, n + by, SWAP[f] if flip_ else f), draw(c, m, g)]
    elif mode in ('inside', 'inside+color'):
        kinds = r.sample(PLAIN, 4)
        f, g = r.sample('wgk', 2), r.sample('wgk', 2)
        trade = 'color' in mode
        change = lambda o, i, x, y: nested(i, o, *((y, x) if trade else (x, y)))
        key = change(kinds[2], kinds[3], *g)
        x, y = (g[1], g[0]) if trade else g
        wrong = [nested(kinds[2], kinds[3], x, y), nested(kinds[3], kinds[2], y, x), nested(kinds[2], kinds[3], y, x), nested(kinds[3], kinds[3], x, y)]
        text = 'The big shape and the small shape trade places' + (', and they also trade colors.' if trade else '. The colors stay where they are.')
        pair = [nested(kinds[0], kinds[1], *f), change(kinds[0], kinds[1], *f), nested(kinds[2], kinds[3], *g)]
    else:
        # A pointing shape with a dot near the edge: the whole box is mirrored or turned.
        a, c = r.sample(['arrow', 'half', 'drop'], 2)
        draw = lambda s, t, d, f: box([[s, 50, 50, 21, t % 360, f], ['circle', *RING[d % 8], 8, 0, 'k']])
        p, q, d, e = 45 * r.randrange(8), 45 * r.randrange(8), r.randrange(8), r.randrange(8)
        f, g = r.choice('wgk'), r.choice('wgk')
        if mode == 'mirror':
            change = lambda s, t, d, f: draw(s, -t, (2 - d) % 8, f)
            text = 'The second figure is the mirror image of the first, with left and right traded.'
        else:
            by = r.choice((90, -90, 180))
            change = lambda s, t, d, f: draw(s, t + by, d + by // 45, f)
            text = f'The whole box, with its dot, turns {abs(by)}°' + ('.' if by == 180 else f' {"clockwise" if by > 0 else "counterclockwise"}.')
        key = change(c, q, e, g)
        all_ways = [draw(c, q + 45 * k, e + k, g) for k in (0, 2, 4, 6)] + [draw(c, -q + 45 * k, 2 - e + k, g) for k in (0, 2, 4, 6)]
        shape, dot = key['s']
        mixed = [draw(c, shape[4] + 180, RING.index((dot[1], dot[2])), g), draw(c, shape[4], RING.index((dot[1], dot[2])) + r.choice((1, -1, 4)), g)]
        wrong = r.sample(all_ways, 8) + mixed
        r.shuffle(wrong)
        pair = [draw(a, p, d, f), change(a, p, d, f), draw(c, q, e, g)]
        # The first pair must show exactly one way to change the box.
        ways = [draw(a, p + 45 * k, d + k, f) for k in (0, 2, 4, 6)] + [draw(a, -p + 45 * k, 2 - d + k, f) for k in (0, 2, 4, 6)]
        if [look(w) for w in ways].count(look(pair[1])) != 1:
            return
    if look(pair[0]) == look(pair[1]) or look(key) == look(pair[2]):
        return
    put(b, ANALOGY, level, stem, key, wrong, text + ' The same change gives figure {L}.', cells([*pair, None], 4, a='pair'))


# ---------- Turns and Mirrors ----------

def quarter(c):
    """A quarter turn clockwise."""
    return [''.join(c[len(c) - 1 - x][y] for x in range(len(c))) for y in range(len(c))]


def flip(c):
    """Left and right traded."""
    return [line[::-1] for line in c]


def turned(c):
    out = [c]
    for _ in range(3):
        out.append(quarter(out[-1]))
    return out


def tile(r, n, colors):
    """Random squares whose eight turned and mirrored versions all look different."""
    c = [''.join(r.choice(colors) for _ in range(n)) for _ in range(n)]
    flat = ''.join(c)
    dark = len(flat) - flat.count('w')
    if len({tuple(x) for x in turned(c) + turned(flip(c))}) < 8 or not n + 1 <= dark <= n * n - n:
        return None
    return c


def turn(b, level):
    r = b.rng
    c = tile(r, 4 if level == 'difficult' else 3, 'wk' if level == 'easy' or r.random() < 0.3 else r.choice(('wgk', 'wko', 'wkp', 'wgp')))
    if not c:
        return
    spins, mirrors = turned(c), turned(flip(c))
    show = lambda x: dict(t='tile', c=x)
    if level == 'difficult':
        key, wrong = r.choice(spins[1:]), r.sample(mirrors, 3)
        by = spins.index(key) * 90
        stem = 'Three choices are mirror images. Which choice is this figure after a turn, without flipping it over?'
        text = 'Turn the figure ' + {90: '90° clockwise', 180: '180°', 270: '90° counterclockwise'}[by] + ' and it becomes figure {L}. The other three only match after a flip.'
    else:
        stem, key, text = r.choice([
            ('Which choice is this figure after a quarter turn to the right (clockwise)?', spins[1], 'In a quarter turn to the right, the top row becomes the right column.'),
            ('A mirror stands on the right side of this figure. Which choice is the mirror image?', mirrors[0], 'A mirror at the side trades left and right. Every row stays at the same height.'),
        ] if level == 'easy' else [
            ('Which choice is this figure after a quarter turn to the left (counterclockwise)?', spins[3], 'In a quarter turn to the left, the top row becomes the left column.'),
            ('Which choice is this figure after a half turn (180°)?', spins[2], 'In a half turn, the top row becomes the bottom row and is read from right to left.'),
            ('This figure is seen in water below it. Which choice is the reflection?', mirrors[2], 'A reflection in water trades top and bottom. Every column stays in its place.'),
        ])
        wrong = r.sample([x for x in spins + mirrors if x != key], 7)
        text += ' Figure {L} shows this.'
    put(b, TURN, level, stem, show(key), [show(w) for w in wrong], text, show(c))


# ---------- Figure Overlay ----------

STOPS = (14, 50, 86)
SEGMENTS = [(x, y, x + 36, y) for y in STOPS for x in (14, 50)] + [(x, y, x, y + 36) for x in STOPS for y in (14, 50)] \
    + [(x, y, x + 36, y + 36) for x in (14, 50) for y in (14, 50)] + [(x + 36, y, x, y + 36) for x in (14, 50) for y in (14, 50)]


def strokes(r, n):
    """n lines between the nine dots, each one joined to a line before it."""
    out = [r.choice(SEGMENTS)]
    while len(out) < n:
        ends = {p for s in out for p in (s[:2], s[2:])}
        out.append(r.choice([s for s in SEGMENTS if s not in out and (s[:2] in ends or s[2:] in ends)]))
    return set(out)


def overlay(b, level):
    r = b.rng
    show = lambda lines: box((), lines, p=1)
    if level == 'difficult':
        rules = {'xor': (lambda a, c: a ^ c, 'Lines that are in both figures disappear. Lines that are in only one figure stay.'),
                 'and': (lambda a, c: a & c, 'Only the lines that are in both figures stay.')}
        rule = r.choice(list(rules))
        work, text = rules[rule]
        rows = []
        for _ in range(2):
            a = strokes(r, r.randint(5, 6))
            c = set(r.sample(sorted(a), 3)) | set(r.sample([s for s in SEGMENTS if s not in a], r.randint(2, 3)))
            rows.append((a, c))
        (a, c), (d, e) = rows
        key = work(d, e)
        others = [d | e, d & e, d ^ e, d - e, e - d]
        figures = [show(a), show(c), show(work(a, c)), show(d), show(e), None]
        stem, sign = 'In the top row, the first two figures make the third. Use the same rule in the bottom row.', 'rule'
        wrong = [x for x in others if x != key][:2]
        r.shuffle(wrong)
    else:
        parts = [strokes(r, 3), strokes(r, 3)] if level == 'easy' else r.choice(([strokes(r, 5), strokes(r, 5)], [strokes(r, 3), strokes(r, 3), strokes(r, 3)]))
        if level == 'easy' and parts[0] & parts[1]:
            return
        key = set().union(*parts)
        figures = [show(p) for p in parts] + [None]
        stem, sign = f'Place {"both" if len(parts) == 2 else "all three"} figures exactly on top of each other. Which figure do you get?', 'sum'
        text = 'Every line of ' + ('both' if len(parts) == 2 else 'all three') + ' figures stays, and no new line appears.'
        wrong = []
    if not 3 <= len(key) <= 14:
        if not (level == 'difficult' and len(key) >= 2):
            return
    for _ in range(12):
        x = set(key)
        if r.random() < 0.6:
            x.discard(r.choice(sorted(x)))
        if r.random() < 0.6 or len(x) == len(key):
            x.add(r.choice([s for s in SEGMENTS if s not in key]))
        wrong.append(x)
    if level != 'difficult':
        r.shuffle(wrong)
    put(b, OVERLAY, level, stem, show(key), [show(w) for w in wrong if w], text + ' This gives figure {L}.', cells(figures, 3 if len(figures) != 4 else 4, a=sign))


# ---------- Pattern Completion ----------

N = 6


def laws_of(c, hidden):
    """Symmetry rules that all visible squares of the pattern obey: name -> what the hidden squares must be."""
    maps = {('move', dx, dy): (lambda x, y, dx=dx, dy=dy: (x + dx, y + dy)) for dx in range(-4, 5) for dy in range(0, 5) if (dy, dx) > (0, 0)}
    maps.update(side=lambda x, y: (N - 1 - x, y), top=lambda x, y: (x, N - 1 - y), half=lambda x, y: (N - 1 - x, N - 1 - y), quarter=lambda x, y: (N - 1 - y, x), diagonal=lambda x, y: (y, x), other=lambda x, y: (N - 1 - y, N - 1 - x))
    out = {}
    for title, go in maps.items():
        pairs = [((x, y), go(x, y)) for x in range(N) for y in range(N)]
        pairs = [(a, z) for a, z in pairs if a != z and 0 <= z[0] < N and 0 <= z[1] < N]
        seen = [(a, z) for a, z in pairs if a not in hidden and z not in hidden]
        if len(seen) >= 10 and all(c[a[1]][a[0]] == c[z[1]][z[0]] for a, z in seen):
            found = {}
            for a, z in pairs:
                for h, o in ((a, z), (z, a)):
                    if h in hidden and o not in hidden:
                        found[h] = c[o[1]][o[0]]
            out[title] = found
    return out


def complete(b, level):
    r = b.rng
    colors = 'wk' if level == 'easy' and r.random() < 0.6 else 'wgk'
    size = 2
    if level == 'easy':
        p, q = r.choice(((2, 2), (3, 2), (2, 3), (3, 1), (1, 3), (3, 3)))
        base = [[r.choice(colors) for _ in range(p)] for _ in range(q)]
        at = lambda x, y: base[y % q][x % p]
        text = 'A small block repeats across and down the whole pattern.'
    elif level == 'moderate':
        size = r.choice((2, 3))
        base = [[r.choice(colors) for _ in range(3)] for _ in range(3)]
        at = lambda x, y: base[min(y, N - 1 - y)][min(x, N - 1 - x)]
        text = 'The left half mirrors the right half, and the top half mirrors the bottom half.'
    elif r.random() < 0.5:
        size = r.choice((2, 3))
        base = [[r.choice(colors) for _ in range(3)] for _ in range(3)]

        def at(x, y):
            while not (x < 3 and y < 3):
                x, y = y, N - 1 - x
            return base[y][x]
        text = 'Every quarter of the pattern is the quarter before it after a 90° turn.'
    else:
        length, slide = r.choice(((4, 1), (5, 1), (5, 2), (5, 3), (4, 3)))
        line = [r.choice(colors) for _ in range(length)]
        size = 3
        at = lambda x, y: line[(x + slide * y) % length]
        way = slide if slide * 2 <= length else length - slide
        text = f'Every row is the row above it, moved {way} square{"s" if way > 1 else ""} to the {"left" if way == slide else "right"}.'
    c = [''.join(at(x, y) for x in range(N)) for y in range(N)]
    if len(set(''.join(c))) < len(colors) or len(set(c)) == 1 and level != 'easy':
        return
    left, top = r.choice(((0, 0), (N - size, 0), (0, N - size), (N - size, N - size))) if level != 'easy' else (r.randrange(N - 1), r.randrange(N - 1))
    hidden = {(x, y) for x in range(left, left + size) for y in range(top, top + size)}
    key = [c[y][left:left + size] for y in range(top, top + size)]
    # Every rule that fits the visible squares must lead to the same piece, and together they must fill it.
    found = laws_of(c, hidden)
    if set().union(*[set(f) for f in found.values()], set()) != hidden or any(c[y][x] != v for f in found.values() for (x, y), v in f.items()) or len(set(''.join(key))) == 1:
        return
    wrong = [x for x in turned(key) + turned(flip(key)) if x != key]
    r.shuffle(wrong)
    wrong = wrong[:2]
    for _ in range(12):
        flat = list(''.join(key))
        for i in r.sample(range(len(flat)), r.choice((1, 1, 2))):
            flat[i] = r.choice([f for f in colors if f != flat[i]])
        wrong.append([''.join(flat[k:k + size]) for k in range(0, len(flat), size)])
    shown = [''.join('?' if (x, y) in hidden else c[y][x] for x in range(N)) for y in range(N)]
    put(b, COMPLETE, level, 'Which piece completes the pattern?', dict(t='tile', c=key), [dict(t='tile', c=w) for w in wrong], text + ' Only piece {L} fits.', dict(t='tile', c=shown))


def build(b):
    for share in ROUNDS:
        for topic, maker in ((SERIES, series), (MOVING, moving), (GROUP, group), (SETS, sets), (ODD, odd), (MATRIX, matrix), (ANALOGY, analogy), (TURN, turn), (OVERLAY, overlay), (COMPLETE, complete)):
            for level in LEVELS:
                fill(b, topic, level, [maker], share)
