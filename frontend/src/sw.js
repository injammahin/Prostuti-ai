/* bd3schools service worker: app shell cache, offline page, update on request, push notifications. */
import { cleanupOutdatedCaches, matchPrecache, precacheAndRoute } from "workbox-precaching"
import { registerRoute } from "workbox-routing"
import { CacheFirst, NetworkOnly } from "workbox-strategies"
import { ExpirationPlugin } from "workbox-expiration"

precacheAndRoute(self.__WB_MANIFEST)
cleanupOutdatedCaches()

// The page asks for this when the user taps "Reload" on the update toast.
self.addEventListener("message", (event) => {
  if (event.data?.type === "SKIP_WAITING") self.skipWaiting()
})
self.addEventListener("activate", (event) => event.waitUntil(self.clients.claim()))

// Pages always come from the server (Laravel fills them); without a network, the offline page.
registerRoute(
  ({ request }) => request.mode === "navigate",
  async (options) => {
    try {
      return await new NetworkOnly().handle(options)
    } catch {
      return (await matchPrecache("/offline.html")) || Response.error()
    }
  },
)

// Page files (names change with every build): kept once opened, the oldest dropped first.
registerRoute(
  ({ url }) => url.origin === self.location.origin && url.pathname.startsWith("/assets/"),
  new CacheFirst({ cacheName: "pages", plugins: [new ExpirationPlugin({ maxEntries: 150, maxAgeSeconds: 30 * 24 * 3600 })] }),
)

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
