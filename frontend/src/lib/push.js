import { siteApi } from "@/lib/api"
import { loadSettings } from "@/lib/site-settings"

// Web push: register the service worker, ask for permission and save the subscription with the chosen topics.
const TOPICS_KEY = "bd3schools:push-topics"

export const PUSH_TOPICS = [
  ["bcs", "বিসিএস"],
  ["bank", "ব্যাংক চাকরি"],
  ["primary", "প্রাথমিক শিক্ষক"],
  ["ntrca", "এনটিআরসিএ"],
  ["govt", "অন্যান্য সরকারি চাকরি"],
  ["admission", "বিশ্ববিদ্যালয় ভর্তি"],
  ["results", "ফলাফল"],
  ["daily", "প্রতিদিনের কুইজ"],
  ["live", "লাইভ পরীক্ষা"],
]

const isIos = () => /iphone|ipad|ipod/i.test(navigator.userAgent)
const isInstalled = () => window.matchMedia?.("(display-mode: standalone)").matches || navigator.standalone === true

/** "ok" | "unsupported" | "ios-install" (iPhone: only from the home-screen app) | "denied" */
export function pushSupport() {
  if (typeof window === "undefined" || !("serviceWorker" in navigator) || !("PushManager" in window) || !("Notification" in window)) {
    return isIos() && !isInstalled() ? "ios-install" : "unsupported"
  }
  if (Notification.permission === "denied") return "denied"
  return "ok"
}

export const savedTopics = () => {
  try {
    return JSON.parse(localStorage.getItem(TOPICS_KEY) || "null")
  } catch {
    return null
  }
}

const keyBytes = (base64) => {
  const padded = (base64 + "=".repeat((4 - (base64.length % 4)) % 4)).replace(/-/g, "+").replace(/_/g, "/")
  return Uint8Array.from(atob(padded), (c) => c.charCodeAt(0))
}

const registration = () => navigator.serviceWorker.register("/sw.js").then(() => navigator.serviceWorker.ready)

/** The current subscription of this browser, or null. */
export async function currentSubscription() {
  if (pushSupport() !== "ok" || Notification.permission !== "granted") return null
  const reg = await navigator.serviceWorker.getRegistration("/")
  return reg ? reg.pushManager.getSubscription() : null
}

/** Asks for permission (must follow a tap) and saves the subscription. Returns true when notifications are on. */
export async function subscribe(topics) {
  const settings = await loadSettings()
  const key = settings?.push_key
  if (!key || pushSupport() !== "ok") return false
  const permission = await Notification.requestPermission()
  if (permission !== "granted") return false
  const reg = await registration()
  const subscription = (await reg.pushManager.getSubscription()) || (await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(key) }))
  await siteApi.pushSubscribe(subscription.toJSON(), topics)
  localStorage.setItem(TOPICS_KEY, JSON.stringify(topics))
  return true
}

export async function unsubscribe() {
  const subscription = await currentSubscription()
  if (subscription) {
    await siteApi.pushUnsubscribe(subscription.endpoint)
    await subscription.unsubscribe()
  }
  localStorage.removeItem(TOPICS_KEY)
}

/** Keeps the server's copy fresh (browsers sometimes renew a subscription). */
export async function refreshSubscription() {
  const topics = savedTopics()
  const subscription = topics && (await currentSubscription())
  if (subscription) siteApi.pushSubscribe(subscription.toJSON(), topics).catch(() => {})
}
