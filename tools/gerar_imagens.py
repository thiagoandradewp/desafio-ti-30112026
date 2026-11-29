#!/usr/bin/env python3
"""Gera as 6 ilustrações das peças (SVG) em assets/img/.

Estilo único: fundo neutro claro, peça centralizada (~80% da área), sombra
suave, sem marcas, logotipos ou textos. Depois rode tools/svg_para_png.js
para gerar os PNG 1200×800 usados pelo quiz.
"""
import math
import os

W, H = 1200, 800
DEST = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'assets', 'img')

BASE_DEFS = '''
  <radialGradient id="bg" cx="50%" cy="45%" r="75%">
    <stop offset="0" stop-color="#FBFAF7"/><stop offset="1" stop-color="#E9E6DF"/>
  </radialGradient>
  <filter id="sombra" x="-20%" y="-20%" width="140%" height="160%">
    <feDropShadow dx="0" dy="14" stdDeviation="16" flood-color="#0E2A47" flood-opacity="0.22"/>
  </filter>
  <linearGradient id="ouro" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="#F6D77A"/><stop offset=".5" stop-color="#D9A93A"/><stop offset="1" stop-color="#B9861F"/>
  </linearGradient>
  <linearGradient id="ouroH" x1="0" y1="0" x2="1" y2="0">
    <stop offset="0" stop-color="#F6D77A"/><stop offset=".5" stop-color="#D9A93A"/><stop offset="1" stop-color="#B9861F"/>
  </linearGradient>
  <linearGradient id="chip" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="#2B3036"/><stop offset="1" stop-color="#121519"/>
  </linearGradient>
  <linearGradient id="prata" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0" stop-color="#F4F6F8"/><stop offset=".35" stop-color="#C9CED4"/>
    <stop offset=".6" stop-color="#E7EAED"/><stop offset="1" stop-color="#9DA4AC"/>
  </linearGradient>
'''


