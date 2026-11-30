"""Verbal Ability: vocabulary, analogies, grammar rules, and notices whose answers come from the text."""
import datetime as dt

VO, GR, RC = 'Vocabulary', 'Grammar and Correct Usage', 'Reading Comprehension'

# word | synonym | antonym ('-' = none) | part of speech | meaning group (distractors never share a group)
ENGLISH = '''abundant|plentiful|scarce|adj|quantity
ample|sufficient|insufficient|adj|quantity
meager|scanty|ample|adj|quantity
vast|immense|tiny|adj|size
colossal|enormous|minuscule|adj|size
brief|short|lengthy|adj|duration
rapid|swift|slow|adj|speed
sluggish|slow|brisk|adj|speed
prompt|punctual|late|adj|timeliness
candid|frank|evasive|adj|honesty
sincere|genuine|hypocritical|adj|honesty
deceitful|dishonest|truthful|adj|honesty
benevolent|kind|malevolent|adj|kindness
compassionate|sympathetic|callous|adj|kindness
cordial|friendly|hostile|adj|friendliness
amiable|pleasant|disagreeable|adj|friendliness
hospitable|welcoming|unfriendly|adj|friendliness
courageous|brave|cowardly|adj|courage
timid|shy|bold|adj|courage
audacious|daring|timid|adj|courage
astute|shrewd|foolish|adj|intelligence
competent|capable|incompetent|adj|ability
proficient|skilled|inept|adj|ability
arduous|difficult|easy|adj|difficulty
strenuous|demanding|effortless|adj|difficulty
lucid|clear|obscure|adj|clarity
ambiguous|vague|explicit|adj|clarity
concise|succinct|wordy|adj|wordiness
crucial|vital|trivial|adj|importance
paramount|supreme|minor|adj|importance
frequent|common|rare|adj|frequency
sporadic|occasional|constant|adj|frequency
affluent|wealthy|impoverished|adj|wealth
destitute|penniless|rich|adj|wealth
frugal|thrifty|wasteful|adj|spending
extravagant|lavish|economical|adj|spending
elated|overjoyed|dejected|adj|happiness
melancholy|sad|cheerful|adj|happiness
jovial|merry|gloomy|adj|happiness
irate|furious|calm|adj|anger
serene|tranquil|agitated|adj|calmness
placid|peaceful|turbulent|adj|calmness
robust|sturdy|frail|adj|strength
feeble|weak|strong|adj|strength
durable|long-lasting|flimsy|adj|strength
initial|first|final|adj|sequence
obsolete|outdated|modern|adj|age
ancient|very old|recent|adj|age
novel|original|conventional|adj|novelty
loyal|faithful|treacherous|adj|loyalty
diligent|hardworking|lazy|adj|effort
indolent|idle|industrious|adj|effort
humble|modest|arrogant|adj|pride
generous|charitable|stingy|adj|generosity
miserly|tight-fisted|bountiful|adj|generosity
orderly|neat|chaotic|adj|tidiness
meticulous|thorough|careless|adj|care
negligent|remiss|careful|adj|care
conspicuous|noticeable|hidden|adj|visibility
obvious|evident|subtle|adj|visibility
certain|sure|doubtful|adj|certainty
hazardous|dangerous|safe|adj|safety
secure|protected|vulnerable|adj|safety
lethal|deadly|harmless|adj|safety
wholesome|healthful|harmful|adj|health
expensive|costly|cheap|adj|cost
exorbitant|excessive|reasonable|adj|cost
formal|official|casual|adj|formality
boisterous|noisy|quiet|adj|noise
tolerant|open-minded|bigoted|adj|tolerance
lenient|permissive|strict|adj|strictness
stringent|rigorous|lax|adj|strictness
rigid|stiff|flexible|adj|flexibility
hasty|rash|deliberate|adj|haste
reckless|heedless|prudent|adj|haste
cautious|wary|careless|adj|haste
fragile|delicate|sturdy|adj|strength
vivid|bright|dull|adj|brightness
fertile|productive|barren|adj|fertility
arid|dry|wet|adj|moisture
genuine|authentic|fake|adj|authenticity
legitimate|lawful|illegal|adj|legality
illicit|unlawful|legal|adj|legality
optional|voluntary|mandatory|adj|requirement
compulsory|required|optional|adj|requirement
vacant|empty|occupied|adj|occupancy
eminent|distinguished|unknown|adj|fame
tedious|boring|exciting|adj|interest
fascinating|captivating|dull|adj|interest
optimistic|hopeful|pessimistic|adj|outlook
reluctant|unwilling|eager|adj|willingness
obedient|compliant|defiant|adj|obedience
mutual|shared|one-sided|adj|sharing
unanimous|united|divided|adj|agreement
artificial|man-made|natural|adj|nature
innate|inborn|acquired|adj|origin
temporary|short-term|permanent|adj|permanence
gradual|steady|sudden|adj|pace
complex|complicated|simple|adj|complexity
intricate|elaborate|plain|adj|complexity
precise|exact|approximate|adj|accuracy
accurate|correct|erroneous|adj|accuracy
relevant|pertinent|irrelevant|adj|relevance
superfluous|unnecessary|essential|adj|necessity
indispensable|essential|unnecessary|adj|necessity
impartial|unbiased|biased|adj|fairness
vigilant|watchful|inattentive|adj|attention
oblivious|unaware|mindful|adj|attention
hostile|antagonistic|amicable|adj|friendliness
transparent|open|secretive|adj|openness
punctual|on time|tardy|adj|timeliness
abandon|forsake|retain|verb|leaving
relinquish|surrender|keep|verb|leaving
accelerate|hasten|decelerate|verb|speed
augment|increase|reduce|verb|amount
diminish|lessen|intensify|verb|amount
commence|begin|conclude|verb|start
terminate|end|initiate|verb|start
approve|endorse|reject|verb|approval
accept|embrace|decline|verb|approval
prohibit|forbid|allow|verb|permission
conceal|hide|reveal|verb|hiding
expand|enlarge|shrink|verb|size
acquire|obtain|lose|verb|getting
comply|conform|defy|verb|obedience
assemble|gather|disperse|verb|gathering
convene|summon|adjourn|verb|gathering
praise|commend|criticize|verb|praise
condemn|denounce|applaud|verb|praise
reprimand|scold|compliment|verb|praise
construct|build|demolish|verb|building
deteriorate|worsen|improve|verb|condition
enhance|improve|impair|verb|condition
hinder|obstruct|facilitate|verb|help
postpone|defer|-|verb|delay
scrutinize|examine|overlook|verb|examination
neglect|disregard|-|verb|examination
mitigate|alleviate|aggravate|verb|severity
exaggerate|overstate|understate|verb|statement
emulate|imitate|-|verb|copying
abolish|eliminate|establish|verb|existence
eradicate|wipe out|-|verb|existence
ascend|climb|descend|verb|direction
retreat|withdraw|advance|verb|movement
advocate|support|oppose|verb|support
vindicate|exonerate|accuse|verb|blame
encourage|inspire|discourage|verb|motivation
rescind|revoke|enact|verb|law
emancipate|free|enslave|verb|freedom
detain|hold|release|verb|freedom
consolidate|merge|divide|verb|joining
segregate|separate|integrate|verb|joining
deplete|exhaust|replenish|verb|supply
squander|waste|save|verb|spending
verify|confirm|disprove|verb|truth
comprehend|understand|misunderstand|verb|understanding
contemplate|ponder|-|verb|thinking
evade|avoid|confront|verb|avoidance
amend|revise|-|verb|change
fabricate|invent|-|verb|making
anomaly|irregularity|norm|noun|normality
consensus|agreement|disagreement|noun|agreement
dispute|quarrel|accord|noun|agreement
fatigue|exhaustion|vigor|noun|energy
scarcity|shortage|abundance|noun|quantity
surplus|excess|deficit|noun|quantity
candor|frankness|deceit|noun|honesty
integrity|honesty|corruption|noun|honesty
hostility|antagonism|goodwill|noun|friendliness
apathy|indifference|enthusiasm|noun|interest
prosperity|affluence|poverty|noun|wealth
adversity|hardship|good fortune|noun|fortune
merit|virtue|flaw|noun|quality
obstacle|barrier|-|noun|hindrance
ally|partner|adversary|noun|alliance
novice|beginner|expert|noun|experience
diligence|industry|laziness|noun|effort
remedy|cure|-|noun|cure
fallacy|misconception|truth|noun|truth
discrepancy|inconsistency|consistency|noun|consistency
liability|obligation|asset|noun|finance
compensation|payment|-|noun|pay
modesty|humility|vanity|noun|pride
tranquility|calmness|turmoil|noun|calmness
chaos|disorder|order|noun|tidiness
ambiguity|vagueness|clarity|noun|clarity
brevity|conciseness|wordiness|noun|wordiness
predicament|plight|-|noun|problem
hazard|danger|-|noun|safety
benefit|advantage|disadvantage|noun|advantage
precaution|safeguard|-|noun|safety
endorsement|approval|disapproval|noun|approval
fluctuation|variation|stability|noun|change'''

