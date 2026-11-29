# Perguntas do Desafio TI

Lista final usada no quiz da visita técnica de 30/11/2026 (Senac Serra Talhada). São 20 perguntas de múltipla escolha, com 4 alternativas cada. A versão para o sistema ler está em [`data/perguntas.json`](../data/perguntas.json).

Categorias: Que peça é esta? (6), Inglês técnico (5), Manutenção na prática (4), Atendimento (3), Hardware (1), Curso (1).

## Sobre as imagens

As 6 perguntas “Que peça é esta?” precisam de imagem; nas outras ela é opcional. Regras para gerar ou escolher as imagens:

- Formato PNG ou WebP, cerca de 1200×800 px, fundo neutro claro (ou transparente), peça centralizada e ocupando uns 80% da área.
- Nenhuma marca, logotipo ou modelo legível (para não entregar a resposta nem fazer propaganda).
- Se usar foto da internet, só com licença livre (por exemplo, Wikimedia Commons em CC BY ou CC0) e com o crédito registrado em `assets/img/CREDITOS.md`.
- Se gerar ilustração (SVG ou imagem por IA), manter o mesmo estilo nas 6 peças.
- Melhor ainda: fotografar as peças reais do laboratório do Senac.

## Lista

### 1. Que peça é esta?

**Categoria:** Que peça é esta? · **Tempo:** 25 s

- **A)** Placa de vídeo
- **B)** Memória RAM ✅ **(correta)**
- **C)** SSD M.2
- **D)** Fonte

**Explicação (mostrar ao revelar):** Memória RAM: guarda os dados que o computador está usando agora e se apaga quando ele desliga. Em inglês, “Random Access Memory”.

**Imagem obrigatória:** `assets/img/memoria-ram.png`. Foto ou ilustração realista de **um pente de memória RAM DDR4 de desktop**, visto de frente, deitado, sobre fundo neutro claro. Placa verde ou preta, 8 chips pretos, contatos dourados embaixo com o chanfro (fenda) fora do centro. Sem marca ou logotipo legível.

### 2. A tela mostra “No bootable device”. O que significa?

**Categoria:** Inglês técnico · **Tempo:** 30 s

- **A)** Nenhum dispositivo de inicialização encontrado ✅ **(correta)**
- **B)** Dispositivo sem bateria
- **C)** Teclado desconectado
- **D)** Memória cheia

**Explicação (mostrar ao revelar):** Pista para o técnico: conferir o disco e a ordem de boot (Boot Priority) no Setup.

**Imagem:** Opcional: tela preta de BIOS com o texto branco “No bootable device” (pode ser gerada em HTML/CSS ou SVG).

### 3. Antes de abrir o gabinete para fazer manutenção, o que fazer primeiro?

**Categoria:** Manutenção na prática · **Tempo:** 30 s

- **A)** Ligar o computador para testar
- **B)** Desligar e tirar o cabo da tomada ✅ **(correta)**
- **C)** Remover o HD
- **D)** Soprar dentro da fonte

**Explicação (mostrar ao revelar):** Segurança em primeiro lugar: computador desligado e fora da tomada antes de mexer em qualquer peça.

**Imagem:** Opcional: ilustração de uma mão tirando o cabo de força da tomada de um gabinete.

### 4. Um cliente chega nervoso com o notebook que não liga. Qual a melhor primeira atitude?

**Categoria:** Atendimento · **Tempo:** 30 s

- **A)** Começar a desmontar na frente dele
- **B)** Ouvir com calma e perguntar o que aconteceu ✅ **(correta)**
- **C)** Dizer que a culpa é dele
- **D)** Pedir para voltar outro dia

**Explicação (mostrar ao revelar):** Escuta ativa: deixar o cliente falar e fazer perguntas. A pista do defeito muitas vezes está na conversa.

### 5. Que peça é esta?

**Categoria:** Que peça é esta? · **Tempo:** 25 s

- **A)** Processador ✅ **(correta)**
- **B)** Chip de memória
- **C)** Cooler
- **D)** Bateria da placa-mãe

**Explicação (mostrar ao revelar):** Processador (CPU, “Central Processing Unit”): executa as instruções dos programas. Vai encaixado no soquete da placa-mãe.

