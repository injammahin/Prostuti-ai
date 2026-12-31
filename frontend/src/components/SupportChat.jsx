import { useCallback, useEffect, useRef, useState } from "react"
import { createPortal } from "react-dom"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faCheck, faCheckDouble, faChevronDown, faHeadset, faPaperPlane } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { api } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"

/** Fast polling while the chat is open, slow while it is closed (to notice an admin message). */
const OPEN_POLL = 3000
const CLOSED_POLL = 25000

function useSupportChat(enabled, open) {
  const [state, setState] = useState({ online: true, chat: null, unread: 0, readUpTo: 0 })
  const [messages, setMessages] = useState([])
  const [loaded, setLoaded] = useState(false)
  const chatId = useRef(null)
  const lastId = useRef(0)
  const unread = useRef(0)

  const apply = useCallback((data, replace) => {
    const newChat = (data.chat?.id ?? null) !== chatId.current
    chatId.current = data.chat?.id ?? null
    const incoming = data.messages || []
    setMessages((old) => {
      const base = replace || newChat ? [] : old.filter((m) => typeof m.id === "number")
      const seen = new Set(base.map((m) => m.id))
      return [...base, ...incoming.filter((m) => !seen.has(m.id))]
    })
    const maxId = incoming.reduce((max, m) => Math.max(max, m.id), replace || newChat ? 0 : lastId.current)
    lastId.current = maxId
    setState({ online: data.online, chat: data.chat, unread: data.unread || 0, readUpTo: data.read_up_to || 0 })
    setLoaded(true)
    return newChat
  }, [])

  const fetchState = useCallback(
    async (seen) => {
      const data = await api(`/support-chat?after=${lastId.current}${seen ? "&seen=1" : ""}`, { silent: true })
      // A new chat (or the first load) brings its whole history once.
      if ((data.chat?.id ?? null) !== chatId.current && lastId.current > 0) {
        lastId.current = 0
        const full = await api(`/support-chat${seen ? "?seen=1" : ""}`, { silent: true })
        apply(full, true)
        return full
      }
      apply(data, false)
      return data
    },
    [apply],
  )

  useEffect(() => {
    if (!enabled) return undefined
    let stop = false
    let timer
    const run = async () => {
      if (!document.hidden) {
        try {
          const data = await fetchState(open)
          if (!open && (data.unread || 0) > unread.current) {
            toast.info("অ্যাডমিন আপনাকে মেসেজ দিয়েছেন", { id: "support-chat-new" })
          }
          unread.current = open ? 0 : data.unread || 0
        } catch {
          // A missed poll is retried on the next one.
        }
      }
      if (!stop) timer = setTimeout(run, open ? OPEN_POLL : CLOSED_POLL)
    }
    run()
    return () => {
      stop = true
      clearTimeout(timer)
    }
  }, [enabled, open, fetchState])

  const send = useCallback(
    async (body) => {
      const temp = { id: `t${Date.now()}`, from_admin: false, body, at: new Date().toISOString(), pending: true }
      setMessages((old) => [...old, temp])
      try {
        const data = await api("/support-chat", { method: "POST", body: { body, after: lastId.current } })
        setMessages((old) => old.filter((m) => m.id !== temp.id))
        apply(data, false)
        return true
      } catch (error) {
        setMessages((old) => old.filter((m) => m.id !== temp.id))
        toast.error(error.message)
        return false
      }
    },
    [apply],
  )

  return { ...state, messages, loaded, send }
}

function clock(iso, num) {
  const d = new Date(iso)
  const h = d.getHours()
  return num(`${h % 12 || 12}:${String(d.getMinutes()).padStart(2, "0")}`) + (h < 12 ? " am" : " pm")
}

/**
 * "লাইভ সাপোর্ট": Pro students chat live with the admin. A header button (with unread count) opens the chat:
 * full screen on phones, a floating window on larger screens. Not rendered for anyone else.
 */
