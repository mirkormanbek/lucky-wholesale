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
// A new WB card after a sync (not in the original list, no base price yet) and one whose category is unknown.
const fresh=source.find(p=>p.id.startsWith('wb-')&&p.id!==judo.id&&p.id!==other.id&&!(p.categoryIds||[]).includes('judo-gi'));
const existingFile=path.join(opt,'warehouse/wb-existing.json'),existing=JSON.parse(fs.readFileSync(existingFile));existing.ids=existing.ids.filter(id=>id!==fresh.id).concat(['wb-999999999']);fs.writeFileSync(existingFile,JSON.stringify(existing));
const catalogFile=path.join(opt,'data/catalog.json'),catalog=JSON.parse(fs.readFileSync(catalogFile));catalog.products.push({...fresh,id:'wb-999999999',title:'Непонятная вещь',article:'X999',categoryId:'sports-unclassified',categoryIds:['sports-unclassified'],additionalCategoryIds:[]});fs.writeFileSync(catalogFile,JSON.stringify(catalog));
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
const phpRun=code=>cp.execFileSync(php,['-r','$_SERVER["DOCUMENT_ROOT"]='+JSON.stringify(opt)+';chdir('+JSON.stringify(opt)+');'+code],{encoding:'utf8'});
const retailIds=()=>JSON.parse(phpRun('require "retail-pricing.php";echo json_encode(array_column(retail_catalog("https://x")["products"],"id"));'));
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
 assert.deepEqual(s.orderDiscounts.map(d=>d.percent),[20,25,30],'order-sum steps for the owner page');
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
 // ── Promo codes (retail) ──
 s=await state();assert.equal(s.form.promo,null,'no promo codes yet');f=JSON.parse(JSON.stringify(s.form));f.promo=JSON.parse(JSON.stringify(s.promoDefaults));
 p=await post('preview',{form:f,versions:s.versions});assert.equal(p.status,200,JSON.stringify(p.data));assert.equal(p.data.changedCount,0,'prices unchanged');assert(p.data.summary.some(t=>t.includes('промокоды включены')&&t.includes('THREADS10 (ТРЕДС10)')),p.data.summary.join('|'));
 r=await post('save',{form:f,versions:s.versions});assert.equal(r.status,200,JSON.stringify(r.data));
 let rf=readJson('retail-settings.json');assert.equal(rf.promoCodes.until,'2027-01-07T23:59:59+05:00');assert.equal(rf.promoCodes.discountPercent,10);assert.equal(rf.promo,false,'other retail keys kept');
 s=await state();assert.deepEqual(s.form.promo,s.promoDefaults,'read back');
 for(const bad of [{codes:[{code:'a!',aliases:[]}]},{discountPercent:90},{until:'2027-02-30'},{codes:[{code:'INSTA10',aliases:['insta 10']}]}]){const b=JSON.parse(JSON.stringify(s.form));Object.assign(b.promo,bad);assert.equal((await post('preview',{form:b,versions:s.versions})).status,400,JSON.stringify(bad));}
 f=JSON.parse(JSON.stringify(s.form));f.promo=null;r=await post('save',{form:f,versions:s.versions});assert.equal(r.status,200);assert(!('promoCodes' in readJson('retail-settings.json')),'promo switched off');
 // ── Coach codes (retail) ──
 s=await state();assert.equal(s.form.coaches,null,'no coach codes yet');assert.equal(s.coachDefaultPercent,5);
 f=JSON.parse(JSON.stringify(s.form));f.promo=JSON.parse(JSON.stringify(s.promoDefaults));f.coaches={discountPercent:5,codes:[{code:' ivanov ',name:'Иван Тестов',club:'Клуб Тест',city:'Алматы',active:true},{code:'петров',name:'Пётр',club:'',city:'',active:false},{code:'',name:'',club:'',city:'',active:true}]};
 p=await post('preview',{form:f,versions:s.versions});assert.equal(p.status,200,JSON.stringify(p.data));assert.equal(p.data.changedCount,0,'prices unchanged');
 assert(p.data.summary.some(t=>t.includes('добавлен код IVANOV (Иван Тестов, Клуб Тест, Алматы)'))&&p.data.summary.some(t=>t.includes('ПЕТРОВ')&&t.includes('выключен')),p.data.summary.join('|'));
 r=await post('save',{form:f,versions:s.versions});assert.equal(r.status,200,JSON.stringify(r.data));
 rf=readJson('retail-settings.json');assert.deepEqual(rf.coachCodes,{discountPercent:5,codes:[{code:'IVANOV',name:'Иван Тестов',club:'Клуб Тест',city:'Алматы',active:true},{code:'ПЕТРОВ',name:'Пётр',club:'',city:'',active:false}]},'coach codes saved, blank row skipped');assert(rf.promoCodes,'promo kept');
 s=await state();assert.equal(s.form.coaches.codes.length,2,'read back');
 for(const bad of [{discountPercent:50},{codes:[{code:'a!',name:'',club:'',city:'',active:true}]},{codes:[{code:'IVANOV',active:true},{code:'ivanov',active:true}]},{codes:[{code:'INSTA10',active:true}]},{codes:[{code:'ИНСТА10',active:true}]}]){const b=JSON.parse(JSON.stringify(s.form));Object.assign(b.coaches,bad);assert.equal((await post('preview',{form:b,versions:s.versions})).status,400,JSON.stringify(bad));}
 f=JSON.parse(JSON.stringify(s.form));f.coaches.codes[0].active=false;p=await post('preview',{form:f,versions:s.versions});assert(p.data.summary.some(t=>t.includes('IVANOV')&&t.includes('выключен')),p.data.summary.join('|'));
 f=JSON.parse(JSON.stringify(s.form));f.coaches=null;f.promo=null;r=await post('save',{form:f,versions:s.versions});assert.equal(r.status,200);rf=readJson('retail-settings.json');assert(!('coachCodes' in rf)&&!('promoCodes' in rf),'coach program switched off');
 // Wholesale pages: neutral code instead of the internal WB article.
 const card=(await get('/product/'+judo.id+'?currency=KZT',null)).text;assert(card.includes('WB '+judo.id.slice(3))&&!card.includes(judo.article),'public article');
 // ── Visibility ──
 s=await state();assert.equal(s.files.vis,'missing');assert.deepEqual(s.form.visibility.hidden,{opt:[],retail:[]},'nothing hidden by default');
 // New WB card without a base price and the unclassified card: hidden everywhere, listed as "needs a check"; nothing else.
 const mine=s.pending.filter(x=>[fresh.id,'wb-999999999'].includes(x.id));assert.deepEqual(mine.map(x=>[x.id,x.reason]).sort(),[[fresh.id,'noBase'],['wb-999999999','unclassified']].sort(),JSON.stringify(mine));
 assert(s.pending.every(x=>x.id===fresh.id||x.id==='wb-999999999'||!existing.ids.includes(x.id)),'only cards outside the original list need a check');
 assert(!row(s,fresh.id)&&!row(s,'wb-999999999'),'pending cards are not in the catalog');assert(s.pending.find(x=>x.id===fresh.id).isNew,'marked new');
 for(const u of ['/product/'+fresh.id,'/product/wb-999999999'])assert.equal((await get(u,null)).status,404,u);
 assert(!(await get('/wb-catalog.php',null)).text.includes(fresh.id));
 // Duplicates: a WB ↔ warehouse pair is suggested, nothing is hidden until the owner decides.
 const twin={...gloves,id:'price-twin',title:fresh.title,article:fresh.article||'TW1',categoryId:(fresh.categoryIds||[])[0]||gloves.categoryId,colors:fresh.colors||[],photos:[]};
 const ws=JSON.parse(fs.readFileSync(path.join(priv,'warehouse-state.json')));ws.products['price-twin']=twin;fs.writeFileSync(path.join(priv,'warehouse-state.json'),JSON.stringify(ws));
 phpRun('require "warehouse/wb-pricing.php";wb_save_prices([["id"=>'+JSON.stringify(fresh.id)+',"price"=>15000,"revision"=>0]]);');
 s=await state();assert(row(s,fresh.id)&&row(s,fresh.id).isNew,'base saved → new card visible with the category markup, marked new');assert(row(s,fresh.id).opt>15000,'category markup applied');
 assert.equal((await get('/product/'+fresh.id,null)).status,200,'new card page');assert(retailIds().includes(fresh.id),'new card in retail');
 assert(!s.pending.some(x=>x.id===fresh.id)&&s.pending.some(x=>x.id==='wb-999999999'),'priced card leaves the list, unclassified stays');
 const key=fresh.id+'|warehouse-price-twin',dup=s.duplicates.find(d=>d.key===key);assert(dup&&dup.score>=50,JSON.stringify(s.duplicates.slice(0,3)));
 assert.equal(s.duplicates.filter(d=>d.key.endsWith('|warehouse-price-twin')).length<=2,true);
 assert(row(s,'warehouse-price-twin')&&(await get('/product/warehouse-price-twin',null)).status===200,'no automatic hiding');
 // Owner keeps the WB card: the warehouse twin is hidden on both sites; seen "new" mark removed; judo hidden on retail only.
 f=JSON.parse(JSON.stringify(s.form));f.visibility.duplicates={[key]:{keep:'wb'}};f.visibility.hidden.opt.push('warehouse-price-twin');f.visibility.hidden.retail.push('warehouse-price-twin',judo.id);f.visibility.seenNew=[fresh.id];
 p=await post('preview',{form:f,versions:s.versions});assert.equal(p.status,200,JSON.stringify(p.data));assert.equal(p.data.changedCount,0,'prices unchanged');
 assert.deepEqual(p.data.visChanged.map(r=>[r.id,r.optAfter,r.retailAfter]).sort(),[[judo.id,true,false],['warehouse-price-twin',false,false]].sort());
 assert(p.data.summary.some(t=>t.includes('дубл')||t.includes('Дубл')),p.data.summary.join('|'));
 r=await post('save',{form:f,versions:s.versions});assert.equal(r.status,200,JSON.stringify(r.data));
 const visFile=readJson('visibility-settings.json');assert.equal(visFile.duplicates[key].hid,'warehouse-price-twin');assert.equal(fs.statSync(path.join(priv,'visibility-settings.json')).mode&0o777,0o600);
 s=await state();assert.equal(row(s,fresh.id).isNew,false,'"new" mark removed');assert(row(s,'warehouse-price-twin'),'hidden products stay in the cabinet');
 // Hidden = not in the catalog, search, product page, sitemap, JSON API; retail order refused.
 assert.equal((await get('/product/warehouse-price-twin',null)).status,404);
 for(const u of ['/','/?q='+encodeURIComponent(twin.title),'/sitemap.php','/warehouse-catalog.php'])assert(!(await get(u,null)).text.includes('price-twin'),u);
 assert.equal((await get('/product/'+judo.id+'?currency=KZT',null)).status,200,'judo still on opt');
 const rIds=retailIds();assert(!rIds.includes(judo.id)&&!rIds.includes('warehouse-price-twin')&&rIds.includes(fresh.id),'retail filtered');
 const lead=phpRun('require "retail-pricing.php";require "retail-lead.php";try{retail_lead_input(["name"=>"Тест","contact"=>"+77001234567","consent"=>true,"items"=>[["id"=>'+JSON.stringify(judo.id)+',"qty"=>1]],"requestId"=>"12345678-1234-1234-1234-123456789012"],retail_catalog("https://x"));echo "accepted";}catch(InvalidArgumentException $e){echo $e->getMessage();}');
 assert(lead.includes('больше не продаётся'),'retail order for a hidden product refused: '+lead);
 // Undo the decision → twin shown again; rollback of a visibility-only entry also works.
 s=await state();f=JSON.parse(JSON.stringify(s.form));f.visibility.duplicates={};f.visibility.hidden={opt:[],retail:[judo.id]};
 r=await post('save',{form:f,versions:s.versions});assert.equal(r.status,200,JSON.stringify(r.data));assert.equal((await get('/product/warehouse-price-twin',null)).status,200,'shown again');
 hist=JSON.parse((await get('/prices/api.php?action=history')).text).history;assert.deepEqual(hist[0].areas,['visibility']);
 const optBefore=fs.readFileSync(path.join(priv,'pricing-settings.json'),'utf8');
 s=await state();const vback=JSON.parse((await get('/prices/api.php?action=version&id='+hist[0].id)).text).form;
 r=await post('save',{form:vback,versions:s.versions,kind:'rollback'});assert.equal(r.status,200,JSON.stringify(r.data));
 assert.equal((await get('/product/warehouse-price-twin',null)).status,404,'rolled back to hidden');assert.equal(fs.readFileSync(path.join(priv,'pricing-settings.json'),'utf8'),optBefore,'visibility rollback leaves prices alone');
 // Mass hide (> 20) needs a confirmation; bad ids refused; broken file hides nothing.
 s=await state();f=JSON.parse(JSON.stringify(s.form));f.visibility.hidden.opt=s.products.slice(0,25).map(p=>p.id);
 p=await post('preview',{form:f,versions:s.versions});assert(p.data.warnings.some(w=>w.type==='mass-hide'));assert.equal((await post('save',{form:f,versions:s.versions})).status,409);
 f.visibility.hidden.opt=['../x'];assert.equal((await post('preview',{form:f,versions:s.versions})).status,400);
 file('visibility-settings.json','{broken');assert.equal((await get('/product/warehouse-price-twin',null)).status,200,'broken visibility file hides nothing');
 s=await state();assert.equal(s.files.vis,'broken');file('visibility-settings.json',visFile);
 if(process.env.RUN_BROWSER_TESTS==='1'){
  // The browser part starts from the owner's current retail settings (the node part above left per-product prices).
  file('retail-settings.json',{categoryMarkupPercent:{default:50,judo:60},manualPriceKzt:{[other.id]:1000},promo:true,availability:{showInStock:true,onOrder:['wb-1']}});
  const {chromium,devices}=require('playwright');const browser=await chromium.launch();
  try{const ctx=await browser.newContext({...devices['iPhone 13'],extraHTTPHeaders:{'X-Test-User':'owner'}});const pg=await ctx.newPage();const errs=[];pg.on('pageerror',e=>errs.push(e.message));
   await pg.goto(origin+'/prices/');await pg.waitForSelector('.cat input');
   // Live estimates (owner, 11.12.2026): typing 105 into «Розница %» for judo shows the new kimono price at once —
   // on every key, before leaving the field and without saving; the keyboard stays (the field keeps focus).
   const judoRow=pg.locator('.cat',{has:pg.locator('input[aria-label="Розница Дзюдо"]')});const prevText=()=>judoRow.locator('.catprev').innerText();
   let pv=(await prevText()).replace(/\s+/g,' ');assert(pv.includes('31 900')&&pv.includes('30 000')&&pv.includes('28 100')&&pv.includes('Розница')&&pv.includes('₽')&&!pv.includes('→'),'judo row example: '+pv);const savedRetail=await pg.locator('input[aria-label="Розница Дзюдо"]').inputValue();
   const rj=pg.locator('input[aria-label="Розница Дзюдо"]');await rj.focus();await rj.press('Control+A');await rj.pressSequentially('105');
   pv=(await prevText()).replace(/\s+/g,' ');assert(/→ (от [0-9 ]+ до )?45 100 ₸/.test(pv.replace(/\u00a0/g,' ')),'live retail 22 000 × 2,05 = 45 100: '+pv);assert(await judoRow.locator('.chg').count()>0,'changed part marked');
   assert(await rj.evaluate(e=>document.activeElement===e),'field keeps focus (keyboard open)');
   assert.equal(await pg.locator('.catprev .chg').filter({hasText:'нет цены → нет цены'}).count(),0,'no false changes for products without a price');
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-live.png')});
   await rj.press('Control+A');await rj.pressSequentially(savedRetail);assert(!(await prevText()).includes('→'),'back to the saved value');
   // Products tab: the hint follows each key too, with tiers, rubles and the "below the club price" warning.
   await pg.click('[data-tab=products]');await pg.locator('input.search').fill(judo.article);await pg.waitForSelector('.card .edit');
   {const t=(await pg.locator('.card .edit').nth(1).locator('small').innerText()).replace(/\s+/g,' ');assert(t.includes('Опт по сумме заказа')&&t.includes('−20%: 28 200 ₸')&&t.includes('−30%: 24 600 ₸')&&!t.includes('= база'),'order-sum step prices: '+t);}
   const ed=pg.locator('.card .edit').nth(1);await ed.locator('select').selectOption('price');const pin=ed.locator('input');await pin.pressSequentially('20000');
   const warn=(await ed.locator('small').innerText()).replace(/\s+/g,' ');assert(warn.includes('ниже клубной')&&warn.includes('31 900'),'instant below-club warning: '+warn);
   await ed.locator('select').selectOption('cat');await pg.click('[data-tab=cats]');await pg.waitForSelector('.cat input');
   const judoInput=pg.locator('input[aria-label="Опт Дзюдо"]');assert.equal(await judoInput.inputValue(),'45');
   await judoInput.fill('47');await judoInput.press('Tab');await pg.waitForSelector('#bar:not([hidden])');assert((await pg.textContent('#barText')).includes('Изменений: 1'));
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-cats.png')});
   await pg.click('#check');await pg.waitForSelector('dialog[open] h2');await pg.waitForSelector('dialog[open] table.diff');
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-preview.png')});
   const save=pg.locator('dialog button.primary');if(await save.isDisabled())await pg.check('dialog .confirm input');await save.click();await pg.waitForSelector('.okbox');
   assert.equal(readJson('pricing-settings.json').categoryMarkupPercent.judo,47,'saved from the phone');
   // Category count opens its products (to give some of them their own markup).
   await pg.click('[data-tab=cats]');await pg.locator('.cat',{has:pg.locator('input[aria-label="Опт Дзюдо"]')}).locator('button.count').click();await pg.waitForSelector('.card .edit');
   assert.equal(await pg.locator('.filters select[aria-label="Категория"]').inputValue(),'judo');const found=await pg.textContent('.cards > p');assert(/Найдено: [1-9]/.test(found),found);
   await pg.locator('.filters select[aria-label="Категория"]').selectOption('');
   await pg.click('[data-tab=products]');await pg.fill('.filters input',judo.article||judo.id);await pg.waitForSelector('.card .edit');
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-products.png')});
   const sel=pg.locator('.panel > .cards > .card').first().locator('select').nth(1);await sel.selectOption('price');const inp=pg.locator('.panel > .cards > .card').first().locator('.edit').nth(1).locator('input');await inp.fill('39900');await inp.press('Tab');
   assert((await pg.locator('.panel > .cards > .card').first().locator('.edit').nth(1).textContent()).includes('39 900'),'estimate shown');
   assert(await pg.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1),'no horizontal scroll');
   // Visibility toggle on the card, source filter, duplicates tab.
   await pg.locator('.panel > .cards > .card').first().locator('.toggle').nth(0).locator('input').uncheck();assert((await pg.textContent('#barText')).includes('Изменений: 2'));
   if(process.env.SHOT_DIR)await pg.locator('.panel > .cards > .card').first().screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-card.png')});
   await pg.locator('.filters select[aria-label="Источник"]').selectOption('warehouse');assert((await pg.textContent('.cards > p')).startsWith('Ничего'),'judo is a WB card');
   await pg.click('[data-tab=dups]');await pg.waitForSelector('.dpair');
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-dups.png'),fullPage:false});
   assert(await pg.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1),'no horizontal scroll on duplicates');
   await pg.click('#discard',{trial:false}).catch(()=>{});
   await pg.click('[data-tab=promo]');await pg.locator('.panel button.primary').click();await pg.waitForSelector('.promo-code');
   assert.equal(await pg.locator('.promo-code input').first().inputValue(),'TIKTOK10');assert(await pg.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1),'no horizontal scroll on promo');
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-promo.png'),fullPage:true});
   await pg.click('[data-tab=coaches]');await pg.locator('.panel button.primary').click();await pg.waitForSelector('.coach-code');
   await pg.locator('.coach-code input').first().fill('ivanov');assert.match(await pg.locator('#count, .bar').first().innerText().catch(()=>''),/./);
   assert(await pg.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1),'no horizontal scroll on coaches');
   if(process.env.SHOT_DIR)await pg.screenshot({path:path.join(process.env.SHOT_DIR,'prices-mob-coaches.png'),fullPage:true});
   await pg.click('[data-tab=history]');await pg.waitForSelector('.hist');
   if(process.env.SHOT_DIR){const d=await browser.newContext({viewport:{width:1280,height:900},extraHTTPHeaders:{'X-Test-User':'owner'}});const dp=await d.newPage();await dp.goto(origin+'/prices/');await dp.waitForSelector('.cat input');await dp.screenshot({path:path.join(process.env.SHOT_DIR,'prices-desk-cats.png')});await d.close();}
   assert.deepEqual(errs,[],'no JS errors');
  }finally{await browser.close();}
  console.log('PASS price page browser: phone layout, category edit, preview, save, product exact price estimate, history');
 }
 console.log('PASS price page: owner-only access, current prices unchanged, preview before → after, warnings with confirmation, stale-device guard, history with rollback, CSV export/import, broken file, no public leaks, visibility (hide per site, new cards, duplicates, rollback, retail order refused)');
}finally{server.kill();fs.rmSync(work,{recursive:true,force:true});}
})().catch(e=>{console.error(e);process.exit(1);});
