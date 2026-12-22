from pessoas import *
import math

def membro(p0,p1,w0,w1):
    """braco afilado com pontas redondas: p0->p1, larguras w0,w1."""
    (x0,y0),(x1,y1)=p0,p1
    dx,dy=x1-x0,y1-y0; L=math.hypot(dx,dy); nx,ny=-dy/L,dx/L
    a=(x0+nx*w0/2,y0+ny*w0/2); b=(x1+nx*w1/2,y1+ny*w1/2)
    c=(x1-nx*w1/2,y1-ny*w1/2); d=(x0-nx*w0/2,y0-ny*w0/2)
    return (f"M{esp(a[0])} {esp(a[1])}L{esp(b[0])} {esp(b[1])}A{w1/2} {w1/2} 0 0 0 {esp(c[0])} {esp(c[1])}"
            f"L{esp(d[0])} {esp(d[1])}A{w0/2} {w0/2} 0 0 0 {esp(a[0])} {esp(a[1])}Z")

# arco de igreja (lancet): meia largura 100, arcos de raio 150
def arco(cx=128, mola=152, meia=100, R=150, base=246, inset=0):
    d=math.sqrt(R*R-(R-meia)**2)  # dy do apice
    r=R-inset; m=meia-inset
    off=R-meia  # centro do arco esquerdo fica a +off de cx
    ap=mola-math.sqrt(r*r-(off)**2)
    xl=cx-meia+inset; xr=cx+meia-inset
    return f"M{xl} {base}V{mola}A{r} {r} 0 0 1 {cx} {esp(ap)}A{r} {r} 0 0 1 {xr} {mola}V{base}", ap

