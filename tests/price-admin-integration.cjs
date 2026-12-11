// Owner's price page (/prices/) end to end on a local copy laid out like the hosting account: opt.luckysport.kz and
// lucky-wholesale-private side by side. The Plesk login is simulated by the local router (REMOTE_USER from a test
// header — production gets it only from Plesk). Browser part: RUN_BROWSER_TESTS=1.
const fs=require('fs'),path=require('path'),cp=require('child_process'),assert=require('assert');
const root=path.resolve(__dirname,'..'),work=path.join(root,'work','prices-test-'+Date.now()),opt=path.join(work,'opt.luckysport.kz'),priv=path.join(work,'lucky-wholesale-private');
fs.mkdirSync(priv,{recursive:true});fs.cpSync(path.join(root,'public'),opt,{recursive:true});
const php=process.env.PHP_BIN||'php',port=4241,origin='http://127.0.0.1:'+port;
const source=JSON.parse(fs.readFileSync(path.join(opt,'data/catalog.json'))).products;
const judo=source.find(p=>p.id==='wb-451350191')||source.find(p=>(p.categoryIds||[]).includes('judo-gi'));
const other=source.find(p=>p.id.startsWith('wb-')&&p.id!==judo.id&&(p.categoryIds||[]).includes('judo-gi'));
const now=new Date().toISOString(),gloves={id:'price-gloves',title:'Перчатки тест',article:'PG1',categoryId:'combat-boxing-mma-gloves',additionalCategoryIds:[],currency:'KZT',price:10000,material:'',sizes:['10 oz'],colors:['красный'],photos:[],status:'published',createdAt:now,updatedAt:now,revision:1};
fs.writeFileSync(path.join(priv,'warehouse-state.json'),JSON.stringify({products:{'price-gloves':gloves},photos:{},wbPrices:{[judo.id]:{status:'published',price:22000,revision:1},[other.id]:{status:'published',price:22000,revision:1}},wbDeleted:{}}));
const file=(name,data,mode=0o600)=>{const f=path.join(priv,name);fs.writeFileSync(f,typeof data==='string'?data:JSON.stringify(data,null,1));fs.chmodSync(f,mode);};
const readJson=name=>JSON.parse(fs.readFileSync(path.join(priv,name),'utf8'));
// The owner's current values: wholesale judo 45 %, the rest 30 %, tiers 6/12 %; retail judo 60 %, the rest 50 %.
file('pricing-settings.json',{_note:'комментарий',categoryMarkupPercent:{default:30,judo:45,'combat-boxing-mma':null},russiaSurchargePercent:0,volumeDiscountPercent:{'10':6,'30':12}});
file('retail-settings.json',{categoryMarkupPercent:{default:50,judo:60},manualPriceKzt:{[other.id]:1000},promo:true,availability:{showInStock:true,onOrder:['wb-1']}});
fs.mkdirSync(path.join(work,'scripts'));const router=path.join(work,'scripts','router.php');
fs.writeFileSync(router,`<?php $path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$r=$_SERVER['DOCUMENT_ROOT'];
if(preg_match('~^/prices/(index\\.php|api\\.php)?$~D',$path,$m)){if(isset($_SERVER['HTTP_X_TEST_USER']))$_SERVER['REMOTE_USER']=$_SERVER['HTTP_X_TEST_USER'];chdir($r.'/prices');require $r.'/prices/'.(($m[1]??'')?:'index.php');return true;}
if(preg_match('~^/product/([A-Za-z0-9_-]+)/?$~D',$path,$m)){$_GET['slug']=$m[1];require $r.'/product.php';return true;}
if($path==='/'){require $r.'/index.php';return true;}return false;`);
const H=(user='owner',extra={})=>({...(user?{'X-Test-User':user}:{}),...extra});
const get=async(u,user)=>{const r=await fetch(origin+u,{headers:H(user)});return {status:r.status,text:await r.text(),type:r.headers.get('content-type')||''};};
const post=async(action,body,user='owner',headers={})=>{const r=await fetch(origin+'/prices/api.php?action='+action,{method:'POST',headers:H(user,{'Content-Type':'application/json','X-Requested-With':'LuckyPrices','Origin':origin,...headers}),body:JSON.stringify(body)});let data={};try{data=await r.json();}catch{}return {status:r.status,data};};
const state=async()=>JSON.parse((await get('/prices/api.php?action=state')).text);
const row=(s,id)=>s.products.find(p=>p.id===id);
(async()=>{
const server=cp.spawn(php,['-S','127.0.0.1:'+port,'-t',opt,router],{stdio:process.env.DEBUG_PHP?'inherit':'ignore'});
try{let ready=false;for(let i=0;i<60&&!ready;i++){try{ready=(await fetch(origin+'/robots.txt')).ok;}catch{}if(!ready)await new Promise(r=>setTimeout(r,100));}assert(ready,'PHP server');
 // Access: without price-admins.json nobody; then only the listed login; never without a Plesk login.
 assert.equal((await get('/prices/','owner')).status,403,'no admins file');
 file('price-admins.json',{users:['owner']});
 assert.equal((await get('/prices/',null)).status,403,'no login');assert.equal((await get('/prices/api.php?action=state','meiram')).status,403,'partner/cabinet login refused');
 file('price-admins.json',{users:['owner']},0o644);assert.equal((await get('/prices/','owner')).status,403,'admins file must be 600');file('price-admins.json',{users:['owner']});
 const page=await get('/prices/','owner');assert.equal(page.status,200);assert(page.text.includes('prices.js'));
 // Current prices read as they are: judo 22 000 → opt +45 % = 31 900, tiers 6/12 %, retail +60 % = 35 200; gloves 10 000 → 13 000 / 15 000.
 let s=await state();
 assert.deepEqual([row(s,judo.id).opt,row(s,judo.id).tiers,row(s,judo.id).retail],[31900,{'10':30000,'30':28100},35200],'judo prices');
 assert.deepEqual([row(s,'warehouse-price-gloves').opt,row(s,'warehouse-price-gloves').retail],[13000,15000],'gloves');
 assert(row(s,other.id).floored&&row(s,other.id).retail===31900&&row(s,other.id).retailOwn===1000,'manual retail below club is listed for a manual fix');
 assert.equal(s.form.opt.default,30);assert.equal(s.form.opt.categories.judo,45);assert.deepEqual(s.form.opt.tiers,{'10':6,'30':12});assert.equal(s.form.retail.categories.judo,60);
 // Untouched form = no price changes, nothing to save (the page never changes prices by itself).
 let p=await post('preview',{form:s.form,versions:s.versions});assert.equal(p.status,200,JSON.stringify(p.data));assert.equal(p.data.changedCount,0);assert.deepEqual(p.data.summary,[]);
 assert.equal((await post('save',{form:s.form,versions:s.versions})).status,400,'nothing to save');
 // Cross-site requests refused.
 assert.equal((await post('preview',{form:s.form,versions:s.versions},'owner',{'X-Requested-With':''})).status,403);
 assert.equal((await post('preview',{form:s.form,versions:s.versions},'owner',{'Origin':'https://evil.example'})).status,403);
 assert.equal((await post('preview',{form:s.form,versions:s.versions},'meiram')).status,403);
 // Category change: opt judo 45 → 50 %. Preview lists the judo products; retail floor follows the new club price.
 let f=JSON.parse(JSON.stringify(s.form));f.opt.categories.judo=50;
 p=await post('preview',{form:f,versions:s.versions});assert.equal(p.status,200);
 const cj=p.data.changed.find(r=>r.id===judo.id);assert.deepEqual([cj.optBefore,cj.optAfter,cj.retailBefore,cj.retailAfter],[31900,33000,35200,35200]);
 assert(p.data.summary.some(t=>t.includes('Опт · категория «Дзюдо»: 45% → 50%')),p.data.summary.join('|'));
 assert(p.data.warnings.some(w=>w.type==='below-club'),'floored product changes need a confirmation');
 let r=await post('save',{form:f,versions:s.versions});assert.equal(r.status,409,'warnings need confirmation');
 r=await post('save',{form:f,versions:s.versions,confirm:true});assert.equal(r.status,200,JSON.stringify(r.data));
 let optFile=readJson('pricing-settings.json');assert.equal(optFile.categoryMarkupPercent.judo,50);assert.equal(optFile._note,'комментарий');assert('combat-boxing-mma' in optFile.categoryMarkupPercent,'template keys kept');assert.equal(optFile.russiaSurchargePercent,0);
 assert.equal(fs.statSync(path.join(priv,'pricing-settings.json')).mode&0o777,0o600,'600 after save');
 const retailFile=readJson('retail-settings.json');assert.equal(retailFile.promo,true);assert.deepEqual(retailFile.availability.onOrder,['wb-1'],'promo/availability untouched');
 // The public product page shows the new club price at once and no settings.
 const pub=(await get('/product/'+judo.id+'?currency=KZT',null)).text;assert(pub.includes('33 000'),'public page updated');for(const leak of ['categoryMarkupPercent','productMarkupPercent','manualPriceKzt','22 000'])assert(!pub.includes(leak),'public leak '+leak);
 // Stale page on another device: refused.
 r=await post('save',{form:f,versions:s.versions,confirm:true});assert.equal(r.status,409);assert(r.data.stale,'stale versions');
 // Product settings: opt exact price, retail own markup, retail negative markup → warnings.
 s=await state();f=JSON.parse(JSON.stringify(s.form));
 f.opt.products['warehouse-price-gloves']={price:12500};f.retail.products['warehouse-price-gloves']={markup:-10};f.retail.products[judo.id]={markup:70};
 p=await post('preview',{form:f,versions:s.versions});assert.equal(p.status,200,JSON.stringify(p.data));
 const g=p.data.changed.find(x=>x.id==='warehouse-price-gloves');assert.deepEqual([g.optAfter,g.retailAfter,g.floored,g.retailOwn],[12500,12500,true,9000],JSON.stringify(g));
 assert.equal(p.data.changed.find(x=>x.id===judo.id).retailAfter,37400);
 assert(p.data.warnings.some(w=>w.type==='negative'&&w.lines.some(t=>t.includes('-10%'))),'negative markup warning');
 assert.equal((await post('save',{form:f,versions:s.versions})).status,409);
 r=await post('save',{form:f,versions:s.versions,confirm:true});assert.equal(r.status,200);
 optFile=readJson('pricing-settings.json');assert.deepEqual(optFile.manualPriceKzt,{'warehouse-price-gloves':12500});
 assert.deepEqual(readJson('retail-settings.json').productMarkupPercent,{'warehouse-price-gloves':-10,[judo.id]:70});
 s=await state();assert.deepEqual(row(s,'warehouse-price-gloves').tiers,{'10':11800,'30':11000},'tiers from the exact price');
 // Invalid input refused.
 for(const bad of [{side:'opt',cat:'judo',v:-60},{side:'retail',cat:'no-such-category',v:10}]){const b=JSON.parse(JSON.stringify(s.form));b[bad.side].categories[bad.cat]=bad.v;assert.equal((await post('preview',{form:b,versions:s.versions})).status,400,JSON.stringify(bad));}
 // History and rollback (prices only; promo/availability stay).
 let hist=JSON.parse((await get('/prices/api.php?action=history')).text).history;assert.equal(hist.length,2);assert.equal(hist[0].user,'owner');assert(hist[1].summary.some(t=>t.includes('Дзюдо')));
 const back=JSON.parse((await get('/prices/api.php?action=version&id='+hist[1].id)).text).form;assert.equal(back.opt.categories.judo,45);
 const rr=readJson('retail-settings.json');rr.promo=false;file('retail-settings.json',rr);s=await state();
 r=await post('save',{form:back,versions:s.versions,confirm:true,kind:'rollback'});assert.equal(r.status,200,JSON.stringify(r.data));
 s=await state();assert.deepEqual([row(s,judo.id).opt,row(s,judo.id).retail,row(s,'warehouse-price-gloves').opt],[31900,35200,13000],'rolled back');assert.equal(readJson('retail-settings.json').promo,false,'rollback keeps promo');
 hist=JSON.parse((await get('/prices/api.php?action=history')).text).history;assert.equal(hist[0].kind,'rollback');
 assert.equal(fs.readdirSync(path.join(priv,'price-history')).length,3);assert.equal(fs.statSync(path.join(priv,'price-history',fs.readdirSync(path.join(priv,'price-history'))[0])).mode&0o777,0o600);
 // CSV: export (BOM, ";"), edit a row in "Excel", import → form → preview.
 const csv=await get('/prices/api.php?action=export');assert(csv.type.includes('text/csv'));
 const bytes=Buffer.from(await (await fetch(origin+'/prices/api.php?action=export',{headers:H()})).arrayBuffer());assert(bytes.subarray(0,3).equals(Buffer.from([0xef,0xbb,0xbf])),'BOM for Excel');
 const parse=t=>{const rows=[];let row=[],f='',q=false;for(let i=0;i<t.length;i++){const c=t[i];if(q){if(c==='"'){if(t[i+1]==='"'){f+='"';i++;}else q=false;}else f+=c;}else if(c==='"')q=true;else if(c===';'){row.push(f);f='';}else if(c==='\n'||c==='\r'){if(c==='\r'&&t[i+1]==='\n')i++;row.push(f);rows.push(row);row=[];f='';}else f+=c;}if(f!==''||row.length){row.push(f);rows.push(row);}return rows;};
 const table=parse(csv.text.replace(/^﻿/,''));const head=table[0];assert.equal(head[0],'Код товара');assert(head.includes('Опт: цена от 5 шт. ₸'),head.join('|'));
 const jr=table.find(r=>r[0]===judo.id);assert(jr,'judo row');jr[head.indexOf('Розница: режим')]='цена';jr[head.indexOf('Розница: значение')]='40 000';table.push(['wb-0','','','','','наценка','10','','','','']);
 const edited=table.map(r=>r.map(v=>'"'+String(v).replace(/"/g,'""')+'"').join(';')).join('\r\n');
 const imp=await post('import',{csv:edited,form:s.form});assert.equal(imp.status,200,JSON.stringify(imp.data));assert.equal(imp.data.errorCount,1);assert(imp.data.errors[0].includes('wb-0'));
 assert.deepEqual(imp.data.form.retail.products[judo.id],{price:40000});
 p=await post('preview',{form:imp.data.form,versions:s.versions});assert.equal(p.status,200);assert.equal(p.data.changedCount,1,JSON.stringify(p.data.changed));
 // Broken file: page reports it, saving is refused, the site hides prices as before.
 file('retail-settings.json','{broken');s=await state();assert(s.errors.length===1&&s.files.retail==='broken');
 assert.equal((await post('save',{form:s.form,versions:s.versions,confirm:true})).status,409);
 file('retail-settings.json',rr);
 if(process.env.RUN_BROWSER_TESTS==='1'){
  const {chromium,devices}=require('playwright');const browser=await chromium.launch();
  try{const ctx=await browser.newContext({...devices['iPhone 13'],extraHTTPHeaders:{'X-Test-User':'owner'}});const pg=await ctx.newPage();const errs=[];pg.on('pageerror',e=>errs.push(e.message));
   await pg.goto(origin+'/prices/');await pg.waitForSelector('.cat input');
   const judoInput=pg.locator('input[aria-label="Опт Дзюдо"]');assert.equal(await judoInput.inputValue(),'45');
   await judoInput.fill('47');await judoInput.press('Tab');await pg.waitForSelector('#bar:not([hidden])');assert((await pg.textContent('#barText')).includes('Изменений: 1'));
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-cats.png')});
   await pg.click('#check');await pg.waitForSelector('dialog[open] h2');await pg.waitForSelector('dialog[open] table.diff');
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-preview.png')});
   const save=pg.locator('dialog button.primary');if(await save.isDisabled())await pg.check('dialog .confirm input');await save.click();await pg.waitForSelector('.okbox');
   assert.equal(readJson('pricing-settings.json').categoryMarkupPercent.judo,47,'saved from the phone');
   // Category count opens its products (to give some of them their own markup).
   await pg.click('[data-tab=cats]');await pg.locator('.cat',{has:pg.locator('input[aria-label="Опт Дзюдо"]')}).locator('button.count').click();await pg.waitForSelector('.card .edit');
   assert.equal(await pg.locator('.filters select').first().inputValue(),'judo');const found=await pg.textContent('.cards > p');assert(/Найдено: [1-9]/.test(found),found);
   await pg.locator('.filters select').first().selectOption('');
   await pg.click('[data-tab=products]');await pg.fill('.filters input',judo.article||judo.id);await pg.waitForSelector('.card .edit');
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-products.png')});
   const sel=pg.locator('.card').first().locator('select').nth(1);await sel.selectOption('price');const inp=pg.locator('.card').first().locator('.edit').nth(1).locator('input');await inp.fill('39900');await inp.press('Tab');
   assert((await pg.locator('.card').first().locator('.edit').nth(1).textContent()).includes('39 900'),'estimate shown');
   assert(await pg.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1),'no horizontal scroll');
   await pg.click('[data-tab=history]');await pg.waitForSelector('.hist');
   if(process.env.SHOT_DIR){const d=await browser.newContext({viewport:{width:1280,height:900},extraHTTPHeaders:{'X-Test-User':'owner'}});const dp=await d.newPage();await dp.goto(origin+'/prices/');await dp.waitForSelector('.cat input');await dp.screenshot({path:path.join(process.env.SHOT_DIR,'prices-desk-cats.png')});await d.close();}
   assert.deepEqual(errs,[],'no JS errors');
  }finally{await browser.close();}
  console.log('PASS price page browser: phone layout, category edit, preview, save, product exact price estimate, history');
 }
 console.log('PASS price page: owner-only access, current prices unchanged, preview before → after, warnings with confirmation, stale-device guard, history with rollback, CSV export/import, broken file, no public leaks');
}finally{server.kill();fs.rmSync(work,{recursive:true,force:true});}
})().catch(e=>{console.error(e);process.exit(1);});