FILIPINO = '''masipag|masigasig|tamad|adj|sikap
matapang|magiting|duwag|adj|tapang
maganda|marikit|pangit|adj|ganda
mayaman|maykaya|mahirap|adj|yaman
dukha|maralita|-|adj|yaman
maliit|munti|malaki|adj|laki
mabilis|matulin|mabagal|adj|bilis
masaya|maligaya|malungkot|adj|saya
tahimik|payapa|maingay|adj|ingay
matalino|marunong|mangmang|adj|talino
mabait|mabuti|masama|adj|bait
mataas|matayog|mababa|adj|taas
malawak|maluwang|makitid|adj|lawak
maliwanag|maaliwalas|madilim|adj|liwanag
madalas|-|bihira|adj|dalas
mapagbigay|bukas-palad|maramot|adj|bigay
matipid|masinop|magastos|adj|gastos
tapat|matuwid|taksil|adj|katapatan
mapagkumbaba|mababang-loob|mayabang|adj|kayabangan
masunurin|-|suwail|adj|pagsunod
maingat|-|pabaya|adj|ingat
masigla|buhay na buhay|matamlay|adj|sigla
mahinahon|kalmado|magagalitin|adj|hinahon
dalisay|wagas|marumi|adj|linis
payak|simple|marangya|adj|dangya
masagana|-|salat|adj|sagana
bantog|tanyag|di-kilala|adj|katanyagan
mailap|-|maamo|adj|amo
malamig|maginaw|mainit|adj|lamig
balisa|nababahala|panatag|adj|kapanatagan
matiwasay|mapayapa|magulo|adj|kapayapaan
matarik|-|patag|adj|tarik
malalim|-|mababaw|adj|lalim
masikip|makipot|maluwag|adj|sikip
mabango|-|mabaho|adj|amoy
malambot|-|matigas|adj|lambot
magaan|-|mabigat|adj|bigat
dakila|marangal|hamak|adj|dangal
kupas|-|matingkad|adj|kulay
sakim|ganid|-|adj|bigay
mahinhin|mayumi|magaslaw|adj|hinhin
makisig|matikas|-|adj|tikas
tampalasan|walang-galang|magalang|adj|galang
pagal|pagod|-|adj|pagod
lunggati|mithiin|-|noun|mithi
pighati|dalamhati|ligaya|noun|lungkot
salapi|pera|-|noun|pera
dunong|karunungan|kamangmangan|noun|dunong
gunita|alaala|-|noun|alaala
tagumpay|-|kabiguan|noun|tagumpay
pagkakaisa|-|pagkakawatak-watak|noun|isa
katapatan|-|kataksilan|noun|katapatan
yamot|inis|-|noun|inis
huwaran|modelo|-|noun|modelo
anluwage|karpintero|-|noun|trabaho
pagsamo|pakiusap|-|noun|pakiusap
kasipagan|-|katamaran|noun|sikap
kaligayahan|kasiyahan|kalungkutan|noun|saya'''


# Meaning groups that overlap are merged, so a distractor can never be a second correct answer.
MERGE = {'frequency': 'wealth', 'quantity': 'wealth', 'fortune': 'wealth', 'haste': 'care', 'attention': 'care', 'anger': 'calmness',
         'tidiness': 'calmness', 'outlook': 'happiness', 'kindness': 'agreement', 'friendliness': 'agreement', 'consistency': 'agreement',
         'complexity': 'difficulty', 'visibility': 'clarity', 'duration': 'wordiness', 'necessity': 'importance', 'requirement': 'importance',
         'flexibility': 'strictness', 'health': 'safety', 'pace': 'speed', 'timeliness': 'speed', 'novelty': 'age', 'permanence': 'age',
         'tolerance': 'fairness', 'brightness': 'interest', 'energy': 'interest', 'size': 'amount', 'permission': 'approval', 'law': 'approval',
         'support': 'approval', 'help': 'approval', 'severity': 'condition', 'existence': 'start', 'gathering': 'joining', 'leaving': 'possession',
         'getting': 'possession', 'supply': 'possession', 'spending': 'possession', 'thinking': 'examination', 'understanding': 'examination',
         'direction': 'movement', 'truth': 'honesty', 'advantage': 'quality',
         'lungkot': 'saya', 'sagana': 'yaman', 'dangya': 'yaman', 'galang': 'bait', 'dangal': 'bait', 'ingay': 'kapayapaan',
         'hinahon': 'kapayapaan', 'kapanatagan': 'kapayapaan', 'sigla': 'sikap', 'pagod': 'sikap', 'ingat': 'sikap', 'gastos': 'bigay',
         'hinhin': 'kayabangan', 'lawak': 'laki', 'sikip': 'laki', 'lalim': 'taas', 'tarik': 'taas', 'kulay': 'liwanag'}


