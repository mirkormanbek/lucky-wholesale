// Retail storefront: cart, WhatsApp order text, no-WhatsApp request form, currency, catalog filters, UTM and Metrika.
// Prices come finished from the server (bootstrap JSON); nothing here computes prices from a base.
const $=id=>document.getElementById(id);
const boot=JSON.parse($('retailBootstrap').textContent);
const products=boot.products;
const store={get(k,d){try{return JSON.parse(localStorage.getItem(k))??d;}catch{return d;}},set(k,v){try{localStorage.setItem(k,JSON.stringify(v));}catch{}}};
const SIGN={KZT:'₸',RUB:'₽',USD:'$'};
let currency=SIGN[boot.currency]?boot.currency:'KZT';
let cart=store.get('lucky-retail-cart',[]).filter(l=>products[l.id]&&products[l.id].p&&Number.isInteger(l.qty)&&l.qty>0);
const money=v=>new Intl.NumberFormat('ru-RU',{maximumFractionDigits:0}).format(v)+' '+SIGN[currency];
const price=id=>products[id]?.p?.[currency]??null;
const label=p=>p.t+(p.a?' ('+p.a+')':'');

// UTM from ads and social links, kept for this visit and passed into orders.
const utm={};try{Object.assign(utm,JSON.parse(sessionStorage.getItem('lucky-retail-utm')||'{}'));}catch{}
try{const q=new URLSearchParams(location.search);for(const k of ['utm_source','utm_medium','utm_campaign','utm_term','utm_content','utm_id'])if(q.has(k))utm[k]=q.get(k).slice(0,80);sessionStorage.setItem('lucky-retail-utm',JSON.stringify(utm));}catch{}

