import { useCallback, useEffect, useState } from "react"
import { Link, useSearchParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faMagnifyingGlass,
  faFire,
  faEye,
  faEyeSlash,
  faListUl,
  faWandMagicSparkles,
  faBookmark,
  faCopy,
  faCheck,
  faLightbulb,
  faChevronDown,
  faHourglassHalf,
  faRotateRight,
  faBullhorn,
  faArrowRight,
} from "@fortawesome/free-solid-svg-icons"
import { faBookmark as faBookmarkOutline } from "@fortawesome/free-regular-svg-icons"
import { Button } from "@/components/ui/button"
import { PageHeader } from "@/components/shared"
import AskAiSheet from "@/components/AskAiSheet"
import GuestSaveBanner from "@/components/GuestSaveBanner"
import { useApp } from "@/lib/app-context"
import { questionSearchApi } from "@/lib/api"
import { cn } from "@/lib/utils"
import { useSeo } from "@/lib/seo"
import { useSearchLog } from "@/lib/use-search-log"

const LETTERS = ["ক", "খ", "গ", "ঘ", "ঙ"]
const QUICK_QUERIES = ["সুরবালা", "Article 70", "Binary", "বাগধারা", "সন্ধি", "Liberation War"]

/**
 * Global Central Job Solution Search across all 13,900+ questions
 * (BCS, Bank, NTRCA, Primary, NSI, Petrobangla) with "Repeated X times" badges.
 */