def table(text):
    rows = [dict(zip(['word', 'syn', 'ant', 'pos', 'group'], line.split('|'))) for line in text.strip().splitlines()]
    for row in rows:
        row['group'] = MERGE.get(row['group'], row['group'])
    return rows


def vocab(b, rows, syn_stem, ant_stem, why_syn, why_ant):
    r = b.rng
    for row in rows:
        for kind, stem in (('syn', syn_stem), ('ant', ant_stem)):
            ans = row[kind]
            if ans == '-':
                continue
            pool = [x for x in rows if x['pos'] == row['pos'] and x['group'] != row['group']]
            words = []
            for x in r.sample(pool, len(pool)):
                w = x[r.choice(['syn', 'ant', 'word'])]
                if w != '-' and w not in (row['word'], row['syn'], row['ant']) and w not in words:
                    words.append(w)
                if len(words) == 3:
                    break
            diff = 'easy' if len(row['word']) <= 6 else 'moderate' if len(row['word']) <= 9 else 'difficult'
            word = row['word'].upper()
            why = (why_syn if kind == 'syn' else why_ant).format(w=row['word'], a=ans)
            b.add(VO, diff, stem.format(w=word), ans, words, why)


ANALOGIES = {
    'a worker and the tool used': 'carpenter:hammer painter:brush surgeon:scalpel farmer:plow tailor:sewing_machine barber:razor photographer:camera mason:trowel fisherman:net astronomer:telescope writer:pen biologist:microscope',
    'a worker and the place of work': 'teacher:classroom doctor:hospital chef:kitchen pilot:cockpit judge:courtroom librarian:library actor:stage mechanic:garage scientist:laboratory miner:mine teller:bank sailor:ship',
    'an animal and its young': 'cat:kitten dog:puppy cow:calf horse:foal sheep:lamb goat:kid frog:tadpole deer:fawn bear:cub duck:duckling goose:gosling kangaroo:joey',
    'an animal and its group': 'fish:school wolf:pack bird:flock cattle:herd bee:swarm lion:pride whale:pod ant:colony goose:gaggle kitten:litter',
    'a part and its whole': 'page:book petal:flower finger:hand key:keyboard branch:tree wheel:car room:house chapter:novel player:team soldier:army toe:foot slice:loaf',
    'opposites': 'hot:cold early:late ancient:modern expand:shrink generous:stingy victory:defeat accept:reject increase:decrease arrive:depart praise:criticize rigid:flexible scarce:abundant',
    'words with the same meaning': 'big:large quick:fast begin:start brave:courageous happy:joyful error:mistake choose:select end:finish rich:wealthy tired:weary smart:intelligent help:assist',
    'a weaker and a stronger degree': 'warm:hot cool:cold tired:exhausted happy:ecstatic drizzle:downpour breeze:gale whisper:shout glance:stare like:love dislike:hate hungry:starving damp:soaked',
    'an object and its use': 'knife:cut pen:write broom:sweep oven:bake key:unlock needle:sew shovel:dig eraser:erase ladder:climb scale:weigh lamp:illuminate camera:photograph',
    'a material and a product made from it': 'wool:sweater wood:table clay:pot flour:bread leather:shoes cotton:shirt milk:cheese sand:glass paper:notebook rubber:tire gold:ring grapes:raisins',
    'a cause and its effect': 'fire:smoke drought:famine virus:infection exercise:fitness study:knowledge friction:heat neglect:decay practice:skill carelessness:accident heat:evaporation',
    'a country and its capital': 'Philippines:Manila Japan:Tokyo Thailand:Bangkok Vietnam:Hanoi Indonesia:Jakarta Malaysia:Kuala_Lumpur South_Korea:Seoul France:Paris Italy:Rome Egypt:Cairo Australia:Canberra Canada:Ottawa',
}
PAIRS = {rel: [tuple(w.replace('_', ' ') for w in p.split(':')) for p in s.split()] for rel, s in ANALOGIES.items()}
EXCLUSIVE = {'an animal and its young', 'an animal and its group', 'a country and its capital', 'opposites', 'words with the same meaning',
             'a weaker and a stronger degree', 'a worker and the place of work'}
PARTNERS = {}
for rel, ps in PAIRS.items():
    for a, c in ps:
        PARTNERS.setdefault(a.lower(), set()).add(c.lower())


def analogy(b):
    r = b.rng
    rel = r.choice(list(PAIRS))
    (a, bb), (c, d) = r.sample(PAIRS[rel], 2)
    # Same-relation distractors only where each first word has exactly one fitting partner.
    same = [y for x, y in PAIRS[rel] if y not in (bb, d)] if rel in EXCLUSIVE else []
    other = [y for rr, ps in PAIRS.items() if rr != rel for x, y in ps]
    banned = PARTNERS.get(c.lower(), set()) | {a.lower(), bb.lower(), c.lower(), d.lower()}
    wrong = [w for w in r.sample(same, min(2, len(same))) + r.sample(other, 6) if w.lower() not in banned]
    cap = lambda s: s.upper()
    b.add(VO, 'moderate', f'{cap(a)} : {cap(bb)} :: {cap(c)} : ___', d, wrong,
          f'The pairs show {rel}: {a} → {bb}, so {c} → {d}.')


# ---------- Grammar ----------
PERSON_S = ['Each of the applicants', 'Every clerk and typist', 'Neither of the supervisors', 'Either the manager or the clerk',
            'Everyone in the office', 'Nobody among the staff', 'One of the employees', 'The teacher, along with her students,',
            'The mayor, together with the councilors,', 'The cashier, as well as the guards,', 'Somebody from the accounting unit',
            'Each employee', 'Neither the clerks nor the manager', 'Either the drivers or the dispatcher', 'The head of the two divisions']
PERSON_P = ['Both the manager and the clerk', 'Neither the manager nor the clerks', 'Either the director or the assistants',
            'Several of the applicants', 'Many of the employees', 'Few of the trainees', 'The people in the lobby', 'The police',
            'The employees who passed the test', 'A number of applicants', 'My cousin and I', 'The members of the board']
PERSON_V = [('is', 'are', 'being', 'to be', 'ready for the inspection.'), ('has', 'have', 'having', 'to have', 'a copy of the new memo.'),
            ('was', 'were', 'being', 'to be', 'late for the flag ceremony yesterday.'), ('needs', 'need', 'needing', 'to need', 'approval from the director.'),
            ('submits', 'submit', 'submitting', 'to submit', 'the report every Friday.'), ('does', 'do', 'doing', 'to do', 'the inventory every quarter.')]
