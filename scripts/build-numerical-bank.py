"""Build REVIO's original numerical exercises; all quantities are exact rationals."""
from fractions import Fraction as F
from pathlib import Path
import json
import math
import random

ROOT = Path(__file__).resolve().parents[1]
bank = []
answer_positions = list(range(4)) * 30
random.Random(20261130).shuffle(answer_positions)

def number(value):
    value = F(value)
    if value.denominator == 1:
        return str(value.numerator)
    if 1000 % value.denominator == 0:
        return f"{float(value):.3f}".rstrip('0').rstrip('.')
    return f"{value.numerator}/{value.denominator}"

def add(topic, stem, answer, explanation, difficulty='moderate', unit='', expression=None):
    answer = F(answer)
    delta = F(max(1, round(abs(answer) / 10))) if answer.denominator == 1 else min(F(1), F(1, max(8, answer.denominator)))
    distractors = [answer + delta, answer - delta, answer + 2 * delta]
    options = [answer] + distractors
    offset = answer_positions[len(bank)]
    options = options[-offset:] + options[:-offset] if offset else options
    q = dict(category='Numerical Ability', topic=topic, difficulty=difficulty,
             stem=stem, choices=dict(zip('ABCD', [number(x) + unit for x in options])),
             correct_choice='ABCD'[offset], explanation=explanation,
             in_diagnostic=len(bank) % 5 == 0)
    if expression:
        q['verification'] = dict(expression=expression, value=number(answer), unit=unit)
    bank.append(q)

for k in range(4):
    t = 'Basic Operations'
    a,b,c,d = 84+12*k, 7+k, 9+k, 3+k
    add(t, f'Compute {a} + {b} x {c} - {d * 6} / {d}.', a+b*c-6,
        f'Multiply and divide first: {b} x {c} = {b*c}, and {d*6} / {d} = 6. Then {a} + {b*c} - 6 = {a+b*c-6}.', 'easy', expression=f'{a}+{b}*{c}-{d*6}/{d}')
    add(t, f'Evaluate ({a} - {b}) x {d} + {c}.', (a-b)*d+c,
        f'First evaluate the parentheses: {a} - {b} = {a-b}. Multiply by {d}, then add {c}, giving {(a-b)*d+c}.', 'easy', expression=f'({a}-{b})*{d}+{c}')
    add(t, f'Find the value of -{c} + {b} x (-{d}).', -c-b*d,
        f'A positive times a negative is negative: {b} x (-{d}) = {-b*d}. Adding -{c} gives {-c-b*d}.', 'easy', expression=f'-{c}+{b}*(-{d})')
    add(t, f'Calculate {12+k}.5 + {3+k}.75 - 2.25.', F(14+2*k),
        f'Align the decimal points. {12+k}.50 + {3+k}.75 = {16+2*k}.25; subtracting 2.25 gives {14+2*k}.', 'easy', expression=f'{12+k}.5+{3+k}.75-2.25')
    n = 4+k
    add(t, f'Evaluate {n} squared + 3 cubed - 2 x {n}.', n*n+27-2*n,
        f'Evaluate powers first: {n} squared = {n*n} and 3 cubed = 27. Subtract {2*n} from their sum to get {n*n+27-2*n}.', expression=f'{n}**2+3**3-2*{n}')
    add(t, f'Solve for x: {d}x + {c} = {d*(k+8)+c}.', k+8,
        f'Subtract {c} from both sides to get {d}x = {d*(k+8)}. Divide by {d}: x = {k+8}.', expression=f'({d*(k+8)+c}-{c})/{d}')
    add(t, f'What is the least common multiple of {6+2*k} and {9+3*k}?', math.lcm(6+2*k,9+3*k),
        f'The numbers share a greatest common divisor of {math.gcd(6+2*k,9+3*k)}. Their product divided by that divisor is {math.lcm(6+2*k,9+3*k)}, the least common multiple.', expression=f'{6+2*k}*{9+3*k}/{math.gcd(6+2*k,9+3*k)}')
    add(t, f'What is the greatest common divisor of {36+12*k} and {60+20*k}?', math.gcd(36+12*k,60+20*k),
        f'Both numbers are multiples of {12+4*k}: they equal 3 and 5 times that number. Since 3 and 5 share no factor above 1, the GCD is {12+4*k}.', expression=f'{36+12*k}/3')
    add(t, f'Solve for x: (x - {b}) / {d} = {c}.', b+d*c,
        f'Multiply both sides by {d}: x - {b} = {d*c}. Add {b} to obtain x = {b+d*c}.', 'difficult', expression=f'{b}+{d}*{c}')
    add(t, f'A number divided by {d} gives a quotient of {c} and a remainder of {d-1}. What is the number?', d*c+d-1,
        f'Dividend = divisor x quotient + remainder = {d} x {c} + {d-1} = {d*c+d-1}.', expression=f'{d}*{c}+{d-1}')

