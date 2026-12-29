import { useState } from "react"
import { Link, Navigate, useSearchParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBookOpen, faCheck, faChevronDown, faCircleExclamation, faEye, faEyeSlash, faLightbulb, faListCheck, faPenToSquare, faRotateRight } from "@fortawesome/free-solid-svg-icons"
import { QuestionItem, sourceLabel, useQuestionTools } from "@/components/QuestionItem"
import { PageHeader } from "@/components/shared"
import TargetLocked from "@/components/TargetLocked"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { readTargetDone, saveTargetDone } from "@/lib/bcs-target"
import { targetAccent, useTargetTopic } from "@/lib/bcs-target-topic"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

/** Section colours, used in turn. */
const TONES = [
  { badge: "bg-blue-600", soft: "bg-blue-500/8", text: "text-blue-700 dark:text-blue-300", line: "border-blue-500/25" },
  { badge: "bg-emerald-600", soft: "bg-emerald-500/8", text: "text-emerald-700 dark:text-emerald-300", line: "border-emerald-500/25" },
  { badge: "bg-violet-600", soft: "bg-violet-500/8", text: "text-violet-700 dark:text-violet-300", line: "border-violet-500/25" },
  { badge: "bg-cyan-600", soft: "bg-cyan-500/8", text: "text-cyan-700 dark:text-cyan-300", line: "border-cyan-500/25" },
  { badge: "bg-amber-600", soft: "bg-amber-500/10", text: "text-amber-700 dark:text-amber-300", line: "border-amber-500/30" },
  { badge: "bg-indigo-600", soft: "bg-indigo-500/8", text: "text-indigo-700 dark:text-indigo-300", line: "border-indigo-500/25" },
]

