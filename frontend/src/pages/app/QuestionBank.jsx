import { useCallback, useEffect, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faEye,
  faEyeSlash,
  faWandMagicSparkles,
  faRotateRight,
  faHourglassHalf,
  faBookmark,
  faCopy,
  faCheck,
  faMagnifyingGlass,
  faLightbulb,
  faChevronDown,
  faListUl,
  faArrowLeft,
  faArrowRight,
  faBookOpen,
} from "@fortawesome/free-solid-svg-icons"
import { faBookmark as faBookmarkOutline } from "@fortawesome/free-regular-svg-icons"
import { Button } from "@/components/ui/button"
import { PageHeader, HeroCard } from "@/components/shared"
import { ProBanner } from "@/components/ProNudge"
import { SubjectIcon, subjectAccent } from "@/components/SubjectIcon"
import AskAiSheet from "@/components/AskAiSheet"
import GuestSaveBanner from "@/components/GuestSaveBanner"
import { PrintPdfButton, PrintBranding, PrintFooter } from "@/components/PrintBranding"
import { useApp } from "@/lib/app-context"
import { exams } from "@/lib/data"
import { questionBankApi } from "@/lib/api"
import { cn } from "@/lib/utils"
import { useSeo } from "@/lib/seo"
import { useSearchLog } from "@/lib/use-search-log"

const LETTERS = ["ক", "খ", "গ", "ঘ", "ঙ"]

/**
 * Unrestricted Question Bank:
 * 1) Premium Subject Cards overview (filtered by exam)
 * 2) Click any subject card to open clean Topic/Chapter tabs + 2-column question sheet
 *    with Hide/Show Answers toggle, Explanation, and Ask AI.
 */
