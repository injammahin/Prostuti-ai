import { useEffect, useState } from "react"
import { useLocation } from "react-router"
import { isBusy } from "@/components/Feedback"
import { loadSettings } from "@/lib/site-settings"
import { PUSH_TOPICS, pushSupport, refreshSubscription, savedTopics, subscribe, unsubscribe } from "@/lib/push"
import { cn } from "@/lib/utils"

/*
 * The notification opt-in: a small card (never the browser's own prompt on arrival) shown on notice and blog pages
 * after 20 seconds, or on any page from the third page of a visit. "এখন না" hides it for 7 days. The footer's
 * "🔔 নোটিফিকেশন" button opens it any time to change topics or turn notifications off.
 */
const OPEN_EVENT = "bd3schools:push-open"
const LATER_KEY = "bd3schools:push-later"
const VIEWS_KEY = "bd3schools:push-views"
const LATER_DAYS = 7

export const openPushSettings = () => window.dispatchEvent(new Event(OPEN_EVENT))

const snoozed = () => Number(localStorage.getItem(LATER_KEY) || 0) > Date.now()
const wantsTopicPages = (pathname) => /^\/(notices|blog)\//.test(pathname)

export function PushPrompt() {
  const { pathname } = useLocation()
  const [ready, setReady] = useState(false)
  const [open, setOpen] = useState(false)
  const [manual, setManual] = useState(false)
  const [topics, setTopics] = useState(() => savedTopics() || ["bcs", "daily", "results"])
  const [state, setState] = useState("idle") // idle | busy | on | blocked

  useEffect(() => {
    loadSettings().then((settings) => setReady(Boolean(settings?.push_key)))
    refreshSubscription()
    const show = () => {
      setManual(true)
      setTopics(savedTopics() || ["bcs", "daily", "results"])
      setState("idle")
      setOpen(true)
    }
    window.addEventListener(OPEN_EVENT, show)
    return () => window.removeEventListener(OPEN_EVENT, show)
  }, [])

  // Offer it by itself only to someone who hasn't decided yet, and never during a quiz or exam.
  useEffect(() => {
    if (!ready || open || savedTopics() || snoozed() || pushSupport() !== "ok" || Notification.permission !== "default" || isBusy(pathname)) return
    const views = Number(sessionStorage.getItem(VIEWS_KEY) || 0) + 1
    sessionStorage.setItem(VIEWS_KEY, String(views))
    const delay = wantsTopicPages(pathname) ? 20000 : views >= 3 ? 8000 : null
    if (delay === null) return
    const timer = setTimeout(() => {
      setManual(false)
      setOpen(true)
    }, delay)
    return () => clearTimeout(timer)
  }, [pathname, ready, open])

  if (!open || (!manual && isBusy(pathname))) return null

  const support = pushSupport()
  const subscribed = Boolean(savedTopics())
  const toggle = (key) => setTopics((list) => (list.includes(key) ? list.filter((item) => item !== key) : [...list, key]))
  const later = () => {
    if (!subscribed) localStorage.setItem(LATER_KEY, String(Date.now() + LATER_DAYS * 86400000))
    setOpen(false)
  }
  const turnOn = async () => {
    setState("busy")
    const on = await subscribe(topics).catch(() => false)
    setState(on ? "on" : pushSupport() === "denied" ? "blocked" : "idle")
    if (on) setTimeout(() => setOpen(false), 2500)
  }
  const turnOff = async () => {
    setState("busy")
    await unsubscribe().catch(() => {})
    setState("idle")
    setOpen(false)
  }

  return (
    <div className="bn no-print fixed inset-x-3 bottom-20 z-[70] sm:inset-x-auto sm:right-4 sm:bottom-4 sm:w-[22rem]" role="dialog" aria-label="নোটিফিকেশন">
      <div className="relative rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl">
        <button type="button" onClick={later} className="absolute top-2 right-2 z-10 grid size-8 place-items-center rounded-full text-slate-500 hover:bg-slate-100" aria-label="বন্ধ করুন">✕</button>
        {state === "on" ? (
          <p className="py-3 text-center font-bold text-emerald-700">✓ নোটিফিকেশন চালু হয়েছে</p>
        ) : support === "ios-install" ? (
          <p className="pr-6 text-sm text-slate-700">iPhone-এ নোটিফিকেশন পেতে আগে Safari-র Share (⬆️) → <b>Add to Home Screen</b> দিয়ে bd3schools যোগ করুন, তারপর সেখান থেকে খুলে চালু করুন।</p>
        ) : support !== "ok" || state === "blocked" ? (
          <p className="pr-6 text-sm text-slate-700">এই ব্রাউজারে নোটিফিকেশন বন্ধ করা আছে। ব্রাউজারের সেটিংস → Site settings → Notifications থেকে bd3schools-কে Allow করুন।</p>
        ) : (
          <>
            <p className="pr-6 font-extrabold text-slate-900">🔔 নতুন বিজ্ঞপ্তি ও ফলাফল সবার আগে পান</p>
            <p className="mt-1 text-xs text-slate-500">যেগুলো চান বেছে নিন — দিনে সর্বোচ্চ ৩টি, যেকোনো সময় বন্ধ করা যায়।</p>
            <div className="mt-3 flex flex-wrap gap-1.5">
              {PUSH_TOPICS.map(([key, label]) => (
                <button key={key} type="button" onClick={() => toggle(key)} aria-pressed={topics.includes(key)} className={cn("rounded-full border px-2.5 py-1 text-xs font-semibold", topics.includes(key) ? "border-slate-900 bg-slate-900 text-white" : "border-slate-200 text-slate-600 hover:border-slate-400")}>
                  {label}
                </button>
              ))}
            </div>
            <div className="mt-4 flex gap-2">
              {subscribed ? (
                <button type="button" onClick={turnOff} disabled={state === "busy"} className="flex-1 rounded-full border border-slate-300 py-2.5 text-sm font-semibold text-slate-600">বন্ধ করুন</button>
              ) : (
                <button type="button" onClick={later} className="flex-1 rounded-full border border-slate-300 py-2.5 text-sm font-semibold text-slate-600">এখন না</button>
              )}
              <button type="button" onClick={turnOn} disabled={!topics.length || state === "busy"} className="flex-[2] rounded-full bg-slate-900 py-2.5 text-sm font-bold text-white disabled:opacity-40">
                {subscribed ? "সংরক্ষণ করুন" : "চালু করুন"}
              </button>
            </div>
          </>
        )}
      </div>
    </div>
  )
}
