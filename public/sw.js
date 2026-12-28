self.addEventListener('push',event=>{const data=event.data?.json()||{title:'GreenLife',body:'Yeni bir keşif yazısı yayımlandı.',url:'/'};event.waitUntil(self.registration.showNotification(data.title,{body:data.body,icon:'/favicon.ico',badge:'/favicon.ico',data:{url:data.url||'/'}}))});
self.addEventListener('notificationclick',event=>{event.notification.close();event.waitUntil(clients.openWindow(event.notification.data?.url||'/'))});

const SHELL_CACHE = 'greenlife-shell-v1';
const OFFLINE_PAGE = '/offline.html';
self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(SHELL_CACHE).then((cache) => cache.addAll([OFFLINE_PAGE, '/manifest.webmanifest', '/icon.svg'])));
    self.skipWaiting();
});
self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((key) => key.startsWith('greenlife-shell-') && key !== SHELL_CACHE).map((key) => caches.delete(key)))));
    self.clients.claim();
});
self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(async () => (await caches.match(OFFLINE_PAGE)) || Response.error()));
        return;
    }

    if (/\.(?:css|js|svg|ico|webmanifest)$/.test(url.pathname)) {
        event.respondWith(caches.match(request).then((cached) => cached || fetch(request).then((response) => {
            if (response.ok) {
                const copy = response.clone();
                caches.open(SHELL_CACHE).then((cache) => cache.put(request, copy));
            }
            return response;
        })));
    }
});