export default function SupportChat({ className = "" }) {
  const { user, isPro, isGuest, L } = useApp()
  const enabled = Boolean(user) && !isGuest && isPro
  const [open, setOpen] = useState(false)
  const chat = useSupportChat(enabled, open)
  if (!enabled) return null
  return (
    <>
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-label={L("Live support", "লাইভ সাপোর্ট")}
        className={cn(
          "relative inline-flex h-10 shrink-0 items-center gap-2 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 text-sm font-bold text-indigo-700 transition-colors hover:bg-indigo-100 sm:px-3.5 dark:border-indigo-400/30 dark:bg-indigo-500/10 dark:text-indigo-200",
          className,
        )}
      >
        <span className="relative">
          <FontAwesomeIcon icon={faHeadset} className="text-[1.05rem]" />
          <span className={cn("absolute -right-1 -bottom-0.5 size-2.5 rounded-full ring-2 ring-indigo-50 dark:ring-indigo-950", chat.online ? "bg-emerald-500" : "bg-slate-400")} />
        </span>
        <span className="bn hidden sm:inline">{L("Live support", "লাইভ সাপোর্ট")}</span>
        {chat.unread > 0 && !open && (
          <span className="absolute -top-1 -right-1 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[11px] font-extrabold text-white ring-2 ring-background">{chat.unread}</span>
        )}
      </button>
      {/* The header blurs its background, which would trap a fixed window inside it: the window lives on <body>. */}
      {open && createPortal(<ChatWindow chat={chat} onClose={() => setOpen(false)} />, document.body)}
    </>
  )
}

