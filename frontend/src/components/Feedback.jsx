import { useEffect, useRef, useState } from "react"
import { useLocation } from "react-router"
import { siteApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { loadSettings } from "@/lib/site-settings"
import { cn } from "@/lib/utils"

const store = {
  get: (key) => {
    try {
      return localStorage.getItem(`bd3schools:${key}`)
    } catch {
      return null
    }
  },
  set: (key, value) => {
    try {
      localStorage.setItem(`bd3schools:${key}`, String(value))
    } catch {
      // Private mode: the visitor may be asked again, nothing breaks.
    }
  },
}

/** Pages where nothing may interrupt: quizzes, exams and practice. */
const BUSY = [/^\/daily/, /^\/live-exam\//, /^\/app\/(practice|model-test|test|exam|live|session|daily|flashcards|mistakes|written)/, /^\/uni\/.+\/(practice|test|exam)/, /^\/login/, /^\/signup/, /^\/onboarding/]
export const isBusy = (pathname) => BUSY.some((rule) => rule.test(pathname))

function Stars({ value, onChange, size = "text-3xl" }) {
  const [hover, setHover] = useState(0)
  return (
    <div className="flex justify-center gap-1" onMouseLeave={() => setHover(0)} role="radiogroup" aria-label="Rating">
      {[1, 2, 3, 4, 5].map((star) => (
        <button
          key={star}
          type="button"
          role="radio"
          aria-checked={value === star}
          aria-label={`${star}`}
          onMouseEnter={() => setHover(star)}
          onClick={() => onChange(star)}
          className={cn(size, "leading-none transition hover:scale-110", (hover || value) >= star ? "text-amber-400" : "text-slate-300")}
        >
          ★
        </button>
      ))}
    </div>
  )
}

/** A hidden field: people never see it, bots fill it in, and the server then refuses the message. */
const Honeypot = ({ value, onChange }) => (
  <input type="text" name="website" value={value} onChange={(e) => onChange(e.target.value)} tabIndex={-1} autoComplete="off" aria-hidden="true" className="absolute -left-[9999px] h-0 w-0 opacity-0" />
)

const textarea = "w-full rounded-xl border border-slate-300 bg-white p-3 text-sm text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"

function useSend() {
  const [state, setState] = useState("idle") // idle | sending | done | error
  const send = async (body) => {
    setState("sending")
    try {
      await siteApi.sendFeedback(body)
      setState("done")
      return true
    } catch {
      setState("error")
      return false
    }
  }
  return [state, send]
}

const STAR_WORDS = ["", "খুব খারাপ", "ভালো না", "মোটামুটি", "ভালো", "অসাধারণ!"]

/* ------------------------------------------------------------------ */
/* 1. "Was this page helpful?" under public pages                      */
/* ------------------------------------------------------------------ */
export function PageHelpful({ className, english = false }) {
  const { pathname } = useLocation()
  const t = (en, bn) => (english ? en : bn)
  const [vote, setVote] = useState(null)
  const [text, setText] = useState("")
  const [trap, setTrap] = useState("")
  const [state, send] = useSend()
  const voted = store.get(`helpful:${pathname}`)

  useEffect(() => {
    setVote(null)
    setText("")
  }, [pathname])

  const choose = (helpful) => {
    setVote(helpful)
    store.set(`helpful:${pathname}`, helpful ? 1 : 0)
    if (helpful) send({ kind: "page", helpful: true, website: trap })
  }

  if (voted !== null && vote === null) return null

  return (
    <section className={cn(english ? "lang-en" : "bn", "no-print mx-auto max-w-3xl px-4", className)} aria-label={t("Was this page helpful?", "এই পাতাটি কি কাজে লেগেছে?")}>
      <div className="rounded-2xl border border-slate-200 bg-white p-5 text-center shadow-sm">
        {vote === null ? (
          <>
            <p className="font-bold text-slate-900">{t("Was this page helpful?", "এই পাতাটি কি কাজে লেগেছে?")}</p>
            <div className="mt-3 flex justify-center gap-3">
              <button type="button" onClick={() => choose(true)} className="rounded-full border border-slate-300 px-5 py-2 text-sm font-semibold hover:border-emerald-400 hover:bg-emerald-50">{t("👍 Yes", "👍 হ্যাঁ")}</button>
              <button type="button" onClick={() => choose(false)} className="rounded-full border border-slate-300 px-5 py-2 text-sm font-semibold hover:border-rose-300 hover:bg-rose-50">{t("👎 No", "👎 না")}</button>
            </div>
          </>
        ) : vote || state === "done" ? (
          <p className="font-semibold text-emerald-700">{t("Thank you. Your answer helps us improve this page.", "ধন্যবাদ! আপনার মতামত আমাদের উন্নত করতে সাহায্য করবে। 💚")}</p>
        ) : (
          <form
            onSubmit={(e) => {
              e.preventDefault()
              send({ kind: "page", helpful: false, message: text || undefined, website: trap })
            }}
            className="relative space-y-3 text-left"
          >
            <label className="block text-sm font-bold text-slate-900" htmlFor="helpful-text">{t("What is wrong or missing? (optional)", "কী ভুল বা কী নেই? (ঐচ্ছিক)")}</label>
            <textarea id="helpful-text" rows={3} maxLength={2000} value={text} onChange={(e) => setText(e.target.value)} className={textarea} placeholder={t("For example, a fee that has changed", "যেমন: তারিখটি ভুল, অমুক তথ্য নেই…")} />
            <Honeypot value={trap} onChange={setTrap} />
            <div className="flex items-center justify-end gap-3">
              {state === "error" && <span className="text-xs text-rose-600">{t("That did not go through. Please try again.", "পাঠানো যায়নি, আবার চেষ্টা করুন।")}</span>}
              <button type="submit" disabled={state === "sending"} className="rounded-full bg-slate-900 px-5 py-2 text-sm font-bold text-white hover:bg-slate-700 disabled:opacity-60">{t("Send", "পাঠান")}</button>
            </div>
          </form>
        )}
      </div>
    </section>
  )
}

/* ------------------------------------------------------------------ */
/* 2. Floating "মতামত দিন" button on every page                         */
/* ------------------------------------------------------------------ */
const CATEGORIES = [
  ["bug", "🐞 সমস্যা / কাজ করছে না"],
  ["wrong", "⚠️ ভুল তথ্য"],
  ["suggestion", "💡 পরামর্শ"],
  ["praise", "💚 প্রশংসা"],
]

function Modal({ onClose, children, label }) {
  useEffect(() => {
    const onKey = (e) => e.key === "Escape" && onClose()
    window.addEventListener("keydown", onKey)
    return () => window.removeEventListener("keydown", onKey)
  }, [onClose])
  return (
    <div className="bn fixed inset-0 z-[80] flex items-end justify-center bg-slate-950/40 p-3 backdrop-blur-sm sm:items-center" role="dialog" aria-modal="true" aria-label={label} onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div className="relative w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        {children}
        <button type="button" onClick={onClose} className="absolute top-3 right-3 z-10 grid size-9 place-items-center rounded-full text-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" aria-label="বন্ধ করুন">✕</button>
      </div>
    </div>
  )
}

export function FeedbackButton({ className = "bottom-4" }) {
  const { pathname } = useLocation()
  const [open, setOpen] = useState(false)
  const [category, setCategory] = useState("suggestion")
  const [rating, setRating] = useState(0)
  const [text, setText] = useState("")
  const [email, setEmail] = useState("")
  const [trap, setTrap] = useState("")
  const [state, send] = useSend()
  const [hidden, setHidden] = useState(() => {
    try {
      return sessionStorage.getItem("bd3schools:feedback-dismissed") === "1"
    } catch {
      return false
    }
  })

  if (isBusy(pathname)) return null

  // The cross hides the button for this visit; it is back on the next visit.
  const hide = () => {
    setHidden(true)
    try {
      sessionStorage.setItem("bd3schools:feedback-dismissed", "1")
    } catch {
      // Private mode: hidden until the page is reloaded.
    }
  }

  const close = () => {
    setOpen(false)
    if (state === "done") {
      setText("")
      setEmail("")
      setRating(0)
    }
  }

  return (
    <>
      {!hidden && (
        <div className={cn("bn no-print fixed left-4 z-40", className)}>
          <button type="button" onClick={() => setOpen(true)} className="rounded-full border border-slate-200 bg-white/95 px-4 py-2.5 text-sm font-bold text-slate-800 shadow-lg backdrop-blur hover:border-slate-400">
            💬 মতামত দিন
          </button>
          <button
            type="button"
            onClick={hide}
            aria-label="মতামত বাটন লুকান"
            title="এই ভিজিটের জন্য বন্ধ করুন"
            className="absolute -top-2 -right-2 grid size-6 place-items-center rounded-full border border-slate-200 bg-white text-[10px] leading-none text-slate-500 shadow-sm transition-colors hover:bg-rose-500 hover:text-white"
          >
            ✕
          </button>
        </div>
      )}
      {open && (
        <Modal onClose={close} label="মতামত দিন">
          {state === "done" ? (
            <div className="py-6 text-center">
              <p className="text-4xl">💚</p>
              <p className="mt-3 text-lg font-extrabold text-slate-900">ধন্যবাদ!</p>
              <p className="mt-1 text-sm text-slate-600">আপনার মতামত পৌঁছে গেছে। ইমেইল দিলে আমরা উত্তর দেব।</p>
            </div>
          ) : (
            <form
              onSubmit={(e) => {
                e.preventDefault()
                if (text.trim().length >= (rating ? 5 : 3)) send({ kind: "feedback", category, rating: rating || undefined, message: text, email: email || undefined, website: trap })
              }}
              className="relative space-y-4"
            >
              <div>
                <p className="text-lg font-extrabold text-slate-900">মতামত দিন</p>
                <p className="text-sm text-slate-500">কোনো সমস্যা, ভুল তথ্য বা নতুন কিছুর পরামর্শ — জানান।</p>
              </div>
              <div className="grid grid-cols-2 gap-2">
                {CATEGORIES.map(([key, label]) => (
                  <button key={key} type="button" onClick={() => setCategory(key)} className={cn("rounded-xl border px-3 py-2 text-left text-sm font-semibold", category === key ? "border-slate-900 bg-slate-900 text-white" : "border-slate-200 text-slate-700 hover:border-slate-400")}>
                    {label}
                  </button>
                ))}
              </div>
              <div className="rounded-2xl bg-amber-50/70 px-3 py-3 text-center">
                <p className="text-sm font-semibold text-slate-700">bd3schools-কে রেটিং দিন <span className="font-normal text-slate-500">(ঐচ্ছিক)</span></p>
                <div className="mt-1.5">
                  <Stars value={rating} onChange={(star) => setRating(star === rating ? 0 : star)} />
                </div>
                <p className="h-5 text-sm font-semibold text-amber-700">{STAR_WORDS[rating]}</p>
              </div>
              <textarea rows={4} required minLength={rating ? 5 : 3} maxLength={2000} value={text} onChange={(e) => setText(e.target.value)} className={textarea} placeholder={rating ? "কেন এই রেটিং দিলেন? কারণ লিখুন (আবশ্যক)…" : "বিস্তারিত লিখুন…"} aria-label="আপনার মতামত" />
              <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} className={textarea} placeholder="ইমেইল (উত্তর চাইলে — ঐচ্ছিক)" aria-label="ইমেইল" />
              <Honeypot value={trap} onChange={setTrap} />
              {state === "error" && <p className="text-xs text-rose-600">পাঠানো যায়নি। একটু পরে আবার চেষ্টা করুন।</p>}
              <button type="submit" disabled={state === "sending"} className="w-full rounded-full bg-slate-900 py-3 text-sm font-bold text-white hover:bg-slate-700 disabled:opacity-60">{state === "sending" ? "পাঠানো হচ্ছে…" : "পাঠান"}</button>
            </form>
          )}
        </Modal>
      )}
    </>
  )
}

/* ------------------------------------------------------------------ */
/* 3. "How was today's test?" after a test — at most once a week        */
/* ------------------------------------------------------------------ */
const WEEK = 7 * 24 * 60 * 60 * 1000

export function ExamRating({ context, className }) {
  const [shown] = useState(() => Date.now() - Number(store.get("exam-rated") || 0) > WEEK)
  const [rating, setRating] = useState(0)
  const [text, setText] = useState("")
  const [state, send] = useSend()

  if (!shown) return null

  const submit = (stars, message) => {
    store.set("exam-rated", Date.now())
    send({ kind: "exam", rating: stars, message: message || undefined, context })
  }

  return (
    <div className={cn("bn rounded-2xl border border-amber-200 bg-amber-50/60 p-5 text-center", className)}>
      {state === "done" ? (
        <p className="font-semibold text-emerald-700">ধন্যবাদ! আপনার রেটিং আমাদের পরীক্ষাগুলো আরও ভালো করতে সাহায্য করবে। 💚</p>
      ) : (
        <>
          <p className="font-bold text-slate-900">আজকের পরীক্ষা কেমন লাগলো?</p>
          <div className="mt-2">
            <Stars value={rating} onChange={setRating} />
          </div>
          {rating > 0 && (
            <div className="mt-3 space-y-2 text-left">
              <p className="text-center text-sm font-semibold text-amber-700">{STAR_WORDS[rating]}</p>
              <input value={text} onChange={(e) => setText(e.target.value)} maxLength={2000} className={textarea} placeholder="কেন এই রেটিং? কারণ লিখুন (আবশ্যক)" aria-label="মন্তব্য" required minLength={5} />
              <button type="button" onClick={() => submit(rating, text.trim())} disabled={text.trim().length < 5 || state === "sending"} className="w-full rounded-full bg-slate-900 py-2.5 text-sm font-bold text-white hover:bg-slate-700 disabled:opacity-60">পাঠান</button>
            </div>
          )}
        </>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */
/* 4. The site review popup after 10 minutes (turned on by the admin)   */
/* ------------------------------------------------------------------ */
const POPUP_AFTER_MS = 10 * 60 * 1000

export function ReviewPopup({ english = false }) {
  const t = (en, bn) => (english ? en : bn)
  const { pathname } = useLocation()
  const { user, isPro } = useApp()
  // An account asked once (on any device) is never asked again; Pro students get their own one-time Pro review request.
  const skip = Boolean(user?.site_review_done) || isPro
  const [round, setRound] = useState(null)
  const [open, setOpen] = useState(false)
  const [rating, setRating] = useState(0)
  const [text, setText] = useState("")
  const [trap, setTrap] = useState("")
  const [state, send] = useSend()
  const busy = useRef(isBusy(pathname))
  busy.current = isBusy(pathname)

  useEffect(() => {
    loadSettings().then((settings) => {
      const current = settings?.review_prompt
      if (current && !store.get("review-done") && store.get("review-round") !== String(current)) setRound(current)
    })
  }, [])

  // Count the time the visitor actually spends on the site (visible tab), across pages, within this visit.
  useEffect(() => {
    if (!round || open || skip) return
    const tick = setInterval(() => {
      if (document.visibilityState !== "visible") return
      const spent = Number(sessionStorage.getItem("bd3schools:time-on-site") || 0) + 5000
      sessionStorage.setItem("bd3schools:time-on-site", String(spent))
      if (spent >= POPUP_AFTER_MS && !busy.current) {
        // Counted as asked the moment it opens, however it is closed, here and on the account.
        store.set("review-done", 1)
        siteApi.promptSeen("site-review")
        setOpen(true)
      }
    }, 5000)
    return () => clearInterval(tick)
  }, [round, open, skip])

  if (!open) return null

  // Sending a review, "Later" or closing: this browser is never asked again.
  const finish = () => {
    store.set("review-done", 1)
    setOpen(false)
  }

  return (
    <Modal onClose={finish} label={t("Rate bd3schools", "bd3schools রেটিং দিন")}>
      {state === "done" ? (
        <div className="py-6 text-center">
          <p className="text-4xl">💚</p>
          <p className="mt-3 text-lg font-extrabold text-slate-900">{t("Thank you!", "অনেক ধন্যবাদ!")}</p>
          <p className="mt-1 text-sm text-slate-600">{t("Your review helps us make the website better.", "আপনার রিভিউ আমাদের আরও ভালো করতে সাহায্য করবে।")}</p>
          <button type="button" onClick={finish} className="mt-5 rounded-full bg-slate-900 px-6 py-2.5 text-sm font-bold text-white">{t("Close", "ঠিক আছে")}</button>
        </div>
      ) : (
        <form
          onSubmit={(e) => {
            e.preventDefault()
            if (!rating || text.trim().length < 5) return
            store.set("review-round", round)
            store.set("review-done", 1)
            send({ kind: "site", rating, message: text || undefined, website: trap })
          }}
          className="relative space-y-4 text-center"
        >
          <div className="mx-auto grid size-14 place-items-center rounded-2xl bg-amber-50 text-3xl">⭐</div>
          <div>
            <p className="text-xl font-extrabold text-slate-900">{t("How do you like bd3schools?", "bd3schools কেমন লাগছে?")}</p>
            <p className="mt-1 text-sm text-slate-500">{t("Your rating and a short reason tell us what to improve.", "আপনার রেটিং ও মতামত আমাদের আরও ভালো করতে সাহায্য করবে। মাত্র ১০ সেকেন্ড লাগবে।")}</p>
          </div>
          <Stars value={rating} onChange={setRating} size="text-4xl" />
          <p className="h-5 text-sm font-semibold text-amber-700">{english ? ["", "Very bad", "Not good", "Okay", "Good", "Excellent"][rating] : STAR_WORDS[rating]}</p>
          <textarea rows={3} maxLength={2000} value={text} onChange={(e) => setText(e.target.value)} className={textarea} placeholder={t("What do you like, and what should we improve? (required)", "কী ভালো লাগে, কী উন্নত করা দরকার? কারণ লিখুন (আবশ্যক)")} aria-label="রিভিউ" required minLength={5} />
          <Honeypot value={trap} onChange={setTrap} />
          {state === "error" && <p className="text-xs text-rose-600">{t("That did not go through. Please try again.", "পাঠানো যায়নি। আবার চেষ্টা করুন।")}</p>}
          <div className="flex gap-3">
            <button type="button" onClick={finish} className="flex-1 rounded-full border border-slate-300 py-3 text-sm font-semibold text-slate-600 hover:border-slate-400">{t("Not now", "পরে")}</button>
            <button type="submit" disabled={!rating || text.trim().length < 5 || state === "sending"} className="flex-[2] rounded-full bg-slate-900 py-3 text-sm font-bold text-white hover:bg-slate-700 disabled:opacity-40">{t("Send review", "রিভিউ পাঠান")}</button>
          </div>
        </form>
      )}
    </Modal>
  )
}

/** Time on the site before the one-time Pro review request opens. */
const PRO_REVIEW_AFTER_MS = 40000

/**
 * Asks a Pro student once, after 3 days of Pro (the server decides), how Pro is. It is marked as asked on the account
 * the moment it opens, so closing it, "later" or sending a review all end it for good, on every device.
 */
export function ProReviewPrompt() {
  const { pathname } = useLocation()
  const { user, set } = useApp()
  const due = Boolean(user?.pro_review_due)
  const [open, setOpen] = useState(false)
  const [rating, setRating] = useState(0)
  const [text, setText] = useState("")
  const [anonymous, setAnonymous] = useState(false)
  const [trap, setTrap] = useState("")
  const [state, send] = useSend()
  const busy = useRef(isBusy(pathname))
  busy.current = isBusy(pathname)

  useEffect(() => {
    if (!due || open || store.get(`pro-review-asked-${user?.id}`)) return
    const timer = setInterval(() => {
      if (document.visibilityState !== "visible" || busy.current) return
      const spent = Number(sessionStorage.getItem("bd3schools:pro-review-time") || 0) + 5000
      sessionStorage.setItem("bd3schools:pro-review-time", String(spent))
      if (spent < PRO_REVIEW_AFTER_MS) return
      store.set(`pro-review-asked-${user?.id}`, 1)
      siteApi.promptSeen("pro-review")
      setOpen(true)
    }, 5000)
    return () => clearInterval(timer)
  }, [due, open, user?.id])

  if (!open) return null

  const finish = () => {
    setOpen(false)
    if (user) set({ user: { ...user, pro_review_due: false } })
  }
  const firstName = (user?.name || "").split(" ")[0]

  return (
    <Modal onClose={finish} label="Pro রিভিউ">
      {state === "done" ? (
        <div className="py-6 text-center">
          <p className="text-4xl">💜</p>
          <p className="mt-3 text-lg font-extrabold text-slate-900">অনেক ধন্যবাদ!</p>
          <p className="mt-1 text-sm text-slate-600">আপনার মতামত অন্য শিক্ষার্থীদের সিদ্ধান্ত নিতে সাহায্য করবে।</p>
          <button type="button" onClick={finish} className="mt-5 rounded-full bg-slate-900 px-6 py-2.5 text-sm font-bold text-white">ঠিক আছে</button>
        </div>
      ) : (
        <form
          onSubmit={(e) => {
            e.preventDefault()
            if (!rating || text.trim().length < 5) return
            send({ kind: "pro", rating, message: text.trim(), context: "pro-review-prompt", display_name: anonymous ? "Pro সদস্য" : undefined, website: trap })
          }}
          className="relative space-y-4 text-center"
        >
          <div className="mx-auto grid size-14 place-items-center rounded-2xl bg-indigo-50 text-3xl">👑</div>
          <div>
            <p className="text-xl font-extrabold text-slate-900">{firstName ? `${firstName}, Pro কেমন লাগছে?` : "Pro কেমন লাগছে?"}</p>
            <p className="mt-1 text-sm text-slate-500">এই প্রশ্ন শুধু একবারই করা হবে। ভালো-মন্দ যা মনে হয় সৎভাবে লিখুন।</p>
          </div>
          <Stars value={rating} onChange={setRating} size="text-4xl" />
          <p className="h-5 text-sm font-semibold text-amber-700">{STAR_WORDS[rating]}</p>
          <textarea rows={3} maxLength={2000} value={text} onChange={(e) => setText(e.target.value)} className={textarea} placeholder="Pro-তে কী কাজে লাগছে, কী আরও ভালো হওয়া দরকার?" aria-label="রিভিউ" required minLength={5} />
          <label className="flex items-start gap-2 text-left text-xs text-slate-600">
            <input type="checkbox" checked={anonymous} onChange={(e) => setAnonymous(e.target.checked)} className="mt-0.5" />
            <span>Pro পেজে রিভিউ দেখানো হলে আমার নামের বদলে শুধু "Pro সদস্য" লিখুন</span>
          </label>
          <Honeypot value={trap} onChange={setTrap} />
          {state === "error" && <p className="text-xs text-rose-600">পাঠানো যায়নি। আবার চেষ্টা করুন।</p>}
          <div className="flex gap-3">
            <button type="button" onClick={finish} className="flex-1 rounded-full border border-slate-300 py-3 text-sm font-semibold text-slate-600 hover:border-slate-400">এখন না</button>
            <button type="submit" disabled={!rating || text.trim().length < 5 || state === "sending"} className="flex-[2] rounded-full bg-gradient-to-r from-indigo-600 to-violet-600 py-3 text-sm font-bold text-white disabled:opacity-40">রিভিউ পাঠান</button>
          </div>
        </form>
      )}
    </Modal>
  )
}
