import { memo, useCallback, useEffect, useMemo, useRef, useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faChevronLeft, faChevronRight, faClock, faFlag, faGrip, faList, faRectangleList, faPaperPlane, faSpinner, faTriangleExclamation, faCircleCheck } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { Sheet, SheetContent, SheetHeader, SheetTitle, SheetDescription } from "@/components/ui/sheet"
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import { useApp } from "@/lib/app-context"
import { liveExamsApi } from "@/lib/api"
import { clockText, optionLabels, writeResult, writeRun } from "@/lib/live-exam"
import { cn } from "@/lib/utils"

const sleep = (ms) => new Promise((r) => setTimeout(r, ms))

/**
 * The countdown in the top bar. It ticks on its own so the 150 questions do not re-render every second; it is based
 * on the server's end time and the server-device clock offset, so a wrong phone clock cannot add time.
 */
const ExamTimer = memo(function ExamTimer({ endsAt, offset, onTimeUp }) {
  const { L, num } = useApp()
  const [now, setNow] = useState(() => Date.now() + offset)
  const warned = useRef({})
  const upRef = useRef(false)
  useEffect(() => {
    const id = setInterval(() => setNow(Date.now() + offset), 1000)
    return () => clearInterval(id)
  }, [offset])
  const left = Math.max(0, Math.floor((endsAt - now) / 1000))
  useEffect(() => {
    for (const min of [10, 2]) {
      if (left <= min * 60 && left > min * 60 - 60 && !warned.current[min]) {
        warned.current[min] = true
        toast.warning(L(`${min} minutes left`, `আর মাত্র ${num(min)} মিনিট বাকি`), { description: L("Check your marked questions.", "চিহ্নিত প্রশ্নগুলো একবার দেখে নিন।"), duration: 6000 })
      }
    }
    if (left <= 0 && !upRef.current) {
      upRef.current = true
      onTimeUp()
    }
  }, [left, L, num, onTimeUp])
  const danger = left <= 600
  return (
    <span className={cn("inline-flex items-center gap-1.5 rounded-xl px-2.5 py-1 font-mono text-[1.35rem] leading-none font-extrabold tabular-nums transition-colors", danger ? "animate-pulse bg-rose-600 text-white [animation-duration:2s]" : "bg-indigo-600/10 text-indigo-700 dark:text-indigo-300")} aria-live="off" aria-label={L("Time left", "বাকি সময়")}>
      <FontAwesomeIcon icon={faClock} className="text-sm" />
      {num(clockText(left))}
    </span>
  )
})

