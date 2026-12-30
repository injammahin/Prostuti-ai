import { useCallback, useEffect, useMemo, useRef, useState } from "react"
import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faTrophy,
  faCalendarDays,
  faClock,
  faUsers,
  faCircleCheck,
  faBolt,
  faShareNodes,
  faBell,
  faListOl,
  faStar,
  faMinusCircle,
  faHeart,
  faSpinner,
  faLayerGroup,
  faShieldHalved,
  faPaperPlane,
} from "@fortawesome/free-solid-svg-icons"
import { LiveExamRegisterBar, LiveExamRegisterDialog } from "@/components/LiveExamRegister"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { Crumbs } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { liveExamsApi } from "@/lib/api"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"
import LiveExamRunner from "@/components/live-exam/LiveExamRunner"
import LiveExamResult from "@/components/live-exam/LiveExamResult"
import { buildSections, clockOffset, dhakaTime, negativeOf, readPaper, readResult, readRun, writePaper, writeRun } from "@/lib/live-exam"

function formatDhaka(iso) {
  if (!iso) return ""
  return (
    new Date(iso).toLocaleString("en-GB", {
      timeZone: "Asia/Dhaka",
      weekday: "short",
      day: "2-digit",
      month: "short",
      year: "numeric",
      hour: "numeric",
      minute: "2-digit",
      hour12: true,
    }) + " (BD Time)"
  )
}

