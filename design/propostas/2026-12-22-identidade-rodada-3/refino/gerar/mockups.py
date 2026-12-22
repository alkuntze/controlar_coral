import os,subprocess,re
H=os.path.dirname(os.path.abspath(__file__)); R=os.path.join(H,".."); M=R+"/mockups"; C=R+"/capturas"
OLD="../../finalistas/"; NEW="../finalistas/"
FONTS='''@font-face{font-family:IS;src:url(../../assets/instrument-sans-latin-400-normal-DRC__1Mx.woff2);font-weight:400}
@font-face{font-family:IS;src:url(../../assets/instrument-sans-latin-500-normal-Dk9ku72i.woff2);font-weight:500}
@font-face{font-family:IS;src:url(../../assets/instrument-sans-latin-600-normal-B7fBEWYG.woff2);font-weight:600}
@font-face{font-family:Alegreya;src:url(../../assets/alegreya-latin-800-normal.woff2);font-weight:800}
*{box-sizing:border-box}body{margin:0;font-family:IS,sans-serif;color:var(--foreground)}'''
LUZ="--background:oklch(0.995 0.006 275);--foreground:oklch(0.18 0.02 275);--primary:oklch(0.46 0.21 275);--primary-foreground:oklch(0.985 0.005 275);--muted:oklch(0.965 0.008 275);--muted-foreground:oklch(0.5 0.02 275);--border:oklch(0.915 0.01 275);--input:oklch(0.915 0.01 275);--sidebar:oklch(0.975 0.008 275);--sidebar-accent:oklch(0.935 0.035 275);--sidebar-accent-foreground:oklch(0.32 0.12 275);--sidebar-primary:oklch(0.46 0.21 275);--sidebar-border:oklch(0.915 0.01 275);--card:oklch(1 0 0);"
ESC="--background:oklch(0.17 0.015 275);--foreground:oklch(0.97 0.006 275);--primary:oklch(0.78 0.12 275);--primary-foreground:oklch(0.2 0.05 275);--muted:oklch(0.26 0.015 275);--muted-foreground:oklch(0.72 0.02 275);--border:oklch(0.28 0.015 275);--input:oklch(0.3 0.015 275);--sidebar:oklch(0.2 0.02 275);--sidebar-accent:oklch(0.3 0.06 275);--sidebar-accent-foreground:oklch(0.97 0.006 275);--sidebar-primary:oklch(0.78 0.12 275);--sidebar-border:oklch(0.28 0.015 275);--card:oklch(0.21 0.015 275);"
CSS=FONTS+'''
.ph{width:390px;height:760px;position:relative;overflow:hidden;background:var(--background);border-radius:16px;display:flex;flex-direction:column;font-size:14px}
.in{height:44px;border:1px solid var(--input);border-radius:8px;display:flex;align-items:center;padding:0 12px;margin-top:6px;color:var(--muted-foreground)}
.bt{height:44px;border-radius:8px;background:var(--primary);color:var(--primary-foreground);display:flex;align-items:center;justify-content:center;font-weight:500;padding:0 16px;gap:8px}
.bt.o{background:transparent;color:var(--foreground);border:1px solid var(--input)}
.nv{height:44px;border-radius:8px;display:flex;align-items:center;gap:12px;padding:0 10px}.nv.on{background:var(--sidebar-accent);color:var(--sidebar-accent-foreground);font-weight:500}.nv.on svg{color:var(--sidebar-primary)}
.mu{color:var(--muted-foreground)}'''
def ic(d): return f'<svg width=20 height=20 viewBox="0 0 24 24" fill=none stroke=currentColor stroke-width=2 stroke-linecap=round stroke-linejoin=round style="flex:none">{d}</svg>'
NAV=[("Painel",'<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>'),
("Coralistas",'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>'),
("Ensaios",'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'),
("Repertório",'<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>'),
("Eventos",'<path d="M3 21h18M5 21V9l7-6 7 6v12"/>'),
("Inscrições",'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>')]
def nav(ativo="Coralistas"): return "".join(f'<div class="nv{" on" if n==ativo else ""}">{ic(d)}{n}</div>' for n,d in NAV)
def img(src,w,extra=""): return f'<img src="{src}" width="{w}" height="{w}" style="display:block;flex:none;{extra}">'
def sufixo(esc): return "-escuro" if esc else ""
def login_phone(esc,marca="regente"):
    v=ESC if esc else LUZ
    return f'''<div class=ph style="{v}color:var(--foreground)"><div style="flex:1;display:flex;flex-direction:column;justify-content:center;padding:30px;gap:24px">
<div style="display:flex;flex-direction:column;align-items:center;gap:4px;text-align:center">{img(NEW+marca+"-completo"+sufixo(esc)+".svg",200)}<b style="font:600 22px IS;letter-spacing:-.015em;margin-top:6px">Gestão de Coral</b><div class=mu style="margin-top:6px">Entre para cuidar do seu coral</div></div>
<div style="display:flex;flex-direction:column;gap:14px"><div><b style="font-weight:500">E-mail</b><div class=in>voce@igreja.org</div></div><div><b style="font-weight:500">Senha</b><div class=in>••••••••</div></div><div class=bt>Entrar</div></div>
<div class=mu style="text-align:center;font-size:12px">Gestão de Coral · versão 2.7.0</div></div></div>'''
def menu_phone(esc):
    v=ESC if esc else LUZ
    s=NEW+"regente-reduzido"+sufixo(esc)+".svg"
    return f'''<div class=ph style="{v}color:var(--foreground)"><div style="height:56px;border-bottom:1px solid var(--border);display:flex;align-items:center;padding:0 12px;font-weight:500">Coralistas</div>
<div class=mu style="padding:16px">Lista de coralistas...</div><div style="position:absolute;inset:0;background:#0007"></div>
<div style="position:absolute;inset:0 70px 0 0;background:var(--sidebar);border-right:1px solid var(--sidebar-border);padding:10px;display:flex;flex-direction:column;gap:2px;box-shadow:8px 0 30px #0004">
<div style="display:flex;gap:10px;align-items:center;padding:6px 6px 14px">{img(s,40)}<div><b style="font-weight:600;display:block">Gestão de Coral</b><span class=mu style="font-size:12px">Coral Vozes de Sião</span></div></div>
{nav()}<div class=mu style="margin-top:auto;font-size:11px;padding:8px;display:flex;align-items:center;gap:6px">{img(s,16)}Gestão de Coral · v2.7.0</div></div></div>'''
def pagina(corpo,w,h,nome,extra=""):
    open(f"{M}/{nome}.html","w").write(f'<!doctype html><meta charset=utf-8><style>{CSS}{extra}</style><body style="width:{w}px;height:{h}px;overflow:hidden">{corpo}</body>')
    subprocess.run(["google-chrome","--headless=new","--hide-scrollbars",f"--window-size={w},{h}",f"--screenshot={C}/{nome}.png","file://"+f"{M}/{nome}.html"],capture_output=True)

