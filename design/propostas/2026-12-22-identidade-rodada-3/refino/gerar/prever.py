import sys,subprocess,os
# prever.py arquivo.svg saida.png [tamanho] [fundo]
svg,png=sys.argv[1],sys.argv[2]; n=int(sys.argv[3]) if len(sys.argv)>3 else 512; bg=sys.argv[4] if len(sys.argv)>4 else "#fff"
html=os.path.splitext(png)[0]+".html"
open(html,"w").write(f'<body style="margin:0;background:{bg}"><img src="{svg}" width="{n}" height="{n}" style="display:block">')
subprocess.run(["google-chrome","--headless=new","--hide-scrollbars",f"--window-size={n},{n}",f"--screenshot={png}","file://"+os.path.abspath(html)],capture_output=True)
os.remove(html)
