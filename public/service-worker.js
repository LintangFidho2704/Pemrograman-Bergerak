// Cache hanya file publik statis. Navigasi dan transaksi selalu melalui Laravel.
const CACHE='coffee-static-v1';
const ASSETS=['/offline.html','/css/app.css','/js/app.js','/icons/logo.png','/icons/icon-192.png','/icons/icon-512.png','/manifest.json','/fonts/dm-400.ttf','/fonts/dm-500.ttf','/fonts/dm-600.ttf','/fonts/dm-700.ttf'];
self.addEventListener('install',event=>event.waitUntil(caches.open(CACHE).then(c=>c.addAll(ASSETS)).then(()=>self.skipWaiting())));
self.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('coffee-static-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',event=>{
 const req=event.request;const url=new URL(req.url);
 if(req.method!=='GET'||url.origin!==location.origin)return;
 if(ASSETS.includes(url.pathname)&&!url.search){event.respondWith(caches.match(req).then(hit=>hit||fetch(req)));return;}
 if(req.mode==='navigate')event.respondWith(fetch(req).catch(()=>caches.match('/offline.html')));
});
