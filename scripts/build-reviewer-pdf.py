"""Build the original REVIO review PDFs from the same JSON used for SQL import.

Requires reportlab and Pillow. Output copies live in output/pdf and assets/reviewers.
"""
from pathlib import Path
from html import escape
import json
import shutil

from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.units import inch
from reportlab.lib.utils import ImageReader
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, PageBreak, KeepTogether, Table, TableStyle, Image

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / 'output/pdf'
ASSETS = ROOT / 'assets/reviewers'
LOGO = ROOT / 'assets/img/logo.webp'
OUT.mkdir(parents=True, exist_ok=True)
ASSETS.mkdir(parents=True, exist_ok=True)
font_dir = Path('C:/Windows/Fonts')
if (font_dir / 'arial.ttf').exists():
    pdfmetrics.registerFont(TTFont('Review', str(font_dir / 'arial.ttf')))
    pdfmetrics.registerFont(TTFont('ReviewBold', str(font_dir / 'arialbd.ttf')))
else:
    # DejaVu supports Filipino and the mathematical glyphs used in the bank.
    font_dir = Path('/usr/share/fonts/truetype/dejavu')
    pdfmetrics.registerFont(TTFont('Review', str(font_dir / 'DejaVuSans.ttf')))
    pdfmetrics.registerFont(TTFont('ReviewBold', str(font_dir / 'DejaVuSans-Bold.ttf')))
pdfmetrics.registerFontFamily('Review', normal='Review', bold='ReviewBold', italic='Review', boldItalic='ReviewBold')
NAVY = colors.HexColor('#172b4d')
ORANGE = colors.HexColor('#e77928')
MUTED = colors.HexColor('#526175')
PALE = colors.HexColor('#fff3e8')
styles = getSampleStyleSheet()
styles.add(ParagraphStyle('Brand', fontName='ReviewBold', fontSize=17, leading=22, textColor=ORANGE, spaceAfter=16))
styles.add(ParagraphStyle('CoverTitle', fontName='ReviewBold', fontSize=31, leading=37, textColor=NAVY, spaceAfter=18))
styles.add(ParagraphStyle('Deck', fontName='Review', fontSize=12, leading=18, textColor=MUTED, spaceAfter=14))
styles.add(ParagraphStyle('Subject', fontName='ReviewBold', fontSize=22, leading=28, textColor=NAVY, spaceAfter=12))
styles.add(ParagraphStyle('TopicLabel', fontName='ReviewBold', fontSize=9, leading=13, textColor=ORANGE, spaceBefore=12, spaceAfter=7))
styles.add(ParagraphStyle('Question', fontName='ReviewBold', fontSize=10, leading=15, textColor=NAVY, spaceAfter=6))
styles.add(ParagraphStyle('Choice', fontName='Review', fontSize=9.5, leading=14, textColor=NAVY, leftIndent=13, spaceAfter=2))
styles.add(ParagraphStyle('Answer', fontName='Review', fontSize=9, leading=13.5, textColor=NAVY, spaceAfter=10))
styles.add(ParagraphStyle('Note', fontName='Review', fontSize=9, leading=14, textColor=MUTED, spaceAfter=10))
styles.add(ParagraphStyle('Cell', fontName='Review', fontSize=10, leading=16, textColor=NAVY))

def para(text, style):
    return Paragraph(escape(str(text)).replace('\n', '<br/>'), styles[style])

def page(canvas, doc):
    canvas.saveState()
    width, height = doc.pagesize
    canvas.setStrokeColor(colors.HexColor('#e4e8ed'))
    canvas.line(46, height - 37, width - 46, height - 37)
    canvas.drawImage(ImageReader(str(LOGO)), 46, height - 35, width=57, height=22, mask='auto')
    canvas.setFont('Review', 8)
    canvas.setFillColor(MUTED)
    canvas.drawRightString(width - 46, height - 28, 'Civil Service Practice | 2026 edition')
    canvas.drawString(46, 28, 'Original practice questions. Answers and explanations follow the question sections.')
    canvas.drawRightString(width - 46, 28, str(doc.page))
    canvas.restoreState()

sources = [
    ('CSC coverage and examination guidance (2025)', 'https://csc.gov.ph/examination-advisories/exam-advisory-no14s2025'),
    ('1987 Philippine Constitution', 'https://lawphil.net/consti/cons1987.html'),
    ('Republic Act No. 6713', 'https://lawphil.net/statutes/repacts/ra1989/ra_6713_1989.html'),
    ('Universal Declaration of Human Rights', 'https://www.un.org/en/about-us/universal-declaration-of-human-rights'),
    ('UN Charter', 'https://www.un.org/en/about-us/un-charter/full-text'),
    ('Republic Act No. 9003', 'https://lawphil.net/statutes/repacts/ra2001/ra_9003_2001.html'),
    ('Republic Act No. 8749', 'https://lawphil.net/statutes/repacts/ra1999/ra_8749_1999.html'),
    ('Republic Act No. 9275', 'https://lawphil.net/statutes/repacts/ra2004/ra_9275_2004.html'),
    ('Republic Act No. 9147', 'https://lawphil.net/statutes/repacts/ra2001/ra_9147_2001.html'),
]

