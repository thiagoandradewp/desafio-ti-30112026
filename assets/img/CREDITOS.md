# Créditos das imagens

As 6 imagens das perguntas “Que peça é esta?” são **ilustrações vetoriais originais**, geradas por código
para este projeto (sem fotos da internet, sem marcas, logotipos ou modelos legíveis).

| Arquivo | Peça | Origem |
|---|---|---|
| `memoria-ram.png` / `.svg` | Pente de memória RAM DDR4 (desktop) | Ilustração gerada por `tools/gerar_imagens.py` |
| `processador.png` / `.svg` | Processador de desktop visto de cima | Ilustração gerada por `tools/gerar_imagens.py` |
| `hd-aberto.png` / `.svg` | HD 3,5" aberto | Ilustração gerada por `tools/gerar_imagens.py` |
| `fonte.png` / `.svg` | Fonte ATX com cabos | Ilustração gerada por `tools/gerar_imagens.py` |
| `placa-de-video.png` / `.svg` | Placa de vídeo com duas ventoinhas | Ilustração gerada por `tools/gerar_imagens.py` |
| `ssd-m2.png` / `.svg` | SSD M.2 NVMe 2280 | Ilustração gerada por `tools/gerar_imagens.py` |

Licença: mesma do repositório (uso livre no evento e em aulas).

Para regerar: `python3 tools/gerar_imagens.py` e depois `node tools/svg_para_png.js` (usa o Chromium do Playwright).

Se trocar por fotos (por exemplo, das peças reais do laboratório do Senac ou do Wikimedia Commons),
registre aqui o autor, a licença (CC BY, CC0…) e o link de cada foto.