# ---- 1. login e menu a 390 (claro/escuro)
pagina(f'<div style="background:#cfcddb;padding:16px;display:flex;gap:16px;width:1700px;height:792px">{login_phone(False)}{login_phone(True)}{menu_phone(False)}{menu_phone(True)}</div>',1700,792,"03-login-menu-regente-390")

# ---- 2. login 1280: tela dividida, ilustracao do Regente a esquerda
def login_desktop(esc):
    v=ESC if esc else LUZ
    s=NEW+"regente-completo"+sufixo(esc)+".svg"
    pn="oklch(0.2 0.03 275)" if esc else "oklch(0.955 0.025 275)"
    return f'''<div style="{v}background:var(--background);color:var(--foreground);width:1280px;height:800px;display:grid;grid-template-columns:1fr 1fr">
<div style="background:{pn};display:flex;flex-direction:column;align-items:center;justify-content:center;gap:28px;padding:48px">{img(s,380)}
<div style="text-align:center;max-width:380px"><b style="font:600 24px IS;letter-spacing:-.015em">Gestão de Coral</b><div class=mu style="margin-top:8px;line-height:1.5;text-wrap:balance">Coralistas, ensaios, repertório e escalas num lugar só.</div></div></div>
<div style="display:flex;align-items:center;justify-content:center"><div style="width:380px;display:flex;flex-direction:column;gap:20px">
<div><b style="font:600 24px IS;letter-spacing:-.015em">Entrar</b><div class=mu style="margin-top:6px">Use o e-mail e a senha da sua conta.</div></div>
<div><b style="font-weight:500">E-mail</b><div class=in>voce@igreja.org</div></div><div><b style="font-weight:500">Senha</b><div class=in>••••••••</div></div><div class=bt>Entrar</div>
<div class=mu style="font-size:12px;text-align:center">Gestão de Coral · versão 2.7.0</div></div></div></div>'''
pagina(login_desktop(False),1280,800,"04-login-regente-1280-claro")
pagina(login_desktop(True),1280,800,"04-login-regente-1280-escuro")

