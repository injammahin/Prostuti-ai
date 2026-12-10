import { StrictMode } from "react"
import { createRoot } from "react-dom/client"
import "./index.css"
import App from "./App.jsx"
import { listenForPageActions } from "@/lib/page-actions"
import { serverPage } from "@/lib/server-page"
import { startPwa } from "@/lib/pwa"
import AppErrorBoundary, { reloadForUpdate } from "@/components/AppErrorBoundary"

// Browser page translation (common for Bangla pages in Chrome) swaps text nodes React still owns; React's next
// update (e.g. a ticking timer) then throws "removeChild/insertBefore: not a child" and the whole app goes blank.
// Ignoring those stale moves keeps the page working.
if (typeof Node === "function" && Node.prototype) {
  const removeChild = Node.prototype.removeChild
  Node.prototype.removeChild = function (child) {
    if (child.parentNode !== this) return child
    return removeChild.call(this, child)
  }
  const insertBefore = Node.prototype.insertBefore
  Node.prototype.insertBefore = function (node, reference) {
    if (reference && reference.parentNode !== this) return node
    return insertBefore.call(this, node, reference)
  }
}

// The site was updated while this tab was open and a page file is gone: load the new version.
window.addEventListener("vite:preloadError", (event) => {
  if (reloadForUpdate()) event.preventDefault()
})

function start() {
  createRoot(document.getElementById("root")).render(
    <StrictMode>
      <AppErrorBoundary>
        <App />
      </AppErrorBoundary>
    </StrictMode>
  )
}

/** The page came complete from the server: let it be drawn first. Using it starts the app at once. */
function startAfterPaint() {
  const events = ["click", "keydown"] // after a tap, not during it: the tapped link must still be there
  let started = false
  const once = () => {
    if (started) return
    started = true
    events.forEach((event) => window.removeEventListener(event, once))
    start()
  }
  events.forEach((event) => window.addEventListener(event, once, { passive: true }))
  const soon = () => requestAnimationFrame(() => setTimeout(once, 50))
  if (document.readyState === "complete") soon()
  else window.addEventListener("load", soon, { once: true })
  setTimeout(once, 3000) // a slow image must not hold the app back
}

listenForPageActions()
startPwa()
if (serverPage.content) startAfterPaint()
else start()