**Imagem obrigatória:** `assets/img/processador.png`. Foto ou ilustração de **um processador de desktop visto de cima**: tampa metálica prateada (IHS) sobre a base verde, triângulo dourado em um canto. Fundo neutro. Sem marca legível (não mostrar Intel/AMD).

### 6. No Setup da BIOS, a opção “Disabled” quer dizer:

**Categoria:** Inglês técnico · **Tempo:** 30 s

- **A)** Ativado
- **B)** Danificado
- **C)** Desativado ✅ **(correta)**
- **D)** Desconectado

**Explicação (mostrar ao revelar):** Enabled = ativado, Disabled = desativado.

**Imagem:** Opcional: recorte de tela de Setup/BIOS mostrando uma opção com “Enabled / Disabled”.

### 7. Qual peça guarda seus arquivos mesmo com o computador desligado?

**Categoria:** Hardware · **Tempo:** 30 s

- **A)** Memória RAM
- **B)** SSD ✅ **(correta)**
- **C)** Processador
- **D)** Cooler

**Explicação (mostrar ao revelar):** SSD e HD são armazenamento permanente. A RAM perde o conteúdo quando o computador desliga.

### 8. Para que serve a pulseira antiestática?

**Categoria:** Manutenção na prática · **Tempo:** 30 s

- **A)** Medir a temperatura do processador
- **B)** Evitar que a eletricidade do corpo danifique as peças ✅ **(correta)**
- **C)** Prender os cabos dentro do gabinete
- **D)** Deixar o computador mais rápido

**Explicação (mostrar ao revelar):** Descarga eletrostática pode queimar componentes. A pulseira (ou tocar em uma parte metálica aterrada) evita isso. É um indicador da UC1.

**Imagem:** Opcional: ilustração de uma pulseira antiestática com garra jacaré.

### 9. Que peça é esta (aberta)?

**Categoria:** Que peça é esta? · **Tempo:** 25 s

- **A)** Cooler
- **B)** Leitor de DVD
- **C)** HD (disco rígido) ✅ **(correta)**
- **D)** Fonte

**Explicação (mostrar ao revelar):** HD: guarda dados em discos magnéticos que giram, lidos por um braço com cabeças de leitura. É mais lento que o SSD.

**Imagem obrigatória:** `assets/img/hd-aberto.png`. Foto ou ilustração de **um HD de 3,5" aberto**, sem a tampa: prato espelhado redondo, eixo central e braço de leitura sobre o prato. Fundo neutro.

### 10. O comando “chkdsk” vem de qual expressão em inglês?

**Categoria:** Inglês técnico · **Tempo:** 30 s

- **A)** change desk
- **B)** check disk ✅ **(correta)**
- **C)** check desktop
- **D)** chip disk

**Explicação (mostrar ao revelar):** check disk: verifica e corrige erros no disco.

**Imagem:** Opcional: janela de Prompt de Comando com o comando chkdsk digitado.

### 11. Durante o conserto, você encontra fotos pessoais no computador do cliente. O que fazer?

**Categoria:** Atendimento · **Tempo:** 30 s

- **A)** Mostrar a um colega
- **B)** Copiar para um pendrive
- **C)** Manter o sigilo e não abrir ✅ **(correta)**
- **D)** Apagar para liberar espaço

**Explicação (mostrar ao revelar):** Sigilo no tratamento de dados é atitude obrigatória do técnico.

### 12. Que peça é esta?

**Categoria:** Que peça é esta? · **Tempo:** 25 s

- **A)** Placa-mãe
- **B)** Fonte de alimentação ✅ **(correta)**
- **C)** Gabinete
- **D)** Estabilizador

**Explicação (mostrar ao revelar):** Fonte: converte a energia da tomada e distribui para as peças pelos cabos coloridos. Em inglês, “Power Supply Unit” (PSU).

**Imagem obrigatória:** `assets/img/fonte.png`. Foto ou ilustração de **uma fonte ATX de computador**: caixa metálica cinza ou preta, ventoinha grande com grade circular e feixe de cabos coloridos (amarelo, vermelho, preto) saindo com conectores. Fundo neutro. Sem marca legível.