THING_S = ['The list of requirements', 'The box of documents', 'The bundle of folders', 'Every form and envelope', 'Neither the printers nor the scanner',
           'The stack of old newspapers', 'Each of the computers', 'The set of keys']
THING_P = ['The files on the desk', 'Both the printer and the scanner', 'Several of the reports', 'Many of the forms', 'Neither the scanner nor the printers',
           'The documents in the cabinet', 'Few of the computers', 'The results of the survey']
THING_V = [('is', 'are', 'being', 'to be', 'on the shelf near the door.'), ('was', 'were', 'being', 'to be', 'delivered this morning.'),
           ('needs', 'need', 'needing', 'to need', 'to be updated.'), ('seems', 'seem', 'seeming', 'to seem', 'incomplete.')]
FIXED = [('Mathematics', True, 'my favorite subject.'), ('Economics', True, 'required for the course.'), ('The news about the merger', True, 'surprising.'),
         ('The quality of the reports', True, 'improving.'), ('The number of complaints', True, 'decreasing.'), ('Ten kilometers', True, 'a long distance to walk.'),
         ('A pair of scissors', True, 'in the drawer.'), ('The scissors', False, 'in the drawer.'), ('The statistics in this report', False, 'outdated.'),
         ('Fifty pesos', True, 'enough for the fare.'), ('Measles', True, 'a contagious disease.'), ('The jeans on the rack', False, 'on sale.')]
RULES = {'Each': '"Each" is singular.', 'Everyone': 'Indefinite pronouns like "everyone" are singular.', 'Every': '"Every ... and ..." takes a singular verb.', 'Neither of': '"Neither of" is singular.',
         'Either the manager or the clerk': 'With "either ... or", the verb agrees with the nearer subject (clerk, singular).',
         'Everyone': 'Indefinite pronouns like "everyone" are singular.', 'Nobody': '"Nobody" is singular.', 'One of': 'The subject is "one", which is singular.',
         'along with': 'Phrases like "along with", "together with", and "as well as" do not change a singular subject.',
         'together with': 'Phrases like "together with" do not change a singular subject.', 'as well as': 'Phrases like "as well as" do not change a singular subject.',
         'Somebody': '"Somebody" is singular.', 'Neither the clerks nor the manager': 'With "neither ... nor", the verb agrees with the nearer subject (manager, singular).',
         'Either the drivers or the dispatcher': 'With "either ... or", the verb agrees with the nearer subject (dispatcher, singular).',
         'The head of': 'The subject is "head" (singular); "of the two divisions" does not change it.',
         'Both': '"Both ... and" joins two subjects, so the verb is plural.', 'Neither the manager nor the clerks': 'With "neither ... nor", the verb agrees with the nearer subject (clerks, plural).',
         'Either the director or the assistants': 'With "either ... or", the verb agrees with the nearer subject (assistants, plural).',
         'Several': '"Several" is plural.', 'Many': '"Many" is plural.', 'Few': '"Few" is plural.', 'The people': '"People" is plural.', 'The police': '"Police" takes a plural verb.',
         'The employees': 'The subject "employees" is plural.', 'A number of': '"A number of" means "many" and takes a plural verb.', 'My cousin and I': 'Two subjects joined by "and" take a plural verb.',
         'The members': 'The subject "members" is plural.', 'The list': 'The subject is "list" (singular); "of requirements" does not change it.',
         'The box': 'The subject is "box" (singular).', 'The bundle': 'The subject is "bundle" (singular).', 'Neither the printers nor the scanner': 'The verb agrees with the nearer subject (scanner, singular).',
         'The stack': 'The subject is "stack" (singular).', 'The set': 'The subject is "set" (singular).', 'The files': 'The subject "files" is plural.',
         'The documents': 'The subject "documents" is plural.', 'Neither the scanner nor the printers': 'The verb agrees with the nearer subject (printers, plural).',
         'The results': 'The subject "results" is plural.', 'The number of': '"The number of" refers to one number, so it is singular.',
         'Ten kilometers': 'A distance treated as one amount takes a singular verb.', 'Fifty pesos': 'An amount of money treated as one sum takes a singular verb.',
         'Mathematics': 'Subjects ending in -s, like mathematics, are singular.', 'Economics': 'Subjects ending in -s, like economics, are singular.',
         'Measles': 'Diseases ending in -s, like measles, are singular.', 'The news': '"News" is singular.', 'A pair of': 'The subject is "pair" (singular).',
         'The scissors': '"Scissors" without "a pair of" is plural.', 'The jeans': '"Jeans" is always plural.',
         'The statistics': '"Statistics" meaning figures or data is plural.', 'The quality': 'The subject is "quality" (singular).'}


def rule_for(subject, singular):
    for k, v in RULES.items():
        if subject.startswith(k) or k in subject:
            return v
    return 'The subject is singular, so the verb is singular.' if singular else 'The subject is plural, so the verb is plural.'


def sva(b):
    r = b.rng
    kind = r.choice(['p', 'p', 't', 'f'])
    if kind == 'f':
        subj, singular, tail = r.choice(FIXED)
        verbs = ('is', 'are', 'being', 'to be', tail)
    else:
        sing, plur, verbs_list = (PERSON_S, PERSON_P, PERSON_V) if kind == 'p' else (THING_S, THING_P, THING_V)
        singular = r.random() < 0.5
        subj = r.choice(sing if singular else plur)
        verbs = r.choice(verbs_list)
    ans = verbs[0] if singular else verbs[1]
    wrong = [verbs[1] if singular else verbs[0], verbs[2], verbs[3]]
    b.add(GR, 'moderate', f'Choose the verb that correctly completes the sentence: {subj} ___ {verbs[4]}', ans, wrong,
          f'{rule_for(subj, singular)} The correct verb is "{ans}".')


def sentence_check(b):
    r = b.rng
    def sent(correct):
        singular = r.random() < 0.5
        subj = r.choice(PERSON_S if singular else PERSON_P)
        v = r.choice(PERSON_V)
        verb = v[0] if singular == correct else v[1]
        return f'{subj} {verb} {v[4]}', subj, singular
    good, subj, singular = sent(True)
    wrong = [sent(False)[0] for _ in range(3)]
    b.add(GR, 'difficult', 'Which sentence is grammatically correct?', good, wrong,
          f'In the correct sentence, the verb agrees with its subject: {rule_for(subj, singular)} The other sentences pair a subject with a verb of the wrong number.')


