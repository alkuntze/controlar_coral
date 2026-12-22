# Gera os SVGs do refino em ../finalistas. Uso: python3 gerar_tudo.py
import os,sys
sys.path.insert(0,os.path.dirname(__file__))
from regente import regente, regente_reduzido
from quarteto import quarteto
OUT=os.path.join(os.path.dirname(__file__),"..","finalistas")
CL=("#4a3fd0","#b3adf0"); ES=("#a5a0f5","#5048a8"); PR=("#000000","#9a9a9a"); BR=("#ffffff","#7d7d7d")
def w(nome,svg): open(os.path.join(OUT,nome),"w").write(svg)

w("regente-completo.svg",regente(*CL,uid="a"))
w("regente-completo-escuro.svg",regente(*ES,uid="b"))
w("regente-completo-preto.svg",regente(*PR,uid="c"))
w("regente-completo-branco.svg",regente(*BR,uid="d"))
w("regente-reduzido.svg",regente_reduzido(*CL,uid="e"))
w("regente-reduzido-escuro.svg",regente_reduzido(*ES,uid="f"))
w("regente-reduzido-preto.svg",regente_reduzido(*PR,uid="g"))
w("regente-reduzido-branco.svg",regente_reduzido(*BR,uid="h"))
# icone de app 512: fundo indigo sangrando, figura branca, arco em indigo claro
import re
miolo=regente_reduzido("#ffffff","#8e86ee",uid="i",f=.82)
miolo=re.sub(r'^<svg[^>]*>|</svg>$','',miolo)
k=7.4
app=(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><defs><clipPath id="ia"><rect width="512" height="512" rx="112"/></clipPath></defs>'
     f'<g clip-path="url(#ia)"><rect width="512" height="512" fill="{CL[0]}"/><g transform="translate({(512-64*k)/2:.1f} {512-64*k:.1f}) scale({k})">{miolo}</g></g></svg>')
w("regente-app.svg",app)
w("quarteto-completo.svg",quarteto(*CL,uid="j"))
w("quarteto-completo-escuro.svg",quarteto(*ES,uid="k"))
w("quarteto-completo-preto.svg",quarteto(*PR,uid="l"))
w("quarteto-completo-branco.svg",quarteto(*BR,uid="m"))
print("ok")
