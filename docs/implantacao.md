# Implantação: VPS com EasyPanel

Primeira implantação, passo a passo: [tutorial-implantacao.md](tutorial-implantacao.md). Este documento é a referência.

O sistema roda em dois serviços no EasyPanel:

| Serviço | Tipo | O que é |
|---|---|---|
| `coral-db` | Postgres | Banco de dados |
| `coral` | App (Dockerfile do repositório) | Laravel + nginx + PHP-FPM na porta 8080 |

O [Dockerfile](../Dockerfile) segue o padrão da landing page (allkbyte-laravel):

- gera as rotas do Wayfinder numa etapa com PHP;
- compila o front numa etapa com Node;
- roda em `serversideup/php:8.2-fpm-nginx`.

No boot, o container roda as migrations e o `php artisan optimize`. O Laravel confia no proxy do EasyPanel (`bootstrap/app.php`), então as URLs saem em `https://`.

Não há fila nem agendador para configurar: o e-mail dos avisos é enviado depois da resposta (`dispatchAfterResponse`).

---

## 1. DNS

No painel de DNS do domínio (HostGator ou onde o domínio estiver), crie um registro **A**:

| Nome | Tipo | Valor |
|---|---|---|
| `coral` | A | IP da VPS (o mesmo da landing page allkbyte.com.br) |
| `coral-inscricao` | A | O mesmo IP (página pública de inscrição, passo 8) |

Aguarde a propagação. O EasyPanel só emite o certificado HTTPS depois que o domínio aponta para a VPS.

## 2. Banco de dados

1. No projeto do EasyPanel, crie um serviço **Postgres** chamado `coral-db`.
2. Na aba **Credentials**, anote o host interno, o banco, o usuário e a senha.

> A migration do repertório cria a extensão `pg_trgm`, o que exige o usuário `postgres` (superusuário), que é o padrão do serviço.
> Se usar outro usuário, rode antes, como `postgres`: `CREATE EXTENSION IF NOT EXISTS pg_trgm;` no banco do coral.

## 3. Aplicação

1. Crie um serviço **App** chamado `coral`.
2. Em **Source**, escolha **GitHub**: o repositório do projeto, branch `main`. Se o repositório for privado, conecte a conta do GitHub nas configurações do EasyPanel.
3. Em **Build**, escolha **Dockerfile** (caminho `Dockerfile`).
4. Em **Environment**, cole o conteúdo de [.env.production.example](../.env.production.example) já preenchido:
   - `APP_KEY`: gere com `php artisan key:generate --show` (no ambiente local) e cole o resultado, que começa com `base64:`;
   - `APP_URL`: o endereço com `https://`;
   - `DB_*`: os dados do passo 2;
   - `MAIL_*`: no início fica `MAIL_MAILER=log` (e-mail desligado; ver o passo 7);
   - `ADMIN_*`: nome e e-mail do administrador master.
5. Em **Mounts**, adicione um **Volume**:
   - nome: `storage`;
   - caminho no container: `/var/www/html/storage/app`.

   Ali ficam as partituras, os áudios e as fotos. **Sem esse volume, os arquivos somem a cada deploy.**
6. Em **Domains**, adicione o domínio, com HTTPS ligado e a **porta 8080**.
7. Clique em **Deploy** e acompanhe a aba **Logs** até aparecer `NGINX + PHP-FPM is running correctly`.

## 4. Primeiro acesso

No serviço `coral`, abra o **Console** e rode:

```bash
php artisan db:seed --force
```

O comando cria o administrador geral (master). Se `ADMIN_PASSWORD` ficou vazio, a senha aparece **uma única vez** no console: anote.

Depois, entre com ele e cadastre o coral em **Corais → Novo coral**, com o e-mail do administrador do coral.
O coral nasce com os 4 naipes (mais o "A definir"), as ocasiões litúrgicas e os 6 perfis de acesso padrão.

Ele pode ser rodado de novo sem risco: não duplica dados nem troca a senha do administrador.

Depois, entre em `https://coral.allkbyte.com.br` e confira:

- o login com o administrador e o cadastro do coral;
- o cadastro de uma obra com um PDF, o link público aberto numa aba anônima e a exclusão da obra;
- `https://coral.allkbyte.com.br/up`, que deve responder 200 (serve de health check).

