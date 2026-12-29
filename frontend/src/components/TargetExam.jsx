import { useEffect, useRef, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faBookOpen, faCheck, faChevronLeft, faChevronRight, faClock, faCrown, faFire, faLightbulb, faPaperPlane, faSpinner, faTriangleExclamation, faWandMagicSparkles, faXmark,
} from "@fortawesome/free-solid-svg-icons"
import { RichText } from "@/components/AskAiSheet"
import { PrintBranding, PrintFooter, PrintPdfButton } from "@/components/PrintBranding"
import { LETTERS } from "@/components/QuestionItem"
import { Bar, Ring } from "@/components/shared"
import { Button } from "@/components/ui/button"
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import { aiApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { TARGET_SUBJECTS } from "@/lib/bcs-target"
import { IMPORTANCE_LABEL, importanceOf } from "@/lib/bcs-target-forecast"
import { cn } from "@/lib/utils"
import { trackPro } from "@/lib/pro-track"

/** Marks lost for each wrong answer, as in the BCS preliminary. */
export const NEGATIVE = 0.5

/* ---------- saved progress (leave the page and come back to the same exam) ---------- */

export function readProgress(key) {
  try {
    const saved = JSON.parse(localStorage.getItem(key) || "null")
    // An exam left for more than a day is not resumed.
    return saved?.list?.length && Date.now() - saved.endsAt < 24 * 3600 * 1000 ? saved : null
  } catch {
    return null
  }
}

export function writeProgress(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value))
  } catch {
    // Storage blocked (private mode): the exam just cannot be resumed.
  }
}

export function clearProgress(key) {
  try {
    localStorage.removeItem(key)
  } catch {
    // ignore
  }
}

/** A new exam: one minute per question, as in the BCS preliminary. */
export const newRun = (list) => ({ list, answers: {}, at: 0, endsAt: Date.now() + list.length * 60 * 1000 })

export function scoreOf(list, answers) {
  const right = list.filter((q) => answers[q.id] === q.answer_index).length
  const wrong = list.filter((q) => answers[q.id] !== undefined && answers[q.id] !== q.answer_index).length
  const score = right - wrong * NEGATIVE
  return { right, wrong, skipped: list.length - right - wrong, score, percent: Math.max(0, Math.round((score / list.length) * 100)) }
}

export const clock = (seconds, num) => {
  const m = Math.floor(seconds / 60)
  const s = seconds % 60
  return num(`${String(m).padStart(2, "0")}:${String(s).padStart(2, "0")}`)
}

/* ---------- how often a question was asked ---------- */

const papersOf = (q) => [q.paper, ...(q.also_in ?? [])].filter(Boolean)

/** "Asked 3 times in previous BCS · 45th, 41st, 35th BCS" */
export function Importance({ q, className }) {
  const { L, num } = useApp()
  const papers = papersOf(q)
  const times = Math.max(q.papers?.length ?? 0, papers.length, 1)
  const names = L(
    `${papers.map((p) => p.name.replace(/\s*BCS$/i, "")).join(", ")} BCS`,
    `${papers.map((p) => p.name_bn.replace(/\s*বিসিএস$/, "")).join(", ")} বিসিএস`
  )
  const hot = times >= 2
  return (
    <p className={cn("bn flex flex-wrap items-center gap-x-2 gap-y-1 text-xs", className)}>
      <span className={cn("inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-bold", hot ? "bg-indigo-500/15 text-indigo-700 dark:text-indigo-300" : "bg-muted text-muted-foreground")}>
        <FontAwesomeIcon icon={faFire} /> {L(`Asked ${times} ${times > 1 ? "times" : "time"} in previous BCS`, `বিগত বিসিএসে ${num(times)} বার এসেছে`)}
      </span>
      {papers.length > 0 && <span className="text-muted-foreground">{num(names)}</span>}
    </p>
  )
}

/* ---------- AI: why the others are wrong, a memory trick ---------- */

