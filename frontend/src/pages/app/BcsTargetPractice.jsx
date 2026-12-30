import { useEffect, useState } from "react"
import { Link, Navigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowLeft, faArrowRight, faBookOpen, faFire, faCheck, faClock, faCrown, faLightbulb, faPlay, faRotateRight, faShuffle, faXmark } from "@fortawesome/free-solid-svg-icons"
import { LETTERS, sourceLabel } from "@/components/QuestionItem"
import { Bar, PageHeader, Ring } from "@/components/shared"
import ProLocked from "@/components/ProLocked"
import { AiHelp, clock, ExamResult, ExamRun, Importance, NEGATIVE, ReviewList, newRun, readProgress, writeProgress } from "@/components/TargetExam"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { drawQuestions, targetAccent, unseenCount, useTargetTopic } from "@/lib/bcs-target-topic"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

const SIZES = [5, 10, 20, 30, 50, 100]

/** Practice for one topic of the 52nd BCS Target: pick how many questions, answer them one by one, see the score. */
export default function BcsTargetPractice() {
  const { L, num } = useApp()
  const { subject, topic, locked, path, notes, questions: past, practice, error, reload } = useTargetTopic()
  const [part, setPart] = useState("all")
  const [from, setFrom] = useState("all")
  // Previous BCS questions, the topic's new practice questions, or both.
  const questions = past && (from === "past" ? past : from === "practice" ? practice : [...past, ...practice])
  const [size, setSize] = useState(10)
  const [examMode, setExamMode] = useState(false)
  const examKey = `bd3schools:target-practice-exam-${path}`
  // An unfinished practice exam of this topic is resumed, with the time left.
  const [session, setSession] = useState(() => {
    const saved = readProgress(examKey)
    return saved ? { exam: true, run: saved, id: saved.endsAt } : null
  })

  useSeo({ title: topic ? `${topic.nameBn}: প্র্যাকটিস — ৫২তম বিশেষ বিসিএস টার্গেট` : "৫২তম বিশেষ বিসিএস টার্গেট" })

  if (!topic) return <Navigate to={subject ? `/app/bcs-target/${subject.slug}` : "/app/bcs-target"} replace />
  if (locked) {
    return (
      <div className="mx-auto max-w-3xl space-y-4 pb-12 md:space-y-5">
        <PageHeader back={`/app/bcs-target/${subject.slug}`} title={L(topic.name, topic.nameBn)} subtitle={L("52nd Special BCS Target", "৫২তম বিশেষ বিসিএস টার্গেট")} className="mb-4 md:mb-5" />
        <ProLocked />
      </div>
    )
  }

  const accent = targetAccent(subject.slug)
  const inPart = (id) => (id === "all" ? (questions ?? []) : (questions ?? []).filter((q) => q.groups.includes(id)))
  const pool = inPart(part)
  const sizes = SIZES.filter((n) => n < pool.length)
  const chosen = sizes.includes(size) ? size : "all"
  const start = (list) => {
    if (examMode) {
      const run = newRun(list)
      writeProgress(examKey, run)
      setSession({ exam: true, run, id: run.endsAt })
    } else {
      setSession({ list, answers: {}, at: 0, finished: false, id: Date.now() })
    }
    window.scrollTo({ top: 0 })
  }
  const title = L(`${topic.name}: practice`, `${topic.nameBn}: প্র্যাকটিস`)
  const draw = () => start(drawQuestions(path, pool, chosen === "all" ? pool.length : chosen))

  return (
    <div className="mx-auto max-w-3xl space-y-4 pb-12 md:space-y-5">
      <PageHeader back={`/app/bcs-target/${path}`} title={L("Practice", "প্র্যাকটিস")} subtitle={L(topic.name, topic.nameBn)} className="mb-4 md:mb-5" />

      {error && !questions && (
        <div className="card flex flex-col items-start gap-3 p-5 text-sm">
          <p className="font-semibold">{L("The questions could not load.", "প্রশ্ন লোড হয়নি।")}</p>
          <Button variant="outline" className="rounded-full" onClick={reload}>
            <FontAwesomeIcon icon={faRotateRight} /> {L("Try again", "আবার চেষ্টা করুন")}
          </Button>
        </div>
      )}
      {!questions && !error && <div className="card h-72 animate-pulse bg-muted/40" />}

      {questions && !session && (
        <div className="card relative isolate space-y-5 overflow-hidden p-4 md:p-6">
          <span aria-hidden className={cn("pointer-events-none absolute -top-16 -right-10 -z-10 size-56 rounded-full blur-3xl", accent.glow)} />
          <div className="flex items-center gap-3.5">
            <span className={cn("grid size-12 shrink-0 place-items-center rounded-2xl text-xl", accent.tile)}>
              <FontAwesomeIcon icon={topic.icon} />
            </span>
            <div>
              <p className="font-bold">
                {practice.length
                  ? L(`${pool.length} questions (previous BCS + practice)`, `${num(pool.length)}টি প্রশ্ন (বিগত বিসিএস + অনুশীলনী)`)
                  : L(`${pool.length} previous BCS questions`, `বিগত বিসিএসের ${num(pool.length)}টি প্রশ্ন`)}
              </p>
              <p className="text-sm text-muted-foreground">{L(`${unseenCount(path, pool)} not practised yet`, `${num(unseenCount(path, pool))}টি এখনো প্র্যাকটিস করা বাকি`)}</p>
            </div>
          </div>

          {practice.length > 0 && (
            <Choice title={L("Which questions?", "কোন প্রশ্ন?")}>
              <Pill active={from === "all"} onClick={() => setFrom("all")} label={L("All", "সব")} />
              <Pill active={from === "past"} onClick={() => setFrom("past")} label={L(`Previous BCS (${past.length})`, `বিগত বিসিএস (${num(past.length)})`)} />
              <Pill active={from === "practice"} onClick={() => setFrom("practice")} label={L(`Practice (${practice.length})`, `অনুশীলনী (${num(practice.length)})`)} />
            </Choice>
          )}

          <Choice title={L("How many questions?", "কয়টি প্রশ্ন?")}>
            {sizes.map((n) => (
              <Pill key={n} active={chosen === n} onClick={() => setSize(n)} label={L(String(n), `${num(n)}টি`)} />
            ))}
            <Pill active={chosen === "all"} onClick={() => setSize("all")} label={L(`All (${pool.length})`, `সব (${num(pool.length)}টি)`)} />
          </Choice>

          {notes && (
            <Choice title={L("From which part?", "কোন অংশ থেকে?")}>
              {[{ id: "all", title: L("All parts", "সব অংশ") }, ...notes.sections].map((s) => {
                const count = inPart(s.id).length
                return count > 0 && <Pill key={s.id} active={part === s.id} onClick={() => setPart(s.id)} label={s.title} count={num(count)} />
              })}
            </Choice>
          )}

          <button
            type="button"
            role="switch"
            aria-checked={examMode}
            onClick={() => setExamMode((on) => !on)}
            className={cn(
              "flex w-full items-center gap-3 rounded-2xl border p-3.5 text-left transition-colors",
              examMode ? "border-indigo-500 bg-gradient-to-r from-indigo-50 to-violet-50 dark:from-indigo-500/10 dark:to-violet-500/10" : "bg-card hover:border-indigo-400"
            )}
          >
            <span className={cn("grid size-10 shrink-0 place-items-center rounded-xl", examMode ? "bg-gradient-to-br from-indigo-400 to-violet-500 text-white" : "bg-muted text-muted-foreground")}>
              <FontAwesomeIcon icon={faClock} />
            </span>
            <span className="min-w-0 flex-1">
              <span className="block text-sm font-bold">
                {L("Exam mode", "পরীক্ষা মোড")} <FontAwesomeIcon icon={faCrown} className="text-indigo-500" />
              </span>
              <span className="block text-xs text-muted-foreground">
                {L(
                  `1 minute per question, −${NEGATIVE} for each wrong answer; answers are shown at the end.`,
                  `প্রতি প্রশ্নে ১ মিনিট, প্রতিটি ভুলে ${num(String(NEGATIVE))} নম্বর কাটা; উত্তর দেখাবে শেষে।`
                )}
              </span>
            </span>
            <span className={cn("relative h-6 w-11 shrink-0 rounded-full transition-colors", examMode ? "bg-indigo-500" : "bg-muted-foreground/30")}>
              <span className={cn("absolute top-0.5 size-5 rounded-full bg-white shadow transition-all", examMode ? "left-[1.375rem]" : "left-0.5")} />
            </span>
          </button>

          <Button className="h-12 w-full rounded-full text-base font-semibold" onClick={draw}>
            <FontAwesomeIcon icon={faPlay} /> {examMode ? L("Start the exam", "পরীক্ষা শুরু করুন") : L("Start practice", "প্র্যাকটিস শুরু করুন")}
          </Button>
          <p className="flex items-start gap-2 text-xs text-muted-foreground">
            <FontAwesomeIcon icon={faShuffle} className="mt-0.5" />
            {L("Every practice is shuffled and brings questions you have not done yet. They repeat only after all are used.", "প্রতিবার এলোমেলো করে নতুন প্রশ্ন আসবে। সব প্রশ্ন শেষ হলে তবেই পুরোনো প্রশ্ন আবার আসবে।")}
          </p>
        </div>
      )}

      {session?.exam && !session.finished && (
        <ExamRun
          key={session.id}
          storageKey={examKey}
          run={session.run}
          onSubmit={(answers, timeUp) => {
            setSession({ ...session, list: session.run.list, answers, timeUp, finished: true })
            window.scrollTo({ top: 0 })
          }}
        />
      )}

      {session?.exam && session.finished && (
        <ExamResult
          subjectSlug={subject.slug}
          list={session.list}
          answers={session.answers}
          timeUp={session.timeUp}
          title={title}
          actions={<ResultActions session={session} path={path} onAgain={draw} onRetry={start} onChange={() => setSession(null)} />}
        />
      )}

      {session && !session.exam && !session.finished && <Run key={session.id} session={session} setSession={setSession} />}

      {session && !session.exam && session.finished && <Result session={session} path={path} title={title} onAgain={draw} onRetry={start} onChange={() => setSession(null)} />}
    </div>
  )
}

