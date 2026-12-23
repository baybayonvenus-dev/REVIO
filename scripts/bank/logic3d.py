"""3D Logic: picture questions about cubes, nets, dice, views, and patterns.

Question types follow the usual spatial and abstract reasoning formats: block counting, mental rotation with mirror-image
choices (Shepard and Metzler; Vandenberg and Kuse), cube nets, dice, front/side/top views, series, and 3 x 3 matrices.
Every item is generated here and its answer is computed. The picture data is drawn by src/figures.php.
tests/logic_bank_test.php solves every item again with separate code.
"""
from itertools import permutations, product
from math import cos, radians, sin
import json

COUNT, TURN, ODD, NET, DICE, VIEW, SERIES, MATRIX = (
    'Cube Counting', 'Mental Rotation', 'Odd One Out', 'Cube Nets', 'Dice Logic', 'Views of a Solid', '3D Pattern Series', '3D Matrix Patterns')
PER_TOPIC = 50
SYMBOLS = {'circle': 'Circle', 'ring': 'Ring', 'square': 'Square', 'diamond': 'Diamond', 'plus': 'Plus sign', 'cross': 'X mark', 'star': 'Star', 'dots': 'Four dots'}

# ---------- Solids made of cubes: tuples (x, y, z), x to the right, y toward the front, z up ----------

# The camera of figure_xy() in src/figures.php: direction from the solid to the viewer.
A, P = radians(35), radians(28)
VIEW_RAY = (sin(A) * cos(P), cos(A) * cos(P), sin(P))
ROTATIONS = []
for perm in permutations(range(3)):
    even = perm in ((0, 1, 2), (1, 2, 0), (2, 0, 1))
    for signs in product((1, -1), repeat=3):
        if (signs[0] * signs[1] * signs[2] == 1) == even:
            ROTATIONS.append(lambda c, p=perm, s=signs: (s[0] * c[p[0]], s[1] * c[p[1]], s[2] * c[p[2]]))
SPIN = lambda c: (-c[1], c[0], c[2])   # a quarter turn that takes the right side to the front: clockwise seen from above


def norm(cubes):
    low = [min(c[i] for c in cubes) for i in range(3)]
    return tuple(sorted(tuple(c[i] - low[i] for i in range(3)) for c in cubes))


def poses(cubes):
    return {norm([r(c) for c in cubes]) for r in ROTATIONS}


def mirror(cubes):
    return norm([(-x, y, z) for x, y, z in cubes])


def spin(cubes, times):
    for _ in range(times):
        cubes = [SPIN(c) for c in cubes]
    return norm(cubes)


def blocked(point, cubes, own):
    """True if a cube other than `own` lies between the point and the viewer."""
    for cube in cubes:
        if cube == own:
            continue
        near, far = 1e-6, 1e9
        for i in range(3):
            a, b = (cube[i] - point[i]) / VIEW_RAY[i], (cube[i] + 1 - point[i]) / VIEW_RAY[i]
            near, far = max(near, a), min(far, b)
        if near < far - 1e-9:
            return True
    return False


STEPS = [0.1, 0.3, 0.5, 0.7, 0.9]


def shown(cubes, cube):
    """Largest visible share (0 to 1) of a face of this cube."""
    best = 0
    for axis in range(3):
        beside = tuple(cube[i] + (i == axis) for i in range(3))
        if beside in cubes:
            continue
        free = 0
        for u, v in product(STEPS, STEPS):
            p = [u, v]
            p.insert(axis, 1)
            free += not blocked([cube[i] + p[i] for i in range(3)], cubes, cube)
        best = max(best, free / 25)
    return best


def clear(cubes, share=0.45):
    """Every cube can be seen well, so the drawing has one meaning."""
    cubes = set(cubes)
    return all(shown(cubes, c) >= share for c in cubes)


def touching(cube):
    for axis, d in product(range(3), (1, -1)):
        yield tuple(cube[i] + (d if i == axis else 0) for i in range(3))