VERBS = [l.split('|') for l in '''check|checked|checked|checks|checking|the attendance sheet
submit|submitted|submitted|submits|submitting|the monthly report
prepare|prepared|prepared|prepares|preparing|the payroll
review|reviewed|reviewed|reviews|reviewing|the contracts
file|filed|filed|files|filing|the old records
sign|signed|signed|signs|signing|the purchase request
deliver|delivered|delivered|delivers|delivering|the mail
collect|collected|collected|collects|collecting|the fees
encode|encoded|encoded|encodes|encoding|the survey results
print|printed|printed|prints|printing|the certificates
scan|scanned|scanned|scans|scanning|the documents
update|updated|updated|updates|updating|the inventory
write|wrote|written|writes|writing|the minutes of the meeting
send|sent|sent|sends|sending|the notices
take|took|taken|takes|taking|the attendance
give|gave|given|gives|giving|the instructions
bring|brought|brought|brings|bringing|the folders
teach|taught|taught|teaches|teaching|the new hires
buy|bought|bought|buys|buying|the office supplies
lead|led|led|leads|leading|the orientation
choose|chose|chosen|chooses|choosing|the venue
drive|drove|driven|drives|driving|the service vehicle
meet|met|met|meets|meeting|the visitors
keep|kept|kept|keeps|keeping|the logbook
pay|paid|paid|pays|paying|the utility bills
begin|began|begun|begins|beginning|the audit
draw|drew|drawn|draws|drawing|the floor plan
speak|spoke|spoken|speaks|speaking|to the applicants
find|found|found|finds|finding|the missing receipt
break|broke|broken|breaks|breaking|the seal of the ballot box'''.splitlines()]
PEOPLE = ['Ana', 'Mr. Cruz', 'Ms. Reyes', 'the clerk', 'the supervisor', 'Liza', 'Engr. Santos', 'the cashier', 'Dr. Lim', 'the secretary',
          'Paolo', 'the records officer', 'Mrs. Garcia', 'the intern', 'Atty. Ramos']


def tense(b):
    r = b.rng
    base, past, pp, s3, ing, obj = r.choice(VERBS)
    who = r.choice(PEOPLE)
    Who = who[0].upper() + who[1:]
    form = r.choice(['past', 'habit', 'now', 'future_perfect', 'future', 'perfect'])
    if form == 'past':
        stem, ans, wrong, why = f'Yesterday, {who} ___ {obj}.', past, [s3, f'will {base}', f'will have {pp}'], '"Yesterday" signals a finished past action, so the simple past is needed.'
    elif form == 'habit':
        stem, ans, wrong, why = f'Every morning, {who} ___ {obj}.', s3, [base, f'will have {pp}', ing], '"Every morning" signals a habit; a singular subject takes the simple present with -s.'
    elif form == 'now':
        stem, ans, wrong, why = f'Right now, {who} ___ {obj}.', f'is {ing}', [base, past, f'are {ing}'], '"Right now" signals an action in progress; a singular subject takes "is" + -ing.'
    elif form == 'future_perfect':
        stem, ans, wrong, why = f'By next Friday, {who} ___ {obj}.', f'will have {pp}', [past, f'has {pp}', f'have {pp}'], '"By next Friday" marks a future deadline, so the future perfect is needed.'
    elif form == 'future':
        stem, ans, wrong, why = f'Tomorrow, {who} ___ {obj}.', f'will {base}', [past, f'has {pp}', f'had {pp}'], '"Tomorrow" signals the future, so "will" + base form is needed.'
    else:
        if past == pp:
            stem, ans, wrong = f'{Who} has already ___ {obj}.', pp, [base, ing, s3]
        else:
            stem, ans, wrong = f'{Who} has already ___ {obj}.', pp, [past, base, ing]
        why = f'"Has" must be followed by the past participle: "{pp}".'
    b.add(GR, 'easy' if form in ('past', 'future') else 'moderate', f'Choose the correct verb form: {stem[0].upper() + stem[1:]}', ans, wrong, why)


PREPS = [('All applicants must comply ___ the requirements.', 'with', ''), ('The supervisor is responsible ___ the payroll.', 'for', ''),
         ('She is interested ___ the vacant position.', 'in', ''), ('He is capable ___ handling three projects.', 'of', ''),
         ('The schedule depends ___ the weather.', 'on', ''), ('The committee consists ___ five members.', 'of', 'in'),
         ('The manager insisted ___ a written report.', 'on', ''), ('Please submit the form prior ___ the deadline.', 'to', ''),
         ('The guard was accused ___ sleeping on duty.', 'of', ''), ('She apologized ___ arriving late.', 'for', ''),
         ('The parking lot is adjacent ___ the main building.', 'to', ''), ('Employees should be aware ___ the new policy.', 'of', ''),
         ('The new staff are not yet accustomed ___ the night shift.', 'to', ''), ('Are you familiar ___ the filing system?', 'with', ''),
         ('One meter is equivalent ___ one hundred centimeters.', 'to', ''), ('This model is different ___ the old one.', 'from', 'to'),
         ('The defendant was found guilty ___ fraud.', 'of', ''), ('Lola is fond ___ gardening.', 'of', ''), ('We are proud ___ our volunteers.', 'of', ''),
         ('Many residents rely ___ public transportation.', 'on', ''), ('She succeeded ___ passing the examination.', 'in', ''),
         ('All units will participate ___ the earthquake drill.', 'in', ''), ('The union objected ___ the new schedule.', 'to', ''),
         ('Please refer ___ the attached guidelines.', 'to', ''), ('The laptop belongs ___ the records section.', 'to', ''),
         ('I agree ___ you on this matter.', 'with', ''), ('The meeting was postponed ___ further notice.', 'until', ''),
         ('The office is closed ___ Sundays.', 'on', ''), ('The seminar starts ___ 9:00 a.m.', 'at', ''), ('The program was held ___ March.', 'in', 'during'),
         ('The documents were divided ___ the two clerks.', 'between', ''), ('The relief goods were shared ___ the five families.', 'among', ''),
         ('She has worked here ___ 2019.', 'since', ''), ('He has worked here ___ five years.', 'for', ''),
         ('The applicant was congratulated ___ passing the exam.', 'on', 'for'), ('The clerk was absent ___ work yesterday.', 'from', ''),
         ('Our office is known ___ its fast service.', 'for', ''), ('She is jealous ___ her colleague.', 'of', ''),
         ('The town is rich ___ natural resources.', 'in', ''), ('The suspect was charged ___ theft.', 'with', 'for'),
         ('The supervisor took charge ___ the project.', 'of', ''), ('The visitor was afraid ___ the dog.', 'of', ''),
         ('The clerk is good ___ handling complaints.', 'at', ''), ('The new rule applies ___ all employees.', 'to', ''),
         ('The staff were informed ___ the change in schedule.', 'of', 'about')]
PREP_POOL = ['in', 'on', 'at', 'of', 'for', 'with', 'to', 'from', 'by', 'since', 'until', 'between', 'among', 'into', 'over']


def prepositions(b):
    for sent, ans, also in PREPS:
        bad = [p for p in PREP_POOL if p != ans and p not in also.split()]
        b.add(GR, 'moderate', f'Choose the correct preposition: {sent}', ans, b.rng.sample(bad, 3),
              f'The correct expression uses "{ans}": {sent.replace("___", ans)}')


