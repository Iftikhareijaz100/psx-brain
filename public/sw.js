// Shows an alert when the server signals one. The signal is empty; the text is fetched from the private page.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(self.clients.claim()));
self.addEventListener('push', e => e.waitUntil((async () => {
  let list = [];
  try { const r = await fetch('/?a=latest', {credentials: 'same-origin', cache: 'no-store'}); if (r.ok) list = (await r.json()).alerts || []; } catch {}
  if (!list.length) list = [{id: 'open', title: 'PSX Brain has an alert', body: 'Open the page to read it.'}];
  for (const a of list) await self.registration.showNotification(a.title, {body: a.body, tag: a.id, icon: '/icon-192.png', badge: '/badge.png', requireInteraction: true, data: '/#alerts'});
})()));
self.addEventListener('notificationclick', e => { e.notification.close(); e.waitUntil((async () => {
  const w = await self.clients.matchAll({type: 'window', includeUncontrolled: true});
  if (w[0]) { await w[0].focus(); return w[0].navigate(e.notification.data).catch(() => {}); }
  return self.clients.openWindow(e.notification.data);
})()); });