function Choice({ title, children }) {
  return (
    <div>
      <p className="mb-2 text-sm font-bold">{title}</p>
      <div className="flex flex-wrap gap-2">{children}</div>
    </div>
  )
}

function Pill({ active, onClick, label, count }) {
  return (
    <button
      type="button"
      aria-pressed={active}
      onClick={onClick}
      className={cn("bn inline-flex min-h-10 items-center gap-1.5 rounded-full border px-4 py-1.5 text-left text-sm font-semibold transition-colors", active ? "border-primary bg-primary text-primary-foreground" : "bg-card hover:border-primary/50")}
    >
      {label}
      {count && <span className={cn("text-xs font-bold", active ? "text-white/80" : "text-muted-foreground")}>{count}</span>}
    </button>
  )
}

const rightIn = ({ list, answers }) => list.filter((q) => answers[q.id] === q.answer_index).length

/** Seconds since `from`, ticking every second. */
function useElapsed(from) {
  const [now, setNow] = useState(Date.now())
  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(timer)
  }, [])
  return Math.max(0, Math.floor((now - from) / 1000))
}

/**
 * Practice that feels like the exam hall: a dark exam bar with time, right and wrong counts and a question palette,
 * OMR-style answer bubbles, then the verdict, explanation, how often it was asked and the Pro AI help.
 * Keys: 1–4 pick an option, Enter goes on.
 */
