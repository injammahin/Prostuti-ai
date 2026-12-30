import { useEffect, useMemo, useRef, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faArrowRight, faBookOpen, faBrain, faCalendarDays, faCheck, faChevronDown, faClipboardCheck, faCrown, faFireFlameCurved, faListCheck, faLock, faRotate, faRotateLeft,
} from "@fortawesome/free-solid-svg-icons"
import { HeroCard, PageHeader, Ring } from "@/components/shared"
import LaunchNote from "@/components/LaunchNote"
import { useExamDates } from "@/components/ExamCountdown"
import { useApp } from "@/lib/app-context"
import { TARGET_SUBJECTS } from "@/lib/bcs-target"
import { hasNotes } from "@/lib/bcs-target-topic"
import { prelimOf, FREE_DAYS, buildPlan, daysBetween, isDayDone, readPlanState, savePlanState, streakOf, todayDhaka } from "@/lib/study-plan"
import { useProPrice } from "@/lib/pro-price"
import { trackPro } from "@/lib/pro-track"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

const TOPICS = Object.fromEntries(TARGET_SUBJECTS.flatMap((s) => s.topics.map((t) => [`${s.slug}/${t.id}`, { ...t, subject: s }])))
const topicOf = (it) => TOPICS[`${it.subject}/${it.topic}`]
/** Locked days shown blurred under the Pro card, as a taste of what comes next. */
const PREVIEW_LOCKED = 4

const KIND = {
  read: { icon: faBookOpen, tone: "bg-sky-500/12 text-sky-700 dark:text-sky-300" },
  practice: { icon: faListCheck, tone: "bg-emerald-500/12 text-emerald-700 dark:text-emerald-300" },
  intel: { icon: faBrain, tone: "bg-fuchsia-500/12 text-fuchsia-700 dark:text-fuchsia-300" },
  revise: { icon: faRotate, tone: "bg-violet-500/12 text-violet-700 dark:text-violet-300" },
  mock: { icon: faClipboardCheck, tone: "bg-indigo-500/12 text-indigo-700 dark:text-indigo-300" },
}

/** The saved start date (today the first time) and the ticks, kept in the browser so guests can use the plan too. */
function usePlanState() {
  const [state, setState] = useState(() => readPlanState() ?? { start: todayDhaka(), done: {} })
  useEffect(() => savePlanState(state), [state])
  return [state, setState]
}

