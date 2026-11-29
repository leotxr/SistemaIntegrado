<h1>Σ sigma</h1>

## Sobre o SIGMA

SIGMA-Ultrimagem é um sistema criado pelo setor de T.I da Ultrimagem LTDA para gestão de processos internos da empresa como solicitações de autorização de exames, triagem de pacientes, monitoramento de filas de trabalho, entre outros.

Atualmente o sistema conta com 4 módulos ativos e um módulo principal para controle de usuários, acessos e permissões.

- Autorização: Sistema de envio e controle de solicitações de autorização de exames para convênios com integração ao RIS da clínica.
- Triagem: Triagem de pacientes e monitoramento de filas com integração ao RIS da clínica.
- HelpDesk: Sistema para solicitação de chamados internos ao setor de TI.
- Não Conformidades: Sistema para registro e controle de não conformidades.
- Financeiro: Controle de pagamento de repasses em exames laudados.
- Serviços Extras: Solicitação de serviços extras ao setor administrativo. Com integração ao módulo de HelpDesk.

O sistema integrado foi desenvolvido utilizando TALL Stack :

- [Tailwindcss](https://tailwindcss.com/);
- [AlpineJS](https://alpinejs.dev/);
- [Laravel](https://laravel.com/);
- [Livewire](https://laravel-livewire.com/);

Outros pacotes e bibliotecas utilizados:

- [Spatie Laravel-Permission](https://spatie.be/docs/laravel-permission/v5/introduction);
- [Laravel Modules](https://nwidart.com/laravel-modules/v6/introduction);
- [Laravel DomPDF](https://github.com/barryvdh/laravel-dompdf);
- [Apex Charts](https://apexcharts.com/);

## Executando com Docker

É necessário ter Docker Desktop com o plugin Docker Compose instalado. A configuração sobe a aplicação em `http://localhost:8000` e um MySQL 8 com volume persistente.

1. Construa e inicie os containers:

   ```powershell
   docker compose up -d --build
   ```

   O entrypoint gera e mantém uma chave Laravel local e executa as migrations automaticamente.
   O serviço `assets` executa o build do Vite uma vez e remove o estado de desenvolvimento `public/hot`. Para alterações futuras no frontend, executamos `docker compose run --rm assets sh -c "npm run build && sh docker/build-modules.sh"` e recarregamos o navegador.

2. Acesse `http://localhost:8000`.

O Compose usa os valores de `DB_*` e `APP_KEY` diretamente do `.env`. Apenas `DB_HOST=mysql` é sobrescrito para que a aplicação encontre o serviço MySQL da rede Docker. O banco local é criado com `MYSQL_DATABASE=${DB_DATABASE}` e a senha root usa `DB_PASSWORD` do `.env`. Para desativar migrations automáticas no PowerShell, use `$env:DOCKER_AUTO_MIGRATE='false'; docker compose up -d`.

Se aparecer `Access denied for user 'root'@...`, o volume `mysql_data` provavelmente foi inicializado anteriormente com outra senha. Para recriar o banco local usando a senha atual do `.env`:

```powershell
docker compose down -v
docker compose up -d --build
```

Esse comando apaga os dados locais do MySQL. Não use em dados que precisam ser preservados; exporte o banco antes.

O arquivo [.env.docker.example](.env.docker.example) é apenas uma referência dos valores esperados pelo ambiente Docker. Ele não substitui a configuração do servidor nem altera o `.env` de produção.

Comandos úteis:

```powershell
docker compose logs -f app
docker compose logs -f assets
docker compose exec app php artisan
docker compose exec app bash
docker compose run --rm assets sh -c "npm ci --no-audit --no-fund && sh docker/build-modules.sh"
docker compose down
docker compose down -v
```

### Conectar ao banco pelo DBeaver

Use o host `127.0.0.1` e a porta `3306`. Não use `localhost`, pois ele pode ser resolvido como IPv6 (`::1`). Preencha usuário, senha e banco conforme as variáveis equivalentes no `.env`:

- `Host`: `127.0.0.1`
- `Port`: `3306`
- `Database`: valor de `DB_DATABASE`
- `Username`: valor de `DB_USERNAME`
- `Password`: valor de `DB_PASSWORD`

No ambiente atual, o usuário principal da aplicação é `root` e a senha está no `.env`. Não use as credenciais da produção em outros ambientes.

A integração com SQL Server/RIS continua dependendo de uma instância externa acessível pela rede do container, de suas credenciais/configuração próprias e dos drivers SQL Server do PHP; o serviço MySQL do Compose é destinado ao banco principal local.
