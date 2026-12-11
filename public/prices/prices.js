// Owner's price page. Edits a draft of the price settings in the browser; the server previews and saves it.
'use strict';
(function(){
const app=document.getElementById('app'),bar=document.getElementById('bar'),barText=document.getElementById('barText'),dlg=document.getElementById('preview'),dlgBody=document.getElementById('previewBody');
let S=null,orig=null,draft=null,tab='cats',kind='save',query='',filter='all',catFilter='',catQuery='',history=null,note='';
const clone=o=>JSON.parse(JSON.stringify(o));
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
 for(const p of S.products)byId[p.id]=p;for(const c of S.categories){catById[c.id]=c;(children[c.parentId||'']=children[c.parentId||'']||[]).push(c);}
 for(const list of Object.values(children))list.sort((a,b)=>a.sort-b.sort||a.name.localeCompare(b.name,'ru'));
}
// Effective category markup for a side, walking up the parents; then "default".
function catMarkup(side,ids){for(let id of ids){const seen={};while(id&&!seen[id]){seen[id]=1;const v=draft[side].categories[id];if(v!==undefined&&v!==null)return {v,from:catById[id]?catById[id].name:id};id=catById[id]?catById[id].parentId:null;}}return draft[side].default!==null&&draft[side].default!==undefined?{v:draft[side].default,from:'по умолчанию'}:null;}
function estimate(side,p,clubKzt){
 const own=draft[side].products[p.id];let v=null;
 if(own&&own.price!==undefined)v=own.price;else{const m=own&&own.markup!==undefined?own.markup:(catMarkup(side,p.cats)||{}).v;if(p.base!==null&&m!==undefined&&m!==null)v=round100(p.base*(1+m/100));else if(side==='opt'&&p.base!==null&&m===undefined)v=p.base;}
 return v;
}
function changes(){
 let n=0;for(const side of ['opt','retail']){const a=orig[side],b=draft[side];if(a.default!==b.default)n++;
  for(const k of new Set([...Object.keys(a.categories),...Object.keys(b.categories)]))if(a.categories[k]!==b.categories[k])n++;
  for(const k of new Set([...Object.keys(a.products),...Object.keys(b.products)]))if(JSON.stringify(a.products[k]||null)!==JSON.stringify(b.products[k]||null))n++;
  if(side==='opt')for(const k of Object.keys(b.tiers))if(a.tiers[k]!==b.tiers[k])n++;}
 return n;
}
function refreshBar(){const n=changes();bar.hidden=!n;barText.textContent=(kind==='rollback'?'Возврат версии · ':kind==='import'?'Из Excel · ':'')+'Изменений: '+n;document.body.classList.toggle('has-bar',!!n);}
const num=s=>{s=String(s).trim().replace(/\s/g,'').replace(',','.');if(s==='')return null;const v=Number(s);return Number.isFinite(v)?Math.round(v*100)/100:NaN;};
// Inputs update the draft and the hints around them in place (no full redraw: the phone keyboard stays open).
function pctInput(value,hint,onset,label,after){
 const i=h('input',{type:'number',step:'any',inputmode:'decimal',value:value===null||value===undefined?'':String(value),placeholder:hint,'aria-label':label});
 i.addEventListener('change',()=>{const v=num(i.value);if(Number.isNaN(v)){i.classList.add('bad');return;}i.classList.remove('bad');onset(v);refreshBar();if(after)after();});return i;
}

function renderCats(){
 const box=h('section',{class:'panel'});
 box.append(h('p',{class:'muted',text:'Наценка к базовой цене, %. Число рядом с названием — сколько товаров; нажмите, чтобы открыть их и задать отдельным товарам свою наценку. Жирное число — задано для этой категории. Серое — наследуется от родительской категории (или «по умолчанию»); впишите число, чтобы задать своё, сотрите — чтобы снова наследовать.'}));
 const search=h('input',{type:'search',placeholder:'Найти категорию',value:catQuery,class:'search'});search.addEventListener('input',()=>{catQuery=search.value;draw();});box.append(search);
 const list=h('div',{class:'cats'});box.append(list);
 const counts={};for(const p of S.products){const seen={};for(let id of p.cats.slice(0,1)){while(id&&!seen[id]){seen[id]=1;counts[id]=(counts[id]||0)+1;id=catById[id]?catById[id].parentId:null;}}}
 const head=()=>h('div',{class:'cat head'},h('span',{},'Категория'),h('span',{},'Опт %'),h('span',{},'Розница %'));
 const row=(c,depth)=>{
  const cell=side=>{
   const i=pctInput(draft[side].categories[c.id],'',v=>{if(v===null)delete draft[side].categories[c.id];else draft[side].categories[c.id]=v;},(side==='opt'?'Опт ':'Розница ')+c.name,update);
   const hint=()=>{const own=draft[side].categories[c.id];const inh=c.parentId?catMarkup(side,[c.parentId]):(draft[side].default!=null?{v:draft[side].default}:null);i.placeholder=inh?String(inh.v):'—';i.classList.toggle('changed',(orig[side].categories[c.id]??null)!==(own??null));};
   hints.push(hint);hint();return i;};
  const open=h('button',{type:'button',class:'count',title:'Показать товары категории',text:String(counts[c.id]||0)});open.addEventListener('click',()=>{catFilter=c.id;query='';filter='all';tab='products';render();window.scrollTo(0,0);});
  const name=h('span',{class:'name'},depth?h('i',{class:'branch'},'└ '):'',c.name,' ',counts[c.id]?open:h('small',{},'0'));name.style.paddingLeft=(Math.max(0,depth-1)*16)+'px';
  return h('div',{class:'cat'+(depth?'':' root')},name,cell('opt'),cell('retail'));
 };
 let hints=[];const update=()=>hints.forEach(f=>f());
 function draw(){hints=[];list.replaceChildren(head());
  const def=side=>{const i=pctInput(draft[side].default,'—',v=>{draft[side].default=v;},'По умолчанию',update);hints.push(()=>i.classList.toggle('changed',(orig[side].default??null)!==(draft[side].default??null)));return i;};
  list.append(h('div',{class:'cat root def'},h('span',{class:'name'},'По умолчанию',h('small',{},' все остальные')),def('opt'),def('retail')));
  const q=catQuery.trim().toLowerCase();
  const walk=(parent,depth)=>{for(const c of children[parent]||[]){if(!q||c.name.toLowerCase().includes(q)||c.id.includes(q))list.append(row(c,q?0:depth));walk(c.id,depth+1);}};walk('',0);update();
 }
 draw();return box;
}

function productEditor(p,side,refresh){
 const own=draft[side].products[p.id];const mode=own?(own.price!==undefined?'price':'markup'):'cat';
 const catOpt=h('option',{value:'cat'});
 const sel=h('select',{'aria-label':side==='opt'?'Опт':'Розница'},catOpt,h('option',{value:'markup',text:'своя наценка %'}),h('option',{value:'price',text:'точная цена ₸'}));sel.value=mode;
 const input=h('input',{type:'text',inputmode:'decimal',value:own?String(own.price!==undefined?own.price:own.markup):'','aria-label':(side==='opt'?'Опт':'Розница')+': значение'});
 const line=h('small',{}),box=h('div',{class:'edit'},h('b',{},side==='opt'?'Опт':'Розница'),h('div',{class:'row'},sel,input),line);
 const set=()=>{const m=sel.value;if(m==='cat')delete draft[side].products[p.id];else{const v=num(input.value);if(v===null||Number.isNaN(v)){input.classList.toggle('bad',v!==null);delete draft[side].products[p.id];}else{input.classList.remove('bad');draft[side].products[p.id]=m==='price'?{price:Math.round(v)}:{markup:v};}}refreshBar();refresh();};
 sel.addEventListener('change',()=>{if(sel.value==='cat')input.value='';set();if(sel.value!=='cat')input.focus();});input.addEventListener('change',set);
 const update=()=>{
  const cm=catMarkup(side,p.cats);catOpt.textContent='как у категории'+(cm?' ('+pct(cm.v)+')':'');
  input.hidden=sel.value==='cat';input.placeholder=sel.value==='price'?'например 25000':'например 45';
  const optEst=estimate('opt',p),est=estimate(side,p),low=side==='retail'&&est!==null&&optEst!==null&&est<optEst;
  line.className=low?'warn':'muted';
  line.textContent=est===null?'цены не будет («цена по запросу»)':side==='opt'?'≈ '+money(est)+' от '+S.minimumQuantity+' шт.':low?'≈ '+money(est)+' — ниже клубной, на сайте будет '+money(optEst):'≈ '+money(est);
  box.classList.toggle('changed',JSON.stringify(orig[side].products[p.id]||null)!==JSON.stringify(draft[side].products[p.id]||null));
 };
 return {box,update};
}
function productCard(p){
 const cat=catById[p.cats[0]];const eds=[];const refresh=()=>eds.forEach(e=>e.update());
 eds.push(productEditor(p,'opt',refresh),productEditor(p,'retail',refresh));refresh();
 return h('article',{class:'card'},h('div',{class:'title'},p.title),h('div',{class:'meta'},[p.article?'арт. '+p.article:p.id,cat?cat.name:'',p.base!==null?'база '+money(p.base):'без базы'].filter(Boolean).join(' · ')),
  h('div',{class:'now'},'Сейчас: опт '+money(p.opt)+(Object.keys(p.tiers).length?' ('+Object.entries(p.tiers).map(([k,v])=>'от '+k+' — '+money(v)).join(', ')+')':'')+' · розница '+money(p.retail)+(p.floored?' (поднята до клубной)':'')),
  h('div',{class:'edits'},eds.map(e=>e.box)));
}
function inCat(p,id){for(let c of p.cats){const seen={};while(c&&!seen[c]){if(c===id)return true;seen[c]=1;c=catById[c]?catById[c].parentId:null;}}return false;}
function renderProducts(){
 const box=h('section',{class:'panel'});const fix=S.products.filter(p=>p.floored);
 if(fix.length){const f=h('div',{class:'fix'},h('b',{},'Нужно поправить вручную: '+fix.length),h('p',{class:'muted',text:'Розница у этих товаров ниже клубной цены «от '+S.minimumQuantity+' шт.». Сейчас на сайте показана клубная. Задайте розничную наценку или точную цену.'}));
  const b=h('button',{class:'ghost',type:'button',text:'Показать эти товары'});b.addEventListener('click',()=>{filter='fix';query='';catFilter='';render();});f.append(b);box.append(f);}
 if(S.unknownProducts.length)box.append(h('p',{class:'muted',text:'Настройки для товаров, которых сейчас нет в каталоге (сохраняются): '+S.unknownProducts.join(', ')}));
 const search=h('input',{type:'search',placeholder:'Название, артикул или код',value:query,class:'search'});
 const sel=h('select',{},h('option',{value:'all',text:'Все товары'}),h('option',{value:'own',text:'Со своей наценкой или ценой'}),h('option',{value:'fix',text:'Ниже клубной'}),h('option',{value:'nobase',text:'Без базовой цены'}));sel.value=filter;
 // Category filter: every product of a category and its subcategories (as the customer sees it).
 const csel=h('select',{'aria-label':'Категория'},h('option',{value:'',text:'Все категории'}));
 const addCats=(parent,depth)=>{for(const c of children[parent]||[]){const n=S.products.filter(p=>inCat(p,c.id)).length;if(n)csel.append(h('option',{value:c.id,text:'\u00a0\u00a0'.repeat(depth)+c.name+' ('+n+')'}));addCats(c.id,depth+1);}};addCats('',0);csel.value=catFilter;
 const list=h('div',{class:'cards'});
 const draw=()=>{const q=query.trim().toLowerCase();let items=S.products.filter(p=>(!catFilter||inCat(p,catFilter))&&(!q||p.title.toLowerCase().includes(q)||p.article.toLowerCase().includes(q)||p.id.toLowerCase().includes(q))&&(filter==='all'||(filter==='own'&&(draft.opt.products[p.id]||draft.retail.products[p.id]))||(filter==='fix'&&p.floored)||(filter==='nobase'&&p.base===null)));
  const total=items.length;items=items.slice(0,40);list.replaceChildren(h('p',{class:'muted',text:total?'Найдено: '+total+(total>40?' (показаны первые 40 — уточните поиск)':''):'Ничего не найдено.'}),...items.map(productCard));};
 search.addEventListener('input',()=>{query=search.value;draw();});sel.addEventListener('change',()=>{filter=sel.value;draw();});csel.addEventListener('change',()=>{catFilter=csel.value;draw();});
 box.append(h('div',{class:'filters'},search,csel,sel),list);draw();return box;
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
  back.addEventListener('click',async()=>{if(changes()&&!confirm('Несохранённые правки будут заменены. Продолжить?'))return;try{const d=await api('version&id='+encodeURIComponent(e.id));draft=d.form;kind='rollback';refreshBar();check();}catch(x){alert(x.message);}});
  box.append(h('article',{class:'card hist'},h('div',{class:'meta'},when+' (Алматы) · '+e.user+' · '+({save:'правка',rollback:'возврат версии',import:'из Excel'}[e.kind]||e.kind)+(e.changedProducts!=null?' · цен изменено: '+e.changedProducts:'')),h('ul',{},lines),back));}
 return box;
}
function renderExcel(){
 const box=h('section',{class:'panel'});
 box.append(h('h3',{},'1. Скачать все цены'),h('p',{class:'muted',text:'Таблица для Excel: код, артикул, название, категория, база, режим и значение для опта и розницы, итоговые цены. В файле базовые цены — не пересылайте его посторонним.'}),h('a',{class:'button',href:'api.php?action=export',text:'Скачать CSV'}));
 box.append(h('h3',{},'2. Загрузить исправленный файл'),h('p',{class:'muted',text:'Меняйте только столбцы «режим» (категория / наценка / цена) и «значение». Остальные столбцы при загрузке не читаются. Перед сохранением будет предпросмотр.'}));
 const file=h('input',{type:'file',accept:'.csv,text/csv'});const out=h('div',{});
 file.addEventListener('change',async()=>{const f=file.files[0];if(!f)return;out.replaceChildren(h('p',{class:'muted',text:'Читаю файл…'}));
  try{const buf=await f.arrayBuffer();let text;try{text=new TextDecoder('utf-8',{fatal:true}).decode(buf);}catch(e){text=new TextDecoder('windows-1251').decode(buf);}
   const d=await api('import',{csv:text,form:draft});draft=d.form;kind='import';refreshBar();
   out.replaceChildren(h('p',{},'Строк прочитано: '+d.rows+'.'),d.errorCount?h('div',{class:'warnbox'},h('b',{},'Ошибки ('+d.errorCount+') — эти значения не загружены:'),h('ul',{},d.errors.map(t=>h('li',{},t)))):'');
   if(changes())check();else out.append(h('p',{class:'muted',text:'Изменений по сравнению с текущими ценами нет.'}));
  }catch(e){out.replaceChildren(h('p',{class:'error',text:e.message}));}file.value='';});
 box.append(file,out);return box;
}

