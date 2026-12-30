import { useEffect, useMemo, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faArrowRight,
  faBolt,
  faCircleCheck,
  faClock,
  faListOl,
  faMedal,
  faMinusCircle,
  faStar,
  faTrophy,
  faUsers,
} from "@fortawesome/free-solid-svg-icons"
import { EmptyState, HeroCard, PageHeader } from "@/components/shared"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"
import { useLiveRegister } from "@/components/LiveExamRegisterButton"

const TZ = "Asia/Dhaka"

/** The current time, refreshed every second (for the countdowns). */
function useNow() {
  const [now, setNow] = useState(() => Date.now())
  useEffect(() => {
    const t = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(t)
  }, [])
  return now
}

/** Days, hours, minutes and seconds until a moment (null when it has passed). */
function parts(ms) {
  if (ms <= 0) return null
  const s = Math.floor(ms / 1000)
  return { d: Math.floor(s / 86400), h: Math.floor((s % 86400) / 3600), m: Math.floor((s % 3600) / 60), s: s % 60 }
}
const pad = (n) => String(n).padStart(2, "0")

/** "Starts in 01:12:05" (with days when more than one): the compact countdown on each card. */
function CardCountdown({ ms, label, tone }) {
  const p = parts(ms)
  if (!p) return null
  return (
    <div className={cn("shrink-0 rounded-xl px-2.5 py-1.5 text-right", tone === "live" ? "bg-destructive/10 text-destructive-ink" : "bg-primary/10 text-primary")}>
      <p className="text-[0.6rem] font-bold tracking-wide uppercase opacity-80">{label}</p>
      <p className="font-mono text-base leading-tight font-extrabold tabular-nums">
        {p.d > 0 && <span>{p.d}d </span>}
        {pad(p.h)}:{pad(p.m)}:{pad(p.s)}
      </p>
    </div>
  )
}


const PHASES = {
  live: { en: "Live now", bn: "চলছে", badge: "bg-destructive text-white", dot: true },
  upcoming: { en: "Upcoming", bn: "আসন্ন", badge: "bg-primary/10 text-primary" },
  completed: { en: "Completed", bn: "সম্পন্ন", badge: "bg-muted text-muted-foreground" },
}

function Stat({ icon, value, label }) {
  return (
    <div className="flex min-w-0 flex-col items-center rounded-xl bg-muted/50 px-2 py-2 text-center">
      <FontAwesomeIcon icon={icon} className="text-xs text-muted-foreground" />
      <span className="mt-0.5 text-sm font-bold leading-tight">{value}</span>
      <span className="truncate text-[0.65rem] text-muted-foreground">{label}</span>
    </div>
  )
}