def joined(cubes):
    cubes = set(cubes)
    todo, seen = [next(iter(cubes))], set()
    while todo:
        c = todo.pop()
        if c in seen:
            continue
        seen.add(c)
        todo += [n for n in touching(c) if n in cubes]
    return len(seen) == len(cubes)


def grow(r, n):
    """A random joined solid of n cubes, at most 4 long, that is not flat."""
    while True:
        cubes = {(0, 0, 0)}
        while len(cubes) < n:
            cubes.add(r.choice([c for c in touching(r.choice(sorted(cubes))) if c not in cubes]))
        size = [max(c[i] for c in cubes) - min(c[i] for c in cubes) + 1 for i in range(3)]
        if max(size) <= 4 and min(size) >= 2:
            return norm(cubes)


def moved_cube(r, cubes):
    """The solid with one cube moved, still joined, and not the same solid or its mirror image."""
    same = poses(cubes) | poses(mirror(cubes))
    for _ in range(60):
        rest = set(cubes) - {r.choice(cubes)}
        if not joined(rest):
            continue
        new = norm(rest | {r.choice([c for b in sorted(rest) for c in touching(b) if c not in rest])})
        if new not in same:
            return new
    return None


def fig(cubes, k='b', **more):
    return dict(t='cubes', c=[list(c) for c in cubes], k=k, **more)


# ---------- Adding items ----------

def add(b, topic, difficulty, stem, answer, wrong, explain, q=None):
    """wrong: exactly three. Text answers become choices; picture answers (dict) become figures A to D. {L} in the explanation is the answer letter."""
    picture = isinstance(answer, dict)
    options = [answer, *wrong]
    if len(options) != 4 or len({json.dumps(o) for o in options}) != 4:
        return False
    slot = b._slot()
    choices = list(wrong)
    choices.insert(slot, answer)
    figure = {} if q is None else {'q': q}
    if picture:
        figure.update(zip('ABCD', choices))
        choices = [f'Figure {c}' for c in 'ABCD']
    figure = json.dumps(figure, separators=(',', ':'))
    if stem + figure in b.keys:
        b._slots.append(slot)
        return False
    b.keys.add(stem + figure)
    others = [c for i, c in enumerate('ABCD') if i != slot]
    b.items.append(dict(category=b.category, topic=topic, difficulty=difficulty, stem=stem, choices=dict(zip('ABCD', map(str, choices))),
                        correct_choice='ABCD'[slot], explanation=explain.replace('{L}', 'ABCD'[slot]).replace('{OTHERS}', f'{others[0]}, {others[1]} and {others[2]}'),
                        in_diagnostic=False, figure=figure))
    return True


def numbers(r, answer, tempting=()):
    """Three wrong whole numbers: likely mistakes first, then near values."""
    pool = [n for n in dict.fromkeys(tempting) if n > 0 and n != answer][:2]
    near = [n for n in (answer - 2, answer - 1, answer + 1, answer + 2, answer + 3) if n > 0 and n != answer and n not in pool]
    r.shuffle(near)
    return (pool + near)[:3]


# ---------- Stacks ----------

def stack(r, w, d, top, down=False):
    """Heights on a w x d floor. down: heights never rise toward the viewer."""
    h = {(x, y): r.randint(0, top) for x in range(w) for y in range(d)}
    if down:
        for y in range(d):
            for x in range(w):
                h[x, y] = min(h[x, y] + (top if x + y == 0 else r.randint(0, 2)), top, *(h[p] for p in ((x - 1, y), (x, y - 1)) if p in h))
    return h


def stack_cubes(h):
    return [(x, y, z) for (x, y), n in sorted(h.items()) for z in range(n)]


def stack_clear(h):
    """The top of every pile and every empty floor square can be seen."""
    cubes = set(stack_cubes(h))
    for (x, y), n in h.items():
        free = sum(not blocked((x + u, y + v, n), cubes, (x, y, n - 1)) for u, v in product(STEPS, STEPS))
        if free < 9:
            return False
    return True


