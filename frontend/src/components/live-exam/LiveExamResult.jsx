import { memo, useCallback, useEffect, useMemo, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faCircleCheck, faCircleXmark, faCrown, faHourglassHalf, faLock, faMedal, faShareNodes, faTrophy, faCircleMinus, faBookOpen } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import LaunchNote from "@/components/LaunchNote"
import { useApp } from "@/lib/app-context"
import { liveExamsApi } from "@/lib/api"
import { useProPrice } from "@/lib/pro-price"
import { trackPro } from "@/lib/pro-track"
import { answerOf, bnOrdinal, buildSections, clockText, dhakaTime, enOrdinal, negativeOf, optionLabels, sectionScores } from "@/lib/live-exam"
import { cn } from "@/lib/utils"

const pick = (...vals) => vals.find((v) => v != null)

/** The rank answer in one shape, whichever names the server used. */
function normaliseRank(res) {
  if (!res) return null
  const my = res.my_submission || res.my || null
  const top = res.top10 || res.top || (Array.isArray(res.leaderboard) ? res.leaderboard.slice(0, 10) : [])
  return {
    published: pick(res.results_published, res.published, my?.rank != null),
    rank: pick(res.my_rank, res.rank, my?.rank),
    total: pick(res.total, res.total_participants, res.participants, res.live_exam?.submissions_count),
    top: Array.isArray(top) ? top.slice(0, 10) : [],
    sections: pick(my?.section_scores, res.my_sections, res.section_scores),
    solutions: pick(res.review, res.solutions),
    reviewLocked: res.review_locked === true,
    isPro: res.is_pro,
    my,
  }
}

/** One solved question: the right option in emerald, the student's wrong pick in rose, then the explanation. */
const SolutionCard = memo(function SolutionCard({ item, sectionSlug, mine }) {
  const { L, num } = useApp()
  const labels = optionLabels(sectionSlug)
  const right = answerOf(item.q)
  const status = mine == null ? "skip" : mine === right ? "right" : "wrong"
  return (
    <article className="rounded-2xl border bg-card p-4">
      <div className="flex items-start gap-3">
        <span className={cn("grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold", status === "right" ? "bg-emerald-600 text-white" : status === "wrong" ? "bg-rose-600 text-white" : "bg-muted text-muted-foreground")}>{num(item.no)}</span>
        <p className="bn min-w-0 flex-1 pt-1 leading-relaxed font-medium whitespace-pre-line">{item.q.body}</p>
      </div>
      <div className="mt-3 grid gap-1.5">
        {(item.q.options || []).map((opt, idx) => {
          const isRight = idx === right
          const isMine = idx === mine
          return (
            <div key={idx} className={cn("flex items-center gap-3 rounded-xl border px-3 py-2 text-sm", isRight ? "border-emerald-500/60 bg-emerald-500/10 font-semibold" : isMine ? "border-rose-500/50 bg-rose-500/10" : "")}>
              <span className={cn("grid size-6 shrink-0 place-items-center rounded-full border-2 text-xs font-bold", isRight ? "border-emerald-600 bg-emerald-600 text-white" : isMine ? "border-rose-600 bg-rose-600 text-white" : "border-muted-foreground/30 text-muted-foreground")}>{labels[idx] || idx + 1}</span>
              <span className="bn min-w-0 flex-1">{opt}</span>
              {isRight && <FontAwesomeIcon icon={faCircleCheck} className="text-emerald-600" />}
              {isMine && !isRight && <FontAwesomeIcon icon={faCircleXmark} className="text-rose-600" />}
            </div>
          )
        })}
      </div>
      {status === "skip" && <p className="mt-2 text-xs font-medium text-muted-foreground">{L("You skipped this one.", "আপনি এই প্রশ্নটি বাদ দিয়েছেন।")}</p>}
      {item.q.explanation && (
        <p className="bn mt-3 rounded-xl bg-indigo-500/5 px-3 py-2.5 text-sm leading-relaxed text-foreground/85">
          <span className="font-bold text-indigo-700 dark:text-indigo-300">{L("Explanation: ", "ব্যাখ্যা: ")}</span>
          {item.q.explanation}
        </p>
      )}
    </article>
  )
})