## 5. Atualizações

1. Envie os commits: `git push origin main`.
2. No EasyPanel, clique em **Deploy**. Para publicar sozinho a cada push, ative o **Auto Deploy** do serviço.

As migrations novas rodam no boot. Os arquivos do volume e o banco não são afetados.

### Atualização para vários corais (uma vez, com dados em produção)

O deploy que trouxe vários corais e os perfis de acesso migra os dados existentes: tudo vai para o **coral 1**
(com o nome de `APP_NAME`, que dá para mudar depois em **Corais**) e cada usuário ganha o perfil equivalente ao que tinha.
A migration confere as contagens e desfaz tudo se algo não bater. Mesmo assim, siga o roteiro:

**Antes, no computador (ensaio):**

1. Baixe uma cópia do banco de produção (`pg_dump -Fc`) e restaure numa base local.
2. Aponte o `.env` local para essa base e rode `php artisan migrate`.
3. Rode `php artisan coral:conferir-migracao`: mostra as contagens por coral e sai com erro se houver registro sem coral,
   usuário sem coral ou coral sem administrador.
4. Entre no sistema com os usuários reais e confira o que cada perfil vê.

**Em produção:**

1. Desligue o **Auto Deploy** do serviço `coral`, para o deploy acontecer só quando você clicar.
2. Faça o backup do banco (`pg_dump -Fc`, no console do serviço do Postgres) e do volume `storage` (ver [Backup](#6-backup)).
3. `git push origin main` e clique em **Deploy**. As migrations rodam no boot.
4. No console do `coral`, rode `php artisan coral:conferir-migracao` e confira que termina com "Tudo certo".
5. Entre como administrador e confira usuários, coralistas e agenda. Em **Corais**, ajuste o nome, a igreja e a cidade do coral 1.
6. Religue o Auto Deploy, se usava.

**Se algo der errado:** restaure o dump (`pg_restore --clean`) e, no EasyPanel, faça o deploy do commit anterior.

As colunas antigas `users.perfil` e `users.coralista_id` continuam no banco, sem uso. Elas saem numa migration
de um deploy seguinte, depois desta conferência.

## 6. Backup

O que precisa de cópia: **o banco** e **o volume `storage`**.

**Banco:** no serviço `coral-db`, a aba **Backups** do EasyPanel agenda cópias diárias para um destino compatível com S3 (Backblaze B2, Cloudflare R2, AWS S3).

**Volume (e também o banco, se não usar o backup do EasyPanel):** na VPS, como root, um cron diário:

```bash
# Descubra os nomes reais uma vez:
docker ps --format '{{.Names}}' | grep coral        # container do banco
docker volume ls | grep storage                      # volume dos arquivos

# /root/backup-coral.sh
#!/bin/sh
set -e
DESTINO=/root/backups/coral
DATA=$(date +%F)
BANCO_CONTAINER=$(docker ps --format '{{.Names}}' | grep coral-db | head -1)
VOLUME=NOME_DO_VOLUME_STORAGE
mkdir -p "$DESTINO"
docker exec "$BANCO_CONTAINER" pg_dump -U postgres -Fc NOME_DO_BANCO > "$DESTINO/banco-$DATA.dump"
docker run --rm -v "$VOLUME":/dados:ro -v "$DESTINO":/backup alpine tar czf "/backup/arquivos-$DATA.tar.gz" -C /dados .
find "$DESTINO" -type f -mtime +14 -delete   # mantém 14 dias
```

```bash
chmod +x /root/backup-coral.sh
crontab -e   # acrescente: 0 3 * * * /root/backup-coral.sh
```

> Cópia que fica só na própria VPS não protege contra perda da VPS. Copie a pasta de backups para fora (S3, Google Drive com `rclone` etc.).

**Para restaurar o banco:** `pg_restore -U postgres -d NOME_DO_BANCO --clean NOME.dump`, dentro do container do banco.

## 7. E-mail

Os avisos por e-mail precisam de um SMTP. Opções:

- **Conta de e-mail do domínio** (por exemplo, `nao-responda@allkbyte.com.br`): `MAIL_HOST` é o servidor de saída da hospedagem, `MAIL_PORT=465` e `MAIL_SCHEME=smtps`.
- **Serviço de envio** (Brevo, Amazon SES, Resend, Mailgun): entrega melhor quando há muitos destinatários. Use os dados de SMTP que o serviço fornecer.

Configure também SPF e DKIM do domínio, conforme o provedor indicar, para os e-mails não caírem no spam.

Enquanto o SMTP não estiver pronto, use `MAIL_MAILER=log`: o sistema funciona e os e-mails só vão para o log.

## 8. Página pública de inscrição

O formulário dos interessados usa um segundo domínio, no **mesmo serviço** `coral`. Nesse domínio só existem as páginas
de inscrição: login, painel e qualquer outro endereço respondem 404.

1. **DNS:** registro A `coral-inscricao` com o IP da VPS.
2. **EasyPanel**, serviço `coral`, aba **Domains**: acrescente `coral-inscricao.allkbyte.com.br`, com HTTPS e a **porta 8080**.
3. **Environment:** `INSCRICAO_DOMINIO=coral-inscricao.allkbyte.com.br` (sem `https://`). Mantenha `SESSION_DOMAIN=null`.
4. **Deploy.**

**No sistema, nesta ordem:**

1. **Corais → Editar:** ajuste o "Endereço da inscrição" (ex.: `adventus`). Trocar depois invalida links e QR Codes já divulgados.
2. **Usuários:** dê o perfil **Diretor** a quem é da direção. A atualização cria esse perfil nos corais que não têm um.
3. **WhatsApp:** confira se o grupo do coral está cadastrado com o link de convite.
4. **Inscrições → Página de inscrição:** logo, foto, cor e textos. A foto fica pública: use só com a autorização de quem aparece nela.
5. **Inscrições → Novo período:** ano, abertura e encerramento.
6. Faça uma inscrição de teste pelo celular e depois a exclua.
7. **Inscrições → Divulgação e QR Code:** baixe as imagens e leia o QR Code com a câmera antes de imprimir.

**Conferências:**

- `https://coral-inscricao.allkbyte.com.br/login` deve dar 404.
- No **Log do sistema**, o IP da inscrição de teste deve ser o do visitante, e não o do proxy. O limite de envios (10 por minuto
  e 60 por hora) é por IP: se todos aparecerem com o mesmo, um visitante bloqueia os outros.
- O texto do termo de uso dos dados fica em `resources/js/components/inscricao/termo.tsx`. O coral precisa revisar antes de divulgar.
  Se mudar o texto, mude também `Inscricao::VERSAO_TERMO`.

## Problemas comuns

| Sintoma | Causa provável |
|---|---|
| Página branca ou CSS sem carregar, com erro de "mixed content" | `APP_URL` sem `https://`, ou domínio sem HTTPS no EasyPanel |
| Erro 500 logo depois do deploy | Falta `APP_KEY`, ou os dados do banco estão errados. Veja a aba **Logs** (`LOG_CHANNEL=stderr`) |
| Migration falha em `pg_trgm` | O usuário do banco não é superusuário. Crie a extensão como `postgres` (passo 2) |
| Deploy para em "Waiting on default database connection" | Senha ou nome do banco com símbolos (`#`, `$`, `%`) sem aspas: o `#` vira comentário. Use aspas duplas: `DB_PASSWORD="..."`. Confira também se a base existe no Postgres |
| "invalid mount target, must be an absolute path" | Espaço antes ou depois do caminho do volume. Digite `/var/www/html/storage/app` sem copiar |
| Partituras e fotos somem depois de um deploy | Falta o volume em `/var/www/html/storage/app` (passo 3.5) |
| Upload de arquivo grande falha | O limite é 20 MB por arquivo, de propósito. Áudios maiores: exporte em MP3 |
| A página de inscrição dá 404 | `INSCRICAO_DOMINIO` diferente do domínio cadastrado, endereço do coral errado ou coral desativado |
| Link de partitura mandado no WhatsApp não abre | O link usa o endereço por onde o sistema foi acessado. Gere as mensagens acessando pelo domínio público |
