import { useCallback, useEffect, useMemo, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faCircleInfo, faCrown, faFire, faLayerGroup, faLock, faRotateRight, faRepeat } from "@fortawesome/free-solid-svg-icons"
import { QuestionItem, useQuestionTools } from "@/components/QuestionItem"
import LaunchNote from "@/components/LaunchNote"
import ProTrust from "@/components/ProTrust"
import { api } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { useProPrice } from "@/lib/pro-price"
import { trackPro } from "@/lib/pro-track"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

/** Pro students see a long list: show it in steps so the page stays light on phones. */
const STEP = 20

const isBangla = (text) => /[\u0980-\u09ff]/.test(text)

/** "48th" / "৪৮তম" (the 10th is "১০ম"). */
function examName(n, L, num) {
  const en = n % 10 === 1 && n % 100 !== 11 ? "st" : n % 10 === 2 && n % 100 !== 12 ? "nd" : n % 10 === 3 && n % 100 !== 13 ? "rd" : "th"
  return L(`${n}${en}`, `${num(n)}${n === 10 ? "ম" : "তম"}`)
}

/**
 * "যে প্রশ্ন বারবার আসে": previous BCS preliminary questions asked in two or more exams, by subject.
 * Without Pro the first few of each subject are open and a small card shows how many more Pro holds.
 */
