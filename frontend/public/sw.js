/* bd3schools service worker: only shows push notifications (no offline caching). */
self.addEventListener("install", () => self.skipWaiting())
self.addEventListener("activate", (event) => event.waitUntil(self.clients.claim()))

self.addEventListener("push", (event) => {
  let data = {}
  try {
    data = event.data ? event.data.json() : {}
  } catch {
    data = { title: "bd3schools", body: event.data ? event.data.text() : "" }
  }
  event.waitUntil(
    self.registration.showNotification(data.title || "bd3schools", {
      body: data.body || "",
      icon: data.icon || "/icon-192.png",
      badge: data.badge || "/favicon-96.png",
      tag: data.tag,
      lang: "bn",
      data: { url: data.url || "/", id: data.id },
    }),
  )
})

self.addEventListener("notificationclick", (event) => {
  event.notification.close()
  const { url = "/", id } = event.notification.data || {}
  const target = new URL(url, self.location.origin).href
  event.waitUntil(
    Promise.all([
      id
        ? fetch("/api/v1/push/click", { method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json" }, body: JSON.stringify({ id }) }).catch(() => {})
        : null,
      self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((windows) => {
        const open = windows.find((w) => w.url === target)
        return open ? open.focus() : self.clients.openWindow(target)
      }),
    ]),
  )
})