function Run({ session, setSession }) {
  const { L, num } = useApp()
  const [startedAt] = useState(() => session.startedAt ?? Date.now())
  const elapsed = useElapsed(startedAt)
  const { list, answers, at } = session
  const q = list[at]
  const choice = answers[q.id]
  const answered = choice !== undefined
  const last = at === list.length - 1
  const right = rightIn(session)
  const wrongCount = list.filter((x) => answers[x.id] !== undefined && answers[x.id] !== x.answer_index).length
  const finish = () => setSession({ ...session, finished: true })
  const go = (to) => setSession({ ...session, at: to })
  const next = () => (last ? finish() : go(at + 1))
  const pick = (i) => !answered && setSession({ ...session, answers: { ...answers, [q.id]: i } })

  useEffect(() => {
    const onKey = (e) => {
      if (e.target.closest?.("input, textarea, [contenteditable]")) return
      const index = "1234".indexOf(e.key)
      if (index >= 0 && index < q.options.length) pick(index)
      else if (e.key === "Enter") next()
    }
    window.addEventListener("keydown", onKey)
    return () => window.removeEventListener("keydown", onKey)
  })

  const isRight = answered && choice === q.answer_index

  return (
    <div className="space-y-3">
      <div className="overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-blue-950 text-white shadow-[0_18px_40px_-22px_rgb(15_23_42/0.8)]">
        <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-3 md:px-5">
          <div className="min-w-0">
            <p className="flex items-center gap-1.5 text-[0.7rem] font-semibold tracking-wide text-indigo-300 uppercase">
              <FontAwesomeIcon icon={faCrown} /> {L("Premium practice", "প্রিমিয়াম প্র্যাকটিস")}
            </p>
            <p className="text-lg font-extrabold">{L(`Question ${at + 1}/${list.length}`, `প্রশ্ন ${num(at + 1)}/${num(list.length)}`)}</p>
          </div>
          <div className="flex items-center gap-1.5 text-xs font-bold sm:gap-2 sm:text-sm">
            <span className="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2 py-1 font-mono tabular-nums sm:px-2.5 sm:py-1.5">
              <FontAwesomeIcon icon={faClock} className="text-xs text-indigo-300" /> {clock(elapsed, num)}
            </span>
            <span className="inline-flex items-center gap-1 rounded-lg bg-emerald-500/20 px-2 py-1 text-emerald-300 sm:px-2.5 sm:py-1.5">
              <FontAwesomeIcon icon={faCheck} className="text-xs" /> {num(right)}
            </span>
            <span className="inline-flex items-center gap-1 rounded-lg bg-rose-500/20 px-2 py-1 text-rose-300 sm:px-2.5 sm:py-1.5">
              <FontAwesomeIcon icon={faXmark} className="text-xs" /> {num(wrongCount)}
            </span>
          </div>
        </div>
        <div className="no-scrollbar flex gap-1.5 overflow-x-auto border-t border-white/10 px-4 py-2.5 md:px-5">
          {list.map((x, i) => {
            const mine = answers[x.id]
            const state = mine === undefined ? "none" : mine === x.answer_index ? "right" : "wrong"
            return (
              <button
                key={x.id}
                type="button"
                onClick={() => go(i)}
                aria-label={L(`Question ${i + 1}`, `প্রশ্ন ${num(i + 1)}`)}
                className={cn(
                  "grid size-8 shrink-0 place-items-center rounded-lg text-xs font-bold transition-all",
                  state === "right" && "bg-emerald-500 text-white",
                  state === "wrong" && "bg-rose-500 text-white",
                  state === "none" && "bg-white/10 text-white/70 hover:bg-white/20",
                  i === at && "ring-2 ring-indigo-300 ring-offset-2 ring-offset-slate-900"
                )}
              >
                {num(i + 1)}
              </button>
            )
          })}
        </div>
      </div>

      <div className="card space-y-4 p-4 md:p-6">
        <div className="flex flex-wrap items-center gap-1.5">
          {[q.paper, ...(q.also_in ?? [])].filter(Boolean).slice(0, 4).map((p, i) => (
            <span key={i} className="rounded-full border border-indigo-400/50 bg-indigo-500/10 px-2.5 py-0.5 text-[0.7rem] font-bold text-indigo-800 dark:text-indigo-200">
              {sourceLabel(p, L, num)}
            </span>
          ))}
          {(q.papers?.length ?? 1 + (q.also_in?.length ?? 0)) >= 2 && (
            <span className="rounded-full bg-rose-500/12 px-2.5 py-0.5 text-[0.7rem] font-bold text-rose-700 dark:text-rose-300">
              <FontAwesomeIcon icon={faFire} /> {L("Often asked", "বারবার আসে")}
            </span>
          )}
        </div>

        <p className="bn text-lg leading-relaxed font-bold whitespace-pre-line md:text-xl">
          <span className="mr-2 text-primary">{num(at + 1)}.</span>
          {q.body}
        </p>

        <div className="grid gap-2.5">
          {q.options.map((option, i) => {
            const correct = answered && i === q.answer_index
            const wrong = answered && i === choice && !correct
            return (
              <button
                key={i}
                type="button"
                disabled={answered}
                onClick={() => pick(i)}
                className={cn(
                  "bn group flex min-h-14 items-center gap-3.5 rounded-2xl border-2 bg-card px-4 py-3 text-left text-[0.98rem] transition-all",
                  !answered && "cursor-pointer hover:-translate-y-0.5 hover:border-primary hover:shadow-[0_10px_24px_-16px_rgb(15_40_80/0.5)]",
                  correct && "border-emerald-500 bg-emerald-500/10 font-semibold",
                  wrong && "border-rose-400 bg-rose-500/8",
                  answered && !correct && !wrong && "opacity-55"
                )}
              >
                <span
                  className={cn(
                    "grid size-9 shrink-0 place-items-center rounded-full border-2 text-sm font-bold transition-colors",
                    correct ? "border-emerald-600 bg-emerald-600 text-white" : wrong ? "border-rose-500 bg-rose-500 text-white" : "border-foreground/25 group-hover:border-primary group-hover:text-primary"
                  )}
                >
                  {correct || wrong ? <FontAwesomeIcon icon={correct ? faCheck : faXmark} /> : LETTERS[i]}
                </span>
                <span className="min-w-0 flex-1">{option}</span>
              </button>
            )
          })}
        </div>

        {answered && (
          <div className="space-y-3">
            <div className={cn("flex items-center gap-3 rounded-2xl px-4 py-3", isRight ? "bg-emerald-600 text-white" : "bg-rose-600 text-white")}>
              <span className="grid size-9 shrink-0 place-items-center rounded-full bg-white/20">
                <FontAwesomeIcon icon={isRight ? faCheck : faXmark} />
              </span>
              <p className="bn text-sm font-bold md:text-base">
                {isRight ? L("Correct! Well done.", "সঠিক উত্তর! দারুণ।") : L(`Wrong. Correct answer: ${LETTERS[q.answer_index]}. ${q.options[q.answer_index]}`, `ভুল হয়েছে। সঠিক উত্তর: ${LETTERS[q.answer_index]}. ${q.options[q.answer_index]}`)}
              </p>
            </div>
            {q.explanation && (
              <div className="rounded-2xl border border-emerald-500/30 bg-emerald-500/6 px-4 py-3">
                <p className="mb-1 text-xs font-bold text-emerald-700 dark:text-emerald-300">
                  <FontAwesomeIcon icon={faLightbulb} /> {L("Explanation", "ব্যাখ্যা")}
                </p>
                <p className="bn text-sm leading-relaxed whitespace-pre-line">{q.explanation}</p>
              </div>
            )}
            <Importance q={q} />
            <AiHelp q={q} />
          </div>
        )}

        <div className="flex gap-2">
          {at > 0 && (
            <Button variant="outline" className="h-12 rounded-full px-5 font-semibold" onClick={() => go(at - 1)}>
              <FontAwesomeIcon icon={faArrowLeft} />
            </Button>
          )}
          <Button variant={answered ? "default" : "outline"} className="h-12 flex-1 rounded-full text-base font-semibold" onClick={next}>
            {answered ? (last ? L("See result", "ফলাফল দেখুন") : L("Next question", "পরের প্রশ্ন")) : L("Skip", "বাদ দিন")} <FontAwesomeIcon icon={faArrowRight} />
          </Button>
        </div>
        <div className="flex items-center justify-between text-xs text-muted-foreground">
          <span className="hidden md:inline">{L("Keys: 1–4 to answer, Enter for next", "কিবোর্ড: ১–৪ চাপে উত্তর, Enter চাপে পরের প্রশ্ন")}</span>
          <button type="button" onClick={finish} className="ml-auto font-semibold underline-offset-2 hover:text-foreground hover:underline">
            {L("End now and see result", "এখানেই শেষ করে ফলাফল দেখুন")}
          </button>
        </div>
      </div>
    </div>
  )
}

