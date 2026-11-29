# Desafio TI · 30/11/2026

Quiz ao vivo em equipes para a visita técnica do curso Técnico em Informática (parceria SEE-PE e Senac) ao **Senac Serra Talhada**. Os alunos entram pelo celular com um QR code, são divididos automaticamente em equipes que misturam as duas escolas e respondem as perguntas pelo celular, enquanto o telão mostra perguntas, placar e pódio.

**Escolas:** EREM Dr. Walmir Campos Bezerra (São José do Belmonte, Prof. José Tasso) e EREM Francisco Pires (Mirandiba, Prof. Thiago Andrade).

## Documentos

- [`docs/REQUISITOS.md`](docs/REQUISITOS.md): requisitos completos do sistema em PHP, HTML, CSS, JavaScript e MySQL (telas, regras, banco, API, segurança, critérios de aceite).
- [`docs/PERGUNTAS.md`](docs/PERGUNTAS.md): as 20 perguntas com alternativas, resposta certa, explicação e a descrição das imagens a gerar.
- [`data/perguntas.json`](data/perguntas.json): as mesmas perguntas em JSON, para o sistema importar.

## Instalação

Requisitos: PHP 8.1+ (extensões `pdo_mysql` e `mbstring`; `gd` opcional), MySQL 8 ou MariaDB 10.6+, Apache com `AllowOverride All` (hospedagem PHP comum, XAMPP ou Laragon).

1. Copie a pasta do projeto para o servidor (ex.: `htdocs/desafio-ti/` no XAMPP).
2. Crie o banco e importe a estrutura e os dados iniciais, **nesta ordem** (pelo phpMyAdmin ou pelo terminal):
   ```bash
   mysql -u root -p -e "CREATE DATABASE desafio_ti CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root -p desafio_ti < database/schema.sql
   mysql -u root -p desafio_ti < database/seed.sql
   ```
3. Copie `config.example.php` para `config.php` e ajuste:
   - `DB_HOST`, `DB_NOME`, `DB_USUARIO`, `DB_SENHA`;
   - `BASE_URL`: o endereço que vai no QR code (domínio público ou `http://IP-DO-NOTEBOOK/desafio-ti/`);
   - `ADMIN_SENHA_HASH`: gere com `php -r "echo password_hash('SUA-SENHA', PASSWORD_DEFAULT), PHP_EOL;"` (a senha padrão do exemplo é `troque-esta-senha`);
   - `LIMITE_INSCRICOES_POR_IP`: padrão 3 por minuto. **Se os alunos usarem o mesmo Wi-Fi e o sistema estiver online, todos saem com o mesmo IP público**: aumente para 100 ou use 0.
4. Abra:
   - `BASE_URL` → celular do aluno (`index.php`);
   - `BASE_URL/telao.php` → telão (F11 para tela cheia);
   - `BASE_URL/admin/` → painel do professor.
5. No painel: escolha a quantidade de equipes (aba Equipes) → **Abrir inscrições** → **Fechar inscrições** → **Iniciar quiz** → para cada pergunta: **Revelar** (Espaço) e **Próxima** (→); **Placar** (P) quando quiser; no fim, **Mostrar pódio**. Depois do evento: exporte o CSV e use **Apagar dados dos alunos** (LGPD).

`config.php` está no `.gitignore` e nunca deve ir para o Git. O `.htaccess` bloqueia `inc/`, `database/`, `data/`, `tests/`, `tools/` e `docs/`.

### Plano B (sem internet)

Ligue **Modo plaquinhas** na aba Jogo: o telão funciona sozinho, as equipes levantam as folhas A/B/C/D e você lança +1/−1 no placar do painel. As equipes podem ser montadas colando a lista de nomes de cada escola (aba Equipes), com o mesmo algoritmo de mistura.

## Estrutura

```
index.php, telao.php          celular e telão
admin/                        painel (login, controle, exportar CSV)
api/                          inscrever, estado, responder, telao, admin (JSON)
inc/                          db.php (PDO), jogo.php (regras), helpers.php, auth.php
assets/css, assets/js         front-end sem build; vendor/qrcode.js (MIT)
assets/img/                   6 ilustrações das peças (SVG + PNG) e CREDITOS.md
database/                     schema.sql, seed.sql e gerar_seed.php
tools/                        geradores das imagens
tests/                        testes de aceite, unidade e carga
```

Para regerar o `seed.sql` depois de editar `data/perguntas.json`: `php database/gerar_seed.php`. Pelo painel também há o botão **Importar data/perguntas.json**.

## Testes

Os testes de aceite e de carga **apagam os dados dos alunos** do banco configurado: rode num banco de teste ou antes do evento. O servidor de teste precisa de `CONFIAR_X_FORWARDED_FOR = true` no `config.php` (os testes simulam vários celulares com IPs diferentes); volte para `false` depois.

```bash
php tests/testes_unidade.php
BASE_URL=http://localhost/desafio-ti/ ADMIN_SENHA=troque-esta-senha php tests/testes_aceite.php
BASE_URL=http://localhost/desafio-ti/ ADMIN_SENHA=troque-esta-senha php tests/carga.php 150 300
```

## Como pedir ao Claude Code para gerar o sistema

> Leia `docs/REQUISITOS.md` e `docs/PERGUNTAS.md` e implemente o sistema completo neste repositório, seguindo a estrutura de pastas e a ordem de desenvolvimento do item 16. Use `data/perguntas.json` para gerar o `database/seed.sql`. Gere também as 6 imagens das peças descritas em `PERGUNTAS.md` (como ilustrações SVG/PNG sem marcas) em `assets/img/`. No final, rode os testes dos critérios de aceite que puder executar e explique como instalar.
