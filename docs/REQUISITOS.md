# Desafio TI: requisitos do sistema

Quiz ao vivo em equipes para a visita técnica do curso Técnico em Informática (parceria SEE-PE e Senac) ao **Senac Serra Talhada**, em **30/11/2026**, das 8h30 às 11h30. O quiz ocupa o bloco de cerca de **50 minutos** depois das mini palestras.

## 1. Objetivo

Os alunos entram pelo celular lendo um QR code, informam nome e escola e são colocados automaticamente em equipes misturadas. Depois respondem as perguntas pelo celular. O telão mostra as perguntas, quantos já responderam, a resposta certa, o placar e o pódio. O professor controla tudo por um painel.

Tudo deve funcionar **sem os alunos criarem conta ou fazerem login**.

## 2. Público e números

| Item | Valor |
|---|---|
| EREM Dr. Walmir Campos Bezerra (São José do Belmonte) | 39 alunos, Prof. José Tasso |
| EREM Francisco Pires (Mirandiba) | 44 alunos, Prof. Thiago Andrade |
| Total esperado | 83 alunos (dimensionar para **150** conexões simultâneas) |
| Equipes | padrão 8 (configurável de 2 a 12) |
| Perguntas | 20 (ver [`PERGUNTAS.md`](PERGUNTAS.md) e [`../data/perguntas.json`](../data/perguntas.json)) |
| Inscrição | individual ou em dupla (um celular por inscrição; o campo se chama “Seu nome ou da dupla”) |

## 3. Tecnologia

- **Back-end:** PHP 8.1 ou superior, sem framework. Acesso ao banco só com **PDO e prepared statements**.
- **Banco:** MySQL 8 ou MariaDB 10.6+, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- **Front-end:** HTML, CSS e JavaScript puro (sem build, sem npm). Pode usar uma biblioteca de QR code em JS servida localmente (por exemplo, `qrcode-generator`, licença MIT) dentro de `assets/js/vendor/`.
- **Tempo real:** *polling* com `fetch` a cada **1,5 a 2 segundos**. Não usar WebSocket (precisa rodar em hospedagem compartilhada comum).
- **Servidor:** Apache com `.htaccess` (hospedagem PHP comum) ou XAMPP/Laragon num notebook. Ver item 11 sobre a rede.
- O relógio que vale é sempre o **do servidor** (prazos de resposta calculados no PHP, nunca no celular).

## 4. Telas

### 4.1 Celular do aluno: `index.php`

1. **Inscrição** (quando o jogo está em `inscricoes`):
   - Campo **“Seu nome ou da dupla”** (obrigatório, 2 a 40 caracteres).
   - **Escola**: dois botões grandes, “EREM Dr. Walmir Campos Bezerra (Belmonte)” e “EREM Francisco Pires (Mirandiba)”.
   - Botão **Entrar no desafio**.
   - Se as inscrições estiverem fechadas, mostrar o aviso “Inscrições encerradas”.
2. **Espera**: mostra “Você está na **Equipe 3**” com a cor da equipe, o nome dos colegas de equipe e a mensagem “Olhe para o telão”.
3. **Pergunta aberta**: mostra o número da pergunta, o tempo restante e **4 botões grandes** (A, B, C e D), cada um com letra, cor, ícone de forma e o texto da alternativa (a pergunta completa e a imagem ficam no telão; o celular pode repetir o enunciado em texto pequeno).
   - Ao tocar, a resposta é enviada e os botões ficam bloqueados com “Resposta enviada”.
   - Uma resposta por pergunta. Não pode trocar depois de enviar.
4. **Pergunta revelada**: “Você acertou!” ou “Não foi dessa vez”, mostrando a alternativa certa, os pontos ganhos e a posição da equipe.
5. **Fim**: posição final da equipe e mensagem de agradecimento.

Requisitos do celular:
- Mobile first, funcionar a partir de 360 px de largura, botões com pelo menos 56 px de altura.
- Página leve (menos de 150 KB no total), funcionar em 3G fraco.
- Guardar o **token do participante** em `localStorage` e em cookie. Se a página recarregar ou o celular travar, o aluno volta para a mesma equipe sem se inscrever de novo.
- Se perder a conexão, mostrar “Reconectando…” e continuar tentando, sem perder a resposta já enviada.