export default function RepeatedQuestions() {
  const { L, num, isPro } = useApp()
  const [data, setData] = useState(null)
  const [error, setError] = useState(null)
  const [active, setActive] = useState(null)
  const [shown, setShown] = useState(STEP)
  const [choices, setChoices] = useState({})
  const [revealed, setRevealed] = useState({})
  const [explained, setExplained] = useState({})
  const tools = useQuestionTools()

  const fetchList = useCallback(
    () =>
      api("/repeated-questions")
        .then((res) => {
          setData(res)
          setActive((slug) => slug || res.subjects?.[0]?.slug || null)
        })
        .catch((e) => setError(e.message || "Something went wrong.")),
    [],
  )

  useEffect(() => {
    fetchList()
  }, [fetchList, isPro])

  const load = () => {
    setError(null)
    fetchList()
  }

  useSeo({
    title: "যে প্রশ্ন বারবার আসে — বিগত বিসিএস প্রিলিমিনারি",
    description: "বিগত বিসিএস প্রিলিমিনারিতে ২ বা তার বেশি বার আসা প্রশ্ন, বিষয় অনুযায়ী, সঠিক উত্তর ও ব্যাখ্যাসহ।",
  })

  const subject = data?.subjects?.find((s) => s.slug === active) || data?.subjects?.[0]
  const top = useMemo(() => Math.max(0, ...(data?.subjects || []).flatMap((s) => s.items.map((i) => i.times))), [data])

  const pick = (slug) => {
    setActive(slug)
    setShown(STEP)
  }

  return (
    <div className="mx-auto w-full max-w-3xl space-y-4 pb-6 md:space-y-5">
      <Hero total={data?.total} subjects={data?.subjects?.length} top={top} locked={data?.locked} free={data?.free_per_subject} />

      {error && (
        <div className="card flex flex-col items-center gap-3 px-5 py-8 text-center">
          <p className="bn text-sm text-muted-foreground">{L("Could not load the questions.", "প্রশ্নগুলো লোড করা যায়নি।")} {error}</p>
          <button onClick={load} className="bn inline-flex h-10 items-center gap-2 rounded-full border border-indigo-500/40 px-5 text-sm font-semibold text-indigo-700 hover:bg-indigo-500/8 dark:text-indigo-300">
            <FontAwesomeIcon icon={faRotateRight} /> {L("Try again", "আবার চেষ্টা করুন")}
          </button>
        </div>
      )}

      {!data && !error && <Skeleton />}

      {data && subject && (
        <>
          <nav aria-label={L("Subjects", "বিষয়")} className="-mx-4 overflow-x-auto px-4 [scrollbar-width:none] md:mx-0 md:px-0 [&::-webkit-scrollbar]:hidden">
            <div className="flex w-max gap-2 pb-1 md:w-auto md:flex-wrap">
              {data.subjects.map((s) => {
                const on = s.slug === subject.slug
                return (
                  <button
                    key={s.slug}
                    type="button"
                    onClick={() => pick(s.slug)}
                    aria-pressed={on}
                    className={cn(
                      "bn inline-flex h-9 items-center gap-1.5 rounded-full border px-3.5 text-sm font-semibold whitespace-nowrap transition-colors",
                      on
                        ? "border-transparent bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-md shadow-indigo-500/25"
                        : "border-border bg-card text-foreground/80 hover:border-indigo-400/50 hover:text-foreground",
                    )}
                  >
                    {s.nameBn}
                    <span className={cn("rounded-full px-1.5 text-[0.7rem] tabular-nums", on ? "bg-white/20" : "bg-muted text-muted-foreground")}>{num(s.count)}</span>
                  </button>
                )
              })}
            </div>
          </nav>

          <section className="card overflow-hidden">
            <header className="flex items-center justify-between gap-3 border-b border-border/70 bg-gradient-to-r from-indigo-500/8 to-violet-500/8 px-4 py-3">
              <h2 className="bn min-w-0 truncate text-base font-bold">{subject.nameBn}</h2>
              <span className="bn shrink-0 text-xs font-semibold text-muted-foreground">{L(`${subject.count} questions`, `${num(subject.count)}টি প্রশ্ন`)}</span>
            </header>
            <div className="px-3 md:px-5">
              {subject.items.slice(0, shown).map((item, i) => {
                const q = {
                  id: item.id,
                  number: i + 1,
                  body: item.question,
                  options: item.options,
                  answer_index: item.answer,
                  explanation: item.explanation,
                  lang: isBangla(item.question + item.options.join("")) ? "bn" : "en",
                }
                const choice = choices[item.id]
                return (
                  <div key={item.id} className="border-b border-dashed border-border/80 pt-3 last:border-b-0 [&>div]:border-b-0 [&>div]:pt-1.5 lg:[&>div]:border-b-0">
                    <RepeatBadge item={item} L={L} num={num} />
                    <QuestionItem
                      q={q}
                      L={L}
                      num={num}
                      paperTag={L("BCS", "বিসিএস")}
                      showAnswer={choice !== undefined || Boolean(revealed[item.id])}
                      selfTest
                      choice={choice}
                      onChoose={(index) => setChoices((c) => ({ ...c, [item.id]: index }))}
                      onReveal={() => setRevealed((r) => ({ ...r, [item.id]: true }))}
                      explanationOpen={Boolean(explained[item.id])}
                      onToggleExplanation={() => setExplained((e) => ({ ...e, [item.id]: !e[item.id] }))}
                      {...tools.toolsFor(q)}
                      onBookmark={undefined}
                    />
                  </div>
                )
              })}
            </div>
            {subject.items.length > shown && (
              <div className="border-t border-border/70 p-3 text-center">
                <button
                  onClick={() => setShown((n) => n + STEP)}
                  className="bn inline-flex h-10 items-center gap-2 rounded-full border border-indigo-500/40 px-5 text-sm font-semibold text-indigo-700 hover:bg-indigo-500/8 dark:text-indigo-300"
                >
                  {L(`Show ${Math.min(STEP, subject.items.length - shown)} more`, `আরও ${num(Math.min(STEP, subject.items.length - shown))}টি দেখুন`)}
                </button>
              </div>
            )}
          </section>

          {subject.locked_count > 0 && <LockedMore subject={subject} />}

          <p className="bn flex items-start gap-2 px-1 text-xs leading-relaxed text-muted-foreground">
            <FontAwesomeIcon icon={faCircleInfo} className="mt-0.5 shrink-0" />
            {L(
              "These questions were asked in two or more previous BCS preliminary exams. There is no guarantee that the same question will come again, but these are the ones that returned most often.",
              "এই প্রশ্নগুলো বিগত বিসিএস প্রিলিমিনারির ২ বা তার বেশি পরীক্ষায় এসেছে। একই প্রশ্ন আবার আসবেই, এমন নিশ্চয়তা নেই; তবে এগুলোই সবচেয়ে বেশি ফিরে এসেছে।",
            )}
          </p>
        </>
      )}
      {tools.aiSheet}
    </div>
  )
}

