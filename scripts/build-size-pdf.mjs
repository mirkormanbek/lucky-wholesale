// Builds retail/media/measure-height.pdf — the printable A4 sheet "Измерь рост ребёнка" (luckysport.kz/sizes).
// Size charts come from retail/sizes-data.php (owner's charts). Run after changing them:
//   node scripts/build-size-pdf.mjs        (needs PHP in PATH or PHP_BIN, and Playwright with Chromium)
import {execFileSync} from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
import {createRequire} from 'node:module';
const root=path.resolve(path.dirname(fileURLToPath(import.meta.url)),'..');
const php=process.env.PHP_BIN||'php';
const charts=JSON.parse(execFileSync(php,['-r','echo json_encode(require $argv[1],JSON_UNESCAPED_UNICODE);',path.join(root,'retail/sizes-data.php')],{encoding:'utf8'}));
const logo='data:image/svg+xml;base64,'+fs.readFileSync(path.join(root,'retail/lucky-logo.svg')).toString('base64');
const esc=s=>String(s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const table=chart=>`<table><thead><tr><th>Рост, см</th><th>Размер</th><th>Вес, кг</th></tr></thead><tbody>${Object.entries(chart.fit).map(([size,r])=>`<tr><td>${r[0]}–${r[1]}</td><th>${esc(size)}</th><td>~${r[2]}–${r[3]}</td></tr>`).join('')}</tbody></table>`;
const html=`<!doctype html><html lang="ru"><head><meta charset="utf-8"><style>
@page{size:A4;margin:12mm 12mm 10mm}
*{box-sizing:border-box}body{margin:0;font-family:Inter,"DejaVu Sans",sans-serif;color:#121416;font-size:10.5pt;line-height:1.35}
header{display:flex;align-items:center;gap:14px;border-bottom:3px solid #b7de2c;padding-bottom:8px}header img{width:60px}
h1{margin:0;font-size:22pt;letter-spacing:-.02em}header p{margin:2px 0 0;color:#5f666d}
.top{display:grid;grid-template-columns:1.35fr 1fr;gap:14px;margin:10px 0}
ol{margin:0;padding-left:18px}ol li{margin:0 0 4px}
.card{border:1px solid #d9dbd3;border-radius:8px;padding:9px 11px}
.card h2{margin:0 0 6px;font-size:12pt}
.fill p{margin:0 0 11px;font-size:11pt}.fill span{display:inline-block;min-width:70px;border-bottom:1px solid #121416}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:9px}
.grid h3{margin:0 0 4px;font-size:10.5pt}
table{width:100%;border-collapse:collapse;font-size:8.6pt;font-variant-numeric:tabular-nums}
th,td{padding:2.6px 4px;border-bottom:1px solid #e3e4de;text-align:left}
thead th{background:#121416;color:#fff;font-size:7.8pt}tbody th{font-weight:800}
.note{margin:3px 0 0;font-size:8pt;color:#5f666d}
footer{margin-top:9px;padding:8px 11px;border-radius:8px;background:#b7de2c;font-weight:700;font-size:10.5pt}
</style></head><body>
<header><img src="${logo}" alt="Lucky"><div><h1>Измерь рост ребёнка</h1><p>и выбери размер кимоно · Lucky Sport · luckysport.kz/sizes</p></div></header>
<div class="top"><div class="card"><h2>Как измерить рост</h2><ol>
<li>Снимите обувь. Встаньте спиной к стене: пятки, ягодицы, лопатки и затылок касаются стены.</li>
<li>Смотрите прямо, подбородок — параллельно полу.</li>
<li>Положите на макушку книгу или линейку под прямым углом к стене и отметьте карандашом.</li>
<li>Измерьте рулеткой расстояние от пола до отметки.</li>
<li>Найдите рост в таблице вашего вида спорта. Рост на границе двух размеров — напишите нам, подскажем.</li>
</ol></div><div class="card fill"><h2>Запишите</h2><p>Имя: <span style="min-width:150px"></span></p><p>Рост: <span></span> см</p><p>Вес: <span></span> кг</p><p>Вид спорта: <span style="min-width:110px"></span></p><p>Размер: <span></span></p></div></div>
<div class="grid">${Object.values(charts).map(c=>`<div><h3>${esc(c.title)}</h3>${table(c)}${c.notes.map(n=>`<p class="note">${esc(n)}</p>`).join('')}</div>`).join('')}</div>
<footer>Сомневаетесь в размере? Напишите в WhatsApp +7 706 628 22 03 — подскажем. Мерки куртки и штанов — luckysport.kz/sizes</footer>
</body></html>`;
const require=createRequire(import.meta.url);
const {chromium}=require('playwright');
const browser=await chromium.launch();
try{
 const page=await browser.newPage();await page.setContent(html,{waitUntil:'load'});
 const out=path.join(root,'retail/media/measure-height.pdf');fs.mkdirSync(path.dirname(out),{recursive:true});
 await page.pdf({path:out,format:'A4',printBackground:true,preferCSSPageSize:true});
 if(process.env.SIZE_PDF_HTML)fs.writeFileSync(process.env.SIZE_PDF_HTML,html);
 console.log('Wrote',path.relative(root,out),fs.statSync(out).size,'bytes');
}finally{await browser.close();}
