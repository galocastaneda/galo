// Uso: node render.js <A|B|C|all> [--stills]
// Renderiza anim.html cuadro por cuadro (30 fps) y arma MP4 1080x1920 con ffmpeg.
const { chromium } = require('playwright');
const { spawn } = require('child_process');
const path = require('path');
const fs = require('fs');

const FPS = 30;
const OUT = path.resolve(__dirname, '..');
const NAMES = { A: 'anuncio-A-satisfactorio', B: 'anuncio-B-trapo-vs-pincel', C: 'anuncio-C-regalo' };

(async () => {
  const which = process.argv[2] || 'all';
  const stills = process.argv.includes('--stills');
  const ids = which === 'all' ? ['A', 'B', 'C'] : [which];
  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1080, height: 1920 } });
  await page.goto('file://' + path.join(__dirname, 'anim.html'));
  await page.evaluate(() => document.fonts.ready);

  for (const id of ids) {
    const dur = await page.evaluate(id => VIDEOS[id].dur, id);
    if (stills) {
      for (const t of [1, dur * .3, dur * .55, dur * .8, dur - .1]) {
        await page.evaluate(([id, t]) => renderFrame(id, t), [id, t]);
        await page.screenshot({ path: path.join(process.env.STILLS || OUT, `${id}-${t.toFixed(1)}.png`) });
      }
      continue;
    }
    const file = path.join(OUT, NAMES[id] + '.mp4');
    const ff = spawn('ffmpeg', ['-y', '-loglevel', 'error', '-f', 'image2pipe', '-framerate', String(FPS), '-c:v', 'mjpeg', '-i', '-',
      '-c:v', 'libx264', '-pix_fmt', 'yuv420p', '-crf', '20', '-preset', 'medium', '-movflags', '+faststart', file], { stdio: ['pipe', 'inherit', 'inherit'] });
    const n = Math.round(dur * FPS);
    for (let i = 0; i < n; i++) {
      const b64 = await page.evaluate(([id, t]) => { renderFrame(id, t); return document.getElementById('c').toDataURL('image/jpeg', .92).split(',')[1]; }, [id, i / FPS]);
      if (!ff.stdin.write(Buffer.from(b64, 'base64'))) await new Promise(r => ff.stdin.once('drain', r));
    }
    ff.stdin.end();
    await new Promise(r => ff.on('close', r));
    console.log('ok', file, (fs.statSync(file).size / 1e6).toFixed(1) + ' MB');
  }
  await browser.close();
})();
