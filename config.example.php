<?php
/**
 * Desafio TI · configuração
 *
 * Copie este arquivo para config.php e ajuste os valores.
 * NUNCA envie o config.php para o Git (ele já está no .gitignore).
 */

// ---- Banco de dados (MySQL 8+ ou MariaDB 10.6+) ----
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NOME', 'desafio_ti');
define('DB_USUARIO', 'desafio');
define('DB_SENHA', 'troque-esta-senha');

// ---- Endereço que vai no QR code do telão ----
// Hospedagem online: 'https://seudominio.com.br/desafio-ti/'
// Notebook com XAMPP/Laragon na rede do Senac: 'http://192.168.0.10/desafio-ti/'
define('BASE_URL', 'http://localhost/desafio-ti/');

// ---- Senha do painel do professor ----
// Gere o hash com:  php -r "echo password_hash('SUA-SENHA-FORTE', PASSWORD_DEFAULT), PHP_EOL;"
// O hash abaixo corresponde à senha "troque-esta-senha" (TROQUE antes do evento).
define('ADMIN_SENHA_HASH', '$2y$10$fOZ7FNiExQph5D5WVO8JoeCMX7eMVRDjoF.pJBt/KNsH7EKdwFiRi');

// ---- Fuso horário (relógio que vale é o do servidor) ----
define('FUSO_HORARIO', 'America/Recife');

// ---- Limite de inscrições por IP por minuto (0 = sem limite) ----
// ATENÇÃO: se todos os celulares estiverem no mesmo Wi-Fi, eles podem sair para a
// internet com o MESMO IP público (NAT). Nesse caso, com hospedagem online, aumente
// este valor (ex.: 100) ou use 0, senão os alunos serão barrados na inscrição.
define('LIMITE_INSCRICOES_POR_IP', 3);

// Só ligue se o site estiver atrás de um proxy reverso confiável (Cloudflare etc.).
define('CONFIAR_X_FORWARDED_FOR', false);

// ---- Polling (milissegundos), entre 1500 e 2000 ----
define('POLLING_ALUNO_MS', 2000);
define('POLLING_TELAO_MS', 1500);

// Tamanho máximo das imagens enviadas pelo painel (bytes).
define('IMAGEM_MAX_BYTES', 3 * 1024 * 1024);