export default function QuestionBank() {
  const { L, bn, num, isGuest, requireAccount, mainExam } = useApp()

  useSeo({
    title: "Question Bank by Subject & Topic | প্রশ্ন ব্যাংক — bd3schools",
    description: "বিষয় ও অধ্যায় অনুযায়ী সব বিগত ও অনুশীলন প্রশ্ন উত্তর, ব্যাখ্যা ও AI সহায়তাসহ পড়ুন ও অনুশীলন করুন।",
  })

  const [targetExam, setTargetExam] = useState(mainExam || "all")
  const [selectedSubject, setSelectedSubject] = useState(null)
  const [topic, setTopic] = useState("all")
  const [showAllTopics, setShowAllTopics] = useState(false)
  const [searchInput, setSearchInput] = useState("")
  const [searchQuery, setSearchQuery] = useState("")

  const [subjects, setSubjects] = useState([])
  const [topics, setTopics] = useState([])
  const [questions, setQuestions] = useState([])
  const [meta, setMeta] = useState({ total: 0, per_page: 50, current_page: 1, last_page: 1 })

  const [loading, setLoading] = useState(true)
  const [loadingMore, setLoadingMore] = useState(false)
  useSearchLog(searchQuery, "question-bank", loading ? null : meta.total)
  const [error, setError] = useState(null)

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

  useEffect(() => {
    setTargetExam(mainExam || "all")
  }, [mainExam])

  useEffect(() => {
    const t = setTimeout(() => setSearchQuery(searchInput.trim()), 280)
    return () => clearTimeout(t)
  }, [searchInput])

  const loadData = useCallback(
    async ({ page = 1, append = false, exam = targetExam, subj = selectedSubject, top = topic, q = searchQuery } = {}) => {
      if (append) setLoadingMore(true)
      else setLoading(true)
      setError(null)
      try {
        const res = await questionBankApi.list({
          exam: exam === "all" ? "" : exam,
          subject: subj || "",
          topic: top,
          q,
          page,
          perPage: 50,
        })
        setSubjects(res.subjects ?? [])
        setTopics(res.topics ?? [])
        setMeta(res.meta ?? { total: 0, per_page: 50, current_page: 1, last_page: 1 })
        setQuestions((prev) => (append ? [...prev, ...(res.questions ?? [])] : (res.questions ?? [])))
      } catch (e) {
        setError(e?.message || L("Failed to load questions.", "প্রশ্ন লোড করতে সমস্যা হয়েছে।"))
      } finally {
        setLoading(false)
        setLoadingMore(false)
      }
    },
    [targetExam, selectedSubject, topic, searchQuery, L]
  )

  useEffect(() => {
    loadData({ page: 1, append: false, exam: targetExam, subj: selectedSubject, top: topic, q: searchQuery })
  }, [targetExam, selectedSubject, topic, searchQuery]) // eslint-disable-line react-hooks/exhaustive-deps

  const openSubject = (slug) => {
    setSelectedSubject(slug)
    setTopic("all")
    setShowAllTopics(false)
    setSearchInput("")
    setSearchQuery("")
    setUserChoices({})
    setRevealed({})
    setOpenExplanations({})
  }

  const closeSubject = () => {
    setSelectedSubject(null)
    setTopic("all")
    setSearchInput("")
    setSearchQuery("")
    setUserChoices({})
    setRevealed({})
    setOpenExplanations({})
  }

  const toggleAnswersMode = () => {
    setShowAnswers((prev) => {
      if (!prev) {
        setUserChoices({})
        setRevealed({})
      }
      return !prev
    })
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

  const copyQuestion = (q, index) => {
    const text = [
      `${index + 1}. ${q.body}`,
      ...(q.options ?? []).map((o, i) => `${LETTERS[i]}. ${o}`),
      `Ans: ${LETTERS[q.answer_index]}. ${q.options?.[q.answer_index] ?? ""}`,
    ].join("\n")
    navigator.clipboard?.writeText(text).catch(() => {})
    setCopiedId(q.id)
    setTimeout(() => setCopiedId((id) => (id === q.id ? null : id)), 1500)
  }

  const currentSubjectObj = subjects.find((s) => s.slug === selectedSubject)
  const currentExamObj = exams.find((e) => e.slug === targetExam)
  const totalAllQuestions = subjects.reduce((sum, s) => sum + (s.count ?? 0), 0)
  const visibleTopics = showAllTopics ? topics : topics.slice(0, 12)
  const attempted = Object.keys(userChoices).length
  const correct = questions.filter((q) => userChoices[q.id] === q.answer_index).length

  // VIEW 1: Premium Subject Cards
  if (!selectedSubject) {
    return (
      <div className="space-y-6">
        <PageHeader
          title={L("Question bank", "প্রশ্ন ব্যাংক")}
          subtitle={L(
            "Pick any subject to read every question by chapter with answers, explanations & AI help — no timer or limits.",
            "সময় বা প্রশ্নের কোনো সীমাবদ্ধতা ছাড়াই বিষয় ও অধ্যায় অনুযায়ী সব প্রশ্ন, উত্তর, ব্যাখ্যা ও AI সহায়তা পড়ুন।"
          )}
          className="mb-0 md:mb-0"
        />

        <ProBanner place="question-bank" />

        {/* Exam filter pills */}
        <div className="no-scrollbar -mx-4 flex items-center gap-2 overflow-x-auto px-4 pb-1 md:mx-0 md:flex-wrap md:px-0">
          <button
            onClick={() => setTargetExam("all")}
            className={cn(
              "h-9 rounded-full px-4 text-xs font-semibold whitespace-nowrap transition-colors",
              targetExam === "all" ? "bg-primary text-primary-foreground" : "border bg-card text-muted-foreground hover:bg-muted"
            )}
          >
            {L("All exams", "সব পরীক্ষা")}
          </button>
          {exams.map((e) => (
            <button
              key={e.slug}
              onClick={() => setTargetExam(e.slug)}
              className={cn(
                "h-9 rounded-full px-4 text-xs font-semibold whitespace-nowrap transition-colors",
                targetExam === e.slug ? "bg-primary text-primary-foreground" : "border bg-card text-muted-foreground hover:bg-muted"
              )}
            >
              {L(e.name, e.nameBn || e.name)}
            </button>
          ))}
        </div>

        <HeroCard className="p-5 md:p-7">
          <div className="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0">
              <span className="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-0.5 text-[0.7rem] font-semibold">
                <span className="size-1.5 rounded-full bg-glow" />
                <span>{L("Unrestricted reading & self-test", "সীমাহীন পড়া ও নিজে যাচাই")}</span>
              </span>
              <h2 className="mt-2 text-lg font-bold md:text-2xl">
                {currentExamObj
                  ? L(`${currentExamObj.name} Question Bank`, `${currentExamObj.nameBn || currentExamObj.name} প্রশ্ন ব্যাংক`)
                  : L("Complete BCS & Job Question Bank", "সম্পূর্ণ বিসিএস ও চাকরি প্রশ্ন ব্যাংক")}
              </h2>
              <p className="mt-1 text-xs text-white/80 md:text-sm">
                {L(
                  "Browse chapter-by-chapter (e.g. Bagdhara, Samas, Sandhi), hide answers to test yourself, or ask AI anytime.",
                  "অধ্যায় ধরে পড়ুন (যেমন: বাগধারা, সমাস, সন্ধি), উত্তর লুকিয়ে নিজে যাচাই করুন, অথবা যেকোনো সময় AI-এর সাহায্য নিন।"
                )}
              </p>
            </div>
            <div className="flex shrink-0 gap-3">
              <div className="rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-center">
                <p className="text-xl font-bold tabular-nums">{num(subjects.length)}</p>
                <p className="text-[0.7rem] text-white/80">{L("Subjects", "বিষয়")}</p>
              </div>
              <div className="rounded-xl border border-white/15 bg-white/10 px-4 py-3 text-center">
                <p className="text-xl font-bold tabular-nums">{num(totalAllQuestions)}</p>
                <p className="text-[0.7rem] text-white/80">{L("Questions", "মোট প্রশ্ন")}</p>
              </div>
            </div>
          </div>
        </HeroCard>

        <section>
          <div className="mb-4 flex items-center justify-between">
            <div>
              <h2 className="text-[1.05rem] font-semibold">
                {currentExamObj
                  ? L(`Subjects for ${currentExamObj.name}`, `${currentExamObj.nameBn || currentExamObj.name}-এর বিষয়সমূহ`)
                  : L("All subjects", "সব বিষয়")}
              </h2>
              <p className="text-xs text-muted-foreground">
                {L("Tap any subject card to explore chapters and questions", "অধ্যায় ও প্রশ্ন দেখতে যেকোনো বিষয়ে ট্যাপ করুন")}
              </p>
            </div>
          </div>

          {loading ? (
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4 xl:grid-cols-4">
              {[0, 1, 2, 3, 4, 5].map((i) => (
                <div key={i} className="h-52 animate-pulse rounded-2xl bg-muted" />
              ))}
            </div>
          ) : (
            <div className="stagger grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4 xl:grid-cols-4">
              {subjects.map((s) => {
                const accent = subjectAccent(s.slug)
                return (
                  <button
                    key={s.slug}
                    type="button"
                    onClick={() => openSubject(s.slug)}
                    className="group relative flex flex-col items-center overflow-hidden rounded-2xl border bg-card px-3 pt-6 pb-4 text-center shadow-[0_1px_2px_rgb(0_0_0/0.03)] transition-all duration-300 hover:-translate-y-0.5 hover:border-transparent hover:shadow-[0_12px_32px_-12px_rgb(15_40_80/0.25)] focus-visible:ring-[3px] focus-visible:ring-primary/30 focus-visible:outline-none md:px-4 md:pt-7 md:pb-5"
                  >
                    <span
                      className={cn(
                        "grid size-14 place-items-center rounded-2xl text-xl transition-transform duration-300 group-hover:scale-110 md:size-16 md:text-2xl",
                        accent.tile
                      )}
                    >
                      <SubjectIcon slug={s.slug} fallback={s.icon} className="size-7 md:size-8" />
                    </span>

                    <p className="mt-3.5 line-clamp-2 text-sm leading-snug font-semibold md:text-[0.95rem]">
                      {L(s.name, s.name_bn || s.name)}
                    </p>
                    <p className={cn("mt-0.5 line-clamp-1 text-[0.7rem] text-muted-foreground md:text-xs", bn && "hidden")}>
                      {s.name_bn}
                    </p>

                    <p className="mt-2 text-xs font-medium text-muted-foreground tabular-nums">
                      {L(`${num(s.count)} questions`, `${num(s.count)}টি প্রশ্ন`)}
                    </p>

                    {s.preview_topics?.length > 0 && (
                      <p className="bn mt-1.5 line-clamp-1 max-w-full text-[0.68rem] text-muted-foreground/80">
                        {s.preview_topics.join(" · ")}
                      </p>
                    )}

                    <span className={cn("mt-3 inline-flex items-center gap-1 text-xs font-semibold transition-transform group-hover:translate-x-0.5", accent.text)}>
                      <FontAwesomeIcon icon={faBookOpen} className="text-[0.7rem]" />
                      {L("Browse questions", "প্রশ্ন দেখুন")}
                      <FontAwesomeIcon icon={faArrowRight} className="text-[0.65rem]" />
                    </span>
                  </button>
                )
              })}
            </div>
          )}
        </section>
      </div>
    )
  }

  // VIEW 2: Inside Selected Subject -> Clean Topic Tabs + Questions
  const accent = subjectAccent(selectedSubject)

  return (
    <div className="space-y-4 md:space-y-5">
      <div className="no-print flex flex-wrap items-center justify-between gap-2">
        <button
          onClick={closeSubject}
          className="inline-flex items-center gap-1.5 rounded-full border bg-card px-3.5 py-1.5 text-xs font-semibold text-muted-foreground transition-colors hover:border-primary/40 hover:text-primary"
        >
          <FontAwesomeIcon icon={faArrowLeft} className="text-[0.7rem]" />
          {L("All subjects", "সব বিষয়")}
        </button>

        <div className="flex flex-wrap items-center gap-2">
          <PrintPdfButton
            fileName={`${currentSubjectObj?.name || selectedSubject}${topic !== "all" ? ` - ${topic}` : ""}`}
          />
          <Button
            variant={showAnswers ? "outline" : "default"}
            onClick={toggleAnswersMode}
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

      {/* Subject Header Banner */}
      <div className="no-print flex flex-col gap-3 rounded-2xl border bg-card p-4 sm:flex-row sm:items-center sm:justify-between md:p-5">
        <div className="flex items-center gap-3.5">
          <span className={cn("grid size-12 shrink-0 place-items-center rounded-2xl md:size-14", accent.tile)}>
            <SubjectIcon slug={selectedSubject} fallback={currentSubjectObj?.icon} className="size-6 md:size-7" />
          </span>
          <div>
            <h1 className="text-lg font-bold md:text-xl">
              {L(currentSubjectObj?.name || selectedSubject, currentSubjectObj?.name_bn || selectedSubject)}
            </h1>
            <p className="text-xs text-muted-foreground">
              {L(
                `Showing ${num(questions.length)} of ${num(meta.total)} questions`,
                `${num(meta.total)}টি প্রশ্নের মধ্যে ${num(questions.length)}টি দেখাচ্ছে`
              )}
              {!showAnswers && attempted > 0 && (
                <span className="ml-2 font-bold text-primary">
                  · {L(`Your score: ${num(correct)}/${num(attempted)}`, `আপনার স্কোর: ${num(correct)}/${num(attempted)}`)}
                </span>
              )}
            </p>
          </div>
        </div>

        <div className="relative w-full sm:w-64 md:w-72">
          <FontAwesomeIcon icon={faMagnifyingGlass} className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-xs text-muted-foreground" />
          <input
            value={searchInput}
            onChange={(e) => setSearchInput(e.target.value)}
            placeholder={L("Search in this subject...", "এই বিষয়ে খুঁজুন...")}
            className="h-9 w-full rounded-full border bg-background pr-8 pl-9 text-base outline-none focus:border-primary md:text-xs"
          />
          {searchInput && (
            <button
              onClick={() => setSearchInput("")}
              aria-label={L("Clear search", "খোঁজা মুছুন")}
              className="absolute top-1/2 right-3 -translate-y-1/2 text-xs text-muted-foreground hover:text-foreground"
            >
              ✕
            </button>
          )}
        </div>
      </div>

      {/* Clean Topic / Chapter Tabs */}
      {topics.length > 0 && (
        <div className="no-print sticky top-16 z-10 -mx-1 rounded-2xl border bg-background/95 p-2.5 backdrop-blur-md md:top-[4.5rem]">
          <div className="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5 md:flex-wrap">
            <TopicChip
              active={topic === "all"}
              onClick={() => {
                setTopic("all")
                setUserChoices({})
                setRevealed({})
              }}
              label={L("All topics", "সব অধ্যায়")}
              count={num(currentSubjectObj?.count ?? meta.total)}
            />
            {visibleTopics.map((t) => (
              <TopicChip
                key={t.name}
                active={topic === t.name}
                onClick={() => {
                  setTopic(t.name)
                  setUserChoices({})
                  setRevealed({})
                }}
                label={t.name}
                count={num(t.count)}
              />
            ))}
            {topics.length > 12 && (
              <button
                onClick={() => setShowAllTopics((v) => !v)}
                className="inline-flex shrink-0 items-center gap-1 rounded-full border border-dashed px-3 py-1.5 text-xs font-semibold text-primary hover:bg-primary/5"
              >
                {showAllTopics
                  ? L("Show fewer", "কম দেখুন")
                  : L(`+${num(topics.length - 12)} more topics`, `আরও ${num(topics.length - 12)}টি অধ্যায়`)}
              </button>
            )}
          </div>
        </div>
      )}

      {isGuest && (
        <GuestSaveBanner
          compact
          dismissKey="question-bank"
          className="no-print"
          title={L("Save your progress, bookmarks & AI explanations", "অগ্রগতি, বুকমার্ক ও AI ব্যাখ্যা সংরক্ষণ করুন")}
          subtitle={L("1-click free Google sign-in — keep reading without leaving this page.", "গুগল দিয়ে ১ ক্লিকে ফ্রি সাইন ইন — এই পেজেই থাকুন।")}
        />
      )}

      {loading && (
        <div className="card grid place-items-center p-12 text-center">
          <FontAwesomeIcon icon={faHourglassHalf} spin className="mb-3 text-xl text-primary" />
          <p className="text-sm text-muted-foreground">{L("Loading questions...", "প্রশ্ন লোড হচ্ছে...")}</p>
        </div>
      )}

      {error && !loading && (
        <div className="card flex flex-col items-start gap-3 p-5 text-sm">
          <p className="text-destructive">{error}</p>
          <Button variant="outline" className="rounded-full" onClick={() => loadData({ page: 1 })}>
            <FontAwesomeIcon icon={faRotateRight} /> {L("Try again", "আবার চেষ্টা করুন")}
          </Button>
        </div>
      )}

      {!loading && !error && (
        <>
          {questions.length === 0 ? (
            <div className="card p-10 text-center text-sm text-muted-foreground">
              {L("No questions match this filter.", "এই ফিল্টারে কোনো প্রশ্ন পাওয়া যায়নি।")}
            </div>
          ) : (
            <article className="rounded-2xl border-2 border-primary/20 bg-card p-1 shadow-sm print:border-0 print:shadow-none">
              <div className="rounded-xl border border-primary/10 px-3 py-4 sm:px-5 md:px-7 md:py-6 print:border-0 print:p-0">
                <PrintBranding
                  title={`${L(currentSubjectObj?.name || selectedSubject, currentSubjectObj?.name_bn || selectedSubject)}${topic !== "all" ? ` — ${topic}` : ""}`}
                  subtitle={L(`${num(questions.length)} questions with answers`, `উত্তরসহ ${num(questions.length)}টি প্রশ্ন`)}
                />
                {!showAnswers && (
                  <p className="no-print mb-4 rounded-lg bg-emerald-500/10 px-3 py-2 text-center text-xs font-medium text-emerald-700 dark:text-emerald-300">
                    {L(
                      "Self-test mode: tap any option to check your answer, or click “Show answer” on any question.",
                      "নিজে যাচাই মোড: অপশনে চাপ দিয়ে উত্তর মিলিয়ে নিন, অথবা যেকোনো প্রশ্নে “উত্তর দেখুন” চাপুন।"
                    )}
                  </p>
                )}

                <div className="print-columns-2 lg:columns-2 lg:gap-10">
                  {questions.map((q, idx) => {
                    const choice = userChoices[q.id]
                    const showAns = showAnswers || Boolean(revealed[q.id]) || choice !== undefined
                    const expOpen = allExplanations || Boolean(openExplanations[q.id])
                    const bookmarked = bookmarks.some((b) => b.id === q.id)
                    const bnLang = q.lang !== "en"
                    const longOptions = (q.options ?? []).some((o) => (o?.length ?? 0) > 28)

                    return (
                      <div key={q.id} className="break-inside-avoid border-b border-dashed border-border/80 py-3.5 last:border-b-0 lg:last:border-b">
                        <div className="flex gap-2">
                          <span className="bn w-9 shrink-0 pt-px text-[0.95rem] font-bold text-foreground tabular-nums">
                            {num(idx + 1)}.
                          </span>
                          <div className="min-w-0 flex-1">
                            <p className={cn("text-[0.95rem] leading-relaxed font-semibold text-foreground", bnLang && "bn")}>
                              {q.body}{" "}
                              {(q.source || q.topic) && (
                                <span className="bn text-[0.7rem] font-normal whitespace-nowrap text-muted-foreground italic">
                                  [{q.source || q.topic}]
                                </span>
                              )}
                            </p>

                            <div className={cn("mt-1.5 grid gap-x-4 gap-y-0.5", longOptions ? "grid-cols-1" : "grid-cols-2")}>
                              {(q.options ?? []).map((opt, i) => {
                                const isCorrect = i === q.answer_index
                                const isChosen = choice === i
                                return (
                                  <button
                                    key={i}
                                    type="button"
                                    disabled={showAnswers || choice !== undefined}
                                    onClick={() => {
                                      setUserChoices((c) => ({ ...c, [q.id]: i }))
                                      if (i !== q.answer_index) {
                                        try {
                                          const prev = JSON.parse(localStorage.getItem("bd3schools:flashcard:review") || "[]")
                                          if (Array.isArray(prev) && !prev.some((x) => x.id === q.id)) {
                                            localStorage.setItem("bd3schools:flashcard:review", JSON.stringify([q, ...prev].slice(0, 100)))
                                          }
                                        } catch {}
                                      }
                                    }}
                                    className={cn(
                                      "flex items-start gap-1.5 rounded-lg px-2.5 py-1.5 text-left text-sm transition-all duration-150 disabled:cursor-default touch-manipulation select-none active:scale-[0.985]",
                                      !showAnswers && choice === undefined && "hover:bg-primary/10 active:bg-primary/20",
                                      showAns && isCorrect && "bg-emerald-500/15 ring-1 ring-emerald-500/30 font-semibold text-emerald-700 dark:text-emerald-300",
                                      showAns && isChosen && !isCorrect && "bg-rose-500/15 ring-1 ring-rose-500/30 text-rose-700 line-through decoration-rose-500/60 dark:text-rose-300"
                                    )}
                                  >
                                    <span className="bn shrink-0 font-semibold">{LETTERS[i]}.</span>
                                    <span className={cn("min-w-0", bnLang && "bn")}>{opt}</span>
                                  </button>
                                )
                              })}
                            </div>

                            <div className="mt-1.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                              <div className="no-print flex items-center gap-0.5 text-muted-foreground">
                                {q.explanation && showAns && (
                                  <button
                                    onClick={() => setOpenExplanations((o) => ({ ...o, [q.id]: !o[q.id] }))}
                                    className="inline-flex h-7 items-center gap-1 rounded-md px-1.5 text-xs font-semibold text-primary hover:bg-primary/8"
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
                                  title={L("Ask AI", "AI-কে জিজ্ঞেস করুন")}
                                  aria-label={L("Ask AI", "AI-কে জিজ্ঞেস করুন")}
                                  className="inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs font-semibold text-muted-foreground transition-colors hover:bg-muted hover:text-primary"
                                >
                                  <FontAwesomeIcon icon={faWandMagicSparkles} className="text-[0.72rem]" />
                                  <span>{L("Ask AI", "AI")}</span>
                                </button>
                                <button
                                  onClick={() => toggleBookmark(q)}
                                  title={L("Bookmark", "সংরক্ষণ")}
                                  aria-label={L("Bookmark", "সংরক্ষণ")}
                                  className={cn(
                                    "grid size-7 place-items-center rounded-md text-[0.72rem] transition-colors hover:bg-muted hover:text-foreground",
                                    bookmarked && "text-amber-500"
                                  )}
                                >
                                  <FontAwesomeIcon icon={bookmarked ? faBookmark : faBookmarkOutline} />
                                </button>
                                <button
                                  onClick={() => copyQuestion(q, idx)}
                                  title={L("Copy", "কপি")}
                                  aria-label={L("Copy", "কপি")}
                                  className="grid size-7 place-items-center rounded-md text-[0.72rem] transition-colors hover:bg-muted hover:text-foreground"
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
                                  className="bn rounded-full border border-dashed border-primary/40 px-2.5 py-0.5 text-xs font-semibold text-primary hover:bg-primary/8"
                                >
                                  {L("Show answer", "উত্তর দেখুন")}
                                </button>
                              )}
                            </div>

                            {expOpen && showAns && q.explanation && (
                              <div className="mt-2 rounded-lg border-l-[3px] border-emerald-500 bg-emerald-500/6 px-3 py-2.5">
                                <p className="mb-1 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                  <span className="bn">
                                    {L("Correct", "সঠিক উত্তর")}: {LETTERS[q.answer_index]}. {q.options[q.answer_index]}
                                  </span>
                                </p>
                                <p className={cn("text-[0.82rem] leading-relaxed whitespace-pre-line text-foreground/85", bnLang && "bn")}>{q.explanation}</p>
                              </div>
                            )}
                          </div>
                        </div>
                      </div>
                    )
                  })}
                </div>
                <PrintFooter />
              </div>
            </article>
          )}

          {meta.current_page < meta.last_page && (
            <div className="no-print flex justify-center pt-2">
              <Button
                variant="outline"
                disabled={loadingMore}
                onClick={() => loadData({ page: meta.current_page + 1, append: true })}
                className="h-11 rounded-full px-8 font-semibold"
              >
                {loadingMore
                  ? L("Loading more...", "আরও লোড হচ্ছে...")
                  : L(
                      `Load more questions (${num(meta.total - questions.length)} remaining)`,
                      `আরও প্রশ্ন দেখুন (বাকি ${num(meta.total - questions.length)}টি)`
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

function TopicChip({ active, onClick, label, count }) {
  return (
    <button
      onClick={onClick}
      className={cn(
        "bn inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors",
        active ? "border-primary bg-primary text-white shadow-xs" : "bg-card text-muted-foreground hover:border-primary/40 hover:text-foreground"
      )}
    >
      <span>{label}</span>
      <span className={cn("rounded-full px-1.5 py-px text-[0.7rem] tabular-nums", active ? "bg-white/20 text-white" : "bg-muted text-muted-foreground")}>
        {count}
      </span>
    </button>
  )
}
