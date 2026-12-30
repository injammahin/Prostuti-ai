import { useEffect, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBell, faCheck, faCircleCheck, faTrophy, faArrowRight } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { LiveExamRegisterDialog } from "@/components/LiveExamRegister"
import { liveExamsApi } from "@/lib/api"
import { useSpotlight } from "@/lib/live-spotlight"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"

const MIN = 60000
const SHOW_COUNT_FROM = 20

/** Re-renders once a minute: enough for a days/hours/minutes countdown. */
function useNow() {
  const [now, setNow] = useState(() => Date.now())
  useEffect(() => {
    const t = setInterval(() => setNow(Date.now()), 30000)
    return () => clearInterval(t)
  }, [])
  return now
}

const storeKey = (slug) => `live-interest:${slug || "weekly"}`
function interested(slug) {
  try {
    return localStorage.getItem(storeKey(slug)) === "1"
  } catch {
    return false
  }
}

/**
 * The weekly live model test: countdown to Friday 8 pm, "I'm interested" and register, or "join now" while it runs.
 * Renders nothing until the server says there is a test, and nothing when the request fails.
 */
export default function LiveExamPromo({ source = "dashboard", variant = "card", className }) {
  const { L, num, user } = useApp()
  const spot = useSpotlight()
  const now = useNow()
  const next = spot?.next ?? null
  // The page may stay open past 8 pm: the countdown then turns into "join now" by itself.
  const startsAt = next ? new Date(next.starts_at).getTime() : 0
  const endsAt = next?.ends_at ? new Date(next.ends_at).getTime() : startsAt + 90 * MIN
  const liveNow = Boolean(spot?.live_now) || (next ? now >= startsAt && now < endsAt : false)
  const liveSlug = (typeof spot?.live_now === "object" && spot.live_now?.slug) || next?.slug
  const [clicked, setClicked] = useState(false)
  const [count, setCount] = useState(null)
  const [busy, setBusy] = useState(false)
  const done = clicked || (next?.slug ? interested(next.slug) : false)
  // Registering opens the form right here (filled in for a logged-in student), not on the exam page.
  const [regOpen, setRegOpen] = useState(false)
  const [form, setForm] = useState({ name: "", email: "", phone: "" })
  const [regBusy, setRegBusy] = useState(false)
  const [regDone, setRegDone] = useState(null)
  const [registeredNow, setRegisteredNow] = useState(false)

  if (!spot || (!next && !liveNow) || (next && !liveNow && now >= endsAt)) return null

  const slug = liveNow ? liveSlug : next.slug
  const href = slug ? `/live-exam/${slug}` : "/live-exams"
  const shownCount = count ?? next?.interested_count ?? 0
  const tokenKey = `bd3schools:live-token:${slug}`
  const registered = registeredNow || (() => {
    try {
      return Boolean(localStorage.getItem(tokenKey))
    } catch {
      return false
    }
  })()
  const startsText = next?.starts_at
    ? new Date(next.starts_at).toLocaleString(L("en-GB", "bn-BD"), { timeZone: "Asia/Dhaka", weekday: "long", day: "numeric", month: "long", hour: "numeric", minute: "2-digit" })
    : ""

  const openRegister = () => {
    setForm({ name: user?.name ?? "", email: user?.email ?? "", phone: "" })
    setRegDone(null)
    setRegOpen(true)
  }

  const onRegister = async (e) => {
    e?.preventDefault?.()
    if (!form.name.trim() || !form.email.trim()) {
      toast.error(L("Please enter your name and email.", "আপনার নাম ও ইমেইল দিন।"))
      return
    }
    setRegBusy(true)
    try {
      const res = await liveExamsApi.register(slug, { name: form.name.trim(), email: form.email.trim(), phone: form.phone.trim() || undefined })
      const tok = res.registration?.token || ""
      if (tok) {
        try {
          localStorage.setItem(tokenKey, tok)
        } catch {}
      }
      setRegisteredNow(true)
      setRegDone({ email: res.registration?.email || form.email.trim(), already: Boolean(res.already_registered) })
    } catch (err) {
      toast.error(err?.message || L("Registration failed.", "রেজিস্ট্রেশন ব্যর্থ হয়েছে।"))
    } finally {
      setRegBusy(false)
    }
  }

  const onShare = async () => {
    const url = `${window.location.origin}${href}`
    try {
      if (navigator.share) {
        await navigator.share({ title: next?.title, url })
      } else {
        await navigator.clipboard.writeText(url)
        toast.success(L("Link copied", "লিংক কপি হয়েছে"))
      }
    } catch {}
  }

  const onInterest = async () => {
    if (busy || done) return
    setBusy(true)
    try {
      const res = await liveExamsApi.interest({ slug: next?.slug, source })
      if (typeof res?.count === "number") setCount(res.count)
    } catch {
      // Still thank them: a lost click is not worth an error box.
    }
    try {
      localStorage.setItem(storeKey(next?.slug), "1")
    } catch {
      // Private mode: remembered for this page only.
    }
    setClicked(true)
    setBusy(false)
  }

  const left = next ? Math.max(0, startsAt - now) : 0
  const d = Math.floor(left / (1440 * MIN))
  const h = Math.floor((left % (1440 * MIN)) / (60 * MIN))
  const m = Math.floor((left % (60 * MIN)) / MIN)

  const compact = variant === "compact"

  return (
    <>
    <div
      className={cn(
        "no-print relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-600/20",
        compact ? "p-3.5" : "p-4 md:p-5",
        className,
      )}
    >
      <span aria-hidden className="pointer-events-none absolute -top-10 -right-8 size-32 rounded-full bg-white/10" />
      <span aria-hidden className="pointer-events-none absolute -bottom-12 -left-6 size-28 rounded-full bg-violet-400/20" />

      <div className="relative flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="min-w-0">
          <p className="flex flex-wrap items-center gap-2 text-[0.7rem] font-bold tracking-wide">
            {liveNow ? (
              <span className="inline-flex items-center gap-1.5 rounded-full bg-rose-500 px-2 py-0.5">
                <span className="relative flex size-2">
                  <span className="absolute inline-flex size-full animate-ping rounded-full bg-white opacity-75" />
                  <span className="relative inline-flex size-2 rounded-full bg-white" />
                </span>
                LIVE
              </span>
            ) : (
              <span className="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2 py-0.5">
                <FontAwesomeIcon icon={faTrophy} className="text-[0.65rem] text-amber-300" /> {L("Weekly", "সাপ্তাহিক")}
              </span>
            )}
            <span className="bn text-white/80">{L("Every Friday 8 pm", "প্রতি শুক্রবার রাত ৮টা")}</span>
          </p>
          <p className={cn("bn mt-1.5 leading-snug font-bold", compact ? "text-base" : "text-lg md:text-xl")}>
            {liveNow ? L("Live model test is on now", "লাইভ মডেল টেস্ট এখন চলছে") : L("Weekly live model test", "সাপ্তাহিক লাইভ মডেল টেস্ট")}
          </p>
          <p className="bn mt-0.5 text-xs text-white/80 md:text-sm">{L("150 questions · 1 h 30 min · Free · Merit rank", "১৫০ প্রশ্ন · ১ ঘণ্টা ৩০ মিনিট · ফ্রি · মেধাক্রম")}</p>
        </div>

        {!liveNow && (
          <div className="flex shrink-0 gap-1.5" aria-label={L("Time left", "বাকি সময়")}>
            {[
              [d, L("days", "দিন")],
              [h, L("hours", "ঘণ্টা")],
              [m, L("min", "মিনিট")],
            ].map(([v, label]) => (
              <span key={label} className="grid min-w-12 place-items-center rounded-xl bg-white/15 px-2 py-1.5 backdrop-blur">
                <span className="text-lg leading-none font-extrabold tabular-nums">{num(String(v).padStart(2, "0"))}</span>
                <span className="bn mt-0.5 text-[0.65rem] text-white/75">{label}</span>
              </span>
            ))}
          </div>
        )}
      </div>

      <div className="relative mt-3 flex flex-wrap items-center gap-2">
        {liveNow ? (
          <Link to={href} className="bn inline-flex h-10 items-center gap-2 rounded-full bg-white px-5 text-sm font-bold text-indigo-700 hover:bg-white/90">
            {L("On now · Join", "এখন চলছে · যোগ দিন")} <FontAwesomeIcon icon={faArrowRight} className="text-xs" />
          </Link>
        ) : (
          <>
            {registered ? (
              <Link to={href} className="bn inline-flex h-10 items-center gap-2 rounded-full bg-white px-5 text-sm font-bold text-emerald-700 hover:bg-white/90">
                <FontAwesomeIcon icon={faCircleCheck} className="text-xs" /> {L("Registered · Exam page", "রেজিস্টার্ড · পরীক্ষার পাতা")}
              </Link>
            ) : (
              <button type="button" onClick={openRegister} className="bn inline-flex h-10 items-center gap-2 rounded-full bg-white px-5 text-sm font-bold text-indigo-700 hover:bg-white/90">
                {L("Register", "রেজিস্টার করুন")} <FontAwesomeIcon icon={faArrowRight} className="text-xs" />
              </button>
            )}
            <button
              type="button"
              onClick={onInterest}
              disabled={busy || done}
              className={cn(
                "bn inline-flex h-10 items-center gap-2 rounded-full border px-4 text-sm font-semibold transition",
                done ? "border-emerald-300/50 bg-emerald-400/20 text-white" : "border-white/30 bg-white/10 text-white hover:bg-white/20",
              )}
            >
              <FontAwesomeIcon icon={done ? faCheck : faBell} className="text-xs" />
              {done ? L("Interest noted", "আগ্রহ জানানো হয়েছে") : L("I'm interested", "আমি আগ্রহী")}
            </button>
          </>
        )}
        {!liveNow && shownCount >= SHOW_COUNT_FROM && (
          <span className="bn text-xs text-white/80">{L(`${shownCount} interested`, `${num(shownCount)} জন আগ্রহী`)}</span>
        )}
      </div>
    </div>
      <LiveExamRegisterDialog
        open={regOpen}
        onOpenChange={setRegOpen}
        examTitle={next?.title ?? ""}
        startsText={startsText}
        form={form}
        setForm={setForm}
        busy={regBusy}
        onSubmit={onRegister}
        done={regDone}
        onShare={onShare}
      />
    </>
  )
}