def regente(A="#4a3fd0", B="#b3adf0", uid="rg"):
    cA, cB = A, B
    arco_int,_ = arco(inset=6)
    clipdef=f'<clipPath id="{uid}c"><path d="{arco_int} Z"/></clipPath>'
    itens=[]
    ar, ap = arco(inset=0, base=244)
    ar2, ap2 = arco(inset=12, base=244)
    moldura=f'<path d="{ar}" fill="none" stroke="{cB}" stroke-width="8"/><path d="{ar2}" fill="none" stroke="{cB}" stroke-width="2.6"/>'
    itens.append(Item(moldura, None))
    trasa=[(70,100,"coque"),(99,100,"curto"),(128,100,"longo"),(157,100,"cacho"),(186,100,"grisalho")]
    frente=[(53,142,"longo",{}),(91,142,"curto",{"oculos":True}),(128,142,"curto",{}),(165,142,"coque",{}),(203,142,"cacho",{})]
    coro=[]
    for x,y,t in trasa:
        b,s,c=pessoa_frente(t,cB,cB,sw=22,mono=True,boca=False,olhos=False,barba=(t=="grisalho"))
        coro.append(Item(b,s,c,x,y,.6))
    for x,y,t,kw in sorted(frente,key=lambda a:a[0]):
        b,s,c=pessoa_frente(t,cB,cB,sw=22,mono=True,**kw)
        coro.append(Item(b,s,c,x,y,.98))
    for it in coro: it.clip=f"{uid}c"
    itens+=coro
    s=1.9; hx,hy=108,180
    ombro=(hx+24*s, hy+27*s)
    cotovelo=(197,200); pulso=(205,154); mao=(206.5,145)
    tronco=f'<path d="{torso(30,60)}"/>'
    cabeca='<ellipse cx="0" cy="0" rx="10.2" ry="11.4"/><ellipse cx="-10.2" cy="3" rx="2.4" ry="3.6"/><ellipse cx="10.2" cy="3" rx="2.4" ry="3.6"/>'
    cut=('<path d="M-8.9 5.5Q-7.6 12 -3.8 13.4M8.9 5.5Q7.6 12 3.8 13.4" stroke-width="1.5"/>'
         '<path d="M-27 33Q0 22.5 27 33" stroke-width="1.4"/>'
         '<path d="M0 25L0 60" stroke-width="1.4"/>')
    itens.append(Item(f'<g fill="{cA}">{tronco}{cabeca}</g>',f'{tronco}{cabeca}',cut,hx,hy,s,0))
    m1=membro(ombro,cotovelo,17,13.5); m2=membro(cotovelo,pulso,13.5,9)
    braco=(f'<path fill="{cA}" d="{m1}"/><path fill="{cA}" d="{m2}"/>'
           f'<ellipse cx="{mao[0]}" cy="{mao[1]}" rx="6.2" ry="7.6" fill="{cA}" transform="rotate(8 {mao[0]} {mao[1]})"/>'
           f'<ellipse cx="{mao[0]-4.6}" cy="{mao[1]+2}" rx="2.3" ry="4.6" fill="{cA}" transform="rotate(20 {mao[0]-4.6} {mao[1]+2})"/>'
           f'<path d="M{mao[0]+1} {mao[1]-4}L{mao[0]+31} {mao[1]-84}" stroke="{cA}" stroke-width="3.9" stroke-linecap="round" fill="none"/>')
    sil=(f'<path d="{m1}"/><path d="{m2}"/><ellipse cx="{mao[0]}" cy="{mao[1]}" rx="6.2" ry="7.6"/>'
         f'<path d="M{mao[0]+1} {mao[1]-4}L{mao[0]+31} {mao[1]-84}" stroke-width="3.9" stroke-linecap="round"/>')
    cutb=f'<path d="M{pulso[0]-8} {pulso[1]+7}L{pulso[0]+7} {pulso[1]+4}" stroke-width="1.6"/>'
    itens.append(Item(braco,sil,cutb))
    defs=clipdef+f'<clipPath id="{uid}b"><rect x="-10" y="-10" width="276" height="254"/></clipPath>'
    d,corpo=renderizar(itens,uid,vao=3.4,extra_defs=defs)
    chao=f'<path d="M18 251H238" stroke="{cB}" stroke-width="7" stroke-linecap="round"/>'
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256"><defs>{d}</defs><g clip-path="url(#{uid}b)">{corpo}</g>{chao}</svg>'

def regente_reduzido(A="#4a3fd0", B="#b3adf0", uid="rr", coro=True, cheio=True, f=1.0):
    ar,_=arco(cx=32,mola=43,meia=28,R=40,base=66)
    if cheio: fundo=f'<path d="{ar}" fill="{B}"/>'
    else: fundo=f'<path d="{ar}" fill="none" stroke="{B}" stroke-width="6"/>'
    itens=[Item(fundo,None)]
    hx,hy,k=25,39,.8
    tronco=f'<path d="{torso(30,60,12)}"/>'
    cab='<ellipse cx="0" cy="0" rx="10.2" ry="11.4"/><ellipse cx="-10.2" cy="3" rx="2.4" ry="3.6"/><ellipse cx="10.2" cy="3" rx="2.4" ry="3.6"/>'
    ombro=(hx+24*k,hy+24*k); cot=(53,48); pul=(51.5,32.5); mao=(52,28.5)
    m1=membro(ombro,cot,10*f,8.2*f); m2=membro(cot,pul,8.2*f,6.4*f)
    cut=""
    if coro:
        # tres cabecas de coralistas "vazadas" no fundo cheio (mesmo recorte das figuras)
        for x in (17,32,47):
            cut+=f'<circle cx="{x}" cy="22" r="3.6" fill="#000" stroke="none"/>' if False else ""
    itens.append(Item(f'<g fill="{A}">{tronco}{cab}</g>',tronco+cab,"",hx,hy,k))
    br=(f'<path fill="{A}" d="{m1}"/><path fill="{A}" d="{m2}"/><ellipse cx="{mao[0]}" cy="{mao[1]}" rx="{4.9*f:.2f}" ry="{5.9*f:.2f}" fill="{A}"/>'
        f'<path d="M{mao[0]+.8} {mao[1]-2}L{mao[0]+7.2} {mao[1]-23.5}" stroke="{A}" stroke-width="{4.8*f:.2f}" stroke-linecap="round" fill="none"/>')
    sil=f'<path d="{m1}"/><path d="{m2}"/><ellipse cx="{mao[0]}" cy="{mao[1]}" rx="{4.9*f:.2f}" ry="{5.9*f:.2f}"/><path d="M{mao[0]+.8} {mao[1]-2}L{mao[0]+7.2} {mao[1]-23.5}" stroke-width="{4.8*f:.2f}" stroke-linecap="round"/>'
    itens.append(Item(br,sil,""))
    clip=f'<clipPath id="{uid}b"><rect x="-4" y="-4" width="72" height="68"/></clipPath>'
    d,corpo=renderizar(itens,uid,vao=2.2,extra_defs=clip,W=64,H=64)
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs>{d}</defs><g clip-path="url(#{uid}b)">{corpo}</g></svg>'

if __name__=="__main__":
    import sys
    open(sys.argv[1],"w").write(regente()); open(sys.argv[1].replace(".svg","-r.svg"),"w").write(regente_reduzido())
    open(sys.argv[1].replace(".svg","-r2.svg"),"w").write(regente_reduzido(cheio=False))
    open(sys.argv[1].replace(".svg","-re.svg"),"w").write(regente_reduzido("#a5a0f5","#5048a8"))
    open(sys.argv[1].replace(".svg","-r2e.svg"),"w").write(regente_reduzido("#a5a0f5","#5048a8",cheio=False))
