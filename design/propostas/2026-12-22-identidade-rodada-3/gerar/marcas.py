# Geradores das ilustracoes. A = tom principal, B = segundo tom (mesma cor, mais claro)
def wrap(body, vb, A, B, uid, defs=""):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vb}">{("<defs>"+defs+"</defs>") if defs else ""}{body}</svg>'


def leaf(x,y,ang,L,W,fill):
    return f'<path transform="translate({x} {y}) rotate({ang})" fill="{fill}" d="M0 0C{L*.28:.1f} {-W:.1f} {L*.75:.1f} {-W*.85:.1f} {L} 0C{L*.75:.1f} {W*.85:.1f} {L*.28:.1f} {W:.1f} 0 0Z"/>'

# ---------- 1. SABIA ----------
def sabia(A="#4a3fd0", B="#b3adf0", uid="s"):
    defs=f'''<mask id="m{uid}" maskUnits="userSpaceOnUse" x="0" y="0" width="256" height="256"><rect width="256" height="256" fill="#fff"/>
<circle cx="158" cy="80" r="4.8" fill="#000"/>
<path d="M112 118C100 132 94 148 94 166M92 110C78 126 72 144 74 164M74 126C62 140 58 154 60 168" fill="none" stroke="#000" stroke-width="3.6" stroke-linecap="round"/></mask>'''
    body=f'''<g mask="url(#m{uid})" fill="{A}">
<circle cx="148" cy="86" r="26"/>
<path d="M169 68L212 51Q217 55 211 59L172 85Z"/>
<path d="M170 89L209 95Q208 100 203 100L167 99Z"/>
<path d="M148 60C112 56 82 90 70 126C62 150 62 172 58 196C56 212 48 226 36 240L62 242C80 222 100 208 126 200C126 154 146 124 170 106L166 80Z"/></g>
<path d="M169 104C196 130 190 180 146 204L126 200C124 154 146 124 169 104Z" fill="{B}"/>
<path d="M130 204L126 218M150 200L150 216" stroke="{A}" stroke-width="5" stroke-linecap="round"/>
<path d="M60 228C106 220 172 218 238 206" stroke="{A}" stroke-width="8" stroke-linecap="round" fill="none"/>
<path d="M196 216C202 230 214 236 226 233C222 220 210 214 196 216Z" fill="{B}"/>
<g fill="none" stroke="{B}" stroke-linecap="round">
<path d="M224 42C236 34 242 24 244 8" stroke-width="7"/>
<path d="M230 58C242 54 250 46 254 32" stroke-width="6"/>
<path d="M232 74C244 72 252 66 256 56" stroke-width="5"/>
<path d="M216 30C220 22 222 16 222 8" stroke-width="4.5"/></g>'''
    return wrap('<g transform="translate(-16 10)">'+body+'</g>',"0 0 256 256",A,B,uid,defs)

# ---------- 2. FOLEGO ----------
def folego(A="#4a3fd0", B="#b3adf0", uid="f"):
    defs=f'''<mask id="m{uid}" maskUnits="userSpaceOnUse" x="-40" y="-40" width="340" height="340"><rect x="-40" y="-40" width="340" height="340" fill="#fff"/>
<path d="M156 114Q166 104 178 112" fill="none" stroke="#000" stroke-width="4.5" stroke-linecap="round"/>
<path d="M118 128C112 120 120 112 128 118C134 124 130 138 126 146" fill="none" stroke="#000" stroke-width="4" stroke-linecap="round"/>
<path d="M194 172L170 180L194 190Z" fill="#000"/></mask><clipPath id="k{uid}"><rect x="-40" y="-40" width="340" height="262"/></clipPath>'''
    face="M80 252L84 178C64 162 56 124 66 96C76 62 112 44 146 54C172 62 184 84 184 104C186 112 188 116 190 122L206 148Q209 157 198 159L190 161Q196 168 192 174L190 188Q194 196 186 202C190 216 178 224 162 222L140 216C138 232 140 242 146 252Z"
    hair="M60 150C44 134 50 110 62 104C54 84 70 62 90 62C94 46 118 38 134 48C146 40 168 46 174 62C184 70 186 88 184 104C170 96 150 94 132 100C112 108 104 128 100 146C96 160 90 170 84 178C74 172 66 162 60 150Z"
    body=f'''<g clip-path="url(#k{uid})"><g transform="rotate(-20 110 200) translate(-6 -6)"><path mask="url(#m{uid})" fill="{A}" d="{face}"/>
<path mask="url(#m{uid})" fill="{B}" d="{hair}"/></g></g>
<path d="M180 154C214 148 238 120 240 84C242 62 234 42 222 24" fill="none" stroke="{B}" stroke-width="5" stroke-linecap="round"/>
{leaf(200,150,-12,34,11,A)}{leaf(222,122,-118,38,12,B)}{leaf(234,98,-8,42,13,A)}{leaf(236,72,-118,38,12,B)}{leaf(228,46,-62,36,12,A)}'''
    return wrap('<g transform="translate(2 14) scale(.93)">'+body+'</g>',"0 0 256 256",A,B,uid,defs)

