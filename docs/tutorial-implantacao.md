# Tutorial: colocar o sistema no ar (VPS HostGator + EasyPanel)

Passo a passo da **primeira implantação** em `https://coral.allkbyte.com.br`, na mesma VPS da landing page.
Siga na ordem e marque cada item. Detalhes técnicos e backup: [implantacao.md](implantacao.md).

**Tempo estimado:** 30 a 60 minutos, mais a propagação do DNS.

**Como fica no final:**

```
Internet ──► EasyPanel (HTTPS) ──► serviço "coral" (porta 8080) ──► serviço "coral-db" (Postgres)
                                          │
                                          └── volume "storage" (partituras, áudios e fotos)
```

---

## Antes de começar

Tenha em mãos:

- [ ] acesso ao painel do EasyPanel da VPS (o mesmo da landing page);
- [ ] acesso ao painel de DNS do domínio `allkbyte.com.br` (HostGator);
- [ ] o IP da VPS;
- [ ] o repositório do coral no GitHub, com o último commit enviado (`git push origin main`);
- [ ] o nome e o e-mail de quem vai ser o **administrador master**.

---

## Passo 1: gerar a chave da aplicação (no seu computador)

O `APP_KEY` criptografa sessões e cookies. Gere um novo para produção (não reaproveite o do `.env` local):

```bash
docker exec -u 1000:1000 -e HOME=/tmp -w /var/www/controlar_coral php-community-web-1 php artisan key:generate --show
```

- [ ] Copie o resultado (começa com `base64:`) e guarde num lugar seguro, como um gerenciador de senhas.

> Se o `APP_KEY` de produção for trocado depois, todos os usuários são deslogados. Os dados não se perdem.

---

## Passo 2: criar o subdomínio no DNS

1. Descubra onde fica o DNS do domínio:
   ```bash
   dig +short NS allkbyte.com.br
   ```
   - Se aparecer `ns*.hostgator.com.br` (ou parecido), o DNS está na HostGator: siga abaixo.
   - Se aparecer outro provedor (Cloudflare, Registro.br etc.), crie o registro lá, com os mesmos dados.
2. No painel da HostGator, abra o editor de DNS:
   - **cPanel** → **Zone Editor** (Editor de zona) → **Gerenciar** em `allkbyte.com.br`; ou
   - **WHM** → **Edit DNS Zone** → `allkbyte.com.br`.
3. Adicione um registro:

   | Campo | Valor |
   |---|---|
   | Tipo | **A** |
   | Nome | `coral` |
   | Endereço / Valor | IP da VPS |
   | TTL | 3600 (ou o padrão) |

4. Confira se já propagou (pode levar de minutos a algumas horas):
   ```bash
   dig +short coral.allkbyte.com.br
   ```
   - [ ] O comando responde o IP da VPS.

5. Crie também o registro da página pública de inscrição, igual ao anterior, mas com o nome `coral-inscricao`
   (o mesmo IP da VPS). Ele só será usado no passo 7.

> Se o Cloudflare estiver na frente do domínio, deixe o registro como **DNS only** (nuvem cinza) até o EasyPanel emitir o certificado.

---

## Passo 3: criar o banco de dados no EasyPanel

1. Entre no EasyPanel e abra o projeto onde quer o coral. Pode ser o mesmo da landing page ou um projeto novo, como `coral`.
2. Clique em **+ Service** → **Postgres**.
3. Nome do serviço: `coral-db`. Deixe a versão padrão e clique em **Create**.
4. Abra o serviço `coral-db` → aba **Credentials** e anote:

   | No EasyPanel | Vai para a variável |
   |---|---|
   | Internal Host (algo como `nome-do-projeto_coral-db`) | `DB_HOST` |
   | Database | `DB_DATABASE` |
   | User (`postgres`) | `DB_USERNAME` |
   | Password | `DB_PASSWORD` |

   - [ ] Os quatro valores anotados.

> Use o **host interno**, não o externo. O banco não precisa ficar exposto para a internet.

---

## Passo 4: criar a aplicação no EasyPanel

### 4.1 Serviço e código-fonte

1. No mesmo projeto, clique em **+ Service** → **App**. Nome: `coral`.
2. Aba **Source** → **GitHub**:
   - Owner e Repository: o repositório do coral;
   - Branch: `main`;
   - Build Path: `/`.

   Se o repositório for privado e não aparecer na lista, conecte a conta do GitHub em **Settings** → **GitHub** do EasyPanel.