function ResultActions({ session, path, onAgain, onRetry, onChange }) {
  const { L } = useApp()
  const { list, answers } = session
  const wrong = list.filter((q) => answers[q.id] !== undefined && answers[q.id] !== q.answer_index)
  return (
    <>
      <Button className="h-11 rounded-full px-5 font-semibold" onClick={onAgain}>
        <FontAwesomeIcon icon={faShuffle} /> {L("Practise again", "আবার প্র্যাকটিস করুন")}
      </Button>
      {wrong.length > 0 && (
        <Button variant="outline" className="h-11 rounded-full px-5 font-semibold" onClick={() => onRetry(wrong)}>
          <FontAwesomeIcon icon={faRotateRight} /> {L("Retry the wrong ones", "ভুলগুলো আবার দিন")}
        </Button>
      )}
      <Button variant="outline" className="h-11 rounded-full px-5 font-semibold" onClick={onChange}>
        {L("Change the number", "প্রশ্নসংখ্যা বদলান")}
      </Button>
      <Button asChild variant="outline" className="h-11 rounded-full px-5 font-semibold">
        <Link to={`/app/bcs-target/${path}`}>
          <FontAwesomeIcon icon={faBookOpen} /> {L("Read the notes", "নোট পড়ুন")}
        </Link>
      </Button>
    </>
  )
}