/** One topic of the 52nd BCS Target: decorated notes, with the previous questions of every part. */
export default function BcsTargetTopic() {
  const { L, num } = useApp()
  const { subject, topic, locked, path, notes, questions, error, reload } = useTargetTopic()
  const [params, setParams] = useSearchParams()
  const [done, setDone] = useState(readTargetDone)
  const [open, setOpen] = useState({})
  const [part, setPart] = useState("all")
  const quiz = useQuestionState()

  useSeo({ title: topic ? `${topic.nameBn} — ৫২তম বিশেষ বিসিএস টার্গেট` : "৫২তম বিশেষ বিসিএস টার্গেট", description: notes?.intro })

  if (!topic) return <Navigate to={subject ? `/app/bcs-target/${subject.slug}` : "/app/bcs-target"} replace />
  if (locked) {
    return (
      <div className="space-y-4 pb-12 md:space-y-5">
        <PageHeader back={`/app/bcs-target/${subject.slug}`} title={L(topic.name, topic.nameBn)} subtitle={L("52nd Special BCS Target", "৫২তম বিশেষ বিসিএস টার্গেট")} className="mb-4 md:mb-5" />
        <TargetLocked />
      </div>
    )
  }

  const accent = targetAccent(subject.slug)
  const isDone = Boolean(done[path])
  const showQuestions = params.get("view") === "questions"
  const questionsOf = (id) => (questions ?? []).filter((q) => q.groups.includes(id))
  const toggleDone = () => {
    const next = { ...done }
    if (isDone) delete next[path]
    else next[path] = 1
    setDone(next)
    saveTargetDone(next)
  }
  const goTo = (id) => document.getElementById(`part-${id}`)?.scrollIntoView({ behavior: "smooth", block: "start" })

  return (
    <div className="space-y-4 pb-12 md:space-y-5">
      <PageHeader back={`/app/bcs-target/${subject.slug}`} title={L(topic.name, topic.nameBn)} subtitle={`${L("52nd Special BCS Target", "৫২তম বিশেষ বিসিএস টার্গেট")} · ${L(subject.name, subject.nameBn)}`} className="mb-4 md:mb-5" />

      <div className="card relative isolate overflow-hidden p-4 md:p-6">
        <span aria-hidden className={cn("pointer-events-none absolute -top-16 -right-10 -z-10 size-56 rounded-full blur-3xl", accent.glow)} />
        <div className="flex items-start gap-3.5 md:gap-4">
          <span className={cn("grid size-12 shrink-0 place-items-center rounded-2xl text-xl md:size-14 md:text-2xl", accent.tile)}>
            <FontAwesomeIcon icon={topic.icon} />
          </span>
          <div className="min-w-0 flex-1">
            <div className="flex flex-wrap gap-1.5 text-xs font-bold">
              {topic.marks && <span className={cn("rounded-full px-2.5 py-1", accent.tile)}>{L(`~${topic.marks} marks`, `গড়ে ${num(topic.marks)} নম্বর`)}</span>}
              {questions && <span className="rounded-full bg-emerald-500/12 px-2.5 py-1 text-emerald-700 dark:text-emerald-300">{L(`${questions.length} previous questions`, `${num(questions.length)}টি বিগত প্রশ্ন`)}</span>}
            </div>
            {notes && <p className="bn mt-2 text-sm leading-relaxed text-foreground/80 md:text-[0.95rem]">{notes.intro}</p>}
          </div>
        </div>
        <div className="mt-4 grid grid-cols-2 gap-2 sm:flex">
          <Button asChild className="h-11 rounded-full px-5 font-semibold">
            <Link to={`/app/bcs-target/${path}/practice`}>
              <FontAwesomeIcon icon={faListCheck} /> {L("Practise", "প্র্যাকটিস করুন")}
            </Link>
          </Button>
          <Button variant="outline" aria-pressed={isDone} onClick={toggleDone} className={cn("h-11 rounded-full px-5 font-semibold", isDone && "border-emerald-600 bg-emerald-600 text-white hover:bg-emerald-700 hover:text-white")}>
            <FontAwesomeIcon icon={faCheck} /> {isDone ? L("Done", "শেষ") : L("Mark done", "শেষ করেছি")}
          </Button>
        </div>
      </div>

      <div className="grid grid-cols-2 gap-1 rounded-full border bg-card p-1 text-sm font-semibold sm:inline-grid" role="tablist">
        {[
          [false, faBookOpen, L("Notes", "নোট")],
          [true, faPenToSquare, `${L("Questions", "বিগত প্রশ্ন")}${questions ? ` (${num(questions.length)})` : ""}`],
        ].map(([value, icon, label]) => (
          <button
            key={String(value)}
            type="button"
            role="tab"
            aria-selected={showQuestions === value}
            onClick={() => setParams(value ? { view: "questions" } : {}, { replace: true })}
            className={cn("inline-flex h-9 items-center justify-center gap-2 rounded-full px-4 transition-colors", showQuestions === value ? "bg-primary text-primary-foreground" : "text-muted-foreground hover:text-foreground")}
          >
            <FontAwesomeIcon icon={icon} className="text-xs" /> {label}
          </button>
        ))}
      </div>

      {error && (
        <div className="card flex flex-col items-start gap-3 p-5 text-sm">
          <p className="font-semibold">{L("This page could not load fully.", "পাতাটি পুরোপুরি লোড হয়নি।")}</p>
          <Button variant="outline" className="rounded-full" onClick={reload}>
            <FontAwesomeIcon icon={faRotateRight} /> {L("Try again", "আবার চেষ্টা করুন")}
          </Button>
        </div>
      )}
      {!notes && !error && Array.from({ length: 3 }, (_, i) => <div key={i} className="card h-52 animate-pulse bg-muted/40" />)}

      {notes && (
        <div className="sticky top-16 z-10 -mx-1 bg-background/95 px-1 py-2 backdrop-blur-md md:top-[4.5rem]">
          <div className="no-scrollbar -mx-4 flex gap-1.5 overflow-x-auto px-4 md:mx-0 md:px-0">
            {showQuestions && <Chip active={part === "all"} onClick={() => setPart("all")} label={L("All", "সব")} count={num(questions?.length ?? 0)} />}
            {notes.sections.map((s) => {
              const count = questionsOf(s.id).length
              if (showQuestions && !count) return null
              return <Chip key={s.id} active={showQuestions && part === s.id} onClick={() => (showQuestions ? setPart(s.id) : goTo(s.id))} label={s.title} count={count ? num(count) : null} />
            })}
          </div>
        </div>
      )}

      {notes && !showQuestions && (
        <div className="space-y-4 md:space-y-5">
          {notes.sections.map((section, i) => {
            const tone = TONES[i % TONES.length]
            const list = questionsOf(section.id)
            const isOpen = Boolean(open[section.id])
            return (
              <section key={section.id} id={`part-${section.id}`} className={cn("card scroll-mt-32 overflow-hidden border", tone.line)}>
                <h2 className={cn("bn flex items-center gap-3 px-4 py-3 text-[1.05rem] font-bold md:px-6 md:text-lg", tone.soft, tone.text)}>
                  <span className={cn("grid size-8 shrink-0 place-items-center rounded-lg text-sm text-white", tone.badge)}>{num(i + 1)}</span>
                  <span className="min-w-0">{section.title}</span>
                </h2>
                <div className="space-y-4 p-4 md:p-6">
                  <SectionBody section={section} tone={tone} />
                  {list.length > 0 && (
                    <div className="rounded-xl border border-dashed">
                      <button
                        type="button"
                        aria-expanded={isOpen}
                        onClick={() => setOpen((o) => ({ ...o, [section.id]: !isOpen }))}
                        className="flex w-full items-center gap-2.5 rounded-xl px-3.5 py-3 text-left text-sm font-semibold hover:bg-muted/50"
                      >
                        <FontAwesomeIcon icon={faPenToSquare} className={tone.text} />
                        <span className="min-w-0 flex-1">{L(`${list.length} questions came from here`, `এখান থেকে ${num(list.length)}টি প্রশ্ন এসেছে`)}</span>
                        <span className={cn("text-xs", tone.text)}>{isOpen ? L("Close", "বন্ধ করুন") : L("See with answers", "উত্তরসহ দেখুন")}</span>
                        <FontAwesomeIcon icon={faChevronDown} className={cn("text-xs transition-transform", tone.text, isOpen && "rotate-180")} />
                      </button>
                      {isOpen && (
                        <div className="border-t border-dashed px-3.5 md:px-5">
                          <Questions list={list} quiz={quiz} showAnswers />
                        </div>
                      )}
                    </div>
                  )}
                </div>
              </section>
            )
          })}
        </div>
      )}

      {notes && showQuestions && questions && (
        <div className="card p-3.5 md:p-6">
          <div className="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
            <p className="text-sm text-muted-foreground">{quiz.hidden ? L("Tap an option to check yourself.", "অপশনে চাপ দিয়ে উত্তর মিলিয়ে নিন।") : L("Newest BCS first.", "নতুন বিসিএসের প্রশ্ন আগে।")}</p>
            <Button variant="outline" className="h-9 rounded-full px-4 text-xs font-semibold" onClick={() => quiz.setHidden((v) => !v)}>
              <FontAwesomeIcon icon={quiz.hidden ? faEye : faEyeSlash} />
              {quiz.hidden ? L("Show all answers", "সব উত্তর দেখান") : L("Hide answers (self-test)", "উত্তর লুকান (নিজে যাচাই)")}
            </Button>
          </div>
          <Questions list={part === "all" ? questions : questionsOf(part)} quiz={quiz} showAnswers={!quiz.hidden} />
        </div>
      )}

      {quiz.aiSheet}
    </div>
  )
}