function ExamCard({ exam, now, reg }) {
  const { L, num } = useApp()
  const start = new Date(exam.starts_at)
  const end = exam.ends_at ? new Date(exam.ends_at) : null
  const phase = PHASES[exam.phase] ?? PHASES.upcoming
  const test = exam.model_test
  const sub = exam.my_submission
  const registered = Boolean(exam.my_registration)


  const day = start.toLocaleDateString("en-GB", { timeZone: TZ, day: "numeric" })
  const month = start.toLocaleDateString("en-GB", { timeZone: TZ, month: "short" })
  const time = start.toLocaleTimeString("en-GB", { timeZone: TZ, hour: "numeric", minute: "2-digit", hour12: true })
  const weekday = start.toLocaleDateString("en-GB", { timeZone: TZ, weekday: "long" })

  const cta =
    exam.phase === "completed" || sub
      ? { to: `/app/live-exams/${exam.slug}/rank`, label: L("View rank & card", "র‍্যাংক ও কার্ড দেখুন"), icon: faTrophy, style: "bg-amber-500 text-white hover:bg-amber-500/90" }
      : exam.phase === "live"
        ? { to: `/live-exam/${exam.slug}`, label: L("Join the exam now", "এখনই পরীক্ষা দিন"), icon: faBolt, style: "bg-destructive text-white hover:bg-destructive/90" }
        : { to: `/live-exam/${exam.slug}`, label: registered ? L("Open exam page", "পরীক্ষার পেজ খুলুন") : L("Register free", "ফ্রি রেজিস্টার করুন"), icon: faArrowRight, style: "bg-primary text-primary-foreground hover:bg-primary/90" }

  return (
    <article className={cn("card overflow-hidden", exam.phase === "live" && "ring-2 ring-destructive/40")}>
      <div className="flex gap-3.5 p-4">
        {/* Date */}
        <div className={cn("flex w-14 shrink-0 flex-col items-center justify-center self-start rounded-xl py-2 text-center", exam.phase === "live" ? "bg-destructive/10 text-destructive-ink" : "bg-secondary text-secondary-foreground")}>
          <span className="text-[0.6rem] font-bold tracking-wide uppercase">{month}</span>
          <span className="text-2xl leading-none font-extrabold">{day}</span>
          <span className="mt-0.5 text-[0.6rem] font-semibold">{time}</span>
        </div>

        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-1.5">
            <span className={cn("inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[0.7rem] font-bold uppercase", phase.badge)}>
              {phase.dot && <span className="size-1.5 animate-pulse rounded-full bg-white" />}
              {L(phase.en, phase.bn)}
            </span>
            {registered && (
              <span className="inline-flex items-center gap-1 rounded-full bg-success/12 px-2.5 py-0.5 text-[0.7rem] font-semibold text-success-ink">
                <FontAwesomeIcon icon={faCircleCheck} className="text-[0.6rem]" /> {L("Registered", "রেজিস্টার্ড")}
              </span>
            )}
          </div>
          <h2 className="bn mt-1.5 text-[1.05rem] leading-snug font-bold">{L(exam.title, exam.title_bn || exam.title)}</h2>
          <p className="mt-0.5 text-xs text-muted-foreground">
            {weekday}, {time} (BD)
          </p>
        </div>
        {exam.phase === "upcoming" && <CardCountdown ms={start - now} label={L("Starts in", "শুরু হতে")} />}
        {exam.phase === "live" && end && <CardCountdown ms={end - now} label={L("Ends in", "শেষ হতে")} tone="live" />}
      </div>

      {/* Exam facts */}
      {test && (
        <div className="grid grid-cols-4 gap-1.5 px-4">
          <Stat icon={faListOl} value={num(test.total_questions)} label={L("Questions", "প্রশ্ন")} />
          <Stat icon={faClock} value={num(test.duration_minutes)} label={L("Minutes", "মিনিট")} />
          <Stat icon={faStar} value={num(test.total_marks)} label={L("Marks", "নম্বর")} />
          {test.negative_marking > 0 ? (
            <Stat icon={faMinusCircle} value={`−${test.negative_marking}`} label={L("Negative", "নেগেটিভ")} />
          ) : (
            <Stat icon={faUsers} value={num(exam.registrations_count)} label={L("Joined", "অংশগ্রহণ")} />
          )}
        </div>
      )}

      {/* My result */}
      {sub && (
        <div className="mx-4 mt-3 flex items-center gap-3 rounded-xl bg-amber-500/10 px-3.5 py-2.5">
          <FontAwesomeIcon icon={faMedal} className="text-lg text-amber-500" />
          <div className="min-w-0 flex-1 text-sm">
            <p className="font-bold">
              {sub.rank ? L(`Rank #${sub.rank}`, `র‍্যাংক #${num(sub.rank)}`) : L("Rank coming soon", "র‍্যাংক শিগগিরই")}
              <span className="font-medium text-muted-foreground"> · {L("Score", "স্কোর")} {sub.score}</span>
            </p>
            <p className="text-xs text-muted-foreground">
              {L(`${sub.correct} correct, ${sub.wrong} wrong`, `${num(sub.correct)}টি সঠিক, ${num(sub.wrong)}টি ভুল`)}
            </p>
          </div>
        </div>
      )}

      <div className="mt-3 flex items-center justify-between gap-3 border-t px-4 py-3">
        <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
          <FontAwesomeIcon icon={faUsers} className="text-[0.65rem]" />
          {L(`${exam.registrations_count} registered`, `${num(exam.registrations_count)} জন রেজিস্টার্ড`)}
        </span>
        {exam.phase !== "completed" && exam.phase !== "live" && !sub && !registered && !reg?.isRegistered(exam.slug) ? (
          <button type="button" onClick={() => reg.open(exam)} className={cn("inline-flex h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors", cta.style)}>
            <FontAwesomeIcon icon={cta.icon} className="text-xs" /> {cta.label}
          </button>
        ) : (
        <Link to={cta.to} className={cn("inline-flex h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors", cta.style)}>
          <FontAwesomeIcon icon={cta.icon} className="text-xs" /> {cta.label}
        </Link>
        )}
      </div>
    </article>
  )
}

