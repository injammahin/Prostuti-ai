import { useState } from "react"
import { Link, Navigate, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBookOpen, faChartPie, faClock, faCrown, faMinus, faPlay, faRotateRight, faShuffle, faSpinner } from "@fortawesome/free-solid-svg-icons"
import ProLocked from "@/components/ProLocked"
import { PageHeader } from "@/components/shared"
import { ExamResult, ExamRun, NEGATIVE, clearProgress, clock, newRun, readProgress, writeProgress } from "@/components/TargetExam"
import { Button } from "@/components/ui/button"
import { bcsTargetApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { TARGET_SUBJECTS } from "@/lib/bcs-target"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

const COUNTS = [20, 30, 50]

/** Pro: a full timed exam of one subject of the 52nd Special BCS Target, with negative marking. */
export default function BcsTargetExam() {
  const { L, num, isPro } = useApp()
  const { subject: slug } = useParams()
  const subject = TARGET_SUBJECTS.find((s) => s.slug === slug)
  const key = `bd3schools:target-exam-${slug}`
  const [count, setCount] = useState(30)
  const [saved, setSaved] = useState(() => readProgress(key))
  const [run, setRun] = useState(null)
  const [result, setResult] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState("")

  const name = subject ? L(subject.name, subject.nameBn) : ""
  useSeo({ title: subject ? `${subject.nameBn}: পূর্ণ পরীক্ষা — ৫২তম বিশেষ বিসিএস টার্গেট` : "৫২তম বিশেষ বিসিএস টার্গেট" })

  if (!subject) return <Navigate to="/app/bcs-target" replace />

  const header = <PageHeader back={`/app/bcs-target/${slug}`} title={L("Subject exam", "বিষয়ভিত্তিক পূর্ণ পরীক্ষা")} subtitle={name} className="mb-4 md:mb-5" />

  if (!isPro) {
    return (
      <div className="mx-auto max-w-3xl space-y-4 pb-12 md:space-y-5">
        {header}
        <ProLocked />
      </div>
    )
  }

  const start = async () => {
    setLoading(true)
    setError("")
    try {
      const { questions } = await bcsTargetApi.exam(slug, count)
      if (!questions?.length) throw new Error(L("No questions found for this subject.", "এই বিষয়ের কোনো প্রশ্ন পাওয়া যায়নি।"))
      const fresh = newRun(questions)
      writeProgress(key, fresh)
      setSaved(null)
      setResult(null)
      setRun(fresh)
      window.scrollTo({ top: 0 })
    } catch (e) {
      setError(String(e?.message || L("The exam could not load.", "পরীক্ষা লোড হয়নি।")))
    } finally {
      setLoading(false)
    }
  }

  const finish = (answers, timeUp) => {
    setResult({ list: run.list, answers, timeUp })
    setRun(null)
    window.scrollTo({ top: 0 })
  }

  const title = L(`${subject.name}: subject exam`, `${subject.nameBn}: পূর্ণ পরীক্ষা`)

  return (
    <div className="mx-auto max-w-3xl space-y-4 pb-12 md:space-y-5">
      {header}

      {run && <ExamRun key={run.endsAt} storageKey={key} run={run} onSubmit={finish} />}

      {result && (
        <ExamResult
          subjectSlug={slug}
          list={result.list}
          answers={result.answers}
          timeUp={result.timeUp}
          title={title}
          actions={
            <>
              <Button className="h-11 rounded-full px-5 font-semibold" onClick={() => setResult(null)}>
                <FontAwesomeIcon icon={faShuffle} /> {L("New exam", "নতুন পরীক্ষা দিন")}
              </Button>
              <Button asChild variant="outline" className="h-11 rounded-full px-5 font-semibold">
                <Link to={`/app/bcs-target/${slug}`}>
                  <FontAwesomeIcon icon={faBookOpen} /> {L("Back to the topics", "টপিকগুলোতে ফিরে যান")}
                </Link>
              </Button>
            </>
          }
        />
      )}

      {!run && !result && (
        <div className="card relative isolate space-y-5 overflow-hidden border-indigo-400/60 p-4 md:p-6">
          <span aria-hidden className="pointer-events-none absolute inset-0 -z-10 bg-gradient-to-br from-indigo-100/70 via-transparent to-violet-100/60 dark:from-indigo-500/10 dark:to-violet-500/10" />
          <div className="flex items-center gap-3.5">
            <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-indigo-400 to-violet-500 text-xl text-white shadow-lg shadow-indigo-500/30">
              <FontAwesomeIcon icon={faCrown} />
            </span>
            <div>
              <p className="bn font-bold">{name}</p>
              <p className="text-sm text-muted-foreground">{L("Real previous BCS questions from every topic", "সব টপিক থেকে বিগত বিসিএসের আসল প্রশ্ন")}</p>
            </div>
          </div>

          {saved && (
            <div className="rounded-xl border border-indigo-400/60 bg-indigo-50/80 p-4 dark:bg-indigo-500/10">
              <p className="font-semibold">{L("You have an unfinished exam", "আপনার একটি অসমাপ্ত পরীক্ষা আছে")}</p>
              <p className="mt-0.5 text-sm text-muted-foreground">
                {L(
                  `Answered ${Object.keys(saved.answers ?? {}).length} of ${saved.list.length} · time left ${clock(Math.max(0, Math.round((saved.endsAt - Date.now()) / 1000)), num)}`,
                  `${num(saved.list.length)}টির মধ্যে ${num(Object.keys(saved.answers ?? {}).length)}টির উত্তর দিয়েছেন · বাকি সময় ${clock(Math.max(0, Math.round((saved.endsAt - Date.now()) / 1000)), num)}`
                )}
              </p>
              <div className="mt-3 flex flex-wrap gap-2">
                <Button className="rounded-full" onClick={() => setRun(saved)}>
                  <FontAwesomeIcon icon={faPlay} /> {L("Continue", "চালিয়ে যান")}
                </Button>
                <Button
                  variant="outline"
                  className="rounded-full"
                  onClick={() => {
                    clearProgress(key)
                    setSaved(null)
                  }}
                >
                  {L("Discard it", "বাতিল করুন")}
                </Button>
              </div>
            </div>
          )}

          <div>
            <p className="mb-2 text-sm font-bold">{L("How many questions?", "কয়টি প্রশ্ন?")}</p>
            <div className="flex flex-wrap gap-2">
              {COUNTS.map((n) => (
                <button
                  key={n}
                  type="button"
                  aria-pressed={count === n}
                  onClick={() => setCount(n)}
                  className={cn(
                    "inline-flex min-h-10 items-center gap-1.5 rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors",
                    count === n ? "border-indigo-500 bg-gradient-to-r from-indigo-500 to-violet-500 text-white" : "bg-card hover:border-indigo-400"
                  )}
                >
                  {L(`${n} questions`, `${num(n)}টি প্রশ্ন`)}
                  {n === 30 && <span className={cn("text-xs", count === n ? "text-white/85" : "text-muted-foreground")}>{L("(BCS-like)", "(বিসিএসের মতো)")}</span>}
                </button>
              ))}
            </div>
          </div>

          <ul className="grid gap-2 text-sm sm:grid-cols-3">
            <li className="flex items-start gap-2 rounded-xl border bg-card/70 p-3">
              <FontAwesomeIcon icon={faClock} className="mt-0.5 text-indigo-600" />
              <span>{L(`${count} minutes (1 minute per question)`, `${num(count)} মিনিট (প্রতি প্রশ্নে ১ মিনিট)`)}</span>
            </li>
            <li className="flex items-start gap-2 rounded-xl border bg-card/70 p-3">
              <FontAwesomeIcon icon={faMinus} className="mt-0.5 text-rose-500" />
              <span>{L(`Negative marking: −${NEGATIVE} for each wrong answer`, `নেগেটিভ মার্কিং: প্রতিটি ভুল উত্তরে ${num(String(NEGATIVE))} নম্বর কাটা যাবে`)}</span>
            </li>
            <li className="flex items-start gap-2 rounded-xl border bg-card/70 p-3">
              <FontAwesomeIcon icon={faChartPie} className="mt-0.5 text-primary" />
              <span>{L("Each topic's share follows the 52nd BCS forecast", "৫২তম বিসিএসের সম্ভাব্য গুরুত্ব অনুযায়ী প্রতিটি টপিকের প্রশ্ন")}</span>
            </li>
          </ul>

          {error && (
            <p className="rounded-xl border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">
              <FontAwesomeIcon icon={faRotateRight} /> {error}
            </p>
          )}

          <Button className="h-12 w-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 text-base font-semibold text-white hover:opacity-90" disabled={loading} onClick={start}>
            <FontAwesomeIcon icon={loading ? faSpinner : faPlay} spin={loading} /> {L("Start the exam", "পরীক্ষা শুরু করুন")}
          </Button>
          <p className="text-xs text-muted-foreground">
            {L(
              "Answers can be changed until you submit. If you leave the page, the exam stays saved and the clock keeps running.",
              "জমা দেওয়ার আগ পর্যন্ত উত্তর বদলানো যাবে। পেজ ছেড়ে গেলেও পরীক্ষা সংরক্ষিত থাকবে, তবে সময় চলতে থাকবে।"
            )}
          </p>
        </div>
      )}
    </div>
  )
}
