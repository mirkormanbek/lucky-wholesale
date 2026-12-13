// Visitor statistics for luckysport.kz: same events and privacy rules as the wholesale site (public/traffic.js),
// stored separately (traffic-retail-state.json). No cookies, customer details or full URLs.
// https://luckysport.kz/?notrack=1 excludes this browser (owner's own visits), ?notrack=0 counts it again.
const endpoint="/traffic.php";
let memory=null;
const clean=v=>typeof v==="string"&&/^[\p{L}\p{N}_.-]{1,64}$/u.test(v)&&!/[0-9]{7,}/.test(v)?v:"";
try{const n=new URL(location.href).searchParams.get("notrack");if(n==="1"){localStorage.setItem("lucky-traffic-excluded","1");localStorage.removeItem("lucky-traffic-session");}else if(n==="0")localStorage.setItem("lucky-traffic-excluded","0");}catch{}
function session(){
 const now=Date.now();let value=memory;try{value=JSON.parse(localStorage.getItem("lucky-traffic-session")||"null")||value;}catch{}
 if(!value||!/^[-a-z0-9]{20,64}$/i.test(value.id)||now-value.at>1800000){
  const q=new URL(location.href).searchParams;let ref="";try{const u=new URL(document.referrer);if(u.hostname!==location.hostname)ref=u.hostname.toLowerCase();}catch{}
  value={id:crypto.randomUUID(),at:now,source:clean(q.get("utm_source"))||(ref&&/^[a-z0-9.-]{1,100}$/.test(ref)?ref:"direct"),medium:clean(q.get("utm_medium")),campaign:clean(q.get("utm_campaign"))};
 }
 value.at=now;memory=value;try{localStorage.setItem("lucky-traffic-session",JSON.stringify(value));}catch{}return value;
}
export function track(event,id=""){
 try{
  if(navigator.doNotTrack==="1"||navigator.globalPrivacyControl===true||localStorage.getItem("lucky-traffic-excluded")==="1")return;
  const s=session();const body={event,id,session:s.id,source:s.source,medium:s.medium,campaign:s.campaign,device:/iPad|Tablet/i.test(navigator.userAgent)?"tablet":/Mobi|Android/i.test(navigator.userAgent)?"mobile":"desktop"};
  fetch(endpoint,{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-Requested-With":"LuckyTraffic"},body:JSON.stringify(body),keepalive:true}).catch(()=>{});
 }catch{} // Statistics must never interrupt shopping.
}
track("page_view");
const product=document.querySelector("[data-product]")?.dataset.product;if(product&&/^[a-zA-Z0-9_-]{1,100}$/.test(product))track("product_view",product);
document.addEventListener("click",e=>{const a=e.target.closest?.("a[href]");if(!a)return;try{const u=new URL(a.href);if(u.hostname==="wa.me"||u.hostname==="api.whatsapp.com")track("whatsapp_click");}catch{}});
