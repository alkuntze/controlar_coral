# Identidade visual do Gestão de Coral

Guia mantido pelo web designer. Os arquivos-fonte da marca ficam em `design/marca/`; as propostas e capturas, em `design/propostas/`.

## Conceito: o Regente

Um regente de costas para quem olha, de frente para o coro, dentro do arco de uma igreja. A batuta levantada é o gesto que junta as vozes: é isso que a diretoria faz no sistema (chamar, escalar, avisar, receber quem chega). O arco lembra o espaço da celebração e o coro aparece atrás, em tom mais claro, sem rostos de ninguém em particular.

A marca do sistema não é a marca dos corais: cada coral tem o próprio logo e cor na página de inscrição e nas artes (ver o fim deste guia).

## Versões

| Versão | Arquivo | Onde usar |
|---|---|---|
| Completa (arco, coro, regente, batuta) | `design/marca/regente-completo.svg` (claro), `-escuro.svg`, `-branco.svg`, `-preto.svg` | Ilustração do login e estado vazio. Mínimo de uns 200 px de largura. |
| Reduzida (arco, regente e batuta, sem o coro) | `design/marca/regente-reduzido.svg`, `-escuro`, `-branco`, `-preto` | Menu lateral, topo do menu no celular, login no celular, impressões, itens pequenos (de 16 a 64 px). |
| Ícone de app | `design/marca/regente-app.svg` (quadrado arredondado índigo, figura branca) e `regente-app-maskable.svg` (sem cantos, figura menor, para o recorte do Android) | Favicon, ícone de atalho no celular. |

No código:
- `resources/js/components/app-logo-icon.tsx`: a versão reduzida em SVG embutido, com as duas cores da marca pelos tokens `--marca-1` e `--marca-2` (já mudam no tema escuro). Com `mono`, usa uma cor só (a cor do texto).
- `resources/js/components/app-logo.tsx`: símbolo com o nome do coral atual e o perfil (menu lateral).
- `resources/js/components/ilustracao-regente.tsx`: a versão completa, com arquivo próprio para o tema claro e para o escuro (`resources/js/assets/`). É decorativa (`alt=""`).
- `public/favicon.svg`, `favicon.ico` (16, 32 e 48 px), `apple-touch-icon.png` (180 px), `icon-192.png`, `icon-512.png`, `icon-maskable-512.png` e `manifest.json` (nome "Gestão de Coral"). Não há service worker nem uso offline.
- `resources/views/impressao/layout.blade.php`: a versão reduzida em preto e cinza, discreta, no canto do cabeçalho das impressões e PDFs. O nome do coral continua sendo o destaque.

Para refazer os SVG: os geradores estão em `design/propostas/2026-12-22-identidade-rodada-3/refino/gerar/` (`python3 gerar_tudo.py`).

## Paleta Índigo

Dois tons de marca, cada um com a versão para o tema claro e para o escuro:

| Token | Claro | Escuro | Uso |
|---|---|---|---|
| `--marca-1` (leitura) | `#4a3fd0` | `#a5a0f5` | Regente, batuta, botão principal |
| `--marca-2` (decorativo) | `#b3adf0` | `#5048a8` | Arco e coro. Só decoração: contraste de 2,0:1 (claro) e 2,6:1 (escuro) com o fundo, nunca para texto. |

Tokens do sistema em `resources/css/app.css` (os demais, como fundo, borda e texto, seguem neutros):

| Token | Claro | Escuro |
|---|---|---|
| `--primary` e `--sidebar-primary` | `oklch(0.46 0.21 275)` | `oklch(0.78 0.12 275)` |
| `--primary-foreground` e `--sidebar-primary-foreground` | `oklch(0.985 0.005 275)` | `oklch(0.2 0.05 275)` |
| `--sidebar-accent` | `oklch(0.935 0.035 275)` | `oklch(0.3 0.06 275)` |
| `--sidebar-accent-foreground` | `oklch(0.32 0.12 275)` | `oklch(0.985 0 0)` |
| `--ring` e `--sidebar-ring` | `oklch(0.62 0.16 275)` | `oklch(0.6 0.14 275)` |
| `--chart-1` a `--chart-5` | tons de índigo, violeta e azul | idem, mais claros |