/** "Study plan to the 52nd Special BCS prelim": what to read each day until the exam, week 1 free. */
export default function StudyPlan() {
  const { L, num, isPro } = useApp()
  const exam = useExamDates()
  const prelim = prelimOf(exam)
  const [state, setState] = usePlanState()
  const today = todayDhaka()
  const plan = useMemo(() => buildPlan({ start: state.start, prelim, available: hasNotes }), [state.start, prelim])
  const todayIndex = daysBetween(state.start, today)
  const [open, setOpen] = useState(todayIndex)
  const daysLeft = daysBetween(today, prelim)

  useSeo({
    title: L("Daily study plan to the 52nd BCS prelim — bd3schools", "৫২তম বিসিএস প্রিলি: প্রতিদিনের পড়ার পরিকল্পনা — bd3schools"),
    description: "৫২তম বিশেষ বিসিএস প্রিলিমিনারি পর্যন্ত প্রতিদিন কী পড়বেন: টপিক, অনুশীলন, বুদ্ধিমত্তার ২০টি প্রশ্ন ও সাপ্তাহিক মডেল টেস্ট।",
  })
  useEffect(() => trackPro("plan_view", { pro: isPro ? 1 : 0 }, { once: true }), [isPro])

  const locked = (day) => !isPro && day.index >= FREE_DAYS
  const toggle = (day, key) =>
    setState((s) => {
      const list = s.done[day.index] ?? []
      const next = list.includes(key) ? list.filter((k) => k !== key) : [...list, key]
      return { ...s, done: { ...s.done, [day.index]: next } }
    })
  const restart = () => {
    if (!window.confirm(L("Start the plan again from today? Your ticks will be cleared.", "আজ থেকে আবার শুরু করবেন? আগের টিকগুলো মুছে যাবে।"))) return
    setState({ start: today, done: {} })
    setOpen(0)
  }

  const totalTasks = plan.days.reduce((n, d) => n + d.tasks.length, 0)
  const doneTasks = plan.days.reduce((n, d) => n + d.tasks.filter((t) => state.done[d.index]?.includes(t.key)).length, 0)
  const pct = totalTasks ? Math.round((doneTasks / totalTasks) * 100) : 0
  const streak = streakOf(plan, state.done, todayIndex)
  const todayDay = plan.days[todayIndex]
  const freeDays = plan.days.filter((d) => !locked(d))
  const lockedDays = plan.days.filter(locked)

  return (
    <div className="space-y-5 md:space-y-6">
      <PageHeader back="/app/bcs-target" title={L("Daily study plan", "প্রতিদিনের পড়ার পরিকল্পনা")} subtitle={L("52nd Special BCS Target", "৫২তম বিশেষ বিসিএস টার্গেট")} className="mb-4 md:mb-5" />

      <HeroCard className="relative overflow-hidden">
        <FontAwesomeIcon icon={faCalendarDays} className="pointer-events-none absolute -right-6 -bottom-8 text-[9rem] text-white/8" />
        <div className="relative flex items-center justify-between gap-4">
          <div className="min-w-0">
            <span className="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-semibold">
              <span className="size-1.5 rounded-full bg-glow" />
              {L("Until the prelim", "প্রিলি পর্যন্ত প্রতিদিন")}
            </span>
            <h1 className="bn mt-2 text-lg leading-snug font-bold md:text-2xl">{L("52nd Special BCS: daily study plan", "৫২তম বিশেষ বিসিএস: প্রতিদিনের পড়ার পরিকল্পনা")}</h1>
            <p className="mt-1 text-sm text-white/85">
              {L(`${plan.days.length} days · ${totalTasks} tasks`, `${num(plan.days.length)} দিন · ${num(totalTasks)}টি কাজ`)}
              {!isPro && L(" · week 1 free", " · প্রথম সপ্তাহ ফ্রি")}
            </p>
          </div>
          <Ring value={pct} size={80} stroke={8} color="stroke-white" track="stroke-white/20" label={<span className="text-base font-bold">{num(pct)}%</span>} />
        </div>
        <div className="relative mt-4 grid grid-cols-3 gap-2 text-center">
          <Stat value={daysLeft >= 0 ? num(daysLeft) : "—"} label={L("days to prelim", "প্রিলির বাকি দিন")} />
          <Stat value={`${num(Math.min(Math.max(todayIndex + 1, 0), plan.days.length))}/${num(plan.days.length)}`} label={L("plan day", "পরিকল্পনার দিন")} />
          <Stat value={<><FontAwesomeIcon icon={faFireFlameCurved} className="mr-1 text-sm text-yellow-200" />{num(streak)}</>} label={L("day streak", "টানা দিন")} />
        </div>
      </HeroCard>

      {!plan.days.length ? (
        <p className="card p-5 text-sm">{L("The prelim is too close for a plan. Revise what you know and sit a model test.", "প্রিলি খুব কাছে, নতুন পরিকল্পনার সময় নেই। যা পড়েছেন তা রিভিশন দিন ও একটি মডেল টেস্ট দিন।")}</p>
      ) : todayIndex >= plan.days.length ? (
        <p className="card p-5 text-sm font-semibold">{L("The plan is over. Rest well before the exam. Best of luck!", "পরিকল্পনা শেষ। পরীক্ষার আগে ভালো করে বিশ্রাম নিন। শুভকামনা!")}</p>
      ) : (
        todayDay && (
          <section className="card relative isolate overflow-hidden border-primary/30 p-4 md:p-5">
            <span aria-hidden className="pointer-events-none absolute -top-16 -right-12 -z-10 size-48 rounded-full bg-primary/12 blur-3xl" />
            <div className="flex items-center justify-between gap-2">
              <h2 className="text-lg font-extrabold">{L("Today", "আজ")}</h2>
              <DayBadge day={todayDay} />
            </div>
            {locked(todayDay) ? (
              <div className="mt-3 space-y-3">
                <LockedTasks day={todayDay} />
                <ProCard rest={lockedDays.length} place="today" />
              </div>
            ) : (
              <>
                <TaskList day={todayDay} done={state.done} toggle={toggle} />
                {isDayDone(todayDay, state.done) && (
                  <p className="bn mt-3 rounded-xl bg-emerald-500/10 px-3 py-2 text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                    <FontAwesomeIcon icon={faCheck} className="mr-1.5" />
                    {L("Today's work is done. See you tomorrow!", "আজকের কাজ শেষ। কাল আবার দেখা হবে!")}
                  </p>
                )}
              </>
            )}
          </section>
        )
      )}

      {plan.days.length > 0 && <WeekStrip plan={plan} done={state.done} todayIndex={todayIndex} locked={locked} onPick={(i) => setOpen(i)} />}

      {plan.days.length > 0 && (
        <section className="space-y-2">
          <h2 className="text-[1.05rem] font-bold">{L("Every day", "প্রতিদিনের তালিকা")}</h2>
          {freeDays.map((day) => (
            <DayRow key={day.index} day={day} isToday={day.index === todayIndex} open={open === day.index} onOpen={() => setOpen(open === day.index ? -1 : day.index)}>
              <TaskList day={day} done={state.done} toggle={toggle} />
            </DayRow>
          ))}
          {lockedDays.length > 0 && (
            <>
              {!(todayDay && locked(todayDay)) && <ProCard rest={lockedDays.length} place="list" />}
              <div aria-hidden className="pointer-events-none space-y-2 select-none [mask-image:linear-gradient(to_bottom,black,transparent)]">
                {lockedDays.slice(0, PREVIEW_LOCKED).map((day) => (
                  <div key={day.index} className="card flex items-center gap-3 p-3 blur-[2px]">
                    <FontAwesomeIcon icon={faLock} className="text-indigo-500" />
                    <span className="min-w-0 flex-1 truncate text-sm font-semibold">{dayTitle(day, L, num)}</span>
                  </div>
                ))}
              </div>
            </>
          )}
        </section>
      )}

      <div className="flex justify-center pt-1">
        <button type="button" onClick={restart} className="inline-flex h-10 cursor-pointer items-center gap-2 rounded-full border px-4 text-sm font-semibold text-muted-foreground transition-colors hover:text-foreground">
          <FontAwesomeIcon icon={faRotateLeft} /> {L("Start again from today", "আবার শুরু করুন")}
        </button>
      </div>
    </div>
  )
}