def cube_count(b):
    r = b.rng
    kind = r.choice(['total', 'total', 'total', 'hidden', 'fill'])
    w, d, top = r.choice([(2, 2, 3), (3, 2, 3), (3, 3, 2), (3, 3, 3), (3, 3, 4), (4, 3, 3), (4, 4, 3)])
    h = stack(r, w, d, top, down=kind == 'hidden' or r.random() < 0.5)
    cubes = stack_cubes(h)
    n = len(cubes)
    if n < 5 or not stack_clear(h) or max(h.values()) < 2:
        return
    q = fig(cubes, f=[w, d])
    seen = [c for c in cubes if shown(set(cubes), c) > 0]
    rule = 'Every cube rests on the floor or on another cube.'
    if kind == 'total':
        layers = [sum(v > z for v in h.values()) for z in range(max(h.values()))]
        add(b, COUNT, 'easy' if n <= 9 else 'moderate' if n <= 16 else 'difficult', f'How many cubes are in this stack? {rule}', n, numbers(r, n, [len(seen)]),
            f'Count by layer from the floor up: {" + ".join(map(str, layers))} = {n}. Cubes below other cubes count too, even when you cannot see them.', q)
    elif kind == 'hidden':
        out = n - len(seen)
        if out < 1:
            return
        add(b, COUNT, 'difficult' if out > 2 else 'moderate', f'How many cubes in this stack cannot be seen at all from here? {rule}', out, numbers(r, out, [out + 1, out - 1]),
            f'The stack has {n} cubes and {len(seen)} of them show at least one face. {n} - {len(seen)} = {out}.', q)
    else:
        w, d, high = max(x for x, _, _ in cubes) + 1, max(y for _, y, _ in cubes) + 1, max(h.values())
        out = w * d * high - n
        if out < 2 or min(w, d) < 2:
            return
        q['f'] = [w, d]
        add(b, COUNT, 'moderate' if w * d * high <= 18 else 'difficult',
            f'How many more cubes are needed to make this stack a solid block {w} wide, {d} deep and {high} high? {rule}', out, numbers(r, out, [n, out - 1]),
            f'The full block has {w} × {d} × {high} = {w * d * high} cubes. The stack has {n}, so {w * d * high} - {n} = {out} more are needed.', q)


# ---------- Mental rotation ----------

def pose(r, cubes, avoid=(), upright=False):
    """A clear random position of the solid that is not in `avoid`."""
    options = [spin(cubes, k) for k in (1, 2, 3)] if upright else sorted(poses(cubes))
    options = [p for p in options if p not in avoid and clear(p)]
    return r.choice(options) if options else None


def turn(b):
    r = b.rng
    difficulty = r.choice(['easy', 'moderate', 'moderate', 'difficult'])
    base = grow(r, {'easy': r.choice([4, 5]), 'moderate': r.choice([5, 6]), 'difficult': r.choice([6, 7])}[difficulty])
    if not clear(base) or mirror(base) in poses(base):
        return
    upright = difficulty == 'easy'
    answer = pose(r, base, [base], upright)
    used = [answer]
    for k in range(3):
        other = mirror(base) if k < (1 if upright else 2) else moved_cube(r, base)
        used.append(other and pose(r, other, used))
    if None in used:
        return
    how = f'turned {next(k for k in (1, 2, 3) if spin(base, k) == answer) * 90}° clockwise, seen from above' if upright else 'turned to a new position'
    add(b, TURN, difficulty, 'Which figure shows the same solid, turned? No cubes are hidden.', fig(answer), [fig(u) for u in used[1:]],
        f'Figure {{L}} is the same solid {how}. Figures {{OTHERS}} are mirror images or have a cube in a different place, so no turn can match them. '
        'Tip: follow the cubes from one end to the other and check which way each bend goes.', fig(base))


