# Desafio TI · 30/11/2026

Quiz ao vivo em equipes para a visita técnica do curso Técnico em Informática (parceria SEE-PE e Senac) ao **Senac Serra Talhada**. Os alunos entram pelo celular com um QR code, são divididos automaticamente em equipes que misturam as duas escolas e respondem as perguntas pelo celular, enquanto o telão mostra perguntas, placar e pódio.

**Escolas:** EREM Dr. Walmir Campos Bezerra (São José do Belmonte, Prof. José Tasso) e EREM Francisco Pires (Mirandiba, Prof. Thiago Andrade).

## Documentos

- [`docs/REQUISITOS.md`](docs/REQUISITOS.md): requisitos completos do sistema em PHP, HTML, CSS, JavaScript e MySQL (telas, regras, banco, API, segurança, critérios de aceite).
- [`docs/PERGUNTAS.md`](docs/PERGUNTAS.md): as 20 perguntas com alternativas, resposta certa, explicação e a descrição das imagens a gerar.
- [`data/perguntas.json`](data/perguntas.json): as mesmas perguntas em JSON, para o sistema importar.

## Como pedir ao Claude Code para gerar o sistema

> Leia `docs/REQUISITOS.md` e `docs/PERGUNTAS.md` e implemente o sistema completo neste repositório, seguindo a estrutura de pastas e a ordem de desenvolvimento do item 16. Use `data/perguntas.json` para gerar o `database/seed.sql`. Gere também as 6 imagens das peças descritas em `PERGUNTAS.md` (como ilustrações SVG/PNG sem marcas) em `assets/img/`. No final, rode os testes dos critérios de aceite que puder executar e explique como instalar.
