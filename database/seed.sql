-- Desafio TI · dados iniciais
-- GERADO por database/gerar_seed.php a partir de data/perguntas.json. Não edite à mão.
-- Importar DEPOIS do schema.sql.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO jogo (id, estado, num_equipes) VALUES (1, 'configuracao', 8);

INSERT INTO escolas (id, sigla, nome, cidade) VALUES
  (1, 'B', 'EREM Dr. Walmir Campos Bezerra', 'São José do Belmonte'),
  (2, 'M', 'EREM Francisco Pires', 'Mirandiba');

INSERT INTO equipes (numero, nome, cor) VALUES
  (1, 'Equipe 1', '#F28C28'),
  (2, 'Equipe 2', '#1D6FD1'),
  (3, 'Equipe 3', '#1E8E5A'),
  (4, 'Equipe 4', '#C2387A'),
  (5, 'Equipe 5', '#7A4FD1'),
  (6, 'Equipe 6', '#0E9AA7'),
  (7, 'Equipe 7', '#B0560A'),
  (8, 'Equipe 8', '#5A6B7D');

INSERT INTO perguntas (ordem, categoria, enunciado, imagem, alt_a, alt_b, alt_c, alt_d, correta, explicacao, tempo_segundos, ativa) VALUES
  (1, 'Que peça é esta?', 'Que peça é esta?', 'assets/img/memoria-ram.png', 'Placa de vídeo', 'Memória RAM', 'SSD M.2', 'Fonte', 'B', 'Memória RAM: guarda os dados que o computador está usando agora e se apaga quando ele desliga. Em inglês, “Random Access Memory”.', 25, 1),
  (2, 'Inglês técnico', 'A tela mostra “No bootable device”. O que significa?', NULL, 'Nenhum dispositivo de inicialização encontrado', 'Dispositivo sem bateria', 'Teclado desconectado', 'Memória cheia', 'A', 'Pista para o técnico: conferir o disco e a ordem de boot (Boot Priority) no Setup.', 30, 1),
  (3, 'Manutenção na prática', 'Antes de abrir o gabinete para fazer manutenção, o que fazer primeiro?', NULL, 'Ligar o computador para testar', 'Desligar e tirar o cabo da tomada', 'Remover o HD', 'Soprar dentro da fonte', 'B', 'Segurança em primeiro lugar: computador desligado e fora da tomada antes de mexer em qualquer peça.', 30, 1),
  (4, 'Atendimento', 'Um cliente chega nervoso com o notebook que não liga. Qual a melhor primeira atitude?', NULL, 'Começar a desmontar na frente dele', 'Ouvir com calma e perguntar o que aconteceu', 'Dizer que a culpa é dele', 'Pedir para voltar outro dia', 'B', 'Escuta ativa: deixar o cliente falar e fazer perguntas. A pista do defeito muitas vezes está na conversa.', 30, 1),
  (5, 'Que peça é esta?', 'Que peça é esta?', 'assets/img/processador.png', 'Processador', 'Chip de memória', 'Cooler', 'Bateria da placa-mãe', 'A', 'Processador (CPU, “Central Processing Unit”): executa as instruções dos programas. Vai encaixado no soquete da placa-mãe.', 25, 1),
  (6, 'Inglês técnico', 'No Setup da BIOS, a opção “Disabled” quer dizer:', NULL, 'Ativado', 'Danificado', 'Desativado', 'Desconectado', 'C', 'Enabled = ativado, Disabled = desativado.', 30, 1),
  (7, 'Hardware', 'Qual peça guarda seus arquivos mesmo com o computador desligado?', NULL, 'Memória RAM', 'SSD', 'Processador', 'Cooler', 'B', 'SSD e HD são armazenamento permanente. A RAM perde o conteúdo quando o computador desliga.', 30, 1),
  (8, 'Manutenção na prática', 'Para que serve a pulseira antiestática?', NULL, 'Medir a temperatura do processador', 'Evitar que a eletricidade do corpo danifique as peças', 'Prender os cabos dentro do gabinete', 'Deixar o computador mais rápido', 'B', 'Descarga eletrostática pode queimar componentes. A pulseira (ou tocar em uma parte metálica aterrada) evita isso. É um indicador da UC1.', 30, 1),
  (9, 'Que peça é esta?', 'Que peça é esta (aberta)?', 'assets/img/hd-aberto.png', 'Cooler', 'Leitor de DVD', 'HD (disco rígido)', 'Fonte', 'C', 'HD: guarda dados em discos magnéticos que giram, lidos por um braço com cabeças de leitura. É mais lento que o SSD.', 25, 1),
  (10, 'Inglês técnico', 'O comando “chkdsk” vem de qual expressão em inglês?', NULL, 'change desk', 'check disk', 'check desktop', 'chip disk', 'B', 'check disk: verifica e corrige erros no disco.', 30, 1),
  (11, 'Atendimento', 'Durante o conserto, você encontra fotos pessoais no computador do cliente. O que fazer?', NULL, 'Mostrar a um colega', 'Copiar para um pendrive', 'Manter o sigilo e não abrir', 'Apagar para liberar espaço', 'C', 'Sigilo no tratamento de dados é atitude obrigatória do técnico.', 30, 1),
  (12, 'Que peça é esta?', 'Que peça é esta?', 'assets/img/fonte.png', 'Placa-mãe', 'Fonte de alimentação', 'Gabinete', 'Estabilizador', 'B', 'Fonte: converte a energia da tomada e distribui para as peças pelos cabos coloridos. Em inglês, “Power Supply Unit” (PSU).', 25, 1),
  (13, 'Manutenção na prática', 'O computador liga, apita e não mostra imagem. Qual é uma causa muito comum para conferir primeiro?', NULL, 'Memória RAM mal encaixada', 'Mouse desconectado', 'Caixa de som desligada', 'Papel de parede corrompido', 'A', 'Os bipes na inicialização indicam falha detectada no autoteste. Memória mal encaixada ou com mau contato é uma das causas mais comuns.', 30, 1),
  (14, 'Inglês técnico', 'A mensagem “Low battery” significa:', NULL, 'Bateria fraca', 'Bateria nova', 'Carregador ligado', 'Bateria superaquecida', 'A', 'Low = baixa, battery = bateria.', 30, 1),
  (15, 'Que peça é esta?', 'Que peça é esta?', 'assets/img/placa-de-video.png', 'Fonte', 'Placa de rede', 'Placa de vídeo', 'Processador', 'C', 'Placa de vídeo (GPU): gera as imagens da tela. Encaixa no slot PCI Express da placa-mãe.', 25, 1),
  (16, 'Atendimento', 'Qual o melhor jeito de explicar o defeito ao cliente?', NULL, 'Usar o máximo de termos técnicos', 'Linguagem clara, com problema, solução e prazo', 'Não explicar, só passar o preço', 'Mandar ele pesquisar na internet', 'B', 'Comunicação assertiva: claro, direto e sem “tecniquês”.', 30, 1),
  (17, 'Inglês técnico', '“Backup” é:', NULL, 'Reiniciar o computador', 'Uma cópia de segurança dos dados', 'Formatar o disco', 'Atualizar o sistema', 'B', 'Fazer backup é um dos indicadores da UC3: antes de mexer no disco, salve os dados do cliente.', 30, 1),
  (18, 'Que peça é esta?', 'Que peça é esta?', 'assets/img/ssd-m2.png', 'Pente de memória', 'SSD M.2', 'Placa de som', 'Pendrive', 'B', 'SSD M.2: armazenamento rápido em formato de “palito”, encaixado direto na placa-mãe.', 25, 1),
  (19, 'Manutenção na prática', 'Qual conector liga o computador à rede por cabo?', NULL, 'HDMI', 'VGA', 'RJ-45', 'USB-C', 'C', 'RJ-45 é o conector do cabo de rede (par trançado). Configurar e testar a rede SOHO faz parte da UC2.', 30, 1),
  (20, 'Curso', 'O Projeto Integrador (UC4) integra quais unidades curriculares?', NULL, 'Só a UC1', 'UC1 e UC2', 'UC2 e UC3', 'UC1, UC2 e UC3', 'D', 'O Projeto Integrador junta montagem, instalação e manutenção em uma proposta só.', 30, 1);