def odd(b):
    r = b.rng
    difficulty = r.choice(['easy', 'moderate', 'difficult'])
    base = grow(r, {'easy': 4, 'moderate': 5, 'difficult': r.choice([5, 6])}[difficulty])
    flip = difficulty != 'easy' and r.random() < 0.6
    if flip and mirror(base) in poses(base):
        return
    used = []
    for _ in range(3):
        used.append(pose(r, base, used))
        if used[-1] is None:
            return
    other = mirror(base) if flip else moved_cube(r, base)
    other = other and pose(r, other)
    if not other:
        return
    why = 'is the mirror image of that solid, and no turn can match a mirror image' if flip else 'has one cube in a different place'
    paint = r.choice('bow')
    add(b, ODD, difficulty, 'Three of these figures are the same solid, turned. Which figure is different? No cubes are hidden.', fig(other, paint), [fig(u, paint) for u in used],
        f'Figures {{OTHERS}} are one solid turned to new positions. Figure {{L}} {why}.')


# ---------- Cube nets and dice ----------

def fold(cells):
    """{(col, row): direction the square faces after folding}. The first square faces the front and the printed side stays outside."""
    neg = lambda v: tuple(-i for i in v)
    out = {}
    todo = [(cells[0], (0, 1, 0), (1, 0, 0), (0, 0, 1))]   # square, faces, its right, its up
    while todo:
        (x, y), n, right, up = todo.pop()
        if (x, y) in out or (x, y) not in cells:
            continue
        out[x, y] = n
        todo += [((x + 1, y), right, neg(n), up), ((x - 1, y), neg(right), n, up), ((x, y - 1), up, right, neg(n)), ((x, y + 1), neg(up), right, n)]
    return out


def all_nets():
    shapes = {((0, 0),)}
    for _ in range(5):
        bigger = set()
        for s in shapes:
            for x, y in s:
                for c in ((x + 1, y), (x - 1, y), (x, y + 1), (x, y - 1)):
                    if c not in s:
                        cells = [*s, c]
                        lx, ly = min(c[0] for c in cells), min(c[1] for c in cells)
                        bigger.add(tuple(sorted((cx - lx, cy - ly) for cx, cy in cells)))
        shapes = bigger
    return sorted(s for s in shapes if len(set(fold(s).values())) == 6)


def name(picture):
    text = SYMBOLS[picture]
    return text if text.startswith('X') else text.lower()


NETS = all_nets()   # the 11 cube nets in every direction
TOP, FRONT, RIGHT = (0, 0, 1), (0, 1, 0), (1, 0, 0)


def corner_views(faces):
    """All (top, front, right) pictures a cube {direction: picture} can show."""
    return sorted({tuple({r(n): s for n, s in faces.items()}[side] for side in (TOP, FRONT, RIGHT)) for r in ROTATIONS})


def net(b):
    r = b.rng
    cells = r.choice(NETS)
    pictures = r.sample(sorted(SYMBOLS), 6)
    at = fold(cells)
    faces = {at[c]: s for c, s in zip(cells, pictures)}
    q = dict(t='net', c=[[x, y, s] for (x, y), s in zip(cells, pictures)])
    opposite = {s: faces[tuple(-i for i in n)] for n, s in faces.items()}
    if r.random() < 0.5:
        ask = r.choice(pictures)
        i, j = cells[pictures.index(ask)], cells[pictures.index(opposite[ask])]
        line = (i[0] == j[0] and abs(i[1] - j[1]) == 2) or (i[1] == j[1] and abs(i[0] - j[0]) == 2)
        pairs = '; '.join(sorted({' and '.join(sorted((name(s), name(o)))) for s, o in opposite.items()}))
        tip = ' Tip: two squares in a straight line with one square between them always end up opposite.' if line else ''
        add(b, NET, 'easy' if line else 'moderate', f'This net folds into a cube. Which picture is opposite the {name(ask)}?', SYMBOLS[opposite[ask]],
            [SYMBOLS[s] for s in r.sample([p for p in pictures if p not in (ask, opposite[ask])], 3)],
            f'After folding, the opposite faces are: {pairs}. The {name(ask)} is paired with the {name(opposite[ask])}.{tip}', q)
        return
    good = corner_views(faces)
    answer = r.choice(good)
    bad = [v for v in permutations(pictures, 3) if v not in good]
    flipped = [v for v in bad if set(v) == set(answer)]   # the right pictures in mirrored order
    touching_wrong = [v for v in bad if any(opposite[s] in v for s in v)]
    wrong = [r.choice(flipped), *r.sample(touching_wrong, 1 if r.random() < 0.5 else 2)]
    while len(wrong) < 3:
        v = r.choice([v for v in bad if v not in wrong and not any(opposite[s] in v for s in v)])
        wrong.append(v)
    die = lambda v: dict(t='dice', s=list(v))
    add(b, NET, 'difficult' if sum(any(opposite[s] in v for s in v) for v in wrong) == 1 else 'moderate',
        'Which cube can be made by folding this net? The pictures stay on the outside.', die(answer), [die(v) for v in wrong],
        f'Fold the net and turn the cube: {name(answer[0])} on top, {name(answer[1])} in front, {name(answer[2])} on the right. That is Figure {{L}}. '
        'The other cubes show two opposite faces together or put the pictures in the wrong order.', q)