3. Aba **Build** → **Dockerfile**, arquivo `Dockerfile`.
4. Clique em **Save**.

### 4.2 Variáveis de ambiente

1. Aba **Environment**.
2. Copie todo o conteúdo de [.env.production.example](../.env.production.example) e cole no campo.
3. Preencha os campos vazios:

   | Variável | Valor |
   |---|---|
   | `APP_KEY` | a chave do passo 1 (`base64:...`) |
   | `DB_HOST` | Internal Host do passo 3 |
   | `DB_DATABASE` | Database do passo 3 |
   | `DB_PASSWORD` | Password do passo 3 |
   | `ADMIN_NAME` | nome do administrador master |
   | `ADMIN_EMAIL` | e-mail de login do administrador |
   | `ADMIN_PASSWORD` | uma senha forte, ou vazio para o sistema gerar uma |

4. Confira que estes já estão assim (vêm do modelo):
   - `APP_URL=https://coral.allkbyte.com.br`
   - `APP_ENV=production` e `APP_DEBUG=false`
   - `MAIL_MAILER=log` (e-mail desligado por enquanto; os avisos vão pelo WhatsApp)
   - `INSCRICAO_DOMINIO=coral-inscricao.allkbyte.com.br` (domínio da página pública de inscrição, sem `https://`; o domínio entra no EasyPanel no passo 7) e `SESSION_DOMAIN=null`
5. **Valores com símbolos vão entre aspas duplas.** Sem aspas, um `#` vira comentário e o resto da linha some
   (a senha chega vazia e o deploy fica em "Waiting on default database connection"). Exemplo:
   `DB_PASSWORD="#$@abc123%(*)"`. Vale para senhas, nome do banco com hífen e `ADMIN_PASSWORD`.
6. Clique em **Save**.

- [ ] Nenhuma das variáveis acima ficou vazia (exceto `ADMIN_PASSWORD`, se preferir a senha gerada).
- [ ] Senhas e valores com símbolos (`#`, `$`, `%`, espaço) estão entre aspas duplas.

### 4.3 Volume dos arquivos (obrigatório)

1. Aba **Mounts** → **Add Volume**.
2. Preencha:
   - Name: `storage`
   - Mount Path: `/var/www/html/storage/app`
3. Clique em **Save**.

- [ ] Volume criado com o caminho exato acima.

> **Sem esse volume, as partituras, os áudios e as fotos somem a cada deploy.**

### 4.4 Domínio

1. Aba **Domains** → **Add Domain**.
2. Preencha:
   - Host: `coral.allkbyte.com.br`
   - HTTPS: ligado
   - Port: **8080**
   - Path: `/`
3. Clique em **Save**.

### 4.5 Primeiro deploy

1. Clique em **Deploy**.
2. Acompanhe a aba **Deployments** (build) e depois a aba **Logs**. O primeiro build leva alguns minutos.
3. Nos logs, espere aparecer:
   - as migrations rodando (`Running migrations`, uma linha por tabela);
   - `NGINX + PHP-FPM is running correctly`.

- [ ] O serviço `coral` aparece como rodando (verde).

---

## Passo 5: criar o administrador e os dados iniciais

1. No serviço `coral`, abra a aba **Console** (ou **Terminal**).
2. Rode:
   ```bash
   php artisan db:seed --force
   ```
3. O comando cria o administrador geral (master).
   - Se `ADMIN_PASSWORD` ficou vazio, a senha aparece **uma única vez** aqui. Anote antes de fechar o console.
4. Entre no sistema com ele e cadastre o coral em **Corais → Novo coral**. O coral nasce com os 4 naipes
   (mais o "A definir", usado nos novos coralistas), as ocasiões litúrgicas e os 6 perfis de acesso padrão.

- [ ] Seed concluído sem erro.

> Pode rodar de novo sem medo: o seed não duplica dados nem troca a senha do administrador.

---

## Passo 6: testar

Abra `https://coral.allkbyte.com.br` e confira:

- [ ] o cadeado de HTTPS aparece no navegador;
- [ ] `https://coral.allkbyte.com.br/up` mostra a página de "Application up";
- [ ] o login com o administrador funciona;
- [ ] **Coralistas**: cadastre um coralista de teste;
- [ ] **Repertório**: cadastre uma obra com um PDF de partitura;
- [ ] copie o link público da partitura e abra numa **aba anônima**: o PDF abre sem login;
- [ ] **WhatsApp**: monte uma mensagem e veja se o WhatsApp abre;
- [ ] apague o coralista e a obra de teste.