/** A small Pro card under the free solutions. */
function ProSolutionsCard({ slug }) {
  const { L, num } = useApp()
  const plan = useProPrice()
  return (
    <div className="rounded-2xl border border-violet-500/30 bg-gradient-to-br from-indigo-600 to-violet-600 p-5 text-white shadow-md">
      <p className="flex items-center gap-2 text-base font-extrabold">
        <FontAwesomeIcon icon={faLock} /> {L("Full solutions and analysis with Pro", "সব বিভাগের সমাধান ও পূর্ণ বিশ্লেষণ Pro-তে")}
      </p>
      <p className="mt-1.5 text-sm text-white/85">
        {L("All 150 answers with explanations, your weak topics, and every weekly live test's solutions.", "১৫০টি প্রশ্নের উত্তর ও ব্যাখ্যা, আপনার দুর্বল টপিক, আর প্রতি সপ্তাহের লাইভ টেস্টের সমাধান।")}
      </p>
      <div className="mt-4 flex flex-wrap items-center gap-3">
        <Button asChild className="h-11 rounded-full bg-white px-5 font-bold text-indigo-700 hover:bg-white/90">
          <Link to="/app/pro" onClick={() => trackPro("live_solutions_click", { exam: slug })}>
            {L(`Get Pro ৳${plan.price}`, `Pro নিন ৳${num(plan.price)}`)}
          </Link>
        </Button>
        <LaunchNote plan={plan} onDark className="text-xs" />
      </div>
    </div>
  )
}

/**
 * After the exam is submitted: score with negative marking, section cards, a countdown to the results, then the
 * merit position, top 10, share, and the solutions (after the exam ends; the first section free, the rest Pro).
 */
