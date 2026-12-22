from pessoas import *

def quarteto(A="#4a3fd0", B="#b3adf0", uid="qt", pauta=True):
    gente=[ # do fundo para a frente: soprano, contralto, tenor, baixo
        (212,92,1.36,"coque",dict(voz="e",bot=150,gola="v"),2),
        (158,114,1.44,"cacho",dict(voz="o",bot=150),-2),
        (102,132,1.50,"curto",dict(voz="a",bot=150,gola="camisa"),2),
        (46,150,1.60,"grisalho",dict(voz="o",oculos=True,bot=150,gola="cardiga"),-2),
    ]
    itens=[]
    if pauta:
        L=""
        for k in range(4):
            o=(k-1.5)*13
            L+=f'<path d="M-6 {162+o} C60 {150+o} 150 {92+o} 262 {48+o}" fill="none" stroke="{B}" stroke-width="4.4" stroke-linecap="round"/>'
        itens.append(Item(L,None))
    for x,y,k,t,kw,rot in gente:
        b,s,c=pessoa_frente(t,A,B,**kw)
        itens.append(Item(b,s,c,x,y,k,rot))
    clip=f'<clipPath id="{uid}b"><rect x="-10" y="-10" width="276" height="246"/></clipPath>'
    d,corpo=renderizar(itens,uid,vao=3.2,extra_defs=clip)
    chao=f'<path d="M14 246H242" stroke="{B}" stroke-width="7" stroke-linecap="round"/>'
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256"><defs>{d}</defs><g clip-path="url(#{uid}b)">{corpo}</g>{chao}</svg>'
if __name__=="__main__":
    import sys; open(sys.argv[1],"w").write(quarteto())
