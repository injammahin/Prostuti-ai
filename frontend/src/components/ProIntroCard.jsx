import { useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faCheck, faCrown, faGift, faXmark } from "@fortawesome/free-solid-svg-icons"
import { useApp } from "@/lib/app-context"
import { useProPrice } from "@/lib/pro-price"

const DISMISSED_KEY = "bd3schools:pro-intro-dismissed"

const FREE = [
  ["Question bank and all previous BCS questions", "প্রশ্ন ব্যাংক ও সব বিগত বিসিএস প্রশ্ন"],
  ["Daily quiz, model tests and live exams", "ডেইলি কুইজ, মডেল টেস্ট ও লাইভ পরীক্ষা"],
  ["The first topic of every 52nd BCS Target subject", "৫২তম বিসিএস টার্গেটের প্রতিটি বিষয়ের প্রথম টপিক"],
  ["Job notices, current affairs and study routine", "চাকরির নোটিশ, সাম্প্রতিক বিষয়াবলি ও পড়ার রুটিন"],
]

const PRO = [
  ["All 103 target topics with important parts marked", "সব ১০৩টি টার্গেট টপিক, গুরুত্বপূর্ণ অংশ চিহ্নিত"],
  ["Full subject exams with timer and negative marking", "টাইমার ও নেগেটিভ মার্কিংসহ পূর্ণ বিষয়ভিত্তিক পরীক্ষা"],
  ["Why other options are wrong and memory tricks", "অন্য অপশন কেন ভুল ও মনে রাখার সহজ কৌশল"],
  ["Most repeated BCS questions and PDF download", "বারবার আসা বিসিএস প্রশ্ন ও PDF ডাউনলোড"],
]

/**
 * A friendly, closable note on the home page: almost everything is free, and what Pro adds.
 * Hidden for Pro students and once closed.
 */
export default function ProIntroCard() {
  const { L, num, isPro } = useApp()
  const { price } = useProPrice()
  const [hidden, setHidden] = useState(() => {
    try {
      return localStorage.getItem(DISMISSED_KEY) === "1"
    } catch {
      return false
    }
  })
  if (isPro || hidden) return null

  const close = () => {
    setHidden(true)
    try {
      localStorage.setItem(DISMISSED_KEY, "1")
    } catch {}
  }

  return (
    <section className="relative overflow-hidden rounded-3xl border bg-card shadow-[0_14px_36px_-24px_rgb(15_40_80/0.45)]">
      <button type="button" onClick={close} aria-label={L("Close", "বন্ধ করুন")} className="absolute top-3 right-3 z-10 grid size-8 place-items-center rounded-full bg-muted/80 text-sm text-muted-foreground hover:text-foreground">
        <FontAwesomeIcon icon={faXmark} />
      </button>
      <div className="px-4 pt-4 pr-12 md:px-6 md:pt-5">
        <h2 className="bn text-lg font-bold md:text-xl">{L("Almost everything here is free", "এখানে প্রায় সবকিছুই ফ্রি")}</h2>
        <p className="bn mt-0.5 text-sm text-muted-foreground">{L("Pro is optional, for those who want the premium 52nd BCS preparation.", "Pro ঐচ্ছিক, যারা ৫২তম বিসিএসের প্রিমিয়াম প্রস্তুতি চান তাদের জন্য।")}</p>
      </div>
      <div className="grid gap-3 p-4 md:grid-cols-2 md:p-6">
        <div className="rounded-2xl border border-emerald-500/25 bg-emerald-500/6 p-4">
          <p className="mb-2.5 inline-flex items-center gap-2 rounded-full bg-emerald-600 px-3 py-1 text-xs font-bold text-white">
            <FontAwesomeIcon icon={faGift} /> {L("Free, always", "সবসময় ফ্রি")}
          </p>
          <ul className="space-y-2">
            {FREE.map(([en, bn]) => (
              <li key={en} className="bn flex items-start gap-2 text-sm leading-snug">
                <FontAwesomeIcon icon={faCheck} className="mt-1 text-xs text-emerald-600" /> {L(en, bn)}
              </li>
            ))}
          </ul>
        </div>
        <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#e2136e] via-[#d4115f] to-[#9e0c4a] p-4 text-white">
          <span aria-hidden className="pointer-events-none absolute -top-10 -right-10 size-32 rounded-full bg-white/15 blur-2xl" />
          <p className="mb-2.5 inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-bold text-[#c2105e]">
            <FontAwesomeIcon icon={faCrown} /> {L(`Pro · ৳${price} for the whole 52nd BCS`, `Pro · পুরো ৫২তম বিসিএস ৳${num(price)}`)}
          </p>
          <ul className="space-y-2">
            {PRO.map(([en, bn]) => (
              <li key={en} className="bn flex items-start gap-2 text-sm leading-snug">
                <FontAwesomeIcon icon={faCheck} className="mt-1 text-xs" /> {L(en, bn)}
              </li>
            ))}
          </ul>
        </div>
      </div>
      <div className="flex flex-col-reverse gap-2 px-4 pb-4 sm:flex-row sm:justify-end md:px-6 md:pb-6">
        <button type="button" onClick={close} className="h-11 rounded-full border px-5 text-sm font-semibold hover:bg-muted">
          {L("Continue free", "ফ্রিতে চালিয়ে যান")}
        </button>
        <Link to="/app/pro" className="inline-flex h-11 items-center justify-center gap-2 rounded-full bg-[#e2136e] px-5 text-sm font-bold text-white shadow-[0_10px_22px_-12px_rgb(226_19_110/0.8)] hover:bg-[#c8105f]">
          <FontAwesomeIcon icon={faCrown} /> {L("See what Pro gives", "Pro-তে কী পাবেন দেখুন")}
        </Link>
      </div>
    </section>
  )
}