# ---------- 3. REGENTE ----------
def regente(A="#4a3fd0", B="#b3adf0", uid="r"):
    arm="M150 224C180 206 194 168 200 120"
    defs=f'''<clipPath id="c{uid}"><path d="M30 252V114A98 98 0 0 1 226 114V252Z"/></clipPath>'''
    choir=""
    for x in (67,97,127,157,187):
        choir+=f'<circle cx="{x}" cy="78" r="9"/><path d="M{x-15} 124C{x-15} 96 {x-7} 89 {x} 89C{x+7} 89 {x+15} 96 {x+15} 124Z"/>'
    for x in (52,82,112,142,172,202):
        choir+=f'<circle cx="{x}" cy="130" r="12"/><path d="M{x-16} 258C{x-16} 156 {x-9} 138 {x} 138C{x+9} 138 {x+16} 156 {x+16} 258Z"/>'
    body=f'''<g clip-path="url(#c{uid})"><g fill="{B}">{choir}</g>
<g fill="{A}"><circle cx="112" cy="168" r="26"/><path d="M44 258C44 216 74 194 112 194C150 194 180 216 180 258Z"/><circle cx="201" cy="110" r="12.5"/></g>
<path d="{arm}" fill="none" stroke="{A}" stroke-width="19" stroke-linecap="round"/></g>
<path d="M30 252V114A98 98 0 0 1 226 114V252" fill="none" stroke="{B}" stroke-width="7"/>
<path d="M204 102L242 42" stroke="{A}" stroke-width="6" stroke-linecap="round"/>'''
    return wrap(body,"0 0 256 256",A,B,uid,defs)