ARTICLES = [('hour-long seminar', 'an', 'hour starts with a silent h and a vowel sound'), ('honest mistake', 'an', 'honest starts with a silent h and a vowel sound'),
            ('NBI clearance', 'an', 'NBI is read "en-bee-eye", which starts with a vowel sound'), ('SSS number', 'an', 'SSS is read "es-es-es", which starts with a vowel sound'),
            ('MRT card', 'an', 'MRT is read "em-ar-tee", which starts with a vowel sound'), ('LGU official', 'an', 'LGU is read "el-gee-you", which starts with a vowel sound'),
            ('OFW family', 'an', 'OFW starts with the vowel sound "oh"'), ('X-ray result', 'an', 'X-ray starts with the vowel sound "eks"'),
            ('heir to the business', 'an', 'heir starts with a silent h'), ('umbrella stand', 'an', 'umbrella starts with a vowel sound'),
            ('unusual request', 'an', 'unusual starts with a vowel sound'), ('elderly visitor', 'an', 'elderly starts with a vowel sound'),
            ('orientation program', 'an', 'orientation starts with a vowel sound'), ('HR officer', 'an', 'HR is read "aitch-ar", which starts with a vowel sound'),
            ('FOI request', 'an', 'FOI is read "ef-oh-eye", which starts with a vowel sound'), ('NGO partner', 'an', 'NGO is read "en-gee-oh", which starts with a vowel sound'),
            ('university graduate', 'a', 'university starts with a "y" consonant sound'), ('European tourist', 'a', 'European starts with a "y" consonant sound'),
            ('one-way street', 'a', 'one starts with a "w" consonant sound'), ('uniform policy', 'a', 'uniform starts with a "y" consonant sound'),
            ('user manual', 'a', 'user starts with a "y" consonant sound'), ('GSIS loan', 'a', 'GSIS is read "jee-es-eye-es", which starts with a consonant sound'),
            ('PSA birth certificate', 'a', 'PSA is read "pee-es-ay", which starts with a consonant sound'), ('UP professor', 'a', 'UP is read "you-pee", which starts with a "y" consonant sound'),
            ('DepEd memorandum', 'a', 'DepEd starts with a consonant sound'), ('historic building', 'a', 'historic starts with a pronounced h'),
            ('useful tip', 'a', 'useful starts with a "y" consonant sound'), ('unique design', 'a', 'unique starts with a "y" consonant sound'),
            ('year-end report', 'a', 'year starts with a consonant sound'), ('household survey', 'a', 'household starts with a pronounced h'),
            ('BIR form', 'a', 'BIR is read "bee-eye-ar", which starts with a consonant sound'), ('COA audit', 'a', 'COA is read "see-oh-ay", which starts with a consonant sound')]


def articles(b):
    for phrase, ans, why in ARTICLES:
        b.add(GR, 'easy', f'Choose the correct indefinite article: The office needs ___ {phrase}.', ans, ['an' if ans == 'a' else 'a', 'either a or an', 'no article'],
              f'Use "{ans}" because {why}. The choice depends on the first sound, not the first letter.')


def pronouns(b):
    r = b.rng
    n = r.choice(['Ana', 'Ben', 'Carlo', 'Liza', 'Mr. Tan', 'Ms. Lim', 'Rico', 'Joy'])
    forms = [
        (f'The supervisor asked {n} and ___ to stay late.', 'me', ['I', 'myself', 'mine'], 'After the verb "asked", the pronoun is an object, so use "me".'),
        (f'Please send the files to {n} or ___.', 'me', ['I', 'myself', 'mine'], 'After the preposition "to", the pronoun is an object, so use "me".'),
        (f'{n} and ___ will represent the office.', 'I', ['me', 'myself', 'mine'], 'The pronoun is part of the subject, so use the subject form "I".'),
        (f'The manager and ___ checked the inventory with {n}.', 'she', ['her', 'herself', 'hers'], 'The pronoun is part of the subject, so use "she".'),
        (f'The director thanked {n} and ___ for the report.', 'him', ['he', 'himself', 'his'], 'After the verb "thanked", use the object form "him".'),
        (f'{n} and ___ were assigned to the front desk.', 'he', ['him', 'himself', 'his'], 'The pronoun is part of the subject, so use "he".'),
        (f'The certificates were given to {n} and ___.', 'them', ['they', 'themselves', 'theirs'], 'After the preposition "to", use the object form "them".'),
        (f'{n} and ___ finished the inventory early.', 'they', ['them', 'themselves', 'theirs'], 'The pronoun is part of the subject, so use "they".'),
    ]
    stem, ans, wrong, why = r.choice(forms)
    b.add(GR, 'moderate', f'Choose the correct pronoun: {stem}', ans, wrong, why)


FIXED_PRONOUNS = [('Between you and ___, the memo is unclear.', 'me', ['I', 'myself', 'mine'], '"Between" is a preposition, so it takes the object pronoun "me".'),
                  ('The award was given to ___ volunteers from the barangay.', 'us', ['we', 'ours', 'ourselves'], 'After the preposition "to", use the object form "us".'),
                  ('___ employees must attend the seminar.', 'We', ['Us', 'Ours', 'Ourselves'], 'The pronoun is part of the subject, so use "We".'),
                  ('The committee announced ___ decision this morning.', 'its', ["it's", "its'", 'it is'], '"Its" is the possessive form; "it\'s" means "it is".'),
                  ('To ___ should I address the letter?', 'whom', ['who', 'whose', "who's"], 'After the preposition "to", use the object form "whom".'),
                  ('___ folder is this on the counter?', 'Whose', ["Who's", 'Whom', 'Who'], '"Whose" shows possession; "who\'s" means "who is".'),
                  ('The clerk ___ won the award is my neighbor.', 'who', ['whom', 'which', 'whose'], '"Who" is the subject of "won", so the subject form is needed.'),
                  ('The applicant ___ we interviewed has arrived.', 'whom', ['who', 'which', 'whose'], '"Whom" is the object of "interviewed".'),
                  ('The report ___ you requested is ready.', 'that', ['who', 'whom', 'whose'], 'Use "that" (or "which") for things, not "who" or "whom".'),
                  ("___ going to the training tomorrow?", "Who's", ['Whose', 'Whom', 'Who have'], '"Who\'s" means "who is", which fits "___ going".'),
                  ('They did the cleanup by ___.', 'themselves', ['theirselves', 'themself', 'them self'], 'The correct reflexive form is "themselves".'),
                  ('The supervisor herself signed the form, so the clerk did not need to sign it ___.', 'himself', ['hisself', 'himselves', 'he self'], 'The correct reflexive form is "himself".')]