function Stat({ value, label }) {
  return (
    <div className="rounded-2xl bg-white/15 px-2 py-2">
      <p className="text-lg leading-none font-extrabold">{value}</p>
      <p className="bn mt-1 text-[0.68rem] text-white/80">{label}</p>
    </div>
  )
}

/** "দিন ১২ · বুধ, ১১ জানু" with the day's kind. */
function DayBadge({ day }) {
  const { L, num, fmtDate } = useApp()
  return (
    <span className="bn text-xs font-semibold text-muted-foreground">
      {L(`Day ${day.index + 1}`, `দিন ${num(day.index + 1)}`)} · {fmtDate(`${day.date}T00:00:00+06:00`, { weekday: "short", day: "numeric", month: "short", timeZone: "Asia/Dhaka" })}
    </span>
  )
}

/** What a day is about, in one line: its reading, or "revision and model test". */
function dayTitle(day, L, num) {
  const read = day.tasks.find((t) => t.kind === "read")
  if (read) return read.items.map((it) => L(topicOf(it)?.name, topicOf(it)?.nameBn)).join(" + ")
  if (day.kind === "final") return L("Final revision + full model test", "শেষ রিভিশন + পূর্ণ মডেল টেস্ট")
  if (day.kind === "revision") return L(`Week ${Math.floor(day.index / 7) + 1} revision + model test`, `সপ্তাহ ${num(Math.floor(day.index / 7) + 1)}: রিভিশন + মডেল টেস্ট`)
  return L("Practice", "অনুশীলন")
}

/** A task as [title, small line under it]. */
function taskText(task, L, num) {
  const names = task.items.map((it) => L(topicOf(it)?.name, topicOf(it)?.nameBn)).join(" + ")
  const subject = task.items[0] && topicOf(task.items[0])?.subject
  const subjectName = subject ? L(subject.name, subject.nameBn) : ""
  switch (task.kind) {
    case "read":
      return [task.repeat ? L(`Read again: ${names}`, `আবার পড়ুন: ${names}`) : L(`Read: ${names}`, `পড়ুন: ${names}`), subjectName]
    case "practice":
      return [L(`Practise: ${names}`, `অনুশীলন: ${names}`), L("Questions on what you read yesterday", "গতকাল যা পড়েছেন তার প্রশ্ন")]
    case "intel":
      return [L("Intelligence: 20 questions", "বুদ্ধিমত্তা: ২০টি প্রশ্ন"), task.first ? L(`${names} · read the rules first`, `${names} · আগে নিয়মটা পড়ে নিন`) : names]
    case "revise":
      if (task.final) return [L("Revise the important topics", "গুরুত্বপূর্ণ টপিকগুলো রিভিশন"), L("Only revision now, nothing new", "এখন শুধু রিভিশন, নতুন কিছু নয়")]
      return [L(`Revise this week's ${task.items.length} topics`, `এই সপ্তাহের ${num(task.items.length)}টি টপিক রিভিশন`), names]
    case "mock":
      return task.full ? [L("Full model test", "পূর্ণ মডেল টেস্ট দিন"), L("Exam time, no breaks", "পরীক্ষার মতো সময় ধরে")] : [L("Sit one model test", "একটি মডেল টেস্ট দিন"), L("See where the week stands", "সপ্তাহের প্রস্তুতি যাচাই")]
    default:
      return [names, ""]
  }
}