/** One question with OMR-style options. Memoised: a tap re-renders only the question it touched. */
const QuestionCard = memo(function QuestionCard({ item, sectionSlug, chosen, marked, onPick, onMark, single }) {
  const { L, num } = useApp()
  const labels = optionLabels(sectionSlug)
  const { q, key, no } = item
  return (
    <article id={`lq-${key}`} className={cn("scroll-mt-3 rounded-2xl border bg-card p-4 shadow-sm", marked && "border-violet-400/70", single && "p-5")}>
      <div className="flex items-start gap-3">
        <span className={cn("grid size-8 shrink-0 place-items-center rounded-full text-sm font-bold", chosen != null ? "bg-indigo-600 text-white" : "bg-muted text-muted-foreground", marked && "ring-2 ring-violet-500 ring-offset-2 ring-offset-card")}>{num(no)}</span>
        <p className={cn("bn min-w-0 flex-1 pt-1 leading-relaxed font-medium whitespace-pre-line", single ? "text-[1.06rem]" : "text-[0.98rem]")}>{q.body}</p>
      </div>
      <div className="mt-3 grid gap-2">
        {(q.options || []).map((opt, idx) => {
          const on = chosen === idx
          return (
            <button key={idx} type="button" onClick={() => onPick(key, idx)} aria-pressed={on} className={cn("flex min-h-11 items-center gap-3 rounded-xl border px-3 py-2 text-left text-[0.95rem] transition-colors active:scale-[0.99]", on ? "border-indigo-600 bg-indigo-600/10 font-semibold text-indigo-800 dark:text-indigo-200" : "hover:border-indigo-400/50 hover:bg-muted/40")}>
              <span className={cn("grid size-7 shrink-0 place-items-center rounded-full border-2 text-sm font-bold transition-colors", on ? "border-indigo-600 bg-indigo-600 text-white" : "border-muted-foreground/40 text-muted-foreground")}>{labels[idx] || idx + 1}</span>
              <span className="bn min-w-0 flex-1">{opt}</span>
            </button>
          )
        })}
      </div>
      <div className="mt-3 flex items-center justify-between gap-2">
        <button type="button" onClick={() => onMark(key)} aria-pressed={!!marked} className={cn("inline-flex h-8 items-center gap-1.5 rounded-full px-3 text-xs font-semibold transition-colors", marked ? "bg-violet-600 text-white" : "bg-muted text-muted-foreground hover:bg-violet-500/10 hover:text-violet-700")}>
          <FontAwesomeIcon icon={faFlag} /> {marked ? L("Marked for review", "রিভিউর জন্য চিহ্নিত") : L("Mark for review", "রিভিউর জন্য চিহ্নিত করুন")}
        </button>
        {chosen != null && (
          <button type="button" onClick={() => onPick(key, chosen)} className="h-8 rounded-full px-3 text-xs font-medium text-muted-foreground hover:bg-muted">
            {L("Clear", "উত্তর মুছুন")}
          </button>
        )}
      </div>
    </article>
  )
})

/** The number grid in the palette sheet, grouped by section. */
const Palette = memo(function Palette({ sections, answers, marked, current, onJump }) {
  const { L, num } = useApp()
  return (
    <div className="space-y-4">
      {sections.map((s, si) => {
        const done = s.items.filter((it) => answers[it.key] != null).length
        return (
          <section key={s.slug}>
            <p className="mb-2 flex items-center justify-between text-sm font-bold">
              <span className="bn">{L(s.en, s.bn)}</span>
              <span className="text-xs font-medium text-muted-foreground">{num(done)}/{num(s.items.length)}</span>
            </p>
            <div className="grid grid-cols-8 gap-1.5 sm:grid-cols-10">
              {s.items.map((it, ii) => (
                <button key={it.key} type="button" onClick={() => onJump(si, ii)} className={cn("h-9 rounded-lg text-xs font-bold tabular-nums transition-colors", answers[it.key] != null ? "bg-indigo-600 text-white" : "bg-muted text-muted-foreground hover:bg-muted/70", marked[it.key] && "ring-2 ring-violet-500 ring-offset-1 ring-offset-background", current === it.key && "outline-2 outline-offset-2 outline-foreground")}>
                  {num(it.no)}
                </button>
              ))}
            </div>
          </section>
        )
      })}
    </div>
  )
})

/**
 * The live exam paper: sticky top bar (name, countdown, answered count, submit), section tabs, questions in list or
 * one-by-one mode, the palette sheet and the submit dialog. Everything is saved on this device as it changes, and at
 * time-up the answers are submitted on their own, retried while the connection is down.
 *
 * `run` is the saved state ({ answers, marked, section, index, mode, startedAt, pendingSubmit }).
 */