def fixed_pronouns(b):
    for stem, ans, wrong, why in FIXED_PRONOUNS:
        b.add(GR, 'moderate', f'Choose the correct word: {stem}', ans, wrong, why)


# ---------- Reading Comprehension ----------
OFFICES = ['Human Resource Office', 'Records Section', 'Accounting Division', 'Planning Office', 'General Services Unit', 'Budget Office',
           'Legal Office', 'Information Technology Unit', 'Training Division', 'Procurement Office']
EVENTS = [('a fire and earthquake drill', 'safety preparedness'), ('a records inventory', 'records management'), ('a wellness seminar', 'employee health'),
          ('a systems training', 'the new online filing system'), ('a planning workshop', 'next year\'s work plan'), ('a customer service seminar', 'serving clients better'),
          ('a data privacy orientation', 'protecting personal information'), ('a gender sensitivity seminar', 'gender awareness in the workplace')]
VENUES = ['Conference Room A', 'the Multi-Purpose Hall', 'the third-floor training room', 'the main lobby', 'the Session Hall', 'Function Room 2']
ITEMS = ['a valid ID', 'a ballpen and notebook', 'their laptops', 'a printed copy of their work plan', 'their employee ID and a face mask', 'their accomplished survey form']
CONTACTS = ['Ms. Reyes', 'Mr. Santos', 'Ms. Dizon', 'Mr. Aquino', 'Ms. Villanueva', 'Mr. Bautista', 'Ms. Ramos', 'Mr. Navarro']
TIMES = ['8:00 a.m.', '8:30 a.m.', '9:00 a.m.', '10:00 a.m.', '1:00 p.m.', '1:30 p.m.', '2:00 p.m.', '3:00 p.m.']
WD = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']


def day(d):
    return f'{WD[d.weekday()]}, {d.strftime("%B")} {d.day}, {d.year}'


def rand_date(r, weekday=True):
    while True:
        d = dt.date(2026, 1, 1) + dt.timedelta(days=r.randint(0, 364))
        if not weekday or d.weekday() < 5:
            return d


def ask(b, passage, q, ans, wrong, why, diff='easy'):
    b.add(RC, diff, f'Read the notice, then answer the question.\n\n{passage}\n\n{q}', ans, wrong, why)


def memo(b):
    r = b.rng
    office, (event, topic), venue, item, contact, time = r.choice(OFFICES), r.choice(EVENTS), r.choice(VENUES), r.choice(ITEMS), r.choice(CONTACTS), r.choice(TIMES)
    d = rand_date(r)
    deadline = d - dt.timedelta(days=r.choice([2, 3, 5, 7]))
    passage = (f'MEMORANDUM\nTo: All personnel\nFrom: {office}\n\nThe {office} will conduct {event} on {day(d)}, at {time} in {venue}. '
               f'The activity focuses on {topic}. Participants are asked to bring {item}. Employees who cannot attend must inform {contact} '
               f'on or before {day(deadline)}.')
    other = lambda pool, x: [p for p in r.sample(pool, len(pool)) if p != x]
    pick = r.choice(['venue', 'item', 'contact', 'deadline', 'office', 'true'])
    if pick == 'venue':
        ask(b, passage, 'Where will the activity be held?', venue, other(VENUES, venue), f'The memo states that it will be held in {venue}.')
    elif pick == 'item':
        ask(b, passage, 'What should participants bring?', item, other(ITEMS, item), f'The memo asks participants to bring {item}.')
    elif pick == 'contact':
        ask(b, passage, 'Whom should employees inform if they cannot attend?', contact, other(CONTACTS, contact), f'Employees who cannot attend must inform {contact}.')
    elif pick == 'deadline':
        wrong = [day(d), day(deadline + dt.timedelta(days=1)), day(deadline - dt.timedelta(days=1))]
        ask(b, passage, 'By when must absent employees give notice?', day(deadline), wrong,
            f'The memo sets the notice deadline on or before {day(deadline)}, which is earlier than the activity date.', 'moderate')
    elif pick == 'office':
        ask(b, passage, 'Which office issued the memorandum?', office, other(OFFICES, office), f'The "From" line shows the {office}.')
    else:
        good = f'The activity starts at {time}.'
        bad = [f'The activity starts at {t}.' for t in other(TIMES, time)[:2]] + [f'The activity will be held in {other(VENUES, venue)[0]}.']
        ask(b, passage, 'Which statement agrees with the memo?', good, bad, f'The memo gives the time as {time}; the other statements contradict it.', 'moderate')


POSITIONS = [('Administrative Aide IV', 4, 'Career Service Subprofessional'), ('Clerk II', 6, 'Career Service Subprofessional'),
             ('Records Officer I', 10, 'Career Service Professional'), ('Administrative Officer II', 11, 'Career Service Professional'),
             ('Planning Officer I', 11, 'Career Service Professional'), ('Cashier I', 10, 'Career Service Professional'),
             ('Administrative Assistant I', 7, 'Career Service Subprofessional'), ('Information Officer I', 11, 'Career Service Professional')]
EDU = ['completion of two years of college', 'a bachelor\'s degree relevant to the job', 'a high school diploma', 'a bachelor\'s degree in any field']
DOCS = ['Personal Data Sheet', 'Transcript of Records', 'Certificate of Eligibility', 'Performance rating for the last rating period', 'Certificate of Employment',
        'Diploma', 'Training certificates', 'Application letter']


def posting(b):
    r = b.rng
    pos, sg, elig = r.choice(POSITIONS)
    edu, years = r.choice(EDU), r.choice([0, 1, 2, 3])
    docs = r.sample(DOCS, 4)
    deadline = rand_date(r)
    exp = 'no experience required' if years == 0 else f'{years} year{"s" if years > 1 else ""} of relevant experience'
    office = r.choice(OFFICES)
    passage = (f'JOB VACANCY\nPosition: {pos} (Salary Grade {sg})\nOffice: {office}\nQualifications: {edu}; {exp}; {elig} eligibility.\n'
               f'Requirements: {", ".join(docs[:-1])}, and {docs[-1]}.\nDeadline of submission: {day(deadline)}.')
    pick = r.choice(['elig', 'sg', 'deadline', 'notdoc', 'exp'])
    if pick == 'elig':
        other = 'Career Service Professional' if 'Sub' in elig else 'Career Service Subprofessional'
        ask(b, passage, 'Which eligibility is required for the position?', elig, [other, 'No eligibility is required', 'Licensure examination for teachers'],
            f'The qualifications list {elig} eligibility.')
    elif pick == 'sg':
        ask(b, passage, 'What is the salary grade of the position?', f'Salary Grade {sg}', [f'Salary Grade {x}' for x in (sg + 1, sg - 1, sg + 2)],
            f'The posting shows Salary Grade {sg}.')
    elif pick == 'deadline':
        ask(b, passage, 'What is the last day to submit the requirements?', day(deadline), [day(deadline + dt.timedelta(days=k)) for k in (1, 7, -7)],
            f'The deadline of submission is {day(deadline)}.')
    elif pick == 'notdoc':
        missing = r.choice([x for x in DOCS if x not in docs])
        ask(b, passage, 'Which document is NOT listed as a requirement?', missing, docs[:3], f'The posting lists {", ".join(docs)}. "{missing}" is not among them.', 'moderate')
    else:
        ans = 'None' if years == 0 else f'{years} year{"s" if years > 1 else ""}'
        opts = [x for x in ['None', '1 year', '2 years', '3 years', '5 years'] if x != ans]
        ask(b, passage, 'How much relevant experience does the position require?', ans, opts, f'The posting states: {exp}.')