def build(filename, groups):
    count = sum(len(bank) for _, bank in groups)
    logo = Image(str(LOGO), width=220, height=85)
    logo.hAlign = 'LEFT'
    story = [logo, Spacer(1, 10), para('STUDY LIBRARY', 'Brand'),
             para(f'{count} practice questions.\nEvery answer explained.', 'CoverTitle'),
             para('Civil Service Examination\nProfessional and Subprofessional review', 'Deck')]
    image_path = ROOT / 'assets/img/fox-study.webp'
    if image_path.exists():
        picture = Image(str(image_path), width=136, height=136, kind='proportional')
        picture.hAlign = 'LEFT'
        story += [picture, Spacer(1, 14)]
    rows = [[para(bank[0]['category'], 'Cell'), para(f'{len(bank)} questions', 'Cell')] for _, bank in groups]
    table = Table(rows, colWidths=[350, 150], hAlign='LEFT')
    table.setStyle(TableStyle([('BACKGROUND', (0, 0), (-1, -1), PALE),
                               ('TOPPADDING', (0, 0), (-1, -1), 7), ('BOTTOMPADDING', (0, 0), (-1, -1), 7),
                               ('LEFTPADDING', (0, 0), (-1, -1), 12)]))
    story += [table, Spacer(1, 17),
              para('Use this reviewer', 'TopicLabel'),
              para('Answer a short set before checking the solutions. Mark the items you miss, read the explanation, and try a fresh random set in REVIO. Use the subject headings and question numbers to track your practice.', 'Note'),
              para('Professional: Verbal, Numerical, Analytical, General Information. Subprofessional: Verbal, Numerical, Clerical, General Information.', 'Note'),
              para('New original REVIO practice edition, created 30 November 2026. The separate 2020-2025 library contains dated source documents and third-party reviewer links. These questions are practice exercises, not official or recalled examination papers.', 'Note')]
    numbered = []
    n = 0
    for slug, bank in groups:
        story += [PageBreak(), para(bank[0]['category'], 'Subject'),
                  para(f'{len(bank)} practice questions | Choose the best answer for each item.', 'Deck')]
        group_items = []
        last_topic = None
        for q in bank:
            n += 1
            group_items.append((n, q))
            parts = []
            if q['topic'] != last_topic:
                parts.append(para(q['topic'], 'TopicLabel'))
                last_topic = q['topic']
            parts.append(para(f"{n}. {q['stem']}", 'Question'))
            for letter, choice in q['choices'].items():
                parts.append(para(f'{letter}. {choice}', 'Choice'))
            parts.append(Spacer(1, 10))
            story.append(KeepTogether(parts))
        numbered.append((bank[0]['category'], group_items))
    for category, items in numbered:
        story += [PageBreak(), para('Answers and explanations', 'Subject'), para(category, 'Deck')]
        for n, q in items:
            correct = q['correct_choice']
            text = f"<b>{n}. {correct} - {escape(q['choices'][correct])}</b><br/>{escape(q['explanation']).replace(chr(10), '<br/>')}"
            story.append(KeepTogether([Paragraph(text, styles['Answer'])]))
    story += [PageBreak(), para('References and source records', 'Subject'),
              para('Coverage and factual references were checked on 30 November 2026. The question wording and solutions in this document are original REVIO practice content. The app library keeps the separately attributed 2020-2025 records and external PDFs.', 'Note')]
    for label, url in sources:
        story.append(Paragraph(f'<b>{escape(label)}</b><br/><link href="{escape(url)}" color="#c8611c">{escape(url)}</link>', styles['Note']))
    output = OUT / filename
    doc = SimpleDocTemplate(str(output), pagesize=(612, 792), rightMargin=46, leftMargin=46,
                            topMargin=53, bottomMargin=49, title=f'REVIO - {count} Civil Service practice questions',
                            author='REVIO', subject='Original practice questions with complete answers and explanations')
    doc.build(story, onFirstPage=page, onLaterPages=page)
    shutil.copyfile(output, ASSETS / filename)
    print(f'{filename}: {count} questions, {output.stat().st_size:,} bytes')

groups = [(slug, json.loads((ROOT / f'data/reviewers/{slug}.json').read_text(encoding='utf-8')))
          for slug in ['verbal', 'numerical', 'analytical', 'clerical', 'general']]
build('revio-practice-600.pdf', groups)
for slug, bank in groups:
    build(f'revio-{slug}-120.pdf', [(slug, bank)])
