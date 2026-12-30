import { useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBookmark, faCheck, faChevronDown, faCopy, faLightbulb, faWandMagicSparkles } from "@fortawesome/free-solid-svg-icons"
import { faBookmark as faBookmarkOutline } from "@fortawesome/free-regular-svg-icons"
import AskAiSheet from "@/components/AskAiSheet"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"

/** Printed BCS papers label options ক খ গ ঘ, even for English questions. */
export const LETTERS = ["ক", "খ", "গ", "ঘ", "ঙ"]

const BOOKMARKS_KEY = "bd3schools:bookmarks"

/** Bookmark, copy and "ask AI" for a list of questions: spread `toolsFor(q)` on a QuestionItem and render `aiSheet` once. */
export function useQuestionTools() {
  const { requireAccount } = useApp()
  const [aiQuestion, setAiQuestion] = useState(null)
  const [copiedId, setCopiedId] = useState(null)
  const [bookmarks, setBookmarks] = useState(() => {
    try {
      return JSON.parse(localStorage.getItem(BOOKMARKS_KEY) || "[]")
    } catch {
      return []
    }
  })

  const toggleBookmark = (id) => {
    if (!requireAccount("bookmark questions")) return
    setBookmarks((prev) => {
      const next = prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]
      try {
        localStorage.setItem(BOOKMARKS_KEY, JSON.stringify(next))
      } catch {
        /* storage unavailable */
      }
      return next
    })
  }

  const copyQuestion = (q) => {
    const opts = q.options.map((opt, i) => `${LETTERS[i]}. ${opt}`).join("\n")
    const text = `${q.number}. ${q.body}\n${opts}\nউত্তর: ${LETTERS[q.answer_index]}. ${q.options[q.answer_index]}${q.explanation ? `\n\nব্যাখ্যা: ${q.explanation}` : ""}`
    navigator.clipboard?.writeText(text).then(() => {
      setCopiedId(q.id)
      setTimeout(() => setCopiedId(null), 2000)
    })
  }

  return {
    toolsFor: (q) => ({
      bookmarked: bookmarks.includes(q.id),
      onBookmark: () => toggleBookmark(q.id),
      copied: copiedId === q.id,
      onCopy: () => copyQuestion(q),
      onAskAi: () => requireAccount("ask the AI tutor to explain a question") && setAiQuestion(q),
    }),
    aiSheet: <AskAiSheet open={!!aiQuestion} onOpenChange={(open) => !open && setAiQuestion(null)} question={aiQuestion} />,
  }
}

/** "41st BCS (2021)" */
export function sourceLabel(paper, L, num) {
  const name = L(paper.name, paper.name_bn)
  return paper.year ? `${name} (${num(String(paper.year))})` : name
}

