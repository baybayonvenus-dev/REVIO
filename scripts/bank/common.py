"""Shared helpers for the generated REVIO question bank.

Every generator builds original items from templates or from fact tables written for REVIO.
Answers are computed (math, series, filing order, record checks) or taken from the fact table,
never copied from third-party reviewers or past examination papers.
"""
from fractions import Fraction as F
from pathlib import Path
import json
import random

ROOT = Path(__file__).resolve().parents[2]


def key(stem, choices):
    return ' '.join(stem.lower().split()) + '|' + '|'.join(sorted(c.lower().strip() for c in choices))


class Bank:
    def __init__(self, category, seed, existing=()):
        self.category = category
        self.items = []
        self.keys = set(existing)
        self.rng = random.Random(seed)
        self._slots = []

    def count(self, topic=None):
        return len(self.items) if topic is None else sum(1 for q in self.items if q['topic'] == topic)

    def _slot(self):
        # Correct answers cycle through A-D in shuffled blocks, so every letter is used equally.
        if not self._slots:
            self._slots = [0, 1, 2, 3]
            self.rng.shuffle(self._slots)
        return self._slots.pop()

    def add(self, topic, difficulty, stem, answer, distractors, explanation):
        answer = str(answer).strip()
        picked = []
        seen = {answer.lower()}
        for d in distractors:
            d = str(d).strip()
            if d and d.lower() not in seen:
                picked.append(d)
                seen.add(d.lower())
            if len(picked) == 3:
                break
        if len(picked) < 3:
            return False
        choices = picked[:]
        slot = self._slot()
        choices.insert(slot, answer)
        k = key(stem, choices)
        if k in self.keys:
            self._slots.append(slot)
            return False
        assert difficulty in ('easy', 'moderate', 'difficult'), difficulty
        explanation = explanation.replace('..', '.')
        assert len(explanation) >= 20, explanation
        self.keys.add(k)
        self.items.append(dict(category=self.category, topic=topic, difficulty=difficulty, stem=stem,
                               choices=dict(zip('ABCD', choices)), correct_choice='ABCD'[slot],
                               explanation=explanation, in_diagnostic=False))
        return True

    def fill(self, topic, target, makers, limit=200000):
        """Call random template functions until the topic has `target` items."""
        tries = 0
        while self.count(topic) < target:
            tries += 1
            if tries > limit:
                raise RuntimeError(f'{self.category} / {topic}: only {self.count(topic)} of {target} unique items')
            self.rng.choice(makers)(self)


def existing_keys():
    keys = set()
    for path in (ROOT / 'data/reviewers').glob('*.json'):
        if path.name == 'resources.json':
            continue
        for q in json.loads(path.read_text(encoding='utf-8')):
            keys.add(key(q['stem'], q['choices'].values()))
    return keys


def fmt(value):
    """Exact number as text: integers with thousands separators, terminating decimals, else a fraction."""
    value = F(value)
    if value.denominator == 1:
        return f'{value.numerator:,}'
    d = value.denominator
    while d % 2 == 0:
        d //= 2
    while d % 5 == 0:
        d //= 5
    if d == 1:
        text = f'{float(value):,.6f}'.rstrip('0').rstrip('.')
        return text
    return frac(value)


def frac(value):
    value = F(value)
    if value.denominator == 1:
        return f'{value.numerator:,}'
    sign = '-' if value < 0 else ''
    value = abs(value)
    whole, rest = divmod(value.numerator, value.denominator)
    if whole:
        return f'{sign}{whole} {rest}/{value.denominator}'
    return f'{sign}{rest}/{value.denominator}'


def peso(value):
    value = F(value)
    return f'₱{float(value):,.2f}'


def near(answer, rng, extra=(), step=None, positive=True, integer=None):
    """Plausible wrong numbers: listed mistakes first, then nearby values."""
    answer = F(answer)
    integer = answer.denominator == 1 if integer is None else integer
    out = [F(x) for x in extra]
    if step is None:
        step = max(1, round(abs(answer) / 10)) if integer else max(F(1, 4), abs(answer) / 10)
    step = F(step)
    for m in rng.sample([1, -1, 2, -2, 3, -3], 6):
        out.append(answer + m * step)
    good = []
    for x in out:
        if x != answer and x not in good and (not positive or x > 0) and (not integer or x.denominator == 1):
            good.append(x)
    return good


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
    b.items.append(dict(category=b.category, topic=topic, difficulty=difficulty, stem=stem, choices=dict(zip('ABCD', map(str, choices))),
                        correct_choice='ABCD'[slot], explanation=explain.replace('{L}', 'ABCD'[slot]),
                        in_diagnostic=False, figure=figure))
    return True


def write(bank, name):
    path = ROOT / 'data/bank' / f'{name}.json'
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(bank.items, ensure_ascii=False, indent=1) + '\n', encoding='utf-8')
    return path