export default function LiveExamResult({ exam, slug, token, offset, result, paper }) {
  const { L, num, isGuest, isPro } = useApp()
  const [now, setNow] = useState(() => Date.now() + offset)
  const [rank, setRank] = useState(null)
  const [solSec, setSolSec] = useState(0)

  useEffect(() => {
    const id = setInterval(() => setNow(Date.now() + offset), 1000)
    return () => clearInterval(id)
  }, [offset])

  const endsAt = Date.parse(exam.ends_at)
  const resultsAt = Date.parse(exam.results_at || exam.ends_at)
  const ended = now >= endsAt
  const published = now >= resultsAt
  const neg = negativeOf(exam)
  const sub = result?.submission || exam.my_submission || {}
  const answers = useMemo(() => result?.answers || {}, [result])
  const questionCount = exam.question_count || exam.model_test?.total_questions || 150

  // Rank, top 10 and solutions: from /rank when signed in, else from the page itself (rank only).
  const loadRank = useCallback(async () => {
    try {
      const res = isGuest ? await liveExamsApi.show(slug, token) : await liveExamsApi.rank(slug)
      setRank(normaliseRank(isGuest ? { ...res, my_submission: res.live_exam?.my_submission, total: res.live_exam?.submissions_count } : res))
    } catch {
      // Tried again by the refresh below.
    }
  }, [isGuest, slug, token])

  useEffect(() => {
    if (ended) loadRank()
  }, [ended, published, loadRank])
  // While the rank is not out yet after the publish time (ranks still being worked out), look again every 20 s.
  useEffect(() => {
    if (!published || rank?.rank != null) return
    const id = setInterval(loadRank, 20000)
    return () => clearInterval(id)
  }, [published, rank?.rank, loadRank])

  const solutionsSource = rank?.solutions || result?.solutions
  const sections = useMemo(() => {
    // Solutions from the server carry the answers; otherwise the paper kept on this device (no answers).
    const qs = Array.isArray(solutionsSource) && solutionsSource.length ? solutionsSource : paper?.questions || []
    return buildSections(qs, paper?.sections || exam.sections)
  }, [solutionsSource, paper, exam.sections])
  const scores = sectionScores(rank?.sections || result?.submission?.section_scores || result?.section_scores, sections, answers, neg)
  // The server sends the review (answers, explanations) only to Pro students after the exam ends.
  const hasSolutions = ended && sections.some((s) => s.items.some((it) => answerOf(it.q) != null))
  const reviewLocked = ended && !hasSolutions && rank !== null && (rank?.reviewLocked || isGuest || !(rank?.isPro ?? isPro))
  const myAnswers = useMemo(() => {
    const map = { ...answers }
    for (const q of Array.isArray(solutionsSource) ? solutionsSource : []) if (q?.my_answer != null && map[String(q.id)] == null) map[String(q.id)] = Number(q.my_answer)
    return map
  }, [answers, solutionsSource])

  useEffect(() => {
    if (hasSolutions || reviewLocked) trackPro("live_solutions_view", { exam: slug, locked: reviewLocked ? "yes" : "no" }, { once: true })
  }, [hasSolutions, reviewLocked, slug])

  const score = Number(sub.score ?? 0)
  const correct = Number(sub.correct ?? 0)
  const wrong = Number(sub.wrong ?? 0)
  const skipped = Number(sub.unanswered ?? Math.max(0, questionCount - correct - wrong))
  const myRank = rank?.rank ?? (published ? exam.my_submission?.rank : null)
  const total = rank?.total ?? exam.submissions_count
  const resultsTime = dhakaTime(exam.results_at || exam.ends_at)

  const share = async () => {
    const url = `https://bd3schools.com/live-exams`
    const text = myRank
      ? L(`I ranked ${enOrdinal(myRank)} in the bd3schools weekly live model test · bd3schools.com/live-exams`, `আমি bd3schools সাপ্তাহিক লাইভ মডেল টেস্টে ${bnOrdinal(myRank, num)} হয়েছি · bd3schools.com/live-exams`)
      : L(`I took the bd3schools weekly live model test (52nd BCS). Join next Friday 8 pm · bd3schools.com/live-exams`, `আমি bd3schools সাপ্তাহিক লাইভ মডেল টেস্ট (৫২তম বিসিএস) দিয়েছি। পরের শুক্রবার রাত ৮টায় আপনিও যোগ দিন · bd3schools.com/live-exams`)
    try {
      if (navigator.share) {
        await navigator.share({ title: "bd3schools", text, url })
        return
      }
    } catch (e) {
      if (e?.name === "AbortError") return
    }
    try {
      await navigator.clipboard.writeText(text)
      toast.success(L("Copied. Paste it on Facebook!", "কপি হয়েছে। ফেসবুকে পেস্ট করুন!"))
    } catch {
      toast.error(L("Could not copy.", "কপি করা যায়নি।"))
    }
  }

  const solSection = sections[solSec] || sections[0]

  return (
    <div className="space-y-4">
      {/* Score */}
      <section className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-700 via-indigo-600 to-violet-600 p-5 text-white shadow-lg">
        <div className="pointer-events-none absolute -top-16 -right-12 size-48 rounded-full bg-white/10" />
        <p className="relative flex items-center gap-1.5 text-sm font-semibold text-white/85">
          <FontAwesomeIcon icon={faCircleCheck} className="text-emerald-300" /> {L("Answer sheet submitted", "উত্তরপত্র জমা হয়েছে")}
        </p>
        <div className="relative mt-3 flex items-end gap-2">
          <p className="text-5xl leading-none font-extrabold tabular-nums">{num(score)}</p>
          <p className="pb-1 text-lg font-semibold text-white/75">/ {num(questionCount)}</p>
        </div>
        <div className="relative mt-4 grid grid-cols-3 gap-2 text-center">
          {[
            [faCircleCheck, correct, L("Correct", "সঠিক"), "text-emerald-300"],
            [faCircleXmark, wrong, L("Wrong", "ভুল"), "text-rose-300"],
            [faCircleMinus, skipped, L("Skipped", "বাদ"), "text-white/70"],
          ].map(([icon, value, label, tone]) => (
            <div key={label} className="rounded-2xl bg-white/12 py-2.5 backdrop-blur">
              <p className="text-xl leading-tight font-extrabold tabular-nums">
                <FontAwesomeIcon icon={icon} className={cn("mr-1 text-sm", tone)} />
                {num(value)}
              </p>
              <p className="text-[0.7rem] text-white/75">{label}</p>
            </div>
          ))}
        </div>
        {neg > 0 && wrong > 0 && (
          <p className="relative mt-3 text-xs text-white/80">
            {L(`Negative marking: −${neg * wrong} for ${wrong} wrong answers (−${neg} each)`, `নেগেটিভ মার্কিং: ${num(wrong)}টি ভুলে −${num(neg * wrong)} (প্রতিটিতে −${num(neg)})`)}
          </p>
        )}
      </section>

      {/* Sections */}
      {scores.length > 1 && (
        <section className="grid grid-cols-2 gap-2 sm:grid-cols-3">
          {scores.map((s) => (
            <div key={s.slug} className="rounded-2xl border bg-card p-3">
              <p className="bn truncate text-sm font-bold">{L(s.en, s.bn)}</p>
              {s.known ? (
                <>
                  <p className="mt-1 text-xl leading-tight font-extrabold text-indigo-700 tabular-nums dark:text-indigo-300">
                    {num(s.score)} <span className="text-xs font-medium text-muted-foreground">/ {num(s.total)}</span>
                  </p>
                  <p className="mt-1 text-[0.7rem] text-muted-foreground">
                    <span className="font-semibold text-emerald-700 dark:text-emerald-300">{L("R", "স")} {num(s.correct)}</span> · <span className="font-semibold text-rose-600">{L("W", "ভু")} {num(s.wrong)}</span> · {L("S", "বাদ")} {num(s.skipped)}
                  </p>
                </>
              ) : (
                <p className="mt-1 text-sm text-muted-foreground">
                  {L("Answered", "উত্তর")} <span className="font-bold text-foreground">{num(s.answered)}</span>/{num(s.total)}
                </p>
              )}
            </div>
          ))}
        </section>
      )}

      {/* Waiting for the results */}
      {!published && (
        <section className="flex items-center gap-4 rounded-2xl border border-indigo-500/25 bg-indigo-500/5 p-4">
          <span className="grid size-12 shrink-0 place-items-center rounded-2xl bg-indigo-600 text-xl text-white">
            <FontAwesomeIcon icon={faHourglassHalf} />
          </span>
          <div className="min-w-0">
            <p className="font-bold">{L(`Results and merit list at ${resultsTime}`, `ফলাফল ও মেধাক্রম প্রকাশ ${/PM/.test(resultsTime) ? "রাত " : "সকাল "}${num(resultsTime.replace(/ ?(AM|PM)/, ""))}-এ`)}</p>
            <p className="mt-0.5 text-sm text-muted-foreground">
              {L("In", "বাকি")} <span className="font-mono font-bold text-indigo-700 tabular-nums dark:text-indigo-300">{num(clockText((resultsAt - now) / 1000))}</span> · {L("this page updates by itself", "পেজটি নিজে থেকেই আপডেট হবে")}
            </p>
          </div>
        </section>
      )}

      {/* Rank */}
      {published && (
        <section className="rounded-2xl border bg-card p-5">
          {myRank ? (
            <div className="text-center">
              <span className="mx-auto grid size-14 place-items-center rounded-full bg-gradient-to-br from-indigo-600 to-violet-600 text-2xl text-white shadow-md">
                <FontAwesomeIcon icon={faTrophy} />
              </span>
              <p className="mt-3 text-sm text-muted-foreground">{L("Your merit position", "আপনার মেধাক্রম")}</p>
              <p className="bn mt-0.5 text-2xl font-extrabold">
                {L(`${enOrdinal(myRank)} of ${Number(total || 0).toLocaleString("en-US")}`, `${num(total || 0)} জনের মধ্যে ${bnOrdinal(myRank, num)}`)}
              </p>
              <div className="mt-4 flex flex-wrap justify-center gap-2">
                <Button onClick={share} className="h-11 rounded-full bg-indigo-600 px-5 font-bold text-white hover:bg-indigo-700">
                  <FontAwesomeIcon icon={faShareNodes} /> {L("Share my rank", "র‍্যাংক শেয়ার করুন")}
                </Button>
                {!isGuest && (
                  <Button asChild variant="outline" className="h-11 rounded-full px-5">
                    <Link to={`/app/live-exams/${slug}/rank`}>{L("Rank card", "র‍্যাংক কার্ড")}</Link>
                  </Button>
                )}
              </div>
            </div>
          ) : (
            <p className="text-center text-sm text-muted-foreground">{rank === null ? L("Loading the merit list…", "মেধাক্রম লোড হচ্ছে…") : L("The merit list is being prepared. It appears here in a moment.", "মেধাক্রম তৈরি হচ্ছে। একটু পরেই এখানে দেখাবে।")}</p>
          )}

          {rank?.top?.length > 0 && (
            <div className="mt-5">
              <p className="mb-2 flex items-center gap-2 text-sm font-bold">
                <FontAwesomeIcon icon={faMedal} className="text-violet-600" /> {L("Top 10", "শীর্ষ ১০")}
              </p>
              <ol className="divide-y overflow-hidden rounded-xl border">
                {rank.top.map((row, i) => {
                  const r = row.rank ?? i + 1
                  const me = row.is_me || (myRank && r === myRank && row.score === score)
                  return (
                    <li key={`${r}-${row.name}`} className={cn("flex items-center gap-3 px-3 py-2.5 text-sm", me && "bg-indigo-500/10 font-semibold")}>
                      <span className={cn("grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold", r === 1 ? "bg-indigo-600 text-white" : r === 2 ? "bg-violet-600 text-white" : r === 3 ? "bg-emerald-600 text-white" : "bg-muted text-muted-foreground")}>
                        {r === 1 ? <FontAwesomeIcon icon={faCrown} /> : num(r)}
                      </span>
                      <span className="bn min-w-0 flex-1 truncate">
                        {row.name} {me && <span className="text-xs text-indigo-600">({L("You", "আপনি")})</span>}
                      </span>
                      <span className="font-bold tabular-nums">{num(row.score)}</span>
                    </li>
                  )
                })}
              </ol>
            </div>
          )}
          {isGuest && (
            <p className="mt-4 text-center text-xs text-muted-foreground">
              <Link to="/login" className="font-semibold text-indigo-600 underline">{L("Log in", "লগইন করুন")}</Link> {L("with the same email to see the top 10 and your rank card.", "একই ইমেইলে, শীর্ষ ১০ ও র‍্যাংক কার্ড দেখতে।")}
            </p>
          )}
        </section>
      )}

      {/* Solutions */}
      {hasSolutions && (
        <section>
          <h2 className="mb-2 flex items-center gap-2 px-1 text-lg font-extrabold">
            <FontAwesomeIcon icon={faBookOpen} className="text-indigo-600" /> {L("Solutions", "সমাধান")}
          </h2>
          {sections.length > 1 && (
            <div className="mb-3 flex gap-1.5 overflow-x-auto pb-1 [scrollbar-width:none] md:flex-wrap">
              {sections.map((s, i) => (
                <button key={s.slug} type="button" onClick={() => setSolSec(i)} className={cn("bn flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-semibold whitespace-nowrap", i === solSec ? "border-indigo-600 bg-indigo-600 text-white" : "bg-background hover:border-indigo-400/60")}>
                  {L(s.en, s.bn)}
                </button>
              ))}
            </div>
          )}
          <div className="space-y-3">
            {solSection.items.map((it) => (
              <SolutionCard key={it.key} item={it} sectionSlug={solSection.slug} mine={myAnswers[it.key]} />
            ))}
          </div>
        </section>
      )}
      {reviewLocked && <ProSolutionsCard slug={slug} />}
    </div>
  )
}