Teste também o volume:

- [ ] cadastre uma obra com PDF, clique em **Deploy** de novo e, depois do deploy, confira se o PDF ainda abre. Depois apague a obra.

---

## Passo 7: depois que estiver no ar

### Criar os usuários da diretoria

Entre como administrador e cadastre a regente, a secretária e os líderes de naipe em **Usuários**.
O administrador master fica reservado para manutenção.

### Ligar a página pública de inscrição (quando quiser)

A página onde os interessados se inscrevem usa um segundo domínio, no mesmo serviço `coral`:

1. No EasyPanel, serviço `coral`, aba **Domains** → **Add Domain**: Host `coral-inscricao.allkbyte.com.br`, HTTPS ligado e Port **8080**.
2. Confira que `INSCRICAO_DOMINIO` está em **Environment** (passo 4.2) e faça **Deploy**.
3. Siga o restante em [implantacao.md, seção 8](implantacao.md#8-página-pública-de-inscrição) e depois o [guia de inscrições](guia-inscricoes.md).

### Ativar o deploy automático (opcional)

No serviço `coral`, ative **Auto Deploy**. A cada `git push origin main`, o EasyPanel publica sozinho.
As migrations novas rodam no boot; o banco e o volume não são afetados.

Sem o Auto Deploy, publique assim:

1. `git push origin main` no seu computador;
2. **Deploy** no serviço `coral`.

### Configurar o backup

Faça logo na primeira semana, antes de cadastrar o coral inteiro. O que precisa de cópia: o **banco** e o **volume `storage`**.
O roteiro completo (backup do EasyPanel e script com cron) está em [implantacao.md, seção 6](implantacao.md#6-backup).

### Ligar o e-mail (quando quiser)

1. Crie uma conta de e-mail, por exemplo `nao-responda@allkbyte.com.br`, ou use um serviço como Brevo ou Amazon SES.
2. Em **Environment**, troque:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=servidor de saída (SMTP)
   MAIL_PORT=465
   MAIL_SCHEME=smtps
   MAIL_USERNAME=o e-mail completo
   MAIL_PASSWORD=a senha do e-mail
   ```
3. Clique em **Save** e em **Deploy**.
4. Envie um aviso de teste para você mesmo.

Configure SPF e DKIM do domínio para os e-mails não caírem no spam ([implantacao.md, seção 7](implantacao.md#7-e-mail)).

---

## Se algo der errado

| O que aparece | O que fazer |
|---|---|
| O build falha na aba **Deployments** | Leia a última mensagem de erro. Confira se o último commit foi enviado ao GitHub e se o Build está como **Dockerfile** |
| O certificado HTTPS não é emitido | O DNS ainda não aponta para a VPS. Confira com `dig +short coral.allkbyte.com.br` e espere a propagação |
| Erro 500 ou "Server Error" | Veja a aba **Logs**. Os motivos mais comuns: `APP_KEY` vazio ou dados do banco errados |
| Nos logs, `could not translate host name` ou `connection refused` | O `DB_HOST` está errado. Use o **Internal Host** da aba Credentials do `coral-db` |
| Nos logs, erro em `pg_trgm` | O usuário do banco não é o `postgres`. Veja [implantacao.md, seção 2](implantacao.md#2-banco-de-dados) |
| A página abre sem estilo ou com erro de "mixed content" | `APP_URL` sem `https://` ou domínio sem HTTPS no EasyPanel |
| 502 Bad Gateway | A porta do domínio não é **8080**, ou o container ainda está subindo. Confira a aba **Domains** e os **Logs** |
| `Defina ADMIN_EMAIL` ao rodar o seed | Falta `ADMIN_EMAIL` em **Environment**. Preencha, salve, faça **Deploy** e rode o seed de novo |
| Os PDFs sumiram depois de um deploy | Falta o volume em `/var/www/html/storage/app` (passo 4.3). Os arquivos enviados antes dele não voltam: envie de novo |
| A página de inscrição dá 404 | `INSCRICAO_DOMINIO` diferente do domínio cadastrado em **Domains**, ou o endereço do coral (**Corais → Editar**) está errado. Veja [implantacao.md, seção 8](implantacao.md#8-página-pública-de-inscrição) |
| A landing page parou | Os serviços são independentes. Confira se o domínio `coral.allkbyte.com.br` não foi posto, sem querer, no serviço da landing page |
