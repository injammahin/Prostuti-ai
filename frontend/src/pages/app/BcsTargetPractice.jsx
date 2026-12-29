import { useState } from "react"
import { Link, Navigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faBookOpen, faCheck, faLightbulb, faPlay, faRotateRight, faShuffle, faXmark } from "@fortawesome/free-solid-svg-icons"
import { LETTERS, sourceLabel } from "@/components/QuestionItem"
import { Bar, PageHeader, Ring } from "@/components/shared"
import TargetLocked from "@/components/TargetLocked"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { drawQuestions, targetAccent, unseenCount, useTargetTopic } from "@/lib/bcs-target-topic"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

const SIZES = [5, 10, 20, 30, 50, 100]

/** Practice for one topic of the 52nd BCS Target: pick how many questions, answer them one by one, see the score. */
export default function BcsTargetPractice() {
  const { L, num } = useApp()
  const { subject, topic, locked, path, notes, questions, error, reload } = useTargetTopic()
  const [part, setPart] = useState("all")
  const [size, setSize] = useState(10)
  const [session, setSession] = useState(null)

  useSeo({ title: topic ? `${topic.nameBn}: প্র্যাকটিস — ৫২তম বিশেষ বিসিএস টার্গেট` : "৫২তম বিশেষ বিসিএস টার্গেট" })

  if (!topic) return <Navigate to={subject ? `/app/bcs-target/${subject.slug}` : "/app/bcs-target"} replace />
  if (locked) {
    return (
      <div className="mx-auto max-w-3xl space-y-4 pb-12 md:space-y-5">
        <PageHeader back={`/app/bcs-target/${subject.slug}`} title={L(topic.name, topic.nameBn)} subtitle={L("52nd Special BCS Target", "৫২তম বিশেষ বিসিএস টার্গেট")} className="mb-4 md:mb-5" />
        <TargetLocked />
      </div>
    )
  }

  const accent = targetAccent(subject.slug)
  const inPart = (id) => (id === "all" ? (questions ?? []) : (questions ?? []).filter((q) => q.groups.includes(id)))
  const pool = inPart(part)
  const sizes = SIZES.filter((n) => n < pool.length)
  const chosen = sizes.includes(size) ? size : "all"
  const start = (list) => {
    setSession({ list, answers: {}, at: 0, finished: false, id: Date.now() })
    window.scrollTo({ top: 0 })
  }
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
              <p className="font-bold">{L(`${pool.length} previous BCS questions`, `বিগত বিসিএসের ${num(pool.length)}টি প্রশ্ন`)}</p>
              <p className="text-sm text-muted-foreground">{L(`${unseenCount(path, pool)} not practised yet`, `${num(unseenCount(path, pool))}টি এখনো প্র্যাকটিস করা বাকি`)}</p>
            </div>
          </div>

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

          <Button className="h-12 w-full rounded-full text-base font-semibold" onClick={draw}>
            <FontAwesomeIcon icon={faPlay} /> {L("Start practice", "প্র্যাকটিস শুরু করুন")}
          </Button>
          <p className="flex items-start gap-2 text-xs text-muted-foreground">
            <FontAwesomeIcon icon={faShuffle} className="mt-0.5" />
            {L("Every practice is shuffled and brings questions you have not done yet. They repeat only after all are used.", "প্রতিবার এলোমেলো করে নতুন প্রশ্ন আসবে। সব প্রশ্ন শেষ হলে তবেই পুরোনো প্রশ্ন আবার আসবে।")}
          </p>
        </div>
      )}

      {session && !session.finished && <Run key={session.id} session={session} setSession={setSession} />}

      {session?.finished && <Result session={session} path={path} onAgain={draw} onRetry={start} onChange={() => setSession(null)} />}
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

