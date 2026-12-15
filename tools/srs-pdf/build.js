// Usage: node build.js <dir with node_modules> <SRS.md> <out.html>   (normally run through build.sh)
const fs = require('fs');
const path = require('path');
const [depsDir, mdFile, outHtml] = process.argv.slice(2);
const marked = require(path.join(depsDir, 'node_modules/marked'));

const md = fs.readFileSync(mdFile, 'utf8');
const tr = /(\.tr|\/srs)\.md$/.test(mdFile); // docs/srs.md (Turkish) -> Turkish cover and footer
const T = tr ? {
  lang: 'tr', title: 'SRS – Futbol Menajerlik Oyunu', footer: 'Futbol Menajerlik – SRS  ·  sayfa ',
  kicker: 'Yazılım Gereksinim Belirtimi', h1: 'Futbol Menajerlik Oyunu',
  h2: 'PHP Programlama – Dönem Projesi #3 · Aşama 3 (MySQL veritabanı)',
  rows: [['Ders', 'PHP Programlama'], ['Öğretim üyesi', 'Mustafa Nuri Ural'],
    ['Grup üyeleri', 'Abdulaziz Wakah – 2207231586<br>Abdirisak Abdulle – 2207231516'],
    ['Belge sürümü', '2.0'], ['Tarih', '15 Aralık 2026'],
    ['Standart', 'IEEE 830 / ISO/IEC/IEEE 29148 yapısından uyarlanmıştır']],
} : {
  lang: 'en', title: 'SRS – Football Manager', footer: 'Football Manager – SRS  ·  page ',
  kicker: 'Software Requirements Specification', h1: 'Football Manager Game',
  h2: 'PHP Programming – Term Project #3 · Stage 2 (JSON storage)',
  rows: [['Course', 'PHP Programming'], ['Instructor', 'Mustafa Nuri Ural'],
    ['Team members', 'Abdulaziz Wakah – 2207231586<br>Abdirisak Abdulle – 2207231516'],
    ['Document version', '1.0'], ['Date', '9 December 2026'],
    ['Standard', 'Structure adapted from IEEE 830 / ISO/IEC/IEEE 29148']],
};
// Drop the first heading block and metadata table: the cover page shows them.
const body = md.replace(/^# [\s\S]*?\n---\n/, '');

const renderer = new marked.Renderer();
const baseCode = renderer.code.bind(renderer);
renderer.code = (token) => token.lang === 'mermaid'
  ? `<div class="diagram"><pre class="mermaid">${token.text.replace(/</g, '&lt;')}</pre></div>`
  : baseCode(token);
const content = marked.parse(body, { renderer, gfm: true }).replace(/<td>(N?FR-\d+)<\/td>/g, '<td class="id">$1</td>');

const mermaidJs = 'file://' + path.join(depsDir, 'node_modules/mermaid/dist/mermaid.min.js');
const html = `<!DOCTYPE html><html lang="${T.lang}"><head><meta charset="utf-8">
<title>${T.title}</title>
<style>
@page { size: A4; margin: 20mm 18mm 20mm 18mm;
  @bottom-center { content: "${T.footer}" counter(page) " / " counter(pages); font: 9pt system-ui, sans-serif; color: #667085; } }
@page :first { @bottom-center { content: none; } }
body { font: 10.5pt/1.5 -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #1d2327; }
.cover { height: 247mm; display: flex; flex-direction: column; justify-content: center; page-break-after: always; }
.cover .kicker { color: #157347; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; font-size: 11pt; }
.cover h1 { font-size: 30pt; margin: 6mm 0 2mm; border: 0; }
.cover h2 { font-size: 16pt; color: #475467; font-weight: 500; margin: 0 0 14mm; border: 0; }
.cover table { width: 100%; font-size: 11pt; }
.cover td:first-child { width: 38mm; color: #667085; }
.cover .bar { height: 3mm; width: 40mm; background: #157347; margin-bottom: 8mm; }
h2 { font-size: 15pt; color: #0f5132; border-bottom: 2px solid #157347; padding-bottom: 1.5mm; margin-top: 9mm; page-break-after: avoid; }
h3 { font-size: 12pt; margin-top: 6mm; page-break-after: avoid; }
table { border-collapse: collapse; width: 100%; margin: 3mm 0; font-size: 9.5pt; page-break-inside: auto; }
tr { page-break-inside: avoid; }
td.id { white-space: nowrap; }
th, td { border: 1px solid #d0d5dd; padding: 1.6mm 2.2mm; text-align: left; vertical-align: top; }
th { background: #e8f5ee; }
code { font: 9pt Menlo, Consolas, monospace; background: #f2f4f7; padding: 0 1mm; border-radius: 2px; }
pre { background: #f6f7f9; border: 1px solid #e4e7ec; padding: 3mm; white-space: pre-wrap; page-break-inside: avoid; }
pre code { background: none; padding: 0; }
.diagram { text-align: center; margin: 4mm 0; page-break-inside: avoid; }
.diagram pre.mermaid { background: none; border: 0; }
.diagram svg { max-width: 100% !important; max-height: 200mm; }
hr { border: 0; border-top: 1px solid #e4e7ec; margin: 6mm 0; }
a { color: #157347; text-decoration: none; }
</style></head><body>
<section class="cover">
  <div class="bar"></div>
  <div class="kicker">${T.kicker}</div>
  <h1>${T.h1}</h1>
  <h2>${T.h2}</h2>
  <table>
${T.rows.map(([k, v]) => `    <tr><td>${k}</td><td>${v}</td></tr>`).join('\n')}
  </table>
</section>
${content}
<script src="${mermaidJs}"></script>
<script>
mermaid.initialize({ startOnLoad: false, theme: 'neutral', securityLevel: 'strict', flowchart: { useMaxWidth: true } });
mermaid.run().then(() => document.body.dataset.ready = '1');
</script>
</body></html>`;
fs.writeFileSync(outHtml, html);
console.log('wrote', outHtml);
