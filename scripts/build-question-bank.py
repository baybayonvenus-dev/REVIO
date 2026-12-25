"""Build the generated REVIO question bank (data/bank/*.json).

Usage: python scripts/build-question-bank.py [subject ...]
Deterministic: the same seed always produces the same questions, so rebuilding is safe.
Import into the database with: php scripts/import-bank.php
"""
from pathlib import Path
import sys

sys.path.insert(0, str(Path(__file__).resolve().parent / 'bank'))
from common import Bank, existing_keys, write  # noqa: E402
import abstract, analytical, assumptions, charts, clerical, general, numerical, verbal  # noqa: E402

SUBJECTS = {
    'verbal': ('Verbal Ability', verbal, 20261201),
    'numerical': ('Numerical Ability', numerical, 20261202),
    'analytical': ('Analytical Ability', analytical, 20261203),
    'clerical': ('Clerical Ability', clerical, 20261204),
    'general': ('General Information', general, 20261205),
    'logic': ('Abstract Reasoning', abstract, 20261227),
    'charts': ('Analytical Ability', charts, 20261225),
    'assumptions': ('Analytical Ability', assumptions, 20261226),
}

existing = existing_keys()
total = 0
for name in sys.argv[1:] or SUBJECTS:
    category, module, seed = SUBJECTS[name]
    bank = Bank(category, seed, existing)
    module.build(bank)
    write(bank, name)
    total += bank.count()
    topics = {}
    for q in bank.items:
        topics[q['topic']] = topics.get(q['topic'], 0) + 1
    print(f'{name}: {bank.count()} questions ' + ', '.join(f'{t} {n}' for t, n in topics.items()))
print(f'Total generated: {total}')
