# Blog do Matos

Blog pessoal em **Laravel 13**: os posts são escritos em **Markdown**, guardados
em **SQLite** e publicados como **site estático no Cloudflare Pages**.

- **Escrita:** por um editor web protegido por código ou por arquivos `.md` importados.
- **Publicação:** `php artisan blog:build` gera HTML puro em `dist/`. O site
  publicado não usa PHP, banco, cookies nem JavaScript.
- **Acessibilidade:** HTML semântico, link "pular para o conteúdo", modo escuro
  automático, suporte a `prefers-reduced-motion` e a alto contraste, e aviso no
  build para imagens sem texto alternativo.

## Início rápido

Requisitos: **PHP 8.3+** e **Composer**. Não precisa de Node para desenvolver.
Extensões do PHP: `mbstring`, `intl`, `dom`, `xml`, `curl`, `tokenizer`,
`fileinfo`, `openssl` e `pdo_sqlite`.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan blog:import    # carrega content/ no banco
php artisan serve          # http://localhost:8000
```

O `.env.example` já vem com `BLOG_SHOW_DRAFTS=true`, então os rascunhos aparecem
localmente. Para usar o editor, [configure o código de acesso](#configurando-o-editor).

Sem PHP e sem acesso root? Veja [Instalação sem sudo](#instalação-sem-sudo).

## Como funciona

```text
content/*.md ──► blog:import ──┐
                               ├──► SQLite ──► Blade ──┬──► artisan serve (local)
editor web (/editor) ──────────┘                       └──► blog:build ──► dist/ ──► Cloudflare Pages
```

O **banco é a fonte da verdade**. O site não lê os arquivos `.md` diretamente:
depois de alterar algo em `content/`, rode `php artisan blog:import` de novo.

| Parte | Onde |
| --- | --- |
| Configuração do blog | [config/blog.php](config/blog.php) |
| Rotas | [routes/web.php](routes/web.php) |
| Leitura do conteúdo no banco | [app/Blog/ContentRepository.php](app/Blog/ContentRepository.php) |
| Markdown → HTML e sanitização | [app/Blog/Markdown](app/Blog/Markdown) |
| Comandos `blog:import` e `blog:build` | [app/Console/Commands](app/Console/Commands) |
| Editor | [app/Http/Controllers/Editor](app/Http/Controllers/Editor), [app/Editor/PostWriter.php](app/Editor/PostWriter.php) |
| Views e CSS (sem etapa de build) | [resources/views](resources/views), [public/css/app.css](public/css/app.css) |
| Testes | [tests](tests) |

## Escrevendo

### Pelo editor

Acesse `/editor/unlock` e digite o código. O editor cria, edita, exclui e
pré-visualiza posts, e envia imagens de capa para `public/images/posts`.
As páginas avulsas, como `/sobre`, só são alteradas por arquivo.

#### Publicando um post do editor pelo CI

Posts do editor ficam só no seu banco local. Para levá-los ao site pelo
GitHub Actions, exporte-os para `content/posts` e versione:

```bash
php artisan blog:export --slug=meu-post   # ou sem --slug para exportar todos
git add content/posts public/images       # public/images só se o post tiver capa
```

O arquivo gerado (`AAAA-MM-DD-slug.md`) é lido de volta pelo `blog:import`. Se o
arquivo do post já existir, o comando o ignora; use `--force` para sobrescrevê-lo
com a versão do banco.

#### Configurando o editor

Escolha um código e gere o hash dele:

```bash
php -r 'echo password_hash(trim(readline("Código: ")), PASSWORD_BCRYPT), PHP_EOL;'
```

Copie o resultado para o `.env`, entre aspas simples:

```dotenv
BLOG_EDITOR_CODE_HASH='$2y$...'
```

A sessão expira após 30 minutos sem uso, e tentativas erradas repetidas bloqueiam
o IP temporariamente.

### Por arquivos Markdown

Crie `content/posts/AAAA-MM-DD-slug.md` e rode `php artisan blog:import`:

```markdown
---
title: Meu post
description: Resumo para listagem, feed e redes sociais.
date: 2026-11-18
tags: [laravel, php]
draft: true
cover: /images/capa.jpg
cover_alt: Descrição da capa
toc: false
---

Texto em **Markdown**.
```

| Campo | Se for omitido |
| --- | --- |
| `title` | gerado a partir do slug |
| `description` | usa o início do primeiro parágrafo |
| `date` | usa a data do nome do arquivo; sem nenhuma das duas, o post não é publicado |
| `tags` | sem tags |
| `draft` | `false` (publicado) |
| `cover`, `cover_alt` | sem capa; coloque a imagem em `public/images` |
| `toc` | `true`: mostra o painel "Índice" na lateral do post quando há 3 ou mais títulos (`#` a `######`); clicar num item leva ao título, que pisca |

O slug vem sempre do nome do arquivo. Páginas avulsas ficam em
`content/pages/{slug}.md` e usam apenas `title` e `description`.

Ao importar, lembre-se:

- Um post com o mesmo slug é **sobrescrito**, inclusive as edições feitas pelo editor.
- Apagar um `.md` não remove o post do banco.
- Posts com data futura só aparecem em um build feito a partir dessa data.

### Markdown suportado

GFM (tabelas, listas de tarefas, riscado, links automáticos), notas de rodapé,
listas de definição, atributos (`{.callout}`), âncoras nos títulos e realce de
sintaxe no servidor. HTML como `<details>` e `<figure>` é aceito; scripts,
iframes e URLs perigosas são removidos.

## Comandos

| Comando | O que faz |
| --- | --- |
| `php artisan serve` | servidor local |
| `php artisan blog:import` | importa `content/` para o banco |
| `php artisan blog:export` | exporta posts do banco para `content/posts` (`--slug=`, `--output=`, `--force`) |
| `php artisan blog:build` | gera o site em `dist/`, apagando o conteúdo anterior da pasta |
| `php artisan test` | roda os testes, com banco em memória |
| `vendor/bin/pint` | formata o código |
| `php -S localhost:8080 -t dist` | pré-visualiza o site gerado |

Opções do `blog:build`: `--url=https://...` (URL pública), `--output=pasta` e
`--drafts` (inclui rascunhos). Sem `--drafts`, rascunhos nunca entram no build,
mesmo com `BLOG_SHOW_DRAFTS=true`.

## Configuração

Principais variáveis do `.env`; a lista completa está em
[config/blog.php](config/blog.php).

| Variável | Uso |
| --- | --- |
| `BLOG_NAME`, `BLOG_DESCRIPTION`, `BLOG_AUTHOR` | identidade do blog |
| `BLOG_URL` | URL pública usada em links canônicos, feed e sitemap |
| `BLOG_PER_PAGE` | posts por página |
| `BLOG_SHOW_DRAFTS` | mostra rascunhos no servidor local |
| `BLOG_EDITOR_CODE_HASH` | hash do código de acesso ao editor |
| `BLOG_EDITOR_IDLE_MINUTES` | tempo de expiração da sessão do editor (padrão: 30) |
| `BLOG_EDITOR_MAX_UPLOAD_KB` | tamanho máximo das imagens (padrão: 5120); o `upload_max_filesize` do PHP também limita |

## Publicando no Cloudflare Pages

### Deploy manual

Publica o conteúdo do **seu banco local**, incluindo os posts criados no editor.
Requer Node e um projeto no Cloudflare Pages:

```bash
php artisan blog:build --url=https://seu-blog.com.br
npx wrangler@4 pages deploy dist --project-name=blog-do-matos --branch=main
```

### Deploy pelo GitHub Actions

O workflow [deploy.yml](.github/workflows/deploy.yml) roda os testes, gera o site
e publica a cada push na `main`. Pull requests ganham uma URL de preview.

O workflow prepara o banco (`migrate`) e importa o `content/` (`blog:import`)
antes do build. Posts criados só pelo editor ficam no seu banco local e não
chegam ao CI sozinhos: exporte-os com `php artisan blog:export` e versione os
arquivos, ou use o deploy manual.

Para configurar:

1. Na Cloudflare, crie um projeto Pages do tipo **Direct Upload**.
2. Crie um API Token com a permissão **Cloudflare Pages: Edit**.
3. No GitHub, em **Settings → Secrets and variables → Actions**, cadastre:

   | Tipo | Nome | Valor |
   | --- | --- | --- |
   | Secret | `CLOUDFLARE_API_TOKEN` | token criado acima |
   | Secret | `CLOUDFLARE_ACCOUNT_ID` | ID da conta |
   | Variable | `BLOG_URL` | URL pública do blog |
   | Variable | `CLOUDFLARE_PROJECT_NAME` | nome do projeto (padrão: `blog-do-matos`) |

Sem o `CLOUDFLARE_API_TOKEN`, o workflow só roda os testes e o build.

O build cria um `_headers` com cabeçalhos de segurança e cache. Para
personalizá-lo, crie `public/_headers`.

## Backup

Os posts do editor existem apenas em `database/database.sqlite`, que não é
versionado. Guarde fora do repositório uma cópia do banco e de `public/images/`:

```bash
sqlite3 database/database.sqlite ".backup '/caminho/do/backup/blog.sqlite'"
```

Nunca versione o `.env`, o banco ou o código de acesso.

## Instalação sem sudo

Em Linux x86_64, use o PHP estático do [static-php-cli](https://static-php.dev)
e o Composer na sua pasta de usuário:

```bash
mkdir -p ~/.local/php ~/.local/bin

# Confira a versão mais recente em https://dl.static-php.dev/static-php-cli/bulk/
curl -L -o /tmp/php.tar.gz \
  https://dl.static-php.dev/static-php-cli/bulk/php-8.3.32-cli-linux-x86_64.tar.gz
tar -xzf /tmp/php.tar.gz -C ~/.local/php
chmod +x ~/.local/php/php
ln -sf ~/.local/php/php ~/.local/bin/php

curl -L -o ~/.local/bin/composer https://getcomposer.org/composer-stable.phar
chmod +x ~/.local/bin/composer

export PATH="$HOME/.local/bin:$PATH"   # adicione também ao seu ~/.bashrc
php -v && composer --version
```

Depois, siga o [início rápido](#início-rápido).

## Licença

GPL-3.0. Veja [LICENSE](LICENSE).