BARANGAYS = ['San Isidro', 'Poblacion', 'San Roque', 'Santa Cruz', 'Bagong Silang', 'Mabini', 'Rizal', 'San Antonio', 'Malinis', 'Maligaya', 'Bayanihan', 'Santo Niño']
POWER = ['replacement of an old transformer', 'line maintenance', 'connection of new service lines', 'tree trimming near power lines']
WATER = ['repair of a main pipeline', 'cleaning of the reservoir', 'connection of new service lines', 'replacement of a leaking valve']
REASONS = sorted(set(POWER + WATER))


def advisory(b):
    r = b.rng
    utility = r.choice(['water', 'power'])
    areas = r.sample(BARANGAYS, 3)
    reason = r.choice(POWER if utility == 'power' else WATER)
    d = rand_date(r, weekday=False)
    start = r.choice([6, 7, 8, 9, 10, 13])
    hours = r.choice([2, 3, 4, 5, 6, 8])
    fmt_t = lambda h: f'{(h - 1) % 12 + 1}:00 {"a.m." if h < 12 else "p.m."}'
    passage = (f'ADVISORY\nThere will be a {utility} service interruption on {day(d)}, from {fmt_t(start)} to {fmt_t(start + hours)}, '
               f'to give way to the {reason}. Affected areas: Barangays {areas[0]}, {areas[1]}, and {areas[2]}. Residents are advised to '
               f'{"store enough water" if utility == "water" else "unplug appliances"} before the interruption.')
    pick = r.choice(['hours', 'notarea', 'reason', 'end', 'advice'])
    if pick == 'hours':
        ask(b, passage, 'How long will the interruption last?', f'{hours} hours', [f'{h} hours' for h in (hours + 1, hours - 1 if hours > 2 else hours + 3, hours + 2)],
            f'From {fmt_t(start)} to {fmt_t(start + hours)} is {hours} hours.', 'moderate')
    elif pick == 'notarea':
        outside = r.choice([x for x in BARANGAYS if x not in areas])
        ask(b, passage, 'Which barangay is NOT affected?', outside, areas, f'Only {", ".join(areas)} are listed. {outside} is not affected.')
    elif pick == 'reason':
        wrong = [x for x in REASONS if x != reason]
        ask(b, passage, 'Why will service be interrupted?', f'Because of the {reason}', [f'Because of the {x}' for x in r.sample(wrong, 3)],
            f'The advisory says the interruption gives way to the {reason}.')
    elif pick == 'end':
        ask(b, passage, 'At what time is service expected to resume?', fmt_t(start + hours), [fmt_t(start), fmt_t(start + hours + 1), fmt_t(start + hours - 1)],
            f'The interruption ends at {fmt_t(start + hours)}.')
    else:
        good = 'Store enough water' if utility == 'water' else 'Unplug appliances'
        ask(b, passage, 'What are residents advised to do before the interruption?', good,
            ['Store enough water' if utility == 'power' else 'Unplug appliances', 'Report to the barangay hall', 'Pay their bills in advance'],
            f'The advisory tells residents to {good.lower()}.')


def policy(b):
    r = b.rng
    n = r.choice([3, 5, 7, 10])
    m = r.choice([2, 3, 5])
    approver = r.choice(['division chief', 'head of office', 'immediate supervisor', 'department head'])
    passage = (f'LEAVE POLICY\nVacation leave must be filed at least {n} working days before the intended date. Sick leave of more than {m} days must be '
               f'supported by a medical certificate. All leave applications are approved by the {approver}.')
    pick = r.choice(['n', 'cert_yes', 'cert_no', 'approver'])
    if pick == 'n':
        ask(b, passage, 'How early must vacation leave be filed?', f'At least {n} working days before', [f'At least {x} working days before' for x in (n + 1, n - 1, n + 5)] ,
            f'The policy requires filing at least {n} working days before the intended date.')
    elif pick == 'cert_yes':
        days = m + r.randint(1, 4)
        ask(b, passage, f'An employee was absent due to illness for {days} days. What must the employee submit?', 'A medical certificate',
            ['Nothing; only vacation leave needs documents', 'A barangay clearance', 'A letter from a co-worker'],
            f'{days} days is more than {m} days, so a medical certificate is required.', 'moderate')
    elif pick == 'cert_no':
        days = r.randint(1, m)
        ask(b, passage, f'Does a sick leave of {days} day{"s" if days > 1 else ""} require a medical certificate under this policy?', 'No, only sick leave of more than ' + f'{m} days requires one',
            ['Yes, every sick leave requires one', f'Yes, because it is at least {days} day{"s" if days > 1 else ""}', 'Only if it is filed in advance'],
            f'A certificate is required only for sick leave of more than {m} days; {days} is not more than {m}.', 'difficult')
    else:
        others = [x for x in ['division chief', 'head of office', 'immediate supervisor', 'department head', 'personnel clerk'] if x != approver]
        ask(b, passage, 'Who approves leave applications?', f'The {approver}', [f'The {x}' for x in others[:3]], f'The policy states that the {approver} approves all leave applications.')


def build(bank):
    vocab(bank, table(ENGLISH), 'Choose the word closest in meaning to {w}.', 'Choose the word opposite in meaning to {w}.',
          '"{w}" means "{a}"; the other choices have different meanings.', 'The opposite of "{w}" is "{a}"; the other choices are not its opposite.')
    vocab(bank, table(FILIPINO), 'Piliin ang salitang kasingkahulugan ng {w}.', 'Piliin ang salitang kasalungat ng {w}.',
          'Ang "{w}" ay kasingkahulugan ng "{a}"; iba ang kahulugan ng ibang pagpipilian.', 'Ang kasalungat ng "{w}" ay "{a}"; hindi kasalungat ang ibang pagpipilian.')
    bank.fill(VO, 1000, [analogy])
    prepositions(bank)
    articles(bank)
    fixed_pronouns(bank)
    bank.fill(GR, 650, [sva, sva, tense, tense, pronouns, sentence_check])
    bank.fill(RC, 350, [memo, posting, advisory, policy])
