'use strict';
document.addEventListener('DOMContentLoaded', () => {
  const q=(s,p=document)=>p.querySelector(s), qa=(s,p=document)=>[...p.querySelectorAll(s)];
  const splash=q('[data-splash-url]'); if(splash) setTimeout(()=>location.replace(splash.dataset.splashUrl),1500);
  q('[data-password]')?.addEventListener('click',e=>{const p=q('#password'); p.type=p.type==='password'?'text':'password'; e.currentTarget.setAttribute('aria-label',p.type==='password'?'Tampilkan password':'Sembunyikan password');});
  q('[data-forgot]')?.addEventListener('click',()=>{const p=q('[data-forgot-message]');p.hidden=!p.hidden;});
  qa('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault();}));
  q('[data-print]')?.addEventListener('click',()=>window.print());
  const timer=q('[data-timer]');
  if(timer){
    const origin=Date.now(), initial=Math.max(0,Number(timer.dataset.server)-Number(timer.dataset.in)), target=Number(timer.dataset.target);
    const fmt=n=>[Math.floor(n/3600),Math.floor(n/60)%60,n%60].map(x=>String(x).padStart(2,'0')).join(':');
    const tick=()=>{const elapsed=initial+Math.floor((Date.now()-origin)/1000);q('[data-elapsed]').textContent=fmt(elapsed);q('[data-target-display]').textContent=fmt(target);q('[data-progress]').style.width=Math.min(100,target?elapsed/target*100:100)+'%';};
    tick();setInterval(tick,1000);
  }
  const sim=q('[data-simulation-select]'), form=q('[data-attendance]');
  if(sim){
    const change=()=>{const d=Number(sim.value);q('#distance-input').value=sim.value;q('[data-distance-text]').textContent='Anda berada '+d.toLocaleString('id-ID')+' m dari lokasi kerja · '+(d<=Number(sim.dataset.radius)?'Dalam radius':'Di luar radius');q('[data-user-dot]').classList.toggle('far',d>Number(sim.dataset.radius));q('[data-coordinates]').textContent='(simulasi '+(Number(form.dataset.outletLat)+d/111195).toFixed(7)+', '+Number(form.dataset.outletLon).toFixed(7)+')';};
    sim.addEventListener('change',change);change();
  }
  let zoom=1;qa('[data-zoom]').forEach(btn=>btn.addEventListener('click',()=>{zoom=Math.min(2.4,Math.max(.8,zoom+Number(btn.dataset.zoom)*.2));q('[data-map-world]').style.transform='scale('+zoom+')';}));
  let gpsReady=false;
  function error(message){const el=q('[data-location-error]');if(el){el.textContent=message;el.hidden=false;}const label=q('[data-distance-text]');if(label)label.textContent=message;}
  function getGPS(next){
    if(!navigator.geolocation){error('GPS tidak tersedia pada browser ini. Gunakan HTTPS atau localhost.');return;}
    q('[data-distance-text]').textContent='Memeriksa GPS…';
    navigator.geolocation.getCurrentPosition(pos=>{
      const c=pos.coords; ['latitude','longitude','accuracy'].forEach(k=>form.elements[k].value=c[k]);q('[data-coordinates]').textContent='('+c.latitude.toFixed(7)+', '+c.longitude.toFixed(7)+')';const rad=n=>n*Math.PI/180; const dLat=rad(c.latitude-Number(form.dataset.outletLat)),dLon=rad(c.longitude-Number(form.dataset.outletLon));const a=Math.sin(dLat/2)**2+Math.cos(rad(c.latitude))*Math.cos(rad(Number(form.dataset.outletLat)))*Math.sin(dLon/2)**2; const d=Math.round(6371000*2*Math.asin(Math.sqrt(Math.min(1,a))));q('[data-distance-text]').textContent='Jarak GPS '+d.toLocaleString('id-ID')+' m · akurasi '+Math.round(c.accuracy)+' m · '+(d<=Number(form.dataset.radius)?'Dalam radius':'Di luar radius')+'. Server akan memvalidasi ulang.';q('[data-user-dot]').classList.toggle('far',d>Number(form.dataset.radius));q('[data-location-error]').hidden=true;gpsReady=true;if(next)next();
    },()=>error('Lokasi gagal dibaca. Periksa izin GPS, koneksi dan HTTPS.'),{enableHighAccuracy:true,timeout:15000,maximumAge:0});
  }
  q('[data-gps]')?.addEventListener('click',()=>getGPS());
  if(form)form.addEventListener('submit',e=>{
    if(!navigator.onLine){e.preventDefault();error('Anda offline. Presensi belum disimpan.');return;}
    if(form.dataset.simulation==='0'&&!gpsReady){e.preventDefault();getGPS(()=>form.requestSubmit());return;}
    if(!confirm('Konfirmasi '+(form.action.endsWith('check-out')?'Check Out':'Check In')+'?')){e.preventDefault();gpsReady=false;return;}
    q('button[type=submit]',form).disabled=true;
  });
  const request=q('[data-request-type]'), fields=q('[data-correction-fields]');
  if(request&&fields){const sync=()=>{const show=request.value==='koreksi';fields.hidden=!show;qa('input',fields).forEach(x=>{x.required=show;x.disabled=!show;});};request.addEventListener('change',sync);sync();}
  const offline=q('.offline-indicator');const status=()=>{offline.hidden=navigator.onLine;};window.addEventListener('online',status);window.addEventListener('offline',status);if(offline)status();
  let promptEvent;window.addEventListener('beforeinstallprompt',e=>{e.preventDefault();promptEvent=e;qa('[data-install]').forEach(b=>b.hidden=false);});
  qa('[data-install]').forEach(b=>b.addEventListener('click',async()=>{if(promptEvent){await promptEvent.prompt();await promptEvent.userChoice;promptEvent=null;qa('[data-install]').forEach(x=>x.hidden=true);}}));
  window.addEventListener('appinstalled',()=>qa('[data-install]').forEach(b=>b.hidden=true));
  if('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('/service-worker.js').catch(e=>console.warn('Service worker tidak terpasang:',e));
});