def svg(titulo, defs, corpo):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}" role="img" aria-label="{titulo}">
<title>{titulo}</title>
<defs>{BASE_DEFS}{defs}</defs>
<rect width="{W}" height="{H}" fill="url(#bg)"/>
{corpo}
</svg>
'''


def salvar(nome, conteudo):
    caminho = os.path.join(DEST, nome)
    with open(caminho, 'w', encoding='utf-8') as f:
        f.write(conteudo)
    print('gerado', caminho)


# ---------------------------------------------------------------- 1. RAM DDR4
def memoria_ram():
    x0, y0, w, h = 110, 270, 980, 250
    notch = x0 + int(w * 0.555)  # chanfro fora do centro
    p = []
    # placa com recortes laterais (meia-lua) e chanfro
    p.append(f'''<g filter="url(#sombra)">
  <path d="M{x0+10},{y0} H{x0+w-10} Q{x0+w},{y0} {x0+w},{y0+10} V{y0+120}
           a14,14 0 0 0 0,28 V{y0+h} H{notch+9} V{y0+h-26} a9,9 0 0 0 -18,0 V{y0+h} H{x0} V{y0+148}
           a14,14 0 0 0 0,-28 V{y0+10} Q{x0},{y0} {x0+10},{y0} Z" fill="url(#pcbVerde)"/>
</g>''')
    # trilhas sutis
    for i in range(14):
        yy = y0 + 22 + i * 12
        p.append(f'<path d="M{x0+20},{yy} H{x0+w-20}" stroke="#2F8A52" stroke-width="1.2" opacity=".35"/>')
    # 8 chips
    cw, ch = 86, 118
    gap = (w - 60 - 8 * cw) / 7
    for i in range(8):
        cx = x0 + 30 + i * (cw + gap)
        p.append(f'<rect x="{cx:.1f}" y="{y0+30}" width="{cw}" height="{ch}" rx="4" fill="url(#chip)"/>')
        p.append(f'<rect x="{cx+6:.1f}" y="{y0+36}" width="{cw-12}" height="10" rx="2" fill="#3A4047" opacity=".6"/>')
        p.append(f'<circle cx="{cx+12:.1f}" cy="{y0+ch+18}" r="3.5" fill="#3A4047"/>')
    # pequenos componentes SMD
    for i in range(30):
        sx = x0 + 40 + i * 30.5
        p.append(f'<rect x="{sx:.1f}" y="{y0+164}" width="12" height="6" rx="1" fill="#C9A65A"/>')
        p.append(f'<rect x="{sx+3:.1f}" y="{y0+164}" width="6" height="6" fill="#4B3B2A"/>')
    # contatos dourados
    cy = y0 + h - 40
    xx = x0 + 18
    while xx < x0 + w - 24:
        if not (notch - 16 < xx < notch + 10):
            p.append(f'<rect x="{xx:.1f}" y="{cy}" width="5.2" height="36" rx="1.2" fill="url(#ouro)"/>')
        xx += 8.2
    defs = '''<linearGradient id="pcbVerde" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="#2E8B57"/><stop offset="1" stop-color="#1D6A40"/></linearGradient>'''
    salvar('memoria-ram.svg', svg('Ilustração de um pente de memória RAM de desktop', defs, '\n'.join(p)))


# ---------------------------------------------------------------- 2. Processador
def processador():
    s = 600
    x0, y0 = (W - s) / 2, (H - s) / 2 - 6
    p = [f'''<g filter="url(#sombra)">
  <path d="M{x0+14},{y0} H{x0+s-14} Q{x0+s},{y0} {x0+s},{y0+14} V{y0+150} h-14 v40 h14 V{y0+s-14}
           Q{x0+s},{y0+s} {x0+s-14},{y0+s} H{x0+14} Q{x0},{y0+s} {x0},{y0+s-14} V{y0+190} h14 v-40 h-14
           V{y0+14} Q{x0},{y0} {x0+14},{y0} Z" fill="url(#subs)"/>
</g>''']
    # componentes SMD na borda do substrato
    for i in range(16):
        t = x0 + 70 + i * 29
        p.append(f'<rect x="{t:.1f}" y="{y0+28}" width="14" height="8" rx="1" fill="#C9A65A"/>')
        p.append(f'<rect x="{t:.1f}" y="{y0+s-36}" width="14" height="8" rx="1" fill="#C9A65A"/>')
    for i in range(12):
        t = y0 + 230 + i * 26
        p.append(f'<rect x="{x0+28}" y="{t:.1f}" width="8" height="14" rx="1" fill="#C9A65A"/>')
        p.append(f'<rect x="{x0+s-36}" y="{t:.1f}" width="8" height="14" rx="1" fill="#C9A65A"/>')
    # tampa metálica (IHS) com abas
    m = 74
    ix, iy, iw = x0 + m, y0 + m, s - 2 * m
    p.append(f'''<g>
  <path d="M{ix+30},{iy} H{ix+iw-30} Q{ix+iw},{iy} {ix+iw},{iy+30} V{iy+iw-30} Q{ix+iw},{iy+iw} {ix+iw-30},{iy+iw}
           H{ix+30} Q{ix},{iy+iw} {ix},{iy+iw-30} V{iy+30} Q{ix},{iy} {ix+30},{iy} Z"
        fill="url(#prata)" stroke="#8C949C" stroke-width="3"/>
  <rect x="{ix+34}" y="{iy+34}" width="{iw-68}" height="{iw-68}" rx="18" fill="url(#ihsTopo)" stroke="#AEB5BC" stroke-width="2"/>
  <path d="M{ix+60},{iy+50} L{ix+iw-120},{iy+50}" stroke="#FFFFFF" stroke-width="10" stroke-linecap="round" opacity=".55"/>
</g>''')
    # triângulo dourado no canto
    tx, ty = x0 + 20, y0 + s - 20
    p.append(f'<path d="M{tx},{ty} l0,-46 l46,46 z" fill="url(#ouro)" stroke="#9C7316" stroke-width="2"/>')
    defs = '''<linearGradient id="subs" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0" stop-color="#2F8A55"/><stop offset="1" stop-color="#1B6038"/></linearGradient>
  <linearGradient id="ihsTopo" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0" stop-color="#EEF1F3"/><stop offset=".5" stop-color="#D3D8DD"/><stop offset="1" stop-color="#B9C0C6"/></linearGradient>'''
    salvar('processador.svg', svg('Ilustração de um processador de desktop visto de cima', defs, '\n'.join(p)))


# ---------------------------------------------------------------- 3. HD aberto
def hd_aberto():
    x0, y0, w, h = 150, 90, 900, 620
    p = [f'''<g filter="url(#sombra)">
  <rect x="{x0}" y="{y0}" width="{w}" height="{h}" rx="26" fill="url(#chassi)"/>
</g>
<rect x="{x0+26}" y="{y0+26}" width="{w-52}" height="{h-52}" rx="18" fill="#6E767F"/>
<rect x="{x0+30}" y="{y0+30}" width="{w-60}" height="{h-60}" rx="16" fill="url(#cavidade)"/>''']
    # parafusos da borda
    for (sx, sy) in [(x0+14, y0+14), (x0+w-14, y0+14), (x0+14, y0+h-14), (x0+w-14, y0+h-14),
                     (x0+w/2, y0+12), (x0+w/2, y0+h-12)]:
        p.append(f'<circle cx="{sx}" cy="{sy}" r="8" fill="#5D646C"/><path d="M{sx-4},{sy} h8 M{sx},{sy-4} v8" stroke="#3B4148" stroke-width="2"/>')
    # prato espelhado
    cx, cy, r = x0 + 360, y0 + h / 2, 262
    p.append(f'<circle cx="{cx}" cy="{cy}" r="{r+6}" fill="#4F565E"/>')
    p.append(f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="url(#prato)"/>')
    p.append(f'<path d="M{cx},{cy} L{cx-r*0.95:.1f},{cy-r*0.3:.1f} A{r},{r} 0 0 1 {cx-r*0.35:.1f},{cy-r*0.94:.1f} Z" fill="#FFFFFF" opacity=".35"/>')
    p.append(f'<path d="M{cx},{cy} L{cx+r*0.9:.1f},{cy+r*0.43:.1f} A{r},{r} 0 0 1 {cx+r*0.3:.1f},{cy+r*0.95:.1f} Z" fill="#FFFFFF" opacity=".22"/>')
    for k in range(1, 6):
        p.append(f'<circle cx="{cx}" cy="{cy}" r="{r*k/6:.1f}" fill="none" stroke="#FFFFFF" stroke-width="1" opacity=".18"/>')
    # eixo central e grampo
    p.append(f'<circle cx="{cx}" cy="{cy}" r="62" fill="url(#prata)" stroke="#7C848C" stroke-width="3"/>')
    p.append(f'<circle cx="{cx}" cy="{cy}" r="24" fill="#B4BBC2" stroke="#7C848C" stroke-width="2"/>')
    for k in range(6):
        a = math.radians(k * 60 + 15)
        p.append(f'<circle cx="{cx+42*math.cos(a):.1f}" cy="{cy+42*math.sin(a):.1f}" r="6" fill="#6E767F"/>')
    # ímã do atuador e braço de leitura
    px, py = x0 + w - 150, y0 + h - 150
    p.append(f'<path d="M{px-70},{py-120} Q{px+40},{py-160} {px+95},{py-60} L{px+95},{py+90} Q{px},{py+110} {px-80},{py+60} Z" fill="url(#ima)"/>')
    p.append(f'<circle cx="{px}" cy="{py}" r="46" fill="url(#prata)" stroke="#7C848C" stroke-width="3"/>')
    hx, hy = cx + 70, cy - 150   # cabeça sobre o prato
    ang = math.atan2(hy - py, hx - px)
    nx, ny = -math.sin(ang), math.cos(ang)
    base, ponta = 38, 9
    pts = [(px + nx*base, py + ny*base), (hx + nx*ponta, hy + ny*ponta), (hx - nx*ponta, hy - ny*ponta), (px - nx*base, py - ny*base)]
    d = 'M' + ' L'.join(f'{a:.1f},{b:.1f}' for a, b in pts) + ' Z'
    p.append(f'<path d="{d}" fill="url(#braco)" stroke="#6E767F" stroke-width="2"/>')
    p.append(f'<rect x="{hx-12:.1f}" y="{hy-9:.1f}" width="24" height="18" rx="3" fill="#2B3036" transform="rotate({math.degrees(ang):.1f} {hx:.1f} {hy:.1f})"/>')
    p.append(f'<circle cx="{px}" cy="{py}" r="16" fill="#8C949C"/>')
    # cabo flexível (flat) até o conector
    p.append(f'<path d="M{px-20},{py+36} C{px-40},{py+80} {px-70},{py+96} {px-110},{py+104}" stroke="#D88B2C" stroke-width="16" fill="none" stroke-linecap="round" opacity=".9"/>')
    p.append(f'<rect x="{px-170}" y="{py+86}" width="64" height="36" rx="4" fill="#2B3036"/>')
    defs = '''<linearGradient id="chassi" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0" stop-color="#A9B0B7"/><stop offset="1" stop-color="#7E868E"/></linearGradient>
  <linearGradient id="cavidade" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="#8F969E"/><stop offset="1" stop-color="#737B83"/></linearGradient>
  <radialGradient id="prato" cx="40%" cy="35%" r="75%">
    <stop offset="0" stop-color="#F7F9FA"/><stop offset=".45" stop-color="#C6CCD2"/>
    <stop offset=".7" stop-color="#E4E8EB"/><stop offset="1" stop-color="#9AA2AA"/></radialGradient>
  <linearGradient id="ima" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0" stop-color="#4B5259"/><stop offset="1" stop-color="#2C3137"/></linearGradient>
  <linearGradient id="braco" x1="0" y1="0" x2="1" y2="0">
    <stop offset="0" stop-color="#D9DDE1"/><stop offset="1" stop-color="#A7AEB5"/></linearGradient>'''
    salvar('hd-aberto.svg', svg('Ilustração de um HD de 3,5 polegadas aberto', defs, '\n'.join(p)))


# ---------------------------------------------------------------- 4. Fonte ATX
def fonte():
    x0, y0, w, h = 110, 130, 560, 520
    p = [f'''<g filter="url(#sombra)">
  <rect x="{x0}" y="{y0}" width="{w}" height="{h}" rx="18" fill="url(#caixa)"/>
</g>
<rect x="{x0}" y="{y0+h-28}" width="{w}" height="28" rx="10" fill="#2B3036" opacity=".35"/>
<rect x="{x0+12}" y="{y0+12}" width="{w-24}" height="{h-40}" rx="12" fill="none" stroke="#7B838B" stroke-width="2" opacity=".6"/>''']
    # parafusos
    for (sx, sy) in [(x0+26, y0+26), (x0+w-26, y0+26), (x0+26, y0+h-46), (x0+w-26, y0+h-46)]:
        p.append(f'<circle cx="{sx}" cy="{sy}" r="8" fill="#9AA2AA"/><path d="M{sx-4},{sy} h8 M{sx},{sy-4} v8" stroke="#555C63" stroke-width="2"/>')
    # ventoinha com grade
    cx, cy, r = x0 + w / 2, y0 + (h - 28) / 2, 215
    p.append(f'<circle cx="{cx}" cy="{cy}" r="{r+10}" fill="#2B3036"/>')
    p.append(f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="#1A1E22"/>')
    for k in range(7):
        a = k * 360 / 7
        p.append(f'<path d="M{cx},{cy} C{cx+60},{cy-40} {cx+150},{cy-60} {cx+190},{cy-10} C{cx+140},{cy+10} {cx+70},{cy+20} {cx},{cy} Z" '
                 f'fill="#30363C" transform="rotate({a:.1f} {cx} {cy})"/>')
    for k in range(1, 7):
        p.append(f'<circle cx="{cx}" cy="{cy}" r="{r*k/6.3:.1f}" fill="none" stroke="#BFC5CB" stroke-width="5"/>')
    for k in range(4):
        a = math.radians(k * 45)
        p.append(f'<path d="M{cx-r*math.cos(a):.1f},{cy-r*math.sin(a):.1f} L{cx+r*math.cos(a):.1f},{cy+r*math.sin(a):.1f}" stroke="#BFC5CB" stroke-width="5"/>')
    p.append(f'<circle cx="{cx}" cy="{cy}" r="44" fill="#BFC5CB"/><circle cx="{cx}" cy="{cy}" r="30" fill="#2B3036"/>')
    # feixe de cabos coloridos saindo pela direita
    sx, sy = x0 + w - 6, y0 + 300
    cores = ['#F2C200', '#111418', '#D63A2F', '#111418', '#F2C200', '#111418', '#E5862B', '#111418']
    p.append(f'<rect x="{sx-20}" y="{sy-52}" width="44" height="104" rx="10" fill="#2B3036"/>')
    destinos = [(1000, 210), (1010, 410), (960, 600)]
    for g, (dx, dy) in enumerate(destinos):
        for i, cor in enumerate(cores[:6] if g else cores):
            off = (i - 3) * 9 + (g - 1) * 26
            p.append(f'<path d="M{sx+20},{sy+off} C{sx+140},{sy+off} {dx-170},{dy+off*0.6} {dx-40},{dy+off*0.6}" '
                     f'stroke="{cor}" stroke-width="8" fill="none" stroke-linecap="round"/>')
    # conectores
    p.append('<rect x="955" y="160" width="74" height="100" rx="8" fill="#1A1E22"/>')
    for r_ in range(6):
        for c_ in range(2):
            p.append(f'<rect x="{968+c_*28}" y="{170+r_*14}" width="20" height="10" rx="2" fill="#3A4047"/>')
    p.append('<rect x="962" y="375" width="64" height="70" rx="8" fill="#1A1E22"/>')
    for r_ in range(4):
        for c_ in range(2):
            p.append(f'<rect x="{972+c_*24}" y="{384+r_*14}" width="18" height="10" rx="2" fill="#3A4047"/>')
    p.append('<rect x="918" y="570" width="54" height="60" rx="8" fill="#F1F1EE" stroke="#BDBDB8" stroke-width="2"/>')
    for c_ in range(4):
        p.append(f'<rect x="{924+c_*12}" y="580" width="8" height="40" rx="2" fill="#C8C8C2"/>')
    defs = '''<linearGradient id="caixa" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0" stop-color="#5E666E"/><stop offset="1" stop-color="#3C434A"/></linearGradient>'''
    salvar('fonte.svg', svg('Ilustração de uma fonte de alimentação ATX com cabos coloridos', defs, '\n'.join(p)))


# ---------------------------------------------------------------- 5. Placa de vídeo
def placa_de_video():
    x0, y0, w, h = 190, 210, 880, 300
    p = []
    # PCB e conector PCIe
    p.append(f'<rect x="{x0+20}" y="{y0+h-30}" width="{w-40}" height="44" rx="6" fill="#1D2B22"/>')
    px0 = x0 + 90
    xx = px0
    while xx < px0 + 560:
        if not (px0 + 92 < xx < px0 + 108):
            p.append(f'<rect x="{xx:.1f}" y="{y0+h+14}" width="5.5" height="34" rx="1" fill="url(#ouro)"/>')
        xx += 8.6
    p.append(f'<rect x="{px0-4}" y="{y0+h+12}" width="568" height="4" fill="#1D2B22"/>')
    # corpo (shroud)
    p.append(f'''<g filter="url(#sombra)">
  <path d="M{x0+30},{y0} H{x0+w-20} Q{x0+w},{y0} {x0+w},{y0+20} V{y0+h-20} Q{x0+w},{y0+h} {x0+w-20},{y0+h}
           H{x0+30} Q{x0+10},{y0+h} {x0+10},{y0+h-20} V{y0+20} Q{x0+10},{y0} {x0+30},{y0} Z" fill="url(#shroud)"/>
</g>
<path d="M{x0+40},{y0+18} H{x0+w-40}" stroke="#4A525B" stroke-width="4" stroke-linecap="round"/>
<path d="M{x0+40},{y0+h-18} H{x0+w-40}" stroke="#0C0E11" stroke-width="4" stroke-linecap="round"/>''')
    # detalhes angulares
    p.append(f'<path d="M{x0+w/2-30},{y0+30} L{x0+w/2+30},{y0+30} L{x0+w/2+10},{y0+h-30} L{x0+w/2-10},{y0+h-30} Z" fill="#2A3037"/>')
    # duas ventoinhas
    for fx in (x0 + 235, x0 + w - 205):
        fy, r = y0 + h / 2, 118
        p.append(f'<circle cx="{fx}" cy="{fy}" r="{r+8}" fill="#0E1013"/>')
        p.append(f'<circle cx="{fx}" cy="{fy}" r="{r}" fill="#1A1E23"/>')
        for k in range(9):
            a = k * 40
            p.append(f'<path d="M{fx},{fy} C{fx+30},{fy-24} {fx+80},{fy-36} {fx+108},{fy-8} C{fx+76},{fy+4} {fx+38},{fy+10} {fx},{fy} Z" '
                     f'fill="#3A4149" transform="rotate({a} {fx} {fy})"/>')
        p.append(f'<circle cx="{fx}" cy="{fy}" r="34" fill="#2A3037" stroke="#4A525B" stroke-width="3"/>')
        p.append(f'<circle cx="{fx}" cy="{fy}" r="12" fill="#4A525B"/>')
    # chapa metálica (bracket) com saídas de vídeo
    bx = x0 - 40
    p.append(f'''<path d="M{bx},{y0-50} H{bx+44} V{y0-26} H{bx+56} V{y0-10} H{bx+44} V{y0+h+70} L{bx+30},{y0+h+92} H{bx+14} V{y0+h+70} H{bx} Z"
        fill="url(#prata)" stroke="#8C949C" stroke-width="2"/>
<circle cx="{bx+50}" cy="{y0-18}" r="5" fill="#8C949C"/>''')
    for i, (alt, tipo) in enumerate([(y0 + 20, 'dp'), (y0 + 90, 'dp'), (y0 + 160, 'hdmi'), (y0 + 230, 'dp')]):
        if tipo == 'hdmi':
            p.append(f'<path d="M{bx+8},{alt} h28 v40 l-6,6 h-16 l-6,-6 z" fill="#1A1E22"/>')
        else:
            p.append(f'<path d="M{bx+8},{alt} h28 v46 h-22 l-6,-6 z" fill="#1A1E22"/>')
    p.append(f'<rect x="{bx+14}" y="{y0+h+8}" width="16" height="44" rx="3" fill="#7E868E"/>')
    defs = '''<linearGradient id="shroud" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="#2E343B"/><stop offset="1" stop-color="#15181C"/></linearGradient>'''
    salvar('placa-de-video.svg', svg('Ilustração de uma placa de vídeo com duas ventoinhas', defs, '\n'.join(p)))


# ---------------------------------------------------------------- 6. SSD M.2
def ssd_m2():
    x0, y0, w, h = 120, 268, 960, 264
    notch_y = y0 + h * 0.64  # chave M fora do centro
    p = [f'''<g filter="url(#sombra)">
  <path d="M{x0+8},{y0} H{x0+w-6} Q{x0+w},{y0} {x0+w},{y0+6}
           V{y0+h/2-22} H{x0+w-22} A22,22 0 0 0 {x0+w-22},{y0+h/2+22} H{x0+w} V{y0+h-6} Q{x0+w},{y0+h} {x0+w-6},{y0+h}
           H{x0+8} Q{x0},{y0+h} {x0},{y0+h-8} V{notch_y+10} H{x0+34} V{notch_y-10} H{x0} V{y0+8} Q{x0},{y0} {x0+8},{y0} Z"
        fill="url(#pcbPreto)"/>
</g>''']
    # contatos dourados na ponta esquerda
    yy = y0 + 14
    while yy < y0 + h - 16:
        if not (notch_y - 16 < yy < notch_y + 12):
            p.append(f'<rect x="{x0+4}" y="{yy:.1f}" width="46" height="6.5" rx="1.5" fill="url(#ouroH)"/>')
        yy += 10.5
    # meia-lua do parafuso (borda dourada)
    p.append(f'<path d="M{x0+w},{y0+h/2-30} A30,30 0 0 0 {x0+w},{y0+h/2+30}" fill="none" stroke="url(#ouroH)" stroke-width="10"/>')
    # 2 chips: controlador e memória
    p.append(f'<rect x="{x0+120}" y="{y0+56}" width="160" height="152" rx="6" fill="url(#chip)"/>')
    p.append(f'<rect x="{x0+132}" y="{y0+68}" width="136" height="14" rx="3" fill="#3A4047" opacity=".6"/>')
    p.append(f'<rect x="{x0+390}" y="{y0+40}" width="400" height="184" rx="6" fill="url(#chip)"/>')
    p.append(f'<rect x="{x0+404}" y="{y0+54}" width="372" height="16" rx="3" fill="#3A4047" opacity=".6"/>')
    p.append(f'<circle cx="{x0+406}" cy="{y0+208}" r="5" fill="#3A4047"/>')
    # componentes SMD
    for i in range(6):
        p.append(f'<rect x="{x0+300+(i%2)*30}" y="{y0+60+(i//2)*50}" width="16" height="9" rx="1" fill="#C9A65A"/>')
        p.append(f'<rect x="{x0+305+(i%2)*30}" y="{y0+60+(i//2)*50}" width="6" height="9" fill="#4B3B2A"/>')
    for i in range(5):
        p.append(f'<rect x="{x0+70}" y="{y0+50+i*36}" width="9" height="16" rx="1" fill="#C9A65A"/>')
    for i in range(4):
        p.append(f'<rect x="{x0+820+(i%2)*40}" y="{y0+70+(i//2)*100}" width="18" height="10" rx="1" fill="#C9A65A"/>')
    defs = '''<linearGradient id="pcbPreto" x1="0" y1="0" x2="0" y2="1">
    <stop offset="0" stop-color="#2E8B57"/><stop offset="1" stop-color="#1D6A40"/></linearGradient>'''
    salvar('ssd-m2.svg', svg('Ilustração de um SSD M.2 NVMe visto de cima', defs, '\n'.join(p)))


if __name__ == '__main__':
    memoria_ram()
    processador()
    hd_aberto()
    fonte()
    placa_de_video()
    ssd_m2()
