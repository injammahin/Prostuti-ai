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
} from "@fortawesome/free-solid-svg-icons"
import { LiveExamRegisterBar, LiveExamRegisterDialog } from "@/components/LiveExamRegister"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { Crumbs } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { liveExamsApi } from "@/lib/api"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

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

function formatCountdown(ms) {
  if (ms <= 0) return "00:00:00"
  const totalSec = Math.floor(ms / 1000)
  const d = Math.floor(totalSec / 86400)
  const h = Math.floor((totalSec % 86400) / 3600)
  const m = Math.floor((totalSec % 3600) / 60)
  const s = totalSec % 60
  const pad = (n) => String(n).padStart(2, "0")
  return d > 0 ? `${d}d ${pad(h)}h ${pad(m)}m ${pad(s)}s` : `${pad(h)}:${pad(m)}:${pad(s)}`
}

export default function LiveExamDetail() {
  const { slug } = useParams()
  const { L, num, user, isGuest } = useApp()
  const storageKey = `bd3schools:live-token:${slug}`

  const [token, setToken] = useState(() => {
    try {
      return localStorage.getItem(storageKey) || ""
    } catch {
      return ""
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

  // Exam runner state
  const [inExam, setInExam] = useState(false)
  const [questions, setQuestions] = useState([])
  const [answers, setAnswers] = useState({})
  const [remainingSec, setRemainingSec] = useState(0)
  const [submitting, setSubmitting] = useState(false)
  const startedAtRef = useRef(0)

  useEffect(() => {
    if (user && !isGuest) {
      setName((v) => v || user.name || "")
      setEmail((v) => v || user.email || "")
      setPhone((v) => v || user.phone || "")
    }
  }, [user, isGuest])

  const loadExam = useCallback(async () => {
    try {
      setLoading(true)
      const res = await liveExamsApi.show(slug, token)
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
    const id = setInterval(() => setNowMs(Date.now()), 1000)
    return () => clearInterval(id)
  }, [])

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
      // The pop-up switches to its success screen (the server has emailed the confirmation).
      setRegDone({ email: res.registration?.email || email.trim(), already: Boolean(res.already_registered) })
      setDialogOpen(true)
      await loadExam()
    } catch (err) {
      toast.error(err?.message || L("Registration failed.", "রেজিস্ট্রেশন ব্যর্থ হয়েছে।"))
    } finally {
      setRegBusy(false)
    }
  }

  const handleStartExam = async () => {
    try {
      const res = await liveExamsApi.questions(slug, token)
      if (res.already_submitted) {
        toast.info(L("You have already submitted this exam.", "আপনি ইতোমধ্যেই এই পরীক্ষা জমা দিয়েছেন।"))
        await loadExam()
        return
      }
      setQuestions(res.questions || [])
      setRemainingSec(res.remaining_seconds || 3600)
      startedAtRef.current = Date.now()
      setInExam(true)
      window.scrollTo(0, 0)
    } catch (err) {
      toast.error(err?.message || L("Could not load live exam questions.", "লাইভ পরীক্ষার প্রশ্ন লোড করা যায়নি।"))
    }
  }

  const handleSubmitExam = useCallback(async () => {
    if (submitting) return
    setSubmitting(true)
    try {
      const usedSeconds = Math.max(1, Math.round((Date.now() - startedAtRef.current) / 1000))
      await liveExamsApi.submit(slug, { answers, used_seconds: usedSeconds, token: token || undefined })
      toast.success(L("Exam submitted! Your national rank email will arrive 30 minutes after the exam ends.", "পরীক্ষা জমা হয়েছে! পরীক্ষা শেষের ৩০ মিনিট পর ইমেইলে র‍্যাংক পাঠানো হবে।"))
      setInExam(false)
      await loadExam()
    } catch (err) {
      toast.error(err?.message || L("Failed to submit exam.", "পরীক্ষা জমা দেওয়া যায়নি।"))
    } finally {
      setSubmitting(false)
    }
  }, [submitting, slug, answers, token, loadExam, L])

  useEffect(() => {
    if (!inExam) return
    const timer = setInterval(() => {
      setRemainingSec((prev) => {
        if (prev <= 1) {
          clearInterval(timer)
          handleSubmitExam()
          return 0
        }
        return prev - 1
      })
    }, 1000)
    return () => clearInterval(timer)
  }, [inExam, handleSubmitExam])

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

  if (inExam) {
    const answeredCount = Object.keys(answers).length
    return (
      <div className="mx-auto max-w-4xl px-4 py-6">
        <div className="sticky top-16 z-30 mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card/95 p-4 shadow-sm backdrop-blur-md">
          <div>
            <p className="text-xs font-semibold text-primary uppercase">{L("Live Exam in Progress", "লাইভ পরীক্ষা চলছে")}</p>
            <h1 className="text-base font-bold md:text-lg">{L(exam.title, exam.title_bn || exam.title)}</h1>
          </div>
          <div className="flex items-center gap-3">
            <div className="rounded-xl bg-muted px-3 py-1.5 text-sm font-semibold">
              {num(answeredCount)} / {num(questions.length)}
            </div>
            <div className={cn("rounded-xl px-3.5 py-1.5 font-mono text-sm font-bold", remainingSec < 300 ? "bg-rose-500/15 text-rose-600" : "bg-primary/10 text-primary")}>
              <FontAwesomeIcon icon={faClock} className="mr-1.5" />
              {formatCountdown(remainingSec * 1000)}
            </div>
            <Button onClick={handleSubmitExam} disabled={submitting}>
              {submitting ? L("Submitting…", "জমা হচ্ছে…") : L("Submit Exam", "জমা দিন")}
            </Button>
          </div>
        </div>

        <div className="space-y-4">
          {questions.map((q, idx) => {
            const qKey = String(q.id ?? q.number ?? idx + 1)
            const chosen = answers[qKey]
            return (
              <div key={qKey} className="rounded-2xl border bg-card p-5">
                <p className="text-xs font-semibold text-muted-foreground">
                  {L("Question", "প্রশ্ন")} {num(idx + 1)} {q.subject_name ? `· ${q.subject_name}` : ""}
                </p>
                <p className="mt-1.5 text-base font-medium leading-relaxed">{q.body}</p>
                <div className="mt-4 grid gap-2 sm:grid-cols-2">
                  {(q.options || []).map((opt, optIdx) => (
                    <button
                      key={optIdx}
                      type="button"
                      onClick={() => setAnswers((prev) => ({ ...prev, [qKey]: optIdx }))}
                      className={cn(
                        "flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-left text-sm transition-colors",
                        chosen === optIdx
                          ? "border-primary bg-primary/10 font-semibold text-primary"
                          : "hover:border-primary/40 hover:bg-muted/40"
                      )}
                    >
                      <span className="grid size-6 shrink-0 place-items-center rounded-full border text-xs font-bold">
                        {["ক", "খ", "গ", "ঘ"][optIdx] || String.fromCharCode(65 + optIdx)}
                      </span>
                      <span>{opt}</span>
                    </button>
                  ))}
                </div>
              </div>
            )
          })}
        </div>

        <div className="mt-8 flex justify-end">
          <Button size="lg" onClick={handleSubmitExam} disabled={submitting}>
            {submitting ? L("Submitting…", "জমা হচ্ছে…") : L("Finish & Submit Live Exam", "পরীক্ষা শেষ করে জমা দিন")}
          </Button>
        </div>
      </div>
    )
  }

  const isRegistered = Boolean(exam.my_registration)
  const hasSubmitted = Boolean(exam.my_submission)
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
    live: [L("Live now", "লাইভ চলছে"), "bg-red-500 text-white"],
    upcoming: [L("Upcoming live exam", "আসন্ন লাইভ পরীক্ষা"), "bg-white/20 text-white"],
    awaiting_results: [L("Ranks being prepared", "র‍্যাংক প্রস্তুত হচ্ছে"), "bg-amber-400 text-amber-950"],
    completed: [L("Results published", "ফলাফল প্রকাশিত"), "bg-white/20 text-white"],
  }[livePhase]
  const test = exam.model_test
  const startsText = formatDhaka(exam.starts_at)

  const mainAction = hasSubmitted || livePhase === "completed" || livePhase === "awaiting_results"
    ? { to: `/app/live-exams/${exam.slug}/rank`, icon: faTrophy, label: L("View national rank", "জাতীয় র‍্যাংক দেখুন") }
    : livePhase === "live" && isRegistered
      ? { onClick: handleStartExam, icon: faBolt, label: L("Start the exam now", "এখনই পরীক্ষা শুরু করুন") }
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
              {L(`${exam.registrations_count} registered`, `${num(exam.registrations_count)} জন রেজিস্টার্ড`)}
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
                    <p className="font-mono text-2xl leading-tight font-extrabold tabular-nums md:text-3xl">{pad(value)}</p>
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
            {isRegistered && !hasSubmitted && (
              <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/20 px-3 py-1.5 text-sm font-semibold text-white">
                <FontAwesomeIcon icon={faCircleCheck} className="text-emerald-300" /> {L("You're registered", "আপনি রেজিস্টার্ড")}
              </span>
            )}
          </div>
        </div>
      </section>

      {/* Exam facts */}
      {test && (
        <div className="mt-4 grid grid-cols-4 gap-2">
          {[
            [faListOl, num(test.total_questions), L("Questions", "প্রশ্ন")],
            [faClock, num(test.duration_minutes), L("Minutes", "মিনিট")],
            [faStar, num(test.total_marks), L("Marks", "নম্বর")],
            [faMinusCircle, test.negative_marking > 0 ? `−${test.negative_marking}` : "0", L("Negative", "নেগেটিভ")],
          ].map(([icon, value, label]) => (
            <div key={label} className="card flex flex-col items-center px-2 py-3 text-center">
              <FontAwesomeIcon icon={icon} className="text-sm text-primary" />
              <p className="mt-1 text-lg leading-tight font-extrabold">{value}</p>
              <p className="text-[0.7rem] text-muted-foreground">{label}</p>
            </div>
          ))}
        </div>
      )}

      {/* My result */}
      {hasSubmitted && (
        <section className="card mt-4 p-5">
          <h2 className="flex items-center gap-2 font-bold text-success-ink">
            <FontAwesomeIcon icon={faCircleCheck} /> {L("You've submitted this exam", "আপনি পরীক্ষা জমা দিয়েছেন")}
          </h2>
          <div className="mt-3 grid grid-cols-3 gap-2">
            {[
              [L("Score", "স্কোর"), exam.my_submission.score],
              [L("Correct / Wrong", "সঠিক / ভুল"), `${num(exam.my_submission.correct)} / ${num(exam.my_submission.wrong)}`],
              [L("National rank", "জাতীয় র‍্যাংক"), livePhase === "completed" && exam.my_submission.rank ? `#${num(exam.my_submission.rank)}` : L("Soon", "শিগগিরই")],
            ].map(([label, value]) => (
              <div key={label} className="rounded-xl bg-muted/50 p-3 text-center">
                <p className="text-xl leading-tight font-extrabold text-primary">{value}</p>
                <p className="mt-0.5 text-[0.7rem] text-muted-foreground">{label}</p>
              </div>
            ))}
          </div>
        </section>
      )}

      {/* Registered and waiting */}
      {isRegistered && !hasSubmitted && livePhase === "upcoming" && (
        <section className="mt-4 flex items-start gap-3 rounded-2xl border border-success/30 bg-success/5 p-4">
          <FontAwesomeIcon icon={faCircleCheck} className="mt-0.5 text-xl text-success" />
          <div className="text-sm">
            <p className="font-bold text-success-ink">{L("Your seat is booked", "আপনার আসন নিশ্চিত")}</p>
            <p className="mt-0.5 text-muted-foreground">
              {L(
                `Confirmation sent to ${exam.my_registration.email}. We'll email you a reminder 1 hour before it starts.`,
                `${exam.my_registration.email} ঠিকানায় কনফার্মেশন পাঠানো হয়েছে। শুরুর ১ ঘণ্টা আগে রিমাইন্ডার ইমেইল পাবেন।`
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
            [faCircleCheck, L("Register free", "ফ্রি রেজিস্টার করুন"), L("Name and email. A confirmation email arrives at once.", "নাম ও ইমেইল দিন। সাথে সাথে কনফার্মেশন ইমেইল।")],
            [faBell, L("Get a reminder", "রিমাইন্ডার পান"), L("We email you 1 hour before the exam starts.", "পরীক্ষার ১ ঘণ্টা আগে ইমেইলে মনে করিয়ে দেওয়া হবে।")],
            [faTrophy, L("Get your national rank", "জাতীয় র‍্যাংক জানুন"), L("Ranks and your rank card 30 minutes after it ends.", "শেষের ৩০ মিনিট পর র‍্যাংক ও র‍্যাংক কার্ড।")],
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
