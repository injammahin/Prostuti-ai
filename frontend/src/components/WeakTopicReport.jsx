import { useEffect, useMemo, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faChartLine, faChevronRight, faCrown, faLock } from "@fortawesome/free-solid-svg-icons"
import { useApp } from "@/lib/app-context"
import { useProPrice } from "@/lib/pro-price"
import { trackPro } from "@/lib/pro-track"
import { cn } from "@/lib/utils"
import { WEAK_MIN_ANSWERS, hasTargetTopics, readWeakTopics, recordAnswers, tallyPaper, weakest } from "@/lib/weak-topics"

export const WEAK_REPORT_ID = "weak-topics"

const barTone = (pct) => (pct < 40 ? "bg-rose-500" : pct < 70 ? "bg-violet-500" : "bg-emerald-500")
const pctTone = (pct) => (pct < 40 ? "text-rose-600 dark:text-rose-400" : pct < 70 ? "text-violet-600 dark:text-violet-300" : "text-emerald-600 dark:text-emerald-400")

/**
 * After 10+ self-test answers on a free past paper: the student's score and their 3 weakest BCS Target topics, each
 * linking to the topic. For non-Pro students, the one line on why Target helps and the Pro button.
 * It also saves the answers by topic, so the report (and the Target hub) can use every paper they solved.
 */
export default function WeakTopicReport({ questions, choices, paperNumber }) {
  const { L, num, isPro } = useApp()
  const plan = useProPrice()
  const [scope, setScope] = useState("paper")
  // Saving is idempotent (each question id counts once), so it is safe to do while deriving the cumulative tallies.
  const stored = useMemo(() => {
    recordAnswers(questions, choices)
    return readWeakTopics()
  }, [questions, choices])

  const paper = useMemo(() => tallyPaper(questions, choices), [questions, choices])
  const attempted = questions.filter((q) => choices[q.id] !== undefined).length
  const correct = questions.filter((q) => choices[q.id] !== undefined && choices[q.id] === q.answer_index).length
  const show = attempted >= WEAK_MIN_ANSWERS && hasTargetTopics(questions)
  const hasMore = stored.answered > paper.answered
  const current = scope === "all" && hasMore ? stored : paper
  const rows = weakest(current.topics)

  useEffect(() => {
    if (show) trackPro("weak_report_view", { paper: paperNumber }, { once: true })
  }, [show, paperNumber])

  if (!show) return null
  const score = Math.round((correct / attempted) * 100)

  return (
    <section id={WEAK_REPORT_ID} className="no-print card relative isolate scroll-mt-24 overflow-hidden border-indigo-500/30 p-4 md:p-6">
      <span aria-hidden className="pointer-events-none absolute -top-20 -right-16 -z-10 size-56 rounded-full bg-violet-500/15 blur-3xl" />
      <div className="flex items-center gap-3">
        <span className="grid size-11 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 text-white shadow-md shadow-indigo-500/30">
          <FontAwesomeIcon icon={faChartLine} />
        </span>
        <div className="min-w-0 flex-1">
          <h2 className="bn text-base font-extrabold md:text-lg">{L("Your weak topics", "আপনার দুর্বল টপিক")}</h2>
          <p className="bn text-xs text-muted-foreground">{L("From the answers you gave", "আপনার দেওয়া উত্তরের ভিত্তিতে")}</p>
        </div>
        <div className="shrink-0 text-right">
          <p className={cn("text-xl leading-none font-extrabold", pctTone(score))}>{num(score)}%</p>
          <p className="bn mt-1 text-[0.7rem] text-muted-foreground">{L(`${num(correct)}/${num(attempted)} correct`, `${num(attempted)}টিতে ${num(correct)}টি সঠিক`)}</p>
        </div>
      </div>

      {hasMore && (
        <div className="mt-3 inline-flex rounded-full bg-muted p-0.5 text-xs font-semibold">
          {[
            ["paper", L("This paper", "এই প্রশ্নপত্র")],
            ["all", L("All papers", "সব প্রশ্নপত্র মিলিয়ে")],
          ].map(([id, label]) => (
            <button
              key={id}
              onClick={() => setScope(id)}
              className={cn("bn h-9 rounded-full px-3.5 transition-colors", scope === id ? "bg-card text-foreground shadow-sm" : "text-muted-foreground hover:text-foreground")}
            >
              {label}
            </button>
          ))}
        </div>
      )}

      {rows.length > 0 ? (
        <WeakTopicRows rows={rows} source="paper" className="mt-3" />
      ) : (
        <p className="bn mt-3 rounded-xl bg-muted/60 px-3 py-2.5 text-sm text-muted-foreground">
          {L("No weak topic yet. Answer a few more questions for a topic-by-topic picture.", "এখনো কোনো দুর্বল টপিক পাওয়া যায়নি। টপিকভিত্তিক বিশ্লেষণের জন্য আরও কিছু প্রশ্নের উত্তর দিন।")}
        </p>
      )}

      {!isPro && rows.length > 0 && (
        <div className="mt-4 rounded-2xl bg-gradient-to-br from-indigo-500/10 to-violet-500/10 p-3.5">
          <p className="bn text-sm font-medium">
            {L(
              "Full notes, past questions and practice for these topics are in the 52nd BCS Target.",
              "এই টপিকগুলোর পূর্ণ নোট, বিগত প্রশ্ন ও অনুশীলনী আছে ৫২তম বিসিএস টার্গেটে।",
            )}
          </p>
          <Link
            to="/app/pro"
            onClick={() => trackPro("weak_report_click", { to: "pro", paper: paperNumber })}
            className="mt-3 flex h-11 w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-5 text-sm font-bold text-white shadow-lg shadow-indigo-500/30 hover:from-indigo-600 hover:to-violet-600 sm:w-auto sm:inline-flex"
          >
            <FontAwesomeIcon icon={faCrown} /> {L(`Get Pro · ৳${plan.price}`, `Pro নিন · ৳${num(plan.price)}`)} <FontAwesomeIcon icon={faArrowRight} />
          </Link>
        </div>
      )}
    </section>
  )
}

