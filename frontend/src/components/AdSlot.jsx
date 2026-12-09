import { useEffect, useRef, useState } from "react"
import { useLocation } from "react-router"

// Google AdSense. Set VITE_ADSENSE_CLIENT (ca-pub-…) to turn ads on, and VITE_ADSENSE_SLOT for this display unit.
// The AdSense script is loaded only when a public page shows this slot, so exams and practice (under /app) never get ads.
export const ADSENSE_CLIENT = import.meta.env.VITE_ADSENSE_CLIENT ?? "ca-pub-9156167329232138"
const SLOT = import.meta.env.VITE_ADSENSE_SLOT ?? "7638276156"

// Public pages where ads would get in the way of answering questions.
const NO_ADS = [/^\/daily/, /^\/live-exam\//]

export const showsAds = (pathname) => Boolean(ADSENSE_CLIENT) && !NO_ADS.some((rule) => rule.test(pathname))

function loadScript() {
  if (document.getElementById("adsense-js")) return
  const script = document.createElement("script")
  script.id = "adsense-js"
  script.async = true
  script.crossOrigin = "anonymous"
  script.src = `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${ADSENSE_CLIENT}`
  document.head.appendChild(script)
}

const CONTACT = "bd3schools@gmail.com"
// How long to wait for Google before showing our own "advertise here" box instead of an empty space.
const WAIT_MS = 5000

/** Shown where Google has no ad to show (or an ad blocker stops it); gone as soon as Google fills the slot. */
function HouseAd() {
  return (
    <a href="/advertise" className="flex flex-col items-center justify-center gap-1 rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center transition hover:border-slate-400 hover:bg-white sm:flex-row sm:gap-4">
      <span className="bn text-base font-extrabold text-slate-900">এখানে আপনার বিজ্ঞাপন দিন</span>
      <span className="text-sm text-slate-600">
        যোগাযোগ: <span className="font-semibold text-slate-900">{CONTACT}</span>
      </span>
    </a>
  )
}

export default function AdSlot({ className = "my-8" }) {
  const { pathname } = useLocation()
  const unit = useRef(null)
  const enabled = showsAds(pathname)
  // pending → filled (Google's ad), unfilled (Google has none) or slow (nothing yet; Google may still fill it).
  const [state, setState] = useState("pending")

  useEffect(() => {
    if (!enabled) return
    setState("pending")
    loadScript()
    const ins = unit.current
    if (!SLOT || !ins) return
    const read = () => {
      const status = ins.dataset.adStatus
      if (status === "filled") setState("filled")
      else if (status === "unfilled") setState("unfilled")
    }
    const watcher = new MutationObserver(read)
    watcher.observe(ins, { attributes: true, attributeFilter: ["data-ad-status"] })
    const timer = setTimeout(() => setState((current) => (current === "pending" ? "slow" : current)), WAIT_MS)
    if (!ins.dataset.adsbygoogleStatus) {
      try {
        ;(window.adsbygoogle = window.adsbygoogle || []).push({})
      } catch {
        // An ad blocker or a slot without space: our own box takes the place.
      }
    }
    read()
    return () => {
      watcher.disconnect()
      clearTimeout(timer)
    }
  }, [enabled, pathname])

  if (!enabled || !SLOT) return null

  return (
    <div className={`no-print mx-auto max-w-5xl px-4 text-center ${className}`} aria-label="Advertisement">
      <p className="mb-1 text-[11px] uppercase tracking-wider text-muted-foreground">Advertisement · বিজ্ঞাপন</p>
      {(state === "unfilled" || state === "slow") && <HouseAd />}
      <ins
        key={pathname}
        ref={unit}
        className={`adsbygoogle ${state === "pending" ? "min-h-[100px]" : ""}`}
        style={{ display: state === "unfilled" ? "none" : "block" }}
        data-ad-client={ADSENSE_CLIENT}
        data-ad-slot={SLOT}
        data-ad-format="auto"
        data-full-width-responsive="true"
      />
    </div>
  )
}
