import { useEffect, useRef, useState } from "react"
import { useLocation } from "react-router"
import nexolioLogo from "@/assets/nexolio-it-logo.png"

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

const HOUSE_URL = "https://nexolioit.com/?utm_source=bd3schools&utm_medium=banner&utm_campaign=house_ad"

// Our own banner for Nexolio IT. It fills the slot until Google serves an ad there, then hides itself.
function HouseAd() {
  return (
    <a
      href={HOUSE_URL}
      target="_blank"
      rel="sponsored noopener"
      className="group relative block overflow-hidden text-left text-white"
      style={{
        borderRadius: 0,
        background:
          "radial-gradient(ellipse 45% 120% at 62% 110%, rgba(34,120,80,.55), transparent 70%), radial-gradient(ellipse 30% 90% at 88% 0%, rgba(110,70,200,.45), transparent 70%), linear-gradient(100deg, #0d0618 0%, #150a26 55%, #1d0d35 100%)",
      }}
    >
      <span aria-hidden className="pointer-events-none absolute -top-10 right-[14%] h-[180%] w-24 rotate-12 bg-gradient-to-b from-cyan-200/0 via-cyan-200/20 to-cyan-200/0 blur-md" />
      <span className="absolute right-2 top-1.5 text-[10px] uppercase tracking-wider text-white/50">Sponsored</span>
      <div className="relative flex flex-col items-center gap-4 px-5 py-5 sm:flex-row sm:gap-6 sm:px-7">
        <div className="shrink-0 bg-white px-3 py-2">
          <img src={nexolioLogo} alt="Nexolio IT" width="150" height="45" loading="lazy" className="h-10 w-auto sm:h-12" />
        </div>
        <div className="min-w-0 flex-1 text-center sm:text-left">
          <p className="text-base font-bold leading-snug sm:text-xl">
            প্রফেশনাল ওয়েবসাইট, সফটওয়্যার ও SEO সেবা — <span className="text-emerald-300">৩০% ছাড়</span>
          </p>
          <p className="mt-1 text-sm text-white/75">
            Custom websites, software and SEO that grow your business. Built by the team behind bd3schools.com.
          </p>
          <p className="mt-1.5 text-xs text-white/60">
            +880 1978-675507 · nexolioit@gmail.com
          </p>
        </div>
        <span className="shrink-0 bg-emerald-400 px-5 py-2.5 text-sm font-bold text-[#0d0618] transition group-hover:bg-emerald-300">
          30% OFF · Get a quote →
        </span>
      </div>
    </a>
  )
}

export default function AdSlot({ className = "my-8" }) {
  const { pathname } = useLocation()
  const unit = useRef(null)
  const enabled = showsAds(pathname)
  // pending → filled (Google's ad) or unfilled (Google has none). Our house banner shows until Google fills the slot (and stays if Google never does).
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
    if (!ins.dataset.adsbygoogleStatus) {
      try {
        ;(window.adsbygoogle = window.adsbygoogle || []).push({})
      } catch {
        // An ad blocker or a slot without space: the slot simply stays empty.
      }
    }
    read()
    return () => {
      watcher.disconnect()
    }
  }, [enabled, pathname])

  // Google sets a fixed height on the slot's boxes while it looks for an ad, which leaves a gap or crops our banner.
  // Until its ad is really there, any height it sets on them is taken off again.
  const box = useRef(null)
  useEffect(() => {
    const el = box.current
    if (!el || state === "filled") return
    const targets = [el, el.lastElementChild].filter(Boolean)
    const clear = () => {
      for (const node of targets) {
        for (const prop of ["height", "min-height", "max-height"]) {
          if (node.style.getPropertyValue(prop) && !(node === el.lastElementChild && prop === "height")) node.style.removeProperty(prop)
        }
        if (node === el && node.style.overflow) node.style.removeProperty("overflow")
      }
    }
    clear()
    const watcher = new MutationObserver(clear)
    for (const node of targets) watcher.observe(node, { attributes: true, attributeFilter: ["style"] })
    return () => watcher.disconnect()
  }, [state, pathname])

  if (!enabled || !SLOT) return null

  return (
    <div ref={box} className={`no-print relative mx-auto max-w-5xl px-4 text-center ${className}`} role="region" aria-label="Sponsored">
      {state === "filled" && <p className="mb-1 text-[11px] uppercase tracking-wider text-muted-foreground">Advertisement · বিজ্ঞাপন</p>}
      {state !== "filled" && <HouseAd />}
      {/* Until Google fills it, the unit sits invisibly over the banner, so the space Google reserves never pushes the page or crops the banner. */}
      <div
        aria-hidden={state !== "filled"}
        style={
          state === "filled"
            ? undefined
            : { position: "absolute", top: 0, left: 16, right: 16, height: 0, overflow: "hidden", opacity: 0, pointerEvents: "none" }
        }
      >
        <ins
          key={pathname}
          ref={unit}
          className="adsbygoogle"
          style={{ display: state === "unfilled" ? "none" : "block" }}
          data-ad-client={ADSENSE_CLIENT}
          data-ad-slot={SLOT}
          data-ad-format="auto"
          data-full-width-responsive="true"
        />
      </div>
    </div>
  )
}