/** Two premium AI buttons. Pro students get the answer streamed below; others are sent to the Pro page. */
export function AiHelp({ q }) {
  const { L, bn, isPro } = useApp()
  const [intent, setIntent] = useState(null)
  const [text, setText] = useState("")
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState("")
  const request = useRef(null)

  useEffect(() => () => request.current?.abort(), [])

  const ask = async (next) => {
    request.current?.abort()
    const controller = new AbortController()
    request.current = controller
    setIntent(next)
    setText("")
    setError("")
    setBusy(true)
    try {
      const reply = await aiApi.explainStream({ questionId: q.id, intent: next, lang: bn ? "bn" : "en", onText: setText, signal: controller.signal })
      if (!controller.signal.aborted) setText(String(reply ?? "").trim())
    } catch (e) {
      if (controller.signal.aborted || e?.name === "AbortError") return
      setError(String(e?.message || L("Could not get an answer. Try again.", "উত্তর আনা যায়নি। আবার চেষ্টা করুন।")))
    } finally {
      if (request.current === controller) {
        request.current = null
        setBusy(false)
      }
    }
  }

  const buttons = [
    ["why_others", L("Why are the other options wrong?", "অন্য অপশন কেন ভুল?"), faXmark],
    ["trick", L("Easy trick to remember", "মনে রাখার সহজ কৌশল"), faWandMagicSparkles],
  ]
  const look =
    "inline-flex min-h-9 items-center gap-1.5 rounded-full border border-indigo-400/60 bg-gradient-to-r from-indigo-50 to-violet-50 px-3.5 py-1.5 text-xs font-semibold text-indigo-800 transition-colors hover:border-indigo-500 dark:from-indigo-500/10 dark:to-violet-500/10 dark:text-indigo-200"

  return (
    <div className="no-print space-y-2.5">
      <div className="flex flex-wrap gap-2">
        {buttons.map(([id, label, icon]) =>
          isPro ? (
            <button key={id} type="button" disabled={busy && intent === id} onClick={() => ask(id)} className={cn(look, intent === id && "border-indigo-500 ring-2 ring-indigo-400/30")}>
              <FontAwesomeIcon icon={busy && intent === id ? faSpinner : icon} spin={busy && intent === id} /> <span className="bn">{label}</span>
            </button>
          ) : (
            <Link key={id} to="/app/pro" className={look} onClick={() => trackPro("ai_pro_click", { button: id })}>
              <FontAwesomeIcon icon={faCrown} className="text-indigo-500" /> <span className="bn">{label}</span>
              <span className="rounded-full bg-indigo-500 px-1.5 text-[10px] font-bold text-white">Pro</span>
            </Link>
          )
        )}
      </div>
      {intent && (text || error || busy) && (
        <div className="bn rounded-xl border border-indigo-300/60 bg-indigo-50/70 px-3.5 py-3 text-sm leading-relaxed dark:border-indigo-500/30 dark:bg-indigo-500/8">
          <p className="mb-1.5 text-xs font-bold text-indigo-700 dark:text-indigo-300">
            <FontAwesomeIcon icon={faCrown} /> {buttons.find(([id]) => id === intent)[1]}
          </p>
          {error ? <p className="text-destructive">{error}</p> : text ? <RichText text={text} /> : <p className="text-muted-foreground">{L("Thinking…", "ভাবছে…")}</p>}
        </div>
      )}
    </div>
  )
}

/* ---------- one option button ---------- */

function OptionButton({ i, option, picked, onClick }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className={cn(
        "bn flex min-h-12 w-full cursor-pointer items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition-colors hover:border-primary hover:bg-primary/5",
        picked && "border-primary bg-primary/10 font-semibold"
      )}
    >
      <span className={cn("grid size-7 shrink-0 place-items-center rounded-full text-sm font-bold", picked ? "bg-primary text-primary-foreground" : "bg-muted")}>{LETTERS[i]}</span>
      <span className="min-w-0">{option}</span>
    </button>
  )
}

/* ---------- the exam itself ---------- */

/**
 * A timed exam: questions one by one with a palette, answers changeable until it is handed in.
 * Progress is saved under `storageKey` on every change; the time keeps running while the page is closed.
 */
