// Retail site end to end on a local copy laid out like the hosting account: opt.luckysport.kz (wholesale), httpdocs
// (retail) and lucky-wholesale-private side by side. Telegram is a local mock; nothing leaves the machine.
const fs=require('fs'),path=require('path'),cp=require('child_process'),http=require('http'),assert=require('assert'),crypto=require('crypto');
const root=path.resolve(__dirname,'..'),work=path.join(root,'work','retail-test-'+Date.now()),opt=path.join(work,'opt.luckysport.kz'),site=path.join(work,'httpdocs'),priv=path.join(work,'lucky-wholesale-private');
fs.mkdirSync(priv,{recursive:true});fs.cpSync(path.join(root,'public'),opt,{recursive:true});fs.cpSync(path.join(root,'retail'),site,{recursive:true});
const php=process.env.PHP_BIN||'php',origin='http://127.0.0.1:4233';
const fx=JSON.parse(fs.readFileSync(path.join(opt,'data/fx.json'))).kztPerUnit;
const source=JSON.parse(fs.readFileSync(path.join(opt,'data/catalog.json'))).products;
const judo=source.find(p=>p.id==='wb-451350191')||source.find(p=>(p.categoryIds||[]).includes('judo-gi'));
const other=source.find(p=>p.id.startsWith('wb-')&&p.id!==judo.id&&(p.categoryIds||[]).includes('judo-gi'));
const onOrder=source.find(p=>p.id.startsWith('wb-')&&![judo.id,other.id].includes(p.id));
const now=new Date().toISOString(),gloves={id:'retail-gloves',title:'Перчатки тест',article:'RG1',categoryId:'combat-boxing-mma-gloves',additionalCategoryIds:[],currency:'KZT',price:10000,material:'',sizes:['10 oz','12 oz'],colors:['красный'],photos:[],status:'published',createdAt:now,updatedAt:now,revision:1};
fs.writeFileSync(path.join(priv,'warehouse-state.json'),JSON.stringify({products:{'retail-gloves':gloves},photos:{},wbPrices:{[judo.id]:{status:'published',price:22000,revision:1},[other.id]:{status:'published',price:22000,revision:1},[onOrder.id]:{status:'published',price:4000,revision:1}},wbDeleted:{}}));
const file=(name,data,mode=0o600)=>{const f=path.join(priv,name);fs.writeFileSync(f,JSON.stringify(data));fs.chmodSync(f,mode);};
file('pricing-settings.json',{categoryMarkupPercent:{default:30,judo:45},russiaSurchargePercent:0,volumeDiscountPercent:{'10':6,'30':12}});
const retail=(over={})=>file('retail-settings.json',{categoryMarkupPercent:{default:50,judo:60},manualPriceKzt:{[other.id]:1000},promo:true,availability:{showInStock:true,onOrder:[onOrder.id]},...over});
retail();
fs.mkdirSync(path.join(work,'scripts'));const router=path.join(work,'scripts','router.php');
fs.writeFileSync(router,`<?php define('LUCKY_LEADS_LOCAL_TEST',true);$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$r=$_SERVER['DOCUMENT_ROOT'];if($path==='/'){require $r.'/index.php';return true;}if(preg_match('~^/product/([A-Za-z0-9_-]+)/?$~D',$path,$m)){$_GET['slug']=$m[1];require $r.'/product.php';return true;}if($path==='/sitemap.xml'){require $r.'/sitemap.php';return true;}if(preg_match('~^/(link|coaches|sizes|catalog|faq)$~D',$path,$m)){require $r.'/'.$m[1].'.php';return true;}if(preg_match('~^/catalog/([a-z0-9-]+)$~D',$path,$m)){$_GET['cat']=$m[1];require $r.'/index.php';return true;}return false;`);
let deliveries=[];const telegram=http.createServer(async(req,res)=>{let b='';for await(const c of req)b+=c;deliveries.push(JSON.parse(b));res.setHeader('Content-Type','application/json');res.end(JSON.stringify({ok:true,result:{message_id:deliveries.length}}));});
const get=async u=>{const r=await fetch(origin+u);return {status:r.status,body:await r.text()};};
const tg='123456789:LOCAL_TEST_PLACEHOLDER_NOT_REAL';
const order=(over={})=>({name:'ТЕСТ розница',contact:'@lucky_test',consent:true,website:'',currency:'KZT',items:[{id:judo.id,qty:2,size:'160',price:1}],page:origin+'/',utm:{utm_source:'instagram'},requestId:crypto.randomUUID(),...over});
const post=(body,headers={})=>fetch(origin+'/retail-leads.php',{method:'POST',headers:{'Content-Type':'application/json','Origin':origin,'X-Requested-With':'LuckyRetail',...headers},body:JSON.stringify(body)});
const kzt=n=>n.toLocaleString('ru-RU').replace(/ /g,' ')+' ₸';
(async()=>{await new Promise(r=>telegram.listen(4231,'127.0.0.1',r));
const server=cp.spawn(php,['-S','127.0.0.1:4233','-t',site,router],{env:{...process.env,TELEGRAM_BOT_TOKEN:tg,TELEGRAM_CHAT_ID:'-1001234567890'},stdio:'ignore'});
try{let ready=false;for(let i=0;i<60&&!ready;i++){try{ready=(await fetch(origin+'/robots.txt')).ok;}catch{}if(!ready)await new Promise(r=>setTimeout(r,100));}assert(ready,'PHP server');
 const home=(await get('/')).body,pj=(await get('/product/'+judo.id)).body,po=(await get('/product/'+other.id)).body,pr=(await get('/product/'+onOrder.id)).body,pg=(await get('/product/warehouse-retail-gloves')).body,map=(await get('/sitemap.xml')).body;
 // 22 000 ₸ judo: +60% → 35 200 ₸. Manual 1 000 ₸ is below the club price (22 000 × 1.45 = 31 900 ₸) → club price shown.
 assert(pj.includes('35 200 ₸'),'judo retail price');assert(po.includes('31 900 ₸')&&!po.includes('1 000 ₸'),'manual price raised to club');
 assert(pg.includes('15 000 ₸'),'warehouse gloves +50%');assert(pr.includes('badge-order')&&pj.includes('badge-stock'),'availability');
 const boot=JSON.parse(home.match(/<script id="retailBootstrap" type="application\/json">([\s\S]*?)<\/script>/)[1]);
 assert.deepEqual(boot.products[judo.id].p,{KZT:35200,RUB:Math.round(35200/fx.RUB/10)*10,USD:Math.round(35200/fx.USD)});assert.equal(boot.products[judo.id].j,true,'IJF kimono');
 assert((await get('/product/'+judo.id+'?currency=USD')).body.includes(Math.round(35200/fx.USD)+' $'),'dollars');
 for(const [name,body] of Object.entries({home,pj,po,pr,pg,map}))for(const secret of ['priceFromKzt','categoryMarkupPercent','manualPriceKzt','retail-settings','pricing-settings','priceTiers','"KZT":22000','22 000 ₸','"KZT":10000','10 000 ₸'])assert(!body.includes(secret),name+' leaks '+secret);
 assert(!home.includes('promo-strip')&&!home.includes('Казахстан и Россия')&&!home.includes('promoBox')&&!home.includes('нашивк'),'no top strip and no "Казахстан и Россия" without a promo (owner, 12.12.2026); old name-patch promo gone');
 // Catalog page and category addresses (13.12.2026): tiles link to /catalog/<id>; a category page has its own title,
 // canonical and h1 and opens with the filter chosen; an unknown id is a 404; the sitemap lists them.
 {const cat=await (await fetch(origin+'/catalog')).text();assert(cat.includes('<h1>Каталог</h1>')&&cat.includes('class="cat-tile"'),'catalog page');
  const links=[...cat.matchAll(/class="cat-tile" href="\/catalog\/([a-z0-9-]+)"/g)].map(m=>m[1]);assert(links.length>3,'subcategory tiles');
  const one=await fetch(origin+'/catalog/'+links[0]);const body=await one.text();assert.equal(one.status,200);
  assert(body.includes('<link rel="canonical" href="https://luckysport.kz/catalog/'+links[0]+'">')||body.includes('/catalog/'+links[0]+'">'),'own canonical');
  assert(/<h1>[^<]+<\/h1>/.test(body)&&body.includes('data-init-sport="')&&!body.includes('class="hero"'),'category page: h1, filter chosen, no hero');
  {const cardsHere=(body.match(/class="product-card"/g)||[]).length,cardsAll=((await get('/')).body.match(/class="product-card"/g)||[]).length;assert(cardsHere>0&&cardsHere<cardsAll&&body.includes('data-scoped="'),'category page holds only its own products: '+cardsHere+' of '+cardsAll);
   assert(body.includes('"@type":"BreadcrumbList"')&&body.includes('"@type":"ItemList"'),'category structured data');}
  assert.equal((await fetch(origin+'/catalog/no-such-cat')).status,404,'unknown category 404');
  const map=await (await fetch(origin+'/sitemap.xml')).text();assert(map.includes('/catalog</loc>')&&map.includes('/catalog/'+links[0]+'</loc>'),'sitemap lists catalog pages');}
 // Retail statistics (13.12.2026): own endpoint, own private file; the wholesale file is untouched; bad events refused.
 {const send=(body,extra={})=>fetch(origin+'/traffic.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'LuckyTraffic','Origin':origin,...extra},body:JSON.stringify(body)});
  const optFile=path.join(priv,'traffic-state.json'),optBefore=fs.existsSync(optFile)?fs.readFileSync(optFile,'utf8'):null;
  assert.equal((await send({event:'product_view',id:judo.id,session:'12345678-1234-1234-1234-123456789012',source:'instagram',device:'mobile'})).status,204,'retail event stored');
  assert.equal((await send({event:'search',session:'12345678-1234-1234-1234-123456789012'})).status,400,'unknown event refused');
  assert.equal((await send({event:'page_view',session:'12345678-1234-1234-1234-123456789012'},{'Origin':'https://evil.example'})).status,403,'other sites refused');
  const stats=JSON.parse(fs.readFileSync(path.join(priv,'traffic-retail-state.json'),'utf8'));const day=Object.values(stats.days)[0];
  assert.equal(day.products[judo.id],1,'product view in the retail file');assert(!JSON.stringify(stats).includes('12345678-1234'),'no raw visitor id');
  assert.equal(fs.existsSync(optFile)?fs.readFileSync(optFile,'utf8'):null,optBefore,'wholesale statistics untouched');}
 assert(home.includes('id="filterPanel"')&&home.includes('class="fp-subs"')&&home.includes('id="brandList"')&&home.includes('id="sizeList"')&&home.includes('id="filterOpen"')&&/data-brand="[^"]+" data-sizes="/.test(home),'filter panel: categories with subcategories, brand and size, phone button');
 for(const t of ['Алматы','1 день','7–10 дней','около 2 недель','Kaspi Pay','Рассрочка Kaspi','30 дней'])assert(home.includes(t)||(await get('/delivery.php')).body.includes(t),'terms: '+t);
 assert(!(await get('/delivery.php')).body.includes('бесплатн'),'no free-delivery threshold');
 assert(map.includes('/product/'+judo.id)&&home.includes('opt.luckysport.kz'),'sitemap and wholesale link');
 // Telegram request from the cart: server prices, not the browser's.
 let r=await post(order());assert.equal(r.status,200,await r.text());assert.equal(deliveries.length,1);const text=deliveries[0].text;
 for(const v of ['РОЗНИЦА','ТЕСТ розница','Telegram @lucky_test','2 шт., размер 160',kzt(70400),'utm_source: instagram'])assert(text.includes(v),'telegram: '+v);assert(!text.includes(' 1 ₸'),'client price ignored');
 r=await post(order({requestId:crypto.randomUUID(),contact:'+7 (700) 000-00-01'}));assert.equal(r.status,200);assert(deliveries[1].text.includes('Контакт: +77000000001'));
 for(const bad of [{contact:'нет'},{consent:false},{items:[{id:'wb-0',qty:1}]},{items:[{id:judo.id,qty:0}]}]){r=await post(order({requestId:crypto.randomUUID(),...bad}));assert.equal(r.status,400,JSON.stringify(bad));}
 assert.equal((await post(order({requestId:crypto.randomUUID()}),{'Origin':'https://evil.example'})).status,403);
 assert.equal((await post(order({requestId:crypto.randomUUID(),website:'spam'}))).status,200);assert.equal(deliveries.length,2,'honeypot');
 // Promo codes (private settings): any letter case, spaces, Cyrillic spelling; discount or (IJF kimono) belt.
 const codes=[{code:'TIKTOK10',aliases:['ТИКТОК10']},{code:'INSTA10',aliases:['ИНСТА10']},{code:'THREADS10',aliases:['ТРЕДС10']}];
 retail({promoCodes:{until:'2099-01-07T23:59:59+05:00',discountPercent:10,beltGift:true,codes}});
 const promoHome=(await get('/')).body;assert(promoHome.includes('promoBox')&&promoHome.includes('Новогодняя акция'),'promo field shown');for(const c of codes)assert(!promoHome.includes(c.code)&&!promoHome.includes(c.aliases[0]),'codes not in the page');
 const check=(code,headers={})=>fetch(origin+'/promo.php',{method:'POST',headers:{'Content-Type':'application/json','Origin':origin,'X-Requested-With':'LuckyRetail',...headers},body:JSON.stringify({code})});
 for(const [typed,code] of [['threads10','THREADS10'],['ТРЕДС10','THREADS10'],['тредс 10','THREADS10'],['Insta10','INSTA10'],['инста10','INSTA10'],['ТикТок10','TIKTOK10']]){const x=await check(typed);const d=await x.json();assert.equal(x.status,200,typed);assert.deepEqual([d.code,d.percent,d.belt],[code,10,true],typed);}
 assert.equal((await check('WINTER50')).status,400);assert.equal((await check('insta10',{'Origin':'https://evil.example'})).status,403);
 r=await post(order({requestId:crypto.randomUUID(),promo:{code:'инста10',option:'discount'}}));assert.equal(r.status,200,await r.text());
 let t=deliveries.at(-1).text;for(const v of ['Сумма: '+kzt(70400),'Промокод INSTA10 — скидка 10%: −'+kzt(7040),'Итого со скидкой: '+kzt(63360)])assert(t.includes(v),'discount: '+v+'\n'+t);
 r=await post(order({requestId:crypto.randomUUID(),promo:{code:'tiktok10',option:'belt'}}));assert.equal(r.status,200);t=deliveries.at(-1).text;assert(t.includes('Промокод TIKTOK10 — пояс в подарок')&&t.includes('Итого: '+kzt(70400)),'belt');
 r=await post(order({requestId:crypto.randomUUID(),items:[{id:'warehouse-retail-gloves',qty:1}],promo:{code:'THREADS10',option:'belt'}}));assert.equal(r.status,400,'belt only with IJF kimono');
 r=await post(order({requestId:crypto.randomUUID(),promo:{code:'NOPE10',option:'discount'}}));assert.equal(r.status,400,'unknown code refused');
 // After the end date the field disappears and codes stop working.
 retail({promoCodes:{until:'2020-01-07T23:59:59+05:00',discountPercent:10,beltGift:true,codes}});
 assert(!(await get('/')).body.includes('promoBox'));assert.equal((await check('INSTA10')).status,400);r=await post(order({requestId:crypto.randomUUID(),promo:{code:'INSTA10',option:'discount'}}));assert.equal(r.status,400,'expired');
 // Coach codes (private settings): the same field, −5 %, never combined with a promo code; names stay off the page.
 const coachCodes={discountPercent:5,codes:[{code:'IVANOV',name:'Иван Тестов',club:'Клуб Тест',city:'Алматы',active:true},{code:'ПЕТРОВ',name:'Пётр Тестов',club:'',city:'',active:false}]};
 retail({promoCodes:{until:'2099-01-07T23:59:59+05:00',discountPercent:10,beltGift:true,codes},coachCodes});
 const both=(await get('/')).body;assert(both.includes('promoBox')&&both.includes('Промокод или код тренера'),'one field for both');for(const v of ['IVANOV','ПЕТРОВ','Иван Тестов','Клуб Тест'])assert(!both.includes(v),'coach data not in the page: '+v);
 let x=await check(' ivanov ');let d=await x.json();assert.equal(x.status,200);assert.deepEqual([d.kind,d.code,d.percent,d.belt],['coach','IVANOV',5,false]);assert(!JSON.stringify(d).includes('Тестов'),'no coach name in the answer');
 assert.equal((await check('петров')).status,400,'switched-off coach code');x=await check('insta10');assert.equal((await x.json()).kind,'promo');
 r=await post(order({requestId:crypto.randomUUID(),promo:{code:'Ivanov',option:'coach'}}));assert.equal(r.status,200,await r.text());t=deliveries.at(-1).text;
 for(const v of ['Сумма: '+kzt(70400),'Код тренера: IVANOV — скидка 5%: −'+kzt(3520),'Тренер: Иван Тестов, Клуб Тест, Алматы','Итого со скидкой: '+kzt(66880)])assert(t.includes(v),'coach order: '+v+'\n'+t);assert(!t.includes('Промокод'),'one code per order');
 for(const bad of [{code:'IVANOV',option:'discount'},{code:'INSTA10',option:'coach'},{code:'ПЕТРОВ',option:'coach'}]){r=await post(order({requestId:crypto.randomUUID(),promo:bad}));assert.equal(r.status,400,JSON.stringify(bad));}
 // After the promo end date coach codes still work and the field is labelled for them.
 retail({promoCodes:{until:'2020-01-07T23:59:59+05:00',discountPercent:10,beltGift:true,codes},coachCodes});
 const coachOnly=(await get('/')).body;assert(coachOnly.includes('promoBox')&&coachOnly.includes('>Код тренера<'),'coach field after the promo');assert.equal((await check('IVANOV')).status,200);assert.equal((await check('INSTA10')).status,400);
 const cp_=(await get('/coaches')).body;for(const v of ['Тренеры-партнёры Lucky Sport получают вознаграждение за рекомендации','−5%','10%','1-го и 16-го','Wildberries, Ozon и Kaspi','купонных сайтах','Собираете заказ на клуб от 5 шт.?','https://opt.luckysport.kz'])assert(cp_.includes(v),'coach page: '+v);assert(!cp_.includes('IVANOV')&&!cp_.includes('Тестов'),'no coach data on the page');
 retail();
 assert(!(await get('/')).body.includes('promoBox'),'no field without promo or coach codes');
 // Size charts: on a judo kimono card (its sizes highlighted), the guide page and the printable PDF.
 assert(pj.includes('data-size-picker')&&pj.includes('id="helpPanel"')&&home.includes('id="helpButton"'),'size picker and help');assert(pj.includes('Рост → размер')&&pj.includes('150–155')&&pj.includes('size-has')&&pj.includes('/media/measure-height.pdf')&&pj.includes('https://wa.me/?text='),'size chart on the judo card');
 assert(!pg.includes('Рост → размер'),'no kimono chart on gloves');
 {const f=await get('/faq');assert.equal(f.status,200);for(const v of ['"@type":"FAQPage"','Как выбрать размер кимоно?','3–5%','Алматы — 1 день','Kaspi Pay','30 дней','−5%','href="/faq"','Пояс входит в комплект?','/catalog/judo-belts','Ребёнок крупнее или худее'])assert(f.body.includes(v),'retail FAQ: '+v);}
 const sz=(await get('/sizes')).body;for(const v of ['Кимоно для дзюдо','Кимоно для BJJ','Кимоно для карате','200–205','A1L','стройное телосложение','95–110','83,5','320','садиться после первых стирок на 3–5%'])assert(sz.includes(v),'sizes page: '+v);
 const pdf=await fetch(origin+'/media/measure-height.pdf');assert.equal(pdf.status,200);assert((await pdf.arrayBuffer()).byteLength>20000,'size PDF');
 assert(map.includes('/sizes')&&map.includes('/faq')&&map.includes('/coaches'),'sitemap lists the new pages');
 // Links page: buttons from the config, UTM carried to our sites only, promo button until its date.
 const lp=(await get('/link?utm_source=instagram')).body;
 assert(lp.includes('href="https://luckysport.kz?utm_source=instagram&amp;utm_medium=link"')&&lp.includes('href="https://opt.luckysport.kz?utm_source=instagram&amp;utm_medium=link"'),'utm to our sites');
 assert(lp.includes('href="https://wa.me/77066282203"')&&lp.includes('https://www.wildberries.ru/seller/1270260"')&&lp.includes('https://www.threads.com/@luckysportkz"'),'other links unchanged');
 assert.equal(lp.includes('Новогодняя акция'),Date.now()<=Date.parse('2027-01-07T23:59:59+05:00'),'promo button until 7 January');
 assert.equal((lp.match(/data-goal="link_/g)||[]).length,lp.includes('Новогодняя')?11:10,'goal per button');
 // Owner page in the cabinet: manual price raised to the club price is listed.
 const report=cp.execFileSync(php,['-r',`$_SERVER['REMOTE_USER']='meiram';$_SERVER['DOCUMENT_ROOT']=${JSON.stringify(opt)};chdir(${JSON.stringify(path.join(opt,'warehouse'))});require 'retail-prices.php';`]).toString();
 assert(report.includes(other.id)&&report.includes('поднята до клубной')&&report.includes('прочитан'),'cabinet report');
 assert(cp.execFileSync(php,['-r',`$_SERVER['REMOTE_USER']='manager';$_SERVER['DOCUMENT_ROOT']=${JSON.stringify(opt)};chdir(${JSON.stringify(path.join(opt,'warehouse'))});require 'retail-prices.php';`]).toString().includes('только владельцу'),'owner only');
 // Switches: promo off and "in stock" hidden; missing or broken file hides prices (never the base).
 retail({promo:false,availability:{showInStock:false,onOrder:[]}});const off=(await get('/product/'+judo.id)).body;assert(!off.includes('Новогодняя акция')&&!off.includes('badge-stock'),'switches');
 fs.unlinkSync(path.join(priv,'retail-settings.json'));const missing=(await get('/product/'+judo.id)).body;assert(missing.includes('Цена по запросу')&&!missing.includes('35 200')&&!missing.includes('22 000'),'missing file');
 retail();fs.chmodSync(path.join(priv,'retail-settings.json'),0o644);const broken=(await get('/product/'+judo.id)).body;assert(broken.includes('Цена по запросу')&&!broken.includes('22 000'),'broken file');retail();
 console.log('PASS retail end to end: category markup, manual price floored to club, availability and promo switches, no base or percentages in pages, server-priced Telegram order, cabinet report, coach codes, coach program page, size charts and PDF, hidden prices without settings.');
 // The node checks above used up the 5-leads-per-10-minutes limit of this IP; the browser check starts afresh.
 fs.rmSync(path.join(priv,'leads-state.json'),{force:true});
 if(process.env.RUN_BROWSER_TESTS==='1'){
  const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');const browser=await chromium.launch({headless:true,executablePath:process.env.CHROME_PATH});
  try{const ctx=await browser.newContext({viewport:{width:360,height:800}});await ctx.route(/^https:\/\//,r=>r.abort());const page=await ctx.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
   await page.goto(origin+'/?utm_source=vk&utm_campaign=test');assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll');
   {let views=0;for(let i=0;i<30&&!views;i++){await page.waitForTimeout(100);const st=JSON.parse(fs.readFileSync(path.join(priv,'traffic-retail-state.json'),'utf8'));views=Object.values(st.days).reduce((n,d)=>n+(d.events.page_view||0),0);}assert(views>=1,'the page sends its own page view');
    const st=JSON.parse(fs.readFileSync(path.join(priv,'traffic-retail-state.json'),'utf8'));assert(Object.values(st.days).some(d=>Object.values(d.sessions).some(x=>x.source==='vk'&&x.campaign==='test')),'UTM source and campaign recorded');}
   // Filters: a sport shows its subcategory row; a subcategory, a brand and a size narrow the list; reset brings all back.
   // Phone (360px): the "Фильтры" button opens the full-screen sheet; sport → subcategory → brand → size narrow the list;
   // "Показать N товаров" closes it; tags above the grid remove a filter; "Сбросить всё" brings everything back.
   {const before=await page.locator('#resultCount').textContent();assert(await page.locator('#filterPanel').isHidden(),'sheet closed at start');
    await page.locator('#filterOpen').click();await page.locator('#filterClose').waitFor({state:'visible'});
    const sport=await page.evaluate(()=>document.querySelector('.fp-subs').dataset.parent);
    await page.locator(`.fp-cat[data-filter="${sport}"]`).click();assert(await page.locator(`.fp-subs[data-parent="${sport}"]`).isVisible(),'subcategories open');assert.equal(await page.locator('.fp-subs:visible').count(),1,'only the chosen sport opens');
    const sub=page.locator(`.fp-subs[data-parent="${sport}"] .fp-sub`).first();const ids=(await sub.getAttribute('data-sub')).split(' ');await sub.click();
    const vis=()=>page.$$eval('#grid > .product-card',cs=>cs.filter(c=>!c.hidden).map(c=>({cats:c.dataset.cats.split(' '),brand:c.dataset.brand,sizes:c.dataset.sizes.split('|')})));
    let cards=await vis();assert(cards.length>0&&cards.every(c=>c.cats.some(x=>ids.includes(x))),'subcategory filter');
    const brands=await page.$$eval('#brandList input',o=>o.map(x=>x.value));if(brands.length>1){await page.locator('#brandList input').nth(0).check();await page.locator('#brandList input').nth(1).check();cards=await vis();assert(cards.length>0&&cards.every(c=>c.brand===brands[0]||c.brand===brands[1]),'two brands at once');}
    if(await page.locator('#sizeList .fp-size').count()){const v=await page.locator('#sizeList .fp-size').first().textContent();await page.locator('#sizeList .fp-size').first().click();cards=await vis();assert(cards.length>0&&cards.every(c=>c.sizes.includes(v)),'size filter');}
    const shown=await page.locator('#filterApply').textContent();assert(/^Показать \d+ товар/.test(shown),shown);await page.locator('#filterApply').click();await page.locator('#filterPanel').waitFor({state:'hidden'});
    assert.equal(shown.replace('Показать ',''),await page.locator('#resultCount').textContent(),'sheet button shows the same count');
    assert(await page.locator('#filterBadge').isVisible(),'badge with the number of filters');assert(await page.locator('#activeFilters .tag').count()>=2,'active filter tags');
    assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll with filters');if(process.env.SHOT_DIR)await page.screenshot({path:path.join(process.env.SHOT_DIR,'retail-filters-phone.png')});
    await page.locator('#filterOpen').click();await page.locator('#filterClose').waitFor({state:'visible'});await page.waitForTimeout(400);if(process.env.SHOT_DIR)await page.screenshot({path:path.join(process.env.SHOT_DIR,'retail-filters-sheet.png')});await page.keyboard.press('Escape');await page.locator('#filterPanel').waitFor({state:'hidden'});
    await page.locator('#activeFilters .tag-reset').click();assert.equal(await page.locator('#resultCount').textContent(),before,'reset shows everything again');assert(await page.locator('#activeFilters').isHidden(),'no tags after reset');}
   // Computer (1280px): the panel is a left column, no button; a quick check that a category click filters in place.
   {const desk=await ctx.newPage();await desk.setViewportSize({width:1280,height:900});await desk.goto(origin+'/');assert(await desk.locator('#filterPanel').isVisible()&&await desk.locator('#filterOpen').isHidden(),'left column on a computer');
    const sport=await desk.evaluate(()=>document.querySelector('.fp-subs').dataset.parent);await desk.locator(`.fp-cat[data-filter="${sport}"]`).click();
    assert(await desk.$$eval('#grid > .product-card',(cs,s)=>cs.filter(c=>!c.hidden).every(c=>c.dataset.cats.split(' ').includes(s)),sport),'desktop category filter');
    if(process.env.SHOT_DIR)await desk.screenshot({path:path.join(process.env.SHOT_DIR,'retail-filters-desktop.png')});
    assert.equal(new URL(desk.url()).pathname,'/catalog/'+sport,'choosing a sport gives it an address');
    await desk.goto(origin+'/catalog');if(process.env.SHOT_DIR)await desk.screenshot({path:path.join(process.env.SHOT_DIR,'retail-catalog-desktop.png')});
    const tile=desk.locator('.cat-tile').first();const href=await tile.getAttribute('href');await tile.click();await desk.waitForURL('**'+href);
    const key=href.split('/').pop();const ids=await desk.evaluate(k=>{const b=document.querySelector(`.fp-sub[data-key="${k}"]`);return b&&b.getAttribute('aria-pressed')==='true'?b.dataset.sub.split(' '):null;},key);
    assert(ids,'subcategory chosen on its page');assert(await desk.$$eval('#grid > .product-card',(cs,ids)=>{const v=cs.filter(c=>!c.hidden);return v.length>0&&v.every(c=>c.dataset.cats.split(' ').some(x=>ids.includes(x)));},ids),'only that subcategory shown');
    {const other=await desk.evaluate(k=>[...document.querySelectorAll('.fp-cat[data-filter]')].map(b=>b.dataset.filter).find(f=>f&&f!==document.getElementById('grid').dataset.initSport),key);
     if(other){await Promise.all([desk.waitForURL('**/catalog/'+other),desk.locator(`.fp-cat[data-filter="${other}"]`).click()]);assert(await desk.$$eval('#grid > .product-card',(cs,o)=>cs.length>0&&cs.every(c=>c.dataset.cats.split(' ').includes(o)),other),'another sport opens its own page');}}
    await desk.close();}
   {await page.goto(origin+'/catalog');assert(await page.locator('.header-catalog').isVisible(),'catalog button in the phone header');assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'catalog page fits the phone');if(process.env.SHOT_DIR)await page.screenshot({path:path.join(process.env.SHOT_DIR,'retail-catalog-phone.png')});await page.goBack();}
   await page.locator(`[data-add="${judo.id}"]`).first().click();await page.locator('#toastOpen').click();await page.locator('#cartDialog').waitFor({state:'visible'});
   await page.locator('.cart-line select').first().selectOption('160');await page.locator('.cart-line .qty button').nth(1).click();
   const wa=decodeURIComponent((await page.locator('#whatsappOrder').getAttribute('href')).split('text=')[1]).replace(/[\u00a0\u202f]/g,' ');
   for(const v of [judo.title,'2 шт., размер 160',kzt(70400),'Итого: '+kzt(70400),'Источник: vk / test'])assert(wa.includes(v),'whatsapp: '+v);
   assert((await page.locator('#whatsappOrder').getAttribute('href')).startsWith('https://wa.me/77066282203?text='));
   await page.locator('.no-whatsapp summary').click();await page.locator('[name=contact]').fill('@browser_test');await page.locator('[name=consent]').check();await page.locator('#retailLeadForm button[type=submit]').click();
   await page.waitForSelector('.lead-status.success',{timeout:8000}).catch(async e=>{throw Error('lead status: '+await page.locator('.lead-status').textContent());});assert(deliveries.at(-1).text.includes('Telegram @browser_test'));assert.equal(await page.locator('#cartCount').textContent(),'0');
   await page.goto(origin+'/product/'+judo.id);await page.locator('[data-size="150"]').click();const buy=page.locator('#buyWhatsapp');await buy.evaluate(a=>a.addEventListener('click',e=>e.preventDefault()));await buy.click();
   assert(decodeURIComponent((await buy.getAttribute('href')).split('text=')[1]).includes('размер 150'));assert.deepEqual(errors,[]);
   // Coach code in the cart: the WhatsApp text carries «Код тренера: …» and the discounted total.
   retail({coachCodes});await page.goto(origin+'/');await page.locator(`[data-add="${judo.id}"]`).first().click();await page.locator('#toastOpen').click();await page.locator('#cartDialog').waitFor({state:'visible'});
   await page.locator('#promoCode').fill('ivanov');await page.locator('#promoForm button').click();await page.waitForSelector('.promo-applied');
   const wc=decodeURIComponent((await page.locator('#whatsappOrder').getAttribute('href')).split('text=')[1]).replace(/[\u00a0\u202f]/g,' ');
   for(const v of ['Код тренера: IVANOV — скидка 5%: −'+kzt(1760),'Итого со скидкой: '+kzt(33440)])assert(wc.includes(v),'coach whatsapp: '+v+'\n'+wc);assert(!wc.includes('Иван'),'no coach name in the text');
   assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll with the code');if(process.env.SHOT_DIR)await page.screenshot({path:path.join(process.env.SHOT_DIR,'retail-cart-coach.png')});
   await page.goto(origin+'/product/'+judo.id+'#sizes');// (Blocked WB photos widen the gallery in this test; the chart itself must fit its column and scroll inside.)
   assert(await page.evaluate(()=>{const w=document.querySelector('#sizes .size-table-wrap'),b=document.querySelector('.product-buy');return w&&w.getBoundingClientRect().right<=b.getBoundingClientRect().right+1&&getComputedStyle(w).overflowX==='auto';}),'size chart fits its column');if(process.env.SHOT_DIR)await page.locator('#sizes').screenshot({path:path.join(process.env.SHOT_DIR,'retail-size-card.png')});
   // Size picker on the card: 152 cm → 150, "choose" presses the size chip; a weight above the range adds a note.
   {const box=page.locator('#sizes [data-size-picker]');await box.locator('[data-sp=height]').fill('152');const res=box.locator('.sp-result');await res.waitFor({state:'visible'});
    assert((await res.textContent()).includes('Ваш размер: 150'),'picker: 152 cm → 150');await res.locator('[data-sp-choose]').click();
    assert.equal(await page.locator('[data-option=size] [data-size="150"]').getAttribute('aria-pressed'),'true','picker chose the size chip');
    await box.locator('[data-sp=weight]').fill('70');assert((await res.textContent()).includes('тесноват'),'picker: heavy weight note');}
   await page.goto(origin+'/sizes');assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll on /sizes');
   {const box=page.locator('#judo [data-size-picker]'),res=box.locator('.sp-result'),h=box.locator('[data-sp=height]');
    await h.fill('135');const t=await res.textContent();assert(t.includes('Ваш размер: 135')&&t.includes('на границе'),'picker: border → larger size\n'+t);
    await h.fill('120');assert((await res.textContent()).includes('меньше самого маленького'),'picker: below the chart');
    await h.fill('');assert(await res.isHidden(),'picker: empty height hides the answer');
    const bjj=page.locator('#bjj [data-size-picker]');await bjj.locator('[data-sp=height]').fill('166');await bjj.locator('[data-sp=weight]').fill('60');
    const tb=await bjj.locator('.sp-result').textContent();assert(tb.includes('Ваш размер: A1')&&tb.includes('A1L'),'picker: BJJ variant offered\n'+tb);}
   // "Помощь": opens, shows delivery rows and WhatsApp, closes on Escape.
   {await page.locator('#helpButton').click();const panel=page.locator('#helpPanel');assert(await panel.isVisible(),'help opens');
    await panel.locator('summary',{hasText:'Доставка'}).click();assert(await panel.getByText('Алматы').isVisible(),'help: delivery rows');
    assert((await panel.locator('.button-whatsapp').getAttribute('href')).startsWith('https://wa.me/77066282203?text='),'help: WhatsApp');
    assert(await page.evaluate(()=>{const r=document.getElementById('helpPanel').getBoundingClientRect();return r.left>=0&&r.right<=innerWidth;}),'help fits the phone');
    if(process.env.SHOT_DIR)await page.screenshot({path:path.join(process.env.SHOT_DIR,'retail-help-phone.png')});
    await page.keyboard.press('Escape');assert(await panel.isHidden(),'help closes on Escape');}
   await page.goto(origin+'/coaches');assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'no horizontal scroll on /coaches');if(process.env.SHOT_DIR)await page.screenshot({path:path.join(process.env.SHOT_DIR,'retail-coaches.png'),fullPage:true});
   assert.deepEqual(errors,[]);
   console.log('PASS retail browser 360px: add to cart, optional size, WhatsApp text with total and UTM, no-WhatsApp form, product page buy link, coach code in the WhatsApp text, size chart and info pages without horizontal scroll.');
  }finally{await browser.close();}}
}finally{server.kill();telegram.close();fs.rmSync(work,{recursive:true,force:true});}
})().catch(e=>{console.error(e);process.exitCode=1;try{telegram.close();}catch{}});
