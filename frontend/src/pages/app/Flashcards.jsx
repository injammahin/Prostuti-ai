import { useCallback, useEffect, useRef, useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faBolt,
  faCheck,
  faRotateLeft,
  faWandMagicSparkles,
  faShuffle,
  faHourglassHalf,
  faLightbulb,
  faArrowRight,
  faHandPointer,
  faFire,
} from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { PageHeader, Bar } from "@/components/shared"
import AskAiSheet from "@/components/AskAiSheet"
import GuestSaveBanner from "@/components/GuestSaveBanner"
import { useApp } from "@/lib/app-context"
import { mistakesApi, questionBankApi } from "@/lib/api"
import { cn } from "@/lib/utils"
import { useSeo } from "@/lib/seo"

const LETTERS = ["ক", "খ", "গ", "ঘ", "ঙ"]
const REVIEW_STORAGE_KEY = "bd3schools:flashcard:review"

function loadReviewQueue() {
  try {
    const raw = JSON.parse(localStorage.getItem(REVIEW_STORAGE_KEY) || "[]")
    return Array.isArray(raw) ? raw : []
  } catch {
    return []
  }
}

function saveReviewQueue(items) {
  try {
    localStorage.setItem(REVIEW_STORAGE_KEY, JSON.stringify(items.slice(0, 100)))
  } catch {}
}

/**
 * Commute / Flashcard Mode: 1-question-at-a-time tap-to-flip & swipe revision
 * with "Today's 5-Minute Mistake Review" auto-queue.
 */
