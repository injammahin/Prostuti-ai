import { useEffect, useState } from "react"
import { Link, useLocation } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faCheck, faCrown, faXmark } from "@fortawesome/free-solid-svg-icons"
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogTitle } from "@/components/ui/dialog"
import { isBusy } from "@/components/Feedback"
import LaunchNote from "@/components/LaunchNote"
import { useApp } from "@/lib/app-context"
import { trackPro } from "@/lib/pro-track"
import { proOfferFits } from "@/lib/pro-audience"
import { proPeriod, useProPrice } from "@/lib/pro-price"

const SHOWN_AT = "bd3schools:pro-popup-at"
const SHOW_AFTER_MS = 2500
/** After it is closed, it comes back on a later visit, at most once a day. */
const AGAIN_AFTER_MS = 24 * 3600 * 1000
/** Pages where it never opens: exams and practice, payment, sign in. */
const QUIET = [/^\/app\/pro/, /^\/app\/bcs-target\/.+\/(practice|exam)/, /^\/admin/]

let shownThisLoad = false

function lastShown() {
  try {
    return Number(localStorage.getItem(SHOWN_AT)) || 0
  } catch {
    return Date.now() // without storage it would open on every page, so it stays away
  }
}

/** True while the Pro popup will open on this visit; the "what's new" popup then waits, so only one opens. */
export const proPopupDue = () => shownThisLoad || Date.now() - lastShown() > AGAIN_AFTER_MS

/** What Pro opens for the 52nd special BCS: for visitors and students without Pro, first visit, then once a day. */
export default function ProPopup() {
  const { L, num, isPro } = useApp()
  const plan = useProPrice()
  const { price } = plan
  const [periodEn, periodBn] = proPeriod(plan, num)
  const { pathname } = useLocation()
  const [open, setOpen] = useState(false)
  const allowed = !isPro && proOfferFits(pathname) && !isBusy(pathname) && !QUIET.some((rule) => rule.test(pathname))

  useEffect(() => {
    if (!allowed || shownThisLoad || Date.now() - lastShown() <= AGAIN_AFTER_MS) return
    const timer = setTimeout(() => {
      shownThisLoad = true
      try {
        localStorage.setItem(SHOWN_AT, String(Date.now())) // counted as soon as it opens, however it is closed
      } catch {
        // ignore
      }
      setOpen(true)
      trackPro("popup_shown", { place: window.location.pathname })
    }, SHOW_AFTER_MS)
    return () => clearTimeout(timer)
  }, [allowed])

  if (isPro) return null

  const close = () => {
    setOpen(false)
    trackPro("popup_close", { place: pathname })
  }
  const points = [
    L("10 Pro model tests of 200 questions, built from our analysis of 40+ BCS papers", "২০০ প্রশ্নের ১০টি Pro মডেল টেস্ট, ৪০টির বেশি বিসিএসের প্রশ্ন বিশ্লেষণ করে তৈরি"),
    L("Full subject exams: Bangla, English, Bangladesh, International, Math", "বিষয়ভিত্তিক পূর্ণ পরীক্ষা: বাংলা, ইংরেজি, বাংলাদেশ, আন্তর্জাতিক, গণিত"),
    L("Every topic marked by importance, with its past BCS questions", "প্রতিটি টপিকে গুরুত্বের চিহ্ন আর ওই টপিকের বিগত বিসিএস প্রশ্ন"),
    L("Why the other options are wrong, and easy memory tricks", "অন্য অপশন কেন ভুল, আর মনে রাখার সহজ কৌশল"),
    L("Download the notes as PDF", "নোট PDF আকারে ডাউনলোড"),
  ]

  return (
    <Dialog open={open} onOpenChange={(next) => (next ? setOpen(true) : close())}>
      <DialogContent className="bn gap-0 overflow-hidden p-0 sm:max-w-md sm:p-0" showCloseButton={false}>
        <div className="relative overflow-clip bg-gradient-to-br from-indigo-600 to-violet-600 px-6 pt-7 pb-6 text-white">
          <span className="absolute -top-14 -right-10 size-40 rounded-full bg-white/10" aria-hidden />
          <span className="absolute -bottom-16 right-16 size-32 rounded-full bg-white/10" aria-hidden />
          <DialogClose className="absolute top-3 right-3 z-10 grid size-9 place-items-center rounded-full bg-white/15 text-white hover:bg-white/25" aria-label={L("Close", "বন্ধ করুন")}>
            <FontAwesomeIcon icon={faXmark} />
          </DialogClose>
          <span className="relative inline-flex items-center gap-1.5 rounded-full bg-white/20 px-3 py-1 text-xs font-bold">
            <FontAwesomeIcon icon={faCrown} className="text-[0.65rem]" /> {L("52nd Special BCS · Pro", "৫২তম বিশেষ বিসিএস · Pro")}
          </span>
          <DialogTitle className="relative mt-3 pr-6 text-xl leading-snug font-extrabold sm:text-2xl">
            {L("The circular is out. 700 posts. Prepare with Pro.", "বিজ্ঞপ্তি প্রকাশ, ৭০০ পদ। প্রস্তুতি হোক Pro-তে")}
          </DialogTitle>
          <DialogDescription className="relative mt-1.5 text-sm text-white/85">
            {L("The MCQ is expected in March. Everything you need, in one place:", "এমসিকিউ পরীক্ষা সম্ভাব্য মার্চে। যা যা লাগবে, সব এক জায়গায়:")}
          </DialogDescription>
        </div>
        <div className="space-y-4 p-6">
          <ul className="space-y-2.5">
            {points.map((point) => (
              <li key={point} className="flex gap-3 text-sm leading-relaxed font-medium">
                <span className="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300">
                  <FontAwesomeIcon icon={faCheck} className="text-[0.6rem]" />
                </span>
                {point}
              </li>
            ))}
          </ul>
          <div className="rounded-2xl bg-indigo-50 px-4 py-3 text-center dark:bg-indigo-500/10">
            <p className="text-2xl font-extrabold text-indigo-700 dark:text-indigo-300">
              ৳{num(price)} <span className="text-sm font-semibold text-muted-foreground">· {L(periodEn, periodBn)}</span>
            </p>
            <LaunchNote plan={plan} />
            <p className="text-xs text-muted-foreground">{L("No monthly fee, no auto-renew · first topic of every subject free", "মাসিক চার্জ নেই, অটো-রিনিউ নেই · প্রতিটি বিষয়ের প্রথম টপিক ফ্রি")}</p>
          </div>
          <div className="flex gap-3">
            <button type="button" onClick={close} className="flex-1 rounded-full border px-4 py-3 text-sm font-semibold text-muted-foreground hover:bg-muted">
              {L("Not now", "এখন না")}
            </button>
            <Link
              to="/app/pro"
              onClick={() => {
                setOpen(false)
                trackPro("popup_click", { place: pathname })
              }}
             className="inline-flex flex-[2] items-center justify-center gap-2 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-4 py-3 text-sm font-bold text-white shadow-md shadow-indigo-500/25 hover:from-indigo-600 hover:to-violet-600">
              {L("See Pro", "Pro দেখুন")} <FontAwesomeIcon icon={faArrowRight} className="text-xs" />
            </Link>
          </div>
        </div>
      </DialogContent>
    </Dialog>
  )
}