# ---- 3. antes e depois
from PIL import Image
os.makedirs(M+"/px",exist_ok=True)
def px(svg,n,bg,z=1,tag=""):
    nome=f"{M}/px/{os.path.basename(svg)[:-4]}-{n}-{bg[1:]}"
    h=nome+".html"; p=nome+".png"
    open(h,"w").write(f'<body style="margin:0;background:{bg}"><img src="{os.path.abspath(svg)}" width="{n}" height="{n}" style="display:block">')
    subprocess.run(["google-chrome","--headless=new","--hide-scrollbars",f"--window-size={n},{n}",f"--screenshot={p}","file://"+h],capture_output=True)
    if z>1:
        im=Image.open(p).convert("RGB").resize((n*z,n*z),Image.NEAREST); p=nome+f"x{z}.png"; im.save(p)
    return "px/"+os.path.basename(p)
ANT=R+"/../finalistas/"
def folha_marca(nome,titulo,antigo_c,antigo_e,novo_c,novo_e,antigo_r,antigo_re,novo_r,novo_re,legenda):
    def bloco(lbl,c,e,r,re_):
        out=f'<div style="padding:18px;border:1px solid #d9d7e4;border-radius:12px;background:#fff"><div style="font:600 16px IS;margin-bottom:10px">{lbl}</div><div style="display:flex;gap:12px">'
        out+=f'<div style="background:#fff;border:1px solid #eee;border-radius:10px;padding:6px">{img(c,300)}</div><div style="background:#14131c;border-radius:10px;padding:6px">{img(e,300)}</div></div>'
        if r:
            out+='<div style="display:flex;gap:14px;align-items:flex-end;margin-top:14px">'
            for src,bgc in ((r,"#ffffff"),(re_,"#14131c")):
                out+=f'<div style="text-align:center"><div style="display:flex;gap:8px;align-items:flex-end;justify-content:center;padding:8px;background:{bgc};border-radius:8px;border:1px solid #e5e3ee">'
                out+=f'<img src="{px(src,16,bgc)}"><img src="{px(src,32,bgc)}"></div></div>'
                out+=f'<div style="background:{bgc};padding:6px;border-radius:8px;border:1px solid #e5e3ee;display:flex;gap:6px"><img src="{px(src,16,bgc,10)}"><img src="{px(src,32,bgc,5)}"></div>'
            out+='</div><div style="font-size:11px;color:#6a6880;margin-top:4px">16 e 32 px reais, e ampliados (16 a 10x, 32 a 5x)</div>'
        return out+'</div>'
    corpo=f'''<div style="padding:24px;background:#f4f3f9;width:1900px"><div style="font:600 22px IS;margin-bottom:14px">{titulo}</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">{bloco("Antes (rodada 3)",antigo_c,antigo_e,antigo_r,antigo_re)}{bloco("Depois (refino)",novo_c,novo_e,novo_r,novo_re)}</div>
<div style="margin-top:14px;font-size:13px;color:#4a4860;max-width:1200px;line-height:1.5">{legenda}</div></div>'''
    pagina(corpo,1900,800 if antigo_r else 520,nome)