### 4.2 Telão: `telao.php`

Pensado para projetor 1920×1080 (e também 1280×720). Sem rolagem.

1. **Inscrições**: QR code grande à esquerda apontando para o endereço do celular, com o endereço escrito embaixo; contadores “inscritos / Belmonte / Mirandiba”; à direita, os cartões das equipes com os nomes **aparecendo ao vivo** (efeito de destaque no nome novo).
2. **Pergunta aberta**: categoria, número (“Pergunta 5 de 20”), enunciado grande, imagem da peça quando houver, as 4 alternativas com as mesmas cores e formas do celular, **contagem regressiva** e “**37 de 83 já responderam**”.
3. **Pergunta revelada**: alternativa certa em verde com o texto “Resposta certa”, as outras esmaecidas, **gráfico de barras** com quantas respostas cada alternativa teve e a **explicação**.
4. **Placar** (entre perguntas, quando o professor pedir): equipes ordenadas por pontos, com barra de progresso e variação de posição.
5. **Pódio final**: 1º, 2º e 3º lugares com animação simples e a lista das demais equipes.

### 4.3 Painel do professor: `admin/`

Protegido por senha (definida em `config.php` como hash `password_hash`). Usar sessão PHP e token CSRF em todas as ações.

- **Controle do jogo** (botões grandes, pensados para usar no notebook ao lado do telão):
  - Abrir inscrições / fechar inscrições.
  - Iniciar quiz, **abrir próxima pergunta**, **encerrar tempo agora**, **revelar resposta**, **mostrar placar**, **mostrar pódio**.
  - Voltar uma pergunta (em caso de erro do professor).
- **Equipes**: definir quantidade (antes de abrir as inscrições), renomear equipes, mover um aluno de equipe manualmente, remover inscrição duplicada ou com nome impróprio.
- **Perguntas**: listar, criar, editar, excluir, reordenar, enviar imagem, definir tempo; botão **Importar `data/perguntas.json`**.
- **Pontuação manual** (plano B): somar ou tirar pontos de uma equipe.
- **Resultados**: exportar CSV com participantes, equipes e respostas.
- **Reiniciar**: zerar respostas e pontos mantendo as perguntas; e “Apagar todos os dados dos alunos” (LGPD, item 10).
- Teclas de atalho no painel: → próxima, Espaço revelar, P placar.

## 5. Fluxo do jogo (máquina de estados)

O jogo é um registro único na tabela `jogo` com o campo `estado`:

```
configuracao → inscricoes → aguardando → pergunta_aberta → pergunta_fechada → revelada
                                              ↑                                 │
                                              └──────── (próxima pergunta) ─────┤
                                                                                ↓
                                                                     placar → pódio (fim)
```

- `pergunta_aberta`: aceita respostas até `prazo_resposta` (horário do servidor = abertura + tempo da pergunta).
- `pergunta_fechada`: tempo esgotado ou professor encerrou; não aceita mais respostas.
- `revelada`: mostra a resposta certa e os pontos.
- Celular e telão leem o estado em `api/estado.php` e mudam de tela sozinhos.
- O professor pode fechar a pergunta antes do tempo se todos já responderam (o telão mostra quando 100% responderam).

## 6. Divisão automática das equipes

Quando um aluno se inscreve, o sistema escolhe a equipe assim:

1. Entre todas as equipes, escolher a que tem **menos alunos da mesma escola** do inscrito.
2. Empate: a que tem **menos alunos no total**.
3. Novo empate: a de **menor número**.

Assim, a cada inscrição as duas escolas ficam misturadas e na mesma proporção em todas as equipes, e o tamanho das equipes não difere em mais de 1 ou 2. Ninguém muda de equipe sozinho depois de entrar (só o professor, manualmente).

A escolha da equipe deve ser feita **dentro de uma transação** com `SELECT ... FOR UPDATE` na linha do jogo, para que dois alunos que entram no mesmo segundo não quebrem o equilíbrio.

Com 39 + 44 alunos em 8 equipes, o resultado esperado é cada equipe com 10 ou 11 alunos, sendo 4 ou 5 de Belmonte e 5 ou 6 de Mirandiba.

