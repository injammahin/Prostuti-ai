import { useEffect, useState } from "react"
import { Link, useLocation } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faCheck, faWandMagicSparkles, faXmark } from "@fortawesome/free-solid-svg-icons"
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle } from "@/components/ui/dialog"
import { isBusy } from "@/components/Feedback"
import { proPopupDue } from "@/components/ProPopup"
import { useApp } from "@/lib/app-context"
import { loadSettings } from "@/lib/site-settings"

const SHOW_AFTER_MS = 1200
const seenKey = (id) => `bd3schools:feature-popup-seen:${id}`

function alreadySeen(id) {
  try {
    return Boolean(localStorage.getItem(seenKey(id)))
  } catch {
    return true // without storage it would come back on every page, so it stays away
  }
}

/** The "what's new" popup the admin writes in Site settings. Portal only, and once per browser for each title. */
export default function FeaturePopup() {
  const { L, isPro } = useApp()
  const { pathname } = useLocation()
  const [popup, setPopup] = useState(null)
  const [open, setOpen] = useState(false)
  const allowed = pathname.startsWith("/app") && !isBusy(pathname)

  useEffect(() => {
    loadSettings().then((settings) => {
      const next = settings?.feature_popup
      if (next && !alreadySeen(next.id)) setPopup(next)
    })
  }, [])

  useEffect(() => {
    // Only one popup at a time: while the Pro popup is due for this visit, this one waits for a later visit.
    if (!popup || !allowed || alreadySeen(popup.id) || (!isPro && proPopupDue())) return
    const timer = setTimeout(() => {
      localStorage.setItem(seenKey(popup.id), "1") // counted as soon as it is shown, however it is closed
      setOpen(true)
    }, SHOW_AFTER_MS)
    return () => clearTimeout(timer)
  }, [popup, allowed, isPro])

  if (!popup) return null

  const close = () => setOpen(false)
  const buttonClass = "inline-flex flex-[2] items-center justify-center gap-2 rounded-full bg-primary px-4 py-3 text-sm font-bold text-primary-foreground hover:opacity-90"
  const label = (
    <>
      {popup.button || L("See it", "দেখুন")} <FontAwesomeIcon icon={faArrowRight} className="text-xs" />
    </>
  )

  return (
    <Dialog open={open} onOpenChange={setOpen}>
      <DialogContent
        className="bn gap-0 p-0 sm:max-w-md sm:p-0"
        showCloseButton={false}
        {...(popup.text ? {} : { "aria-describedby": undefined })}
      >
        <div className="relative overflow-clip bg-primary px-6 pt-7 pb-6 text-primary-foreground">
          <span className="absolute -top-14 -right-10 size-40 rounded-full bg-white/10" aria-hidden />
          <span className="absolute -bottom-16 right-16 size-32 rounded-full bg-white/10" aria-hidden />
          <DialogClose className="absolute top-3 right-3 z-10 grid size-9 place-items-center rounded-full bg-white/15 text-white hover:bg-white/25" aria-label={L("Close", "বন্ধ করুন")}>
            <FontAwesomeIcon icon={faXmark} />
          </DialogClose>
          {popup.badge && (
            <span className="relative inline-flex items-center gap-1.5 rounded-full bg-amber-300 px-3 py-1 text-xs font-bold text-slate-900">
              <FontAwesomeIcon icon={faWandMagicSparkles} className="text-[0.65rem]" /> {popup.badge}
            </span>
          )}
          <DialogTitle className="relative mt-3 pr-6 text-xl leading-snug font-extrabold sm:text-2xl">{popup.title}</DialogTitle>
        </div>
        <div className="space-y-4 p-6">
          {popup.text && <DialogDescription className="leading-relaxed">{popup.text}</DialogDescription>}
          {popup.points.length > 0 && (
            <ul className="space-y-2.5">
              {popup.points.map((point) => (
                <li key={point} className="flex gap-3 text-sm leading-relaxed font-medium">
                  <span className="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-primary/10 text-primary">
                    <FontAwesomeIcon icon={faCheck} className="text-[0.6rem]" />
                  </span>
                  {point}
                </li>
              ))}
            </ul>
          )}
          <div className="flex gap-3 pt-1">
            <button type="button" onClick={close} className="flex-1 rounded-full border px-4 py-3 text-sm font-semibold text-muted-foreground hover:bg-muted">
              {popup.link ? L("Not now", "এখন না") : L("Close", "ঠিক আছে")}
            </button>
            {popup.link &&
              (popup.link.startsWith("/") ? (
                <Link to={popup.link} onClick={close} className={buttonClass}>
                  {label}
                </Link>
              ) : (
                <a href={popup.link} target="_blank" rel="noreferrer" onClick={close} className={buttonClass}>
                  {label}
                </a>
              ))}
          </div>
        </div>
      </DialogContent>
    </Dialog>
  )
}