for k in range(4):
    t = 'Fractions and Percent'
    p = 10+5*k
    base = 640+80*k
    add(t, f'What is {p}% of {base}?', F(p*base,100),
        f'Convert the percent to a fraction: {p}/100 x {base} = {number(F(p*base,100))}.', 'easy', expression=f'{p}/100*{base}')
    add(t, f'Add 2/{5+k} and 1/{5+k}.', F(3,5+k),
        f'The denominators are equal, so add the numerators: (2 + 1)/{5+k} = {number(F(3,5+k))}.', 'easy', expression=f'2/{5+k}+1/{5+k}')
    add(t, f'Compute 3/4 - 1/{8+4*k}.', F(3,4)-F(1,8+4*k),
        f'Use a common denominator. 3/4 = {6+3*k}/{8+4*k}; subtract 1/{8+4*k} to get {number(F(3,4)-F(1,8+4*k))}.', expression=f'3/4-1/{8+4*k}')
    add(t, f'Find 3/5 of {150+25*k}.', F(3*(150+25*k),5),
        f'Divide {150+25*k} by 5, then multiply by 3: {number(F(150+25*k,5))} x 3 = {90+15*k}.', 'easy', expression=f'3/5*{150+25*k}')
    add(t, f'{p}% of a number is {p*8}. Find the number.', 800,
        f'Let n be the number. ({p}/100)n = {p*8}, so n = {p*8} x 100 / {p} = 800.', expression=f'{p*8}*100/{p}')
    price = 1200+200*k
    add(t, f'An item costs PHP {price} before a {p}% discount. What is its sale price?', F(price*(100-p),100),
        f'The buyer pays {100-p}% of the original price: {price} x {100-p}/100 = PHP {number(F(price*(100-p),100))}.', unit=' pesos', expression=f'{price}*{100-p}/100')
    old = 200+40*k
    add(t, f'A monthly count rises from {old} to {old*5//4}. What is the percent increase?', 25,
        f'The increase is {old//4}. Divide by the original {old}, then multiply by 100: 25%.', unit='%', expression=f'({old*5//4}-{old})/{old}*100')
    add(t, f'Compute (2/{3+k}) / (4/{5+k}).', F(2,3+k)/F(4,5+k),
        f'Divide by a fraction by multiplying by its reciprocal: (2/{3+k}) x ({5+k}/4) = {number(F(2,3+k)/F(4,5+k))}.', expression=f'(2/{3+k})/(4/{5+k})')
    add(t, f'A price of PHP {price} receives a 10% discount followed by another {p}% discount on the reduced price. Find the final price.', F(price*90*(100-p),10000),
        f'Apply successive discounts multiplicatively: {price} x 0.90 x {number(F(100-p,100))} = PHP {number(F(price*90*(100-p),10000))}. Do not simply add the discount percentages.', 'difficult', unit=' pesos', expression=f'{price}*90/100*{100-p}/100')
    add(t, f'A quantity decreases by {p}% from {base}. What percent increase on the reduced amount restores the original quantity? Give the exact value.', F(p*100,100-p),
        f'The loss is {number(F(base*p,100))} and the reduced base is {number(F(base*(100-p),100))}. Divide loss by reduced base and multiply by 100: {number(F(p*100,100-p))}%.', 'difficult', unit='%', expression=f'{p}/(100-{p})*100')