function useQuestionState() {
  const [hidden, setHidden] = useState(false)
  const [choices, setChoices] = useState({})
  const [revealed, setRevealed] = useState({})
  const [explained, setExplained] = useState({})
  return { hidden, setHidden, choices, setChoices, revealed, setRevealed, explained, setExplained, ...useQuestionTools() }
}

function Questions({ list, quiz, showAnswers }) {
  const { L, num } = useApp()
  return (
    <div className="lg:columns-2 lg:gap-10 lg:[column-rule:1px_solid_var(--border)]">
      {list.map((item, i) => {
        const q = { ...item, number: i + 1 }
        const choice = showAnswers ? undefined : quiz.choices[q.id]
        return (
          <QuestionItem
            key={q.id}
            q={q}
            L={L}
            num={num}
            paperTag={sourceLabel(q.paper, L, num)}
            showAnswer={showAnswers || choice !== undefined || Boolean(quiz.revealed[q.id])}
            selfTest={!showAnswers}
            choice={choice}
            onChoose={(index) => quiz.setChoices((c) => ({ ...c, [q.id]: index }))}
            onReveal={() => quiz.setRevealed((r) => ({ ...r, [q.id]: true }))}
            explanationOpen={Boolean(quiz.explained[q.id])}
            onToggleExplanation={() => quiz.setExplained((e) => ({ ...e, [q.id]: !e[q.id] }))}
            {...quiz.toolsFor(q)}
          />
        )
      })}
    </div>
  )
}

function Chip({ active, onClick, label, count }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className={cn("bn flex h-8 shrink-0 items-center gap-1.5 rounded-full px-3.5 text-xs font-semibold whitespace-nowrap transition-colors", active ? "bg-primary text-primary-foreground" : "border bg-card text-muted-foreground hover:bg-muted")}
    >
      {label}
      {count && <span className={cn("rounded-full px-1.5 text-[0.68rem] font-bold", active ? "bg-white/20" : "bg-muted text-foreground")}>{count}</span>}
    </button>
  )
}