def dice(b):
    r = b.rng
    pictures = r.sample(sorted(SYMBOLS), 6)
    sides = [FRONT, (0, -1, 0), (-1, 0, 0), RIGHT, TOP, (0, 0, -1)]
    faces = dict(zip(sides, pictures))
    views = r.sample(corner_views(faces), r.choice([2, 3, 3]))
    if len({s for v in views for s in v}) < 6:
        return
    # Keep the item only if one cube fits all the views.
    fits = {tuple(p) for p in permutations(pictures) if p[0] == pictures[0] and all(v in corner_views(dict(zip(sides, p))) for v in views)}
    pairs = {frozenset((p[i], p[i + 1])) for p in fits for i in (0, 2, 4)}
    if len(pairs) != 3:
        return
    ask = r.choice(pictures)
    answer = next(s for p in pairs if ask in p for s in p if s != ask)
    beside = [s for s in pictures if s != ask and any(ask in v and s in v for v in views)]
    if len(beside) == 4:
        why = f'In the views the {name(ask)} touches the {name(beside[0])}, {name(beside[1])}, {name(beside[2])} and {name(beside[3])}. The only picture left is the {name(answer)}, so it is opposite.'
    else:
        why = f'Turn the views in your mind until the pictures they share line up. Only one cube fits all of them, and one of its opposite pairs is {name(ask)} and {name(answer)}.'
    add(b, DICE, 'moderate' if len(beside) == 4 else 'difficult', f'These are {len(views)} views of the same cube. Which picture is opposite the {name(ask)}?', SYMBOLS[answer],
        [SYMBOLS[s] for s in r.sample([p for p in pictures if p not in (ask, answer)], 3)], why, dict(t='row', i=[dict(t='dice', s=list(v)) for v in views]))


# ---------- Views ----------

def flat(heights):
    top = max(heights)
    return [''.join('1' if n >= z else '0' for n in heights) for z in range(top, 0, -1)]


def trim(g):
    g = [row for row in g]
    for _ in range(4):   # drop empty rows on top, then turn a quarter; after four turns the picture is upright again
        while g and '1' not in g[0]:
            g = g[1:]
        g = [''.join(row[i] for row in reversed(g)) for i in range(len(g[0]))]
    return g


