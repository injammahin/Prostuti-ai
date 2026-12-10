import { useSyncExternalStore } from "react"
import { registerSW } from "virtual:pwa-register"

/** Install as an app: the browser's install prompt, kept until the user taps our button. */
let prompt = null
const listeners = new Set()
const emit = () => listeners.forEach((listener) => listener())

export const isStandalone = () =>
  typeof window !== "undefined" && (window.matchMedia("(display-mode: standalone)").matches || window.navigator.standalone === true)

/** iPhone/iPad Safari has no install prompt: the user adds the site from the Share menu. */
export const isIos = () =>
  typeof navigator !== "undefined" && /iphone|ipad|ipod/i.test(navigator.userAgent) && !/crios|fxios|edgios/i.test(navigator.userAgent)

/** "prompt" (our button can install), "ios" (show the steps), or null (installed or not possible). */
function state() {
  if (isStandalone()) return null
  if (prompt) return "prompt"
  return isIos() ? "ios" : null
}

export function useInstall() {
  return useSyncExternalStore(
    (listener) => (listeners.add(listener), () => listeners.delete(listener)),
    state,
    () => null,
  )
}

/** Opens the browser's install dialog. Returns true when the user accepted. */
export async function install() {
  if (!prompt) return false
  const event = prompt
  prompt = null
  emit()
  event.prompt()
  const { outcome } = await event.userChoice
  return outcome === "accepted"
}

/** Service worker + install prompt + "new version" toast. Called once at start. */
export function startPwa() {
  if (typeof window === "undefined") return
  window.addEventListener("beforeinstallprompt", (event) => {
    event.preventDefault()
    prompt = event
    emit()
  })
  window.addEventListener("appinstalled", () => {
    prompt = null
    emit()
  })
  if (!("serviceWorker" in navigator)) return

  const bn = () => (document.documentElement.lang || "bn").startsWith("bn")
  const update = registerSW({
    immediate: false,
    // A new version is waiting: reload only when the user says so (never in the middle of an exam).
    onNeedRefresh: () =>
      import("sonner").then(({ toast }) =>
        toast(bn() ? "নতুন সংস্করণ এসেছে" : "A new version is available", {
          duration: Infinity,
          action: { label: bn() ? "রিলোড" : "Reload", onClick: () => update(true) },
        }),
      ),
    // Look for a new version every hour while the app stays open.
    onRegisteredSW: (url, registration) => registration && setInterval(() => registration.update().catch(() => {}), 60 * 60 * 1000),
  })
}