export default function LiveExamRunner({ exam, slug, token, sections, endsAt, offset, run, onSubmitted }) {
  const { L, num } = useApp()
  const total = useMemo(() => sections.reduce((n, s) => n + s.items.length, 0), [sections])
  const [answers, setAnswers] = useState(() => run?.answers || {})
  const [marked, setMarked] = useState(() => run?.marked || {})
  const [secIdx, setSecIdx] = useState(() => Math.min(run?.section ?? 0, sections.length - 1))
  const [qIdx, setQIdx] = useState(() => run?.index ?? 0)
  const [mode, setMode] = useState(() => run?.mode || "list")
  const [paletteOpen, setPaletteOpen] = useState(false)
  const [confirmOpen, setConfirmOpen] = useState(false)
  const [submitState, setSubmitState] = useState(run?.pendingSubmit ? "sending" : "idle") // idle | sending | retrying | failed
  const [submitMsg, setSubmitMsg] = useState("")
  const startedAt = useRef(run?.startedAt || Date.now())
  const sendingRef = useRef(false)
  const mainRef = useRef(null)
  const tabsRef = useRef(null)
  const scrollTo = useRef(null)
  const answersRef = useRef(answers)
  answersRef.current = answers

  const section = sections[secIdx] || sections[0]
  const item = section.items[Math.min(qIdx, section.items.length - 1)]
  const answered = Object.keys(answers).length

  // Save progress on every change, so a refresh or a dropped connection resumes exactly here.
  useEffect(() => {
    writeRun(slug, { answers, marked, section: secIdx, index: qIdx, mode, startedAt: startedAt.current, pendingSubmit: submitState !== "idle" })
  }, [slug, answers, marked, secIdx, qIdx, mode, submitState])

  // Leaving the page during the exam asks first.
  useEffect(() => {
    const warn = (e) => {
      e.preventDefault()
      e.returnValue = ""
    }
    window.addEventListener("beforeunload", warn)
    return () => window.removeEventListener("beforeunload", warn)
  }, [])

  // No page scroll behind the full-screen paper.
  useEffect(() => {
    const prev = document.body.style.overflow
    document.body.style.overflow = "hidden"
    return () => {
      document.body.style.overflow = prev
    }
  }, [])

  // Keep the active section tab in view, and the right place of the paper.
  useEffect(() => {
    tabsRef.current?.querySelector(`[data-sec="${secIdx}"]`)?.scrollIntoView({ block: "nearest", inline: "center", behavior: "smooth" })
  }, [secIdx])
  useEffect(() => {
    const key = scrollTo.current
    scrollTo.current = null
    if (mode === "list" && key) document.getElementById(`lq-${key}`)?.scrollIntoView({ block: "start" })
    else mainRef.current?.scrollTo({ top: 0 })
  }, [secIdx, qIdx, mode])

  const onPick = useCallback((key, idx) => {
    setAnswers((prev) => {
      const next = { ...prev }
      if (next[key] === idx) delete next[key]
      else next[key] = idx
      return next
    })
  }, [])
  const onMark = useCallback((key) => {
    setMarked((prev) => {
      const next = { ...prev }
      if (next[key]) delete next[key]
      else next[key] = true
      return next
    })
  }, [])

  const goSection = (i) => {
    scrollTo.current = null
    setSecIdx(i)
    setQIdx(0)
  }
  const onJump = useCallback(
    (si, ii) => {
      scrollTo.current = sections[si]?.items[ii]?.key || null
      setSecIdx(si)
      setQIdx(ii)
      setPaletteOpen(false)
    },
    [sections]
  )
  const step = (dir) => {
    const ni = qIdx + dir
    if (ni >= 0 && ni < section.items.length) return setQIdx(ni)
    const ns = secIdx + dir
    if (ns < 0 || ns >= sections.length) return
    setSecIdx(ns)
    setQIdx(dir > 0 ? 0 : sections[ns].items.length - 1)
  }

  const submit = useCallback(
    async () => {
      if (sendingRef.current) return
      sendingRef.current = true
      setConfirmOpen(false)
      setPaletteOpen(false)
      setSubmitState("sending")
      setSubmitMsg("")
      const durationSec = (exam?.duration_minutes || exam?.model_test?.duration_minutes || 90) * 60
      for (let attempt = 1; ; attempt++) {
        const payload = {
          answers: answersRef.current,
          used_seconds: Math.min(durationSec, Math.max(1, Math.round((Date.now() - startedAt.current) / 1000))),
          token: token || undefined,
        }
        try {
          const res = await liveExamsApi.submit(slug, payload)
          const result = { ...res, answers: payload.answers, submitted_at_local: Date.now() }
          writeResult(slug, result)
          writeRun(slug, null)
          sendingRef.current = false
          onSubmitted(result)
          return
        } catch (err) {
          const status = err?.status ?? 0
          const transient = status === 0 || status === 429 || status >= 500
          const graceOver = Date.now() + offset > endsAt + 115 * 1000
          if (!transient || graceOver) {
            setSubmitState("failed")
            setSubmitMsg(err?.message || L("Could not submit.", "জমা দেওয়া যায়নি।"))
            sendingRef.current = false
            return
          }
          setSubmitState("retrying")
          setSubmitMsg(L(`No connection. Trying again (${attempt})… Your answers are safe on this device.`, `ইন্টারনেট সংযোগ নেই। আবার চেষ্টা হচ্ছে (${num(attempt)})… আপনার উত্তর এই ডিভাইসে নিরাপদে আছে।`))
          await sleep(Math.min(10000, 1500 * attempt) + Math.random() * 1000)
        }
      }
    },
    [exam, slug, token, offset, endsAt, onSubmitted, L, num]
  )

  const onTimeUp = useCallback(() => {
    toast.info(L("Time is up. Submitting your answer sheet…", "সময় শেষ। আপনার উত্তরপত্র জমা হচ্ছে…"))
    submit()
  }, [submit, L])

  // A submit that was cut off by a refresh or a lost connection continues on its own.
  useEffect(() => {
    if (run?.pendingSubmit) submit()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const summary = sections.map((s) => {
    const a = s.items.filter((it) => answers[it.key] != null).length
    const m = s.items.filter((it) => marked[it.key]).length
    return { slug: s.slug, name: L(s.en, s.bn), answered: a, left: s.items.length - a, marked: m }
  })
  const markedCount = Object.keys(marked).length
  const isFirst = secIdx === 0 && qIdx === 0
  const isLast = secIdx === sections.length - 1 && qIdx >= section.items.length - 1
  const title = L(exam?.title, exam?.title_bn || exam?.title)

  return (
    <div className="fixed inset-0 z-[60] flex flex-col bg-muted/30 dark:bg-background">
      {/* Top bar */}
      <header className="shrink-0 border-b bg-card/95 shadow-sm backdrop-blur-md">
        <div className="mx-auto flex max-w-3xl items-center gap-2 px-3 pt-2.5 pb-2">
          <div className="min-w-0 flex-1">
            <p className="flex items-center gap-1.5 text-[0.68rem] font-bold tracking-wide text-rose-600 uppercase">
              <span className="size-1.5 animate-pulse rounded-full bg-rose-600" /> {L("Live exam", "লাইভ পরীক্ষা")}
              <span className="truncate font-semibold tracking-normal text-muted-foreground normal-case">· {title}</span>
            </p>
            <div className="mt-1 flex items-center gap-2">
              <ExamTimer endsAt={endsAt} offset={offset} onTimeUp={onTimeUp} />
              <span className="rounded-lg bg-muted px-2 py-1 text-sm font-bold tabular-nums">
                {num(answered)}/{num(total)}
              </span>
            </div>
          </div>
          <button type="button" onClick={() => setMode((m) => (m === "list" ? "single" : "list"))} className="grid size-10 shrink-0 place-items-center rounded-xl border text-muted-foreground hover:bg-muted" aria-label={mode === "list" ? L("One question at a time", "একটি করে প্রশ্ন") : L("All questions of the section", "বিভাগের সব প্রশ্ন")} title={mode === "list" ? L("One question at a time", "একটি করে প্রশ্ন") : L("List view", "তালিকা আকারে")}>
            <FontAwesomeIcon icon={mode === "list" ? faRectangleList : faList} />
          </button>
          <Button onClick={() => setConfirmOpen(true)} disabled={submitState !== "idle"} className="h-10 shrink-0 rounded-xl bg-emerald-600 px-3.5 font-bold text-white hover:bg-emerald-700">
            <FontAwesomeIcon icon={faPaperPlane} /> {L("Submit", "জমা দিন")}
          </Button>
        </div>
        {sections.length > 1 && (
          <nav ref={tabsRef} className="mx-auto flex max-w-3xl gap-1.5 overflow-x-auto px-3 pb-2.5 [scrollbar-width:none] md:flex-wrap md:justify-center" aria-label={L("Sections", "বিভাগ")}>
            {sections.map((s, i) => {
              const done = s.items.filter((it) => answers[it.key] != null).length
              const on = i === secIdx
              return (
                <button key={s.slug} data-sec={i} type="button" onClick={() => goSection(i)} className={cn("bn flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-semibold whitespace-nowrap transition-colors", on ? "border-indigo-600 bg-indigo-600 text-white shadow-sm" : "bg-background text-foreground/80 hover:border-indigo-400/60")}>
                  {L(s.en, s.bn)}
                  <span className={cn("rounded-full px-1.5 text-[0.68rem] font-bold tabular-nums", on ? "bg-white/20" : done === s.items.length ? "bg-emerald-500/15 text-emerald-700 dark:text-emerald-300" : "bg-muted text-muted-foreground")}>
                    {num(done)}/{num(s.items.length)}
                  </span>
                </button>
              )
            })}
          </nav>
        )}
      </header>

      {/* Paper */}
      <main ref={mainRef} className="flex-1 overflow-y-auto overscroll-contain">
        <div className="mx-auto max-w-3xl px-3 py-4">
          {mode === "list" ? (
            <>
              <div className="mb-3 flex items-end justify-between gap-2 px-1">
                <div>
                  <h2 className="bn text-lg font-extrabold">{L(section.en, section.bn)}</h2>
                  <p className="text-xs text-muted-foreground">
                    {L("Questions", "প্রশ্ন")} {num(section.items[0]?.no)}–{num(section.items.at(-1)?.no)}
                  </p>
                </div>
                <p className="text-xs font-semibold text-muted-foreground">{L("Tap an option to answer, tap again to clear", "উত্তর দিতে অপশনে চাপুন, আবার চাপলে মুছে যাবে")}</p>
              </div>
              <div className="space-y-3">
                {section.items.map((it) => (
                  <QuestionCard key={it.key} item={it} sectionSlug={section.slug} chosen={answers[it.key]} marked={marked[it.key]} onPick={onPick} onMark={onMark} />
                ))}
              </div>
              {secIdx < sections.length - 1 ? (
                <Button variant="outline" onClick={() => goSection(secIdx + 1)} className="bn mt-4 h-12 w-full rounded-xl text-base font-semibold">
                  {L(`Next section: ${sections[secIdx + 1].en}`, `পরের বিভাগ: ${sections[secIdx + 1].bn}`)} <FontAwesomeIcon icon={faChevronRight} />
                </Button>
              ) : (
                <Button onClick={() => setConfirmOpen(true)} disabled={submitState !== "idle"} className="mt-4 h-12 w-full rounded-xl bg-emerald-600 text-base font-bold text-white hover:bg-emerald-700">
                  <FontAwesomeIcon icon={faPaperPlane} /> {L("Finish and submit", "পরীক্ষা শেষ করে জমা দিন")}
                </Button>
              )}
            </>
          ) : (
            item && (
              <>
                <p className="mb-2 px-1 text-xs font-semibold text-muted-foreground">
                  <span className="bn">{L(section.en, section.bn)}</span> · {L("Question", "প্রশ্ন")} {num(item.no)} / {num(total)}
                </p>
                <QuestionCard item={item} sectionSlug={section.slug} chosen={answers[item.key]} marked={marked[item.key]} onPick={onPick} onMark={onMark} single />
              </>
            )
          )}
        </div>
      </main>

      {/* Bottom bar */}
      <footer className="shrink-0 border-t bg-card/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md">
        <div className="mx-auto flex max-w-3xl items-center gap-2 px-3 py-2">
          {mode === "single" && (
            <Button variant="outline" onClick={() => step(-1)} disabled={isFirst} className="h-12 flex-1 rounded-xl text-base font-semibold">
              <FontAwesomeIcon icon={faChevronLeft} /> {L("Previous", "আগের")}
            </Button>
          )}
          <Button variant="secondary" onClick={() => setPaletteOpen(true)} className={cn("h-12 rounded-xl text-base font-semibold", mode === "list" ? "flex-1" : "px-4")} aria-label={L("Question list", "প্রশ্ন তালিকা")}>
            <FontAwesomeIcon icon={faGrip} /> <span className={cn(mode === "single" && "hidden sm:inline")}>{L("Question list", "প্রশ্ন তালিকা")}</span>
            {markedCount > 0 && <span className="rounded-full bg-violet-600 px-1.5 text-[0.68rem] font-bold text-white">{num(markedCount)}</span>}
          </Button>
          {mode === "single" && (
            <Button onClick={() => (isLast ? setConfirmOpen(true) : step(1))} className={cn("h-12 flex-1 rounded-xl text-base font-semibold", isLast ? "bg-emerald-600 text-white hover:bg-emerald-700" : "bg-indigo-600 text-white hover:bg-indigo-700")}>
              {isLast ? L("Submit", "জমা দিন") : L("Next", "পরের")} <FontAwesomeIcon icon={isLast ? faPaperPlane : faChevronRight} />
            </Button>
          )}
        </div>
      </footer>

      {/* The sheet and dialog sit above the full-screen paper: their own backdrop is under it, so dim here. */}
      {(paletteOpen || confirmOpen) && <div className="fixed inset-0 z-[65] bg-black/50 animate-in fade-in-0" aria-hidden="true" />}

      {/* Palette */}
      <Sheet open={paletteOpen} onOpenChange={setPaletteOpen}>
        <SheetContent side="bottom" className="z-[70] max-h-[85dvh] gap-3 rounded-t-3xl px-4 pt-5 pb-[max(1rem,env(safe-area-inset-bottom))]">
          <SheetHeader className="p-0 text-left">
            <SheetTitle>{L("Question list", "প্রশ্ন তালিকা")}</SheetTitle>
            <SheetDescription className="flex flex-wrap gap-x-3 gap-y-1 text-xs">
              <span className="inline-flex items-center gap-1"><span className="size-3 rounded bg-indigo-600" /> {L("Answered", "উত্তর দেওয়া")} {num(answered)}</span>
              <span className="inline-flex items-center gap-1"><span className="size-3 rounded bg-muted ring-2 ring-violet-500" /> {L("Marked", "চিহ্নিত")} {num(markedCount)}</span>
              <span className="inline-flex items-center gap-1"><span className="size-3 rounded bg-muted" /> {L("Not answered", "উত্তর বাকি")} {num(total - answered)}</span>
            </SheetDescription>
          </SheetHeader>
          <div className="-mx-1 overflow-y-auto px-1 pb-1">
            {paletteOpen && <Palette sections={sections} answers={answers} marked={marked} current={mode === "single" ? item?.key : null} onJump={onJump} />}
          </div>
        </SheetContent>
      </Sheet>

      {/* Submit confirmation */}
      <Dialog open={confirmOpen} onOpenChange={setConfirmOpen}>
        <DialogContent className="z-[70] max-h-[90dvh] overflow-y-auto sm:max-w-md">
          <DialogHeader>
            <DialogTitle>{L("Submit your answer sheet?", "উত্তরপত্র জমা দেবেন?")}</DialogTitle>
            <DialogDescription>{L("After submitting you cannot change any answer.", "জমা দেওয়ার পর আর কোনো উত্তর পরিবর্তন করা যাবে না।")}</DialogDescription>
          </DialogHeader>
          <div className="overflow-hidden rounded-xl border text-sm">
            <div className="grid grid-cols-[1fr_auto_auto_auto] gap-x-3 bg-muted/60 px-3 py-2 text-xs font-semibold text-muted-foreground">
              <span>{L("Section", "বিভাগ")}</span>
              <span className="w-12 text-center">{L("Done", "উত্তর")}</span>
              <span className="w-12 text-center">{L("Left", "বাকি")}</span>
              <span className="w-12 text-center">{L("Marked", "চিহ্নিত")}</span>
            </div>
            {summary.map((s) => (
              <div key={s.slug} className="grid grid-cols-[1fr_auto_auto_auto] gap-x-3 border-t px-3 py-2 tabular-nums">
                <span className="bn truncate font-medium">{s.name}</span>
                <span className="w-12 text-center font-bold text-indigo-700 dark:text-indigo-300">{num(s.answered)}</span>
                <span className={cn("w-12 text-center", s.left ? "font-semibold text-rose-600" : "text-muted-foreground")}>{num(s.left)}</span>
                <span className={cn("w-12 text-center", s.marked ? "font-semibold text-violet-600" : "text-muted-foreground")}>{num(s.marked)}</span>
              </div>
            ))}
            <div className="grid grid-cols-[1fr_auto_auto_auto] gap-x-3 border-t bg-muted/30 px-3 py-2 font-bold tabular-nums">
              <span>{L("Total", "মোট")}</span>
              <span className="w-12 text-center">{num(answered)}</span>
              <span className="w-12 text-center">{num(total - answered)}</span>
              <span className="w-12 text-center">{num(markedCount)}</span>
            </div>
          </div>
          <DialogFooter className="gap-2 sm:gap-2">
            <Button variant="outline" onClick={() => setConfirmOpen(false)} className="h-11">
              {L("Back to the exam", "পরীক্ষায় ফিরে যান")}
            </Button>
            <Button onClick={() => submit()} disabled={submitState !== "idle"} className="h-11 bg-emerald-600 font-bold text-white hover:bg-emerald-700">
              <FontAwesomeIcon icon={faPaperPlane} /> {L("Submit finally", "চূড়ান্তভাবে জমা দিন")}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* Submitting overlay */}
      {submitState !== "idle" && (
        <div className="fixed inset-0 z-50 grid place-items-center bg-background/85 p-6 backdrop-blur-sm">
          <div className="w-full max-w-sm rounded-3xl border bg-card p-6 text-center shadow-xl">
            <span className={cn("mx-auto grid size-14 place-items-center rounded-full text-2xl", submitState === "failed" ? "bg-rose-500/10 text-rose-600" : "bg-indigo-600/10 text-indigo-600")}>
              <FontAwesomeIcon icon={submitState === "failed" ? faTriangleExclamation : faSpinner} spin={submitState !== "failed"} />
            </span>
            <p className="mt-4 text-lg font-bold">{submitState === "failed" ? L("Could not submit", "জমা দেওয়া যায়নি") : L("Submitting your answer sheet…", "উত্তরপত্র জমা হচ্ছে…")}</p>
            <p className="mt-1.5 text-sm text-muted-foreground">
              {submitMsg || L("Please keep this page open.", "অনুগ্রহ করে পেজটি খোলা রাখুন।")}
            </p>
            <p className="mt-3 inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
              <FontAwesomeIcon icon={faCircleCheck} /> {L(`${answered} answers saved on this device`, `${num(answered)}টি উত্তর এই ডিভাইসে সংরক্ষিত`)}
            </p>
            {submitState === "failed" && (
              <div className="mt-5 grid gap-2">
                {Date.now() + offset <= endsAt + 115 * 1000 && (
                  <Button onClick={() => submit()} className="h-11 bg-indigo-600 text-white hover:bg-indigo-700">
                    {L("Try again", "আবার চেষ্টা করুন")}
                  </Button>
                )}
                {Date.now() + offset < endsAt && (
                  <Button variant="outline" onClick={() => setSubmitState("idle")} className="h-11">
                    {L("Back to the exam", "পরীক্ষায় ফিরে যান")}
                  </Button>
                )}
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  )
}