function SectionBody({ section, tone }) {
  const tables = section.tables ?? (section.table ? [section.table] : [])
  const tips = [section.tip ?? []].flat()
  // Worked examples stack on phones, so the answer never hides behind a sideways scroll.
  const stacks = (table) => table.head.length > 2 && table.head.at(-1) === "উত্তর"

  return (
    <>
      {section.rows && (
        <dl className="divide-y overflow-hidden rounded-xl border">
          {section.rows.map(([label, value]) => (
            <div key={label} className="grid gap-0.5 px-3.5 py-2.5 odd:bg-muted/30 sm:grid-cols-[11rem_1fr] sm:gap-4">
              <dt className={cn("bn text-sm font-bold", tone.text)}>
                <Rich text={label} />
              </dt>
              <dd className="bn text-[0.92rem] leading-relaxed">
                <Rich text={value} />
              </dd>
            </div>
          ))}
        </dl>
      )}
      {tables.map((table, t) => (
        <div key={t} className="overflow-x-auto rounded-xl border">
          <table
            className={cn("bn w-full text-left text-[0.9rem]", stacks(table) && "max-sm:block max-sm:[&_:is(tbody,tr,td)]:block")}
            style={stacks(table) ? undefined : { minWidth: `${table.head.length * 8.5}rem` }}
          >
            <thead className={cn(tone.soft, tone.text, stacks(table) && "max-sm:hidden")}>
              <tr>
                {table.head.map((cell, i) => (
                  <th key={i} className="px-3.5 py-2.5 font-bold">
                    {cell}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y">
              {table.rows.map((row, r) => (
                <tr key={r} className={cn("even:bg-muted/30", stacks(table) && "max-sm:py-2")}>
                  {row.map((cell, c) => (
                    <td
                      key={c}
                      className={cn(
                        "px-3.5 py-2 align-top leading-relaxed",
                        c === 0 && "font-medium",
                        stacks(table) && "max-sm:py-0.5",
                        stacks(table) && c === row.length - 1 && cn("font-semibold", tone.text),
                      )}
                    >
                      {stacks(table) && c > 0 && <span className="text-muted-foreground font-normal sm:hidden">{table.head[c]}: </span>}
                      <Rich text={cell} />
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ))}
      {section.list && (
        <ul className="space-y-2">
          {section.list.map((item, i) => (
            <li key={i} className="bn flex gap-2.5 text-[0.92rem] leading-relaxed">
              <span aria-hidden className={cn("mt-[0.6em] size-1.5 shrink-0 rounded-full", tone.badge)} />
              <span className="min-w-0">
                <Rich text={item} />
              </span>
            </li>
          ))}
        </ul>
      )}
      {tips.map((tip) => (
        <Note key={tip} icon={faLightbulb} text={tip} className="border-emerald-500 bg-emerald-500/8 [&>svg]:text-emerald-600" />
      ))}
      {section.warn && <Note icon={faCircleExclamation} text={section.warn} className="border-amber-500 bg-amber-500/10 [&>svg]:text-amber-600" />}
    </>
  )
}

function Note({ icon, text, className }) {
  return (
    <p className={cn("bn flex gap-2.5 rounded-r-xl border-l-4 px-3.5 py-3 text-[0.92rem] leading-relaxed", className)}>
      <FontAwesomeIcon icon={icon} className="mt-1.5 shrink-0" />
      <span className="min-w-0">
        <Rich text={text} />
      </span>
    </p>
  )
}

const EXAM_MARK = /(\([০-৯][০-৯ ,ও–-]*তম\))/

/** Note text: **bold** is what to memorise; "(৪৪তম)", the BCS that asked it, becomes a small tag. */
function Rich({ text }) {
  return text.split("**").map((piece, i) => {
    const content = piece.split(EXAM_MARK).map((bit, j) =>
      j % 2 ? (
        <span key={j} className="mx-0.5 inline-block rounded bg-primary/10 px-1.5 text-[0.72em] font-semibold text-primary">
          {bit.slice(1, -1)}
        </span>
      ) : (
        bit
      )
    )
    return i % 2 ? (
      <strong key={i} className="font-bold">
        {content}
      </strong>
    ) : (
      <span key={i}>{content}</span>
    )
  })
}