function render(){
 if(!S)return;const y=window.scrollY;
 document.querySelectorAll('.tabs button').forEach(b=>b.classList.toggle('on',b.dataset.tab===tab));
 const top=[];if(S.errors.length)top.push(h('div',{class:'errbox'},S.errors.map(t=>h('p',{},t))));if(note)top.push(h('div',{class:'okbox'},note));
 const files=h('p',{class:'muted small'},'Опт: '+(S.files.opt==='ok'?'файл прочитан':S.files.opt==='missing'?'файла нет':'ошибка в файле')+' · Розница: '+(S.files.retail==='ok'?'файл прочитан':S.files.retail==='missing'?'файла нет':'ошибка в файле'));
 const body={cats:renderCats,products:renderProducts,tiers:renderTiers,history:renderHistory,excel:renderExcel}[tab]();
 app.replaceChildren(...top,files,body);window.scrollTo(0,y);
}

function table(rows){
 const t=h('table',{class:'diff'},h('tr',{},h('th',{},'Товар'),h('th',{},'Опт'),h('th',{},'Розница')));
 const pair=(a,b)=>a===b?h('span',{class:'muted'},money(a)):h('span',{},h('s',{},money(a)),' → ',h('b',{},money(b)));
 for(const r of rows)t.append(h('tr',{},h('td',{},r.title,h('br'),h('small',{class:'muted'},r.article||r.id)),h('td',{},pair(r.optBefore,r.optAfter)),h('td',{},pair(r.retailBefore,r.retailAfter),r.floored?h('small',{class:'warn'},h('br'),'своя '+money(r.retailOwn)+' — показана клубная'):'')));
 return t;
}
async function check(){
 dlgBody.replaceChildren(h('p',{},'Считаю цены…'));if(!dlg.open)dlg.showModal();
 let p;try{p=await api('preview',{form:draft,versions:S.versions});}catch(e){return showError(e);}
 const close=h('button',{class:'ghost',type:'button',text:'Назад к правкам'});close.addEventListener('click',()=>dlg.close());
 const parts=[h('h2',{},kind==='rollback'?'Вернуть прежнюю версию':'Проверка перед сохранением')];
 if(!p.summary.length){parts.push(h('p',{},'Изменений нет.'),h('div',{class:'actions'},close));dlgBody.replaceChildren(...parts);return;}
 parts.push(h('h3',{},'Что меняется'),h('ul',{},p.summary.map(t=>h('li',{},t))));
 const ok=h('input',{type:'checkbox'});
 for(const w of p.warnings){const box=h('div',{class:'warnbox'},h('b',{},'⚠ '+w.text));if(w.lines)box.append(h('ul',{},w.lines.map(t=>h('li',{},t))));if(w.items)box.append(h('ul',{},w.items.slice(0,30).map(i=>h('li',{},i.title+(i.article?' ('+i.article+')':'')+': розница '+money(i.retailOwn)+', клубная '+money(i.opt)))),w.items.length>30?h('p',{class:'muted',text:'и ещё '+(w.items.length-30)}):'');parts.push(box);}
 parts.push(h('h3',{},'Цены меняются у товаров: '+p.changedCount));
 if(p.changed.length)parts.push(h('div',{class:'scroll'},table(p.changed.slice(0,300))),p.changed.length>300?h('p',{class:'muted',text:'Показаны первые 300.'}):'');
 const save=h('button',{class:'primary',type:'button',text:'Сохранить',disabled:!!p.warnings.length});
 if(p.warnings.length){ok.addEventListener('change',()=>{save.disabled=!ok.checked;});parts.push(h('label',{class:'confirm'},ok,' Понимаю предупреждения, сохранить'));}
 save.addEventListener('click',async()=>{save.disabled=true;save.textContent='Сохраняю…';
  try{const r=await api('save',{form:draft,versions:S.versions,confirm:!!p.warnings.length&&ok.checked,kind});dlg.close();note='Сохранено: '+r.summary.length+' изм., цены изменились у '+r.changedCount+' товаров. На сайте — сразу.';kind='save';history=null;await load();}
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
 S=await api('state');index();orig=clone(S.form);draft=clone(S.form);
 for(const side of ['opt','retail'])for(const k of ['categories','products'])if(Array.isArray(orig[side][k])){orig[side][k]={};draft[side][k]={};}
 if(Array.isArray(orig.opt.tiers)){orig.opt.tiers={};draft.opt.tiers={};}
 document.getElementById('who').textContent=' · '+S.user;refreshBar();render();
}
document.querySelectorAll('.tabs button').forEach(b=>b.addEventListener('click',()=>{tab=b.dataset.tab;note='';render();window.scrollTo(0,0);}));
document.getElementById('check').addEventListener('click',check);
document.getElementById('discard').addEventListener('click',()=>{if(!confirm('Отменить все несохранённые правки?'))return;draft=clone(orig);kind='save';refreshBar();render();});
window.addEventListener('beforeunload',e=>{if(draft&&changes()){e.preventDefault();e.returnValue='';}});
load().catch(e=>{app.replaceChildren(h('p',{class:'error',text:e.message}));});
})();