def views(b):
    r = b.rng
    w, d, top = r.choice([(3, 2, 3), (3, 3, 2), (3, 3, 3), (4, 3, 3)])
    h = stack(r, w, d, top)
    if sum(h.values()) < 5 or not stack_clear(h) or any(not any(h[x, y] for y in range(d)) for x in range(w)) or any(not any(h[x, y] for x in range(w)) for y in range(d)):
        return
    front = [max(h[x, y] for y in range(d)) for x in range(w)]
    side = [max(h[x, y] for x in range(w)) for y in reversed(range(d))]
    plan = [''.join('1' if h[x, y] else '0' for x in range(w)) for y in range(d)]
    grids = dict(FRONT=flat(front), RIGHT=flat(side), TOP=plan)
    ask = r.choice(list(grids))
    answer = trim(grids[ask])
    flip = lambda g: [row[::-1] for row in g]
    solid = lambda g: all(low >= up for a, c in zip(g, g[1:]) for up, low in zip(a, c))   # no square hangs over an empty one
    pool = [flip(answer), *(trim(g) for k, g in grids.items() if k != ask), *(flip(trim(g)) for k, g in grids.items() if k != ask)]
    r.shuffle(pool)
    for _ in range(12):   # one square more or less
        g = [list(row) for row in answer]
        y, x = r.randrange(len(g)), r.randrange(len(g[0]))
        g[y][x] = '0' if g[y][x] == '1' else '1'
        g = [''.join(row) for row in g]
        if any('1' in row for row in g):
            pool.append(trim(g))
    wrong = []
    for g in pool:
        if g != answer and g not in wrong and (ask == 'TOP' or solid(g)):
            wrong.append(g)
    if len(wrong) < 3 or len({c for row in answer for c in row}) < 2:
        return
    stem = {'FRONT': 'The arrow points at the front. Which picture shows this solid seen from the FRONT?',
            'RIGHT': 'The arrow points at the front. Which picture shows this solid seen from its RIGHT side?',
            'TOP': 'The arrow points at the front. Which picture shows this solid seen from the TOP, with the front at the bottom of the picture?'}[ask]
    tall = lambda v: ', '.join(map(str, v))
    why = {'FRONT': f'From the front you see the tallest pile of each column. From left to right the heights are {tall(front)}.',
           'RIGHT': f'From the right side you see the tallest pile of each row. From left to right (front to back) the heights are {tall(side)}.',
           'TOP': f'From the top you see only which floor squares have cubes, not how high they are. Counting from back to front, the rows have {tall([row.count("1") for row in plan])} filled squares.'}[ask]
    pic = lambda g: dict(t='view', g=g)
    add(b, VIEW, {'FRONT': 'easy', 'TOP': 'moderate', 'RIGHT': 'difficult'}[ask], stem, pic(answer), [pic(g) for g in wrong[:3]], f'{why} That is Figure {{L}}.', fig(stack_cubes(h), f=[w, d], l=1))


# ---------- Series ----------

def box(w, d, h):
    return list(product(range(w), range(d), range(h)))


def piles(n, height):
    return [(x, y, z) for x in range(n) for y in range(n) for z in range(max(0, height(x, y)))]


GROWTH = [
    ('Each step adds one longer row at the bottom', lambda n: [(x, 0, z) for x in range(n) for z in range(n - x)]),
    ('Each step adds a longer row, two cubes deep', lambda n: [(x, y, z) for x in range(n) for y in range(2) for z in range(n - x)]),
    ('Each step makes the stairs one cube higher, longer and deeper', lambda n: [(x, y, z) for x in range(n) for y in range(n) for z in range(n - x)]),
    ('Each step adds a bigger triangle layer at the bottom', lambda n: piles(n, lambda x, y: n - x - y)),
    ('Each step adds a bigger square layer at the bottom', lambda n: piles(n, lambda x, y: n - max(x, y))),
    ('Each step is a full block, one cube longer in every direction', lambda n: box(n, n, n)),
    ('Each step is a flat square, one cube longer on both sides', lambda n: box(n, n, 1)),
    ('Each step is a square two cubes high, one cube longer on both sides', lambda n: box(n, n, 2)),
    ('Each step adds one cube to each of the three arms', lambda n: [(0, 0, 0)] + [c for i in range(1, n) for c in ((i, 0, 0), (0, i, 0), (0, 0, i))]),
    ('Each step adds one cube to each of the two arms', lambda n: [(0, 0, 0)] + [c for i in range(1, n) for c in ((i, 0, 0), (0, 0, i))]),
    ('Each step adds a slice of 4 cubes', lambda n: box(n, 2, 2)),
    ('Each step adds a slice of 6 cubes', lambda n: box(n, 2, 3)),
    ('Each step adds a layer of 6 cubes', lambda n: box(3, 2, n)),
    ('Each step adds a layer of 9 cubes', lambda n: box(3, 3, n)),
]
RING = [(0, 0), (1, 0), (2, 0), (2, 1), (2, 2), (1, 2), (0, 2), (0, 1)]   # edge of a 3 x 3 board, clockwise from above


