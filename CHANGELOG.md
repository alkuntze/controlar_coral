# Histórico de versões

Todas as mudanças que chegam a quem usa o sistema ficam registradas aqui.
O formato segue o [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e as versões seguem o
[versionamento semântico](https://semver.org/lang/pt-BR/) (`MAIOR.MENOR.CORREÇÃO`), com as regras do
agente [versionador](.claude/agents/versionador.md).

A versão atual fica no arquivo [VERSION](VERSION) e aparece no rodapé do sistema.

## [Não lançado]

## [2.8.1] - 2026-12-22

### Corrigido
- O ícone novo (o "Regente") passa a aparecer na aba do navegador. Depois da versão 2.8.0, muita gente continuava vendo o ícone antigo, porque o navegador guardava a imagem por muito tempo. Agora o endereço do ícone muda a cada versão, então as próximas trocas aparecem sozinhas. O mesmo vale para o ícone do atalho no celular.

### Observação para quem já usa
- Quem já estava com o sistema aberto pode precisar fechar a aba e abrir de novo (ou recarregar a página com Ctrl+F5) para ver o ícone novo. No celular, se o atalho na tela inicial ainda mostrar o ícone antigo, remova-o e adicione de novo. Não há passo especial no deploy.

## [2.8.0] - 2026-12-22

### Adicionado
- Identidade visual nova, o "Regente", na paleta índigo: logo no menu, na tela de login, no ícone da aba do navegador e no ícone do aplicativo. As cores dos naipes, do WhatsApp e dos avisos de erro continuam as mesmas.
- Dá para "Adicionar à tela inicial" no celular, e o sistema ganha um atalho com o ícone e o nome "Gestão de Coral", como um aplicativo.
- A tela de login, no computador, ficou em duas colunas, com uma ilustração ao lado do formulário.
- Em Coralistas, a lista vazia ganhou uma ilustração e uma mensagem que diferencia "nenhum coralista cadastrado ainda" de "a busca não encontrou ninguém".
- O Regente também aparece no cabeçalho das impressões.

### Alterado
- Mais conforto no celular: botões, campos, listas de escolha, caixas de marcar e calendário ficam com altura maior (44 px) em telas estreitas, o que facilita tocar com o dedo.
- O ícone de lupa da busca ficou centralizado nas listas, e os filtros "Só solistas" e "Falta adicionar" ficaram maiores.
- Ajustes de aparência no celular na paginação, na chamada, no mapa do palco, no menu lateral e na escolha de tema (claro, escuro ou automático).
- As cores do sistema, nos modos claro e escuro, passaram para o índigo.
- A página pública de inscrição não mudou: continua com a identidade visual de cada coral.

## [2.7.0] - 2026-12-20

### Adicionado
- Página pública de inscrição para cada coral, sem login, em um domínio só dela (`coral-inscricao.allkbyte.com.br/adventus`) ou, sem esse domínio configurado, em `/inscricao/adventus`. A tela é dividida, com logo, foto, cor e textos configuráveis e uma prévia antes de publicar.
- Cada pessoa se inscreve uma vez por ano, identificada pelo WhatsApp ou pelo e-mail. Para menores de idade, pede os dados do responsável. Há consentimento LGPD e proteções contra robôs e limite de inscrições por IP.
- Novo menu "Inscrições": lista, ficha do inscrito, situações, períodos de inscrição, exportação em CSV, aviso no painel quando há inscrições novas e opção de apagar as não aprovadas depois do período.
- Aprovar uma inscrição cria o coralista no naipe "A definir".
- Novos coralistas: baixar os contatos em arquivo .vcf, convite do grupo do WhatsApp, marcar "No grupo", exportar em CSV e imprimir a lista.
- Divulgação da inscrição: QR Code (PNG, PNG transparente e SVG), imagem para story, imagem para post e cartaz A4.
- Teste de voz, feito uma vez por pessoa, para novos e veteranos. Dá para marcar "Já fez o teste" em lote, e há uma seção na ficha e um selo na lista de coralistas.
- Perfil padrão "Diretor", com as mesmas permissões do Regente.
- Permissões novas: ver, gerenciar e configurar inscrições, e teste de voz dos coralistas.
- Em Corais, campo com o endereço da inscrição do coral.

### Corrigido
- A mensagem de erro de caixa de marcar obrigatória não sumia depois de marcar a caixa.

### Deploy
- Tem migration (roda sozinha no boot). Ela só acrescenta: cria as tabelas de inscrição e teste de voz, o endereço de cada coral existente, o naipe "A definir" e o perfil Diretor (onde ainda não existe um perfil da direção). Os perfis que já cadastram ou editam coralistas ganham as permissões novas. Os demais dados não mudam.
- Variável nova no ambiente: `INSCRICAO_DOMINIO` (domínio da página pública, sem `https://`). Mantenha `SESSION_DOMAIN=null`.
- Para usar o domínio próprio: criar o DNS e adicionar o segundo domínio no EasyPanel, na porta 8080. Veja o passo 8 de [docs/implantacao.md](docs/implantacao.md).
- Revise o termo de consentimento antes de divulgar a página.

## [2.6.0] - 2026-12-07

### Adicionado
- Mapa do palco, botão "Imprimir": folha só com o mapa, em A4 deitado, com as cores dos naipes, o fundo do palco em cima e a frente (público) embaixo, e a lista de quem não vai. A impressão fica registrada no log do sistema.
- Mapa do palco, botão "Imagem para WhatsApp": gera uma imagem (PNG) do mapa com o nome do coral, o evento, a data e os nomes coloridos por naipe. No celular abre o compartilhar do aparelho (basta escolher o WhatsApp); no computador baixa a imagem e avisa como anexá-la no WhatsApp Web.
- Mapas com mais de 10 colunas usam células mais estreitas na imagem, para caberem.
- Os dois botões só aparecem com o mapa salvo e ficam desativados enquanto houver alterações não salvas.

### Alterado
- A folha de impressão do evento continua trazendo o mapa, agora com o mesmo desenho da impressão do mapa.
- Deploy: sem migration, sem permissão nova e sem passo manual.

### Corrigido
- Nome com parênteses era abreviado de forma errada no mapa (aparecia "Lucimar (."); agora aparece "Lucimar".

## [2.5.0] - 2026-12-07

### Adicionado
- Frequência, aba Eventos: novo campo "Evento" com a lista dos eventos do período que têm chamada (ex.: "24/12/2026 às 19:30 · Título", para distinguir dois eventos no mesmo dia).
- Ao trocar as datas, a lista de eventos se atualiza sozinha.
- Escolhendo um evento, os quadros por naipe e por coralista, o CSV e a impressão mostram só ele; a impressão traz o evento no subtítulo.

### Alterado
- Um evento fora do período escolhido é ignorado (volta a valer todos os eventos do período).
- Deploy: sem migration, sem permissão nova e sem passo manual.

## [2.4.1] - 2026-12-07

### Corrigido
- Página de chamada do evento dava erro quando alguém da escala estava com "não vai" e ninguém tinha ausência avisada na data. Agora abre normalmente.

### Alterado
- Desempenho: a fonte do sistema (Instrument Sans) agora é servida pelo próprio sistema, e não mais por um site externo. Quando esse site não respondia, a primeira carga e o login levavam cerca de 30 segundos; agora levam cerca de 0,3 segundo. O visual é o mesmo.
- Privacidade: o endereço (IP) de quem usa o sistema deixa de ser enviado a um serviço de terceiros para carregar a fonte.
- Deploy: sem migration e sem passo manual; o build de produção instala o pacote novo da fonte pelo `package-lock.json`.

## [2.4.0] - 2026-12-07

### Adicionado
- Escala dos eventos: filtro por naipe (Todos, Soprano etc.) na parte "Escala" da página do evento e na página de montar/alterar a escala.
- Botão "Confirmar todos (N)" na parte "Escala" do evento: passa a confirmado só quem está "a confirmar" (quem avisou que não vai continua como está). Respeita o naipe filtrado, pede confirmação antes e grava um único registro no log do sistema ("Confirmar todos").
- O chefe de naipe confirma só o próprio naipe. Usa a permissão que já existe para lançar confirmação; não há permissão nova.

### Alterado
- Deploy: sem migration e sem passo manual.

## [2.3.0] - 2026-12-07

### Adicionado
- Chamada depois do evento (presente, atraso, falta, falta justificada), em página própria aberta pelo quadro "Chamada" na página do evento. Entram só os coralistas da escala; evento sem escala abre com os coralistas ativos.
- Ausência avisada na data do evento e confirmação "não vai" já chegam como falta justificada.
- A chamada abre no dia do evento. O chefe de naipe faz só o próprio naipe. Tudo fica registrado no log do sistema.
- Nova permissão "Fazer chamada (depois do evento)", no grupo Eventos. Quem já tinha a chamada dos ensaios (Regente, Secretária e Chefe de naipe nos perfis padrão) recebe a nova automaticamente.
- Tela Frequência com abas "Ensaios" e "Eventos"; a exportação CSV e a impressão seguem a aba escolhida.
- Painel: "Presença por naipe" mostra lado a lado os últimos 3 ensaios e os últimos 3 eventos.
- Ficha do coralista: quadro "Frequência nos últimos 3 meses", com ensaios e eventos.

### Alterado
- Deploy: a migration cria a tabela de presenças dos eventos e concede a permissão nova aos perfis citados. Não altera dados existentes, ninguém perde acesso e roda sozinha na subida; não há passo manual.

## [2.2.0] - 2026-12-07

### Adicionado
- Log do sistema mostra o dispositivo de cada ação (por exemplo, "Celular · Android 14 · Chrome 131"): tipo (celular, tablet ou computador), sistema e navegador. No detalhe do registro, o campo "Navegador" passou a se chamar "Dispositivo".
- Coluna "Dispositivo" na exportação CSV do log.
- Quadro "Acessos" no cadastro do usuário e na ficha do coralista (quando ele tem conta ligada), visível só para o administrador geral: último acesso (data e hora, dispositivo e IP), dispositivos já usados com primeiro e último login e quantidade de logins, e link para o log filtrado.

### Alterado
- O dispositivo também aparece no histórico antigo do log, pois é lido do que já estava gravado. Não exige passo extra no deploy (sem migration).

## [2.1.0] - 2026-12-06

### Adicionado
- Idade do coralista no formato "AA anos, MM meses e DD dias", calculada a partir da data de nascimento: coluna "Idade" na lista de coralistas e linha abaixo da data de nascimento na ficha.
- No formulário do coralista, a idade aparece em prévia e muda enquanto a data de nascimento é digitada.
- Coluna "Idade" na exportação CSV e na impressão/PDF da lista de coralistas.
- Quem nasceu em 29/02 completa ano em 28/02 nos anos que não são bissextos.

## [2.0.1] - 2026-12-06

### Corrigido
- Abrir uma página com um registro no endereço (por exemplo, um evento recém-criado) dava erro 500 por o coral atual ainda não estar definido. Agora o coral é definido antes de o registro ser buscado.
- O envio de aviso por e-mail passa a usar o coral do próprio aviso e a buscar destinatários apenas desse coral.
- Depois de trocar de coral, o menu podia mostrar páginas (e o perfil) do coral anterior. Agora a troca descarta as páginas já carregadas, e uma página aberta no coral anterior, em outra aba, recarrega sozinha.

## [2.0.0] - 2026-12-06

### Adicionado
- Vários corais na mesma instalação, cada um isolado: usuários, coralistas, agenda, repertório, avisos e log de um coral não aparecem em outro.
- Escolha e troca de coral no topo do menu, para quem participa de mais de um coral.
- Administrador geral: cadastra corais (com naipes, ocasiões e perfis padrão) e entra em qualquer coral.
- Perfis de acesso configuráveis por coral, com a grade de permissões e a opção "só o próprio naipe". Perfis padrão: Administrador, Regente, Secretária, Chefe de naipe e Pastor.
- Usuários do coral: uma conta pode estar em vários corais, com um perfil em cada um.
- Comando `php artisan coral:conferir-migracao`, para conferir os dados depois do deploy.
- Rodapé com os direitos reservados à ALLKByte Digital Solution e a versão do sistema.

### Alterado
- Os dados existentes passam a ser do coral 1, e cada usuário mantém o acesso que tinha, agora como perfil do coral.
- O log do sistema mostra só o coral atual. Logins e ações sobre corais aparecem só para o administrador geral.
- `php artisan db:seed` cria só o administrador geral. Naipes e ocasiões nascem com cada coral.

## [1.1.0] - 2026-12-06

### Adicionado
- Solistas: marca "Solista" no coralista, solistas por obra (com observação, ex.: "estrofe 2") e a indicação dos solos no evento, na impressão e na mensagem do WhatsApp.

## [1.0.0] - 2026-12-04

Primeira versão em produção.

### Adicionado
- Login e perfis (administrador, regente, secretária, chefe de naipe).
- Coralistas: cadastro, naipes e subnaipes com histórico, situação, importação CSV, aniversariantes e foto.
- Ensaios: agenda, chamada por naipe, ausências avisadas e frequência.
- Repertório: obras, partituras, kits de ensaio por naipe e links públicos.
- Eventos: setlist, escala, confirmação e mapa do palco (com foto e a lista de quem não vai).
- Avisos com e-mail, mensagens prontas para o WhatsApp (grupo e individual).
- Exportação CSV/PDF, LGPD (consentimento, baixar e excluir dados), log do sistema e paginação nas listas.

[Não lançado]: https://github.com/alkuntze/controlar_coral/compare/v2.8.1...HEAD
[2.8.1]: https://github.com/alkuntze/controlar_coral/compare/v2.8.0...v2.8.1
[2.8.0]: https://github.com/alkuntze/controlar_coral/compare/v2.7.0...v2.8.0
[2.7.0]: https://github.com/alkuntze/controlar_coral/compare/v2.6.0...v2.7.0
[2.6.0]: https://github.com/alkuntze/controlar_coral/compare/v2.5.0...v2.6.0
[2.5.0]: https://github.com/alkuntze/controlar_coral/compare/v2.4.1...v2.5.0
[2.4.1]: https://github.com/alkuntze/controlar_coral/compare/v2.4.0...v2.4.1
[2.4.0]: https://github.com/alkuntze/controlar_coral/compare/v2.3.0...v2.4.0
[2.3.0]: https://github.com/alkuntze/controlar_coral/compare/v2.2.0...v2.3.0
[2.2.0]: https://github.com/alkuntze/controlar_coral/compare/v2.1.0...v2.2.0
[2.1.0]: https://github.com/alkuntze/controlar_coral/compare/v2.0.1...v2.1.0
[2.0.1]: https://github.com/alkuntze/controlar_coral/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/alkuntze/controlar_coral/compare/v1.1.0...v2.0.0
[1.1.0]: https://github.com/alkuntze/controlar_coral/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/alkuntze/controlar_coral/releases/tag/v1.0.0
