# Docker para Laravel 9 + PHP 8.2

## Estrutura

- `Dockerfile`: imagem PHP 8.2 + Apache e dependências do Composer.
- `compose.yaml`: aplicação Laravel e MySQL 8.
- `docker/apache-vhost.conf`: configura o Apache para servir `public/`.
- `docker/php.ini`: configurações PHP.
- `docker/build-modules.sh`: instala dependências e executa `npm run build` na raiz (se houver `package.json`) e em cada módulo com `package.json`.

## Primeira execução

1. Copie `.env.docker.example` para `.env`.
2. Ajuste `DB_PASSWORD` e `DB_ROOT_PASSWORD`.
3. Gere uma chave Laravel, se ainda não existir:
   `docker compose run --rm app php artisan key:generate`
   (Se a imagem ainda não foi construída, execute primeiro `docker compose build`.)
4. Construa e inicie:
   `docker compose up -d --build`
5. Execute as migrations:
   `docker compose exec app php artisan migrate`
6. Acesse `http://localhost:8000`.

## Comandos úteis

- Logs: `docker compose logs -f app`
- Artisan: `docker compose exec app php artisan`
- Composer: `docker compose exec app composer install`
- Shell: `docker compose exec app bash`
- Parar: `docker compose down`
- Parar e apagar também os dados do banco: `docker compose down -v`

## Observações importantes

- O build percorre `Modules/*/package.json` e executa cada build no diretório do respectivo módulo.
- Para lockfiles válidos, usa `npm ci`. Se `npm ci` falhar por divergência entre `package.json` e `package-lock.json`, tenta `npm install` como fallback. O ideal é corrigir e versionar os lockfiles para que o build seja reproduzível.
- A configuração não monta o código-fonte como bind mount. Assim, os assets compilados na imagem não são escondidos pelo diretório do host. Após alterações no código ou nos assets, reconstrua com `docker compose up -d --build`.
- Os dados do MySQL e `storage/` ficam em volumes nomeados.
- Se o projeto tiver outras extensões PHP exigidas por bibliotecas específicas, adicione-as ao `docker-php-ext-install` ou instale a extensão correspondente antes de construir.