# ---------- 4. QUARTETO ----------
def quarteto(A="#4a3fd0", B="#b3adf0", uid="q"):
    people=[(50,150,"bun",(4.6,6.4)),(106,118,"bob",(6.6,4.6)),(158,136,"curl",(4.6,7.2)),(210,96,"short",(5.4,5.6))]
    masks="";figs=""
    for i,(x,y,h,(rx,ry)) in enumerate(people):
        masks+=f'<mask id="m{uid}{i}" maskUnits="userSpaceOnUse" x="-50" y="-50" width="100" height="140"><rect x="-50" y="-50" width="100" height="140" fill="#fff"/><ellipse fill="#000" cx="0" cy="8" rx="{rx}" ry="{ry}"/><path d="M-10 -3Q-7 -7.5 -4 -3M4 -3Q7 -7.5 10 -3" fill="none" stroke="#000" stroke-width="2.4" stroke-linecap="round"/></mask>'
        hair={"bun":f'<circle cx="0" cy="-26" r="9" fill="{B}"/><path fill="{B}" d="M-18 -3C-20 -26 20 -26 18 -3C12 -11 -12 -11 -18 -3Z"/>',
              "bob":f'<path fill="{B}" d="M-19 16C-24 -6 -17 -23 0 -23C17 -23 24 -6 19 16C17 6 15 -6 11 -10C3 -4 -11 -6 -15 -10C-15 -4 -17 6 -19 16Z"/>',
              "curl":"".join(f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="{B}"/>' for cx,cy,r in [(-14,-8,8.5),(-8,-18,9),(2,-21,9.5),(12,-16,9),(16,-5,8),(-17,2,5.5)]),
              "short":f'<path fill="{B}" d="M-18.5 2C-21 -22 -9 -23 0 -23C9 -23 21 -22 18.5 2C16 -6 12 -12 6 -14C-3 -9 -12 -9 -16 -4Z"/>'}[h]
        figs+=f'<g transform="translate({x} {y}) scale(1.28)"><g mask="url(#m{uid}{i})"><path d="M-31 66C-31 34 -13 14 0 14C13 14 31 34 31 66C30 70 27 72 23 72H-23C-27 72 -30 70 -30 66Z" fill="{A}"/><circle r="18" fill="{A}"/>{hair}</g></g>'
    lines=""
    for k in range(4):
        o=k*13
        lines+=f'<path d="M2 {214-o} C70 {220-o} 120 {192-o} 254 {122-o}" fill="none" stroke="{B}" stroke-width="{6.5-k*.5:.1f}" stroke-linecap="round"/>'
    return wrap(f'<g transform="translate(0 22)">{lines}{figs}</g>',"0 0 256 256",A,B,uid,masks)

# ================= VERSOES REDUZIDAS (64x64) =================
def sabia_r(A="#4a3fd0", B="#b3adf0", uid="sr"):
    defs=f'<mask id="m{uid}" maskUnits="userSpaceOnUse" x="0" y="0" width="64" height="64"><rect width="64" height="64" fill="#fff"/><circle cx="29.5" cy="22" r="2.7" fill="#000"/></mask>'
    body=f'''<g mask="url(#m{uid})" fill="{A}"><circle cx="27" cy="25" r="16"/>
<path d="M38 15L62 4.5Q64 8 61 10L40 30Z"/><path d="M41 31.5L62 34Q61 40 56 40L38 38Z"/>
<path d="M12 28C3 40 6 54 2 64H33C47 56 47 40 40 33Z"/></g>
<path d="M40 33C50 44 46 56 33 64H20C30 56 34 46 34 36Z" fill="{B}"/>'''
    return wrap(body,"0 0 64 64",A,B,uid,defs)

def folego_r(A="#4a3fd0", B="#b3adf0", uid="fr"):
    face="M80 252L84 178C64 162 56 124 66 96C76 62 112 44 146 54C172 62 184 84 184 104C186 112 188 116 190 122L206 148Q209 157 198 159L190 161Q196 168 192 174L190 188Q194 196 186 202C190 216 178 224 162 222L140 216C138 232 140 242 146 252Z"
    hair="M60 150C44 134 50 110 62 104C54 84 70 62 90 62C94 46 118 38 134 48C146 40 168 46 174 62C184 70 186 88 184 104C170 96 150 94 132 100C112 108 104 128 100 146C96 160 90 170 84 178C74 172 66 162 60 150Z"
    defs=f'<mask id="m{uid}" maskUnits="userSpaceOnUse" x="-40" y="-40" width="340" height="340"><rect x="-40" y="-40" width="340" height="340" fill="#fff"/><path d="M200 166L166 181L200 196Z" fill="#000"/></mask><clipPath id="k{uid}"><rect x="-40" y="-40" width="340" height="262"/></clipPath>'
    body=f'''<g transform="translate(3 4) scale(.255)"><g transform="translate(-20 14)"><g clip-path="url(#k{uid})"><g transform="rotate(-20 110 200) translate(-6 -6)"><path mask="url(#m{uid})" fill="{A}" d="{face}"/><path fill="{B}" d="{hair}"/></g></g>
{leaf(210,152,-14,42,17,A)}{leaf(228,116,-100,46,18,B)}</g></g>'''
    return wrap(body,"0 0 64 64",A,B,uid,defs)

def regente_r(A="#4a3fd0", B="#b3adf0", uid="rr"):
    body=f'''<path d="M5 64V32A27 27 0 0 1 59 32V64Z" fill="{B}"/>
<g fill="{A}">
<circle cx="29" cy="36" r="9"/><path d="M10 66C10 53 18 46.5 29 46.5C40 46.5 48 53 48 66Z"/></g>
<path d="M41 57C49 53 52 44 53 33" stroke="{A}" stroke-width="6.4" fill="none" stroke-linecap="round"/>
<circle cx="53" cy="31" r="4.6" fill="{A}"/><path d="M54 28L62 11" stroke="{A}" stroke-width="4.6" stroke-linecap="round"/>'''
    return wrap(body,"0 0 64 64",A,B,uid)

def quarteto_r(A="#4a3fd0", B="#b3adf0", uid="qr"):
    ps=[(14,36,(3,4),"bun"),(32,26,(4.2,3.2),"bob"),(50,32,(3.2,4.2),"curl")]
    defs="";figs=""
    for i,(x,y,(rx,ry),h) in enumerate(ps):
        defs+=f'<mask id="m{uid}{i}" maskUnits="userSpaceOnUse" x="-20" y="-20" width="40" height="60"><rect x="-20" y="-20" width="40" height="60" fill="#fff"/><ellipse fill="#000" cx="0" cy="3.4" rx="{rx}" ry="{ry}"/></mask>'
        hair={"bun":f'<circle cx="0" cy="-11" r="4.2" fill="{B}"/><path fill="{B}" d="M-9 -1C-10 -13 10 -13 9 -1C6 -6 -6 -6 -9 -1Z"/>',
              "bob":f'<path fill="{B}" d="M-10 8C-12 -3 -9 -12 0 -12C9 -12 12 -3 10 8C9 3 8 -3 6 -5C1 -2 -5 -3 -7 -5C-7 -2 -9 3 -10 8Z"/>',
              "curl":"".join(f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="{B}"/>' for cx,cy,r in [(-6.5,-4,4.2),(-3,-9,4.5),(2,-10,4.6),(6.5,-7,4.4),(8,-2,3.8)])}[h]
        figs+=f'<g transform="translate({x} {y})"><g mask="url(#m{uid}{i})"><path d="M-14 34C-14 14 -6 7 0 7C6 7 14 14 14 34Z" fill="{A}"/><circle r="9.2" fill="{A}"/>{hair}</g></g>'
    return wrap('<g transform="translate(-4.5 -6) scale(1.14)">'+figs+'</g>',"0 0 64 64",A,B,uid,defs)
