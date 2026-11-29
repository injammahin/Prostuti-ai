import { useEffect, useRef, useState } from "react"
import { useNavigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faWandMagicSparkles, faXmark, faPaperPlane, faArrowRight } from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { useApp } from "@/lib/app-context"
import { aiApi } from "@/lib/api"
import { cn } from "@/lib/utils"

const ROUTE_LABELS = {
  "/app/notices": ["Open Job Notices", "চাকরির নোটিশ দেখুন"],
  "/notices": ["Open Job Notices", "চাকরির নোটিশ দেখুন"],
  "/age-calculator": ["Age & Eligibility Calculator", "বয়স ক্যালকুলেটর"],
  "/app/topic-map": ["Topic Frequency Map", "টপিক ফ্রিকোয়েন্সি ম্যাপ"],
  "/app/live-exams": ["Live Exams & Rank", "লাইভ পরীক্ষা ও র‍্যাংক"],
  "/live-exams": ["Weekly Live Exams", "সাপ্তাহিক লাইভ পরীক্ষা"],
  "/app/model-test": ["Model Tests", "মডেল টেস্ট"],
  "/app/practice": ["Practice Questions", "অনুশীলন করুন"],
  "/app/bcs-papers": ["Previous Questions", "বিগত প্রশ্ন দেখুন"],
}

function extractActionsFromText(text, L) {
  const found = []
  const seen = new Set()
  const regex = /`?(\/(?:app\/[a-z0-9/-]+|live-exam\/[a-z0-9-]+|live-exams|age-calculator|notices(?:\/[a-z0-9-]+)?|blog))`?/gi
  let match
  while ((match = regex.exec(text)) !== null) {
    const path = match[1]
    if (seen.has(path)) continue
    seen.add(path)
    const preset = ROUTE_LABELS[path]
    const label = preset
      ? L(preset[0], preset[1])
      : path.startsWith("/live-exam/")
        ? L("Open Live Exam", "লাইভ পরীক্ষা খুলুন")
        : path.startsWith("/notices/")
          ? L("View Notice", "নোটিশ দেখুন")
          : L("Open Page", "পেজ খুলুন")
    found.push({ label, to: path })
  }
  const cleanText = text
    .replace(/\s*\(`?\/[a-z0-9/-]+`?\)/gi, "")
    .replace(/`(\/[a-z0-9/-]+)`/gi, "")
    .trim()
  return { cleanText, extracted: found }
}

function formatReply(text) {
  return text.split(/(\*\*[^*]+\*\*)/g).map((part, i) => {
    if (part.startsWith("**") && part.endsWith("**")) {
      return <strong key={i}>{part.slice(2, -2)}</strong>
    }
    return <span key={i}>{part}</span>
  })
}

