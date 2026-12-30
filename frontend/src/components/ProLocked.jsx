import { Link, useLocation } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faCheck, faCrown, faRightToBracket } from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import LaunchNote from "@/components/LaunchNote"
import { useApp } from "@/lib/app-context"
import { TARGET_TOPIC_COUNT } from "@/lib/bcs-target"
import { trackPro } from "@/lib/pro-track"
import { useEffect } from "react"
import { useProPrice } from "@/lib/pro-price"
import ExamCountdown from "@/components/ExamCountdown"
import ProTrust from "@/components/ProTrust"

/** Shown in place of a premium 52nd BCS Target page for students without Pro. */
export default function ProLocked() {
  const { L, num, isGuest, requireAccount } = useApp()
  const plan = useProPrice()
  const { price } = plan
  const { pathname } = useLocation()
  useEffect(() => trackPro("locked_view", { place: pathname }, { once: true }), [pathname])
  const perks = [
    L(`Full notes of all ${TARGET_TOPIC_COUNT} topics`, `সব ${num(TARGET_TOPIC_COUNT)}টি টপিকের পূর্ণ নোট`),
    L("Important parts marked, with why they matter", "গুরুত্ব চিহ্নিত অংশ ও কেন গুরুত্বপূর্ণ"),
    L("Questions repeated in previous BCS papers", "বিগত বিসিএসে বারবার আসা প্রশ্ন"),
    L("Full subject exams (timer and negative marking)", "পূর্ণ বিষয়ভিত্তিক পরীক্ষা (টাইমার ও নেগেটিভ মার্কিং)"),
    L("A detailed explanation of every answer", "প্রতিটি উত্তরের বিস্তারিত ব্যাখ্যা"),
    L("Why the other options are wrong, and memory tricks", "অন্য অপশন কেন ভুল ও মনে রাখার কৌশল"),
    L("PDF download", "PDF ডাউনলোড"),
  ]

  return (
    <div className="card relative isolate overflow-hidden border-indigo-400/60 px-5 py-8 md:px-10 md:py-10">
      <span aria-hidden className="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-br from-indigo-100/80 via-yellow-50/60 to-violet-100/70 dark:from-indigo-500/15 dark:via-yellow-500/5 dark:to-violet-500/15" />
      <span aria-hidden className="pointer-events-none absolute -top-20 -right-16 -z-10 size-64 rounded-full bg-indigo-300/40 blur-3xl" />
      <div className="mx-auto flex max-w-lg flex-col items-center text-center">
        <span className="grid size-16 place-items-center rounded-2xl bg-gradient-to-br from-indigo-400 to-violet-500 text-2xl text-white shadow-lg shadow-indigo-500/30">
          <FontAwesomeIcon icon={faCrown} />
        </span>
        <p className="mt-4 text-xl font-bold md:text-2xl">{L("This is a Pro topic", "এটি Pro টপিক")}</p>
        <p className="mt-1.5 text-sm text-muted-foreground">
          {L(`The first topic of every subject is free. Pro opens everything:`, `প্রতিটি বিষয়ের প্রথম টপিক ফ্রি। Pro নিলে সব খুলে যাবে:`)}
        </p>
        <ul className="mt-5 grid w-full gap-2 text-left text-sm">
          {perks.map((perk) => (
            <li key={perk} className="flex items-start gap-2.5 rounded-xl bg-white/70 px-3.5 py-2.5 font-medium dark:bg-white/5">
              <FontAwesomeIcon icon={faCheck} className="mt-0.5 text-indigo-600" />
              <span className="min-w-0">{perk}</span>
            </li>
          ))}
        </ul>
        <ExamCountdown className="mt-5" />
        <p className="mt-4 text-2xl font-extrabold text-indigo-700 dark:text-indigo-300">
          {L(`Only ৳${price}, once, for the whole 52nd BCS`, `একবারই ৳${num(price)}, পুরো ৫২তম বিসিএস`)}
        </p>
        <LaunchNote plan={plan} />
        <ProTrust className="mt-1" />
        <Button asChild className="mt-4 h-12 w-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-6 text-base font-bold text-white shadow-lg shadow-indigo-500/30 hover:from-indigo-600 hover:to-violet-600 sm:w-auto">
          <Link to="/app/pro" onClick={() => trackPro("locked_click", { place: pathname })}>
            <FontAwesomeIcon icon={faCrown} /> {L("Get Pro — bKash", "Pro নিন — bKash")}
          </Link>
        </Button>
        {isGuest && (
          <Button variant="ghost" className="mt-2 rounded-full text-sm font-semibold" onClick={() => requireAccount("get Pro")}>
            <FontAwesomeIcon icon={faRightToBracket} /> {L("Already have Pro? Log in", "আগেই Pro নিয়েছেন? লগইন করুন")}
          </Button>
        )}
      </div>
    </div>
  )
}
