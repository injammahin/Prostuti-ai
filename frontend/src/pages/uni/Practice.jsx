import { useEffect, useRef, useState } from "react"
import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowLeft, faArrowRight, faCheck, faXmark, faTrophy } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Panel, Bar, EmptyState } from "@/components/shared"
import { PageLoader } from "@/components/Loaders"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { practiceApi } from "@/lib/api"
import { cn } from "@/lib/utils"

const LETTERS = ["ক", "খ", "গ", "ঘ", "ঙ"]

/** Answering a unit's questions: one at a time, each checked at once with its explanation. */
export default function UniPractice() {
  const { id } = useParams()
  const { L, num, lang } = useApp()
  const [session, setSession] = useState(null)
  const [failed, setFailed] = useState(false)
  const [index, setIndex] = useState(0)
  const [results, setResults] = useState({}) // question id => { chosen, correct, answerIndex, explanation }
  const [sending, setSending] = useState(false)
  const [summary, setSummary] = useState(null)
  const shownAt = useRef(Date.now())

  useEffect(() => {
    practiceApi
      .show(id)
      .then((data) => {
        setSession(data)
        // A session opened again keeps the answers already given.
        const given = {}
        for (const q of data.questions) {
          if (q.chosen_index !== null && q.chosen_index !== undefined) {
            given[q.id] = { chosen: q.chosen_index, correct: q.chosen_index === q.answer_index, answerIndex: q.answer_index, explanation: q.explanation }
          }
        }
        setResults(given)
        const firstOpen = data.questions.findIndex((q) => !given[q.id])
        setIndex(firstOpen === -1 ? 0 : firstOpen)
      })
      .catch(() => setFailed(true))
  }, [id])

  useEffect(() => {
    shownAt.current = Date.now()
  }, [index])

  if (failed) return <EmptyState title={L("This practice could not be opened", "অনুশীলনটি খোলা যায়নি")} action={<Link to="/uni/universities" className="font-semibold text-primary">{L("Universities", "বিশ্ববিদ্যালয়")}</Link>} />
  if (!session) return <PageLoader />

  const unitPath = session.unit ? `/uni/units/${session.unit.id}` : "/uni/universities"
  const questions = session.questions
  const q = questions[index]
  const result = q ? results[q.id] : null
  const answered = Object.keys(results).length
  const isLast = index === questions.length - 1

  const choose = async (optionIndex) => {
    if (result || sending) return
    setSending(true)
    try {
      const res = await practiceApi.answer(session.id, q.id, optionIndex, Date.now() - shownAt.current)
      setResults((r) => ({ ...r, [q.id]: { chosen: res.chosen_index, correct: res.is_correct, answerIndex: res.answer_index, explanation: res.explanation } }))
    } catch (e) {
      toast.error(e.message || L("Could not check the answer. Try again.", "উত্তর যাচাই করা যায়নি। আবার চেষ্টা করুন।"))
    } finally {
      setSending(false)
    }
  }

  const finish = async () => {
    try {
      setSummary(await practiceApi.finish(session.id))
    } catch {
      const correct = Object.values(results).filter((r) => r.correct).length
      setSummary({ total: questions.length, correct, wrong: answered - correct, skipped: questions.length - answered })
    }
  }

  const title = session.unit ? `${L(session.unit.institution?.short_en || "", session.unit.institution?.short_bn || "")} · ${L(session.unit.name_en, session.unit.name_bn)}` : L("Practice", "অনুশীলন")

  if (summary) {
    const pct = summary.total ? Math.round((summary.correct / summary.total) * 100) : 0
    return (
      <div className="mx-auto max-w-lg py-6 text-center">
        <div className="mx-auto grid size-16 place-items-center rounded-2xl bg-primary/10 text-2xl text-primary">
          <FontAwesomeIcon icon={faTrophy} />
        </div>
        <h1 className="mt-4 text-2xl font-bold">{L("Practice finished", "অনুশীলন শেষ")}</h1>
        <p className="mt-1 text-muted-foreground">{title}</p>
        <div className="mt-6 grid grid-cols-3 gap-3">
          {[
            [L("Correct", "সঠিক"), summary.correct, "text-success-ink"],
            [L("Wrong", "ভুল"), summary.wrong, "text-destructive-ink"],
            [L("Skipped", "বাদ"), summary.skipped, "text-muted-foreground"],
          ].map(([label, value, tone]) => (
            <Panel key={label} className="p-3 md:p-3">
              <p className={cn("text-2xl font-extrabold tabular-nums", tone)}>{num(value)}</p>
              <p className="text-xs text-muted-foreground">{label}</p>
            </Panel>
          ))}
        </div>
        <p className="mt-4 text-sm text-muted-foreground">{L(`Score: ${pct}%`, `স্কোর: ${num(pct)}%`)}</p>
        <div className="mt-6 grid gap-2">
          <Button asChild className="h-12 rounded-full">
            <Link to={unitPath}>{L("Practise again", "আবার অনুশীলন করুন")}</Link>
          </Button>
          <Button asChild variant="outline" className="h-12 rounded-full">
            <Link to="/uni/universities">{L("Other universities", "অন্য বিশ্ববিদ্যালয়")}</Link>
          </Button>
        </div>
      </div>
    )
  }

  return (
    <div className="mx-auto max-w-3xl">
      <div className="mb-4 flex items-center gap-3">
        <Link to={unitPath} className="card grid size-10 shrink-0 place-items-center rounded-full text-muted-foreground hover:text-foreground" aria-label={L("Back to the unit", "ইউনিটে ফিরে যান")}>
          <FontAwesomeIcon icon={faArrowLeft} />
        </Link>
        <div className="min-w-0 flex-1">
          <p className="truncate text-sm font-semibold">{title}</p>
          <div className="mt-1.5 flex items-center gap-3">
            <Bar value={(answered / questions.length) * 100} />
            <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
              {num(index + 1)}/{num(questions.length)}
            </span>
          </div>
        </div>
      </div>

      <Panel>
        {q.subject && <p className="mb-2 text-xs font-semibold text-primary">{L(q.subject.name, q.subject.name_bn || q.subject.name)}</p>}
        <h2 className="bn text-lg leading-relaxed font-semibold" lang={q.lang || "bn"}>
          {q.body}
        </h2>
        <div className="mt-5 grid gap-2.5">
          {q.options.map((option, i) => {
            const isAnswer = result && i === result.answerIndex
            const isWrongChoice = result && i === result.chosen && !result.correct
            return (
              <button
                key={i}
                type="button"
                disabled={!!result || sending}
                onClick={() => choose(i)}
                className={cn(
                  "flex items-center gap-3 rounded-xl border bg-card p-3.5 text-left transition-colors",
                  !result && "hover:border-primary/50 hover:bg-secondary/40",
                  isAnswer && "border-success bg-success/10",
                  isWrongChoice && "border-destructive bg-destructive/10"
                )}
              >
                <span
                  className={cn(
                    "grid size-8 shrink-0 place-items-center rounded-full border text-sm font-bold",
                    isAnswer && "border-success bg-success text-white",
                    isWrongChoice && "border-destructive bg-destructive text-white"
                  )}
                >
                  {isAnswer ? <FontAwesomeIcon icon={faCheck} /> : isWrongChoice ? <FontAwesomeIcon icon={faXmark} /> : lang === "bn" ? LETTERS[i] : String.fromCharCode(65 + i)}
                </span>
                <span className="bn" lang={q.lang || "bn"}>
                  {option}
                </span>
              </button>
            )
          })}
        </div>

        {result && (
          <div className={cn("mt-5 rounded-xl p-4 text-sm", result.correct ? "bg-success/10" : "bg-destructive/10")}>
            <p className={cn("font-bold", result.correct ? "text-success-ink" : "text-destructive-ink")}>{result.correct ? L("Correct!", "সঠিক!") : L("Not quite.", "সঠিক হয়নি।")}</p>
            {result.explanation && (
              <p className="bn mt-1 leading-relaxed text-foreground/85" lang="bn">
                {result.explanation}
              </p>
            )}
          </div>
        )}
      </Panel>

      <div className="mt-4 flex gap-3">
        <Button variant="outline" className="h-12 rounded-full" disabled={index === 0} onClick={() => setIndex(index - 1)}>
          <FontAwesomeIcon icon={faArrowLeft} />
        </Button>
        {isLast ? (
          <Button className="h-12 flex-1 rounded-full text-base" onClick={finish}>
            {L("Finish & see score", "শেষ করে স্কোর দেখুন")}
          </Button>
        ) : (
          <Button className="h-12 flex-1 rounded-full text-base" variant={result ? "default" : "outline"} onClick={() => setIndex(index + 1)}>
            {result ? L("Next question", "পরের প্রশ্ন") : L("Skip", "বাদ দিন")} <FontAwesomeIcon icon={faArrowRight} />
          </Button>
        )}
      </div>
    </div>
  )
}
