const pending=new Set(),sent=new Set();let counter=null;
const disabled=navigator.doNotTrack==='1'||navigator.globalPrivacyControl===true;
function flush(){if(!counter||disabled)return;for(const id of pending){if(!sent.has(id)){window.ym(counter,'reachGoal','lead_sent');sent.add(id);}pending.delete(id);}}
window.addEventListener('lucky:lead-sent',e=>{if(disabled||typeof e.detail?.requestId!=='string')return;pending.add(e.detail.requestId);flush();});
if(!disabled)fetch('/site-settings.php',{cache:'no-store'}).then(r=>r.ok?r.json():null).then(data=>{
 if(!/^[1-9][0-9]{0,11}$/.test(data?.metrikaId||''))return;counter=Number(data.metrikaId);
 window.ym=window.ym||function(){(window.ym.a=window.ym.a||[]).push(arguments);};window.ym.l=Date.now();
 const script=document.createElement('script');script.async=true;script.src='https://mc.yandex.ru/metrika/tag.js';document.head.append(script);
 // Webvisor on (owner, 13.12.2026); typed text in form fields is never recorded (ym-disable-keys).
 document.querySelectorAll('input,textarea').forEach(e=>e.classList.add('ym-disable-keys'));new MutationObserver(()=>document.querySelectorAll('input,textarea').forEach(e=>e.classList.add('ym-disable-keys'))).observe(document.body,{childList:true,subtree:true});
 window.ym(counter,'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:true});flush();
}).catch(()=>{});
// Buttons and links with data-goal (e.g. partner_whatsapp, partner_telegram, club_uniform_*) are Metrika goals.
document.addEventListener('click',e=>{const goal=e.target.closest?.('[data-goal]')?.dataset.goal;if(goal&&/^[a-z0-9_]{1,40}$/.test(goal)&&counter&&!disabled)window.ym(counter,'reachGoal',goal);});
