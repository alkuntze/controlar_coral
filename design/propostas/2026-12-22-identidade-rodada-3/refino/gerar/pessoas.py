# Linguagem comum de pessoa: Regente e Quarteto usam as mesmas ppecas.
# Coordenadas locais: origem no centro da cabeca, raio da cabeca ~10.
import math

def esp(x): return f"{x:.1f}".rstrip("0").rstrip(".")

class Item:
    """body: svg com preenchimento; sil: formas sem preenchimento (silhueta p/ vao);
    cut: formas pretas (furos) aplicadas so neste item."""
    def __init__(s, body, sil, cut="", x=0, y=0, k=1, rot=0, clip=None):
        s.body, s.sil, s.cut = body, sil, cut
        s.x, s.y, s.k, s.rot, s.clip = x, y, k, rot, clip
    def T(s):
        return f'translate({esp(s.x)} {esp(s.y)}) rotate({esp(s.rot)}) scale({s.k})'

def renderizar(itens, uid, vao=3.2, extra_defs="", W=256, H=256, pre=""):
    """itens em ordem de baixo para cima. Cada item recebe um vao (transparente)
    em volta dos itens que ficam por cima dele."""
    defs=extra_defs; out=[pre]
    for i,it in enumerate(itens):
        m=f'<rect x="-100" y="-100" width="{W+200}" height="{H+200}" fill="#fff"/>'
        if it.cut: m+=f'<g transform="{it.T()}" fill="none" stroke="#000" stroke-linecap="round" stroke-linejoin="round">{it.cut}</g>'
        for j in range(i+1,len(itens)):
            o=itens[j]
            if o.sil is None: continue
            m+=f'<g transform="{o.T()}" fill="#000" stroke="#000" stroke-width="{esp(vao/o.k)}" stroke-linejoin="round">{o.sil}</g>'
        defs+=f'<mask id="{uid}m{i}" maskUnits="userSpaceOnUse" x="-100" y="-100" width="{W+200}" height="{H+200}">{m}</mask>'
        g=f'<g mask="url(#{uid}m{i})"><g transform="{it.T()}">{it.body}</g></g>'
        if it.clip: g=f'<g clip-path="url(#{it.clip})">{g}</g>'
        out.append(g)
    return defs, "".join(out)

# ---------- pecas ----------
def torso(sw=27, bot=90, top=15):
    return (f"M-3.8 10L-3.8 {top}C-3.8 {top+2.5} -10 {top+2.5} -16 {top+4.5}C-24 {top+6.5} {-sw} {top+11} {-sw} {top+20}"
            f"L{-sw} {bot}L{sw} {bot}L{sw} {top+20}C{sw} {top+11} 24 {top+6.5} 16 {top+4.5}C10 {top+2.5} 3.8 {top+2.5} 3.8 {top}L3.8 10Z")
HEAD='<ellipse cx="0" cy="0" rx="9.4" ry="10.6"/>'
ORELHAS='<ellipse cx="-9.5" cy="1.5" rx="2" ry="2.9"/><ellipse cx="9.5" cy="1.5" rx="2" ry="2.9"/>'

def cabelo(tipo):
    """retorna (atras, frente): atras e desenhado antes do tronco e da cabeca."""
    if tipo=="coque":
        return ('', '<path d="M-10.3 0C-12 -13 -5.5 -18.5 0 -18.5C5.5 -18.5 12 -13 10.3 0C7.5 -6.5 3.5 -9.2 0 -9.2C-3.5 -9.2 -7.5 -6.5 -10.3 0Z"/><circle cx="0" cy="-21.5" r="5.6"/>')
    if tipo=="longo":
        return ('<path d="M-12.4 -2C-14 -16 -7 -20 0 -20C7 -20 14 -16 12.4 -2L14.5 28C8 31 -8 31 -14.5 28Z"/>',
                '<path d="M-10.4 2C-12.5 -13 -5.5 -18.6 1 -18.6C8 -18.6 12.6 -13 10.4 2C9.5 -4 7 -9 3 -11C-1 -6 -6 -5.5 -10.4 2Z"/>')
    if tipo=="cacho":
        c=[(-13,-3,6.6),(-12,-11,7.4),(-5,-17,7.8),(4,-17.5,7.8),(11.5,-12,7.4),(13.5,-3,6.4),(0,-11.5,8)]
        return ("".join(f'<circle cx="{a}" cy="{b}" r="{r}"/>' for a,b,r in c), '')
    if tipo=="curto":
        return ('', '<path d="M-10.2 1C-12.4 -12 -6 -17.2 1 -17.2C8 -17.2 12.6 -12.5 10.2 1C9 -5 6.5 -9 2 -10.4C-2 -7 -7 -7.5 -10.2 1Z"/>')
    if tipo=="grisalho":  # lados e pouca coisa em cima, e barba
        return ('', '<path d="M-9.2 -4C-12.6 -3 -12.4 6 -9.6 8.6C-9.8 4 -9.6 0 -9.2 -4Z"/><path d="M9.2 -4C12.6 -3 12.4 6 9.6 8.6C9.8 4 9.6 0 9.2 -4Z"/>'
                '<path d="M-9.4 -6C-8 -14 -3 -16 1 -16C6 -16 9.4 -12 9.4 -6C7 -10 3 -12 0 -12C-4 -12 -7 -10 -9.4 -6Z"/>')
    return ('','')

