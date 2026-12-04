"""Genera el PDF con los links personales de cada chofer."""
import os, datetime

from reportlab.lib.pagesizes import LETTER
from reportlab.lib.units import cm
from reportlab.lib import colors
from reportlab.platypus import (SimpleDocTemplate, Table, TableStyle,
                                Paragraph, Spacer)
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.enums import TA_CENTER

BASE = os.path.dirname(os.path.abspath(__file__))
PRIMARY = colors.HexColor('#002a3f')
ACCENT = colors.HexColor('#ed4441')

# ── Leer la lista descargada del servidor ───────────────────────────────────
rows = []
with open(os.path.join(BASE, 'chof.tsv'), encoding='utf-8') as f:
    for ln in f:
        if not ln.startswith('|'):
            continue
        parts = [p.strip() for p in ln.strip().strip('|').split('|')]
        if len(parts) == 2 and parts[0] and parts[0] != 'nombre':
            rows.append(parts)

rows.sort(key=lambda r: r[0].lower())
BASE_URL = 'https://sistema.liberiaairportshuttle.com/choferes?chofer='

# ── Estilos ─────────────────────────────────────────────────────────────────
st_title = ParagraphStyle('t', fontName='Helvetica-Bold', fontSize=18,
                          textColor=PRIMARY, alignment=TA_CENTER, spaceAfter=4)
st_sub = ParagraphStyle('s', fontName='Helvetica', fontSize=9,
                        textColor=colors.HexColor('#64748b'),
                        alignment=TA_CENTER, spaceAfter=16)
st_name = ParagraphStyle('n', fontName='Helvetica-Bold', fontSize=10,
                         textColor=PRIMARY, leading=13)
st_link = ParagraphStyle('l', fontName='Helvetica', fontSize=7.5,
                         textColor=colors.HexColor('#1d4ed8'), leading=10)
st_foot = ParagraphStyle('f', fontName='Helvetica-Oblique', fontSize=7.5,
                         textColor=colors.HexColor('#94a3b8'),
                         alignment=TA_CENTER)
# El encabezado necesita su propio estilo en blanco: el TEXTCOLOR de la
# TableStyle no sobreescribe el color que trae el Paragraph.
st_head = ParagraphStyle('h', fontName='Helvetica-Bold', fontSize=9,
                         textColor=colors.white, leading=12)

doc = SimpleDocTemplate(
    os.path.join(BASE, 'Links-Choferes.pdf'), pagesize=LETTER,
    leftMargin=1.6 * cm, rightMargin=1.6 * cm,
    topMargin=1.5 * cm, bottomMargin=1.3 * cm,
    title='Links de Choferes - Liberia Airport Shuttle',
    author='Liberia Airport Shuttle')

hoy = datetime.date.today().strftime('%d/%m/%Y')
flow = [
    Paragraph('Links de Choferes', st_title),
    Paragraph(f'Cronograma de viajes &nbsp;·&nbsp; {len(rows)} choferes '
              f'&nbsp;·&nbsp; Actualizado {hoy}', st_sub),
]

data = [[Paragraph('CHOFER', st_head), Paragraph('LINK', st_head)]]
for nombre, param in rows:
    url = BASE_URL + param
    # El link queda clicable dentro del PDF
    data.append([
        Paragraph(nombre, st_name),
        Paragraph(f'<link href="{url}"><u>{url}</u></link>', st_link),
    ])

tbl = Table(data, colWidths=[5.4 * cm, 11.6 * cm], repeatRows=1)
style = [
    ('BACKGROUND', (0, 0), (-1, 0), PRIMARY),
    ('TEXTCOLOR', (0, 0), (-1, 0), colors.white),
    ('VALIGN', (0, 0), (-1, -1), 'MIDDLE'),
    ('LEFTPADDING', (0, 0), (-1, -1), 8),
    ('RIGHTPADDING', (0, 0), (-1, -1), 8),
    ('TOPPADDING', (0, 0), (-1, -1), 6),
    ('BOTTOMPADDING', (0, 0), (-1, -1), 6),
    ('LINEBELOW', (0, 0), (-1, -1), 0.4, colors.HexColor('#e2e8f0')),
    ('BOX', (0, 0), (-1, -1), 0.6, colors.HexColor('#cbd5e1')),
]
for i in range(1, len(data)):
    if i % 2 == 0:
        style.append(('BACKGROUND', (0, i), (-1, i), colors.HexColor('#f8fafc')))
# Encabezado en blanco sobre el azul
style.append(('TEXTCOLOR', (0, 0), (-1, 0), colors.white))
tbl.setStyle(TableStyle(style))

flow += [
    tbl,
    Spacer(1, 10),
    Paragraph('Cada chofer debe usar unicamente su propio link. '
              'Al abrirlo ve su cronograma de viajes, sin necesidad de contrasena.',
              st_foot),
]

doc.build(flow)
print('PDF generado con', len(rows), 'choferes')
print('Don Henry incluido:', any(n == 'Don Henry' for n, _ in rows))
