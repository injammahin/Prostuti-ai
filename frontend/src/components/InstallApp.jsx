import { useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faDownload, faXmark, faArrowUpFromBracket, faSquarePlus } from "@fortawesome/free-solid-svg-icons"
import { useApp } from "@/lib/app-context"
import { install, useInstall } from "@/lib/pwa"
import { cn } from "@/lib/utils"

const DISMISS_KEY = "pwa-banner-dismissed"
const DISMISS_DAYS = 14
const dismissedRecently = () => {
  try {
    return Date.now() - Number(localStorage.getItem(DISMISS_KEY) || 0) < DISMISS_DAYS * 864e5
  } catch {
    return false
  }
}

function IosSteps({ onClose }) {
  const { L } = useApp()
  return (
    <div className="fixed inset-0 z-[60] grid place-items-end bg-black/40 p-4 sm:place-items-center" onClick={onClose}>
      <div className="w-full max-w-sm rounded-2xl bg-background p-5 shadow-xl" onClick={(e) => e.stopPropagation()}>
        <h2 className="mb-3 text-lg font-semibold">{L("Install bd3schools", "bd3schools অ্যাপ ইনস্টল করুন")}</h2>
        <ol className="space-y-2 text-sm text-muted-foreground">
          <li>1. {L("Tap the Share button", "Safari-তে শেয়ার বাটনে চাপুন")} <FontAwesomeIcon icon={faArrowUpFromBracket} /></li>
          <li>2. {L("Choose “Add to Home Screen”", "“Add to Home Screen” বেছে নিন")} <FontAwesomeIcon icon={faSquarePlus} /></li>
          <li>3. {L("Tap “Add”", "“Add” চাপুন")}</li>
        </ol>
        <button className="mt-4 h-10 w-full rounded-full bg-primary text-primary-foreground" onClick={onClose}>
          {L("Got it", "বুঝেছি")}
        </button>
      </div>
    </div>
  )
}

/** Tapping it installs the app (or shows the iPhone steps). */
function useInstallAction() {
  const mode = useInstall()
  const [steps, setSteps] = useState(false)
  const run = () => (mode === "ios" ? setSteps(true) : install())
  return { mode, run, steps: steps && <IosSteps onClose={() => setSteps(false)} /> }
}

/** Install button, shown only where the site can be installed: a round icon, or with its text when `label` is set. */
export function InstallButton({ className, label = false }) {
  const { L } = useApp()
  const { mode, run, steps } = useInstallAction()
  if (!mode) return null
  return (
    <>
      <button
        onClick={run}
        className={cn(
          "flex h-10 shrink-0 items-center justify-center gap-2 rounded-full text-sm font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground",
          label ? "border border-border px-4" : "w-10",
          className,
        )}
        title={L("Install app", "অ্যাপ ইনস্টল করুন")}
        aria-label={L("Install app", "অ্যাপ ইনস্টল করুন")}
      >
        <FontAwesomeIcon icon={faDownload} />
        {label && <span>{L("Install app", "অ্যাপ ইনস্টল")}</span>}
      </button>
      {steps}
    </>
  )
}

/** Bottom banner, once every two weeks at most until installed. */
export function InstallBanner() {
  const { L } = useApp()
  const { mode, run, steps } = useInstallAction()
  const [hidden, setHidden] = useState(dismissedRecently)
  if (steps) return steps
  if (!mode || hidden) return null
  const close = () => {
    try {
      localStorage.setItem(DISMISS_KEY, String(Date.now()))
    } catch {}
    setHidden(true)
  }
  return (
    <div className="pb-safe fixed inset-x-0 bottom-0 z-50 p-3 sm:left-auto sm:right-4 sm:bottom-4 sm:max-w-sm sm:p-0">
      <div className="flex items-center gap-3 rounded-2xl border border-border bg-background p-3 shadow-lg">
        <img src="/icon-192.png" alt="" width="44" height="44" className="rounded-xl" />
        <div className="min-w-0 flex-1">
          <p className="text-sm font-semibold">{L("Get the bd3schools app", "bd3schools অ্যাপ নিন")}</p>
          <p className="text-xs text-muted-foreground">{L("Faster, from your home screen", "হোম স্ক্রিন থেকে দ্রুত খুলুন")}</p>
        </div>
        <button onClick={run} className="h-9 rounded-full bg-primary px-4 text-sm font-medium text-primary-foreground">
          {L("Install", "ইনস্টল")}
        </button>
        <button onClick={close} className="grid size-8 place-items-center rounded-full hover:bg-muted" aria-label={L("Close", "বন্ধ করুন")}>
          <FontAwesomeIcon icon={faXmark} />
        </button>
      </div>
    </div>
  )
}
