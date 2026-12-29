# Berry Bliss — Gestão da Açaiteria

Sistema web de ponto de venda e gestão para uma loja, com interface instalável como PWA. A instalação recomendada mantém o servidor e o banco de dados na loja; os terminais acessam o sistema pela rede local. A sincronização opcional envia os dados locais para uma cópia hospedada.

## Funcionalidades

- PDV com carrinho, desconto, troco e pagamentos em dinheiro, crédito, débito e PIX.
- Abertura e fechamento de caixa, histórico e consulta das vendas da sessão.
- Cadastro e consulta de produtos, preços e estoque, com histórico de movimentações.
- Cadastro de clientes e cartão fidelidade de 10 pontos.
- Cadastro de fornecedores, usuários, relatórios e dashboard.
- Perfis de acesso: operador e administrador.
- PWA instalável, com nome e identidade visual configuráveis.
- Fila local de sincronização com reenvio automático e conciliação de estoque.

O pagamento **fiado** não está disponível. O sistema não processa pagamentos eletrônicos: crédito, débito e PIX são registrados como forma de pagamento no PDV.

## Arquitetura e operação offline

```text
Computadores/celulares da loja
              │ HTTPS pela rede local
              ▼
Servidor local: Laravel + banco de dados oficial
              │ sincronização quando a internet voltar
              ▼
Hospedagem: cópia dos dados para consulta
```

O sistema continua operando durante uma queda de internet **desde que o servidor local, a rede da loja e o acesso HTTPS local continuem disponíveis**. Cada navegador não é um caixa independente: sem acesso ao servidor ou à LAN, não é possível registrar vendas.

A PWA guarda apenas arquivos estáticos (CSS, JavaScript, imagens e favicon). Ela não guarda respostas da API, páginas autenticadas, vendas ou dados de clientes no cache do navegador. Os gráficos dependem de uma biblioteca carregada de forma opcional pela internet; se ela não estiver disponível, as operações principais continuam funcionando, mas os gráficos podem não aparecer.

## Requisitos

- PHP 8.3 ou superior e Composer.
- Node.js 20.19 ou superior (ou 22.12 ou superior) e npm para compilar os assets.
- MySQL/MariaDB recomendado para uso com vários terminais; SQLite pode ser usado em desenvolvimento ou instalações simples.
- Um servidor web configurado para apontar a raiz do site para a pasta `public/`.
- HTTPS válido e confiável nos dispositivos para instalar a PWA e usar o service worker em uma rede local.

## Instalação em desenvolvimento

No PowerShell, a partir da pasta do projeto:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Configure o banco em `.env`. Para MySQL/MariaDB, ajuste `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`. Crie previamente o banco e o usuário com permissões adequadas.

Depois:

```powershell
npm ci
php artisan migrate
php artisan app:create-admin
npm run build
php artisan serve --host=0.0.0.0 --port=8000
```

O comando `serve` é útil para desenvolvimento e testes na LAN; ele não substitui um servidor web e HTTPS confiáveis para a instalação real da PWA. No primeiro acesso, use `http://localhost:8000/login` no próprio servidor. Para outros terminais, configure o servidor web local e o domínio HTTPS da loja.

## Instalação em produção

1. Configure o servidor web para servir a pasta `public/`, o banco de dados e o domínio HTTPS.
2. Crie o arquivo `.env` a partir de `.env.example` e configure:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL` com o endereço HTTPS usado pelos terminais
   - as credenciais do banco de dados
   - `SESSION_SECURE_COOKIE=true`
3. Instale as dependências e compile o front-end:

   ```powershell
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   ```

4. Aplique as migrações no banco correto e crie o primeiro administrador:

   ```powershell
   php artisan migrate --force
   php artisan app:create-admin
   ```

5. Mantenha `storage/` e `bootstrap/cache/` graváveis pelo usuário do servidor web. Não exponha o diretório raiz do projeto; a raiz pública deve ser `public/`.
6. Faça backup do banco de dados local e proteja o arquivo `.env`.

`app:create-admin` pede nome, e-mail, senha e confirmação; a senha não é exibida no terminal. O comando recusa criar outro administrador inicial se já existir um. Execute-o apontando para o banco correto. Não existe cadastro público de administrador. Depois da primeira conta, os usuários são administrados pela área **Funcionários & Administradores**.

## PWA e identidade visual

O nome padrão é **Egidio** e a logo padrão é a imagem atual em `public/images/logo.webp`. O manifesto é servido por `manifest.webmanifest`; o service worker está em `public/sw.js`.

As opções da marca ficam no `.env`:

```dotenv
BRAND_NAME=Egidio
BRAND_SHORT_NAME=Egidio
BRAND_TAGLINE="Gestão da Açaiteria"
BRAND_LOGO=images/logo.webp
BRAND_THEME_COLOR="#2c0936"
```

`BRAND_LOGO` é um caminho relativo a `public/`. Se trocar a logo, mantenha um arquivo compatível com navegadores e atualize o valor. Após alterar o `.env` em produção, atualize o cache de configuração com `php artisan config:cache`.

Para instalar:

- **Android, Chrome/Edge e computadores compatíveis:** abra o domínio HTTPS e use o botão **Instalar aplicativo** quando aparecer, ou a opção de instalação no menu do navegador.
- **iPhone/iPad:** abra no Safari, toque em **Compartilhar** e escolha **Adicionar à Tela de Início**.

Em dispositivos da loja, o domínio precisa resolver para o servidor local mesmo sem internet — por exemplo, com DNS interno do roteador/rede. O certificado HTTPS também precisa ser confiável em cada dispositivo. Um endereço local em HTTP não permite service workers, exceto `localhost` no próprio computador.

## Sincronização opcional com a hospedagem

A sincronização é **unidirecional: loja local → hospedagem**. O banco local continua sendo a fonte oficial. São enviados cadastros de fornecedores, clientes e produtos, pontos de fidelidade, caixas, vendas e movimentações de estoque. Usuários e senhas não são enviados; crie separadamente as contas necessárias na hospedagem.

A fila é gravada na mesma transação das alterações locais. Se a internet cair, os eventos ficam pendentes e podem ser reenviados sem duplicar vendas. O estoque hospedado é ajustado pela diferença em relação ao último saldo local sincronizado; se a conciliação deixar o saldo negativo, a venda é preservada e o produto recebe um aviso de conflito.

### Configuração

Gere um identificador para esta loja e um segredo aleatório de 32 bytes no PowerShell:

```powershell
$StoreId = [guid]::NewGuid().ToString()
$Secret = php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Guarde os valores com segurança e configure **o mesmo UUID e segredo** nos dois ambientes.

