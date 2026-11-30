# Analytical and Clerical Ability verification

The two banks contain 240 original civil service practice questions. Each has 120 questions, with 40 questions and five diagnostic items per topic. Each answer letter is correct exactly 30 times per bank.

| Bank | Easy | Moderate | Difficult |
| --- | ---: | ---: | ---: |
| Analytical Ability | 38 | 41 | 41 |
| Clerical Ability | 50 | 40 | 30 |

Number and Letter Series covers constant differences and ratios, alternating sequences, growing differences, sums of preceding terms, and alphabet increments. Logical Reasoning covers scheduling, selection, ranking, conditional arguments, and truth constraints. Data Interpretation uses plain-text counts and asks for totals, means, medians, ranks, percentage changes, and gaps against targets.

Alphabetical Filing specifies how to compare surnames, spaces, prefixes, and given-name ties. Spelling uses a definition to identify the intended word and avoids common accepted variants as distractors. Clerical Checking includes exact copies and pairs with changes to digits, spacing, or letter case.

A separate verification script read the JSON as stored and checked all 240 keyed answers against recalculated series, independently solved logic and data questions, filing order, standard spelling keys, and exact string comparisons. It also checked stem uniqueness, option uniqueness, explanations, topic totals, diagnostic coverage, and answer-letter balance.
