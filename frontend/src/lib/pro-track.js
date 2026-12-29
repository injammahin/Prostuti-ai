import { API_URL, tokenStore, visitorId } from "@/lib/api"

const seen = new Set()

/**
 * Record what a visitor does around Pro (opened the popup, clicked "Get Pro", saw a locked topic…), for the admin's
 * "Pro activity" log. Fire and forget: it never slows the page or shows an error. `once` sends an event only once per
 * page load (views). Event names: lowercase words joined by "_", e.g. "popup_click".
 */
export function trackPro(event, meta = {}, { once = false } = {}) {
  try {
    const key = `${event}:${JSON.stringify(meta)}`
    if (once && seen.has(key)) return
    seen.add(key)
    const token = tokenStore.get()
    fetch(`${API_URL}/pro-events`, {
      method: "POST",
      keepalive: true,
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        "X-Visitor-Id": visitorId(),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: JSON.stringify({ event, meta, path: window.location.pathname + window.location.search }),
    }).catch(() => {})
  } catch {
    // tracking must never break the page
  }
}