function Hero({ total, subjects, top, locked, free }) {
  const { L, num } = useApp()
  return (
    <section className="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-600 to-violet-600 p-5 text-white shadow-lg shadow-indigo-500/25 md:p-7">
      <span aria-hidden className="pointer-events-none absolute -top-16 -right-12 -z-10 size-48 rounded-full bg-white/15 blur-2xl" />
      <span aria-hidden className="pointer-events-none absolute -bottom-20 -left-10 -z-10 size-48 rounded-full bg-violet-300/25 blur-3xl" />
      <span className="bn inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-[0.72rem] font-semibold">
        <FontAwesomeIcon icon={faRepeat} /> {L("Previous BCS preliminary", "বিগত বিসিএস প্রিলিমিনারি")}
      </span>
      <h1 className="bn mt-3 text-[1.6rem] leading-tight font-extrabold md:text-[2rem]">{L("Questions that come again and again", "যে প্রশ্ন বারবার আসে")}</h1>
      <p className="bn mt-1.5 text-sm leading-relaxed text-white/85 md:text-base">
        {total
          ? L(`${total} questions asked 2 or more times in previous BCS exams, by subject, with answers.`, `বিগত বিসিএসে ২ বা তার বেশি বার আসা ${num(total)}টি প্রশ্ন, বিষয় অনুযায়ী, উত্তরসহ।`)
          : L("Questions asked 2 or more times in previous BCS exams, by subject.", "বিগত বিসিএসে ২ বা তার বেশি বার আসা প্রশ্ন, বিষয় অনুযায়ী।")}
      </p>
      <div className="mt-4 grid grid-cols-3 gap-2">
        <Stat icon={faRepeat} value={total ? num(total) : "…"} label={L("questions", "প্রশ্ন")} />
        <Stat icon={faLayerGroup} value={subjects ? num(subjects) : "…"} label={L("subjects", "বিষয়")} />
        <Stat icon={faFire} value={top ? L(`${top}×`, `${num(top)} বার`) : "…"} label={L("most asked", "সর্বোচ্চ")} />
      </div>
      {locked && free > 0 && (
        <p className="bn mt-3 flex items-center gap-1.5 text-xs font-medium text-white/85">
          <FontAwesomeIcon icon={faCrown} className="text-yellow-200" />
          {L(`First ${free} of every subject free · all with Pro`, `প্রতিটি বিষয়ের প্রথম ${num(free)}টি ফ্রি · সবগুলো Pro-তে`)}
        </p>
      )}
    </section>
  )
}

function Stat({ icon, value, label }) {
  return (
    <div className="min-w-0 rounded-2xl bg-white/12 px-2 py-2.5 text-center ring-1 ring-white/15">
      <p className="bn truncate text-lg leading-tight font-extrabold tabular-nums">
        <FontAwesomeIcon icon={icon} className="mr-1 text-[0.75rem] opacity-80" />
        {value}
      </p>
      <p className="bn mt-0.5 truncate text-[0.7rem] text-white/75">{label}</p>
    </div>
  )
}