### 13. O computador liga, apita e não mostra imagem. Qual é uma causa muito comum para conferir primeiro?

**Categoria:** Manutenção na prática · **Tempo:** 30 s

- **A)** Memória RAM mal encaixada ✅ **(correta)**
- **B)** Mouse desconectado
- **C)** Caixa de som desligada
- **D)** Papel de parede corrompido

**Explicação (mostrar ao revelar):** Os bipes na inicialização indicam falha detectada no autoteste. Memória mal encaixada ou com mau contato é uma das causas mais comuns.

### 14. A mensagem “Low battery” significa:

**Categoria:** Inglês técnico · **Tempo:** 30 s

- **A)** Bateria fraca ✅ **(correta)**
- **B)** Bateria nova
- **C)** Carregador ligado
- **D)** Bateria superaquecida

**Explicação (mostrar ao revelar):** Low = baixa, battery = bateria.

### 15. Que peça é esta?

**Categoria:** Que peça é esta? · **Tempo:** 25 s

- **A)** Fonte
- **B)** Placa de rede
- **C)** Placa de vídeo ✅ **(correta)**
- **D)** Processador

**Explicação (mostrar ao revelar):** Placa de vídeo (GPU): gera as imagens da tela. Encaixa no slot PCI Express da placa-mãe.

**Imagem obrigatória:** `assets/img/placa-de-video.png`. Foto ou ilustração de **uma placa de vídeo dedicada vista de lado**: corpo preto com duas ventoinhas, conector PCI Express dourado embaixo e chapa metálica com saídas de vídeo na ponta. Fundo neutro. Sem marca legível.

### 16. Qual o melhor jeito de explicar o defeito ao cliente?

**Categoria:** Atendimento · **Tempo:** 30 s

- **A)** Usar o máximo de termos técnicos
- **B)** Linguagem clara, com problema, solução e prazo ✅ **(correta)**
- **C)** Não explicar, só passar o preço
- **D)** Mandar ele pesquisar na internet

**Explicação (mostrar ao revelar):** Comunicação assertiva: claro, direto e sem “tecniquês”.

### 17. “Backup” é:

**Categoria:** Inglês técnico · **Tempo:** 30 s

- **A)** Reiniciar o computador
- **B)** Uma cópia de segurança dos dados ✅ **(correta)**
- **C)** Formatar o disco
- **D)** Atualizar o sistema

**Explicação (mostrar ao revelar):** Fazer backup é um dos indicadores da UC3: antes de mexer no disco, salve os dados do cliente.

### 18. Que peça é esta?

**Categoria:** Que peça é esta? · **Tempo:** 25 s

- **A)** Pente de memória
- **B)** SSD M.2 ✅ **(correta)**
- **C)** Placa de som
- **D)** Pendrive

**Explicação (mostrar ao revelar):** SSD M.2: armazenamento rápido em formato de “palito”, encaixado direto na placa-mãe.

**Imagem obrigatória:** `assets/img/ssd-m2.png`. Foto ou ilustração de **um SSD M.2 NVMe (formato “palito”)** visto de cima: placa estreita verde ou preta, 2 chips, contatos dourados em uma ponta com chanfro e meia-lua do parafuso na outra. Fundo neutro. Sem marca legível.

### 19. Qual conector liga o computador à rede por cabo?

**Categoria:** Manutenção na prática · **Tempo:** 30 s

- **A)** HDMI
- **B)** VGA
- **C)** RJ-45 ✅ **(correta)**
- **D)** USB-C

**Explicação (mostrar ao revelar):** RJ-45 é o conector do cabo de rede (par trançado). Configurar e testar a rede SOHO faz parte da UC2.

**Imagem:** Opcional: ilustração de um cabo de rede com conector RJ-45 transparente.

### 20. O Projeto Integrador (UC4) integra quais unidades curriculares?

**Categoria:** Curso · **Tempo:** 30 s

- **A)** Só a UC1
- **B)** UC1 e UC2
- **C)** UC2 e UC3
- **D)** UC1, UC2 e UC3 ✅ **(correta)**

**Explicação (mostrar ao revelar):** O Projeto Integrador junta montagem, instalação e manutenção em uma proposta só.
