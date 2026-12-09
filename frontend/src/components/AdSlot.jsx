import { useEffect, useRef } from "react"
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

export default function AdSlot({ className = "my-8" }) {
  const { pathname } = useLocation()
  const unit = useRef(null)
  const enabled = showsAds(pathname)

  useEffect(() => {
    if (!enabled) return
    loadScript()
    if (!SLOT || !unit.current || unit.current.dataset.adsbygoogleStatus) return
    try {
      ;(window.adsbygoogle = window.adsbygoogle || []).push({})
    } catch {
      // An ad blocker or a slot without space: the page works without the ad.
    }
  }, [enabled, pathname])

  if (!enabled || !SLOT) return null

  return (
    <div className={`no-print mx-auto max-w-5xl px-4 text-center ${className}`} aria-label="Advertisement">
      <p className="mb-1 text-[11px] uppercase tracking-wider text-muted-foreground">Advertisement · বিজ্ঞাপন</p>
      <ins
        key={pathname}
        ref={unit}
        className="adsbygoogle block min-h-[100px]"
        style={{ display: "block" }}
        data-ad-client={ADSENSE_CLIENT}
        data-ad-slot={SLOT}
        data-ad-format="auto"
        data-full-width-responsive="true"
      />
    </div>
  )
}
