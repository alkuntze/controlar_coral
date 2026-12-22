# Gestão de Coral

Sistema web para a regência e a diretoria de um coral de igreja gerenciarem coralistas, ensaios, repertório e celebrações.

- Escopo, stack e ambiente Docker: [CLAUDE.md](CLAUDE.md)
- Histórico de versões: [CHANGELOG.md](CHANGELOG.md)

## Documentação

**Guias de uso** (para a regência e a diretoria):

- [Eventos e mapa do palco](docs/guia-eventos.md): setlist, escala, confirmações, impressão.
- [WhatsApp](docs/guia-whatsapp.md): grupos, mensagens prontas e mensagem individual.
- [Inscrições](docs/guia-inscricoes.md): período, página pública, divulgação e QR Code, análise, aprovação e novos no grupo.
- [Teste de voz](docs/guia-teste-de-voz.md): definir o naipe de quem entrou e confirmar o dos veteranos.
- [Entrar, celular e lista de Coralistas vazia](docs/guia-entrar-e-celular.md): tela de login, "Adicionar à tela inicial" e impressões.

**Referência técnica** (para quem mantém o sistema):

- [Identidade visual](docs/identidade-visual.md): o símbolo Regente, a paleta índigo, tipografia e onde a marca aparece.
- [Modelo de dados](docs/modelo-de-dados.md): tabelas, convenções, perfis de acesso e quais tabelas cada entrega cria.
- [Implantação](docs/implantacao.md): EasyPanel, variáveis, domínios, backup e problemas comuns.
- [Tutorial de implantação](docs/tutorial-implantacao.md): a primeira implantação, passo a passo.

## Primeiros passos

Os comandos rodam dentro do container `php-community-web-1`, no diretório `/var/www/controlar_coral`:

```bash
docker exec -u 1000:1000 -e HOME=/tmp -w /var/www/controlar_coral php-community-web-1 sh -c '
  composer install &&
  npm install &&
  php artisan migrate &&
  php artisan db:seed &&
  npm run build'
```

O `db:seed` cria o administrador master com os dados `ADMIN_*` do `.env`.
Acesse http://localhost:8090.

## Testes

```bash
docker exec -u 1000:1000 -e HOME=/tmp -w /var/www/controlar_coral php-community-web-1 php artisan test
```