/** "৪ বার · ৪৮, ৪৫, ৩৯, ২৯তম বিসিএস" */
function RepeatBadge({ item, L, num }) {
  const hot = item.times >= 3
  const earlier = item.exams.slice(0, -1).map((n) => num(n))
  const last = examName(item.exams[item.exams.length - 1], L, num)
  const names = `${[...earlier, last].join(", ")} ${L("BCS", "বিসিএস")}`
  return (
    <p className="bn flex flex-wrap items-center gap-1.5 pl-10 text-[0.7rem]">
      <span
        className={cn(
          "inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-bold",
          hot ? "bg-gradient-to-r from-indigo-600 to-violet-600 text-white" : "bg-violet-500/12 text-violet-700 dark:text-violet-300",
        )}
      >
        <FontAwesomeIcon icon={hot ? faFire : faRepeat} className="text-[0.6rem]" />
        {L(`${item.times} times`, `${num(item.times)} বার`)}
      </span>
      <span className="min-w-0 font-medium text-muted-foreground">{names}</span>
    </p>
  )
}

/** After the free questions of a subject: how many more Pro holds, the price and the button. */
function LockedMore({ subject }) {
  const { L, num } = useApp()
  const plan = useProPrice()

  useEffect(() => {
    trackPro("repeated_view", { subject: subject.slug }, { once: true })
  }, [subject.slug])

  return (
    <section className="card relative isolate overflow-hidden border-indigo-500/30 p-4 md:p-5">
      <span aria-hidden className="pointer-events-none absolute -top-16 -right-14 -z-10 size-52 rounded-full bg-violet-500/15 blur-3xl" />
      <div aria-hidden className="mb-3 space-y-2 select-none">
        {[92, 78, 85].map((w) => (
          <div key={w} className="flex items-center gap-2 rounded-xl bg-muted/60 px-3 py-2.5">
            <FontAwesomeIcon icon={faLock} className="text-xs text-indigo-500" />
            <span className="h-2.5 rounded-full bg-foreground/10 blur-[1px]" style={{ width: `${w}%` }} />
          </div>
        ))}
      </div>
      <h2 className="bn text-lg font-extrabold">
        {L(`${subject.locked_count} more questions in Pro`, `আরও ${num(subject.locked_count)}টি প্রশ্ন Pro-তে`)}
      </h2>
      <p className="bn mt-1 text-sm text-muted-foreground">
        {L(
          `Every repeated question of ${subject.nameBn} and the other subjects, with answers and explanations, plus the full 52nd BCS Target.`,
          `${subject.nameBn} ও অন্য সব বিষয়ের বারবার আসা সব প্রশ্ন, উত্তর ও ব্যাখ্যাসহ; সাথে পুরো ৫২তম বিসিএস টার্গেট।`,
        )}
      </p>
      <div className="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p className="text-2xl font-extrabold text-indigo-700 dark:text-indigo-300">৳{num(plan.price)}</p>
          <LaunchNote plan={plan} />
          <ProTrust className="mt-1" />
        </div>
        <Link
          to="/app/pro"
          onClick={() => trackPro("repeated_click", { subject: subject.slug })}
          className="bn inline-flex h-12 items-center justify-center gap-2 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-6 font-bold text-white shadow-lg shadow-indigo-500/30 hover:from-indigo-600 hover:to-violet-600"
        >
          <FontAwesomeIcon icon={faCrown} /> {L("Open all with Pro", "Pro নিয়ে সব খুলুন")} <FontAwesomeIcon icon={faArrowRight} />
        </Link>
      </div>
    </section>
  )
}

function Skeleton() {
  return (
    <div className="space-y-4" role="status" aria-busy="true" aria-label="Loading">
      <div className="flex gap-2 overflow-hidden">
        {[96, 120, 88, 110].map((w) => (
          <div key={w} className="h-9 shrink-0 animate-pulse rounded-full bg-muted" style={{ width: w }} />
        ))}
      </div>
      <div className="card space-y-5 p-4">
        {[0, 1, 2].map((i) => (
          <div key={i} className="space-y-2">
            <div className="h-3 w-32 animate-pulse rounded-full bg-muted" />
            <div className="h-4 w-11/12 animate-pulse rounded bg-muted/80" />
            <div className="grid grid-cols-2 gap-2">
              {[0, 1, 2, 3].map((j) => (
                <div key={j} className="h-7 animate-pulse rounded-lg bg-muted/60" />
              ))}
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}
