// Converte assets/img/*.svg das peças em PNG 1200×800 usando o Chromium do Playwright.
// Uso: node tools/svg_para_png.js
const path = require('path');
const fs = require('fs');
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');

const pasta = path.join(__dirname, '..', 'assets', 'img');
const nomes = ['memoria-ram', 'processador', 'hd-aberto', 'fonte', 'placa-de-video', 'ssd-m2'];

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1200, height: 800 }, deviceScaleFactor: 1 });
  for (const n of nomes) {
    const svg = fs.readFileSync(path.join(pasta, n + '.svg'), 'utf8');
    await page.setContent(`<html><body style="margin:0">${svg}</body></html>`);
    await page.locator('svg').screenshot({ path: path.join(pasta, n + '.png') });
    // Reduz o PNG para 256 cores (fica ~5x menor) se o ImageMagick estiver instalado.
    const arq = path.join(pasta, n + '.png');
    try {
      execFileSync('convert', [arq, '-colors', '256', '-dither', 'FloydSteinberg', '-define', 'png:compression-level=9', 'PNG8:' + arq]);
    } catch (e) { /* sem ImageMagick: mantém o PNG completo */ }
    console.log('png', n, fs.statSync(arq).size, 'bytes');
  }
  await browser.close();
})();