export default function Flashcards() {
  const { L, num, isGuest, requireAccount, mainExam } = useApp()

  useSeo({
    title: "Commute Flashcards & 5-Min Mistake Review | ফ্ল্যাশকার্ড — bd3schools",
    description: "বাসে বা ট্রেনে মোবাইলে এক হাতে দ্রুত ফ্ল্যাশকার্ড রিভিশন — ট্যাপ করে উত্তর দেখুন, ভুল প্রশ্নগুলো ৫ মিনিটে রিভিউ করুন।",
  })

  const [subjects, setSubjects] = useState([])
  const [subject, setSubject] = useState("")
  const [mode, setMode] = useState("deck") // "deck" | "mistakes"
  const [page, setPage] = useState(1)

  const [reviewQueue, setReviewQueue] = useState(loadReviewQueue)
  const [cards, setCards] = useState([])
  const [index, setIndex] = useState(0)
  const [flipped, setFlipped] = useState(false)
  const [gotItCount, setGotItCount] = useState(0)
  const [reviewCount, setReviewCount] = useState(0)
  const [loading, setLoading] = useState(true)
  const [aiQuestion, setAiQuestion] = useState(null)

  const touchStartX = useRef(null)

  // Load server mistakes for signed-in users & merge into reviewQueue
  useEffect(() => {
    if (isGuest) return
    mistakesApi
      .list(mainExam)
      .then((res) => {
        const list = res?.data ?? res?.mistakes ?? []
        if (!Array.isArray(list) || list.length === 0) return
        setReviewQueue((prev) => {
          const map = new Map(prev.map((q) => [q.id, q]))
          list.forEach((m) => {
            const q = m.question || m
            if (q?.id && q?.body && Array.isArray(q.options) && !map.has(q.id)) {
              map.set(q.id, q)
            }
          })
          const merged = [...map.values()]
          saveReviewQueue(merged)
          return merged
        })
      })
      .catch(() => {})
  }, [isGuest, mainExam])

  const loadDeck = useCallback(
    async ({ targetSubject = subject, targetPage = page, targetMode = mode } = {}) => {
      setLoading(true)
      setIndex(0)
      setFlipped(false)
      setGotItCount(0)
      setReviewCount(0)

      if (targetMode === "mistakes") {
        const queue = loadReviewQueue()
        setReviewQueue(queue)
        setCards(queue.slice(0, 20))
        setLoading(false)
        return
      }

      try {
        const res = await questionBankApi.list({
          exam: mainExam || "",
          subject: targetSubject,
          page: targetPage,
          perPage: 20,
        })
        setSubjects(res.subjects ?? [])
        if (!targetSubject && res.active_subject) setSubject(res.active_subject)
        setCards(res.questions ?? [])
      } catch {
        toast.error(L("Could not load flashcards.", "ফ্ল্যাশকার্ড লোড করা যায়নি।"))
      } finally {
        setLoading(false)
      }
    },
    [mainExam, subject, page, mode, L]
  )

  useEffect(() => {
    loadDeck({ targetSubject: subject, targetPage: page, targetMode: mode })
  }, [mainExam, subject, page, mode]) // eslint-disable-line react-hooks/exhaustive-deps

  const current = cards[index]
  const finished = !loading && cards.length > 0 && index >= cards.length

  const markGotIt = useCallback(() => {
    if (!current) return
    setGotItCount((c) => c + 1)
    setReviewQueue((prev) => {
      const next = prev.filter((q) => q.id !== current.id)
      saveReviewQueue(next)
      return next
    })
    setFlipped(false)
    setIndex((i) => i + 1)
  }, [current])

  const markReviewAgain = useCallback(() => {
    if (!current) return
    setReviewCount((c) => c + 1)
    setReviewQueue((prev) => {
      const exists = prev.some((q) => q.id === current.id)
      const next = exists ? prev : [current, ...prev]
      saveReviewQueue(next)
      return next
    })
    setFlipped(false)
    setIndex((i) => i + 1)
  }, [current])

  // Keyboard shortcuts for desktop: Space = flip, Left = review again, Right = got it
  useEffect(() => {
    const onKey = (e) => {
      if (aiQuestion || finished || !current) return
      if (e.target.tagName === "INPUT" || e.target.tagName === "TEXTAREA") return
      if (e.code === "Space") {
        e.preventDefault()
        setFlipped((v) => !v)
      } else if (e.key === "ArrowRight") {
        markGotIt()
      } else if (e.key === "ArrowLeft") {
        markReviewAgain()
      }
    }
    window.addEventListener("keydown", onKey)
    return () => window.removeEventListener("keydown", onKey)
  }, [aiQuestion, finished, current, markGotIt, markReviewAgain])

  const onTouchStart = (e) => {
    touchStartX.current = e.changedTouches?.[0]?.clientX ?? null
  }

  const onTouchEnd = (e) => {
    if (touchStartX.current === null || !current) return
    const dx = (e.changedTouches?.[0]?.clientX ?? 0) - touchStartX.current
    touchStartX.current = null
    if (Math.abs(dx) < 55) return
    if (dx > 0) markGotIt()
    else markReviewAgain()
  }

  const startMistakeReview = () => {
    setMode("mistakes")
    loadDeck({ targetMode: "mistakes" })
  }

  const shuffleDeck = () => {
    setCards((prev) => [...prev].sort(() => Math.random() - 0.5))
    setIndex(0)
    setFlipped(false)
    toast.success(L("Deck shuffled!", "কার্ড এলোমেলো করা হয়েছে!"))
  }

  return (
    <div className="mx-auto max-w-2xl space-y-4 pb-8">
      <PageHeader
        title={L("Commute Flashcards", "ফ্ল্যাশকার্ড রিভিশন")}
        subtitle={L(
          "1-hand mobile revision: tap card to reveal answer, swipe right (Got it) or left (Review again).",
          "মোবাইলে এক হাতে দ্রুত রিভিশন: ট্যাপ করে উত্তর দেখুন, ডানে সোয়াইপ (পারি) বা বামে (আবার দেখব)।"
        )}
        className="mb-0 md:mb-0"
      />

      {/* Today's 5-Minute Mistake Review Banner */}
      {reviewQueue.length > 0 && mode !== "mistakes" && (
        <div className="flex flex-col gap-3 rounded-2xl border border-amber-500/35 bg-gradient-to-r from-amber-500/12 via-card to-rose-500/8 p-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-start gap-3">
            <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-300">
              <FontAwesomeIcon icon={faFire} />
            </span>
            <div>
              <p className="text-sm font-bold text-foreground">
                {L(
                  `Today's 5-Minute Mistake Review (${num(reviewQueue.length)} due)`,
                  `আজকের ৫ মিনিটের ভুল রিভিউ (${num(reviewQueue.length)}টি বাকি)`
                )}
              </p>
              <p className="text-xs text-muted-foreground">
                {L("Clear your missed questions before starting new topics.", "নতুন অধ্যায় শুরুর আগে ভুল প্রশ্নগুলো ঝালিয়ে নিন।")}
              </p>
            </div>
          </div>
          <Button onClick={startMistakeReview} className="h-9 shrink-0 rounded-full bg-amber-600 px-4 text-xs font-semibold text-white hover:bg-amber-700">
            <FontAwesomeIcon icon={faBolt} /> {L("Review now", "এখনই রিভিউ")}
          </Button>
        </div>
      )}

      {/* Subject / Mode Pills */}
      <div className="no-scrollbar -mx-4 flex items-center gap-1.5 overflow-x-auto px-4 md:mx-0 md:flex-wrap md:px-0">
        {reviewQueue.length > 0 && (
          <button
            type="button"
            onClick={startMistakeReview}
            className={cn(
              "inline-flex h-8 shrink-0 items-center gap-1.5 rounded-full border px-3 text-xs font-semibold transition-colors",
              mode === "mistakes"
                ? "border-amber-600 bg-amber-600 text-white"
                : "border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300"
            )}
          >
            <FontAwesomeIcon icon={faFire} className="text-[0.68rem]" />
            {L(`Mistake review (${num(reviewQueue.length)})`, `ভুল রিভিউ (${num(reviewQueue.length)})`)}
          </button>
        )}

        {subjects.map((s) => (
          <button
            key={s.slug}
            type="button"
            onClick={() => {
              setMode("deck")
              setPage(1)
              setSubject(s.slug)
            }}
            className={cn(
              "h-8 shrink-0 rounded-full px-3.5 text-xs font-semibold transition-colors",
              mode === "deck" && subject === s.slug
                ? "bg-primary text-primary-foreground"
                : "border bg-card text-muted-foreground hover:bg-muted"
            )}
          >
            {L(s.name, s.name_bn || s.name)}
          </button>
        ))}
      </div>

      {/* Progress Bar */}
      {!loading && cards.length > 0 && (
        <div className="space-y-1.5">
          <div className="flex items-center justify-between text-xs text-muted-foreground">
            <span>
              {L(
                `Card ${num(Math.min(index + 1, cards.length))} of ${num(cards.length)}`,
                `${num(cards.length)}টি কার্ডের মধ্যে ${num(Math.min(index + 1, cards.length))} নম্বর`
              )}
            </span>
            <div className="flex items-center gap-3">
              <span className="font-semibold text-emerald-600 dark:text-emerald-400">
                ✓ {num(gotItCount)}
              </span>
              <span className="font-semibold text-amber-600 dark:text-amber-400">
                ↻ {num(reviewCount)}
              </span>
              {!finished && (
                <button onClick={shuffleDeck} className="inline-flex items-center gap-1 font-semibold text-primary hover:underline">
                  <FontAwesomeIcon icon={faShuffle} className="text-[0.68rem]" /> {L("Shuffle", "এলোমেলো")}
                </button>
              )}
            </div>
          </div>
          <Bar value={(Math.min(index, cards.length) / cards.length) * 100} tone="bg-primary" />
        </div>
      )}

      {loading && (
        <div className="card grid min-h-[320px] place-items-center p-10 text-center">
          <FontAwesomeIcon icon={faHourglassHalf} spin className="mb-3 text-xl text-primary" />
          <p className="text-sm text-muted-foreground">{L("Preparing flashcards...", "ফ্ল্যাশকার্ড তৈরি হচ্ছে...")}</p>
        </div>
      )}

      {!loading && cards.length === 0 && (
        <div className="card p-10 text-center text-sm text-muted-foreground">
          {mode === "mistakes"
            ? L("No mistakes queued! Switch to any subject above to study.", "কোনো ভুল প্রশ্ন জমা নেই! উপরের যেকোনো বিষয় বেছে নিন।")
            : L("No flashcards found for this subject.", "এই বিষয়ে কোনো ফ্ল্যাশকার্ড পাওয়া যায়নি।")}
        </div>
      )}

      {/* Active Flashcard */}
      {!loading && current && !finished && (
        <div className="space-y-3">
          <div
            role="button"
            tabIndex={0}
            onClick={() => setFlipped((v) => !v)}
            onKeyDown={(e) => e.key === "Enter" && setFlipped((v) => !v)}
            onTouchStart={onTouchStart}
            onTouchEnd={onTouchEnd}
            className={cn(
              "relative min-h-[320px] cursor-pointer select-none rounded-3xl border-2 bg-card p-5 shadow-sm transition-all active:scale-[0.995] md:p-7",
              flipped ? "border-emerald-500/40 bg-emerald-500/[0.03]" : "border-primary/20 hover:border-primary/40"
            )}
          >
            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
              <div className="flex flex-wrap items-center gap-1.5">
                {current.subject && (
                  <span className="rounded-full bg-primary/10 px-2.5 py-0.5 text-[0.7rem] font-semibold text-primary">
                    {L(current.subject.name, current.subject.name_bn)}
                  </span>
                )}
                {(current.source || current.topic) && (
                  <span className="bn rounded-full bg-muted px-2.5 py-0.5 text-[0.7rem] text-muted-foreground">
                    {current.source || current.topic}
                  </span>
                )}
              </div>
              <span className="inline-flex items-center gap-1 text-[0.7rem] font-medium text-muted-foreground">
                <FontAwesomeIcon icon={faHandPointer} />
                {flipped ? L("Answer shown", "উত্তর দেখাচ্ছে") : L("Tap to flip", "ট্যাপ করে উত্তর দেখুন")}
              </span>
            </div>

            <p className={cn("text-base leading-relaxed font-bold text-foreground md:text-lg", current.lang !== "en" && "bn")}>
              {current.body}
            </p>

            <div className="mt-4 grid gap-2 sm:grid-cols-2">
              {(current.options ?? []).map((opt, i) => {
                const isCorrect = i === current.answer_index
                return (
                  <div
                    key={i}
                    className={cn(
                      "flex items-start gap-2 rounded-xl border px-3 py-2 text-sm transition-colors",
                      flipped && isCorrect
                        ? "border-emerald-500 bg-emerald-500/15 font-semibold text-emerald-700 dark:text-emerald-300"
                        : "border-border/70 bg-background/50 text-foreground/85"
                    )}
                  >
                    <span className="bn shrink-0 font-bold">{LETTERS[i]}.</span>
                    <span className={cn("min-w-0", current.lang !== "en" && "bn")}>{opt}</span>
                  </div>
                )
              })}
            </div>

            {flipped && (
              <div className="mt-4 space-y-2 border-t border-dashed pt-3">
                <div className="flex items-center justify-between gap-2">
                  <p className="bn text-sm font-bold text-emerald-700 dark:text-emerald-300">
                    {L("Correct Answer", "সঠিক উত্তর")}: {LETTERS[current.answer_index]}. {current.options?.[current.answer_index]}
                  </p>
                  <button
                    type="button"
                    onClick={(e) => {
                      e.stopPropagation()
                      if (!requireAccount("ask the AI tutor")) return
                      setAiQuestion(current)
                    }}
                    className="inline-flex h-8 items-center gap-1.5 rounded-full border bg-card px-3 text-xs font-semibold text-primary hover:bg-primary/8"
                  >
                    <FontAwesomeIcon icon={faWandMagicSparkles} className="text-[0.7rem]" />
                    {L("Ask AI", "AI ব্যাখ্যা")}
                  </button>
                </div>

                {current.explanation && (
                  <div className="rounded-xl bg-emerald-500/8 px-3.5 py-2.5 text-xs leading-relaxed text-foreground/85">
                    <p className="mb-1 flex items-center gap-1 font-semibold text-emerald-700 dark:text-emerald-400">
                      <FontAwesomeIcon icon={faLightbulb} /> {L("Explanation", "ব্যাখ্যা")}
                    </p>
                    <p className={cn("whitespace-pre-line", current.lang !== "en" && "bn")}>{current.explanation}</p>
                  </div>
                )}
              </div>
            )}
          </div>

          {/* 1-Hand Thumb Action Buttons */}
          <div className="grid grid-cols-2 gap-3">
            <Button
              type="button"
              variant="outline"
              onClick={markReviewAgain}
              className="h-12 rounded-2xl border-amber-500/40 bg-amber-500/10 text-sm font-bold text-amber-700 hover:bg-amber-500/20 dark:text-amber-300"
            >
              <FontAwesomeIcon icon={faRotateLeft} />
              {L("Review again", "আবার দেখব")}
            </Button>
            <Button
              type="button"
              onClick={markGotIt}
              className="h-12 rounded-2xl bg-emerald-600 text-sm font-bold text-white hover:bg-emerald-700"
            >
              <FontAwesomeIcon icon={faCheck} />
              {L("Got it", "পারি")}
            </Button>
          </div>
          <p className="hidden text-center text-[0.7rem] text-muted-foreground md:block">
            {L("Shortcuts: Space = Flip · ← = Review again · → = Got it", "শর্টকাট: Space = উত্তর দেখুন · ← = আবার দেখব · → = পারি")}
          </p>
        </div>
      )}

      {/* Finished Deck Summary */}
      {finished && (
        <div className="card space-y-5 p-6 text-center md:p-8">
          <p className="text-xl font-extrabold">
            {L("Deck Complete!", "সেট সম্পন্ন হয়েছে!")}
          </p>
          <div className="mx-auto grid max-w-xs grid-cols-2 gap-3">
            <div className="rounded-2xl bg-emerald-500/12 p-3">
              <p className="text-2xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{num(gotItCount)}</p>
              <p className="text-xs text-muted-foreground">{L("Mastered", "পেরেছেন")}</p>
            </div>
            <div className="rounded-2xl bg-amber-500/12 p-3">
              <p className="text-2xl font-bold text-amber-600 dark:text-amber-400 tabular-nums">{num(reviewCount)}</p>
              <p className="text-xs text-muted-foreground">{L("Queued to review", "রিভিউতে জমা")}</p>
            </div>
          </div>

          {isGuest && (
            <GuestSaveBanner
              compact
              className="text-left"
              title={L("Save your mistake queue & streak across devices", "ভুল প্রশ্ন ও স্ট্রিক সংরক্ষণ করুন")}
              subtitle={L("1-click Google sign-in — keep your revision progress.", "গুগল দিয়ে ১ ক্লিকে সাইন ইন করুন।")}
            />
          )}

          <div className="flex flex-wrap justify-center gap-2.5">
            {reviewQueue.length > 0 && (
              <Button variant="outline" onClick={startMistakeReview} className="h-11 rounded-full px-5 font-semibold">
                <FontAwesomeIcon icon={faFire} className="text-amber-500" />
                {L(`Review mistakes (${num(reviewQueue.length)})`, `ভুলগুলো রিভিউ (${num(reviewQueue.length)})`)}
              </Button>
            )}
            <Button
              onClick={() => {
                if (mode === "mistakes") {
                  setMode("deck")
                } else {
                  setPage((p) => p + 1)
                }
              }}
              className="h-11 rounded-full px-6 font-semibold"
            >
              {L("Next 20 cards", "পরের ২০টি কার্ড")} <FontAwesomeIcon icon={faArrowRight} />
            </Button>
          </div>
        </div>
      )}

      <AskAiSheet question={aiQuestion} open={Boolean(aiQuestion)} onOpenChange={(o) => !o && setAiQuestion(null)} />
    </div>
  )
}