def growth(b):
    r = b.rng
    rule, make = r.choice(GROWTH)
    step = r.choice([4, 5, 5, 6])
    sizes = [len(make(n)) for n in range(1, step + 1)]
    n = sizes[-1]
    paint = 'bow'[(sizes[2] + step) % 3]   # fixed per question, so the same question cannot come back in another color
    wrong = numbers(r, n, [2 * sizes[-2] - sizes[-3], sizes[-2]])
    add(b, SERIES, {4: 'easy', 5: 'moderate', 6: 'difficult'}[step], f'The solid grows by the same rule. How many cubes will step {step} have?', n, wrong,
        f'{rule}. The steps have {", ".join(map(str, sizes))} cubes, so step {step} has {n}.', dict(t='row', n=step, i=[fig(make(k), paint) for k in (1, 2, 3)]))


def spinning(b):
    r = b.rng
    base = grow(r, r.choice([4, 5, 5, 6]))
    way = r.choice([1, 3])
    steps = [spin(base, way * k) for k in range(4)]
    if len(set(steps)) < 4 or not all(map(clear, steps)):
        return
    wrong = [steps[0]]
    other = mirror(steps[3])
    if other not in poses(base) and clear(other):
        wrong.append(other)
    for _ in range(8):
        near = moved_cube(r, steps[3])
        if near and near not in wrong and clear(near):
            wrong.append(near)
    if len(wrong) < 3:
        return
    paint = r.choice('bow')
    add(b, SERIES, 'moderate' if len(base) < 6 else 'difficult', 'The solid turns the same way at each step. Which figure comes next?', fig(steps[3], paint), [fig(c, paint) for c in wrong[:3]],
        f'Each step turns the solid 90° {"clockwise" if way == 1 else "counterclockwise"}, seen from above. One more turn gives Figure {{L}}.', dict(t='row', n=4, i=[fig(c, paint) for c in steps[:3]]))


def moving(b):
    r = b.rng
    colors = r.choice(['o', 'b', 'ob', 'ob'])
    start = r.sample(range(8), len(colors))
    speed = [r.choice([1, 2, 3, -1, -2, -3]) for _ in colors]
    board = lambda spots: [(x, y, 0) for x in range(3) for y in range(3)] + [(*RING[s % 8], 1) for s in spots]
    steps = [[(s + k * v) % 8 for s, v in zip(start, speed)] for k in range(4)]
    if any(len(set(s)) < len(colors) for s in steps):
        return

    def seen(spots):
        cubes = set(board(spots))
        return all(shown(cubes, (*RING[s], 1)) >= 0.4 for s in spots)

    def picture(spots):
        return dict(t='cubes', c=[[x, y, 0] for x in range(3) for y in range(3)] + [[*RING[s], 1, c] for s, c in zip(spots, colors)], k='w')

    answer = steps[3]
    pool = [[(s + v * d) % 8 for s, v in zip(answer, m)] for m in product((-1, 0, 1), repeat=len(colors)) for d in (1, 2)] + [answer[::-1]]
    r.shuffle(pool)
    wrong = []
    for p in pool:
        if p != answer and p not in wrong and p != steps[2] and len(set(p)) == len(p) and seen(p):
            wrong.append(p)
    if len(wrong) < 3 or not all(map(seen, steps)):
        return
    names = {'o': 'orange', 'b': 'blue'}
    parts = [f'The {names[c]} cube moves {abs(v)} square{"s" if abs(v) > 1 else ""} {"clockwise" if v > 0 else "counterclockwise"} along the edge at each step.' for c, v in zip(colors, speed)]
    add(b, SERIES, 'easy' if len(colors) == 1 else 'difficult', f'The colored cube{"s move" if len(colors) > 1 else " moves"} around the board by the same rule at each step. Which figure comes next?',
        picture(answer), [picture(p) for p in wrong[:3]], f'{" ".join(parts)} One more step gives Figure {{L}}.', dict(t='row', n=4, i=[picture(s) for s in steps[:3]]))