function Run({ session, setSession }) {
  const { L, num } = useApp()
  const { list, answers, at } = session
  const q = list[at]
  const choice = answers[q.id]
  const answered = choice !== undefined
  const last = at === list.length - 1
  const finish = () => setSession({ ...session, finished: true })
  const next = () => (last ? finish() : setSession({ ...session, at: at + 1 }))

  return (
    <div className="card space-y-4 p-4 md:p-6">
      <div className="flex items-center justify-between gap-3 text-sm font-semibold">
        <span>{L(`Question ${at + 1} of ${list.length}`, `প্রশ্ন ${num(at + 1)}/${num(list.length)}`)}</span>
        <span className="text-emerald-700 dark:text-emerald-300">{L(`Correct: ${rightIn(session)}`, `সঠিক: ${num(rightIn(session))}`)}</span>
        <button type="button" onClick={finish} className="text-xs text-muted-foreground underline-offset-2 hover:text-foreground hover:underline">
          {L("End now", "এখানেই শেষ করুন")}
        </button>
      </div>
      <Bar value={((at + (answered ? 1 : 0)) / list.length) * 100} animate={false} className="h-1.5" />

      <div>
        <p className="bn text-lg leading-relaxed font-bold whitespace-pre-line">{q.body}</p>
        <p className="bn mt-1 text-xs text-muted-foreground">{[q.paper, ...q.also_in].map((p) => sourceLabel(p, L, num)).join(", ")}</p>
      </div>

      <div className="grid gap-2.5">
        {q.options.map((option, i) => {
          const correct = answered && i === q.answer_index
          const wrong = answered && i === choice && !correct
          return (
            <button
              key={i}
              type="button"
              disabled={answered}
              onClick={() => setSession({ ...session, answers: { ...answers, [q.id]: i } })}
              className={cn(
                "bn flex min-h-12 items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition-colors",
                !answered && "cursor-pointer hover:border-primary hover:bg-primary/5",
                correct && "border-emerald-500 bg-emerald-500/12 font-semibold",
                wrong && "border-rose-400 bg-rose-500/10",
                answered && !correct && !wrong && "opacity-60"
              )}
            >
              <span className={cn("grid size-7 shrink-0 place-items-center rounded-full text-sm font-bold", correct ? "bg-emerald-600 text-white" : wrong ? "bg-rose-500 text-white" : "bg-muted")}>
                {correct || wrong ? <FontAwesomeIcon icon={correct ? faCheck : faXmark} /> : LETTERS[i]}
              </span>
              <span className="min-w-0">{option}</span>
            </button>
          )
        })}
      </div>

      {answered && q.explanation && (
        <div className="rounded-r-xl border-l-4 border-emerald-500 bg-emerald-500/8 px-3.5 py-3">
          <p className="mb-1 text-xs font-bold text-emerald-700 dark:text-emerald-300">
            <FontAwesomeIcon icon={faLightbulb} /> {L("Explanation", "ব্যাখ্যা")}
          </p>
          <p className="bn text-sm leading-relaxed whitespace-pre-line">{q.explanation}</p>
        </div>
      )}

      <Button variant={answered ? "default" : "outline"} className="h-12 w-full rounded-full text-base font-semibold" onClick={next}>
        {answered ? (last ? L("See result", "ফলাফল দেখুন") : L("Next question", "পরের প্রশ্ন")) : L("Skip", "বাদ দিন")} <FontAwesomeIcon icon={faArrowRight} />
      </Button>
    </div>
  )
}

function Result({ session, path, onAgain, onRetry, onChange }) {
  const { L, num } = useApp()
  const { list, answers } = session
  const right = rightIn(session)
  const wrong = list.filter((q) => answers[q.id] !== undefined && answers[q.id] !== q.answer_index)
  const skipped = list.length - right - wrong.length
  const percent = Math.round((right / list.length) * 100)

  return (
    <div className="space-y-4">
      <div className="card flex flex-col items-center gap-4 p-5 text-center md:p-8">
        <Ring value={percent} size={120} stroke={10} color="stroke-emerald-500" label={<span className="text-2xl font-bold">{num(percent)}%</span>} />
        <div>
          <p className="text-xl font-bold">{L(`${right} of ${list.length} correct`, `${num(list.length)}টির মধ্যে ${num(right)}টি সঠিক`)}</p>
          <p className="mt-1 text-sm text-muted-foreground">{L(`Wrong ${wrong.length} · Skipped ${skipped}`, `ভুল ${num(wrong.length)}টি · উত্তর দেননি ${num(skipped)}টি`)}</p>
        </div>
        <div className="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap sm:justify-center">
          <Button className="h-11 rounded-full px-5 font-semibold" onClick={onAgain}>
            <FontAwesomeIcon icon={faShuffle} /> {L("Practise again", "আবার প্র্যাকটিস করুন")}
          </Button>
          {wrong.length > 0 && (
            <Button variant="outline" className="h-11 rounded-full px-5 font-semibold" onClick={() => onRetry(wrong)}>
              <FontAwesomeIcon icon={faRotateRight} /> {L("Retry the wrong ones", "ভুলগুলো আবার দিন")}
            </Button>
          )}
          <Button variant="outline" className="h-11 rounded-full px-5 font-semibold" onClick={onChange}>
            {L("Change the number", "প্রশ্ন সংখ্যা বদলান")}
          </Button>
          <Button asChild variant="outline" className="h-11 rounded-full px-5 font-semibold">
            <Link to={`/app/bcs-target/${path}`}>
              <FontAwesomeIcon icon={faBookOpen} /> {L("Read the notes", "নোট পড়ুন")}
            </Link>
          </Button>
        </div>
      </div>

      {wrong.length > 0 && (
        <div className="card p-4 md:p-6">
          <h2 className="mb-3 font-bold">{L("What you got wrong", "যেগুলো ভুল হয়েছে")}</h2>
          <ol className="divide-y">
            {wrong.map((q) => (
              <li key={q.id} className="bn py-3 text-sm leading-relaxed first:pt-0 last:pb-0">
                <p className="font-semibold">{q.body}</p>
                <p className="mt-1 text-rose-700 dark:text-rose-300">
                  <FontAwesomeIcon icon={faXmark} className="w-4" /> {q.options[answers[q.id]]}
                </p>
                <p className="font-semibold text-emerald-700 dark:text-emerald-300">
                  <FontAwesomeIcon icon={faCheck} className="w-4" /> {q.options[q.answer_index]}
                </p>
              </li>
            ))}
          </ol>
        </div>
      )}
    </div>
  )
}