A="../../../finalistas/" if False else "../../finalistas/"
folha_marca("05-antes-depois-regente","Regente: antes e depois",A+"regente-completo.svg",A+"regente-completo-escuro.svg",NEW+"regente-completo.svg",NEW+"regente-completo-escuro.svg",
  ANT+"regente-reduzido.svg",ANT+"regente-reduzido-escuro.svg",R+"/finalistas/regente-reduzido.svg",R+"/finalistas/regente-reduzido-escuro.svg",
  "O coro deixou de ser pinos iguais: ombros, cabelos diferentes, duas fileiras (a de tras menor), rostos que cantam. O regente de costas tem orelhas, nuca, gola e costura do paleto; o braco tem ombro, cotovelo e punho, e a batuta e fina. O arco virou janela de igreja, com filete interno e piso de palco.")
folha_marca("06-antes-depois-quarteto","Quarteto: antes e depois",A+"quarteto-completo.svg",A+"quarteto-completo-escuro.svg",NEW+"quarteto-completo.svg",NEW+"quarteto-completo-escuro.svg",None,None,None,None,
  "As quatro vozes sobem pela pauta como notas: soprano (coque), contralto (cachos), tenor (cabelo curto) e baixo (oculos, cabelo grisalho, cardigan). Bocas diferentes por voz, olhos fechados de quem canta, mesmo molde de pessoa do Regente.")

# ---- 4. usos do Quarteto
def quarteto_s(esc,n): return img(NEW+"quarteto-completo"+sufixo(esc)+".svg",n)
def shell(esc,w,h,conteudo,mobile=False):
    v=ESC if esc else LUZ
    s=NEW+"regente-reduzido"+sufixo(esc)+".svg"
    if mobile:
        return f'''<div class=ph style="{v}color:var(--foreground);width:{w}px;height:{h}px"><div style="height:56px;border-bottom:1px solid var(--border);display:flex;align-items:center;padding:0 12px;gap:10px;font-weight:600">{img(s,28)}Coralistas</div>{conteudo}</div>'''
    return f'''<div style="{v}background:var(--background);color:var(--foreground);width:{w}px;height:{h}px;display:flex;font-size:14px">
<div style="width:256px;background:var(--sidebar);border-right:1px solid var(--sidebar-border);padding:12px;display:flex;flex-direction:column;gap:2px">
<div style="display:flex;gap:10px;align-items:center;padding:6px 6px 16px">{img(s,40)}<div><b style="font-weight:600;display:block">Gestão de Coral</b><span class=mu style="font-size:12px">Coral Vozes de Sião</span></div></div>{nav()}</div>
<div style="flex:1;display:flex;flex-direction:column"><div style="height:56px;border-bottom:1px solid var(--border);display:flex;align-items:center;padding:0 24px;font-weight:500">Coralistas</div><div style="flex:1;padding:24px">{conteudo}</div></div></div>'''
def vazio(esc,n):
    return f'''<div style="border:1px dashed var(--border);border-radius:12px;background:var(--card);display:flex;flex-direction:column;align-items:center;text-align:center;padding:{40 if n>300 else 24}px 24px;gap:6px">{quarteto_s(esc,n)}
<b style="font:600 20px IS;letter-spacing:-.01em;margin-top:6px">Nenhum coralista cadastrado ainda</b>
<div class=mu style="max-width:420px;line-height:1.5">Cadastre o primeiro coralista ou importe uma planilha CSV. Eles aparecem aqui, separados por naipe.</div>
<div style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap;justify-content:center"><div class=bt>Cadastrar coralista</div><div class="bt o">Importar planilha</div></div></div>'''
corpo=f'<div style="background:#cfcddb;padding:16px;display:flex;gap:16px;width:1740px;height:792px;align-items:flex-start"><div style="border-radius:16px;overflow:hidden;flex:none">{shell(False,1000,760,vazio(False,260))}</div><div style="display:flex;gap:16px;flex:none">'
corpo+=f'{shell(True,330,760,"<div style=padding:16px>"+vazio(True,220).replace("padding:24px 24px","padding:20px 14px")+"</div>",True).replace("width:390px","width:330px")}'
corpo+=f'</div></div>'
pagina(corpo,1400,792,"07-quarteto-uso-estado-vazio")

