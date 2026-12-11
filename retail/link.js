// Links page: Yandex Metrika (retail counter) with a goal per button. Do Not Track respected; no personal data.
(()=>{const id=String(JSON.parse(document.getElementById('linkBoot').textContent).metrikaId||'');
 const dnt=navigator.doNotTrack==='1'||navigator.globalPrivacyControl===true;if(!/^[1-9][0-9]{0,11}$/.test(id)||dnt)return;
 window.ym=window.ym||function(){(window.ym.a=window.ym.a||[]).push(arguments);};window.ym.l=Date.now();
 const s=document.createElement('script');s.async=true;s.src='https://mc.yandex.ru/metrika/tag.js';document.head.append(s);
 window.ym(Number(id),'init',{clickmap:true,trackLinks:true,accurateTrackBounce:true,webvisor:false});
 document.addEventListener('click',e=>{const a=e.target.closest('[data-goal]');if(a)window.ym(Number(id),'reachGoal',a.dataset.goal);});})();
