# Gestão de Coral

Sistema web para a regência e a diretoria de **um coral de igreja** gerenciarem coralistas, ensaios, repertório e celebrações.
Idioma do produto e do código voltado ao usuário: português (pt-BR).

## Stack
- Laravel 12 (backend) + React via **Inertia** (monolito, starter kit React oficial do Laravel 12)
- PostgreSQL
- Git/GitHub

## Contexto do coral
- 20 a 100 coralistas, 4 naipes (S, C, T, B) com subdivisões (S1/S2 etc.)
- Uma instalação = um coral (sem multi-tenant por enquanto)
- **Só regente e diretoria fazem login.** Coralistas não acessam o sistema na V1; recebem tudo pelo WhatsApp
- Não há mensalidade hoje, mas pode haver no futuro: o modelo de dados deve permitir adicionar cobrança depois

## Escopo da V1
1. Login e perfis: administrador, regente, chefe de naipe
2. Coralistas: cadastro, naipe/subnaipe com histórico de troca, situação (ativo/afastado/desligado), importação CSV, aniversariantes
3. Ensaios: agenda recorrente, chamada por naipe (presente, falta, falta justificada, atraso), ausência avisada lançada pela diretoria, % de presença por coralista e naipe
4. Repertório: obras (título, compositor, arranjador, formação, idioma), partitura PDF, kits de ensaio em áudio por naipe, status (em estudo/pronta/arquivada), ocasião ou tempo litúrgico, busca
5. Eventos e celebrações: cultos/missas recorrentes e apresentações, setlist ligado ao repertório, escala de quem canta, confirmação lançada pela diretoria, **mapa de posições no palco**
6. Avisos: cadastro de avisos (todos ou por naipe) com histórico, e-mail
7. **WhatsApp por "mensagem pronta"**: o sistema monta o texto (aviso, escala, link do kit) e abre o WhatsApp (link wa.me / compartilhamento) para a diretoria enviar ao grupo. Sem API oficial na V1
8. Painel do regente, exportação CSV/PDF, LGPD (consentimento, exclusão de dados)

## Fora da V1 (não implementar ainda)
Financeiro, acesso dos coralistas, API oficial do WhatsApp, push, Pix, logística de viagem, ingressos, vários corais.

## Documento completo de funcionalidades
https://claude.ai/artifact/H8qPJuB6R5qMMTyYJjdcsm