// Yandex Metrika (retail counter), Do Not Track respected; goals only by name, no personal data.
const dnt=navigator.doNotTrack==='1'||navigator.globalPrivacyControl===true;
if(/^[1-9][0-9]{0,11}$/.test(String(boot.metrikaId||''))&&!dnt){window.ym=window.ym||function(){(window.ym.a=window.ym.a||[]).push(arguments);};window.ym.l=Date.now();const s=document.createElement('script');s.async=true;s.src='https://mc.yandex.ru/metrika/tag.js';document.head.append(s);window.ym(Number(boot.metrikaId),'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:true});document.querySelectorAll('input,textarea').forEach(e=>e.classList.add('ym-disable-keys'));}
// Own visitor statistics (page view on load, then the events below); failures are ignored.
const stat=(event,id='')=>import('/traffic.js?v=1').then(m=>m.track(event,id)).catch(()=>{});import('/traffic.js?v=1').catch(()=>{});
const goal=name=>{if(window.ym&&boot.metrikaId&&!dnt)window.ym(Number(boot.metrikaId),'reachGoal',name);};
// Links and buttons with data-goal (coach program, size guide) are Metrika goals.
document.addEventListener('click',e=>{const g=e.target.closest?.('[data-goal]')?.dataset.goal;if(g&&/^[a-z0-9_]{1,40}$/.test(g))goal(g);});

function save(){store.set('lucky-retail-cart',cart);const n=cart.reduce((a,l)=>a+l.qty,0);$('cartCount').textContent=n;$('cartButton').classList.toggle('has-items',n>0);}
function add(id,qty=1,size='',color=''){const same=cart.find(l=>l.id===id&&l.size===size&&l.color===color);if(same)same.qty=Math.min(999,same.qty+qty);else cart.push({id,qty,size,color});save();toast(`Добавлено в корзину: ${products[id].t}`);}
function total(){return cart.reduce((a,l)=>a+(price(l.id)??0)*l.qty,0);}
// One code per order, checked by the server: a promo code {kind:'promo', option:'discount'|'belt'} ("belt" only with
// an IJF kimono) or a coach code {kind:'coach', option:'coach'} — the coach program discount. Never both.
let promo=store.get('lucky-retail-promo',null);
if(promo&&!(promo.code&&promo.percent>0&&(promo.kind==='coach'?boot.coach:boot.promo)))promo=null;
const hasIjf=lines=>lines.some(l=>products[l.id]?.j);
function promoFor(lines){if(!promo)return null;if(promo.kind==='coach')return {...promo,option:'coach'};return {...promo,kind:'promo',option:promo.option==='belt'&&boot.promo.belt&&hasIjf(lines)?'belt':'discount'};}
const discountOf=(sum,pr)=>pr&&pr.option!=='belt'?Math.round(sum*pr.percent/100):0;
const pct=v=>String(v).replace('.',',');
// Promo codes: a goal per code (promo_insta10 …). Coach codes: one common goal; payouts are tracked by the manager.
function promoGoal(lines){const pr=promoFor(lines);if(pr)goal(pr.kind==='coach'?'coach_code_order':'promo_'+pr.code.toLowerCase());}

// The WhatsApp message: items, articles, options, sums; city, size and payment are agreed in the chat.
function orderText(lines){
 const rows=lines.map((l,i)=>{const p=products[l.id],extra=[l.size&&'размер '+l.size,l.color&&'цвет '+l.color].filter(Boolean).join(', '),v=price(l.id);return `${i+1}. ${label(p)} — ${l.qty} шт.${extra?', '+extra:''} — ${v==null?'цена по запросу':money(v*l.qty)}`;});
 const sum=lines.reduce((a,l)=>a+(price(l.id)??0)*l.qty,0);
 const out=['Здравствуйте! Хочу заказать:',...rows],pr=promoFor(lines);
 if(pr&&pr.option==='coach'){const d=discountOf(sum,pr);out.push(`Сумма: ${money(sum)}`,`Код тренера: ${pr.code} — скидка ${pct(pr.percent)}%: −${money(d)}`,`Итого со скидкой: ${money(sum-d)}`);}
 else if(pr&&pr.option==='discount'){const d=discountOf(sum,pr);out.push(`Сумма: ${money(sum)}`,`Промокод ${pr.code} — скидка ${pct(pr.percent)}%: −${money(d)}`,`Итого со скидкой: ${money(sum-d)}`);}
 else{out.push(`Итого: ${money(sum)}`);if(pr)out.push(`Промокод ${pr.code} — пояс в подарок к кимоно IJF`);}
 out.push('Город, размер и оплату уточним в переписке.');
 const src=[utm.utm_source,utm.utm_campaign].filter(Boolean).join(' / ');if(src)out.push('Источник: '+src);
 return out.join('\n');
}
const waLink=text=>`https://wa.me/${boot.whatsapp}?text=${encodeURIComponent(text)}`;

function renderCart(){
 const empty=cart.length===0;$('cartEmpty').hidden=!empty;$('cartBody').hidden=empty;if(empty)return;
 const list=$('cartLines');list.replaceChildren();
 cart.forEach((l,index)=>{const p=products[l.id],li=document.createElement('li');li.className='cart-line';
  const img=document.createElement('img');img.src=p.i;img.alt='';img.loading='lazy';
  const info=document.createElement('div');info.className='cart-line-info';const t=document.createElement('p');t.className='cart-line-title';t.textContent=p.t;const a=document.createElement('p');a.className='muted';a.textContent=(p.a?p.a+' · ':'')+money(price(l.id))+' / шт.';info.append(t,a);
  const opts=document.createElement('div');opts.className='cart-line-options';
  for(const [key,values,placeholder] of [['size',p.s,'Размер: позже'],['color',p.c,'Цвет']])if(values.length){const sel=document.createElement('select');sel.setAttribute('aria-label',key==='size'?'Размер':'Цвет');sel.append(new Option(placeholder,''));for(const v of values)sel.append(new Option(v,v));sel.value=l[key];sel.addEventListener('change',()=>{l[key]=sel.value;save();renderCart();});opts.append(sel);}
  info.append(opts);
  const qty=document.createElement('div');qty.className='qty';const minus=document.createElement('button');minus.type='button';minus.textContent='−';minus.setAttribute('aria-label','Меньше');const n=document.createElement('span');n.textContent=l.qty;const plus=document.createElement('button');plus.type='button';plus.textContent='+';plus.setAttribute('aria-label','Больше');
  minus.addEventListener('click',()=>{if(l.qty>1)l.qty--;else cart.splice(index,1);save();renderCart();});plus.addEventListener('click',()=>{l.qty=Math.min(999,l.qty+1);save();renderCart();});qty.append(minus,n,plus);
  const remove=document.createElement('button');remove.type='button';remove.className='icon-button';remove.textContent='×';remove.setAttribute('aria-label','Убрать '+p.t);remove.addEventListener('click',()=>{cart.splice(index,1);save();renderCart();});
  li.append(img,info,qty,remove);list.append(li);});
 const sum=total(),pr=promoFor(cart),d=discountOf(sum,pr);$('cartTotal').textContent=money(sum-d);
 const disc=$('cartDiscount');disc.hidden=!pr;
 if(pr)disc.textContent=pr.option==='coach'?`Код тренера ${pr.code}: скидка ${pct(pr.percent)}% — −${money(d)} (без скидки ${money(sum)})`:pr.option==='discount'?`Промокод ${pr.code}: скидка ${pct(pr.percent)}% — −${money(d)} (без скидки ${money(sum)})`:`Промокод ${pr.code}: пояс в подарок к кимоно IJF`;
 renderPromo();
 $('whatsappOrder').href=waLink(orderText(cart));
}
// Promo field: the server checks the code; then the customer picks the discount or (with an IJF kimono) a belt.
function promoStatus(text,kind){const st=$('promoStatus');if(!st)return;st.hidden=!text;st.textContent=text||'';st.className='promo-status'+(kind?' '+kind:'');}
function renderPromo(){
 const box=$('promoChoice');if(!box)return;$('promoForm').hidden=!!promo;box.hidden=!promo;box.replaceChildren();if(!promo)return;
 const pr=promoFor(cart),off=document.createElement('button');off.type='button';off.className='text-button';off.addEventListener('click',()=>{promo=null;store.set('lucky-retail-promo',null);promoStatus('');renderCart();});
 const head=document.createElement('p');head.className='promo-applied';box.append(head);
 if(pr.kind==='coach'){head.textContent=`Код тренера ${promo.code} принят: −${pct(promo.percent)}% на заказ. Не суммируется с другими акциями.`;off.textContent='Убрать код';box.append(off);return;}
 const ijf=boot.promo.belt&&hasIjf(cart);head.textContent=`Промокод ${promo.code} принят. Выберите одно:`;
 const option=(value,text,disabled)=>{const l=document.createElement('label');l.className='promo-option';const r=document.createElement('input');r.type='radio';r.name='promoOption';r.value=value;r.checked=pr.option===value;r.disabled=!!disabled;
  r.addEventListener('change',()=>{promo.option=value;store.set('lucky-retail-promo',promo);renderCart();});l.append(r,' ',text);box.append(l);};
 option('discount',`−${pct(promo.percent)}% на заказ`);
 if(ijf)option('belt','Пояс в подарок к кимоно IJF');else if(boot.promo.belt){const n=document.createElement('p');n.className='muted small';n.textContent='Пояс в подарок — при заказе кимоно IJF.';box.append(n);}
 off.textContent='Убрать промокод';box.append(off);
}
$('promoForm')?.addEventListener('submit',async e=>{e.preventDefault();const input=$('promoCode'),code=input.value.trim();if(!code){input.focus();return;}
 const button=e.currentTarget.querySelector('button');button.disabled=true;promoStatus('Проверяем…');
 try{const r=await fetch('/promo.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'LuckyRetail'},body:JSON.stringify({code})});const data=await r.json().catch(()=>null);
  if(!r.ok||data?.ok!==true)throw Error(data?.error||'Не удалось проверить промокод. Попробуйте ещё раз.');
  const kind=data.kind==='coach'?'coach':'promo';promo={kind,code:data.code,percent:data.percent,option:kind==='coach'?'coach':'discount'};store.set('lucky-retail-promo',promo);input.value='';promoStatus('');goal(kind==='coach'?'coach_code_applied':'promo_applied');renderCart();
 }catch(err){promoStatus(err.message,'error');}finally{button.disabled=false;}});
function openCart(){stat('request_open');renderCart();const d=$('cartDialog');if(!d.open)d.showModal();$('toast').hidden=true;}

let toastTimer=0;function toast(text){$('toastText').textContent=text;$('toast').hidden=false;clearTimeout(toastTimer);toastTimer=setTimeout(()=>$('toast').hidden=true,4000);}

function setCurrency(c){currency=c;document.cookie='lucky_retail_currency='+c+'; Path=/; Max-Age=31536000; SameSite=Lax';
 document.querySelectorAll('[data-currency]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.currency===c)));
 document.querySelectorAll('[data-price-kzt]').forEach(el=>{const v=el.dataset[{KZT:'priceKzt',RUB:'priceRub',USD:'priceUsd'}[c]];if(v)el.textContent=money(Number(v));});
 if($('cartDialog').open)renderCart();}

// Catalog filters: one state, shown in the filter panel (left column on a computer, a sheet on a phone), the quick
// sport row and the active-filter tags. Brand and size are multi-select facets; each facet's counts take the other
// filters into account, so an option never leads to an empty list.
const grid=$('grid');
if(grid){const cards=[...grid.children];
 // A category page holds only its own products: another category, or none, is a different page (SEO, 15.12.2026).
 const scope=grid.dataset.scoped||'';const go=key=>location.assign(key?'/catalog/'+encodeURIComponent(key):'/#catalog');const st={filter:'',sub:[],brands:new Set(),sizes:new Set(),query:'',limit:24,allBrands:false};
 const panel=$('filterPanel'),mq=matchMedia('(max-width:900px)');
 const word=n=>n%10===1&&n%100!==11?'товар':n%10>=2&&n%10<=4&&(n%100<10||n%100>=20)?'товара':'товаров';
 const sizesOf=c=>c.dataset.sizes?c.dataset.sizes.split('|'):[];
 const catsOf=c=>c.dataset.cats.split(' ');
 const inCat=c=>(!st.filter||catsOf(c).includes(st.filter))&&(!st.sub.length||catsOf(c).some(x=>st.sub.includes(x)));
 const okBrand=c=>!st.brands.size||st.brands.has(c.dataset.brand);
 const okSize=c=>!st.sizes.size||sizesOf(c).some(v=>st.sizes.has(v));
 const okQuery=c=>{const q=st.query.trim().toLowerCase().replaceAll('ё','е');return !q||c.dataset.search.replaceAll('ё','е').includes(q);};
 const sizeKey=v=>{const order=['XXS','XS','S','M','L','XL','XXL','XXXL','3XL','4XL'];const i=order.indexOf(String(v).toUpperCase());const n=parseFloat(String(v).replace(',','.'));return i>=0?[1,i]:Number.isFinite(n)?[0,n]:[2,0];};
 const label=(el,text,n)=>{el.replaceChildren();const a=document.createElement('span');a.textContent=text;const b=document.createElement('span');b.className='fp-n';b.textContent=n;el.append(a,b);};
 const subName=()=>{const b=document.querySelector(`.fp-sub[data-sub="${CSS.escape(st.sub.join(' '))}"]`);return b?b.firstElementChild.textContent:'';};
 const catName=()=>{const b=document.querySelector(`.fp-cat[data-filter="${CSS.escape(st.filter)}"]`);return b?b.firstElementChild.textContent:'';};
 function facets(){
  const base=cards.filter(c=>inCat(c)&&okQuery(c));
  const brands=new Map();base.filter(okSize).forEach(c=>{const b=c.dataset.brand;if(b)brands.set(b,(brands.get(b)||0)+1);});
  st.brands.forEach(b=>{if(!brands.has(b))st.brands.delete(b);});
  const bl=[...brands].sort((x,y)=>y[1]-x[1]||x[0].localeCompare(y[0],'ru'));const shown=st.allBrands?bl:bl.filter(([b],i)=>i<8||st.brands.has(b));
  $('brandList').replaceChildren(...shown.map(([b,n])=>{const l=document.createElement('label');l.className='fp-check';const i=document.createElement('input');i.type='checkbox';i.value=b;i.checked=st.brands.has(b);i.addEventListener('change',()=>{i.checked?st.brands.add(b):st.brands.delete(b);st.limit=24;update();});const t=document.createElement('span');t.textContent=b;const k=document.createElement('span');k.className='fp-n';k.textContent=n;l.append(i,t,k);return l;}));
  $('brandMore').hidden=bl.length<=8;$('brandMore').textContent=st.allBrands?'Свернуть':'Показать все '+bl.length;$('brandBlock').hidden=bl.length<2&&!st.brands.size;
  const sizes=new Map();base.filter(okBrand).forEach(c=>new Set(sizesOf(c)).forEach(v=>sizes.set(v,(sizes.get(v)||0)+1)));
  st.sizes.forEach(v=>{if(!sizes.has(v))st.sizes.delete(v);});
  const sl=[...sizes].sort((x,y)=>{const a=sizeKey(x[0]),b=sizeKey(y[0]);return a[0]-b[0]||a[1]-b[1]||x[0].localeCompare(y[0],'ru');});
  $('sizeList').replaceChildren(...sl.map(([v,n])=>{const b=document.createElement('button');b.type='button';b.className='fp-size';b.textContent=v;b.title=n+' '+word(n);b.setAttribute('aria-pressed',String(st.sizes.has(v)));b.addEventListener('click',()=>{st.sizes.has(v)?st.sizes.delete(v):st.sizes.add(v);st.limit=24;update();});return b;}));
  $('sizeBlock').hidden=sl.length<2&&!st.sizes.size;
 }
 function tags(){const out=[];const add=(text,off)=>{const b=document.createElement('button');b.type='button';b.className='tag';b.textContent=text;b.setAttribute('aria-label','Убрать фильтр: '+text);b.addEventListener('click',()=>{if(scope&&off.cat){go(st.sub.length?st.filter:'');return;}off();st.limit=24;update();syncUrl();});out.push(b);};
  if(st.filter)add(catName()+(st.sub.length?' → '+subName():''),Object.assign(()=>{if(st.sub.length)st.sub=[];else st.filter='';},{cat:true}));
  st.brands.forEach(b=>add(b,()=>st.brands.delete(b)));st.sizes.forEach(v=>add('Размер '+v,()=>st.sizes.delete(v)));
  if(out.length>1){const r=document.createElement('button');r.type='button';r.className='tag tag-reset';r.textContent='Сбросить всё';r.addEventListener('click',reset);out.push(r);}
  $('activeFilters').replaceChildren(...out);$('activeFilters').hidden=!out.length;
  const n=(st.filter?1:0)+st.brands.size+st.sizes.size;$('filterBadge').textContent=n;$('filterBadge').hidden=!n;}
 function update(){
  document.querySelectorAll('[data-filter]').forEach(x=>x.setAttribute('aria-pressed',String(x.dataset.filter===st.filter)));
  document.querySelectorAll('.fp-subs').forEach(u=>u.hidden=u.dataset.parent!==st.filter);
  document.querySelectorAll('[data-sub]').forEach(x=>x.setAttribute('aria-pressed',String(x.dataset.sub===st.sub.join(' '))));
  facets();
  const sort=$('sort').value;const visible=cards.filter(c=>inCat(c)&&okBrand(c)&&okSize(c)&&okQuery(c));
  const key=c=>sort==='rank'?Number(c.dataset.rank):Number(c.dataset.price||(sort==='asc'?Infinity:-1));
  visible.sort((a,b)=>sort==='desc'?key(b)-key(a):key(a)-key(b));
  cards.forEach(c=>c.hidden=true);visible.forEach((c,i)=>{grid.append(c);c.hidden=i>=st.limit;});
  $('resultCount').textContent=`${visible.length} ${word(visible.length)}`;$('filterApply').textContent=`Показать ${visible.length} ${word(visible.length)}`;
  $('emptyResult').hidden=visible.length>0;$('showMore').hidden=visible.length<=st.limit;tags();}
 function reset(){if(scope){go('');return;}st.filter='';st.sub=[];st.brands.clear();st.sizes.clear();st.query='';$('search').value='';st.limit=24;update();syncUrl();}
 // On a computer a change in the left column brings the top of the results into view; on a phone the sheet stays open.
 const toTop=()=>{if(!mq.matches){const top=$('activeFilters').closest('.catalog-main').getBoundingClientRect().top;if(top<0)document.getElementById('catalog').scrollIntoView({behavior:'smooth'});}};
 // Each sport and subcategory has its own address /catalog/<id> (shareable, opens with the filter chosen).
 const syncUrl=()=>{const key=st.sub.length?document.querySelector(`.fp-sub[data-sub="${CSS.escape(st.sub.join(' '))}"]`)?.dataset.key:st.filter;const q=new URLSearchParams(location.search);q.delete('sport');const qs=q.toString()?'?'+q:'';
  const path=key?'/catalog/'+encodeURIComponent(key):'/';if(location.pathname!==path)history.replaceState(null,'',path+qs+(path==='/'?'#catalog':''));};
 document.querySelectorAll('[data-filter]').forEach(b=>b.addEventListener('click',()=>{if(scope){if(b.dataset.filter!==scope||st.sub.length)go(b.dataset.filter);return;}st.filter=b.dataset.filter;if(st.filter)stat('category_view',st.filter);st.sub=[];st.limit=24;update();syncUrl();toTop();}));
 document.querySelectorAll('[data-sub]').forEach(b=>b.addEventListener('click',()=>{if(scope){go(st.sub.join(' ')===b.dataset.sub?st.filter:b.dataset.key);return;}const v=b.dataset.sub.split(' ');st.sub=st.sub.join(' ')===b.dataset.sub?[]:v;st.limit=24;update();syncUrl();toTop();}));
 $('brandMore').addEventListener('click',()=>{st.allBrands=!st.allBrands;facets();});
 $('filterReset').addEventListener('click',reset);
 $('search').addEventListener('input',e=>{st.query=e.target.value;st.limit=24;update();});$('sort').addEventListener('change',update);
 $('showMore').addEventListener('click',()=>{st.limit+=24;update();});
 // Phone: the panel opens as a full-screen sheet; Escape, × and "Показать N товаров" close it.
 let opener=null;const open=()=>{opener=document.activeElement;panel.classList.add('open');document.body.classList.add('sheet-open');$('filterOpen').setAttribute('aria-expanded','true');panel.setAttribute('role','dialog');panel.setAttribute('aria-modal','true');$('filterClose').focus();};
 const close=()=>{if(!panel.classList.contains('open'))return;panel.classList.remove('open');document.body.classList.remove('sheet-open');$('filterOpen').setAttribute('aria-expanded','false');panel.removeAttribute('role');panel.removeAttribute('aria-modal');(opener||$('filterOpen')).focus();if(mq.matches)$('activeFilters').closest('.catalog-main').scrollIntoView();};
 $('filterOpen').addEventListener('click',open);$('filterClose').addEventListener('click',close);$('filterApply').addEventListener('click',close);
 document.addEventListener('keydown',e=>{if(e.key==='Escape')close();});mq.addEventListener('change',()=>{if(!mq.matches)close();});
 const pick=id=>{const chip=document.querySelector(`[data-filter="${CSS.escape(id)}"]`);if(chip)chip.click();};
 // Sport cards: filter the catalog in place and scroll to it; old links /?sport=<id> still open with the filter applied.
 document.querySelectorAll('[data-sport]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();pick(a.dataset.sport);document.getElementById('catalog').scrollIntoView({behavior:'smooth'});}));
 const initial=new URLSearchParams(location.search).get('sport');
 if(grid.dataset.initSport){st.filter=grid.dataset.initSport;st.sub=grid.dataset.initSub?grid.dataset.initSub.split(' '):[];update();}else if(initial)pick(initial);else update();}

// Product page: optional size/color, quantity, add to cart, buy in WhatsApp.
const page=document.querySelector('[data-product]');
const chosen={size:'',color:''};
document.querySelectorAll('[data-option]').forEach(group=>group.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;const key=group.dataset.option,v=b.dataset[key];chosen[key]=chosen[key]===v?'':v;group.querySelectorAll('button').forEach(x=>x.setAttribute('aria-pressed',String(x.dataset[key]===chosen[key])));}));
document.querySelectorAll('[data-qty]').forEach(b=>b.addEventListener('click',()=>{const q=$('qty');q.value=Math.max(1,Math.min(999,(Number(q.value)||1)+Number(b.dataset.qty)));}));
const pageQty=()=>Math.max(1,Math.min(999,Math.round(Number($('qty')?.value)||1)));
document.addEventListener('click',e=>{const b=e.target.closest('[data-add]');if(!b)return;const id=b.dataset.add;if(!products[id]?.p)return;stat('cart_add',id);
 if(b.hasAttribute('data-with-options'))add(id,pageQty(),chosen.size,chosen.color);else add(id);b.textContent='В корзине ✓';setTimeout(()=>b.textContent='В корзину',1800);});
$('buyWhatsapp')?.addEventListener('click',e=>{const id=e.currentTarget.dataset.buy,lines=[{id,qty:pageQty(),size:chosen.size,color:chosen.color}];e.currentTarget.href=waLink(orderText(lines));goal('whatsapp_order');promoGoal(lines);});

// Product page gallery: a thumbnail tap shows that photo in the large slot.
document.querySelector('.product-gallery')?.addEventListener('click',e=>{const img=e.target.closest('img'),main=e.currentTarget.querySelector('img');if(!img||img===main)return;const src=main.src;main.src=img.src;img.src=src;});
$('cartButton').addEventListener('click',openCart);$('toastOpen').addEventListener('click',openCart);
$('cartClose').addEventListener('click',()=>$('cartDialog').close());
$('cartDialog').addEventListener('click',e=>{if(e.target===$('cartDialog')||e.target.closest('[data-close-cart]'))$('cartDialog').close();});
$('whatsappOrder').addEventListener('click',()=>{$('whatsappOrder').href=waLink(orderText(cart));goal('whatsapp_order');promoGoal(cart);});
document.querySelectorAll('[data-currency]').forEach(b=>b.addEventListener('click',()=>setCurrency(b.dataset.currency)));

// No WhatsApp: name + phone/Telegram; the server rebuilds titles and prices from its own catalog.
const form=$('retailLeadForm');let requestId=crypto.randomUUID(),sending=false;
form.addEventListener('input',()=>{if(!sending)requestId=crypto.randomUUID();});
form.addEventListener('submit',async e=>{e.preventDefault();if(sending)return;const status=$('leadStatus');
 if(!form.elements.contact.value.trim()){form.elements.contact.focus();status.hidden=false;status.className='lead-status error';status.textContent='Укажите телефон или Telegram.';return;}
 if(!form.elements.consent.checked){status.hidden=false;status.className='lead-status error';status.textContent='Отметьте согласие на обработку данных.';return;}
 sending=true;const button=form.querySelector('button[type=submit]');button.disabled=true;status.hidden=false;status.className='lead-status';status.textContent='Отправляем…';
 const body={name:form.elements.name.value,contact:form.elements.contact.value,consent:true,website:form.elements.website.value,currency,items:cart.map(l=>({id:l.id,qty:l.qty,size:l.size,color:l.color})),promo:(p=>p?{code:p.code,option:p.option}:null)(promoFor(cart)),page:location.origin+location.pathname,utm,requestId};
 try{const r=await fetch('/retail-leads.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'LuckyRetail'},body:JSON.stringify(body)});const data=await r.json().catch(()=>null);
  if(!r.ok||data?.ok!==true)throw Error(data?.error||'Не удалось отправить. Напишите нам в WhatsApp или Telegram.');
  stat('request_copy');status.className='lead-status success';status.textContent='Заказ отправлен! Менеджер свяжется с вами в рабочее время.';goal('retail_lead_sent');promoGoal(cart);cart=[];save();form.reset();requestId=crypto.randomUUID();
 }catch(err){status.className='lead-status error';status.textContent=err.message;}finally{sending=false;button.disabled=false;}});

save();if(currency!=='KZT')setCurrency(currency);

// Sports row: arrow buttons for mouse users, shown only when the row overflows.
(()=>{const row=document.querySelector('.sports-grid'),nav=document.querySelector('.sports-nav');if(!row||!nav)return;
 const [back,next]=nav.querySelectorAll('button');
 const sync=()=>{const over=row.scrollWidth>row.clientWidth+4;nav.hidden=!over||matchMedia('(max-width:640px)').matches;back.disabled=row.scrollLeft<=4;next.disabled=row.scrollLeft+row.clientWidth>=row.scrollWidth-4;};
 nav.addEventListener('click',e=>{const b=e.target.closest('[data-sports-scroll]');if(b)row.scrollBy({left:Number(b.dataset.sportsScroll)*Math.max(200,row.clientWidth*0.8)});});
 row.addEventListener('scroll',sync,{passive:true});addEventListener('resize',sync);sync();})();

// "Подобрать размер по росту": the size whose height range holds the height; on a border of two sizes — the larger one
// (kimono shrinks 3–5%). The weight, if given, narrows the choice or adds a note. On a product page the size can be chosen.
document.querySelectorAll('[data-size-picker]').forEach(box=>{
 const {rows,own}=JSON.parse(box.dataset.sizePicker),out=box.querySelector('.sp-result');
 const h=box.querySelector('[data-sp=height]'),w=box.querySelector('[data-sp=weight]');let shown=false;
 const esc=s=>String(s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
 const ask=t=>`<a href="${waLink('Здравствуйте! Помогите подобрать размер кимоно. '+t)}" target="_blank" rel="noopener" data-goal="size_picker_whatsapp">Спросить в WhatsApp</a>`;
 function render(){
  const height=Number(h.value),weight=Number(w.value)||0;
  if(!(height>=80&&height<=230)){out.hidden=true;return;}
  const facts=`Рост ${height} см${weight?', вес '+weight+' кг':''}.`;
  const first=rows[0],last=rows[rows.length-1];
  let m=rows.map((r,i)=>({r,i})).filter(x=>height>=x.r[1]&&height<=x.r[2]);
  if(!m.length){out.hidden=false;out.innerHTML=`<p>${height<first[1]?'Рост меньше самого маленького размера ('+esc(first[0])+')':'Рост больше самого большого размера ('+esc(last[0])+')'} — подскажем вариант. ${ask(facts)}</p>`;return;}
  const byHeight=m.length;
  if(weight){const mw=m.filter(x=>weight>=x.r[3]&&weight<=x.r[4]);if(mw.length)m=mw;}
  m.sort((a,b)=>Math.abs(height-(a.r[1]+a.r[2])/2)-Math.abs(height-(b.r[1]+b.r[2])/2)||b.i-a.i);
  const best=m[0].r,missing=own.length&&!own.includes(best[0]);
  let html=`<p class="sp-size">Ваш размер: <b>${esc(best[0])}</b>${best[5]?' <span class="muted">('+esc(best[5])+')</span>':''}</p>`;
  if(byHeight>1&&m.length===byHeight&&m[0].i>Math.min(...m.map(x=>x.i)))html+='<p>Рост на границе двух размеров — берём больший: после стирки кимоно садится на 3–5%.</p>';
  const alt=m.slice(1).filter(x=>x.r[5]||(height>x.r[1]&&height<x.r[2]));if(alt.length)html+=`<p>Также подойдёт: ${alt.map(x=>esc(x.r[0])+(x.r[5]?' — '+esc(x.r[5]):'')).join('; ')}.</p>`;
  if(weight&&(weight>best[4]||weight<best[3]))html+=`<p>По весу размер может быть ${weight>best[4]?'тесноват':'свободным'} — уточним в WhatsApp.</p>`;
  if(missing)html+='<p>Этого размера нет в этой модели — подскажем похожую модель.</p>';
  else if(own.length&&document.querySelector(`[data-option=size] [data-size="${CSS.escape(best[0])}"]`))html+=`<button type="button" class="button button-small" data-sp-choose="${esc(best[0])}">Выбрать размер ${esc(best[0])}</button>`;
  html+=`<p class="sp-ask">Сомневаетесь? ${ask(facts+' Предложили размер '+best[0]+'.')}</p>`;
  out.innerHTML=html;out.hidden=false;
  if(!shown){shown=true;goal('size_picker_used');}
 }
 h.addEventListener('input',render);w.addEventListener('input',render);
 out.addEventListener('click',e=>{const b=e.target.closest('[data-sp-choose]');if(!b)return;const chip=document.querySelector(`[data-option=size] [data-size="${CSS.escape(b.dataset.spChoose)}"]`);
  if(chip&&chip.getAttribute('aria-pressed')!=='true')chip.click();b.textContent='Размер '+b.dataset.spChoose+' выбран ✓';chip?.closest('.option')?.scrollIntoView({behavior:'smooth',block:'center'});});
});

// "Помощь": a small panel with short answers and WhatsApp; closes on ×, Escape or a click outside.
(()=>{const btn=$('helpButton'),panel=$('helpPanel');if(!btn||!panel)return;
 const set=open=>{panel.hidden=!open;btn.setAttribute('aria-expanded',String(open));if(open){goal('help_open');$('helpClose').focus();}};
 btn.addEventListener('click',()=>set(panel.hidden));$('helpClose').addEventListener('click',()=>{set(false);btn.focus();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden){set(false);btn.focus();}});
 document.addEventListener('click',e=>{if(!panel.hidden&&!panel.contains(e.target)&&!btn.contains(e.target))set(false);});
 panel.addEventListener('toggle',e=>{if(e.target.open)panel.querySelectorAll('details').forEach(d=>{if(d!==e.target)d.open=false;});},true);})();