for k in range(4):
    t = 'Word Problems'
    r = 30+5*k
    add(t, f'A typist finishes {r*3} forms in 3 hours. At the same rate, how many forms will be finished in 7 hours?', r*7,
        f'The hourly rate is {r*3}/3 = {r} forms. Multiply by 7 hours to obtain {r*7} forms.', 'easy', unit=' forms', expression=f'{r*3}/3*7')
    speed = 45+10*k
    add(t, f'A vehicle travels at {speed} km/h for 2 hours and 20 minutes. How far does it travel?', F(speed*7,3),
        f'Convert 20 minutes to 1/3 hour. Distance = speed x time = {speed} x 7/3 = {number(F(speed*7,3))} km.', unit=' km', expression=f'{speed}*(2+20/60)')
    add(t, f'A team of {4+k} workers completes a job in 12 days. How many days would {2*(4+k)} equally productive workers need?', 6,
        f'Total work is {(4+k)*12} worker-days. Divide by {2*(4+k)} workers to obtain 6 days, assuming equal productivity.', expression=f'{4+k}*12/{2*(4+k)}')
    total = (5+k)*12
    add(t, f'A fund of PHP {total} is split in the ratio 2:{3+k}. How much goes to the smaller share?', 24,
        f'The total has {5+k} ratio parts, each worth PHP 12. The smaller share is 2 x 12 = PHP 24.', unit=' pesos', expression=f'{total}/(2+{3+k})*2')
    age = 12+2*k
    add(t, f'A parent is now 3 times as old as a child aged {age}. After {age} years, how old will the parent be?', 4*age,
        f'The parent is currently 3 x {age} = {3*age}. After another {age} years, the age is {4*age}.', 'easy', unit=' years', expression=f'3*{age}+{age}')
    cost = 18+3*k
    add(t, f'Five identical notebooks cost PHP {cost*5}. How much do 8 notebooks cost at the same unit price?', 8*cost,
        f'Unit price = {cost*5}/5 = PHP {cost}. Eight notebooks cost 8 x {cost} = PHP {8*cost}.', 'easy', unit=' pesos', expression=f'{cost*5}/5*8')
    length,width=14+2*k,8+k
    add(t, f'A rectangular room is {length} m long and {width} m wide. What is its perimeter?', 2*(length+width),
        f'The perimeter is twice the sum of length and width: 2 x ({length} + {width}) = {2*(length+width)} m.', unit=' m', expression=f'2*({length}+{width})')
    scores=[70+k,75+k,80+k,85+k]
    target=80+k
    answer=5*target-sum(scores)
    add(t, f'A learner scores {", ".join(map(str,scores))} in four tests. What fifth score is needed for an average of {target}?', answer,
        f'Five scores must total 5 x {target} = {5*target}. The first four total {sum(scores)}, so the fifth must be {answer}.', 'difficult', expression=f'5*{target}-({"+".join(map(str,scores))})')
    red,blue=3+k,7+k
    add(t, f'A bag contains {red} red and {blue} blue tokens. One is drawn at random. What is the probability it is red?', F(red,red+blue),
        f'There are {red} favorable tokens out of {red+blue} equally likely tokens. The probability is {number(F(red,red+blue))}.', expression=f'{red}/({red}+{blue})')
    principal,rate=5000+1000*k,4+k
    add(t, f'Using simple interest, how much interest does PHP {principal} earn at {rate}% per year over 3 years?', F(principal*rate*3,100),
        f'Simple interest = principal x annual rate x years = {principal} x {rate}/100 x 3 = PHP {number(F(principal*rate*3,100))}.', 'difficult', unit=' pesos', expression=f'{principal}*{rate}/100*3')

assert len(bank) == 120
assert len({q['stem'] for q in bank}) == 120
for q in bank:
    assert len(set(q['choices'].values())) == 4
out = ROOT / 'data/reviewers/numerical.json'
out.parent.mkdir(parents=True, exist_ok=True)
out.write_text(json.dumps(bank, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
print('Built 120 original numerical questions, 40 per topic; 30 answers per letter.')