## 7. Pontuação

- **Aluno**: acerto vale **500 pontos + bônus de rapidez de até 500**, proporcional ao tempo que sobrou:
  `pontos = 500 + round(500 × tempo_restante / tempo_total)`. Erro ou sem resposta: 0.
- **Equipe**: para não favorecer equipes maiores, os pontos da equipe numa pergunta são a **média dos pontos dos membros inscritos** (quem não respondeu conta como 0):
  `pontos_equipe = round(soma_pontos_membros / total_membros_da_equipe)`.
- Placar da equipe = soma dos pontos de todas as perguntas reveladas.
- Desempate no pódio: mais acertos totais; depois, menor tempo médio de resposta.
- Pontos manuais do professor entram somados ao placar da equipe e ficam registrados.

## 8. Banco de dados

Script em `database/schema.sql`. Tabelas mínimas:

```sql
CREATE TABLE jogo (
  id TINYINT PRIMARY KEY DEFAULT 1,
  estado ENUM('configuracao','inscricoes','aguardando','pergunta_aberta','pergunta_fechada','revelada','placar','fim') NOT NULL DEFAULT 'configuracao',
  pergunta_atual_id INT NULL,
  pergunta_ordem INT NOT NULL DEFAULT 0,
  aberta_em DATETIME(3) NULL,
  prazo_resposta DATETIME(3) NULL,
  num_equipes TINYINT NOT NULL DEFAULT 8,
  atualizado_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)
);

CREATE TABLE escolas (
  id TINYINT PRIMARY KEY,
  sigla CHAR(1) NOT NULL,          -- B ou M
  nome VARCHAR(120) NOT NULL,
  cidade VARCHAR(80) NOT NULL
);

CREATE TABLE equipes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  numero TINYINT NOT NULL UNIQUE,
  nome VARCHAR(40) NOT NULL,
  cor CHAR(7) NOT NULL,            -- ex.: #F28C28
  pontos_manuais INT NOT NULL DEFAULT 0
);

CREATE TABLE participantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  token CHAR(32) NOT NULL UNIQUE,  -- bin2hex(random_bytes(16))
  nome VARCHAR(40) NOT NULL,
  escola_id TINYINT NOT NULL,
  equipe_id INT NOT NULL,
  criado_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  ultimo_acesso DATETIME(3) NULL,
  FOREIGN KEY (escola_id) REFERENCES escolas(id),
  FOREIGN KEY (equipe_id) REFERENCES equipes(id)
);

CREATE TABLE perguntas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ordem INT NOT NULL,
  categoria VARCHAR(60) NOT NULL,
  enunciado VARCHAR(300) NOT NULL,
  imagem VARCHAR(200) NULL,
  alt_a VARCHAR(150) NOT NULL,
  alt_b VARCHAR(150) NOT NULL,
  alt_c VARCHAR(150) NOT NULL,
  alt_d VARCHAR(150) NOT NULL,
  correta CHAR(1) NOT NULL,        -- A, B, C ou D
  explicacao VARCHAR(400) NOT NULL,
  tempo_segundos SMALLINT NOT NULL DEFAULT 30,
  ativa TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE respostas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  participante_id INT NOT NULL,
  pergunta_id INT NOT NULL,
  alternativa CHAR(1) NOT NULL,
  correta TINYINT(1) NOT NULL,
  tempo_ms INT NOT NULL,           -- tempo desde a abertura da pergunta
  pontos INT NOT NULL,
  respondida_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uma_resposta (participante_id, pergunta_id),
  FOREIGN KEY (participante_id) REFERENCES participantes(id) ON DELETE CASCADE,
  FOREIGN KEY (pergunta_id) REFERENCES perguntas(id) ON DELETE CASCADE
);

CREATE TABLE ajustes_pontos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  equipe_id INT NOT NULL,
  pontos INT NOT NULL,
  motivo VARCHAR(120) NULL,
  criado_em DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  FOREIGN KEY (equipe_id) REFERENCES equipes(id) ON DELETE CASCADE
);
```

`database/seed.sql` deve inserir as 2 escolas, as 8 equipes padrão e as 20 perguntas de `data/perguntas.json`.