function TaskList({ day, done, toggle }) {
  const { L, num } = useApp()
  return (
    <ul className="mt-3 space-y-2">
      {day.tasks.map((task) => {
        const isDone = Boolean(done[day.index]?.includes(task.key))
        const [title, sub] = taskText(task, L, num)
        const kind = KIND[task.kind]
        return (
          <li key={task.key} className={cn("flex items-center gap-3 rounded-2xl border bg-card/70 p-2.5 transition-colors duration-300", isDone && "border-emerald-500/40 bg-emerald-500/5")}>
            <button
              type="button"
              aria-pressed={isDone}
              aria-label={isDone ? L("Mark not done", "শেষ হয়নি") : L("Mark done", "শেষ করেছি")}
              onClick={() => toggle(day, task.key)}
              className="group/tick -m-1 grid size-10 shrink-0 cursor-pointer place-items-center rounded-full"
            >
              <span
                className={cn(
                  "grid size-8 place-items-center rounded-full border-2 transition-all duration-300 group-active/tick:scale-90",
                  isDone ? "scale-105 border-emerald-500 bg-emerald-500 text-white shadow-md shadow-emerald-500/30" : "border-muted-foreground/40 text-transparent group-hover/tick:border-emerald-500",
                )}
              >
                <FontAwesomeIcon icon={faCheck} className={cn("text-sm transition-all duration-300", isDone ? "scale-100 opacity-100" : "scale-50 opacity-0")} />
              </span>
            </button>
            <Link to={task.link} className="group flex min-w-0 flex-1 items-center gap-2.5">
              <span className={cn("grid size-9 shrink-0 place-items-center rounded-xl text-sm", kind.tone)}>
                <FontAwesomeIcon icon={kind.icon} />
              </span>
              <span className="min-w-0 flex-1">
                <span className={cn("bn block text-sm leading-snug font-semibold [overflow-wrap:anywhere] transition-colors", isDone && "text-muted-foreground line-through decoration-emerald-500/60")}>{title}</span>
                {sub && <span className="bn block truncate text-xs text-muted-foreground">{sub}</span>}
              </span>
              <FontAwesomeIcon icon={faArrowRight} className="shrink-0 text-xs text-primary transition-transform group-hover:translate-x-0.5" />
            </Link>
          </li>
        )
      })}
    </ul>
  )
}

/** Today's tasks, blurred, when today is past the free week. */
function LockedTasks({ day }) {
  const { L, num } = useApp()
  return (
    <ul aria-hidden className="pointer-events-none space-y-2 blur-[3px] select-none">
      {day.tasks.map((task) => (
        <li key={task.key} className="flex items-center gap-3 rounded-2xl border p-2.5 text-sm font-semibold">
          <span className="size-8 rounded-full border-2 border-muted-foreground/40" />
          <span className="truncate">{taskText(task, L, num)[0]}</span>
        </li>
      ))}
    </ul>
  )
}

function DayRow({ day, isToday, open, onOpen, children }) {
  const { L, num } = useApp()
  return (
    <div className={cn("card overflow-hidden", isToday && "border-primary/50 ring-2 ring-primary/15")} id={`plan-day-${day.index}`}>
      <button type="button" onClick={onOpen} aria-expanded={open} className="flex w-full cursor-pointer items-center gap-3 p-3 text-left">
        <span className={cn("grid size-10 shrink-0 place-items-center rounded-xl text-sm font-extrabold", isToday ? "bg-primary text-primary-foreground" : day.kind === "study" ? "bg-muted" : "bg-violet-500/12 text-violet-700 dark:text-violet-300")}>
          {num(day.index + 1)}
        </span>
        <span className="min-w-0 flex-1">
          <span className="bn block truncate text-sm font-semibold">{dayTitle(day, L, num)}</span>
          <span className="block">
            <DayBadge day={day} />
            {isToday && <span className="ml-1.5 rounded-full bg-primary/12 px-1.5 py-0.5 text-[0.65rem] font-bold text-primary">{L("Today", "আজ")}</span>}
            {day.free && <span className="ml-1.5 rounded-full bg-emerald-500/12 px-1.5 py-0.5 text-[0.65rem] font-bold text-emerald-700 dark:text-emerald-300">{L("Free", "ফ্রি")}</span>}
          </span>
        </span>
        <FontAwesomeIcon icon={faChevronDown} className={cn("text-xs text-muted-foreground transition-transform duration-300", open && "rotate-180")} />
      </button>
      {open && <div className="border-t px-3 pb-3">{children}</div>}
    </div>
  )
}