export default function LiveExamDetail() {
  const { slug } = useParams()
  const { L, num, user, isGuest } = useApp()
  const storageKey = `bd3schools:live-token:${slug}`

  // The reminder email's link carries the visitor's own token (?token=…): keep it, so any phone can join.
  const [token, setToken] = useState(() => {
    const fromLink = new URLSearchParams(window.location.search).get("token") || ""
    try {
      if (fromLink) localStorage.setItem(storageKey, fromLink)
      return fromLink || localStorage.getItem(storageKey) || ""
    } catch {
      return fromLink
    }
  })
  const [exam, setExam] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState("")
  const [nowMs, setNowMs] = useState(Date.now())

  // Registration form
  const [name, setName] = useState("")
  const [email, setEmail] = useState("")
  const [phone, setPhone] = useState("")
  const [regBusy, setRegBusy] = useState(false)
  const [dialogOpen, setDialogOpen] = useState(false)
  const [regDone, setRegDone] = useState(null)

  // Exam state: "page" (waiting room / details), "exam" (the paper), "result" (after submitting)
  const [offset, setOffset] = useState(0)
  const [view, setView] = useState("page")
  const [paper, setPaper] = useState(() => readPaper(slug))
  const [run, setRun] = useState(null)
  const [endsAtMs, setEndsAtMs] = useState(0)
  const [localResult, setLocalResult] = useState(() => readResult(slug))
  const [starting, setStarting] = useState(false)
  const [interested, setInterested] = useState(() => {
    try {
      return localStorage.getItem(`bd3schools:live-interest:${slug}`) === "1"
    } catch {
      return false
    }
  })
  const [interestBusy, setInterestBusy] = useState(false)
  const startingRef = useRef(false)
  const resumedRef = useRef(false)
  const prevPhaseRef = useRef(null)

  useEffect(() => {
    if (user && !isGuest) {
      setName((v) => v || user.name || "")
      setEmail((v) => v || user.email || "")
      setPhone((v) => v || user.phone || "")
    }
  }, [user, isGuest])

  const loadExam = useCallback(async () => {
    try {
      const res = await liveExamsApi.show(slug, token)
      setOffset(clockOffset(res))
      setExam(res.live_exam)
      if (res.live_exam?.my_registration?.token && !token) {
        setToken(res.live_exam.my_registration.token)
        try {
          localStorage.setItem(storageKey, res.live_exam.my_registration.token)
        } catch {}
      }
      setError("")
    } catch (e) {
      setError(e?.message || "Live exam not found")
    } finally {
      setLoading(false)
    }
  }, [slug, token, storageKey])

  useEffect(() => {
    loadExam()
  }, [loadExam])

  useEffect(() => {
    if (view === "exam") return
    setNowMs(Date.now() + offset)
    const id = setInterval(() => setNowMs(Date.now() + offset), 1000)
    return () => clearInterval(id)
  }, [offset, view])

  useSeo({
    title: exam ? `${exam.title} — Weekly Live Exam | bd3schools` : "Weekly Live Exam | bd3schools",
    description: exam?.description || "Register for the weekly free live exam on bd3schools and compete for your national rank.",
  })

  const livePhase = useMemo(() => {
    if (!exam) return "upcoming"
    const s = new Date(exam.starts_at).getTime()
    const e = new Date(exam.ends_at).getTime()
    const r = new Date(exam.results_at).getTime()
    if (nowMs < s) return "upcoming"
    if (nowMs <= e) return "live"
    if (nowMs < r) return "awaiting_results"
    return "completed"
  }, [exam, nowMs])

  const handleRegister = async (e) => {
    e.preventDefault()
    if (!name.trim() || !email.trim()) {
      toast.error(L("Please enter your name and email.", "আপনার নাম ও ইমেইল দিন।"))
      return
    }
    setRegBusy(true)
    try {
      const res = await liveExamsApi.register(slug, { name: name.trim(), email: email.trim(), phone: phone.trim() || undefined })
      const tok = res.registration?.token || ""
      if (tok) {
        setToken(tok)
        try {
          localStorage.setItem(storageKey, tok)
        } catch {}
      }
      // The pop-up switches to its success screen (the reminder email comes 1 hour before the start).
      setRegDone({ email: res.registration?.email || email.trim(), already: Boolean(res.already_registered) })
      setDialogOpen(true)
      await loadExam()
    } catch (err) {
      toast.error(err?.message || L("Registration failed.", "রেজিস্ট্রেশন ব্যর্থ হয়েছে।"))
    } finally {
      setRegBusy(false)
    }
  }

  /** Opens the paper: the questions from the server (kept on this device), or the saved paper when resuming. */
  const handleStartExam = useCallback(
    async ({ silent = false } = {}) => {
      if (startingRef.current) return
      startingRef.current = true
      setStarting(true)
      for (let attempt = 1; attempt <= 6; attempt++) {
        try {
          const res = await liveExamsApi.questions(slug, token)
          if (res.already_submitted) {
            const result = { submission: res.submission, results_at: res.results_at, answers: readRun(slug)?.answers || {} }
            setLocalResult(result)
            writeRun(slug, null)
            setView("result")
            loadExam()
            break
          }
          const off = res.server_time || res.server_now ? clockOffset(res) : offset
          if (res.server_time || res.server_now) setOffset(off)
          const p = { questions: res.questions || [], sections: res.sections || res.live_exam?.sections || exam?.sections || null }
          if (!p.questions.length) {
            toast.error(L("The questions are not ready yet. Please try again in a minute.", "প্রশ্ন এখনো প্রস্তুত হয়নি। এক মিনিট পর আবার চেষ্টা করুন।"))
            break
          }
          writePaper(slug, p)
          setPaper(p)
          const ends = Date.parse(res.live_exam?.ends_at || exam?.ends_at) || Date.now() + off + (res.remaining_seconds || 5400) * 1000
          setEndsAtMs(ends)
          const saved = readRun(slug)
          if (saved) setRun(saved)
          else {
            const built = buildSections(p.questions, p.sections)
            const bangla = Math.max(0, built.findIndex((x) => x.slug === "bangla"))
            const fresh = { answers: {}, marked: {}, section: bangla, index: 0, mode: "list", startedAt: Date.now() }
            writeRun(slug, fresh)
            setRun(fresh)
          }
          setView("exam")
          break
        } catch (err) {
          // The exam opens at the same second for everyone: a phone clock a little fast, or a busy server, is retried.
          const retry = err?.status === 0 || err?.status === 429 || err?.status >= 500 || (err?.status === 422 && /not started/i.test(err?.message || ""))
          if (retry && attempt < 6) {
            await new Promise((r) => setTimeout(r, 1500 * attempt + Math.random() * 1500))
            continue
          }
          if (!silent || err?.status !== 422) toast.error(err?.message || L("Could not load live exam questions.", "লাইভ পরীক্ষার প্রশ্ন লোড করা যায়নি।"))
          break
        }
      }
      startingRef.current = false
      setStarting(false)
    },
    [slug, token, offset, exam, loadExam, L]
  )

  const handleSubmitted = useCallback(
    (result) => {
      setLocalResult(result)
      setView("result")
      window.scrollTo(0, 0)
      toast.success(L("Answer sheet submitted!", "উত্তরপত্র জমা হয়েছে!"))
      loadExam()
    },
    [L, loadExam]
  )

  const handleInterest = async () => {
    if (interested || interestBusy || !exam) return
    setInterestBusy(true)
    try {
      const res = await liveExamsApi.interest({ slug: exam.slug, live_exam_id: exam.id, source: "live-exam-page" })
      setInterested(true)
      try {
        localStorage.setItem(`bd3schools:live-interest:${slug}`, "1")
      } catch {}
      setExam((e) => (e ? { ...e, is_interested: true, interested_count: res?.interested_count ?? (e.interested_count || 0) + 1 } : e))
      toast.success(L("Noted! We'll remind you before it starts.", "ধন্যবাদ! শুরুর আগে আপনাকে মনে করিয়ে দেওয়া হবে।"))
    } catch (err) {
      toast.error(err?.message || L("Please try again.", "আবার চেষ্টা করুন।"))
    } finally {
      setInterestBusy(false)
    }
  }

  const sectionsBuilt = useMemo(() => buildSections(paper?.questions, paper?.sections), [paper])
  const canEnter = Boolean(exam?.my_registration) || Boolean(user && !isGuest)
  const hasSubmitted = Boolean(exam?.my_submission || localResult)

  // Resume: an exam in progress on this device (a refresh, a closed tab, a lost connection) reopens where it was.
  useEffect(() => {
    if (!exam || resumedRef.current) return
    resumedRef.current = true
    if (exam.my_submission || localResult) {
      setView("result")
      return
    }
    const saved = readRun(slug)
    const ends = Date.parse(exam.ends_at)
    const serverNow = Date.now() + offset
    if (!saved || serverNow < Date.parse(exam.starts_at) || serverNow > ends + 115 * 1000) return
    if (paper?.questions?.length) {
      setRun(saved)
      setEndsAtMs(ends)
      setView("exam")
    } else handleStartExam({ silent: true })
  }, [exam, localResult, slug, offset, paper, handleStartExam])

  // The waiting room opens the paper by itself at the start time (spread over a few seconds so the server keeps up).
  useEffect(() => {
    const prev = prevPhaseRef.current
    prevPhaseRef.current = livePhase
    if (prev === "upcoming" && livePhase === "live" && canEnter && !hasSubmitted && view === "page") {
      toast.info(L("The exam has started. Opening the question paper…", "পরীক্ষা শুরু হয়েছে। প্রশ্নপত্র খুলছে…"))
      const t = setTimeout(() => handleStartExam({ silent: true }), 300 + Math.random() * 3500)
      return () => clearTimeout(t)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [livePhase])

  const copyShareUrl = () => {
    navigator.clipboard?.writeText(window.location.href)
    toast.success(L("Registration link copied!", "রেজিস্ট্রেশন লিংক কপি হয়েছে!"))
  }

  if (loading) {
    return (
      <div className="mx-auto max-w-4xl px-4 py-12">
        <div className="h-64 animate-pulse rounded-2xl border bg-muted/40" />
      </div>
    )
  }

  if (error || !exam) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-16 text-center">
        <h1 className="text-2xl font-bold">{L("Live exam not found", "লাইভ পরীক্ষা পাওয়া যায়নি")}</h1>
        <Button asChild className="mt-4">
          <Link to="/live-exams">{L("Back to Live Exams", "সব লাইভ পরীক্ষা দেখুন")}</Link>
        </Button>
      </div>
    )
  }

  if (view === "exam" && run && sectionsBuilt.length) {
    return <LiveExamRunner exam={exam} slug={slug} token={token} sections={sectionsBuilt} endsAt={endsAtMs || Date.parse(exam.ends_at)} offset={offset} run={run} onSubmitted={handleSubmitted} />
  }

  if (view === "result" || hasSubmitted) {
    return (
      <div className="mx-auto max-w-3xl px-4 py-5 md:py-8">
        <Crumbs items={[[L("Live Exams", "লাইভ পরীক্ষা"), "/live-exams"], [L(exam.title, exam.title_bn || exam.title)]]} />
        <h1 className="bn mt-1 mb-4 text-xl leading-tight font-extrabold md:text-2xl">{L(exam.title, exam.title_bn || exam.title)}</h1>
        <LiveExamResult exam={exam} slug={slug} token={token} offset={offset} result={localResult} paper={paper} />
        <div className="mt-6 rounded-2xl border bg-card p-4 text-center text-sm">
          <p className="font-semibold">{L("A new live model test every Friday at 8 pm", "প্রতি শুক্রবার রাত ৮টায় নতুন লাইভ মডেল টেস্ট")}</p>
          <Button asChild variant="outline" className="mt-3 h-10 rounded-full">
            <Link to="/live-exams">{L("See upcoming live exams", "আসন্ন লাইভ পরীক্ষা দেখুন")}</Link>
          </Button>
        </div>
      </div>
    )
  }

  const isRegistered = Boolean(exam.my_registration)
  const title = L(exam.title, exam.title_bn || exam.title)
  const targetCountdown =
    livePhase === "upcoming"
      ? new Date(exam.starts_at).getTime() - nowMs
      : livePhase === "live"
        ? new Date(exam.ends_at).getTime() - nowMs
        : livePhase === "awaiting_results"
          ? new Date(exam.results_at).getTime() - nowMs
          : 0
  const clock = (() => {
    const total = Math.max(0, Math.floor(targetCountdown / 1000))
    return { d: Math.floor(total / 86400), h: Math.floor((total % 86400) / 3600), m: Math.floor((total % 3600) / 60), s: total % 60 }
  })()
  const pad = (n) => String(n).padStart(2, "0")
  const clockLabel =
    livePhase === "upcoming"
      ? L("Starts in", "শুরু হতে বাকি")
      : livePhase === "live"
        ? L("Ends in", "শেষ হতে বাকি")
        : L("Ranks publish in", "র‍্যাংক প্রকাশ হতে বাকি")
  const canRegister = !isRegistered && !hasSubmitted && (livePhase === "upcoming" || livePhase === "live")
  const phaseBadge = {
    live: [L("Live now", "লাইভ চলছে"), "bg-rose-600 text-white"],
    upcoming: [L("Upcoming live exam", "আসন্ন লাইভ পরীক্ষা"), "bg-white/20 text-white"],
    awaiting_results: [L("Ranks being prepared", "র‍্যাংক প্রস্তুত হচ্ছে"), "bg-violet-200 text-violet-950"],
    completed: [L("Results published", "ফলাফল প্রকাশিত"), "bg-white/20 text-white"],
  }[livePhase]
  const test = exam.model_test
  const participants = exam.participants ?? exam.registrations_count ?? 0
  const qCount = exam.question_count || test?.total_questions || 150
  const minutes = exam.duration_minutes || test?.duration_minutes || 90
  const neg = negativeOf(exam)
  const examSections = Array.isArray(exam.sections) ? exam.sections : []
  const durationText = L(`${minutes} minutes`, minutes % 60 === 0 ? `${num(minutes / 60)} ঘণ্টা` : minutes > 60 ? `${num(Math.floor(minutes / 60))} ঘণ্টা ${num(minutes % 60)} মিনিট` : `${num(minutes)} মিনিট`)
  const interestCount = exam.interested_count
  const isInterested = interested || Boolean(exam.is_interested)
  const startsText = formatDhaka(exam.starts_at)

  const mainAction = hasSubmitted || livePhase === "completed" || livePhase === "awaiting_results"
    ? { to: `/app/live-exams/${exam.slug}/rank`, icon: faTrophy, label: L("View national rank", "জাতীয় র‍্যাংক দেখুন") }
    : livePhase === "live" && canEnter
      ? { onClick: () => handleStartExam(), icon: starting ? faSpinner : faBolt, label: starting ? L("Opening the paper…", "প্রশ্নপত্র খুলছে…") : L("Start the exam now", "এখনই পরীক্ষা শুরু করুন") }
      : canRegister
        ? { onClick: () => setDialogOpen(true), icon: faCircleCheck, label: L("Register free", "ফ্রি রেজিস্টার করুন") }
        : null

  return (
    <div className={cn("mx-auto max-w-4xl px-4 py-6 md:py-8", canRegister && "pb-32 sm:pb-8")}>
      <Crumbs items={[[L("Live Exams", "লাইভ পরীক্ষা"), "/live-exams"], [title]]} />

      {/* Hero */}
      <section className="hero relative mt-2 overflow-hidden rounded-3xl p-5 shadow-lg md:p-8">
        <div className="pointer-events-none absolute -top-20 -right-16 size-64 rounded-full bg-white/10" />
        <div className="relative">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <span className={cn("inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold", phaseBadge[1])}>
              {livePhase === "live" && <span className="size-1.5 animate-pulse rounded-full bg-white" />}
              {phaseBadge[0]}
            </span>
            <button type="button" onClick={copyShareUrl} className="inline-flex h-8 items-center gap-1.5 rounded-full bg-white/15 px-3 text-xs font-semibold hover:bg-white/25">
              <FontAwesomeIcon icon={faShareNodes} /> {L("Share", "শেয়ার")}
            </button>
          </div>

          <h1 className="bn mt-4 text-[1.6rem] leading-tight font-extrabold md:text-[2.1rem]">{title}</h1>
          {exam.description && <p className="mt-1.5 max-w-2xl text-sm text-white/85 md:text-base">{exam.description}</p>}
          <p className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-white/90">
            <span>
              <FontAwesomeIcon icon={faCalendarDays} className="mr-1.5" />
              {startsText}
            </span>
            <span>
              <FontAwesomeIcon icon={faUsers} className="mr-1.5" />
              {L(`${participants} registered`, `${num(participants)} জন রেজিস্টার্ড`)}
            </span>
          </p>

          {livePhase !== "completed" && (
            <div className="mt-6">
              <p className="mb-1.5 text-[0.7rem] font-semibold tracking-wide text-white/75 uppercase">{clockLabel}</p>
              <div className="flex gap-2">
                {[
                  [clock.d, L("Days", "দিন")],
                  [clock.h, L("Hours", "ঘণ্টা")],
                  [clock.m, L("Min", "মিনিট")],
                  [clock.s, L("Sec", "সেকেন্ড")],
                ].map(([value, label]) => (
                  <div key={label} className="w-[4.25rem] rounded-2xl bg-white/15 py-2 text-center backdrop-blur md:w-20">
                    <p className="font-mono text-2xl leading-tight font-extrabold tabular-nums md:text-3xl">{num(pad(value))}</p>
                    <p className="text-[0.65rem] text-white/75">{label}</p>
                  </div>
                ))}
              </div>
            </div>
          )}

          <div className="mt-6 flex flex-wrap items-center gap-3">
            {mainAction &&
              (mainAction.to ? (
                <Button asChild size="lg" className="h-12 rounded-full bg-white px-6 font-semibold text-primary hover:bg-white/90">
                  <Link to={mainAction.to}>
                    <FontAwesomeIcon icon={mainAction.icon} /> {mainAction.label}
                  </Link>
                </Button>
              ) : (
                <Button size="lg" onClick={mainAction.onClick} className={cn("h-12 rounded-full bg-white px-6 font-semibold text-primary hover:bg-white/90", canRegister && "hidden sm:inline-flex")}>
                  <FontAwesomeIcon icon={mainAction.icon} /> {mainAction.label}
                </Button>
              ))}
            {isRegistered && (
              <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/20 px-3 py-1.5 text-sm font-semibold text-white">
                <FontAwesomeIcon icon={faCircleCheck} className="text-emerald-300" /> {L("You're registered", "আপনি রেজিস্টার্ড")}
              </span>
            )}
            {livePhase === "upcoming" && (
              <button type="button" onClick={handleInterest} disabled={isInterested || interestBusy} aria-pressed={isInterested} className={cn("inline-flex h-10 items-center gap-1.5 rounded-full px-4 text-sm font-semibold transition-colors", isInterested ? "bg-white/25 text-white" : "bg-white/15 text-white hover:bg-white/25")}>
                <FontAwesomeIcon icon={interestBusy ? faSpinner : faHeart} spin={interestBusy} className={cn(isInterested && "text-rose-300")} />
                {isInterested ? L("Interested", "আগ্রহী") : L("I'm interested", "আমি আগ্রহী")}
                {interestCount > 0 && <span className="rounded-full bg-white/20 px-1.5 text-xs">{num(interestCount)}</span>}
              </button>
            )}
          </div>
        </div>
      </section>

      {/* Exam facts */}
      <div className="mt-4 grid grid-cols-4 gap-2">
        {[
          [faListOl, num(qCount), L("Questions", "প্রশ্ন")],
          [faClock, num(minutes), L("Minutes", "মিনিট")],
          [faStar, num(test?.total_marks || qCount), L("Marks", "নম্বর")],
          [faMinusCircle, neg > 0 ? `−${num(neg)}` : num(0), L("Per wrong", "প্রতি ভুলে")],
        ].map(([icon, value, label]) => (
          <div key={label} className="card flex flex-col items-center px-2 py-3 text-center">
            <FontAwesomeIcon icon={icon} className="text-sm text-indigo-600" />
            <p className="mt-1 text-lg leading-tight font-extrabold">{value}</p>
            <p className="text-[0.7rem] text-muted-foreground">{label}</p>
          </div>
        ))}
      </div>

      {/* Rules */}
      {livePhase !== "completed" && (
        <section className="card mt-4 p-4 md:p-5">
          <h2 className="flex items-center gap-2 text-[1.05rem] font-bold">
            <FontAwesomeIcon icon={faShieldHalved} className="text-indigo-600" /> {L("Exam rules", "পরীক্ষার নিয়ম")}
          </h2>
          <ul className="bn mt-3 grid gap-2 text-sm">
            {[
              L(`${qCount} MCQ questions, ${minutes} minutes, like the real 52nd BCS preliminary.`, `${num(qCount)}টি MCQ প্রশ্ন, সময় ${durationText}, ৫২তম বিসিএস প্রিলিমিনারির মতো।`),
              neg > 0 ? L(`${neg} mark is cut for each wrong answer. Skipping costs nothing.`, `প্রতিটি ভুল উত্তরে ${num(neg)} নম্বর কাটা যাবে। উত্তর না দিলে কাটা নেই।`) : L("No negative marking.", "কোনো নেগেটিভ মার্কিং নেই।"),
              L("The paper opens on Bangla, but you can start from any section and jump to any question.", "প্রশ্নপত্র বাংলা দিয়ে খুলবে, তবে যেকোনো বিভাগ থেকে শুরু করা যাবে, যেকোনো প্রশ্নে যাওয়া যাবে।"),
              L("Answers are saved on your phone as you tap. A refresh or a lost connection loses nothing.", "প্রতিটি উত্তর সাথে সাথে ফোনে সংরক্ষিত হয়। রিফ্রেশ হলে বা নেট চলে গেলেও উত্তর হারাবে না।"),
              L("When the time ends, your answer sheet is submitted by itself.", "সময় শেষ হলে উত্তরপত্র নিজে থেকেই জমা হয়ে যাবে।"),
              L(`Results and the merit list at ${dhakaTime(exam.results_at)}.`, `ফলাফল ও মেধাক্রম প্রকাশ ${/PM/.test(dhakaTime(exam.results_at)) ? "রাত " : ""}${num(dhakaTime(exam.results_at).replace(/ ?(AM|PM)/, ""))}-এ।`),
            ].map((text) => (
              <li key={text} className="flex items-start gap-2.5">
                <FontAwesomeIcon icon={faCircleCheck} className="mt-1 text-xs text-emerald-600" />
                <span>{text}</span>
              </li>
            ))}
          </ul>
          {examSections.length > 0 && (
            <div className="mt-4">
              <p className="mb-2 flex items-center gap-1.5 text-xs font-bold text-muted-foreground">
                <FontAwesomeIcon icon={faLayerGroup} /> {L("Sections", "বিভাগসমূহ")}
              </p>
              <div className="flex flex-wrap gap-1.5">
                {examSections.map((sec) => (
                  <span key={sec.slug} className="bn inline-flex items-center gap-1.5 rounded-full border bg-background px-3 py-1 text-sm font-medium">
                    {L(sec.name || sec.nameEn || sec.nameBn, sec.nameBn || sec.name)} <span className="text-xs font-bold text-indigo-600">{num(sec.count)}</span>
                  </span>
                ))}
              </div>
            </div>
          )}
          {livePhase === "live" && !canEnter && (
            <p className="mt-4 flex items-center gap-2 rounded-xl bg-indigo-500/5 px-3 py-2.5 text-sm">
              <FontAwesomeIcon icon={faPaperPlane} className="text-indigo-600" />
              <span>
                {L("Register (free) or ", "পরীক্ষা দিতে ফ্রি রেজিস্টার করুন অথবা ")}
                <Link to="/login" className="font-semibold text-indigo-600 underline">{L("log in", "লগইন করুন")}</Link>
                {L(" to take the exam.", "।")}
              </span>
            </p>
          )}
        </section>
      )}

      {/* Registered and waiting */}
      {isRegistered && livePhase === "upcoming" && (
        <section className="mt-4 flex items-start gap-3 rounded-2xl border border-success/30 bg-success/5 p-4">
          <FontAwesomeIcon icon={faCircleCheck} className="mt-0.5 text-xl text-success" />
          <div className="text-sm">
            <p className="font-bold text-success-ink">{L("Your seat is booked", "আপনার আসন নিশ্চিত")}</p>
            <p className="mt-0.5 text-muted-foreground">
              {L(
                `Registered with ${exam.my_registration.email}. We'll email you a reminder with your exam link 1 hour before it starts.`,
                `${exam.my_registration.email} দিয়ে রেজিস্টার করা হয়েছে। শুরুর ১ ঘণ্টা আগে পরীক্ষার লিংকসহ রিমাইন্ডার ইমেইল পাবেন।`
              )}
            </p>
          </div>
        </section>
      )}

      {/* How it works */}
      <section className="mt-6">
        <h2 className="mb-3 text-[1.05rem] font-bold">{L("How it works", "কীভাবে কাজ করে")}</h2>
        <ol className="grid gap-2.5 sm:grid-cols-3">
          {[
            [faCircleCheck, L("Register free", "ফ্রি রেজিস্টার করুন"), L("Just your name and email, in one step.", "শুধু নাম ও ইমেইল, এক ধাপেই।")],
            [faBell, L("Get a reminder", "রিমাইন্ডার পান"), L("We email you 1 hour before the exam starts.", "পরীক্ষার ১ ঘণ্টা আগে ইমেইলে মনে করিয়ে দেওয়া হবে।")],
            [faTrophy, L("Get your national rank", "জাতীয় র‍্যাংক জানুন"), L("Score at once, merit list and solutions after the exam.", "জমা দিলেই স্কোর, পরীক্ষা শেষে মেধাক্রম ও সমাধান।")],
          ].map(([icon, head, text], i) => (
            <li key={head} className="card flex items-start gap-3 p-4">
              <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                <FontAwesomeIcon icon={icon} />
              </span>
              <div>
                <p className="text-xs font-bold text-muted-foreground">{L(`Step ${i + 1}`, `ধাপ ${num(i + 1)}`)}</p>
                <p className="font-semibold">{head}</p>
                <p className="mt-0.5 text-sm text-muted-foreground">{text}</p>
              </div>
            </li>
          ))}
        </ol>
      </section>

      <LiveExamRegisterDialog
        open={dialogOpen}
        onOpenChange={(open) => {
          setDialogOpen(open)
          if (!open) setRegDone(null)
        }}
        examTitle={title}
        startsText={startsText}
        form={{ name, email, phone }}
        setForm={(f) => {
          setName(f.name)
          setEmail(f.email)
          setPhone(f.phone)
        }}
        busy={regBusy}
        onSubmit={handleRegister}
        done={regDone}
        onShare={copyShareUrl}
      />
      {canRegister && <LiveExamRegisterBar onClick={() => setDialogOpen(true)} countdown={`${clockLabel} ${clock.d ? `${clock.d}d ` : ""}${pad(clock.h)}:${pad(clock.m)}:${pad(clock.s)}`} />}
    </div>
  )
}
