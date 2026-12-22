import sys,subprocess,os
from PIL import Image
# mini.py svg saida.png : mostra 16/32 reais e ampliados, claro e escuro
svg=sys.argv[1]; svge=sys.argv[2]; out=sys.argv[3]
tmp=os.path.dirname(out)
imgs={}
for n in (16,32,64):
  for nome,bg in (("c","#ffffff"),("e","#14131c")):
    h=f'{tmp}/_m.html'; p=f'{tmp}/_m{n}{nome}.png'
    open(h,"w").write(f'<body style="margin:0;background:{bg}"><img src="{os.path.abspath(svg if nome=="c" else svge)}" width="{n}" height="{n}" style="display:block">')
    subprocess.run(["google-chrome","--headless=new","--hide-scrollbars",f"--window-size={n},{n}",f"--screenshot={p}","file://"+h],capture_output=True)
    imgs[(n,nome)]=Image.open(p).convert("RGB")
W=Image.new("RGB",(900,260),"#cccccc")
x=10
for nome,bg in (("c","#fff"),("e","#14131c")):
  for n in (16,32):
    W.paste(imgs[(n,nome)],(x,10)); x+=n+10
  # ampliados
  W.paste(imgs[(16,nome)].resize((192,192),Image.NEAREST),(x,10)); x+=200
  W.paste(imgs[(32,nome)].resize((192,192),Image.NEAREST),(x,10)); x+=200
  x+=0
W.save(out)