export function ExamRun({ storageKey, run, onSubmit }) {
  const { L, num } = useApp()
  const { list, endsAt } = run
  const [answers, setAnswers] = useState(run.answers ?? {})
  const [at, setAt] = useState(Math.min(run.at ?? 0, list.length - 1))
  const [now, setNow] = useState(Date.now())
  const [confirm, setConfirm] = useState(false)
  const sent = useRef(false)

  const left = Math.max(0, Math.round((endsAt - now) / 1000))
  const done = Object.keys(answers).length
  const q = list[at]

  useEffect(() => {
    const timer = setInterval(() => setNow(Date.now()), 1000)
    return () => clearInterval(timer)
  }, [])

  useEffect(() => {
    if (!sent.current) writeProgress(storageKey, { ...run, answers, at })
  }, [storageKey, run, answers, at])

  const submit = (timeUp = false) => {
    if (sent.current) return
    sent.current = true
    setConfirm(false)
    clearProgress(storageKey)
    onSubmit(answers, timeUp)
  }

  useEffect(() => {
    if (left === 0) submit(true)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [left])

  const pick = (i) =>
    setAnswers((a) => {
      if (a[q.id] === i) {
        const rest = { ...a }
        delete rest[q.id]
        return rest
      }
      return { ...a, [q.id]: i }
    })
  const go = (to) => {
    setAt(to)
    window.scrollTo({ top: 0, behavior: "smooth" })
  }

  return (
    <div className="space-y-4">
      <div className="card sticky top-2 z-10 flex items-center justify-between gap-3 border-indigo-400/50 px-4 py-3">
        <span className={cn("inline-flex items-center gap-2 font-mono text-lg font-bold tabular-nums", left < 60 ? "text-rose-600" : left < 300 ? "text-indigo-600" : "")}>
          <FontAwesomeIcon icon={faClock} /> {clock(left, num)}
        </span>
        <span className="text-sm font-semibold text-muted-foreground">{L(`Answered ${done}/${list.length}`, `উত্তর দিয়েছেন ${num(done)}/${num(list.length)}`)}</span>
        <Button className="h-10 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-4 font-semibold text-white hover:opacity-90" onClick={() => setConfirm(true)}>
          <FontAwesomeIcon icon={faPaperPlane} /> {L("Submit", "জমা দিন")}
        </Button>
      </div>
      <Bar value={(done / list.length) * 100} animate={false} className="h-1.5" tone="bg-indigo-500" />

      <div className="card space-y-4 p-4 md:p-6">
        <p className="text-sm font-semibold text-muted-foreground">{L(`Question ${at + 1} of ${list.length}`, `প্রশ্ন ${num(at + 1)}/${num(list.length)}`)}</p>
        <p className="bn text-lg leading-relaxed font-bold whitespace-pre-line">{q.body}</p>
        <div className="grid gap-2.5">
          {q.options.map((option, i) => (
            <OptionButton key={i} i={i} option={option} picked={answers[q.id] === i} onClick={() => pick(i)} />
          ))}
        </div>
        <p className="text-xs text-muted-foreground">{L("Tap the chosen option again to clear it.", "বেছে নেওয়া অপশনে আবার চাপ দিলে উত্তরটি মুছে যাবে।")}</p>
        <div className="flex gap-2">
          <Button variant="outline" className="h-11 flex-1 rounded-full" disabled={at === 0} onClick={() => go(at - 1)}>
            <FontAwesomeIcon icon={faChevronLeft} /> {L("Previous", "আগের")}
          </Button>
          {at < list.length - 1 ? (
            <Button className="h-11 flex-1 rounded-full" onClick={() => go(at + 1)}>
              {L("Next", "পরের")} <FontAwesomeIcon icon={faChevronRight} />
            </Button>
          ) : (
            <Button className="h-11 flex-1 rounded-full" onClick={() => setConfirm(true)}>
              <FontAwesomeIcon icon={faPaperPlane} /> {L("Submit", "জমা দিন")}
            </Button>
          )}
        </div>
      </div>

      <div className="card p-4 md:p-5">
        <p className="mb-3 text-sm font-bold">{L("All questions", "সব প্রশ্ন")}</p>
        <div className="grid grid-cols-8 gap-1.5 sm:grid-cols-10">
          {list.map((item, i) => (
            <button
              key={item.id}
              type="button"
              onClick={() => go(i)}
              aria-label={L(`Question ${i + 1}`, `প্রশ্ন ${num(i + 1)}`)}
              className={cn(
                "grid h-9 place-items-center rounded-lg border text-xs font-bold transition-colors",
                answers[item.id] !== undefined ? "border-primary bg-primary text-primary-foreground" : "bg-card hover:border-primary/50",
                i === at && "ring-2 ring-indigo-400 ring-offset-1 ring-offset-background"
              )}
            >
              {num(i + 1)}
            </button>
          ))}
        </div>
      </div>

      <Dialog open={confirm} onOpenChange={setConfirm}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>{L("Submit the exam?", "পরীক্ষা জমা দেবেন?")}</DialogTitle>
            <DialogDescription>
              {list.length - done > 0
                ? L(`${list.length - done} questions are still unanswered.`, `এখনো ${num(list.length - done)}টি প্রশ্নের উত্তর দেননি।`)
                : L("You have answered every question.", "আপনি সব প্রশ্নের উত্তর দিয়েছেন।")}{" "}
              {L("After submitting, the answers cannot be changed.", "জমা দেওয়ার পর উত্তর আর বদলানো যাবে না।")}
            </DialogDescription>
          </DialogHeader>
          <DialogFooter className="gap-2">
            <Button variant="outline" className="rounded-full" onClick={() => setConfirm(false)}>
              {L("Keep going", "পরীক্ষায় ফিরে যান")}
            </Button>
            <Button className="rounded-full" onClick={() => submit(false)}>
              <FontAwesomeIcon icon={faPaperPlane} /> {L("Submit", "জমা দিন")}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </div>
  )
}

/* ---------- review of every question ---------- */

/** Every question with the student's answer, the correct one, its explanation, how often it came and the AI help. Prints as the PDF. */
export function ReviewList({ list, answers = {}, title, fileName }) {
  const { L, num } = useApp()
  return (
    <div className="card p-4 md:p-6">
      <PrintBranding title={title} subtitle={L("Questions, answers and explanations", "প্রশ্ন, উত্তর ও ব্যাখ্যা")} />
      <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h2 className="font-bold">{L("Every question with its answer", "সব প্রশ্নের উত্তর ও ব্যাখ্যা")}</h2>
        <PrintPdfButton fileName={fileName || title} className="no-print" />
      </div>
      <ol className="divide-y">
        {list.map((q, n) => {
          const choice = answers[q.id]
          const status = choice === undefined ? "skipped" : choice === q.answer_index ? "right" : "wrong"
          return (
            <li key={q.id} className="space-y-3 py-5 first:pt-0 last:pb-0" style={{ breakInside: "avoid" }}>
              <div className="flex items-start gap-2">
                <span className="mt-0.5 text-sm font-bold text-muted-foreground">{num(n + 1)}.</span>
                <div className="min-w-0 flex-1">
                  <p className="bn leading-relaxed font-semibold whitespace-pre-line">{q.body}</p>
                  <span
                    className={cn(
                      "no-print mt-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-bold",
                      status === "right" ? "bg-emerald-500/15 text-emerald-700 dark:text-emerald-300" : status === "wrong" ? "bg-rose-500/15 text-rose-700 dark:text-rose-300" : "bg-muted text-muted-foreground"
                    )}
                  >
                    {status === "right" ? L("Correct", "সঠিক") : status === "wrong" ? L(`Wrong (−${NEGATIVE})`, `ভুল (−${num(String(NEGATIVE))})`) : L("Not answered", "উত্তর দেননি")}
                  </span>
                </div>
              </div>
              <div className="grid gap-1.5 sm:grid-cols-2">
                {q.options.map((option, i) => (
                  <div
                    key={i}
                    className={cn(
                      "bn flex items-center gap-2 rounded-lg border px-3 py-2 text-sm",
                      i === q.answer_index && "border-emerald-500 bg-emerald-500/10 font-semibold",
                      i === choice && i !== q.answer_index && "border-rose-400 bg-rose-500/10"
                    )}
                  >
                    <span className="font-bold">{LETTERS[i]}.</span> <span className="min-w-0">{option}</span>
                    {i === q.answer_index && <FontAwesomeIcon icon={faCheck} className="ml-auto text-emerald-600" />}
                    {i === choice && i !== q.answer_index && <FontAwesomeIcon icon={faXmark} className="ml-auto text-rose-500" />}
                  </div>
                ))}
              </div>
              <p className="bn text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                {L("Correct answer", "সঠিক উত্তর")}: {LETTERS[q.answer_index]}. {q.options[q.answer_index]}
              </p>
              {q.explanation && (
                <div className="rounded-r-xl border-l-4 border-emerald-500 bg-emerald-500/8 px-3.5 py-2.5">
                  <p className="mb-1 text-xs font-bold text-emerald-700 dark:text-emerald-300">
                    <FontAwesomeIcon icon={faLightbulb} /> {L("Explanation", "ব্যাখ্যা")}
                  </p>
                  <p className="bn text-sm leading-relaxed whitespace-pre-line">{q.explanation}</p>
                </div>
              )}
              <Importance q={q} />
              <AiHelp q={q} />
            </li>
          )
        })}
      </ol>
      <PrintFooter />
    </div>
  )
}

/* ---------- result ---------- */

/** Score with negative marking, a per-topic breakdown with weak topics, then the full review. */
export function ExamResult({ subjectSlug, list, answers, title, timeUp, actions }) {
  const { L, num } = useApp()
  const { right, wrong, skipped, score, percent } = scoreOf(list, answers)
  const subject = TARGET_SUBJECTS.find((s) => s.slug === subjectSlug)
  const byTopic = Object.values(
    list.reduce((all, q) => {
      const id = q.topic ?? "all"
      all[id] ??= { id, total: 0, right: 0 }
      all[id].total += 1
      if (answers[q.id] === q.answer_index) all[id].right += 1
      return all
    }, {})
  ).sort((a, b) => a.right / a.total - b.right / b.total)

  return (
    <div className="space-y-4">
      <div className="no-print card relative isolate flex flex-col items-center gap-4 overflow-hidden border-indigo-400/50 p-5 text-center md:p-8">
        <span aria-hidden className="pointer-events-none absolute -top-16 -right-10 -z-10 size-56 rounded-full bg-indigo-300/30 blur-3xl" />
        {timeUp && (
          <p className="rounded-full bg-indigo-500/15 px-3 py-1 text-sm font-semibold text-indigo-700 dark:text-indigo-300">
            <FontAwesomeIcon icon={faClock} /> {L("Time is up. Your exam was submitted.", "সময় শেষ, পরীক্ষা জমা হয়ে গেছে।")}
          </p>
        )}
        <Ring value={percent} size={128} stroke={10} color="stroke-indigo-500" label={<span className="text-2xl font-bold">{num(percent)}%</span>} />
        <div>
          <p className="text-sm text-muted-foreground">{L("Marks obtained", "প্রাপ্ত নম্বর")}</p>
          <p className="text-3xl font-extrabold">
            {num(String(score))} <span className="text-lg font-semibold text-muted-foreground">/ {num(list.length)}</span>
          </p>
          <p className="mt-1 text-sm text-muted-foreground">
            {L(
              `Correct ${right} · Wrong ${wrong} (−${wrong * NEGATIVE}) · Not answered ${skipped}`,
              `সঠিক ${num(right)}টি · ভুল ${num(wrong)}টি (−${num(String(wrong * NEGATIVE))}) · উত্তর দেননি ${num(skipped)}টি`
            )}
          </p>
        </div>
        {actions && <div className="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap sm:justify-center">{actions}</div>}
      </div>

      {subject && byTopic.length > 1 && (
        <div className="no-print card p-4 md:p-6">
          <h2 className="mb-1 font-bold">{L("Topic by topic", "টপিকভিত্তিক ফলাফল")}</h2>
          <p className="mb-4 text-xs text-muted-foreground">{L("Topics under 50% are marked weak. Read their notes first.", "৫০%-এর কম পাওয়া টপিকগুলো দুর্বল হিসেবে চিহ্নিত। আগে সেগুলোর নোট পড়ুন।")}</p>
          <ul className="space-y-3">
            {byTopic.map((t) => {
              const topic = subject.topics.find((x) => x.id === t.id)
              const share = Math.round((t.right / t.total) * 100)
              const weak = share < 50
              const stars = importanceOf(`${subjectSlug}/${t.id}`).stars
              return (
                <li key={t.id} className={cn("rounded-xl border p-3", weak && "border-rose-300 bg-rose-500/5 dark:border-rose-500/40")}>
                  <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span className="bn min-w-0 font-semibold">
                      {topic ? L(topic.name, topic.nameBn) : t.id}
                      {stars === 3 && (
                        <span className="ml-2 rounded-full bg-indigo-500/15 px-2 py-0.5 text-[11px] font-bold text-indigo-700 dark:text-indigo-300">{L(...IMPORTANCE_LABEL[3])}</span>
                      )}
                    </span>
                    <span className={cn("font-bold", weak ? "text-rose-600 dark:text-rose-300" : "text-emerald-700 dark:text-emerald-300")}>
                      {num(t.right)}/{num(t.total)}
                    </span>
                  </div>
                  <Bar value={share} animate={false} className="mt-2 h-1.5" tone={weak ? "bg-rose-500" : "bg-emerald-500"} />
                  {weak && topic && (
                    <Link to={`/app/bcs-target/${subjectSlug}/${t.id}`} className="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
                      <FontAwesomeIcon icon={faTriangleExclamation} className="text-rose-500" /> {L("Weak topic: read the notes", "দুর্বল টপিক: নোট পড়ুন")} <FontAwesomeIcon icon={faBookOpen} />
                    </Link>
                  )}
                </li>
              )
            })}
          </ul>
        </div>
      )}

      <ReviewList list={list} answers={answers} title={title} />
    </div>
  )
}