Não mudam: as cores dos naipes (`resources/js/lib/naipes.ts`, `imagem-palco.ts`), o verde do WhatsApp, o vermelho de erro e exclusão, o âmbar de aviso e o verde de sucesso.

### Contraste (WCAG AA, medido)

| Par | Razão |
|---|---|
| Texto do botão principal sobre `--primary`, claro | 7,4:1 |
| Idem, escuro | 8,9:1 |
| `--sidebar-accent-foreground` sobre `--sidebar-accent`, claro | 10,8:1 |
| Texto claro sobre `--sidebar-accent`, escuro | 13,2:1 |
| `--primary` sobre o fundo, claro / escuro | 7,7:1 / 9,7:1 |
| `--ring` sobre o fundo (anel de foco, mínimo de 3:1), claro / escuro | 3,8:1 / 4,9:1 |

Regras: texto sempre a 4,5:1 ou mais; elementos de interface (anel de foco, ícones) a 3:1 ou mais; o `--marca-2` nunca carrega informação. Cor nova precisa ser conferida nos dois temas.

## Tipografia e forma

- Instrument Sans (400, 500 e 600), servida pelo próprio sistema (`@fontsource`). Nada de fonte de CDN.
- Raio `--radius: 0.625rem`. Ícones de interface: lucide-react.
- O nome "Gestão de Coral" aparece em Instrument Sans 600, sem logotipo desenhado à parte.

## Onde a marca aparece

- Telas de acesso (entrar, esqueci a senha, redefinir senha, verificação): no computador, duas colunas, com a ilustração completa e a frase do sistema de um lado e o formulário do outro; no celular, só o formulário, com o símbolo reduzido em cima (`layouts/auth/auth-simple-layout.tsx`).
- Menu lateral e menu do celular: símbolo reduzido ao lado do nome do coral.
- Estado vazio da lista de Coralistas (coral sem nenhum cadastro): ilustração completa, texto e os botões Novo coralista e Importar CSV, conforme a permissão. Quando a busca não acha ninguém, vale só a mensagem simples. Candidatas a ganhar o mesmo estado vazio ilustrado: Ensaios, Repertório, Eventos, Avisos e Inscrições.
- Impressões e PDFs: símbolo em preto e cinza no canto do cabeçalho.
- Favicon, atalho na tela do celular e `theme-color` (`#4a3fd0`, fora da página pública).

## O que não fazer

- Não usar o Regente como logo de um coral nem trocar a cor dele pela cor do coral.
- Não colocar o arco (tom 2) como única forma de informação nem sobre fundo que o faça sumir; sem o tom 1, o símbolo perde o sentido.
- Não redesenhar a figura, trocar a proporção ou aplicar efeitos (sombra, degradê, contorno). Usar os SVG de `design/marca/`.
- Não usar a versão completa abaixo de uns 200 px: use a reduzida.
- Não usar clichês: nota musical, clave de sol, microfone ou cruz num quadrado.
- Não adicionar fonte externa nem cor solta no lugar dos tokens.
- Antes de uso comercial da marca, fazer busca no INPI.

## Página pública de inscrição

Tem identidade própria, **configurada por coral** (logo, foto, cor e textos), na tela Inscrições, Página de inscrição. A cor do coral dá as demais pelo `resources/js/lib/cores.ts` (contraste calculado). Usa Alegreya 800 nos títulos e Alegreya Sans no texto, é sempre clara e tem CSS próprio (`resources/css/inscricao.css`, que só vale dentro de `.inscricao`). Por isso o Índigo do sistema não aparece nela.

A marca do Gestão de Coral fica só no rodapé "Desenvolvido por", discreta. Sem foto, a capa mostra quatro linhas que se encontram (uma por voz). O `theme-color` índigo do sistema também não vale nela.

Para QR Code e artes (`resources/js/lib/qrcode.ts`): ao mexer no desenho, ler as imagens geradas com um decodificador (jsQR e ZXing) em vários tamanhos antes de entregar.