export default function QuestionSearch({ publicView = false }) {
  const { L, num, isGuest, requireAccount } = useApp()
  const [params, setParams] = useSearchParams()

  const initialQ = params.get("q") || ""
  const initialExam = params.get("exam") || "all"

  const [input, setInput] = useState(initialQ)
  const [query, setQuery] = useState(initialQ)
  const [exam, setExam] = useState(initialExam)
  const [repeatedOnly, setRepeatedOnly] = useState(false)

  const [questions, setQuestions] = useState([])
  const [notices, setNotices] = useState([])
  const [exams, setExams] = useState([])
  const [meta, setMeta] = useState({ total: 0, per_page: 30, current_page: 1, last_page: 1 })
  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  const [error, setError] = useState(null)
  useSearchLog(query, window.location.pathname.startsWith("/app") ? "app" : "questions", loading ? null : meta.total + notices.length)

  const [showAnswers, setShowAnswers] = useState(true)
  const [allExplanations, setAllExplanations] = useState(false)
  const [userChoices, setUserChoices] = useState({})
  const [revealed, setRevealed] = useState({})
  const [openExplanations, setOpenExplanations] = useState({})
  const [aiQuestion, setAiQuestion] = useState(null)
  const [copiedId, setCopiedId] = useState(null)

  const [bookmarks, setBookmarks] = useState(() => {
    try {
      return JSON.parse(localStorage.getItem("bd3schools:bookmarks") || "[]")
    } catch {
      return []
    }
  })

  useSeo({
    title: query
      ? `${query} — Central Job Question Search | bd3schools`
      : "Central Job Solution Search (BCS, Bank, NTRCA, Primary) | bd3schools",
    description:
      "Search across 13,900+ real BCS, Bank, NTRCA, Primary Teacher, NSI and Petrobangla MCQ questions with answers, explanations, and repeated-exam badges.",
  })

  // Sync URL ?q=... changes (e.g. when submitting from top navbar SearchBox)
  useEffect(() => {
    const urlQ = params.get("q") || ""
    setInput(urlQ)
    setQuery(urlQ)
  }, [params])

  const runSearch = useCallback(
    async ({ page = 1, append = false, q = query, ex = exam, rep = repeatedOnly } = {}) => {
      if (append) setLoadingMore(true)
      else setLoading(true)
      setError(null)
      try {
        const res = await questionSearchApi.search({
          q,
          exam: ex,
          repeatedOnly: rep,
          page,
          perPage: 30,
        })
        setQuestions((prev) => (append ? [...prev, ...(res.questions ?? [])] : (res.questions ?? [])))
        setNotices(res.notices ?? [])
        if (res.exams?.length) setExams(res.exams)
        setMeta(res.meta ?? { total: 0, per_page: 30, current_page: 1, last_page: 1 })
      } catch (e) {
        setError(e?.message || L("Search failed. Please try again.", "খোঁজ করতে সমস্যা হয়েছে।"))
      } finally {
        setLoading(false)
        setLoadingMore(false)
      }
    },
    [query, exam, repeatedOnly, L]
  )

  useEffect(() => {
    runSearch({ page: 1, append: false, q: query, ex: exam, rep: repeatedOnly })
  }, [query, exam, repeatedOnly]) // eslint-disable-line react-hooks/exhaustive-deps

  const submitQuery = (nextQ) => {
    const cleaned = nextQ.trim()
    setInput(cleaned)
    setQuery(cleaned)
    setUserChoices({})
    setRevealed({})
    const nextParams = new URLSearchParams()
    if (cleaned) nextParams.set("q", cleaned)
    if (exam !== "all") nextParams.set("exam", exam)
    setParams(nextParams, { replace: true })
  }

  const toggleBookmark = (q) => {
    if (!requireAccount("bookmark questions")) return
    const next = bookmarks.some((b) => b.id === q.id)
      ? bookmarks.filter((b) => b.id !== q.id)
      : [{ id: q.id, body: q.body, topic: q.topic, subject: q.subject?.name }, ...bookmarks]
    setBookmarks(next)
    try {
      localStorage.setItem("bd3schools:bookmarks", JSON.stringify(next))
    } catch {}
  }

  const copyQuestion = (q, idx) => {
    const text = [
      `${idx + 1}. ${q.body}`,
      ...(q.options ?? []).map((o, i) => `${LETTERS[i]}. ${o}`),
      `Ans: ${LETTERS[q.answer_index]}. ${q.options?.[q.answer_index] ?? ""}`,
    ].join("\n")
    navigator.clipboard?.writeText(text).catch(() => {})
    setCopiedId(q.id)
    setTimeout(() => setCopiedId((id) => (id === q.id ? null : id)), 1500)
  }

  return (
    <div className={cn("space-y-5", publicView && "mx-auto max-w-6xl px-4 py-8")}>
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <PageHeader
          title={L("Central Question Search", "সেন্ট্রাল প্রশ্ন অনুসন্ধান")}
          subtitle={L(
            "Search any keyword across all BCS, Bank, NTRCA, Primary, NSI & Petrobangla questions — see how many times it repeated.",
            "বিসিএস, ব্যাংক, এনটিআরসিএ, প্রাথমিক, এনএসআই ও পেট্রোবাংলার সব প্রশ্নে খুঁজুন — কোন প্রশ্ন কতবার এসেছে তাও দেখুন।"
          )}
          className="mb-0 md:mb-0"
        />

        <div className="flex flex-wrap items-center gap-2">
          <Button
            variant={showAnswers ? "outline" : "default"}
            onClick={() => {
              setShowAnswers((v) => !v)
              setUserChoices({})
              setRevealed({})
            }}
            className="h-9 rounded-full px-4 text-xs font-semibold"
          >
            <FontAwesomeIcon icon={showAnswers ? faEyeSlash : faEye} />
            {showAnswers ? L("Hide answers", "উত্তর লুকান") : L("Show all answers", "সব উত্তর দেখুন")}
          </Button>
          <Button
            variant="outline"
            onClick={() => setAllExplanations((v) => !v)}
            className="h-9 rounded-full px-4 text-xs font-semibold"
          >
            <FontAwesomeIcon icon={faListUl} />
            {allExplanations ? L("Hide explanations", "ব্যাখ্যা বন্ধ করুন") : L("All explanations", "সব ব্যাখ্যা")}
          </Button>
        </div>
      </div>

      {/* Main Search Input + Quick Examples */}
      <div className="rounded-2xl border bg-card p-4 shadow-xs md:p-5">
        <form
          onSubmit={(e) => {
            e.preventDefault()
            submitQuery(input)
          }}
          className="flex flex-col gap-2.5 sm:flex-row"
        >
          <div className="relative flex-1">
            <FontAwesomeIcon
              icon={faMagnifyingGlass}
              className="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-sm text-muted-foreground"
            />
            <input
              value={input}
              onChange={(e) => setInput(e.target.value)}
              placeholder={L(
                "Type any Bangla or English keyword, e.g. সুরবালা, Article 70, Binary…",
                "যেকোনো বাংলা বা ইংরেজি শব্দ লিখুন, যেমন: সুরবালা, Article 70, Binary…"
              )}
              className="h-11 w-full rounded-full border bg-background pr-9 pl-11 text-base outline-none focus:border-primary md:text-sm"
            />
            {input && (
              <button
                type="button"
                onClick={() => submitQuery("")}
                aria-label={L("Clear", "মুছুন")}
                className="absolute top-1/2 right-3.5 -translate-y-1/2 text-xs text-muted-foreground hover:text-foreground"
              >
                ✕
              </button>
            )}
          </div>
          <Button type="submit" className="h-11 rounded-full px-6 font-semibold">
            <FontAwesomeIcon icon={faMagnifyingGlass} className="text-xs" />
            {L("Search", "খুঁজুন")}
          </Button>
        </form>

        <div className="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
          <span className="font-medium text-muted-foreground">{L("Try:", "যেমন:")}</span>
          {QUICK_QUERIES.map((term) => (
            <button
              key={term}
              type="button"
              onClick={() => submitQuery(term)}
              className={cn(
                "bn rounded-full border px-2.5 py-0.5 transition-colors",
                query === term
                  ? "border-primary bg-primary/10 font-semibold text-primary"
                  : "bg-muted/40 text-muted-foreground hover:border-primary/40 hover:text-foreground"
              )}
            >
              {term}
            </button>
          ))}
        </div>
      </div>

      {/* Exam Filter Pills + Repeated Only Toggle */}
      <div className="no-scrollbar -mx-4 flex items-center gap-1.5 overflow-x-auto px-4 md:mx-0 md:flex-wrap md:px-0">
        <button
          type="button"
          onClick={() => setRepeatedOnly((v) => !v)}
          className={cn(
            "inline-flex h-8 shrink-0 items-center gap-1.5 rounded-full border px-3 text-xs font-semibold transition-colors",
            repeatedOnly
              ? "border-amber-500 bg-amber-500 text-white shadow-xs"
              : "border-amber-500/40 bg-amber-500/10 text-amber-700 hover:bg-amber-500/20 dark:text-amber-300"
          )}
        >
          <FontAwesomeIcon icon={faFire} className="text-[0.7rem]" />
          {L("Repeated questions only", "শুধু একাধিকবার আসা প্রশ্ন")}
        </button>

        <button
          type="button"
          onClick={() => setExam("all")}
          className={cn(
            "h-8 shrink-0 rounded-full px-3.5 text-xs font-semibold transition-colors",
            exam === "all" ? "bg-primary text-primary-foreground" : "border bg-card text-muted-foreground hover:bg-muted"
          )}
        >
          {L("All exams", "সব পরীক্ষা")}
        </button>

        {exams.map((e) => (
          <button
            key={e.slug}
            type="button"
            onClick={() => setExam(e.slug)}
            className={cn(
              "h-8 shrink-0 rounded-full px-3.5 text-xs font-semibold transition-colors",
              exam === e.slug ? "bg-primary text-primary-foreground" : "border bg-card text-muted-foreground hover:bg-muted"
            )}
          >
            {L(e.name, e.name_bn || e.name)}
          </button>
        ))}
      </div>

      {/* Matching Notices Strip (if keyword matches job circulars) */}
      {notices.length > 0 && (
        <div className="rounded-2xl border bg-card p-4">
          <p className="mb-2.5 flex items-center gap-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
            <FontAwesomeIcon icon={faBullhorn} className="text-primary" />
            {L("Matching Job Notices", "সম্পর্কিত চাকরির নোটিশ")}
          </p>
          <div className="grid gap-2 sm:grid-cols-2">
            {notices.map((n) => (
              <Link
                key={n.slug}
                to={`${publicView ? "" : "/app"}/notices/${n.slug}`}
                className="flex items-center justify-between gap-3 rounded-xl border bg-background/60 px-3.5 py-2.5 text-xs transition-colors hover:border-primary/40 hover:bg-primary/5"
              >
                <div className="min-w-0">
                  <p className="bn truncate font-semibold text-foreground">{L(n.title, n.title_bn || n.title)}</p>
                  <p className="truncate text-[0.7rem] text-muted-foreground">{n.org}</p>
                </div>
                <FontAwesomeIcon icon={faArrowRight} className="shrink-0 text-[0.7rem] text-primary" />
              </Link>
            ))}
          </div>
        </div>
      )}

      {isGuest && (
        <GuestSaveBanner
          compact
          dismissKey="question-search"
          title={L("Save bookmarks & ask AI about any searched question", "যেকোনো প্রশ্নের বুকমার্ক ও AI ব্যাখ্যা সংরক্ষণ করুন")}
          subtitle={L("1-click free Google sign-in — keep searching without leaving this page.", "গুগল দিয়ে ১ ক্লিকে ফ্রি সাইন ইন — এই পেজেই থাকুন।")}
        />
      )}

      {!loading && !error && (
        <p className="text-xs font-medium text-muted-foreground">
          {query
            ? L(
                `Found ${num(meta.total)} matching questions across all exams`,
                `সব পরীক্ষায় মোট ${num(meta.total)}টি প্রশ্ন পাওয়া গেছে`
              )
            : L(
                `Showing ${num(questions.length)} of ${num(meta.total)} questions`,
                `${num(meta.total)}টির মধ্যে ${num(questions.length)}টি প্রশ্ন দেখাচ্ছে`
              )}
        </p>
      )}

      {loading && (
        <div className="card grid place-items-center p-12 text-center">
          <FontAwesomeIcon icon={faHourglassHalf} spin className="mb-3 text-xl text-primary" />
          <p className="text-sm text-muted-foreground">{L("Searching all exams...", "সব পরীক্ষায় খোঁজা হচ্ছে...")}</p>
        </div>
      )}

      {error && !loading && (
        <div className="card flex flex-col items-start gap-3 p-5 text-sm">
          <p className="text-destructive">{error}</p>
          <Button variant="outline" className="rounded-full" onClick={() => runSearch({ page: 1 })}>
            <FontAwesomeIcon icon={faRotateRight} /> {L("Try again", "আবার চেষ্টা করুন")}
          </Button>
        </div>
      )}

      {!loading && !error && (
        <>
          {questions.length === 0 ? (
            <div className="card p-10 text-center text-sm text-muted-foreground">
              {L(
                "No questions matched your search. Try a shorter keyword or switch to All exams.",
                "কোনো প্রশ্ন পাওয়া যায়নি। ছোট শব্দ দিয়ে খুঁজুন অথবা 'সব পরীক্ষা' বেছে নিন।"
              )}
            </div>
          ) : (
            <div className="space-y-3">
              {questions.map((q, idx) => {
                const choice = userChoices[q.id]
                const showAns = showAnswers || Boolean(revealed[q.id]) || choice !== undefined
                const expOpen = allExplanations || Boolean(openExplanations[q.id])
                const bookmarked = bookmarks.some((b) => b.id === q.id)
                const bnLang = q.lang !== "en"
                const repeated = (q.repeat_count ?? 1) > 1
                const longOptions = (q.options ?? []).some((o) => (o?.length ?? 0) > 30)

                return (
                  <div key={q.id} className="rounded-2xl border bg-card p-4 shadow-2xs transition-colors hover:border-primary/30 md:p-5">
                    <div className="mb-2 flex flex-wrap items-center gap-1.5">
                      {repeated ? (
                        <span className="bn inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[0.72rem] font-bold text-amber-700 dark:text-amber-300">
                          <FontAwesomeIcon icon={faFire} className="text-[0.68rem]" />
                          {L(
                            `Repeated ${num(q.repeat_count)} times (${q.repeat_sources.join(", ")})`,
                            `${num(q.repeat_count)} বার এসেছে (${q.repeat_sources.join(", ")})`
                          )}
                        </span>
                      ) : (
                        (q.source || q.exam?.name) && (
                          <span className="bn rounded-full bg-primary/10 px-2.5 py-0.5 text-[0.7rem] font-semibold text-primary">
                            {q.source || L(q.exam?.name, q.exam?.name_bn)}
                          </span>
                        )
                      )}
                      {q.subject && (
                        <span className="bn rounded-full bg-muted px-2.5 py-0.5 text-[0.7rem] font-medium text-muted-foreground">
                          {L(q.subject.name, q.subject.name_bn)}
                        </span>
                      )}
                    </div>

                    <p className={cn("text-[0.98rem] leading-relaxed font-semibold text-foreground", bnLang && "bn")}>
                      <span className="mr-1.5 font-bold tabular-nums">{num(idx + 1)}.</span>
                      {q.body}
                    </p>

                    <div className={cn("mt-2.5 grid gap-1.5", longOptions ? "grid-cols-1" : "grid-cols-1 sm:grid-cols-2")}>
                      {(q.options ?? []).map((opt, i) => {
                        const isCorrect = i === q.answer_index
                        const isChosen = choice === i
                        return (
                          <button
                            key={i}
                            type="button"
                            disabled={showAnswers || choice !== undefined}
                            onClick={() => setUserChoices((c) => ({ ...c, [q.id]: i }))}
                            className={cn(
                              "flex items-start gap-2 rounded-xl border border-transparent px-3 py-2 text-left text-sm transition-all",
                              !showAnswers && choice === undefined && "border-border/60 hover:border-primary/40 hover:bg-primary/5",
                              showAns && isCorrect && "border-emerald-500/30 bg-emerald-500/12 font-semibold text-emerald-700 dark:text-emerald-300",
                              showAns && isChosen && !isCorrect && "border-rose-500/30 bg-rose-500/12 text-rose-700 line-through dark:text-rose-300"
                            )}
                          >
                            <span className="bn shrink-0 font-bold">{LETTERS[i]}.</span>
                            <span className={cn("min-w-0", bnLang && "bn")}>{opt}</span>
                          </button>
                        )
                      })}
                    </div>

                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-dashed pt-2.5">
                      <div className="flex items-center gap-1 text-muted-foreground">
                        {q.explanation && showAns && (
                          <button
                            onClick={() => setOpenExplanations((o) => ({ ...o, [q.id]: !o[q.id] }))}
                            className="inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs font-semibold text-primary hover:bg-primary/8"
                          >
                            <FontAwesomeIcon icon={faLightbulb} className="text-[0.7rem]" />
                            {L("Explanation", "ব্যাখ্যা")}
                            <FontAwesomeIcon icon={faChevronDown} className={cn("text-[0.6rem] transition-transform", expOpen && "rotate-180")} />
                          </button>
                        )}
                        <button
                          onClick={() => {
                            if (!requireAccount("ask the AI tutor")) return
                            setAiQuestion(q)
                          }}
                          className="inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs font-semibold text-muted-foreground transition-colors hover:bg-muted hover:text-primary"
                        >
                          <FontAwesomeIcon icon={faWandMagicSparkles} className="text-[0.72rem]" />
                          <span>{L("Ask AI", "AI")}</span>
                        </button>
                        <button
                          onClick={() => toggleBookmark(q)}
                          aria-label={L("Bookmark", "সংরক্ষণ")}
                          className={cn(
                            "grid size-7 place-items-center rounded-md text-[0.75rem] transition-colors hover:bg-muted hover:text-foreground",
                            bookmarked && "text-amber-500"
                          )}
                        >
                          <FontAwesomeIcon icon={bookmarked ? faBookmark : faBookmarkOutline} />
                        </button>
                        <button
                          onClick={() => copyQuestion(q, idx)}
                          aria-label={L("Copy", "কপি")}
                          className="grid size-7 place-items-center rounded-md text-[0.75rem] transition-colors hover:bg-muted hover:text-foreground"
                        >
                          <FontAwesomeIcon icon={copiedId === q.id ? faCheck : faCopy} className={copiedId === q.id ? "text-emerald-500" : ""} />
                        </button>
                      </div>

                      {showAns ? (
                        <span className="bn text-sm font-bold text-primary">
                          {L("Ans", "উত্তর")}: {LETTERS[q.answer_index]}
                        </span>
                      ) : (
                        <button
                          onClick={() => setRevealed((r) => ({ ...r, [q.id]: true }))}
                          className="bn rounded-full border border-dashed border-primary/40 px-3 py-0.5 text-xs font-semibold text-primary hover:bg-primary/8"
                        >
                          {L("Show answer", "উত্তর দেখুন")}
                        </button>
                      )}
                    </div>

                    {expOpen && showAns && q.explanation && (
                      <div className="mt-2.5 rounded-xl border-l-[3px] border-emerald-500 bg-emerald-500/6 px-3.5 py-2.5">
                        <p className={cn("text-[0.84rem] leading-relaxed whitespace-pre-line text-foreground/85", bnLang && "bn")}>
                          {q.explanation}
                        </p>
                      </div>
                    )}
                  </div>
                )
              })}
            </div>
          )}

          {meta.current_page < meta.last_page && (
            <div className="flex justify-center pt-2">
              <Button
                variant="outline"
                disabled={loadingMore}
                onClick={() => runSearch({ page: meta.current_page + 1, append: true })}
                className="h-11 rounded-full px-8 font-semibold"
              >
                {loadingMore
                  ? L("Loading more...", "আরও লোড হচ্ছে...")
                  : L(
                      `Load more (${num(meta.total - questions.length)} remaining)`,
                      `আরও দেখুন (বাকি ${num(meta.total - questions.length)}টি)`
                    )}
              </Button>
            </div>
          )}
        </>
      )}

      <AskAiSheet question={aiQuestion} open={Boolean(aiQuestion)} onOpenChange={(o) => !o && setAiQuestion(null)} />
    </div>
  )
}
