# Gestão de Coral

Sistema web para a regência e a diretoria de um coral de igreja gerenciarem coralistas, ensaios, repertório e celebrações.

- Escopo, stack e ambiente Docker: [CLAUDE.md](CLAUDE.md)
- Modelo de dados da V1: [docs/modelo-de-dados.md](docs/modelo-de-dados.md)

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
