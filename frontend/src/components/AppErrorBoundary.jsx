import { Component } from "react"

const RELOADED_KEY = "bd3schools:reloaded-for-update"

/** A page file from an older version of the site that no longer exists (the site was updated while this tab was open). */
export function isStaleChunkError(error) {
  return /dynamically imported module|Importing a module script failed|Failed to fetch dynamically|error loading dynamically imported|ChunkLoadError/i.test(String(error?.message ?? error))
}

/** Reload once to pick up the new version; never loops. */
export function reloadForUpdate() {
  try {
    if (sessionStorage.getItem(RELOADED_KEY)) return false
    sessionStorage.setItem(RELOADED_KEY, "1")
  } catch {
    return false
  }
  window.location.reload()
  return true
}

/**
 * Last line of defence: if any page crashes, show a way back instead of a blank screen.
 * A missing page file after a site update reloads the page by itself.
 */
export default class AppErrorBoundary extends Component {
  state = { error: null }

  static getDerivedStateFromError(error) {
    return { error }
  }

  componentDidCatch(error) {
    console.error("App crashed", error)
    if (isStaleChunkError(error)) reloadForUpdate()
  }

  componentDidMount() {
    // The app loaded fine, so a later stale-file error may reload again.
    setTimeout(() => {
      try {
        sessionStorage.removeItem(RELOADED_KEY)
      } catch {
        // Storage blocked: the reload guard simply stays on.
      }
    }, 10000)
  }

  render() {
    if (!this.state.error) return this.props.children
    const bn = document.documentElement.lang === "bn"
    return (
      <div className="grid min-h-dvh place-items-center bg-background p-6 text-center">
        <div className="max-w-sm">
          <p className="text-4xl" aria-hidden="true">
            ⚠️
          </p>
          <h1 className="mt-3 text-lg font-bold">{bn ? "পেজটি লোড হয়নি" : "This page didn't load properly"}</h1>
          <p className="mt-1.5 text-sm text-muted-foreground">
            {bn ? "আপনার অগ্রগতি সংরক্ষিত আছে। আবার লোড করলেই ঠিক হয়ে যাবে।" : "Your progress is saved. Reloading fixes it."}
          </p>
          <button
            type="button"
            onClick={() => window.location.reload()}
            className="mt-5 h-11 rounded-full bg-primary px-6 text-sm font-semibold text-primary-foreground"
          >
            {bn ? "আবার লোড করুন" : "Reload"}
          </button>
        </div>
      </div>
    )
  }
}