# capa/cabecalho de impressao (A4)
def cabecalho_impressao():
    return f'''<div style="background:#cfcddb;padding:20px;width:1100px;height:560px"><div style="background:#fff;width:794px;height:520px;margin:0 auto;padding:40px 48px;color:#17161f;box-shadow:0 8px 30px #0003;position:relative;overflow:hidden">
<div style="display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #17161f;padding-bottom:14px">
<div><div style="font:600 12px IS;letter-spacing:.02em;color:#4a4860">Coral Vozes de Sião</div><div style="font:600 34px IS;letter-spacing:-.02em;margin-top:4px;line-height:1.1">Lista de coralistas</div><div style="font-size:13px;color:#4a4860;margin-top:6px">Gerado em 22/12/2026 · 48 coralistas ativos</div></div>
{img(NEW+"quarteto-completo-preto.svg",130)}</div>
<table style="width:100%;border-collapse:collapse;margin-top:18px;font-size:13px"><tr style="text-align:left;border-bottom:1px solid #999"><th style="padding:6px 4px">Nome</th><th>Naipe</th><th>Telefone</th><th>Situação</th></tr>
{"".join(f'<tr style="border-bottom:1px solid #ddd"><td style="padding:8px 4px">{a}</td><td>{b}</td><td style="font-variant-numeric:tabular-nums">{c}</td><td>Ativo</td></tr>' for a,b,c in [("Ana Beatriz Moura","Soprano 1","(49) 99999-8888"),("Carlos Eduardo Lima","Baixo","(49) 98888-7777"),("Joana Ferreira","Contralto 2","(49) 99777-6666"),("Marcos Vinícius Reis","Tenor 1","(49) 98666-5555")])}</table></div></div>'''
pagina(cabecalho_impressao(),1100,560,"08-quarteto-uso-impressao")

# login com o Quarteto ao lado do formulario
def login_q(esc):
    v=ESC if esc else LUZ
    pn="oklch(0.2 0.03 275)" if esc else "oklch(0.955 0.025 275)"
    s=NEW+"regente-reduzido"+sufixo(esc)+".svg"
    return f'''<div style="{v}background:var(--background);color:var(--foreground);width:1280px;height:800px;display:grid;grid-template-columns:1.1fr 1fr">
<div style="background:{pn};display:flex;flex-direction:column;justify-content:flex-end;padding:56px 56px 0;gap:28px;overflow:hidden">
<div style="max-width:440px"><b style="font:600 40px IS;letter-spacing:-.02em;line-height:1.1">Cada voz no seu lugar.</b><div class=mu style="margin-top:12px;line-height:1.5;font-size:16px">Coralistas, ensaios, repertório e escalas num lugar só.</div></div>
<div style="align-self:center;margin-bottom:-6px">{img(NEW+"quarteto-completo"+sufixo(esc)+".svg",540)}</div></div>
<div style="display:flex;align-items:center;justify-content:center"><div style="width:380px;display:flex;flex-direction:column;gap:20px">
<div style="display:flex;align-items:center;gap:12px">{img(s,44)}<b style="font:600 22px IS;letter-spacing:-.015em">Gestão de Coral</b></div>
<div><b style="font:600 24px IS;letter-spacing:-.015em">Entrar</b><div class=mu style="margin-top:6px">Use o e-mail e a senha da sua conta.</div></div>
<div><b style="font-weight:500">E-mail</b><div class=in>voce@igreja.org</div></div><div><b style="font-weight:500">Senha</b><div class=in>••••••••</div></div><div class=bt>Entrar</div></div></div></div>'''
pagina(login_q(False),1280,800,"09-quarteto-uso-login-1280-claro")
pagina(login_q(True),1280,800,"09-quarteto-uso-login-1280-escuro")
