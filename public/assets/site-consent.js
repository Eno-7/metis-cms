(() => {
 const {notice,policy}=document.currentScript.dataset;
 const previous=document.cookie.split('; ').find(s=>s.startsWith('metis_consent='))?.split('=')[1];
 window.dataLayer=window.dataLayer||[];
 function consent(){window.dataLayer.push(arguments)}
 consent('consent','default',{analytics_storage:'denied',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});
 if(previous==='analytics') consent('consent','update',{analytics_storage:'granted'});
 document.addEventListener('DOMContentLoaded',()=>{
  const box=document.createElement('aside');
  box.id='mt-consent';
  box.setAttribute('aria-label','Çerez tercihleri');
  function button(label,action){
   const b=document.createElement('button'); b.type='button'; b.textContent=label;b.onclick=action;box.append(b);
  }
  function save(value){
   document.cookie='metis_consent='+value+'; Path=/; Max-Age=15552000; SameSite=Lax'+(location.protocol==='https:'?'; Secure':'');
   if(value==='necessary'){
    document.cookie.split('; ').map(c=>c.split('=')[0]).filter(k=>/^_ga($|_)/.test(k)).forEach(k=>{
     document.cookie=k+'=; Max-Age=0; Path=/';
     const parts=location.hostname.split('.');
     while(parts.length>1){document.cookie=k+'=; Max-Age=0; Path=/; Domain='+parts.join('.');parts.shift()}
    });
   }
   location.reload();
  }
  function open(){
   box.replaceChildren();
   const p=document.createElement('p');p.textContent=notice+' ';
   const link=document.createElement('a');link.href=policy;link.textContent='Ayrıntılar';p.append(link);box.append(p);
   button('Yalnızca gerekli',()=>save('necessary'));
   button('Analize izin ver',()=>save('analytics'));
  }
  if(['analytics','necessary'].includes(previous))button('Çerez tercihleri',open);else open();
  document.body.append(box);
 });
})();
