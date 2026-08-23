// DentoDeck Service Worker — مینیمال + پشتیبانی Web Push
// عمداً کش نمی‌کنیم تا آپدیت‌های اپ همیشه تازه باشن

self.addEventListener('install', (e) => {
  self.skipWaiting();
});

self.addEventListener('activate', (e) => {
  e.waitUntil(self.clients.claim());
});

// همه درخواست‌ها مستقیم به شبکه می‌رن (network-first، بدون کش)
self.addEventListener('fetch', (e) => {
  return;
});

// ═══ Web Push ═══
// وقتی سرور یک نوتیفیکیشن می‌فرسته، اینجا دریافت و نمایش داده می‌شه
self.addEventListener('push', (e) => {
  let data = {};
  try { data = e.data ? e.data.json() : {}; } catch (err) { data = { title: 'دنتو دِک', body: e.data ? e.data.text() : '' }; }
  const title = data.title || 'دنتو دِک';
  const options = {
    body: data.body || '',
    icon: data.icon || '/icon-192.png',
    badge: data.badge || '/icon-192.png',
    dir: 'rtl',
    lang: 'fa',
    tag: data.tag || ('dentodeck-' + Date.now()),  // یکتا تا نوتیف‌ها روی هم ننویسن
    renotify: false,
    data: { url: data.url || '/' },
    vibrate: [100, 50, 100]
  };
  e.waitUntil(self.registration.showNotification(title, options));
});

// وقتی کاربر روی نوتیفیکیشن کلیک می‌کنه، اپ رو باز کن (یا فوکوس کن)
self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const targetUrl = (e.notification.data && e.notification.data.url) || '/';
  e.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
      for (const client of list) {
        if ('focus' in client) { client.navigate(targetUrl); return client.focus(); }
      }
      if (self.clients.openWindow) return self.clients.openWindow(targetUrl);
    })
  );
});