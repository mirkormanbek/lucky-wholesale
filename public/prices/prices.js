// Owner's price page. Edits a draft of the price settings in the browser; the server previews and saves it.
'use strict';
(function(){
const app=document.getElementById('app'),bar=document.getElementById('bar'),barText=document.getElementById('barText'),dlg=document.getElementById('preview'),dlgBody=document.getElementById('previewBody');
let S=null,orig=null,draft=null,tab='cats',kind='save',query='',filter='all',catFilter='',catQuery='',source='all',history=null,note='',dupMore=30;
const clone=o=>JSON.parse(JSON.stringify(o));
const SITES={opt:'на опте',retail:'в рознице'};
// Server form ↔ draft: id lists become {id:true} maps in the browser and lists again on the way back.
function norm(f){
 for(const side of ['opt','retail'])for(const k of ['categories','products'])if(Array.isArray(f[side][k]))f[side][k]={};
 if(Array.isArray(f.opt.tiers))f.opt.tiers={};
 const v=f.visibility||{},hidden={opt:{},retail:{}},seen={};
 for(const s of Object.keys(hidden))for(const id of (v.hidden&&v.hidden[s])||[])hidden[s][id]=true;
 for(const id of v.seenNew||[])seen[id]=true;
 f.visibility={hidden,duplicates:v.duplicates&&!Array.isArray(v.duplicates)?v.duplicates:{},seenNew:seen};return f;
}
function wire(f){const o=clone(f),v=o.visibility;o.visibility={hidden:{opt:Object.keys(v.hidden.opt).sort(),retail:Object.keys(v.hidden.retail).sort()},duplicates:v.duplicates,seenNew:Object.keys(v.seenNew).sort()};return o;}
const shown=(id,site,f)=>!(f||draft).visibility.hidden[site][id];
function setShown(id,site,on){if(on)delete draft.visibility.hidden[site][id];else draft.visibility.hidden[site][id]=true;}
const isNew=p=>p.isNew&&!draft.visibility.seenNew[p.id];
const h=(tag,attrs,...kids)=>{const e=document.createElement(tag);for(const [k,v] of Object.entries(attrs||{})){if(v===null||v===undefined||v===false)continue;if(k==='class')e.className=v;else if(k.startsWith('on'))e.addEventListener(k.slice(2),v);else if(k==='text')e.textContent=v;else e.setAttribute(k,v===true?'':v);}for(const k of kids.flat())if(k!==null&&k!==undefined&&k!==false)e.append(k instanceof Node?k:String(k));return e;};
const money=v=>v===null||v===undefined?'нет цены':Math.round(v).toLocaleString('ru-RU').replace(/ | /g,' ')+' ₸';
const pct=v=>v===null||v===undefined?'—':String(v).replace('.',',')+'%';
const round100=v=>Math.round(v/100)*100;
async function api(action,body){
 const opt=body===undefined?{}:{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'LuckyPrices'},body:JSON.stringify(body)};
 const r=await fetch('api.php?action='+action,{credentials:'same-origin',cache:'no-store',...opt});let data={};try{data=await r.json();}catch(e){data={error:'Сервер не ответил. Попробуйте ещё раз.'};}
 if(!r.ok){const err=new Error(data.error||'Ошибка');err.data=data;err.status=r.status;throw err;}return data;
}
const byId={},catById={},children={};
function index(){
 for(const k of Object.keys(byId))delete byId[k];for(const k of Object.keys(catById))delete catById[k];for(const k of Object.keys(children))delete children[k];
 for(const p of S.products){if(Array.isArray(p.tiers))p.tiers={};byId[p.id]=p;}for(const c of S.categories){catById[c.id]=c;(children[c.parentId||'']=children[c.parentId||'']||[]).push(c);}
 for(const list of Object.values(children))list.sort((a,b)=>a.sort-b.sort||a.name.localeCompare(b.name,'ru'));
}
// Effective category markup for a side, walking up the parents; then "default".
function catMarkup(side,ids){for(let id of ids){const seen={};while(id&&!seen[id]){seen[id]=1;const v=draft[side].categories[id];if(v!==undefined&&v!==null)return {v,from:catById[id]?catById[id].name:id};id=catById[id]?catById[id].parentId:null;}}return draft[side].default!==null&&draft[side].default!==undefined?{v:draft[side].default,from:'по умолчанию'}:null;}
// Live estimates from the draft — the same rules as the server (club-pricing.php, retail-pricing.php):
// opt = exact price, or base × (1 + markup), to 100 ₸; tiers from it; no markup at all → the base, without tiers.
// Retail = exact price, or base × (1 + markup), to 100 ₸; never below the club price (then the club price is shown).
function calc(side,p){
 const own=draft[side].products[p.id];let v=null,priced=false;
 if(own&&own.price!==undefined){v=own.price;priced=true;}
 else{const m=own&&own.markup!==undefined?own.markup:(catMarkup(side,p.cats)||{}).v;if(p.base!==null&&m!==undefined&&m!==null){v=round100(p.base*(1+m/100));priced=true;}else if(side==='opt'&&p.base!==null&&m===undefined)v=p.base;}
 return {v,priced};
}
function optNow(p){
 const {v,priced}=calc('opt',p);if(v===null)return {kzt:null,tiers:[]};
 const tiers=priced?Object.keys(draft.opt.tiers).map(Number).sort((a,b)=>a-b).filter(k=>draft.opt.tiers[k]!==null&&draft.opt.tiers[k]!==undefined).map(k=>({min:k,kzt:round100(v*(1-draft.opt.tiers[k]/100))})):[];
 return {kzt:v,tiers};
}
function retailNow(p,club){const own=calc('retail',p).v;if(own===null)return {kzt:null,own:null,floored:false};return club!==null&&own<club?{kzt:club,own,floored:true}:{kzt:own,own,floored:false};}
const rubOpt=k=>k===null||!S.rates||!S.rates.RUB?null:Math.round(k*(1+(S.surcharge||0)/100)/S.rates.RUB/10)*10;
const rubRetail=k=>k===null||!S.rates||!S.rates.RUB?null:Math.round(k/S.rates.RUB/10)*10;
// Discount from the order sum (site-config.php, page /wholesale): % off the retail price, never below the base price.
const stepPrice=(retail,base,pct)=>{if(retail===null||retail===undefined)return null;let k=Math.round(retail*(1-pct/100)/100)*100;if(base!==null&&base!==undefined&&base>0)k=Math.max(k,Math.ceil(base/100)*100);return k;};
const stepsOf=(retail,base)=>(S.orderDiscounts||[]).map(s=>({pct:s.percent,from:s.fromRub,kzt:stepPrice(retail,base,s.percent),floor:base>0&&retail!==null&&Math.round(retail*(1-s.percent/100)/100)*100<Math.ceil(base/100)*100}));
const stepsText=(retail,base)=>stepsOf(retail,base).map(x=>'от '+Math.round(x.from/1000)+' тыс ₽ −'+x.pct+'%: '+money(x.kzt)+(x.floor?' (= база)':'')).join(' · ');
const rub=v=>v===null?'':Math.round(v).toLocaleString('ru-RU').replace(/ | /g,' ')+' ₽';
const num0=v=>Math.round(v).toLocaleString('ru-RU').replace(/ | /g,' ');
// "было → станет" in one line; the changed part is marked for colour.
function wasNow(label,was,now,fmt){fmt=fmt||money;const same=JSON.stringify(was)===JSON.stringify(now);return h('span',{class:same?'':'chg'},label?label+' ':'',same?fmt(now):[fmt(was),' → ',h('b',{},fmt(now))]);}
const range=list=>{const v=list.filter(x=>x!==null);if(!v.length)return null;const a=Math.min(...v),b=Math.max(...v);return a===b?[a]:[a,b];};
const rangeText=(r,sign)=>r===null?'нет цены':r.length===1?num0(r[0])+' '+sign:'от '+num0(r[0])+' до '+num0(r[1])+' '+sign;
const tiersText=(kzt,t)=>kzt===null?'нет цены':'от '+S.minimumQuantity+' шт. '+money(kzt)+t.map(x=>' / от '+x.min+' — '+money(x.kzt)).join('');
function changes(){
 let n=0;for(const side of ['opt','retail']){const a=orig[side],b=draft[side];if(a.default!==b.default)n++;
  for(const k of new Set([...Object.keys(a.categories),...Object.keys(b.categories)]))if(a.categories[k]!==b.categories[k])n++;
  for(const k of new Set([...Object.keys(a.products),...Object.keys(b.products)]))if(JSON.stringify(a.products[k]||null)!==JSON.stringify(b.products[k]||null))n++;
  if(side==='opt')for(const k of Object.keys(b.tiers))if(a.tiers[k]!==b.tiers[k])n++;}
 const va=orig.visibility,vb=draft.visibility,diff=(x,y)=>{let d=0;for(const k of new Set([...Object.keys(x),...Object.keys(y)]))if(JSON.stringify(x[k]||null)!==JSON.stringify(y[k]||null))d++;return d;};
 if(JSON.stringify(orig.promo||null)!==JSON.stringify(draft.promo||null))n++;
 if(JSON.stringify(orig.coaches||null)!==JSON.stringify(draft.coaches||null))n++;
 return n+diff(va.hidden.opt,vb.hidden.opt)+diff(va.hidden.retail,vb.hidden.retail)+diff(va.duplicates,vb.duplicates)+diff(va.seenNew,vb.seenNew);
}
function refreshBar(){const n=changes();bar.hidden=!n;barText.textContent=(kind==='rollback'?'Возврат версии · ':kind==='import'?'Из Excel · ':'')+'Изменений: '+n;document.body.classList.toggle('has-bar',!!n);}
const num=s=>{s=String(s).trim().replace(/\s/g,'').replace(',','.');if(s==='')return null;const v=Number(s);return Number.isFinite(v)?Math.round(v*100)/100:NaN;};
// Inputs update the draft and the hints around them in place (no full redraw: the phone keyboard stays open).
function pctInput(value,hint,onset,label,after){
 const i=h('input',{type:'number',step:'any',inputmode:'decimal',value:value===null||value===undefined?'':String(value),placeholder:hint,'aria-label':label});
 // Every key press recalculates the hints (input), not only on leaving the field; the page is not redrawn.
 const apply=()=>{const v=num(i.value);if(Number.isNaN(v)){i.classList.add('bad');return;}i.classList.remove('bad');onset(v);refreshBar();if(after)after();};
 i.addEventListener('input',apply);i.addEventListener('change',apply);return i;
}

function renderCats(){
 const box=h('section',{class:'panel'});
 box.append(h('p',{class:'muted',text:'Наценка к базовой цене, %. Число рядом с названием — сколько товаров; нажмите, чтобы открыть их и задать отдельным товарам свою наценку. Жирное число — задано для этой категории. Серое — наследуется от родительской категории (или «по умолчанию»); впишите число, чтобы задать своё, сотрите — чтобы снова наследовать.'}));
 const search=h('input',{type:'search',placeholder:'Найти категорию',value:catQuery,class:'search'});search.addEventListener('input',()=>{catQuery=search.value;draw();});box.append(search);
 const list=h('div',{class:'cats'});box.append(list);
 const counts={},members={};for(const p of S.products){const seen={};for(let id of p.cats.slice(0,1)){while(id&&!seen[id]){seen[id]=1;counts[id]=(counts[id]||0)+1;(members[id]=members[id]||[]).push(p);id=catById[id]?catById[id].parentId:null;}}}
 // Products the "default" markup applies to (no markup of their own and none from a category), per side.
 const byDefault=side=>S.products.filter(p=>!draft[side].products[p.id]&&(catMarkup(side,p.cats)||{}).from==='по умолчанию');
 const head=()=>h('div',{class:'cat head'},h('span',{},'Категория'),h('span',{},'Опт %'),h('span',{},'Розница %'));
 const row=(c,depth)=>{
  const cell=side=>{
   const i=pctInput(draft[side].categories[c.id],'',v=>{if(v===null)delete draft[side].categories[c.id];else draft[side].categories[c.id]=v;},(side==='opt'?'Опт ':'Розница ')+c.name,update);
   const hint=()=>{const own=draft[side].categories[c.id];const inh=c.parentId?catMarkup(side,[c.parentId]):(draft[side].default!=null?{v:draft[side].default}:null);i.placeholder=inh?String(inh.v):'—';i.classList.toggle('changed',(orig[side].categories[c.id]??null)!==(own??null));};
   hints.push(hint);hint();return i;};
  const open=h('button',{type:'button',class:'count',title:'Показать товары категории',text:String(counts[c.id]||0)});open.addEventListener('click',()=>{catFilter=c.id;query='';filter='all';tab='products';render();window.scrollTo(0,0);});
  const name=h('span',{class:'name'},depth?h('i',{class:'branch'},'└ '):'',c.name,' ',counts[c.id]?open:h('small',{},'0'));name.style.paddingLeft=(Math.max(0,depth-1)*16)+'px';
  const prev=h('div',{class:'catprev'});if(counts[c.id]){hints.push(()=>preview(prev,members[c.id],members[c.id]));}
  return h('div',{class:'cat'+(depth?'':' root')},name,cell('opt'),cell('retail'),prev);
 };
 let hints=[];const update=()=>hints.forEach(f=>f());
 function draw(){hints=[];list.replaceChildren(head());
  const def=side=>{const i=pctInput(draft[side].default,'—',v=>{draft[side].default=v;},'По умолчанию',update);hints.push(()=>i.classList.toggle('changed',(orig[side].default??null)!==(draft[side].default??null)));return i;};
  const dprev=h('div',{class:'catprev'});hints.push(()=>preview(dprev,byDefault('opt'),byDefault('retail')));
  list.append(h('div',{class:'cat root def'},h('span',{class:'name'},'По умолчанию',h('small',{},' все остальные')),def('opt'),def('retail'),dprev));
  const q=catQuery.trim().toLowerCase();
  const walk=(parent,depth)=>{for(const c of children[parent]||[]){if(!q||c.name.toLowerCase().includes(q)||c.id.includes(q))list.append(row(c,q?0:depth));walk(c.id,depth+1);}};walk('',0);update();
 }
 draw();return box;
}

// Example prices under a category row: wholesale and retail range of its products, and its best seller with the
// wholesale tiers, ≈ rubles and retail. "было → станет" while the draft differs from the saved prices.
function preview(box,optList,retList){
 box.replaceChildren();const all=[...new Set([...optList,...retList])];if(!all.length){box.append(h('span',{class:'muted'},'нет товаров'));return;}
 const o=new Map(),r=new Map();for(const p of all){const x=optNow(p);o.set(p.id,x);r.set(p.id,retailNow(p,x.kzt));}
 const lines=[];
 if(all.length>1){
  if(optList.length){const was=range(optList.map(p=>p.opt)),now=range(optList.map(p=>o.get(p.id).kzt)),rr=range(optList.map(p=>rubOpt(o.get(p.id).kzt)));lines.push(h('div',{},wasNow('Опт от '+S.minimumQuantity+' шт.:',was,now,x=>rangeText(x,'₸')),rr?' · ≈ '+rangeText(rr,'₽'):''));}
  if(retList.length){const was=range(retList.map(p=>p.retail)),now=range(retList.map(p=>r.get(p.id).kzt));lines.push(h('div',{},wasNow('Розница:',was,now,x=>rangeText(x,'₸'))));}
 }
 const top=all.slice().sort((a,b)=>(a.pop??1e9)-(b.pop??1e9)||a.title.localeCompare(b.title,'ru'))[0],to=o.get(top.id),tr=r.get(top.id);
 const title=top.title.length>48?top.title.slice(0,46)+'…':top.title;
 lines.push(h('div',{class:'top'},h('span',{class:'muted'},(all.length>1&&top.pop!==null?'Самый продаваемый — ':'')+title+': '),
  wasNow('опт',{k:top.opt,t:top.tiers},{k:to.kzt,t:Object.fromEntries(to.tiers.map(x=>[String(x.min),x.kzt]))},x=>tiersText(x.k,Object.entries(x.t).map(([m,k])=>({min:m,kzt:k})))),
  to.kzt!==null?' · ≈ '+rub(rubOpt(to.kzt)):'',' · ',wasNow('розница',top.retail,tr.kzt),tr.floored?h('span',{class:'warn'},' (ниже клубной — будет клубная)'):''));
 box.append(...lines);
}
function productEditor(p,side,refresh){
 const own=draft[side].products[p.id];const mode=own?(own.price!==undefined?'price':'markup'):'cat';
 const catOpt=h('option',{value:'cat'});
 const sel=h('select',{'aria-label':side==='opt'?'Опт':'Розница'},catOpt,h('option',{value:'markup',text:'своя наценка %'}),h('option',{value:'price',text:'точная цена ₸'}));sel.value=mode;
 const input=h('input',{type:'text',inputmode:'decimal',value:own?String(own.price!==undefined?own.price:own.markup):'','aria-label':(side==='opt'?'Опт':'Розница')+': значение'});
 const line=h('small',{}),box=h('div',{class:'edit'},h('b',{},side==='opt'?'Опт':'Розница'),h('div',{class:'row'},sel,input),line);
 const set=()=>{const m=sel.value;if(m==='cat')delete draft[side].products[p.id];else{const v=num(input.value);if(v===null||Number.isNaN(v)){input.classList.toggle('bad',v!==null);delete draft[side].products[p.id];}else{input.classList.remove('bad');draft[side].products[p.id]=m==='price'?{price:Math.round(v)}:{markup:v};}}refreshBar();refresh();};
 sel.addEventListener('change',()=>{if(sel.value==='cat')input.value='';set();if(sel.value!=='cat')input.focus();});input.addEventListener('input',set);input.addEventListener('change',set);
 const update=()=>{
  const cm=catMarkup(side,p.cats);catOpt.textContent='как у категории'+(cm?' ('+pct(cm.v)+')':'');
  input.hidden=sel.value==='cat';input.placeholder=sel.value==='price'?'например 25000':'например 45';
  const o=optNow(p),r=retailNow(p,o.kzt),low=side==='retail'&&r.floored;
  line.className=low?'warn':'muted';line.replaceChildren();
  if(side==='opt'){
   if(o.kzt===null)line.append('цены не будет («цена по запросу»)');
   else line.append('≈ ',wasNow('',{k:p.opt,t:p.tiers},{k:o.kzt,t:Object.fromEntries(o.tiers.map(x=>[String(x.min),x.kzt]))},x=>tiersText(x.k,Object.entries(x.t).map(([m,k])=>({min:m,kzt:k})))),' · ≈ ',rub(rubOpt(o.kzt)));
  }else{
   if(r.kzt===null)line.append('цены не будет («цена по запросу»)');
   else{line.append('≈ ',wasNow('',p.retail,r.kzt),' · ≈ ',rub(rubRetail(r.kzt)));if(low)line.append(h('br'),'своя '+money(r.own)+' — ниже клубной, на сайте будет клубная '+money(o.kzt));
    if((S.orderDiscounts||[]).length)line.append(h('br'),h('span',{class:'steps'},'Опт по сумме заказа: '+stepsText(r.kzt,p.base)));}
  }
  box.classList.toggle('changed',JSON.stringify(orig[side].products[p.id]||null)!==JSON.stringify(draft[side].products[p.id]||null));
 };
 return {box,update};
}
function thumb(url){const box=h('div',{class:'thumb'});if(url){const i=h('img',{src:url,alt:'',loading:'lazy',referrerpolicy:'no-referrer'});i.addEventListener('error',()=>i.remove());box.append(i);}return box;}
function visToggles(p,after){
 const box=h('div',{class:'vis'});
 for(const site of ['opt','retail']){const c=h('input',{type:'checkbox'});c.checked=shown(p.id,site);
  const l=h('label',{class:'toggle'},c,' Показывать '+SITES[site]);
  const mark=()=>{l.classList.toggle('off',!c.checked);l.classList.toggle('changed',shown(p.id,site,orig)!==c.checked);};
  c.addEventListener('change',()=>{setShown(p.id,site,c.checked);mark();refreshBar();if(after)after();});mark();box.append(l);}
 return box;
}
function productCard(p){
 const cat=catById[p.cats[0]];const eds=[];const refresh=()=>eds.forEach(e=>e.update());
 eds.push(productEditor(p,'opt',refresh),productEditor(p,'retail',refresh));refresh();
 const card=h('article',{class:'card'});
 const off=()=>card.classList.toggle('hiddenp',!shown(p.id,'opt')&&!shown(p.id,'retail'));
 const badges=h('div',{class:'badges'},h('span',{class:'src'},p.source==='wb'?'WB':p.source==='warehouse'?'Склад':'Сайт'));
 if(isNew(p)){const b=h('button',{type:'button',class:'badge new',title:'Убрать пометку «новое»'},'новое ✕');b.addEventListener('click',()=>{draft.visibility.seenNew[p.id]=true;b.remove();refreshBar();});badges.append(b);}
 card.append(h('div',{class:'head'},thumb(p.photo),h('div',{},badges,h('div',{class:'title'},p.title),h('div',{class:'meta'},[p.article?'арт. '+p.article:p.id,p.brand,cat?cat.name:'',p.base!==null?'база '+money(p.base):'без базы'].filter(Boolean).join(' · ')))),
  visToggles(p,off),
  h('div',{class:'now'},'Сейчас: опт '+money(p.opt)+(Object.keys(p.tiers).length?' ('+Object.entries(p.tiers).map(([k,v])=>'от '+k+' — '+money(v)).join(', ')+')':'')+' · розница '+money(p.retail)+(p.floored?' (поднята до клубной)':'')),
  h('div',{class:'edits'},eds.map(e=>e.box)));
 off();return card;
}
function inCat(p,id){for(let c of p.cats){const seen={};while(c&&!seen[c]){if(c===id)return true;seen[c]=1;c=catById[c]?catById[c].parentId:null;}}return false;}
const REASON={unclassified:'категория не определилась — выберите её в кабинете склада: «Товары с ВБ» → «Категория на сайте». После выбора товар появится на обоих сайтах',noBase:'нет базовой цены — впишите её в кабинете склада: «Товары с ВБ · цены» → «Нужно указать цену». После сохранения цены товар появится на обоих сайтах'};
function renderPending(){
 if(!S.pending.length)return null;
 const list=h('div',{class:'cards'});
 for(const x of S.pending.slice(0,60))list.append(h('article',{class:'card hiddenp'},h('div',{class:'head'},thumb(x.photo),h('div',{},h('div',{class:'badges'},h('span',{class:'src'},'WB'),x.isNew?h('span',{class:'badge new'},'новое'):''),h('div',{class:'title'},x.title),h('div',{class:'meta'},[x.article?'арт. '+x.article:x.id,x.brand,x.category].filter(Boolean).join(' · ')),h('small',{class:'warn'},'Скрыт: '+REASON[x.reason])))));
 const d=h('details',{class:'fix'},h('summary',{},h('b',{},'Нужно проверить: '+S.pending.length),' — новые товары WB, которые пока скрыты на обоих сайтах'),list);
 if(S.pending.length>60)d.append(h('p',{class:'muted',text:'Показаны первые 60.'}));
 return d;
}
function match(p){const q=query.trim().toLowerCase();
 return (!catFilter||inCat(p,catFilter))&&(source==='all'||p.source===source)&&(!q||p.title.toLowerCase().includes(q)||p.article.toLowerCase().includes(q)||p.id.toLowerCase().includes(q))
  &&(filter==='all'||(filter==='own'&&(draft.opt.products[p.id]||draft.retail.products[p.id]))||(filter==='fix'&&p.floored)||(filter==='atBase'&&stepsOf(p.retail,p.base).some(x=>x.floor))||(filter==='nobase'&&p.base===null)||(filter==='new'&&isNew(p))
  ||(filter==='hidden'&&(!shown(p.id,'opt')||!shown(p.id,'retail')))||(filter==='hiddenOpt'&&!shown(p.id,'opt'))||(filter==='hiddenRetail'&&!shown(p.id,'retail')));}
function renderProducts(){
 const box=h('section',{class:'panel'});const fix=S.products.filter(p=>p.floored);
 const pend=renderPending();if(pend)box.append(pend);
 if(fix.length){const f=h('div',{class:'fix'},h('b',{},'Нужно поправить вручную: '+fix.length),h('p',{class:'muted',text:'Розница у этих товаров ниже клубной цены «от '+S.minimumQuantity+' шт.». Сейчас на сайте показана клубная. Задайте розничную наценку или точную цену.'}));
  const b=h('button',{class:'ghost',type:'button',text:'Показать эти товары'});b.addEventListener('click',()=>{filter='fix';query='';catFilter='';source='all';render();});f.append(b);box.append(f);}
 const atBase=(S.orderDiscounts||[]).length?S.products.filter(p=>stepsOf(p.retail,p.base).some(x=>x.floor)):[];
 if(atBase.length){const f=h('div',{class:'fix'},h('b',{},'Скидка от суммы упирается в базу: '+atBase.length),h('p',{class:'muted',text:'У этих товаров скидка от розничной цены (страница «Оптовикам») опустила бы цену ниже базовой. Ниже базы цена не опускается — у товара в строке «Опт по сумме заказа» стоит «= база». Поднимите розничную наценку, если нужна полная скидка.'}));
  const b=h('button',{class:'ghost',type:'button',text:'Показать эти товары'});b.addEventListener('click',()=>{filter='atBase';query='';catFilter='';source='all';render();});f.append(b);box.append(f);}
 if(S.unknownProducts.length)box.append(h('p',{class:'muted',text:'Настройки для товаров, которых сейчас нет в каталоге (сохраняются): '+S.unknownProducts.join(', ')}));
 const search=h('input',{type:'search',placeholder:'Название, артикул или код',value:query,class:'search'});
 const sel=h('select',{'aria-label':'Фильтр'},h('option',{value:'all',text:'Все товары'}),h('option',{value:'new',text:'Новые (с пометкой)'}),h('option',{value:'hidden',text:'Скрытые где-либо'}),h('option',{value:'hiddenOpt',text:'Скрытые на опте'}),h('option',{value:'hiddenRetail',text:'Скрытые в рознице'}),h('option',{value:'own',text:'Со своей наценкой или ценой'}),h('option',{value:'fix',text:'Ниже клубной'}),h('option',{value:'atBase',text:'Скидка по сумме = база'}),h('option',{value:'nobase',text:'Без базовой цены'}));sel.value=filter;
 const ssel=h('select',{'aria-label':'Источник'},h('option',{value:'all',text:'WB и склад'}),h('option',{value:'wb',text:'Только WB'}),h('option',{value:'warehouse',text:'Только склад'}));ssel.value=source;
 // Category filter: every product of a category and its subcategories (as the customer sees it).
 const csel=h('select',{'aria-label':'Категория'},h('option',{value:'',text:'Все категории'}));
 const addCats=(parent,depth)=>{for(const c of children[parent]||[]){const n=S.products.filter(p=>inCat(p,c.id)).length;if(n)csel.append(h('option',{value:c.id,text:'  '.repeat(depth)+c.name+' ('+n+')'}));addCats(c.id,depth+1);}};addCats('',0);csel.value=catFilter;
 const list=h('div',{class:'cards'}),mass=h('div',{class:'mass'});let items=[];
 const act=(label,fn,ask)=>{const b=h('button',{type:'button',class:'ghost',text:label});b.addEventListener('click',()=>{if(!items.length)return;if(!confirm(ask(items.length)))return;items.forEach(fn);refreshBar();draw();});return b;};
 mass.append(h('span',{class:'muted'},'Для всех найденных: '),
  act('Скрыть на опте',p=>setShown(p.id,'opt',false),n=>'Скрыть на опте '+n+' товар(ов)? До сохранения можно отменить.'),act('Показать на опте',p=>setShown(p.id,'opt',true),n=>'Показать на опте '+n+' товар(ов)?'),
  act('Скрыть в рознице',p=>setShown(p.id,'retail',false),n=>'Скрыть в рознице '+n+' товар(ов)? До сохранения можно отменить.'),act('Показать в рознице',p=>setShown(p.id,'retail',true),n=>'Показать в рознице '+n+' товар(ов)?'),
  act('Убрать пометку «новое»',p=>{if(p.isNew)draft.visibility.seenNew[p.id]=true;},n=>'Убрать пометку «новое» у найденных товаров ('+n+')?'));
 const draw=()=>{items=S.products.filter(match);const total=items.length;
  list.replaceChildren(h('p',{class:'muted',text:total?'Найдено: '+total+(total>40?' (показаны первые 40 — уточните поиск; кнопки выше действуют на все '+total+')':''):'Ничего не найдено.'}),...items.slice(0,40).map(productCard));mass.hidden=!total;};
 search.addEventListener('input',()=>{query=search.value;draw();});sel.addEventListener('change',()=>{filter=sel.value;draw();});csel.addEventListener('change',()=>{catFilter=csel.value;draw();});ssel.addEventListener('change',()=>{source=ssel.value;draw();});
 box.append(h('div',{class:'filters'},search,ssel,csel,sel),mass,list);draw();return box;
}
// Possible duplicates: WB card ↔ warehouse product. Choosing one hides the other on both sites; nothing is deleted.
function dupSide(p,label,keepBtn){
 if(!p)return h('div',{class:'dside'},h('p',{class:'muted'},label+': товара сейчас нет в каталоге'));
 const cat=catById[p.cats[0]];const st=['opt','retail'].map(s=>(shown(p.id,s)?'✓ ':'✕ ')+(s==='opt'?'опт':'розница')).join(' · ');
 return h('div',{class:'dside'+(shown(p.id,'opt')||shown(p.id,'retail')?'':' hiddenp')},h('span',{class:'src'},label),thumb(p.photo),h('div',{class:'title'},p.title),
  h('div',{class:'meta'},[p.article?'арт. '+p.article:p.id,p.brand,(p.colors||[]).join(', '),cat?cat.name:''].filter(Boolean).join(' · ')),
  h('div',{class:'now'},'опт '+money(p.opt)+' · розница '+money(p.retail)),h('small',{class:'muted'},st),keepBtn||'');
}
function decide(key,keep){
 const [wb,wh]=key.split('|'),V=draft.visibility,prev=V.duplicates[key];
 if(prev&&prev.hid&&!Object.entries(V.duplicates).some(([k,d])=>k!==key&&d.hid===prev.hid))for(const s of ['opt','retail'])setShown(prev.hid,s,true);
 if(keep===null)delete V.duplicates[key];
 else{const hid=keep==='both'?null:keep==='wb'?wh:wb;V.duplicates[key]=prev&&prev.keep===keep?prev:{keep,hid,at:new Date().toISOString()};if(hid)for(const s of ['opt','retail'])setShown(hid,s,false);}
 refreshBar();render();
}
function renderDups(){
 const box=h('section',{class:'panel'},h('p',{class:'muted',text:'Пары «товар WB ↔ товар склада», похожие на один и тот же (название, бренд, цвет, артикул, категория). Выберите, какой оставить, — второй скроется на опте и в рознице. Ничего не удаляется; решение можно отменить. Пары без решения ничего не меняют.'}));
 const V=draft.visibility,open=[],done=[];for(const d of S.duplicates)(V.duplicates[d.key]?done:open).push(d);
 for(const k of Object.keys(V.duplicates))if(!S.duplicates.some(d=>d.key===k))done.push({key:k,score:null,why:[]});
 const pair=d=>{const [wb,wh]=d.key.split('|'),dec=V.duplicates[d.key];
  const btn=(text,keep)=>{const b=h('button',{type:'button',class:dec&&dec.keep===keep?'primary':'ghost',text});b.addEventListener('click',()=>decide(d.key,keep));return b;};
  const head=h('div',{class:'meta'},(d.score!==null?'Похожесть '+d.score+'% · ':'')+d.why.join(', '));
  const kids=[head,h('div',{class:'dpair'},dupSide(byId[wb],'WB',btn('Оставить WB','wb')),dupSide(byId[wh],'Склад',btn('Оставить складской','warehouse')))];
  const row=h('div',{class:'dact'},btn('Это разные товары','both'));
  if(dec){const u=h('button',{type:'button',class:'ghost',text:'Отменить решение'});u.addEventListener('click',()=>decide(d.key,null));row.append(u);kids.push(h('p',{class:'okbox'},dec.keep==='both'?'Решено: разные товары, оба остаются.':'Решено: оставить '+(dec.keep==='wb'?'WB':'складской')+', второй скрыт.'));}
  kids.push(row);return h('article',{class:'card dup'+(V.duplicates[d.key]&&!orig.visibility.duplicates[d.key]?' changed':'')},kids);};
 box.append(h('h3',{},'Ждут решения: '+open.length));
 if(!open.length)box.append(h('p',{class:'muted',text:'Похожих пар без решения нет.'}));
 box.append(...open.slice(0,dupMore).map(pair));
 if(open.length>dupMore){const m=h('button',{type:'button',class:'ghost',text:'Показать ещё'});m.addEventListener('click',()=>{dupMore+=30;render();});box.append(m);}
 if(done.length)box.append(h('h3',{},'Уже решено: '+done.length),...done.map(pair));
 return box;
}
// Retail promo codes: end date, discount, belt option, codes with their other spellings (Cyrillic etc.).
function renderPromo(){
 const box=h('section',{class:'panel'});
 box.append(h('p',{class:'muted',text:'Промокоды розницы (luckysport.kz). Покупатель вводит код в корзине и выбирает скидку на заказ или пояс в подарок (пояс — только если в корзине кимоно IJF). Регистр и пробелы не важны. Русское написание кода добавьте в «другие написания». После даты окончания поле в корзине исчезает само. Опта не касается.'}));
 if(!draft.promo){
  box.append(h('p',{},h('b',{},'Промокоды выключены.')));
  const on=h('button',{type:'button',class:'primary',text:'Включить новогоднюю акцию'});on.addEventListener('click',()=>{draft.promo=clone(S.promoDefaults);refreshBar();render();});
  box.append(h('p',{class:'muted',text:'Заполнит: до '+S.promoDefaults.until.split('-').reverse().join('.')+', скидка '+S.promoDefaults.discountPercent+'%, пояс к IJF, коды '+S.promoDefaults.codes.map(c=>c.code+' ('+c.aliases.join(', ')+')').join(', ')+'. Потом нажмите «Проверить» и «Сохранить».'}),on);
  return box;
 }
 const P=draft.promo,mark=()=>{refreshBar();};
 const until=h('input',{type:'date',value:P.until,'aria-label':'Действует до'});until.addEventListener('change',()=>{P.until=until.value;mark();state();});
 const pctI=h('input',{type:'number',min:'1',max:'50',step:'any',inputmode:'decimal',value:String(P.discountPercent),'aria-label':'Скидка, %'});pctI.addEventListener('change',()=>{const v=num(pctI.value);pctI.classList.toggle('bad',v===null||Number.isNaN(v)||v<1||v>50);if(!pctI.classList.contains('bad')){P.discountPercent=v;mark();}});
 const belt=h('input',{type:'checkbox'});belt.checked=!!P.beltGift;belt.addEventListener('change',()=>{P.beltGift=belt.checked;mark();});
 const status=h('p',{class:'muted'});const state=()=>{const end=new Date(P.until+'T23:59:59+05:00');status.textContent=Number.isNaN(end.getTime())?'Укажите дату.':end<new Date()?'Срок закончился — в корзине поля нет.':'Действует до '+P.until.split('-').reverse().join('.')+' 23:59 (Алматы).';};state();
 box.append(h('div',{class:'promo-grid'},h('label',{},h('span',{},'Действует до (включительно)'),until),h('label',{},h('span',{},'Скидка на заказ, %'),pctI),h('label',{class:'check'},belt,' Вариант «Пояс в подарок» к кимоно IJF')),status);
 const list=h('div',{class:'cards'});
 const draw=()=>{list.replaceChildren();P.codes.forEach((c,i)=>{
  const code=h('input',{type:'text',value:c.code,placeholder:'INSTA10','aria-label':'Код',autocapitalize:'characters'});code.addEventListener('change',()=>{code.value=code.value.trim().toUpperCase();c.code=code.value;mark();});
  const al=h('input',{type:'text',value:c.aliases.join(', '),placeholder:'ИНСТА10','aria-label':'Другие написания'});al.addEventListener('change',()=>{c.aliases=al.value.split(',').map(x=>x.trim()).filter(Boolean);mark();});
  const del=h('button',{type:'button',class:'ghost',text:'Удалить'});del.addEventListener('click',()=>{P.codes.splice(i,1);mark();draw();});
  list.append(h('article',{class:'card promo-code'},h('label',{},h('span',{},'Код (латиница)'),code),h('label',{},h('span',{},'Другие написания через запятую'),al),del));});};
 draw();
 const add=h('button',{type:'button',class:'ghost',text:'+ Добавить код'});add.addEventListener('click',()=>{P.codes.push({code:'',aliases:[]});draw();});
 const off=h('button',{type:'button',class:'ghost',text:'Выключить промокоды'});off.addEventListener('click',()=>{if(!confirm('Выключить промокоды? Поле в корзине исчезнет после сохранения.'))return;draft.promo=null;refreshBar();render();});
 box.append(h('h3',{},'Коды'),list,h('div',{class:'dact'},add,off),h('p',{class:'muted small',text:'Заказы по каждому коду считаются в Метрике отдельно: цели promo_tiktok10, promo_insta10 и т. д. (по коду латиницей).'}));
 return box;
}
// Coach program (retail only): parents get a discount by the coach's personal code. Names stay on this page.
function renderCoaches(){
 const box=h('section',{class:'panel'});
 box.append(h('p',{class:'muted',text:'Программа для тренеров (luckysport.kz). Родитель вводит личный код тренера в корзине и получает скидку на заказ; код не суммируется с промокодами. Код, имя, клуб и город видите только вы и менеджер (в заявке в Telegram) — на сайт они не попадают. Выплаты тренерам менеджер ведёт в своей таблице.'}));
 if(!draft.coaches){
  box.append(h('p',{},h('b',{},'Программа выключена — кодов тренеров нет.')));
  const on=h('button',{type:'button',class:'primary',text:'Добавить первого тренера'});on.addEventListener('click',()=>{draft.coaches={discountPercent:S.coachDefaultPercent,codes:[{code:'',name:'',club:'',city:'',active:true}]};refreshBar();render();});
  return box.append(on),box;
 }
 const C=draft.coaches,mark=()=>refreshBar();
 const pctI=h('input',{type:'number',min:'1',max:'30',step:'any',inputmode:'decimal',value:String(C.discountPercent),'aria-label':'Скидка родителям, %'});pctI.addEventListener('input',()=>{const v=num(pctI.value);pctI.classList.toggle('bad',v===null||Number.isNaN(v)||v<1||v>30);if(!pctI.classList.contains('bad')){C.discountPercent=v;mark();}});
 box.append(h('div',{class:'promo-grid'},h('label',{},h('span',{},'Скидка родителям по коду, %'),pctI)));
 const q=h('input',{type:'search',placeholder:'Найти: код, имя, клуб, город','aria-label':'Поиск тренера'});
 const list=h('div',{class:'cards'});
 const draw=()=>{list.replaceChildren();const s=q.value.trim().toLowerCase();C.codes.forEach((c,i)=>{
  if(s&&![c.code,c.name,c.club,c.city].join(' ').toLowerCase().includes(s))return;
  const field=(key,label,ph,extra={})=>{const inp=h('input',{type:'text',value:c[key]||'',placeholder:ph,'aria-label':label,...extra});inp.addEventListener('input',()=>{c[key]=key==='code'?inp.value.trim().toUpperCase():inp.value;mark();});return h('label',{},h('span',{},label),inp);};
  const act=h('input',{type:'checkbox'});act.checked=c.active!==false;act.addEventListener('change',()=>{c.active=act.checked;card.classList.toggle('off',!act.checked);mark();});
  const del=h('button',{type:'button',class:'ghost',text:'Удалить'});del.addEventListener('click',()=>{if(c.code&&!confirm('Удалить код '+c.code+'? Чтобы временно отключить, снимите галочку «Код действует».'))return;C.codes.splice(i,1);mark();draw();});
  const card=h('article',{class:'card coach-code'+(c.active===false?' off':'')},field('code','Код','IVANOV',{autocapitalize:'characters'}),field('name','Имя тренера','Иван Иванов'),field('club','Клуб',''),field('city','Город',''),h('label',{class:'check'},act,' Код действует'),del);
  list.append(card);});};
 q.addEventListener('input',draw);draw();
 const add=h('button',{type:'button',class:'ghost',text:'+ Добавить тренера'});add.addEventListener('click',()=>{C.codes.unshift({code:'',name:'',club:'',city:'',active:true});q.value='';mark();draw();list.querySelector('input')?.focus();});
 const off=h('button',{type:'button',class:'ghost',text:'Выключить программу'});off.addEventListener('click',()=>{if(!confirm('Выключить программу для тренеров? Все коды перестанут действовать и будут удалены после сохранения.'))return;draft.coaches=null;refreshBar();render();});
 box.append(h('h3',{},'Коды тренеров ('+C.codes.length+')'),q,list,h('div',{class:'dact'},add,off),h('p',{class:'muted small',text:'Код — буквы и цифры, 3–20 знаков (латиница или кириллица), регистр и пробелы не важны. Отключённый код в корзине не принимается. В Метрике: цели coach_code_applied и coach_code_order.'}));
 return box;
}
function renderTiers(){
 const box=h('section',{class:'panel'},h('p',{class:'muted',text:'Скидка от цены «от '+S.minimumQuantity+' шт.» на опте, %. Пустое поле — ступень не показывается.'}));
 for(const k of Object.keys(draft.opt.tiers).sort((a,b)=>a-b)){const i=pctInput(draft.opt.tiers[k],'',v=>{draft.opt.tiers[k]=v;},'Скидка от '+k+' шт.',()=>i.classList.toggle('changed',orig.opt.tiers[k]!==draft.opt.tiers[k]));if(orig.opt.tiers[k]!==draft.opt.tiers[k])i.classList.add('changed');box.append(h('label',{class:'tier'},h('span',{},'от '+k+' шт.'),i,h('span',{},'%')));}
 return box;
}
function renderHistory(){
 const box=h('section',{class:'panel'});
 if(!history){box.append(h('p',{class:'muted',text:'Загрузка истории…'}));api('history').then(d=>{history=d.history;render();}).catch(e=>{box.replaceChildren(h('p',{class:'error',text:e.message}));});return box;}
 if(!history.length){box.append(h('p',{class:'muted',text:'Изменений через эту страницу ещё не было.'}));return box;}
 for(const e of history){const when=new Date(e.at).toLocaleString('ru-RU',{timeZone:'Asia/Almaty',day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit'});
  const lines=e.summary.slice(0,6).map(t=>h('li',{},t));if(e.summary.length>6)lines.push(h('li',{class:'muted'},'и ещё '+(e.summary.length-6)));
  const back=h('button',{class:'ghost',type:'button',text:'Вернуть как было до этого'});
  back.addEventListener('click',async()=>{if(changes()&&!confirm('Несохранённые правки будут заменены. Продолжить?'))return;try{const d=await api('version&id='+encodeURIComponent(e.id));draft=norm(d.form);kind='rollback';refreshBar();check();}catch(x){alert(x.message);}});
  box.append(h('article',{class:'card hist'},h('div',{class:'meta'},when+' (Алматы) · '+e.user+' · '+({save:'правка',rollback:'возврат версии',import:'из Excel'}[e.kind]||e.kind)+(e.changedProducts!=null?' · цен изменено: '+e.changedProducts:'')+(e.areas&&e.areas.includes('visibility')?' · видимость':'')),h('ul',{},lines),back));}
 return box;
}
function renderExcel(){
 const box=h('section',{class:'panel'});
 box.append(h('h3',{},'1. Скачать все цены'),h('p',{class:'muted',text:'Таблица для Excel: код, артикул, название, категория, база, режим и значение для опта и розницы, итоговые цены. В файле базовые цены — не пересылайте его посторонним.'}),h('a',{class:'button',href:'api.php?action=export',text:'Скачать CSV'}));
 box.append(h('h3',{},'2. Загрузить исправленный файл'),h('p',{class:'muted',text:'Меняйте только столбцы «режим» (категория / наценка / цена) и «значение». Остальные столбцы при загрузке не читаются. Перед сохранением будет предпросмотр.'}));
 const file=h('input',{type:'file',accept:'.csv,text/csv'});const out=h('div',{});
 file.addEventListener('change',async()=>{const f=file.files[0];if(!f)return;out.replaceChildren(h('p',{class:'muted',text:'Читаю файл…'}));
  try{const buf=await f.arrayBuffer();let text;try{text=new TextDecoder('utf-8',{fatal:true}).decode(buf);}catch(e){text=new TextDecoder('windows-1251').decode(buf);}
   const d=await api('import',{csv:text,form:wire(draft)});draft=norm(d.form);kind='import';refreshBar();
   out.replaceChildren(h('p',{},'Строк прочитано: '+d.rows+'.'),d.errorCount?h('div',{class:'warnbox'},h('b',{},'Ошибки ('+d.errorCount+') — эти значения не загружены:'),h('ul',{},d.errors.map(t=>h('li',{},t)))):'');
   if(changes())check();else out.append(h('p',{class:'muted',text:'Изменений по сравнению с текущими ценами нет.'}));
  }catch(e){out.replaceChildren(h('p',{class:'error',text:e.message}));}file.value='';});
 box.append(file,out);return box;
}

function render(){
 if(!S)return;const y=window.scrollY;
 document.querySelectorAll('.tabs button').forEach(b=>b.classList.toggle('on',b.dataset.tab===tab));
 const top=[];if(S.errors.length)top.push(h('div',{class:'errbox'},S.errors.map(t=>h('p',{},t))));if(note)top.push(h('div',{class:'okbox'},note));
 const files=h('p',{class:'muted small'},'Опт: '+(S.files.opt==='ok'?'файл прочитан':S.files.opt==='missing'?'файла нет':'ошибка в файле')+' · Розница: '+(S.files.retail==='ok'?'файл прочитан':S.files.retail==='missing'?'файла нет':'ошибка в файле')+' · Видимость: '+(S.files.vis==='ok'?'файл прочитан':S.files.vis==='missing'?'всё показано (файла ещё нет)':'ошибка в файле'));
 const body={cats:renderCats,products:renderProducts,dups:renderDups,promo:renderPromo,coaches:renderCoaches,tiers:renderTiers,history:renderHistory,excel:renderExcel}[tab]();
 app.replaceChildren(...top,files,body);window.scrollTo(0,y);
}

function table(rows){
 const t=h('table',{class:'diff'},h('tr',{},h('th',{},'Товар'),h('th',{},'Опт'),h('th',{},'Розница')));
 const pair=(a,b)=>a===b?h('span',{class:'muted'},money(a)):h('span',{},h('s',{},money(a)),' → ',h('b',{},money(b)));
 for(const r of rows)t.append(h('tr',{},h('td',{},r.title,h('br'),h('small',{class:'muted'},r.article||r.id)),h('td',{},pair(r.optBefore,r.optAfter)),h('td',{},pair(r.retailBefore,r.retailAfter),r.floored?h('small',{class:'warn'},h('br'),'своя '+money(r.retailOwn)+' — показана клубная'):'')));
 return t;
}
function visTable(rows){
 const t=h('table',{class:'diff'},h('tr',{},h('th',{},'Товар'),h('th',{},'Опт'),h('th',{},'Розница')));
 const cell=(a,b)=>a===b?h('span',{class:'muted'},a?'показан':'скрыт'):h('b',{class:b?'':'warn'},b?'показать':'скрыть');
 for(const r of rows)t.append(h('tr',{},h('td',{},r.title,h('br'),h('small',{class:'muted'},r.article||r.id)),h('td',{},cell(r.optBefore,r.optAfter)),h('td',{},cell(r.retailBefore,r.retailAfter))));
 return t;
}
async function check(){
 dlgBody.replaceChildren(h('p',{},'Считаю цены…'));if(!dlg.open)dlg.showModal();
 let p;try{p=await api('preview',{form:wire(draft),versions:S.versions});}catch(e){return showError(e);}
 const close=h('button',{class:'ghost',type:'button',text:'Назад к правкам'});close.addEventListener('click',()=>dlg.close());
 const parts=[h('h2',{},kind==='rollback'?'Вернуть прежнюю версию':'Проверка перед сохранением')];
 if(!p.summary.length){parts.push(h('p',{},'Изменений нет.'),h('div',{class:'actions'},close));dlgBody.replaceChildren(...parts);return;}
 parts.push(h('h3',{},'Что меняется'),h('ul',{},p.summary.map(t=>h('li',{},t))));
 const ok=h('input',{type:'checkbox'});
 for(const w of p.warnings){const box=h('div',{class:'warnbox'},h('b',{},'⚠ '+w.text));if(w.lines)box.append(h('ul',{},w.lines.map(t=>h('li',{},t))));if(w.items)box.append(h('ul',{},w.items.slice(0,30).map(i=>h('li',{},i.title+(i.article?' ('+i.article+')':'')+': розница '+money(i.retailOwn)+', клубная '+money(i.opt)))),w.items.length>30?h('p',{class:'muted',text:'и ещё '+(w.items.length-30)}):'');parts.push(box);}
 parts.push(h('h3',{},'Цены меняются у товаров: '+p.changedCount));
 if(p.changed.length)parts.push(h('div',{class:'scroll'},table(p.changed.slice(0,300))),p.changed.length>300?h('p',{class:'muted',text:'Показаны первые 300.'}):'');
 if(p.visChanged&&p.visChanged.length){parts.push(h('h3',{},'Видимость меняется у товаров: '+p.visChanged.length),h('div',{class:'scroll'},visTable(p.visChanged.slice(0,300))),p.visChanged.length>300?h('p',{class:'muted',text:'Показаны первые 300.'}):'');}
 const save=h('button',{class:'primary',type:'button',text:'Сохранить',disabled:!!p.warnings.length});
 if(p.warnings.length){ok.addEventListener('change',()=>{save.disabled=!ok.checked;});parts.push(h('label',{class:'confirm'},ok,' Понимаю предупреждения, сохранить'));}
 save.addEventListener('click',async()=>{save.disabled=true;save.textContent='Сохраняю…';
  try{const r=await api('save',{form:wire(draft),versions:S.versions,confirm:!!p.warnings.length&&ok.checked,kind});dlg.close();note='Сохранено: '+r.summary.length+' изм., цены изменились у '+r.changedCount+' товаров'+(r.visChanged&&r.visChanged.length?', видимость — у '+r.visChanged.length:'')+'. На сайте — сразу.';kind='save';history=null;await load();}
  catch(e){showError(e);}});
 parts.push(h('div',{class:'actions'},close,save));dlgBody.replaceChildren(...parts);
}
function showError(e){
 const close=h('button',{class:'ghost',type:'button',text:'Закрыть'});close.addEventListener('click',()=>dlg.close());
 const kids=[h('h2',{},'Не получилось'),h('p',{class:'error',text:e.message})];
 if(e.data&&e.data.stale){const re=h('button',{class:'primary',type:'button',text:'Обновить страницу'});re.addEventListener('click',()=>location.reload());kids.push(h('div',{class:'actions'},close,re));}else kids.push(h('div',{class:'actions'},close));
 dlgBody.replaceChildren(...kids);if(!dlg.open)dlg.showModal();
}
async function load(){
 S=await api('state');index();orig=norm(clone(S.form));draft=clone(orig);
 document.getElementById('who').textContent=' · '+S.user;refreshBar();render();
}
document.querySelectorAll('.tabs button').forEach(b=>b.addEventListener('click',()=>{tab=b.dataset.tab;note='';render();window.scrollTo(0,0);}));
document.getElementById('check').addEventListener('click',check);
document.getElementById('discard').addEventListener('click',()=>{if(!confirm('Отменить все несохранённые правки?'))return;draft=clone(orig);kind='save';refreshBar();render();});
window.addEventListener('beforeunload',e=>{if(draft&&changes()){e.preventDefault();e.returnValue='';}});
load().catch(e=>{app.replaceChildren(h('p',{class:'error',text:e.message}));});
})();