BARBA='<path d="M-9.6 1C-9.8 13 -5 19 0 19.4C5 19 9.8 13 9.6 1C8.4 6.2 5 7.2 0 7.2C-5 7.2 -8.4 6.2 -9.6 1Z"/>'

def pessoa_frente(tipo, fa, fb, sw=27, bot=90, olhos=True, boca=True, voz="a", oculos=False, barba=False, gola="redonda", mono=False, rot_cab=0):
    """pessoa de frente. fa = cor da pele/roupa, fb = cor do cabelo."""
    atras, frente = cabelo(tipo)
    fb = fa if mono else fb
    corpo = ""
    if atras: corpo += f'<g fill="{fb}">{atras}</g>'
    corpo += f'<path fill="{fa}" d="{torso(sw,bot)}"/>'
    cabeca = f'<g fill="{fa}">{HEAD}{ORELHAS}</g>'
    if barba: cabeca += f'<g fill="{fb}">{BARBA}</g>'
    cabeca += f'<g fill="{fb}">{frente}</g>'
    corpo += f'<g transform="rotate({rot_cab} 0 14)">{cabeca}</g>'
    sil = f'<path d="{torso(sw,bot)}"/>{HEAD}{ORELHAS}{atras}{frente}' + (BARBA if barba else "")
    cut = ""
    if olhos and not oculos:
        cut += '<path d="M-6.1 -1.1Q-3.9 -3.9 -1.7 -1.1M1.7 -1.1Q3.9 -3.9 6.1 -1.1" stroke-width="1.5"/>'
    if boca:
        M={"a":"M-3.7 4.6Q0 3.8 3.7 4.6Q4 11 0 11.2Q-4 11 -3.7 4.6Z",
           "o":"M-2.6 5Q0 4.2 2.6 5Q3.2 9 0 10.2Q-3.2 9 -2.6 5Z",
           "e":"M-5.4 5Q0 3.8 5.4 5Q4.2 9.2 0 9.4Q-4.2 9.2 -5.4 5Z"}[voz]
        cut += f'<path d="{M}" fill="#000" stroke-width=".6"/>'
    if oculos:
        cut += '<circle cx="-3.9" cy="-1.3" r="3.1" stroke-width="1.1"/><circle cx="3.9" cy="-1.3" r="3.1" stroke-width="1.1"/><path d="M-0.8 -1.6Q0 -2.4 0.8 -1.6" stroke-width="1"/><circle cx="-3.9" cy="-1.1" r=".7" fill="#000" stroke="none"/><circle cx="3.9" cy="-1.1" r=".7" fill="#000" stroke="none"/>'
    if rot_cab:
        cut = f'<g transform="rotate({rot_cab} 0 14)">{cut}</g>'
    if mono:  # contorno do cabelo como vao fino: articula cabelo e rosto no mesmo tom
        ct = "" if tipo in ("cacho","grisalho") else frente
        cut += f'<g fill="none" stroke-width="1.1">{ct}</g>'
    else:
        G={"redonda":'<path d="M-9 17.5Q0 25 9 17.5" stroke-width="1.3"/>',
           "v":'<path d="M-8.4 17.2L0 28L8.4 17.2" stroke-width="1.3"/>',
           "camisa":'<path d="M-8.2 17.2L-2.2 25.5L0 21.4L2.2 25.5L8.2 17.2M0 25L0 60" stroke-width="1.3"/>',
           "cardiga":'<path d="M-8.6 17.4Q0 24 8.6 17.4M0 22L0 70" stroke-width="1.3"/><circle cx="3.2" cy="34" r=".9" fill="#000" stroke="none"/><circle cx="3.2" cy="44" r=".9" fill="#000" stroke="none"/><circle cx="3.2" cy="54" r=".9" fill="#000" stroke="none"/>'}[gola]
        cut += G
    return corpo, sil, cut