# ---------- 3 x 3 patterns ----------

def values(r, rule, pool):
    """Nine cell values that follow the rule."""
    if rule == 'sum':
        rows = r.sample([(1, 1, 2), (1, 2, 3), (2, 1, 3), (2, 2, 4), (1, 3, 4), (3, 1, 4)], 3)
        return [v for row in rows for v in row]
    v = r.sample(pool, 3)
    way = r.choice([1, 2])
    return [{'same': v[0], 'row': v[y], 'col': v[x], 'latin': v[(x + way * y) % 3]}[rule] for y in range(3) for x in range(3)]


def candidates(v):
    """Values of the last cell under every rule that fits the first eight."""
    out = set()
    if v[0] == v[1] == v[2] and v[3] == v[4] == v[5] and v[6] == v[7]:
        out.add(v[7])
    if v[0] == v[3] == v[6] and v[1] == v[4] == v[7] and v[2] == v[5]:
        out.add(v[5])
    s = set(v[:3])
    if len(s) == 3 and set(v[3:6]) == s and {v[6], v[7]} < s and v[6] != v[7] and len({v[0], v[3], v[6]}) == 3 and len({v[1], v[4], v[7]}) == 3 and v[2] != v[5]:
        out |= s - {v[6], v[7]}
    if isinstance(v[0], int) and v[0] + v[1] == v[2] and v[3] + v[4] == v[5]:
        out.add(v[6] + v[7])
    return out


def matrix(b):
    r = b.rng
    pools = dict(s=['cube', 'cylinder', 'cone', 'pyramid', 'ball'], k=['b', 'o', 'w'], n=[1, 2, 3, 4])
    rules = dict(s=r.choice(['row', 'col', 'latin', 'latin', 'same']), k=r.choice(['row', 'col', 'latin', 'same']), n=r.choice(['row', 'col', 'latin', 'sum', 'same']))
    if sum(x != 'same' for x in rules.values()) < 2:
        return
    v = {a: values(r, rules[a], pools[a]) for a in pools}
    if any(candidates(v[a][:8]) != {v[a][8]} for a in pools):
        return
    cell = lambda i: dict(t='solids', s=v['s'][i], k=v['k'][i], n=v['n'][i])
    answer = cell(8)
    pool = [dict(answer, **{a: x}) for a in pools for x in sorted(set(v[a]) - {answer[a]}, key=str)]
    pool += [cell(i) for i in range(8)]
    r.shuffle(pool)
    wrong = []
    for w in pool:
        if w != answer and w not in wrong:
            wrong.append(w)
    say = dict(s='shape', k='color', n='number of solids')
    how = {'same': 'never changes', 'row': 'stays the same along each row', 'col': 'stays the same down each column',
           'latin': 'appears in three kinds, each once in every row and every column', 'sum': 'follows a sum: the first two cells of a row add up to the third'}
    lines = ' '.join(f'The {say[a]} {how[rules[a]]}.' for a in pools if rules[a] != 'same')
    color = {'b': 'blue', 'o': 'orange', 'w': 'white'}[answer['k']]
    hard = sum(x in ('latin', 'sum') for x in rules.values())
    add(b, MATRIX, ['easy', 'moderate', 'difficult', 'difficult'][hard], 'Which figure completes the pattern? Look along the rows and down the columns.', answer, wrong[:3],
        f'{lines} So the missing cell has {answer["n"]} {color} {answer["s"]}{"s" if answer["n"] > 1 else ""}: Figure {{L}}.', dict(t='grid', i=[cell(i) for i in range(8)]))


def build(bank):
    for topic, makers in ((COUNT, [cube_count]), (TURN, [turn]), (ODD, [odd]), (NET, [net]), (DICE, [dice]), (VIEW, [views]),
                          (SERIES, [growth, spinning, moving]), (MATRIX, [matrix])):
        bank.fill(topic, PER_TOPIC, makers)