function ChatWindow({ chat, onClose }) {
  const { L, num, user } = useApp()
  const [text, setText] = useState("")
  const [sending, setSending] = useState(false)
  const scroller = useRef(null)
  const box = useRef(null)
  const status = chat.chat?.status
  const canWrite = status === "waiting" || status === "active" || chat.online

  useEffect(() => {
    const el = scroller.current
    if (el) el.scrollTop = el.scrollHeight
  }, [chat.messages.length, status])

  // Full screen on phones: the page behind must not scroll.
  useEffect(() => {
    if (!window.matchMedia("(max-width: 639px)").matches) return undefined
    const before = document.body.style.overflow
    document.body.style.overflow = "hidden"
    return () => {
      document.body.style.overflow = before
    }
  }, [])

  useEffect(() => {
    const onKey = (e) => e.key === "Escape" && onClose()
    window.addEventListener("keydown", onKey)
    return () => window.removeEventListener("keydown", onKey)
  }, [onClose])

  const submit = async () => {
    const body = text.trim()
    if (!body || sending || !canWrite) return
    setSending(true)
    setText("")
    if (box.current) box.current.style.height = ""
    const ok = await chat.send(body)
    if (!ok) setText(body)
    setSending(false)
    box.current?.focus()
  }

  const firstName = (user?.name || "").split(" ")[0]

  return (
    <div
      role="dialog"
      aria-label={L("Live support", "লাইভ সাপোর্ট")}
      className="fixed inset-0 z-[70] flex h-[100dvh] flex-col bg-background sm:inset-auto sm:top-24 sm:right-6 sm:h-[min(640px,calc(100dvh-7.5rem))] sm:w-[400px] sm:overflow-hidden sm:rounded-3xl sm:border sm:shadow-2xl sm:shadow-indigo-900/25 sm:ring-1 sm:ring-black/5"
    >
      <div className="pt-safe bg-gradient-to-br from-indigo-600 to-violet-600 text-white">
        <div className="flex items-center gap-3 px-4 py-3">
          <span className="relative grid size-11 shrink-0 place-items-center rounded-full bg-white/20 text-lg">
            <FontAwesomeIcon icon={faHeadset} />
            <span className={cn("absolute right-0 bottom-0 size-3 rounded-full ring-2 ring-indigo-600", chat.online ? "bg-emerald-400" : "bg-slate-300")} />
          </span>
          <div className="bn min-w-0 flex-1">
            <p className="font-bold leading-tight">{L("bd3schools support", "bd3schools সাপোর্ট")}</p>
            <p className="text-xs text-white/85">
              {chat.online ? L("Online · Pro priority support", "অনলাইন · Pro সদস্যদের অগ্রাধিকার সাপোর্ট") : L("Offline right now", "এখন অফলাইন")}
            </p>
          </div>
          <button type="button" onClick={onClose} aria-label={L("Close", "বন্ধ করুন")} className="grid size-10 place-items-center rounded-full hover:bg-white/15">
            <FontAwesomeIcon icon={faChevronDown} />
          </button>
        </div>
      </div>

      <div ref={scroller} className="bn flex-1 space-y-1.5 overflow-y-auto bg-slate-50 px-3 py-4 dark:bg-zinc-950">
        <Bubble mine={false}>
          {L(
            `Hi ${firstName}! As a Pro member you can talk to the admin directly. Write your question below.`,
            `স্বাগতম${firstName ? `, ${firstName}` : ""}! আপনি Pro সদস্য, তাই সরাসরি অ্যাডমিনের সাথে কথা বলতে পারবেন। আপনার প্রশ্ন নিচে লিখুন।`,
          )}
        </Bubble>
        {!chat.loaded && <p className="py-6 text-center text-xs text-muted-foreground">{L("Loading…", "লোড হচ্ছে…")}</p>}
        {chat.messages.map((m) => (
          <Bubble key={m.id} mine={!m.from_admin} time={clock(m.at, num)} tick={m.from_admin ? null : m.pending ? "sending" : m.id <= chat.readUpTo ? "read" : "sent"}>
            {m.body}
          </Bubble>
        ))}
        {status === "waiting" && (
          <div className="mx-auto my-3 max-w-[90%] rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-center dark:border-amber-400/30 dark:bg-amber-500/10">
            <p className="text-xs font-semibold text-amber-800 dark:text-amber-200">{L("Your place in the queue", "লাইনে আপনার অবস্থান")}</p>
            <p className="text-3xl leading-tight font-extrabold text-amber-700 dark:text-amber-300">#{num(chat.chat.queue_position || 1)}</p>
            <p className="mt-1 text-xs text-amber-800/90 dark:text-amber-200/90">
              {chat.chat.admin_busy
                ? L("The admin is helping someone else. Please wait, you are next in line.", "অ্যাডমিন এখন আরেকজনের সাথে কথা বলছেন। একটু অপেক্ষা করুন, আপনার পালা আসছে।")
                : L("The admin will join your chat shortly.", "অ্যাডমিন শিগগিরই আপনার চ্যাটে যুক্ত হবেন।")}
            </p>
          </div>
        )}
        {status === "closed" && (
          <p className="mx-auto my-3 max-w-[90%] rounded-xl bg-slate-200/70 px-3 py-2 text-center text-xs text-slate-600 dark:bg-white/10 dark:text-slate-300">
            {L("This chat has ended. Write again if you need anything else.", "চ্যাটটি শেষ হয়েছে। আর কিছু জানতে চাইলে আবার লিখুন।")}
          </p>
        )}
        {!canWrite && (
          <p className="mx-auto my-3 max-w-[90%] rounded-xl bg-slate-200/70 px-3 py-2 text-center text-xs text-slate-600 dark:bg-white/10 dark:text-slate-300">
            {L("The admin is offline now. Please try again a little later.", "অ্যাডমিন এখন অফলাইন। একটু পরে আবার চেষ্টা করুন।")}
          </p>
        )}
      </div>

      <div className="pb-safe border-t bg-background p-2.5">
        <div className="flex items-end gap-2">
          <textarea
            ref={box}
            rows={1}
            value={text}
            maxLength={1000}
            disabled={!canWrite}
            onChange={(e) => {
              setText(e.target.value)
              e.target.style.height = ""
              e.target.style.height = `${Math.min(e.target.scrollHeight, 128)}px`
            }}
            onKeyDown={(e) => {
              if (e.key === "Enter" && !e.shiftKey && window.matchMedia("(min-width: 640px)").matches) {
                e.preventDefault()
                submit()
              }
            }}
            placeholder={canWrite ? L("Write a message…", "মেসেজ লিখুন…") : L("Admin is offline", "অ্যাডমিন অফলাইন")}
            className="bn max-h-32 min-h-11 flex-1 resize-none rounded-3xl border bg-muted/40 px-4 py-2.5 text-[15px] outline-none focus:border-indigo-400 focus:ring-3 focus:ring-indigo-500/15 disabled:opacity-60"
          />
          <button
            type="button"
            onClick={submit}
            disabled={!text.trim() || sending || !canWrite}
            aria-label={L("Send", "পাঠান")}
            className="grid size-11 shrink-0 place-items-center rounded-full bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-600/30 transition-transform active:scale-95 disabled:opacity-40"
          >
            <FontAwesomeIcon icon={faPaperPlane} />
          </button>
        </div>
      </div>
    </div>
  )
}

function Bubble({ mine, time, tick, children }) {
  return (
    <div className={cn("flex", mine ? "justify-end" : "justify-start")}>
      <div
        className={cn(
          "max-w-[80%] rounded-3xl px-3.5 pt-2 pb-1.5 text-[15px] leading-relaxed break-words whitespace-pre-wrap shadow-sm",
          mine ? "rounded-br-md bg-gradient-to-br from-indigo-600 to-violet-600 text-white" : "rounded-bl-md border bg-white text-foreground dark:bg-zinc-900",
        )}
      >
        {children}
        {time && (
          <span className={cn("mt-0.5 flex items-center justify-end gap-1 text-[10.5px]", mine ? "text-white/75" : "text-muted-foreground")}>
            {time}
            {tick === "sending" && <span className="opacity-70">…</span>}
            {tick === "sent" && <FontAwesomeIcon icon={faCheck} />}
            {tick === "read" && <FontAwesomeIcon icon={faCheckDouble} className="text-cyan-200" />}
          </span>
        )}
      </div>
    </div>
  )
}
