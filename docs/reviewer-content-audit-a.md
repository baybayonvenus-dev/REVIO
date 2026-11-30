# Numerical and verbal content audit

Array indices below are zero-based.

## Answer ambiguity

| Bank and index | Stem or identifying text | Finding and fix |
| --- | --- | --- |
| Verbal 31 | “The signed delivery log will ___ the guard's account of when the package arrived.” | The log could corroborate or repudiate the account, depending on its contents. State that the log and the guard give the same arrival time. For example, “The guard reported that the package arrived at 9:15. The signed delivery log also records 9:15. The log will ___ the guard's account.” Keep C, “Corroborate.” |

## Numerical verification and question design

An independent parser recovered the operations and quantities from all 120 stems. Python's exact `Fraction` arithmetic, with integer GCD and LCM calculations, confirmed every keyed value and found four mathematically distinct choices per item. All metadata expressions evaluated to the same values, and review of the explanations found no calculation error.

| Indices | Stem or identifying text | Finding and fix |
| --- | --- | --- |
| 7, 17, 27, 37 | “What is the greatest common divisor of 36 and 60?” and the equivalent stems using 48 and 80, 60 and 100, and 72 and 120 | The keys 12, 16, 20 and 24 are correct. The expressions `12+4*0` through `12+4*3` encode a sequence of generated answers. Use a GCD operation over the stem operands if supported, or `36/3`, `48/3`, `60/3` and `72/3` to match the explanations' common-factor derivation. |
| 7, 17, 37 | The same GCD stems with input pairs 36 and 60, 48 and 80, and 72 and 120 | All distractors are nonintegers. Use plausible integer distractors such as smaller common divisors and a common multiple. Preserve the current correct integer and its key. |
| 0–119 | All numerical items in bank order | The keys follow A, B, C, D repeatedly. Assign a shuffled balanced sequence so a learner cannot infer the next key from the previous item when viewing the bank in order. |

## Verbal wording

I reviewed all 120 verbal stems and choices, including the Filipino vocabulary, grammar and reading items. The following wording changes would make the intended correct answers better supported.

| Index | Stem or identifying text | Finding and fix |
| --- | --- | --- |
| 96 | “Nakatanggap ng maraming basang kahon ang sentro matapos tumulo ang bubong.” | The first sentence says the center received wet boxes. The following sentence reads as though its own boxes got wet. Replace the first sentence with “Nabasa ang ilang kahon sa sentro nang tumulo ang bubong.” Keep A, “Paglipat ng mga kahong tuyo pa.” |
| 97 | “It now asks staff to place orders by nine and prepares extra meals only when deliveries are expected.” | “Deliveries” could mean incoming supplies. Specify demand explicitly with “prepares extra meals only when additional lunch orders are expected.” Keep A, “Planning Canteen Meals Around Demand.” |
| 98 | “What can a reader conclude with certainty?” | The notice supports an expectation of an update. Use “Which conclusion is supported by the announcement?” Keep C, “An update is expected after the inspection.” |

## Follow-up after revisions

- Recomputed all 120 numerical answers from the stems using exact arithmetic. Every key and verification expression matched the corresponding result. All 120 items had four mathematically distinct choices, and each of the 99 items with integer answers offered four integer choices.
- Confirmed that each answer position occurs 30 times and that the revised order has no repeating cycle of length 1 through 15.
- Rechecked the four GCD items. The metadata uses `36/3`, `48/3`, `60/3` and `72/3`, consistent with the common-factor explanations, and the revised distractors differ from the keyed divisors.
- Re-read the revised verbal items and all their choices. Item 31 gives matching timestamps, supporting C. Item 96 describes water leaking onto the boxes already at the center, supporting A. Item 97 specifies expected lunch orders, supporting A. Item 98 asks for a conclusion supported by the notice, supporting C. Each retains a single supported answer.