/** One question as it appears on the printed sheet. */
export function QuestionItem({
  q,
  L,
  num,
  paperTag,
  showAnswer,
  selfTest,
  choice,
  onChoose,
  onReveal,
  explanationOpen,
  onToggleExplanation,
  bookmarked,
  onBookmark,
  copied,
  onCopy,
  onAskAi,
}) {
  const bn = q.lang !== "en"
  const longOptions = q.options.some((o) => (o?.length ?? 0) > 28)

  return (
    <div id={`q-${q.number}`} className="break-inside-avoid border-b border-dashed border-border/80 py-3.5 last:border-b-0 lg:last:border-b">
      <div className="flex gap-2">
        <span className="bn w-8 shrink-0 pt-px text-[0.95rem] font-bold text-foreground tabular-nums">{num(q.number)}.</span>
        <div className="min-w-0 flex-1">
          <p className={cn("text-[0.95rem] leading-relaxed font-semibold text-foreground", bn && "bn")}>
            {q.body} <span className="bn text-[0.7rem] font-normal whitespace-nowrap text-muted-foreground italic">[{paperTag}]</span>
          </p>

          {(q.from || q.also_in?.length > 0) && (
            <p className="bn mt-1 flex flex-wrap gap-1.5 text-[0.7rem]">
              {q.from && (
                <span className="rounded bg-amber-500/12 px-1.5 py-px font-semibold text-amber-700 dark:text-amber-300">
                  {L(`From ${sourceLabel(q.from, L, num)}`, `${sourceLabel(q.from, L, num)} থেকে`)}
                </span>
              )}
              {q.also_in?.length > 0 && (
                <span className="rounded bg-primary/10 px-1.5 py-px font-semibold text-primary">
                  {L("Also asked in", "আরও এসেছে")}: {q.also_in.map((p) => sourceLabel(p, L, num)).join(", ")}
                </span>
              )}
            </p>
          )}

          <div className={cn("mt-1.5 grid gap-x-4 gap-y-0.5", longOptions ? "grid-cols-1" : "grid-cols-2")}>
            {q.options.map((opt, i) => {
              const isCorrect = i === q.answer_index
              const isChosen = choice === i
              return (
                <button
                  key={i}
                  type="button"
                  disabled={!selfTest || choice !== undefined}
                  onClick={() => {
                    try {
                      if (typeof navigator !== "undefined" && navigator?.vibrate) {
                        navigator.vibrate(15)
                      }
                    } catch {}
                    onChoose(i)
                  }}
                  className={cn(
                    "flex items-start gap-1.5 rounded-lg px-2.5 py-1.5 text-left text-sm transition-all duration-150 disabled:cursor-default touch-manipulation select-none active:scale-[0.985]",
                    selfTest && choice === undefined && "hover:bg-primary/10 hover:border-primary/40 active:bg-primary/20",
                    showAnswer && isCorrect && "bg-emerald-500/15 ring-1 ring-emerald-500/30 font-semibold text-emerald-700 dark:text-emerald-300",
                    showAnswer && isChosen && !isCorrect && "bg-rose-500/15 ring-1 ring-rose-500/30 text-rose-700 line-through decoration-rose-500/60 dark:text-rose-300",
                    !showAnswer && isChosen && "border border-primary bg-primary/15 ring-2 ring-primary/40 font-semibold shadow-xs"
                  )}
                >
                  <span className="bn shrink-0 font-semibold">{LETTERS[i]}.</span>
                  <span className={cn("min-w-0", bn && "bn")}>{opt}</span>
                </button>
              )
            })}
          </div>

          <div className="mt-1.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <div className="no-print flex items-center gap-0.5 text-muted-foreground">
              {q.explanation && showAnswer && (
                <button
                  onClick={onToggleExplanation}
                  className="inline-flex h-7 items-center gap-1 rounded-md px-1.5 text-xs font-semibold text-primary hover:bg-primary/8"
                >
                  <FontAwesomeIcon icon={faLightbulb} className="text-[0.7rem]" />
                  {L("Explanation", "ব্যাখ্যা")}
                  <FontAwesomeIcon icon={faChevronDown} className={cn("text-[0.6rem] transition-transform", explanationOpen && "rotate-180")} />
                </button>
              )}
              <IconAction onClick={onAskAi} title={L("Ask AI", "AI-কে জিজ্ঞেস করুন")}>
                <FontAwesomeIcon icon={faWandMagicSparkles} />
              </IconAction>
              {onBookmark && (
                <IconAction onClick={onBookmark} title={L("Bookmark", "সংরক্ষণ")} className={bookmarked && "text-amber-500"}>
                  <FontAwesomeIcon icon={bookmarked ? faBookmark : faBookmarkOutline} />
                </IconAction>
              )}
              <IconAction onClick={onCopy} title={L("Copy", "কপি")}>
                <FontAwesomeIcon icon={copied ? faCheck : faCopy} className={copied ? "text-emerald-500" : ""} />
              </IconAction>
            </div>

            {showAnswer ? (
              <span className="bn text-sm font-bold text-primary">
                {L("Ans", "উত্তর")}: {LETTERS[q.answer_index]}
              </span>
            ) : (
              <button onClick={onReveal} className="bn rounded-full border border-dashed border-primary/40 px-2.5 py-0.5 text-xs font-semibold text-primary hover:bg-primary/8">
                {L("Show answer", "উত্তর দেখুন")}
              </button>
            )}
          </div>

          {explanationOpen && showAnswer && q.explanation && (
            <div className="mt-2 rounded-lg border-l-[3px] border-emerald-500 bg-emerald-500/6 px-3 py-2.5">
              <p className="mb-1 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                <span className="bn">
                  {L("Correct", "সঠিক উত্তর")}: {LETTERS[q.answer_index]}. {q.options[q.answer_index]}
                </span>
              </p>
              <p className={cn("text-[0.82rem] leading-relaxed whitespace-pre-line text-foreground/85", bn && "bn")}>{q.explanation}</p>
            </div>
          )}
        </div>
      </div>
    </div>
  )
}

function IconAction({ onClick, title, className, children }) {
  return (
    <button
      onClick={onClick}
      title={title}
      aria-label={title}
      className={cn("grid size-7 place-items-center rounded-md text-[0.72rem] transition-colors hover:bg-muted hover:text-foreground", className)}
    >
      {children}
    </button>
  )
}
