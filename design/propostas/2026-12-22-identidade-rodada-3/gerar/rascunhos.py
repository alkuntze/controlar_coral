A="#4a3fd0";B="#b3adf0"
def svg(b): return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120">{b}</svg>'
R={}
# 1 quatro bocas
f=""
for i,(x,rx,ry) in enumerate([(18,3,5),(44,5.5,3),(72,3.5,6.5),(100,6,6)]):
    f+=f'<circle cx="{x}" cy="60" r="12.5" fill="{A}"/><ellipse cx="{x}" cy="64" rx="{rx}" ry="{ry}" fill="#fff"/><path d="M{x-7} 55Q{x-4.5} 51 {x-2} 55M{x+2} 55Q{x+4.5} 51 {x+7} 55" stroke="#fff" stroke-width="2" fill="none" stroke-linecap="round"/>'
R[1]=(f,"Quatro bocas","Quatro rostos, cada boca numa vogal.","Descartado: vira emoji de reações e some a 16 px.")
# 2 mao
R[2]=(f'<path d="M34 80C34 66 42 60 52 60V38C52 33 60 33 60 38V58C62 55 70 55 70 60C73 58 80 59 80 64C84 63 88 67 88 72V84C88 98 78 106 62 106C46 106 34 98 34 80Z" fill="{A}"/><path d="M66 56L96 14" stroke="{A}" stroke-width="4" stroke-linecap="round"/><path d="M92 40Q104 38 108 26M96 54Q110 52 114 42" stroke="{B}" stroke-width="4" fill="none" stroke-linecap="round"/>',"Mão do regente","Punho com batuta e som saindo.","Descartado: mão é difícil de desenhar bem e vira ícone de mão genérico.")
# 3 rosacea
f=f'<circle cx="60" cy="60" r="46" fill="none" stroke="{A}" stroke-width="5"/>'
import math
for k in range(4):
    a=k*90
    f+=f'<ellipse cx="60" cy="34" rx="12" ry="20" fill="{A if k%2==0 else B}" transform="rotate({a} 60 60)"/>'
f+=f'<circle cx="60" cy="60" r="9" fill="#fff" stroke="{A}" stroke-width="4"/>'
R[3]=(f,"Rosácea das vozes","Vitral de quatro pétalas, uma por voz.","Descartado: parece flor ou hélice e não tem personagem.")
# 4 passaros na pauta
f="".join(f'<path d="M6 {40+k*13}H114" stroke="{B}" stroke-width="2.5"/>' for k in range(4))
for x,y in [(26,40),(52,66),(78,53),(100,40)]:
    f+=f'<ellipse cx="{x}" cy="{y-7}" rx="8" ry="6" fill="{A}"/><circle cx="{x+6}" cy="{y-13}" r="4" fill="{A}"/><path d="M{x+9} {y-14}L{x+15} {y-12}L{x+9} {y-11}Z" fill="{A}"/>'
R[4]=(f,"Pássaros na pauta","Quatro aves pousadas nas quatro linhas.","Descartado: pássaro em fio é o clichê de Twitter e de papel de parede de berçário.")
# 7 coracao de silhuetas
f=""
pts=[(60,96),(42,80),(78,80),(28,62),(60,66),(92,62),(32,44),(50,34),(70,34),(88,44)]
for x,y in pts: f+=f'<circle cx="{x}" cy="{y}" r="7.5" fill="{A}"/>'
R[7]=(f,"Gente em coração","Silhuetas formam um coração.","Descartado: clichê de comunidade e doação; a 16 px é um coração.")
# 10 boca-sino
R[10]=(f'<path d="M24 92C32 86 34 70 34 56C34 38 46 26 60 26C74 26 86 38 86 56C86 70 88 86 96 92Z" fill="{A}"/><ellipse cx="60" cy="62" rx="9" ry="14" fill="#fff"/><circle cx="60" cy="100" r="7" fill="{A}"/>',"Boca-sino","Um sino cuja abertura é uma boca cantando.","Descartado: sino diz alarme e notificação, e a boca fica assustadora.")
# 11 arvore de cabecas
f=f'<path d="M54 110L58 70H62L66 110Z" fill="{A}"/>'
for x,y,r in [(60,28,14),(38,40,13),(82,40,13),(28,60,12),(92,60,12),(50,54,13),(72,54,13)]:
    f+=f'<circle cx="{x}" cy="{y}" r="{r}" fill="{A if (x+y)%2==0 else B}"/>'
R[11]=(f,"Árvore de vozes","Copa feita de cabeças.","Descartado: parece logo de ecologia ou de árvore genealógica.")
# 12 roda de perfis
face="M80 252L84 178C64 162 56 124 66 96C76 62 112 44 146 54C172 62 184 84 184 104C186 112 188 116 190 122L206 148Q209 157 198 159L190 161Q196 168 192 174L190 188Q194 196 186 202C190 216 178 224 162 222L140 216C138 232 140 242 146 252Z"
f=""
for k in range(4):
    f+=f'<g transform="translate(60 60) rotate({k*90+90}) translate(-27 -62) scale(.2)"><path d="M60 40L140 40L200 120L140 200L60 200Z" fill="none"/><path d="M70 60C70 60 150 60 190 120L206 148Q209 157 198 159L190 161Q196 168 192 174L190 188Q194 196 186 202C190 216 178 224 162 222L110 220C70 200 60 120 70 60Z" fill="{A if k%2==0 else B}"/></g>'
R[12]=(f,"Roda de perfis","Quatro perfis voltados ao centro.","Descartado: lembra logos de diversidade e de ONG, e a 16 px é uma estrela borrada.")
# 13 vitral com pomba
R[13]=(f'<path d="M16 112V50A44 44 0 0 1 104 50V112Z" fill="{B}"/><path d="M38 70C50 54 70 56 80 68C88 56 98 54 104 56C96 70 84 80 70 80L60 92L56 80C48 80 40 76 38 70Z" fill="{A}"/><path d="M16 80H104M60 6V112" stroke="#fff" stroke-width="3"/>',"Vitral com pomba","Janela de igreja com uma pomba.","Descartado: pomba é o clichê de todas as igrejas e do Espírito Santo, e o vitral esconde a pomba.")
# 14 labios com pauta
f=f'<path d="M12 62C28 36 46 40 60 48C74 40 92 36 108 62C92 88 74 90 60 84C46 90 28 88 12 62Z" fill="{A}"/>'+"".join(f'<path d="M24 {56+k*5}H96" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>' for k in range(4))
R[14]=(f,"Boca-pauta","Lábios cujo vão são as quatro linhas.","Descartado: parece logo de rock, de batom ou de dentista.")
