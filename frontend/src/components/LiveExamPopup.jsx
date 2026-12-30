import { useEffect, useState } from "react"
import { Link, useLocation } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faTrophy, faXmark } from "@fortawesome/free-solid-svg-icons"
import { useLiveRegister } from "@/components/LiveExamRegisterButton"
import { useApp } from "@/lib/app-context"
import { useSpotlight } from "@/lib/live-spotlight"
import { liveStage } from "@/lib/live-window"
import { cn } from "@/lib/utils"

const seenKey = (slug, stage) => `bd3schools:live-popup:${slug}:${stage}`

function seen(slug, stage) {
  try {
    return localStorage.getItem(seenKey(slug, stage)) === "1"
  } catch {
    return false
  }
}

/**
 * Friday 7:30–8:45 pm, the only popup on the site: "starts in N minutes · register" before 8 pm, "on now · join"
 * after it. Once per visitor and stage; never on the exam pages, and the register stage skips anyone already registered.
 */
export default function LiveExamPopup() {
  const { L, num } = useApp()
  const { pathname } = useLocation()
  const spot = useSpotlight()
  const [now, setNow] = useState(() => Date.now())
  const [open, setOpen] = useState(false)
  const [closed, setClosed] = useState(false)
  const reg = useLiveRegister({
    onRegistered: () => {
      setOpen(false)
      setClosed(true)
    },
  })

  useEffect(() => {
    const id = setInterval(() => setNow(Date.now()), 15 * 1000)
    return () => clearInterval(id)
  }, [])

  const exam = spot?.next ?? null
  const stage = liveStage(exam, now)
  const onExamPage = pathname.startsWith("/live-exam") || pathname.startsWith("/app/live-exams")
  const eligible = Boolean(stage && exam?.slug && !onExamPage && !closed && !seen(exam.slug, stage) && !(stage === "register" && reg.isRegistered(exam.slug)))

  useEffect(() => {
    if (!eligible) return
    const id = setTimeout(() => setOpen(true), 2500)
    return () => clearTimeout(id)
  }, [eligible, stage])

  const dismiss = () => {
    try {
      localStorage.setItem(seenKey(exam.slug, stage), "1")
    } catch {}
    setOpen(false)
    setClosed(true)
  }

  if (!exam || !stage) return reg.dialog
  const minutesLeft = Math.max(1, Math.ceil((Date.parse(exam.starts_at) - now) / 60000))
  const show = open && eligible

  return (
    <>
      {show && (
        <div className="fixed inset-x-0 bottom-0 z-[60] p-3 sm:inset-auto sm:right-5 sm:bottom-5 sm:w-[24rem] sm:p-0" role="dialog" aria-label={L("Weekly live model test", "সাপ্তাহিক লাইভ মডেল টেস্ট")}>
          <div className="relative animate-in slide-in-from-bottom-8 overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-600 to-violet-600 p-5 text-white shadow-2xl shadow-indigo-900/40 duration-500">
            <span className="pointer-events-none absolute -top-12 -right-12 size-40 rounded-full bg-white/10" />
            <button type="button" onClick={dismiss} aria-label={L("Close", "বন্ধ করুন")} className="absolute top-2.5 right-2.5 grid size-10 place-items-center rounded-full text-white/80 hover:bg-white/15 hover:text-white">
              <FontAwesomeIcon icon={faXmark} />
            </button>
            <p className="flex items-center gap-2 text-xs font-bold">
              {stage === "join" ? (
                <span className="inline-flex items-center gap-1.5 rounded-full bg-rose-500 px-2.5 py-0.5">
                  <span className="relative flex size-2">
                    <span className="absolute inline-flex size-full animate-ping rounded-full bg-white opacity-75" />
                    <span className="relative inline-flex size-2 rounded-full bg-white" />
                  </span>
                  LIVE
                </span>
              ) : (
                <span className="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-0.5">
                  <FontAwesomeIcon icon={faTrophy} className="text-[0.65rem] text-yellow-200" /> {L("Tonight 8 pm", "আজ রাত ৮টা")}
                </span>
              )}
            </p>
            <p className="bn mt-2 pr-8 text-xl leading-snug font-extrabold">
              {stage === "join" ? L("The live model test is on now", "লাইভ মডেল টেস্ট এখন চলছে") : L(`Live model test starts in ${minutesLeft} min`, `লাইভ মডেল টেস্ট শুরু হচ্ছে ${num(minutesLeft)} মিনিটে`)}
            </p>
            <p className="bn mt-1 text-sm text-white/85">
              {L("150 questions like the 52nd Special BCS prelim · 90 min · free · merit rank right after", "৫২তম বিশেষ বিসিএস প্রিলির মতো ১৫০ প্রশ্ন · ৯০ মিনিট · ফ্রি · পরীক্ষার পরই মেধাক্রম")}
            </p>
            {stage === "join" && <p className="bn mt-1 text-xs text-white/75">{L("Everyone finishes at 9:30 pm.", "সবার পরীক্ষা শেষ রাত ৯:৩০-এ।")}</p>}
            <div className="mt-4 flex gap-2">
              {stage === "join" ? (
                <Link to={`/live-exam/${exam.slug}`} onClick={dismiss} className="bn inline-flex h-12 flex-1 items-center justify-center gap-2 rounded-full bg-white text-base font-bold text-indigo-700 hover:bg-white/90">
                  {L("Join now", "এখনই যোগ দিন")} <FontAwesomeIcon icon={faArrowRight} className="text-sm" />
                </Link>
              ) : (
                <button type="button" onClick={() => reg.open(exam)} className="bn inline-flex h-12 flex-1 items-center justify-center gap-2 rounded-full bg-white text-base font-bold text-indigo-700 hover:bg-white/90">
                  {L("Register free", "ফ্রি রেজিস্টার করুন")} <FontAwesomeIcon icon={faArrowRight} className="text-sm" />
                </button>
              )}
              <button type="button" onClick={dismiss} className={cn("bn h-12 rounded-full border border-white/30 px-4 text-sm font-semibold text-white/90 hover:bg-white/10")}>
                {L("Later", "পরে")}
              </button>
            </div>
          </div>
        </div>
      )}
      {reg.dialog}
    </>
  )
}
