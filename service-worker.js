const VERSION='wes-pwa-v2';
const STATIC_CACHE=VERSION+'-static';
const PRIVATE_CACHE=VERSION+'-offline-app';
const BASE=new URL('./',self.registration.scope);
const AUTH_MARKER=new URL('__wes_offline_authorized__',BASE).href;
const PRIVATE_SHELL=new URL('index.html',BASE).href;
const OFFLINE_PAGE=new URL('offline.html',BASE).href;
const PRECACHE=[
  'offline.html',
  'manifest.webmanifest',
  'css/styles.css',
  'css/mobile.css',
  'css/login.css',
  'js/app.js',
  'js/currency.js',
  'js/mobile-panels.js',
  'js/receipt-scan.js',
  'js/pwa.js',
  'assets/branding/wes-app-180.png',
  'assets/branding/wes-app-192.png',
  'assets/branding/wes-app-512.png',
  'assets/branding/wes-budget-favicon.png',
  'assets/branding/wes-budget-wordmark.svg',
  'assets/branding/wes-budget-wordmark-light.svg',
  'assets/branding/wes-toucan-icon.png'
].map(path=>new URL(path,BASE).href);

self.addEventListener('install',event=>{
  event.waitUntil((async()=>{
    const cache=await caches.open(STATIC_CACHE);
    await cache.addAll(PRECACHE);
    await self.skipWaiting();
  })());
});

self.addEventListener('activate',event=>{
  event.waitUntil((async()=>{
    const keep=new Set([STATIC_CACHE,PRIVATE_CACHE]);
    const names=await caches.keys();
    await Promise.all(names.filter(name=>name.startsWith('wes-pwa-')&&!keep.has(name)).map(name=>caches.delete(name)));
    await self.clients.claim();
  })());
});

async function cacheAuthorizedShell(){
  const shellResponse=await fetch(PRIVATE_SHELL,{cache:'no-store',credentials:'same-origin'});
  if(!shellResponse.ok)return;
  const cache=await caches.open(PRIVATE_CACHE);
  await cache.put(PRIVATE_SHELL,shellResponse);
  await cache.put(AUTH_MARKER,new Response('authorized',{headers:{'Content-Type':'text/plain'}}));
}

async function saveAuthorizedShell(response){
  const html=await response.clone().text();
  if(html.includes('window.WES_USER='))await cacheAuthorizedShell();
}

self.addEventListener('message',event=>{
  if(event.data&&event.data.type==='WES_AUTHENTICATED')event.waitUntil(cacheAuthorizedShell());
});

async function clearAuthorizedShell(){
  await caches.delete(PRIVATE_CACHE);
}

async function offlineNavigation(){
  const privateCache=await caches.open(PRIVATE_CACHE);
  const authorized=await privateCache.match(AUTH_MARKER);
  if(authorized){
    const shell=await privateCache.match(PRIVATE_SHELL);
    if(shell)return shell;
  }
  const staticCache=await caches.open(STATIC_CACHE);
  return (await staticCache.match(OFFLINE_PAGE))||new Response('Wes is offline. Reconnect to open the app.',{status:503,headers:{'Content-Type':'text/plain; charset=utf-8'}});
}

function isAppRoute(url){
  const path=url.pathname,basePath=new URL(BASE).pathname;
  return path===basePath||path===basePath+'index.php'||path.endsWith('/index.php')||path.endsWith('/dashboard');
}

async function handleNavigation(request){
  const url=new URL(request.url);
  if(url.pathname.endsWith('/logout.php')){
    try{
      const response=await fetch(request);
      await clearAuthorizedShell();
      return response;
    }catch(_){return offlineNavigation()}
  }
  try{
    const response=await fetch(request);
    if(isAppRoute(url)){
      const finalUrl=new URL(response.url||request.url);
      if(finalUrl.pathname.endsWith('/login.php'))await clearAuthorizedShell();
      else if(response.ok)await saveAuthorizedShell(response);
    }
    return response;
  }catch(_){return offlineNavigation()}
}

async function cachedAsset(request){
  const cache=await caches.open(STATIC_CACHE);
  const cached=await cache.match(request,{ignoreSearch:true});
  const update=fetch(request).then(response=>{
    if(response.ok&&response.type!=='opaque')cache.put(request,response.clone());
    return response;
  });
  if(cached){update.catch(()=>{});return cached}
  try{return await update}catch(_){return new Response('',{status:504})}
}

self.addEventListener('fetch',event=>{
  const request=event.request,url=new URL(request.url);
  if(request.method!=='GET'||url.origin!==self.location.origin)return;
  if(url.pathname.endsWith('/api.php'))return;
  if(request.mode==='navigate'){
    event.respondWith(handleNavigation(request));
    return;
  }
  if(request.destination==='style'||request.destination==='script'||request.destination==='image'||url.pathname.endsWith('/manifest.webmanifest')){
    event.respondWith(cachedAsset(request));
  }
});