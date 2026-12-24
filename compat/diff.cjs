// Theme look check: compares before/<theme>/*.png with after/<theme>/*.png, writes diff/<theme>/*.png and report.md.
const fs = require('fs');
const { PNG } = require('pngjs');
const pixelmatch = require('pixelmatch');
const rows = [];
for (const theme of fs.readdirSync('before')) {
  fs.mkdirSync(`diff/${theme}`, { recursive: true });
  for (const f of fs.readdirSync(`before/${theme}`).sort()) {
    const b = `before/${theme}/${f}`, a = `after/${theme}/${f}`;
    if (!fs.existsSync(a)) { rows.push([theme, f, 'missing after']); continue; }
    const pb = PNG.sync.read(fs.readFileSync(b)), pa = PNG.sync.read(fs.readFileSync(a));
    if (pb.width !== pa.width || pb.height !== pa.height) { rows.push([theme, f, `size ${pb.width}x${pb.height} -> ${pa.width}x${pa.height}`]); continue; }
    const d = new PNG({ width: pb.width, height: pb.height });
    const n = pixelmatch(pb.data, pa.data, d.data, pb.width, pb.height, { threshold: 0.1 });
    fs.writeFileSync(`diff/${theme}/${f}`, PNG.sync.write(d));
    rows.push([theme, f, `${n} px (${(100 * n / (pb.width * pb.height)).toFixed(2)}%)`]);
  }
}
const md = '| theme | screen | changed |\n|---|---|---|\n' + rows.map((r) => `| ${r.join(' | ')} |`).join('\n') + '\n';
fs.writeFileSync('report.md', md);
console.log(md);