export default function StickyAiChat() {
  const { L, lang, user, isGuest } = useApp()
  const nav = useNavigate()
  const [open, setOpen] = useState(false)
  const [dismissed, setDismissed] = useState(() => {
    try {
      return sessionStorage.getItem("bd3schools:ai-dismissed") === "1"
    } catch {
      return false
    }
  })
  const [input, setInput] = useState("")
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState([])
  const scrollRef = useRef(null)

  // Show again when user logs in
  useEffect(() => {
    if (user && !isGuest) {
      setDismissed(false)
      try {
        sessionStorage.removeItem("bd3schools:ai-dismissed")
      } catch {}
    }
  }, [user?.id, isGuest])

  const dismiss = (e) => {
    e.stopPropagation()
    setOpen(false)
    setDismissed(true)
    try {
      sessionStorage.setItem("bd3schools:ai-dismissed", "1")
    } catch {}
  }

  useEffect(() => {
    if (open && scrollRef.current) {
      scrollRef.current.scrollTop = scrollRef.current.scrollHeight
    }
  }, [messages, open, busy])

  if (dismissed) return null

  const starters = [
    L("Latest job notices?", "সাম্প্রতিক চাকরির নোটিশ কী কী?"),
    L("Next weekly live exam?", "পরবর্তী লাইভ পরীক্ষা কবে?"),
    L("Check my govt job age eligibility", "চাকরির বয়স কীভাবে যাচাই করব?"),
  ]

  const sendMessage = async (text) => {
    const q = (text ?? input).trim()
    if (!q || busy) return
    const nextHistory = messages.slice(-8).map((m) => ({ role: m.role, text: m.text }))
    setMessages((prev) => [...prev, { role: "user", text: q }])
    if (!text) setInput("")
    setBusy(true)

    try {
      const res = await aiApi.chat({ message: q, lang, history: nextHistory })
      setMessages((prev) => [
        ...prev,
        { role: "assistant", text: res.reply, actions: res.actions || [] },
      ])
    } catch {
      setMessages((prev) => [
        ...prev,
        {
          role: "assistant",
          text: L("Sorry, I could not connect right now. Please try again in a moment.", "দুঃখিত, এই মুহূর্তে সংযোগ করা যাচ্ছে না। কিছুক্ষণ পর আবার চেষ্টা করুন।"),
          actions: [],
        },
      ])
    } finally {
      setBusy(false)
    }
  }

  const go = (to) => {
    nav(to)
    setOpen(false)
  }

  return (
    <>
      {open && (
        <div className="fixed right-4 bottom-36 z-50 flex w-[calc(100vw-2rem)] max-w-sm flex-col overflow-hidden rounded-2xl border bg-card shadow-2xl md:right-6 md:bottom-22">
          {/* Header */}
          <div className="flex items-center justify-between border-b bg-primary px-4 py-3 text-primary-foreground">
            <div className="flex items-center gap-2">
              <FontAwesomeIcon icon={faWandMagicSparkles} className="text-sm" />
              <div>
                <p className="text-sm font-bold leading-tight">{L("bd3schools AI", "bd3schools এআই")}</p>
                <p className="text-[11px] opacity-85">
                  {user && !isGuest
                    ? L(`Helping ${user.name.split(" ")[0]}`, `${user.name.split(" ")[0]}-এর জন্য সহায়ক`)
                    : L("Ask about exams, notices & prep", "পরীক্ষা, নোটিশ ও প্রস্তুতি নিয়ে জিজ্ঞাসা করুন")}
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => setOpen(false)}
              className="grid size-8 place-items-center rounded-full hover:bg-white/15"
              aria-label="Close AI chat"
            >
              <FontAwesomeIcon icon={faXmark} />
            </button>
          </div>

          {/* Messages */}
          <div ref={scrollRef} className="max-h-80 min-h-56 space-y-3 overflow-y-auto bg-muted/20 p-3.5 text-sm">
            {messages.length === 0 && (
              <div className="space-y-2.5">
                <div className="rounded-xl border bg-card p-3 text-xs leading-relaxed text-muted-foreground">
                  {L(
                    "Hi! Ask me anything about bd3schools — open job circulars, live exam dates, age calculator, BCS topic map, or your exam preparation.",
                    "হ্যালো! bd3schools সম্পর্কে যেকোনো প্রশ্ন করুন—চলমান চাকরির বিজ্ঞপ্তি, লাইভ পরীক্ষার সময়, বয়স ক্যালকুলেটর, বা বিসিএস প্রস্তুতি।"
                  )}
                </div>
                <div className="flex flex-wrap gap-1.5">
                  {starters.map((s) => (
                    <button
                      key={s}
                      type="button"
                      onClick={() => sendMessage(s)}
                      className="rounded-full border bg-card px-3 py-1 text-xs font-medium text-primary transition-colors hover:border-primary/50 hover:bg-primary/5"
                    >
                      {s}
                    </button>
                  ))}
                </div>
              </div>
            )}

            {messages.map((m, idx) => {
              const parsed = m.role === "assistant" ? extractActionsFromText(m.text, L) : { cleanText: m.text, extracted: [] }
              const actions = (m.actions && m.actions.length > 0 ? m.actions : parsed.extracted) || []

              return (
                <div key={idx} className={cn("flex", m.role === "user" ? "justify-end" : "justify-start")}>
                  <div
                    className={cn(
                      "max-w-[85%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed",
                      m.role === "user"
                        ? "rounded-br-sm bg-primary text-primary-foreground"
                        : "rounded-bl-sm border bg-card text-foreground"
                    )}
                  >
                    <div className="whitespace-pre-line">{formatReply(parsed.cleanText)}</div>
                    {actions.length > 0 && (
                      <div className="mt-2.5 flex flex-wrap gap-1.5">
                        {actions.map((a) => (
                          <button
                            key={a.to}
                            type="button"
                            onClick={() => go(a.to)}
                            className="inline-flex items-center gap-1.5 rounded-full bg-primary px-3 py-1.5 text-[11px] font-semibold text-primary-foreground transition-opacity hover:opacity-90"
                          >
                            <span>{a.label}</span>
                            <FontAwesomeIcon icon={faArrowRight} className="text-[10px]" />
                          </button>
                        ))}
                      </div>
                    )}
                  </div>
                </div>
              )
            })}

            {busy && (
              <div className="flex justify-start">
                <div className="rounded-2xl rounded-bl-sm border bg-card px-3.5 py-2 text-xs text-muted-foreground">
                  {L("Thinking…", "ভাবছি…")}
                </div>
              </div>
            )}
          </div>

          {/* Input */}
          <form
            onSubmit={(e) => {
              e.preventDefault()
              sendMessage()
            }}
            className="flex items-center gap-2 border-t bg-card p-2.5"
          >
            <Input
              value={input}
              onChange={(e) => setInput(e.target.value)}
              placeholder={L("Ask a question…", "প্রশ্ন লিখুন…")}
              className="h-9 text-sm"
            />
            <Button type="submit" size="icon" className="size-9 shrink-0" disabled={busy || !input.trim()} aria-label="Send">
              <FontAwesomeIcon icon={faPaperPlane} className="text-xs" />
            </Button>
          </form>
        </div>
      )}

      {/* Sticky Floating Trigger with dismiss cross */}
      <div className="fixed right-4 bottom-20 z-50 md:right-6 md:bottom-6">
        <div className="relative flex items-center">
          <button
            type="button"
            onClick={() => setOpen((v) => !v)}
            aria-label={L("Ask bd3schools AI", "এআই-কে জিজ্ঞাসা করুন")}
            className={cn(
              "relative flex items-center gap-2 rounded-full bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground shadow-lg transition-transform hover:scale-105 active:scale-95",
              open && "ring-4 ring-primary/25"
            )}
          >
            <FontAwesomeIcon icon={open ? faXmark : faWandMagicSparkles} />
            <span className="hidden sm:inline">{open ? L("Close", "বন্ধ") : L("Ask AI", "এআই সহায়ক")}</span>
          </button>
          {!open && (
            <button
              type="button"
              onClick={dismiss}
              aria-label={L("Hide AI chat", "এআই চ্যাট লুকান")}
              title={L("Hide for this visit", "এই ভিজিটের জন্য বন্ধ করুন")}
              className="absolute -top-1.5 -right-1.5 grid size-5 place-items-center rounded-full border border-border bg-card text-[10px] text-muted-foreground shadow-sm transition-colors hover:bg-destructive hover:text-destructive-foreground"
            >
              <FontAwesomeIcon icon={faXmark} />
            </button>
          )}
        </div>
      </div>
    </>
  )
}