function Result({ session, path, title, onAgain, onRetry, onChange }) {
  const { L, num } = useApp()
  const { list, answers } = session
  const right = rightIn(session)
  const wrong = list.filter((q) => answers[q.id] !== undefined && answers[q.id] !== q.answer_index).length
  const skipped = list.length - right - wrong
  const percent = Math.round((right / list.length) * 100)

  return (
    <div className="space-y-4">
      <div className="no-print card flex flex-col items-center gap-4 p-5 text-center md:p-8">
        <Ring value={percent} size={120} stroke={10} color="stroke-emerald-500" label={<span className="text-2xl font-bold">{num(percent)}%</span>} />
        <div>
          <p className="text-xl font-bold">{L(`${right} of ${list.length} correct`, `${num(list.length)}টির মধ্যে ${num(right)}টি সঠিক`)}</p>
          <p className="mt-1 text-sm text-muted-foreground">{L(`Wrong ${wrong} · Skipped ${skipped}`, `ভুল ${num(wrong)}টি · উত্তর দেননি ${num(skipped)}টি`)}</p>
        </div>
        <div className="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap sm:justify-center">
          <ResultActions session={session} path={path} onAgain={onAgain} onRetry={onRetry} onChange={onChange} />
        </div>
      </div>

      <ReviewList list={list} answers={answers} title={title} />
    </div>
  )
}