/** Every day as a small chip in one scrolling row, today in view. */
function WeekStrip({ plan, done, todayIndex, locked, onPick }) {
  const { L, num, fmtDate } = useApp()
  const ref = useRef(null)
  useEffect(() => {
    const box = ref.current
    const chip = box?.querySelector(`[data-day="${todayIndex}"]`)
    if (box && chip) box.scrollLeft = chip.offsetLeft - box.clientWidth / 2 + chip.clientWidth / 2
  }, [todayIndex])
  const pick = (i) => {
    onPick(i)
    requestAnimationFrame(() => document.getElementById(`plan-day-${i}`)?.scrollIntoView({ behavior: "smooth", block: "center" }))
  }
  return (
    <div ref={ref} className="-mx-1 flex snap-x gap-1.5 overflow-x-auto px-1 pb-1 [scrollbar-width:none] md:pb-2 md:[scrollbar-width:thin]">
      {plan.days.map((day) => {
        const isLocked = locked(day)
        const full = isDayDone(day, done)
        const some = (done[day.index]?.length ?? 0) > 0
        return (
          <button
            key={day.index}
            type="button"
            data-day={day.index}
            disabled={isLocked}
            onClick={() => pick(day.index)}
            aria-label={L(`Day ${day.index + 1}`, `দিন ${num(day.index + 1)}`)}
            className={cn(
              "flex w-12 shrink-0 cursor-pointer snap-center flex-col items-center rounded-2xl border px-1 py-1.5 transition-colors disabled:cursor-default",
              day.index === todayIndex ? "border-primary bg-primary text-primary-foreground" : full ? "border-emerald-500/40 bg-emerald-500/10" : "bg-card",
              isLocked && "opacity-60",
            )}
          >
            <span className="text-[0.62rem] font-medium opacity-80">{fmtDate(`${day.date}T00:00:00+06:00`, { weekday: "short", timeZone: "Asia/Dhaka" })}</span>
            <span className="text-sm font-extrabold">{fmtDate(`${day.date}T00:00:00+06:00`, { day: "numeric", timeZone: "Asia/Dhaka" })}</span>
            <span className="mt-0.5 grid h-3 place-items-center text-[0.55rem]">
              {isLocked ? (
                <FontAwesomeIcon icon={faLock} className="text-indigo-500" />
              ) : full ? (
                <FontAwesomeIcon icon={faCheck} className={day.index === todayIndex ? "" : "text-emerald-600"} />
              ) : (
                <span className={cn("size-1.5 rounded-full", some ? "bg-sky-500" : day.kind === "study" ? "bg-current opacity-30" : "bg-violet-400")} />
              )}
            </span>
          </button>
        )
      })}
    </div>
  )
}

/** One compact offer where the free week ends. */
function ProCard({ rest, place }) {
  const { L, num } = useApp()
  const plan = useProPrice()
  return (
    <Link
      to="/app/pro"
      onClick={() => trackPro("plan_locked_click", { place })}
      className="relative isolate flex items-center gap-3 overflow-hidden rounded-2xl border border-indigo-400/60 bg-gradient-to-r from-indigo-100 via-yellow-50 to-violet-100 px-4 py-3 text-sm hover:from-indigo-200 dark:from-indigo-500/15 dark:via-yellow-500/5 dark:to-violet-500/15"
    >
      <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-400 to-violet-500 text-white shadow-md shadow-indigo-500/30">
        <FontAwesomeIcon icon={faCrown} />
      </span>
      <span className="min-w-0 flex-1">
        <span className="bn block font-bold text-indigo-800 dark:text-indigo-200">
          {L(`The full plan and every topic's notes in Pro · ৳${plan.price}`, `পুরো পরিকল্পনা ও সব টপিকের নোট Pro-তে · ৳${num(plan.price)}`)}
        </span>
        <span className="bn block text-xs text-muted-foreground">{L(`${rest} more days are planned for you`, `আপনার জন্য আরও ${num(rest)} দিনের পরিকল্পনা তৈরি`)}</span>
        <LaunchNote plan={plan} className="mt-0.5" />
      </span>
      <FontAwesomeIcon icon={faArrowRight} className="text-indigo-700 dark:text-indigo-300" />
    </Link>
  )
}