Cores padrão das equipes (na ordem): `#F28C28`, `#1D6FD1`, `#1E8E5A`, `#C2387A`, `#7A4FD1`, `#0E9AA7`, `#B0560A`, `#5A6B7D`, `#D14B3C`, `#3B7D23`, `#8A6D1F`, `#2F4F9E`.

## 9. API (JSON)

Todas as respostas em JSON com `Content-Type: application/json; charset=utf-8` e cabeçalho `Cache-Control: no-store`.

| Método | Endpoint | Quem usa | O que faz |
|---|---|---|---|
| POST | `api/inscrever.php` | celular | Recebe `nome`, `escola` (B ou M). Valida, cria o participante, escolhe a equipe (item 6) e devolve `token`, equipe e cor. |
| GET | `api/estado.php?token=` | celular | Estado do jogo do ponto de vista do aluno: tela atual, pergunta aberta (sem a resposta certa), tempo restante, se já respondeu, resultado da última pergunta, equipe e posição. |
| POST | `api/responder.php` | celular | Recebe `token`, `pergunta_id`, `alternativa`. Só aceita se o estado for `pergunta_aberta`, a pergunta for a atual, o horário do servidor estiver antes do prazo e o aluno ainda não tiver respondido. Calcula e grava os pontos. |
| GET | `api/telao.php` | telão | Estado completo para o telão: inscritos por equipe, pergunta atual, quantos responderam, distribuição das respostas (só depois de revelar), placar e pódio. |
| POST | `api/admin.php` | painel | Ações do professor (`abrir_inscricoes`, `fechar_inscricoes`, `iniciar`, `proxima`, `encerrar_tempo`, `revelar`, `placar`, `podio`, `voltar`, `ajustar_pontos`, `mover_participante`, `remover_participante`, `reiniciar`, `apagar_dados`). Exige sessão de admin e token CSRF. |

Regras importantes:
- **A alternativa correta nunca vai para o celular antes de o professor revelar.**
- O endpoint de estado deve ser rápido (consultas simples, índices, menos de 50 ms). Pode usar um campo `versao` no `jogo` para o cliente só redesenhar quando algo mudou.

## 10. Segurança, privacidade e acessibilidade

- PDO com prepared statements em todas as consultas; nunca concatenar entrada do usuário em SQL.
- Escapar tudo o que vem do usuário ao exibir (`htmlspecialchars` no PHP, `textContent` no JS). Nomes de alunos nunca entram como HTML.
- Limite simples de inscrições: no máximo 3 por IP por minuto e bloqueio de nomes repetidos idênticos na mesma escola (avisar “Esse nome já está inscrito”).
- Lista curta de palavrões para bloquear nomes impróprios; o professor também pode remover.
- Painel admin com senha forte, sessão com `httponly` e `samesite=strict`, CSRF em todas as ações, pasta `admin/` e `api/admin.php` exigindo login.
- `config.php` fora do repositório (subir só `config.example.php`); credenciais do banco nunca no Git.
- **LGPD**: guardar só nome (ou apelido) e escola. Botão no painel para apagar todos os participantes e respostas depois do evento. Texto curto na tela de inscrição: “Usamos seu nome só para o jogo de hoje.”
- Acessibilidade: contraste mínimo 4.5:1, alternativas identificadas por **letra, forma e cor** (nunca só cor), textos grandes no telão (enunciado com pelo menos 48 px em 1080p), foco visível no painel.

## 11. Rede e hospedagem (decidir antes do evento)

Os celulares dos alunos precisam acessar o sistema. Duas opções:

1. **Hospedagem online com PHP e MySQL** (recomendado): os alunos usam o 4G ou o Wi-Fi do Senac. O QR code aponta para o domínio público.
2. **Notebook com XAMPP/Laragon** na rede Wi-Fi do Senac: todos precisam estar no mesmo Wi-Fi e o QR code aponta para o IP do notebook (ex.: `http://192.168.0.10/desafio-ti/`). Testar antes se a rede não isola os aparelhos.

O endereço do QR code vem de `BASE_URL` em `config.php`, e o telão mostra o endereço por escrito embaixo do QR.

## 12. Visual

