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
if(/^[1-9][0-9]{0,11}$/.test(String(boot.metrikaId||''))&&!dnt){window.ym=window.ym||function(){(window.ym.a=window.ym.a||[]).push(arguments);};window.ym.l=Date.now();const s=document.createElement('script');s.async=true;s.src='https://mc.yandex.ru/metrika/tag.js';document.head.append(s);window.ym(Number(boot.metrikaId),'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:false});}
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
function openCart(){renderCart();const d=$('cartDialog');if(!d.open)d.showModal();$('toast').hidden=true;}

let toastTimer=0;function toast(text){$('toastText').textContent=text;$('toast').hidden=false;clearTimeout(toastTimer);toastTimer=setTimeout(()=>$('toast').hidden=true,4000);}

function setCurrency(c){currency=c;document.cookie='lucky_retail_currency='+c+'; Path=/; Max-Age=31536000; SameSite=Lax';
 document.querySelectorAll('[data-currency]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.currency===c)));
 document.querySelectorAll('[data-price-kzt]').forEach(el=>{const v=el.dataset[{KZT:'priceKzt',RUB:'priceRub',USD:'priceUsd'}[c]];if(v)el.textContent=money(Number(v));});
 if($('cartDialog').open)renderCart();}

// Catalog: sport chips, subcategory chips, brand and size, search, sort, show more.
const grid=$('grid');
if(grid){const cards=[...grid.children];let filter='',sub=[],brand='',size='',query='',limit=24;
 const sizesOf=c=>c.dataset.sizes?c.dataset.sizes.split('|'):[];
 const inCat=c=>(!filter||c.dataset.cats.split(' ').includes(filter))&&(!sub.length||c.dataset.cats.split(' ').some(x=>sub.includes(x)));
 const sizeKey=v=>{const n=parseFloat(String(v).replace(',','.'));const order=['XXS','XS','S','M','L','XL','XXL','XXXL','3XL','4XL'];const i=order.indexOf(String(v).toUpperCase());return i>=0?[1,i]:Number.isFinite(n)?[0,n]:[2,0];};
 // Brand and size lists follow the chosen sport/subcategory so the owner's customers never pick an empty combination.
 const options=(select,values,current,all)=>{select.replaceChildren(new Option(all,''),...values.map(([v,n])=>new Option(`${v} (${n})`,v)));select.value=values.some(([v])=>v===current)?current:'';return select.value;};
 const refreshSelects=()=>{const base=cards.filter(inCat);
  const brands=new Map();base.forEach(c=>{const b=c.dataset.brand;if(b)brands.set(b,(brands.get(b)||0)+1);});
  brand=options($('brandFilter'),[...brands].sort((x,y)=>y[1]-x[1]||x[0].localeCompare(y[0],'ru')),brand,'Все бренды');
  const sizes=new Map();base.filter(c=>!brand||c.dataset.brand===brand).forEach(c=>new Set(sizesOf(c)).forEach(v=>sizes.set(v,(sizes.get(v)||0)+1)));
  size=options($('sizeFilter'),[...sizes].sort((x,y)=>{const a=sizeKey(x[0]),b=sizeKey(y[0]);return a[0]-b[0]||a[1]-b[1]||x[0].localeCompare(y[0],'ru');}),size,'Все размеры');
  $('sizeFilter').closest('label').hidden=sizes.size<2;$('brandFilter').closest('label').hidden=brands.size<2;};
 const apply=()=>{const q=query.trim().toLowerCase().replaceAll('ё','е');const sort=$('sort').value;
  const visible=cards.filter(c=>inCat(c)&&(!brand||c.dataset.brand===brand)&&(!size||sizesOf(c).includes(size))&&(!q||c.dataset.search.replaceAll('ё','е').includes(q)));
  const key=c=>sort==='rank'?Number(c.dataset.rank):Number(c.dataset.price||(sort==='asc'?Infinity:-1));
  visible.sort((a,b)=>sort==='desc'?key(b)-key(a):key(a)-key(b));
  cards.forEach(c=>c.hidden=true);visible.forEach((c,i)=>{grid.append(c);c.hidden=i>=limit;});
  $('resultCount').textContent=`${visible.length} ${visible.length%10===1&&visible.length%100!==11?'товар':visible.length%10>=2&&visible.length%10<=4&&(visible.length%100<10||visible.length%100>=20)?'товара':'товаров'}`;
  $('emptyResult').hidden=visible.length>0;$('showMore').hidden=visible.length<=limit;
  $('resetFilters').hidden=!(filter||sub.length||brand||size||q);};
 const pressSub=b=>document.querySelectorAll('[data-sub]').forEach(x=>x.setAttribute('aria-pressed',String(b?x===b:x.dataset.sub==='')));
 document.querySelectorAll('[data-filter]').forEach(b=>b.addEventListener('click',()=>{filter=b.dataset.filter;sub=[];limit=24;document.querySelectorAll('[data-filter]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));
  document.querySelectorAll('.chips-sub').forEach(r=>r.hidden=r.dataset.parent!==filter);pressSub(null);refreshSelects();apply();}));
 document.querySelectorAll('[data-sub]').forEach(b=>b.addEventListener('click',()=>{sub=b.dataset.sub?b.dataset.sub.split(' '):[];limit=24;pressSub(b);refreshSelects();apply();}));
 $('brandFilter').addEventListener('change',e=>{brand=e.target.value;limit=24;refreshSelects();apply();});
 $('sizeFilter').addEventListener('change',e=>{size=e.target.value;limit=24;apply();});
 $('resetFilters').addEventListener('click',()=>{brand='';size='';query='';$('search').value='';const all=document.querySelector('[data-filter=""]');if(all)all.click();});
 $('search').addEventListener('input',e=>{query=e.target.value;limit=24;apply();});$('sort').addEventListener('change',apply);
 $('showMore').addEventListener('click',()=>{limit+=24;apply();});
 const pick=id=>{const chip=document.querySelector(`[data-filter="${CSS.escape(id)}"]`);if(chip)chip.click();};
 // Sport cards: filter the catalog in place and scroll to it; /?sport=<id> opens with the filter applied.
 document.querySelectorAll('[data-sport]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();pick(a.dataset.sport);history.replaceState(null,'','/?sport='+encodeURIComponent(a.dataset.sport)+'#catalog');document.getElementById('catalog').scrollIntoView({behavior:'smooth'});}));
 const initial=new URLSearchParams(location.search).get('sport');if(initial)pick(initial);else{refreshSelects();apply();}}

// Product page: optional size/color, quantity, add to cart, buy in WhatsApp.
const page=document.querySelector('[data-product]');
const chosen={size:'',color:''};
document.querySelectorAll('[data-option]').forEach(group=>group.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;const key=group.dataset.option,v=b.dataset[key];chosen[key]=chosen[key]===v?'':v;group.querySelectorAll('button').forEach(x=>x.setAttribute('aria-pressed',String(x.dataset[key]===chosen[key])));}));
document.querySelectorAll('[data-qty]').forEach(b=>b.addEventListener('click',()=>{const q=$('qty');q.value=Math.max(1,Math.min(999,(Number(q.value)||1)+Number(b.dataset.qty)));}));
const pageQty=()=>Math.max(1,Math.min(999,Math.round(Number($('qty')?.value)||1)));
document.addEventListener('click',e=>{const b=e.target.closest('[data-add]');if(!b)return;const id=b.dataset.add;if(!products[id]?.p)return;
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
  status.className='lead-status success';status.textContent='Заказ отправлен! Менеджер свяжется с вами в рабочее время.';goal('retail_lead_sent');promoGoal(cart);cart=[];save();form.reset();requestId=crypto.randomUUID();
 }catch(err){status.className='lead-status error';status.textContent=err.message;}finally{sending=false;button.disabled=false;}});

save();if(currency!=='KZT')setCurrency(currency);

// Sports row: arrow buttons for mouse users, shown only when the row overflows.
(()=>{const row=document.querySelector('.sports-grid'),nav=document.querySelector('.sports-nav');if(!row||!nav)return;
 const [back,next]=nav.querySelectorAll('button');
 const sync=()=>{const over=row.scrollWidth>row.clientWidth+4;nav.hidden=!over||matchMedia('(max-width:640px)').matches;back.disabled=row.scrollLeft<=4;next.disabled=row.scrollLeft+row.clientWidth>=row.scrollWidth-4;};
 nav.addEventListener('click',e=>{const b=e.target.closest('[data-sports-scroll]');if(b)row.scrollBy({left:Number(b.dataset.sportsScroll)*Math.max(200,row.clientWidth*0.8)});});
 row.addEventListener('scroll',sync,{passive:true});addEventListener('resize',sync);sync();})();