/** "Live exams & rank": the weekly live exams, grouped by what the student can do now. */
export default function LiveExamList({ exams = [], loading }) {
  const { L, num } = useApp()
  const reg = useLiveRegister()
  const now = useNow()

  const groups = useMemo(
    () => [
      { key: "live", title: L("Live now", "এখন চলছে"), items: exams.filter((e) => e.phase === "live") },
      { key: "upcoming", title: L("Upcoming", "আসন্ন পরীক্ষা"), items: exams.filter((e) => e.phase === "upcoming").sort((a, b) => a.starts_at.localeCompare(b.starts_at)) },
      { key: "completed", title: L("Completed", "সম্পন্ন পরীক্ষা"), items: exams.filter((e) => e.phase === "completed") },
    ],
    [exams, L]
  )
  const taken = exams.filter((e) => e.my_submission).length
  const ranks = exams.map((e) => e.my_submission?.rank).filter(Boolean)
  const best = ranks.length ? Math.min(...ranks) : null

  // The exam to feature: one running now, otherwise the next one.
  const next = groups[0].items[0] ?? groups[1].items[0] ?? null
  const isLive = next?.phase === "live"
  const target = next ? new Date(isLive ? next.ends_at : next.starts_at) - now : 0
  const clock = parts(target)
  const nextStart = next ? new Date(next.starts_at) : null

  return (
    <div className="space-y-6">
      <PageHeader
        title={L("Live exams & rank", "লাইভ পরীক্ষা ও র‍্যাংক")}
        subtitle={L(
          `Weekly free exams with a national rank.${taken ? ` You took ${taken}${best ? `, best rank #${best}` : ""}.` : ""}`,
          `সাপ্তাহিক ফ্রি পরীক্ষা ও জাতীয় র‍্যাংক।${taken ? ` আপনি দিয়েছেন ${num(taken)}টি${best ? `, সেরা র‍্যাংক #${num(best)}` : ""}।` : ""}`
        )}
      />

      {/* The next exam, with its countdown */}
      {next && (
        <HeroCard>
          <div className="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div className="min-w-0 space-y-1">
              <div className="flex flex-wrap items-center gap-2">
                <span className="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-semibold">
                  <span className={cn("size-1.5 rounded-full", isLive ? "animate-pulse bg-red-400" : "bg-glow")} />
                  {isLive ? L("Live now", "এখন চলছে") : L("Next live exam", "পরের লাইভ পরীক্ষা")}
                </span>
                {next.my_registration && <span className="text-xs text-white/80">✓ {L("You're registered", "আপনি রেজিস্টার্ড")}</span>}
              </div>
              <h2 className="bn text-xl font-bold md:text-2xl">{L(next.title, next.title_bn || next.title)}</h2>
              <p className="text-sm text-white/85">
                {nextStart.toLocaleString("en-GB", { timeZone: TZ, weekday: "short", day: "numeric", month: "short", hour: "numeric", minute: "2-digit", hour12: true })} (BD)
                {next.model_test && ` · ${num(next.model_test.total_questions)} ${L("questions", "প্রশ্ন")} · ${num(next.model_test.duration_minutes)} ${L("min", "মিনিট")}`}
              </p>
            </div>

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center lg:flex-col lg:items-end">
              {clock && (
                <div>
                  <p className="mb-1 text-[0.7rem] font-semibold tracking-wide text-white/75 uppercase">{isLive ? L("Ends in", "শেষ হতে বাকি") : L("Starts in", "শুরু হতে বাকি")}</p>
                  <div className="flex gap-1.5">
                    {[
                      [clock.d, L("days", "দিন")],
                      [clock.h, L("hrs", "ঘণ্টা")],
                      [clock.m, L("min", "মিনিট")],
                      [clock.s, L("sec", "সেকেন্ড")],
                    ].map(([value, label]) => (
                      <div key={label} className="w-14 rounded-xl bg-white/15 py-1.5 text-center backdrop-blur">
                        <p className="font-mono text-xl leading-tight font-extrabold tabular-nums">{pad(value)}</p>
                        <p className="text-[0.6rem] text-white/75">{label}</p>
                      </div>
                    ))}
                  </div>
                </div>
              )}
              {!isLive && !next.my_registration && !reg.isRegistered(next.slug) ? (
                <Button type="button" onClick={() => reg.open(next)} className="rounded-full bg-white font-semibold text-primary hover:bg-white/90">
                  <FontAwesomeIcon icon={faArrowRight} className="mr-1.5 text-xs" />
                  {L("Register free", "ফ্রি রেজিস্টার")}
                </Button>
              ) : (
              <Button asChild className="rounded-full bg-white font-semibold text-primary hover:bg-white/90">
                <Link to={`/live-exam/${next.slug}`}>
                  <FontAwesomeIcon icon={isLive ? faBolt : faArrowRight} className="mr-1.5 text-xs" />
                  {isLive ? L("Join now", "এখনই দিন") : next.my_registration ? L("Open exam page", "পরীক্ষার পেজ") : L("Register free", "ফ্রি রেজিস্টার")}
                </Link>
              </Button>
              )}
            </div>
          </div>
        </HeroCard>
      )}

      {loading && (
        <div className="grid gap-4 md:grid-cols-2">
          {[0, 1].map((i) => (
            <div key={i} className="h-56 animate-pulse rounded-2xl border bg-muted/40" />
          ))}
        </div>
      )}

      {!loading && exams.length === 0 && (
        <EmptyState
          icon={<FontAwesomeIcon icon={faTrophy} />}
          title={L("No live exams yet", "এখনো কোনো লাইভ পরীক্ষা নেই")}
          text={L("Weekly free live exams appear here. We'll email you before the next one.", "সাপ্তাহিক ফ্রি লাইভ পরীক্ষা এখানে দেখা যাবে। পরের পরীক্ষার আগে ইমেইলে জানানো হবে।")}
        />
      )}

      {groups.map(
        (group) =>
          group.items.length > 0 && (
            <section key={group.key}>
              <h2 className="mb-3 flex items-center gap-2 text-[1.05rem] font-bold">
                {group.key === "live" && <span className="size-2 animate-pulse rounded-full bg-destructive" />}
                {group.title}
                <span className="rounded-full bg-muted px-2 py-0.5 text-xs font-semibold text-muted-foreground">{num(group.items.length)}</span>
              </h2>
              <div className="grid gap-4 md:grid-cols-2">
                {group.items.map((exam) => (
                  <ExamCard key={exam.id} exam={exam} now={now} reg={reg} />
                ))}
              </div>
            </section>
          )
      )}
      {reg.dialog}
    </div>
  )
}