No `.env` do servidor **local**:

```dotenv
SYNC_CLOUD_URL=https://seu-dominio.com/api/sync/import
SYNC_STORE_ID=UUID-GERADO
SYNC_SHARED_SECRET=SEGREDO-GERADO
```

No `.env` da **hospedagem**:

```dotenv
SYNC_ALLOWED_STORE_ID=UUID-GERADO
SYNC_SHARED_SECRET=SEGREDO-GERADO
```

Mantenha `SYNC_CLOUD_URL` vazio na hospedagem para evitar configurar sincronização no sentido inverso. Não coloque o segredo no código-fonte, em mensagens ou no Git. Depois de alterar o `.env`, rode `php artisan config:cache`.

Antes da primeira carga, aplique as migrações nos dois bancos. A carga inicial pressupõe que as tabelas operacionais hospedadas estejam sem produtos, vendas, caixas e cadastros locais prévios. O importador cria registros com mapeamento próprio; ele não combina automaticamente produtos já existentes. Faça backup e planeje a conciliação antes de sincronizar uma hospedagem que já tenha dados operacionais.

No servidor local, envie a carga inicial:

```powershell
php artisan app:sync-cloud --bootstrap
```

Para uma tentativa manual posterior:

```powershell
php artisan app:sync-cloud
```

O agendador tenta sincronizar a cada cinco minutos quando `SYNC_CLOUD_URL` está configurada. Mantenha este processo ativo no servidor local:

```powershell
php artisan schedule:work
```

Em produção Windows, configure o `schedule:work` para iniciar junto com o servidor e reiniciar se parar. Os registros de caixa locais aparecem como fechados na cópia hospedada para não disputar o caixa operacional da hospedagem. O sistema não importa alterações feitas na hospedagem de volta para a loja local.

## Perfis e uso diário

- **Operador:** registra vendas, abre/fecha caixa, cadastra clientes e consulta produtos.
- **Administrador:** também administra produtos, fornecedores, funcionários e relatórios.
- No PDV, abra o caixa antes de iniciar as vendas. O estoque é validado no servidor ao finalizar cada venda.
- Cancelamentos são restritos ao administrador e estornam o estoque.
- O cartão fidelidade registra até 10 pontos por cliente.

## Segurança, dados e backups

- Use HTTPS, `APP_DEBUG=false`, senhas fortes e um banco protegido por credenciais próprias.
- Proteja o `.env`, o banco de dados e os backups; os dados de clientes podem conter informações pessoais.
- Faça backups regulares do banco local e teste a restauração. A cópia hospedada é sincronização operacional, não substitui uma estratégia de backup.
- Não compartilhe o `APP_KEY` nem o `SYNC_SHARED_SECRET`. Nunca envie `.env` ao Git.
- Se perder o acesso administrativo, execute os procedimentos de recuperação no servidor e no banco corretos; não habilite cadastro público.

## Testes e manutenção

Execute a suíte automatizada:

```powershell
php artisan test --compact
```

Recompile os assets após alterações no front-end:

```powershell
npm ci
npm run build
```

O projeto usa Laravel 13, Vite e Tailwind CSS 4. O PWA não requer aplicativo de loja nem dependência adicional para instalação no navegador.

## Estrutura do projeto

- `app/Http/Controllers/`: endpoints da aplicação e do manifesto PWA.
- `app/Console/Commands/`: criação do administrador e sincronização.
- `app/Services/`: fila de saída e importação idempotente da sincronização.
- `database/migrations/`: estrutura do banco, auditoria, fidelidade e sincronização.
- `resources/views/pages/`: telas de PDV, caixa, produtos, clientes, usuários e relatórios.
- `resources/js/app.js` e `public/sw.js`: instalação da PWA e cache de arquivos estáticos.
- `tests/Feature/`: testes de API, permissões, sincronização e PWA.