Seguir a identidade das apresentações do evento:

| Uso | Valor |
|---|---|
| Azul-marinho (fundo do topo, textos fortes) | `#0E2A47` |
| Laranja (destaques, botão principal) | `#F28C28` |
| Fundo claro | `#F6F4EF` |
| Cartões | `#FFFDF9` |
| Texto secundário | `#4A5568` |
| Certo | `#1E8E5A` |
| Fontes | **Rubik** (títulos) e **IBM Plex Sans** (textos), via Google Fonts com fallback Arial |

Alternativas (mesmas no celular e no telão): **A** vermelho `#D14B3C` com triângulo, **B** azul `#1D6FD1` com losango, **C** amarelo `#E0A100` com círculo, **D** verde `#1E8E5A` com quadrado.

Rodapé do telão: “Desafio TI · Visita técnica · Senac Serra Talhada · 30/11/2026”.

## 13. Estrutura de pastas sugerida

```
/
├── index.php              # celular do aluno
├── telao.php              # telão
├── admin/
│   ├── index.php          # painel do professor
│   └── login.php
├── api/
│   ├── inscrever.php
│   ├── estado.php
│   ├── responder.php
│   ├── telao.php
│   └── admin.php
├── inc/
│   ├── db.php             # conexão PDO
│   ├── jogo.php           # regras: estados, equipes, pontuação
│   └── helpers.php
├── assets/
│   ├── css/  (aluno.css, telao.css, admin.css)
│   ├── js/   (aluno.js, telao.js, admin.js, vendor/qrcode.js)
│   └── img/  (imagens das peças + CREDITOS.md)
├── data/perguntas.json
├── database/
│   ├── schema.sql
│   └── seed.sql
├── config.example.php
├── .htaccess              # bloquear acesso direto a inc/, database/, data/
└── docs/
```

## 14. Plano B (sem celular)

Se a internet falhar, o telão precisa funcionar sozinho em **modo plaquinhas**: o professor avança as perguntas pelo painel, as equipes respondem levantando folhas A, B, C e D, e os pontos são lançados manualmente (+1 / −1 por equipe). As equipes podem ser montadas no painel colando a lista de nomes de cada escola, com o mesmo algoritmo do item 6.

## 15. Critérios de aceite

- [ ] Instalação: importar `schema.sql` e `seed.sql`, copiar `config.example.php` para `config.php`, ajustar banco, senha e `BASE_URL`, e o sistema abre.
- [ ] Inscrever 83 participantes (39 B e 44 M) com 8 equipes resulta em equipes de 10 ou 11 alunos, cada uma com 4 ou 5 de Belmonte e 5 ou 6 de Mirandiba.
- [ ] Duas inscrições simultâneas (script com requisições paralelas) não quebram o equilíbrio das equipes.
- [ ] O nome aparece no telão em até 3 segundos depois da inscrição.
- [ ] Recarregar o celular mantém o aluno na mesma equipe.
- [ ] Resposta enviada depois do prazo é recusada; segunda resposta para a mesma pergunta é recusada.
- [ ] A alternativa correta não aparece em nenhuma resposta da API do celular antes de `revelada`.
- [ ] Pontuação da equipe usa a média por membro (item 7).
- [ ] O telão mostra quantos já responderam e, depois de revelar, o gráfico por alternativa.
- [ ] Pódio final correto, com desempate.
- [ ] Teste de carga simples: 150 clientes fazendo polling a cada 2 s por 5 minutos sem erro e com resposta média abaixo de 200 ms.
- [ ] Telão legível a 10 metros em 1080p; celular usável em tela de 360 px.
- [ ] Botão “Apagar dados dos alunos” remove participantes e respostas.

## 16. Ordem sugerida de desenvolvimento

1. Banco (`schema.sql`, `seed.sql`) e conexão PDO.
2. Inscrição e divisão de equipes, com o telão de inscrições e QR code.
3. Painel do professor com a máquina de estados.
4. Pergunta no telão e resposta pelo celular, com prazo do servidor.
5. Revelar, pontuação, placar e pódio.
6. Importação de perguntas, imagens, exportação CSV, plano B e LGPD.
7. Testes de carga e ensaio completo com alguns celulares.
