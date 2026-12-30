import { useEffect, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faCheck, faCrown, faXmark } from "@fortawesome/free-solid-svg-icons"
import LaunchNote from "@/components/LaunchNote"
import { useApp } from "@/lib/app-context"
import { trackPro } from "@/lib/pro-track"
import { cn } from "@/lib/utils"
import { proPeriod, useProPrice } from "@/lib/pro-price"

const BANNER_KEY = "bd3schools:pro-banner-closed"
const BANNER_DAYS = 3

const PERKS = [
  ["10 Pro model tests, 200 questions each", "১০টি Pro মডেল টেস্ট, প্রতিটিতে ২০০ প্রশ্ন"],
  ["Built from our analysis of 40+ BCS papers", "৪০টির বেশি বিসিএস প্রশ্নপত্র বিশ্লেষণ করে তৈরি"],
  ["Important parts marked in every target topic", "প্রতিটি টার্গেট টপিকে গুরুত্বপূর্ণ অংশ চিহ্নিত"],
  ["Why other options are wrong, plus memory tricks", "অন্য অপশন কেন ভুল, সঙ্গে মনে রাখার কৌশল"],
  ["Subject-wise full exams and PDF download", "বিষয়ভিত্তিক পূর্ণ পরীক্ষা ও PDF ডাউনলোড"],
]

function bannerClosed() {
  try {
    const until = Number(localStorage.getItem(BANNER_KEY))
    return until > Date.now()
  } catch {
    return false
  }
}

/** A slim, closable strip with a one-line Pro pitch. Closed for 3 days once dismissed; hidden for Pro students. */
export function ProBanner({ place, className }) {
  const { L, num, isPro } = useApp()
  const { price } = useProPrice()
  const [closed, setClosed] = useState(bannerClosed)
  const shown = !isPro && !closed

  useEffect(() => {
    if (shown) trackPro("nudge_view", { place }, { once: true })
  }, [shown, place])
  if (!shown) return null

  const close = () => {
    setClosed(true)
    trackPro("nudge_close", { place })
    try {
      localStorage.setItem(BANNER_KEY, String(Date.now() + BANNER_DAYS * 864e5))
    } catch {}
  }

  return (
    <div className={cn("relative flex items-center gap-2.5 rounded-2xl border border-indigo-400/40 bg-gradient-to-r from-indigo-50 via-white to-violet-50 py-2 pr-2 pl-3 text-sm dark:from-indigo-500/15 dark:via-card dark:to-violet-500/15", className)}>
      <span className="grid size-8 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-400 to-violet-500 text-xs text-white">
        <FontAwesomeIcon icon={faCrown} />
      </span>
      <p className="bn min-w-0 flex-1 leading-snug">
        <span className="font-bold text-indigo-700 dark:text-indigo-300">{L("52nd Special BCS: ", "৫২তম বিশেষ বিসিএস: ")}</span>
        {L(`10 Pro model tests and full notes for the whole 52nd BCS: ৳${price}`, `পুরো ৫২তম বিসিএসের Pro মডেল টেস্ট ও পূর্ণ নোট একবারই ৳${num(price)}-এ`)}
      </p>
      <Link
        to="/app/pro"
        onClick={() => trackPro("nudge_click", { place })}
        className="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-3.5 text-xs font-bold whitespace-nowrap text-white shadow-md shadow-indigo-500/25 hover:from-indigo-600 hover:to-violet-600"
      >
        {L("See Pro", "Pro দেখুন")}
      </Link>
      <button type="button" onClick={close} aria-label={L("Close", "বন্ধ করুন")} className="grid size-8 shrink-0 place-items-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground">
        <FontAwesomeIcon icon={faXmark} />
      </button>
    </div>
  )
}

/** An inline card for page bodies: what Pro gives, its price and a button to /app/pro. Hidden for Pro students. */
export function ProCard({ place, className }) {
  const { L, num, isPro } = useApp()
  const plan = useProPrice()
  const { price } = plan
  const [periodEn, periodBn] = proPeriod(plan, num)

  useEffect(() => {
    if (!isPro) trackPro("nudge_view", { place }, { once: true })
  }, [isPro, place])
  if (isPro) return null

  return (
    <section className={cn("card relative isolate overflow-hidden rounded-3xl border-indigo-400/50 p-5 md:p-7", className)}>
      <span aria-hidden className="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-br from-indigo-100/80 via-white/40 to-violet-100/70 dark:from-indigo-500/15 dark:via-transparent dark:to-violet-500/15" />
      <span aria-hidden className="pointer-events-none absolute -top-16 -right-14 -z-10 size-48 rounded-full bg-indigo-300/40 blur-3xl" />
      <div className="flex items-start gap-3">
        <span className="grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-indigo-400 to-violet-500 text-lg text-white shadow-lg shadow-indigo-500/30">
          <FontAwesomeIcon icon={faCrown} />
        </span>
        <div className="min-w-0">
          <p className="bn text-xs font-bold tracking-wide text-indigo-700 uppercase dark:text-indigo-300">{L("52nd Special BCS · Pro", "৫২তম বিশেষ বিসিএস · Pro")}</p>
          <h2 className="bn mt-0.5 text-lg leading-snug font-bold md:text-xl">{L("Prepare smarter for the March MCQ", "মার্চের প্রিলিমিনারির জন্য বুদ্ধি করে প্রস্তুতি নিন")}</h2>
        </div>
      </div>
      <ul className="mt-4 grid gap-2 sm:grid-cols-2">
        {PERKS.map(([en, bn]) => (
          <li key={en} className="bn flex items-start gap-2.5 rounded-xl bg-white/70 px-3 py-2 text-sm leading-snug font-medium dark:bg-white/5">
            <FontAwesomeIcon icon={faCheck} className="mt-1 text-xs text-indigo-600 dark:text-indigo-300" />
            <span className="min-w-0">{L(en, bn)}</span>
          </li>
        ))}
      </ul>
      <div className="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p className="bn">
          <span className="text-2xl font-extrabold text-indigo-700 dark:text-indigo-300">{L(`৳${price}`, `৳${num(price)}`)}</span>
          <span className="text-sm text-muted-foreground">{L(` · ${periodEn} · first topic of every subject free`, ` · ${periodBn} · প্রতিটি বিষয়ের প্রথম টপিক ফ্রি`)}</span>
          <LaunchNote plan={plan} />
        </p>
        <Link
          to="/app/pro"
          onClick={() => trackPro("nudge_click", { place })}
          className="inline-flex h-12 items-center justify-center gap-2 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-6 text-base font-bold text-white shadow-lg shadow-indigo-500/30 hover:from-indigo-600 hover:to-violet-600"
        >
          <FontAwesomeIcon icon={faCrown} /> {L("Get Pro", "Pro নিন")} <FontAwesomeIcon icon={faArrowRight} className="text-sm" />
        </Link>
      </div>
    </section>
  )
}