/** The weak topics as rows with a thin bar, each a link to its BCS Target topic. Shared with the Target hub. */
export function WeakTopicRows({ rows, source, className }) {
  const { L, num, isPro } = useApp()

  return (
    <ul className={cn("space-y-2", className)}>
      {rows.map((row) => (
        <li key={row.key}>
          <Link
            to={`/app/bcs-target/${row.subject.slug}/${row.topic.id}`}
            onClick={() => trackPro("weak_report_click", { topic: row.key, from: source })}
            className="group block rounded-xl border bg-card/70 px-3 py-2.5 transition-colors hover:border-indigo-500/40 hover:bg-indigo-500/5"
          >
            <div className="flex items-center gap-2.5">
              <span className="grid size-8 shrink-0 place-items-center rounded-lg bg-indigo-500/10 text-xs text-indigo-600 dark:text-indigo-300">
                <FontAwesomeIcon icon={row.topic.icon} />
              </span>
              <div className="min-w-0 flex-1">
                <p className="bn flex items-center gap-1.5 text-sm font-semibold">
                  <span className="truncate">{L(row.topic.name, row.topic.nameBn)}</span>
                  {!isPro &&
                    (row.free ? (
                      <span className="shrink-0 rounded-full bg-emerald-500/15 px-1.5 py-px text-[0.62rem] font-bold text-emerald-700 dark:text-emerald-300">{L("Free", "ফ্রি")}</span>
                    ) : (
                      <FontAwesomeIcon icon={faLock} className="shrink-0 text-[0.6rem] text-indigo-500" />
                    ))}
                </p>
                <p className="bn truncate text-[0.7rem] text-muted-foreground">{L(row.subject.name, row.subject.nameBn)}</p>
              </div>
              <div className="shrink-0 text-right">
                <p className={cn("bn text-xs font-bold", pctTone(row.pct))}>{L(`${row.pct}% correct`, `${num(row.pct)}% সঠিক`)}</p>
                <p className="text-[0.68rem] text-muted-foreground">({num(row.c)}/{num(row.t)})</p>
              </div>
              {!isPro && <FontAwesomeIcon icon={faChevronRight} className="shrink-0 text-[0.65rem] text-muted-foreground transition-transform group-hover:translate-x-0.5" />}
            </div>
            <div className="mt-2 h-1 overflow-hidden rounded-full bg-muted">
              <div className={cn("h-full rounded-full", barTone(row.pct))} style={{ width: `${Math.max(row.pct, 4)}%` }} />
            </div>
            {isPro && <p className="bn mt-1.5 text-right text-xs font-semibold text-indigo-600 dark:text-indigo-300">{L("Read the topic →", "টপিকটি পড়ুন →")}</p>}
          </Link>
        </li>
      ))}
    </ul>
  )
}

/** On the BCS Target hub: the weak topics from every past paper the student solved, once there are 10+ answers. */
export function WeakTopicHubCard() {
  const { L, num } = useApp()
  const [stored] = useState(readWeakTopics)
  const rows = stored.answered >= WEAK_MIN_ANSWERS ? weakest(stored.topics) : []

  useEffect(() => {
    if (rows.length) trackPro("weak_report_view", { from: "hub" }, { once: true })
  }, [rows.length])

  if (!rows.length) return null

  return (
    <section className="card relative isolate overflow-hidden border-indigo-500/30 p-4 md:p-5">
      <span aria-hidden className="pointer-events-none absolute -top-16 -right-12 -z-10 size-44 rounded-full bg-violet-500/15 blur-3xl" />
      <div className="flex items-center gap-2.5">
        <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-500 text-sm text-white">
          <FontAwesomeIcon icon={faChartLine} />
        </span>
        <div className="min-w-0">
          <h2 className="bn text-[0.95rem] font-bold">{L("Your weak topics", "আপনার দুর্বল টপিক")}</h2>
          <p className="bn text-xs text-muted-foreground">
            {L(`From ${stored.answered} past-paper answers`, `বিগত প্রশ্নের ${num(stored.answered)}টি উত্তরের ভিত্তিতে`)}
          </p>
        </div>
      </div>
      <WeakTopicRows rows={rows} source="hub" className="mt-3" />
    </section>
  )
}
