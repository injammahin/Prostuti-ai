import { useState } from "react"
import { useLocation } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBell, faCircleCheck, faEnvelopeOpenText, faLock } from "@fortawesome/free-solid-svg-icons"
import GoogleButton from "@/components/GoogleButton"
import { subscribeApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { useGoogleSignIn } from "@/lib/use-google-sign-in"
import { cn } from "@/lib/utils"

const DONE_KEY = "bd3schools:newsletter"

const EXAMS = [
  ["bcs", "BCS", "বিসিএস"],
  ["bank", "Bank", "ব্যাংক"],
  ["primary", "Primary", "প্রাথমিক"],
  ["ntrca", "NTRCA", "এনটিআরসিএ"],
  ["admission", "Admission", "ভর্তি"],
  ["other", "Other jobs", "অন্যান্য চাকরি"],
]

const PERKS = [
  ["New job circulars the day they come out", "নতুন চাকরির বিজ্ঞপ্তি প্রকাশের দিনই"],
  ["Exam dates, admit cards and results", "পরীক্ষার তারিখ, প্রবেশপত্র ও ফলাফল"],
  ["Weekly current affairs every Sunday", "প্রতি রবিবার সাপ্তাহিক সাম্প্রতিক বিষয়াবলি"],
]

const wasDone = () => {
  try {
    return Boolean(localStorage.getItem(DONE_KEY))
  } catch {
    return false
  }
}

/**
 * "Get updates by email" for guests at the end of every public page, with Google sign-up next to it.
 * Students with an account never see it: their email is already known.
 */
export default function GuestNewsletter({ className }) {
  const { isGuest, L } = useApp()
  const { pathname } = useLocation()
  const signIn = useGoogleSignIn()
  const [email, setEmail] = useState("")
  const [exam, setExam] = useState("")
  const [trap, setTrap] = useState("")
  const [state, setState] = useState(() => (wasDone() ? "done" : "idle")) // idle | sending | done | error

  if (!isGuest) return null

  const submit = async (e) => {
    e.preventDefault()
    setState("sending")
    try {
      await subscribeApi.subscribe({ email: email.trim(), exam: exam || undefined, source: pathname, website: trap })
      localStorage.setItem(DONE_KEY, "1")
      setState("done")
    } catch {
      setState("error")
    }
  }

  return (
    <section className={cn("no-print mx-auto max-w-6xl px-4", className)} aria-labelledby="newsletter-title">
      <div className="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-[#123f6b] via-[#1b63a8] to-[#2b86c9] p-6 text-white shadow-xl sm:p-8 md:p-10">
        <div className="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full bg-white/10 blur-2xl" aria-hidden="true" />
        <div className="pointer-events-none absolute -bottom-28 -left-20 size-72 rounded-full bg-amber-300/20 blur-3xl" aria-hidden="true" />

        <div className="relative grid items-center gap-8 lg:grid-cols-[1.1fr_1fr]">
          <div>
            <span className="inline-flex items-center gap-2 rounded-full bg-amber-400 px-3 py-1 text-xs font-extrabold text-slate-900">
              <FontAwesomeIcon icon={faBell} /> {L("Free · no spam", "সম্পূর্ণ ফ্রি · কোনো স্প্যাম নয়")}
            </span>
            <h2 id="newsletter-title" className="mt-4 text-2xl leading-snug font-extrabold md:text-[2rem]">
              {L("Never miss a circular or an exam date again", "কোনো বিজ্ঞপ্তি বা পরীক্ষার তারিখ আর মিস হবে না")}
            </h2>
            <p className="mt-2 text-white/80">{L("Get the important updates in your inbox, picked for the exam you are preparing for.", "আপনি যে পরীক্ষার প্রস্তুতি নিচ্ছেন, সেই অনুযায়ী গুরুত্বপূর্ণ আপডেট সরাসরি ইমেইলে পান।")}</p>
            <ul className="mt-5 space-y-2">
              {PERKS.map(([en, bn]) => (
                <li key={en} className="flex items-start gap-2.5">
                  <FontAwesomeIcon icon={faCircleCheck} className="mt-1 text-amber-300" />
                  <span>{L(en, bn)}</span>
                </li>
              ))}
            </ul>
          </div>

          <div className="rounded-3xl bg-white p-5 text-slate-900 shadow-2xl sm:p-6">
            {state === "done" ? (
              <div className="text-center">
                <span className="mx-auto grid size-14 place-items-center rounded-2xl bg-emerald-50 text-2xl text-emerald-600">
                  <FontAwesomeIcon icon={faEnvelopeOpenText} />
                </span>
                <p className="mt-3 text-lg font-extrabold">{L("You're on the list! 🎉", "আপনি তালিকায় আছেন! 🎉")}</p>
                <p className="mt-1 text-sm text-slate-600">{L("Now save your progress too: make a free account in one tap.", "এবার আপনার অগ্রগতিও সেভ রাখুন: এক ট্যাপে ফ্রি অ্যাকাউন্ট খুলুন।")}</p>
                <div className="mt-4">
                  <GoogleButton onCredential={signIn} text="signup_with" />
                </div>
              </div>
            ) : (
              <form onSubmit={submit} className="relative space-y-4">
                <div>
                  <p className="text-sm font-bold">{L("I'm preparing for", "আমি প্রস্তুতি নিচ্ছি")}</p>
                  <div className="mt-2 flex flex-wrap gap-2">
                    {EXAMS.map(([key, en, bn]) => (
                      <button
                        key={key}
                        type="button"
                        onClick={() => setExam(exam === key ? "" : key)}
                        aria-pressed={exam === key}
                        className={cn("rounded-full border px-3 py-1.5 text-sm font-semibold transition", exam === key ? "border-[#1b63a8] bg-[#1b63a8] text-white" : "border-slate-200 text-slate-700 hover:border-[#1b63a8]/50")}
                      >
                        {L(en, bn)}
                      </button>
                    ))}
                  </div>
                </div>
                <div className="flex flex-col gap-2 sm:flex-row">
                  <input
                    type="email"
                    required
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder={L("Your email address", "আপনার ইমেইল ঠিকানা")}
                    aria-label={L("Email address", "ইমেইল ঠিকানা")}
                    autoComplete="email"
                    className="h-12 min-w-0 flex-1 rounded-full border border-slate-300 px-5 text-[0.95rem] outline-none focus:border-[#1b63a8] focus:ring-4 focus:ring-[#1b63a8]/15"
                  />
                  <button type="submit" disabled={state === "sending"} className="h-12 shrink-0 rounded-full bg-amber-400 px-6 font-extrabold text-slate-900 shadow transition hover:bg-amber-300 disabled:opacity-60">
                    {state === "sending" ? L("Saving…", "সেভ হচ্ছে…") : L("Get free updates", "ফ্রি আপডেট পান")}
                  </button>
                </div>
                <input type="text" name="website" value={trap} onChange={(e) => setTrap(e.target.value)} tabIndex={-1} autoComplete="off" aria-hidden="true" className="absolute -left-[9999px] h-0 w-0 opacity-0" />
                {state === "error" && <p className="text-sm text-rose-600">{L("Please check the email and try again.", "ইমেইলটি ঠিক আছে কিনা দেখে আবার চেষ্টা করুন।")}</p>}
                <p className="flex items-start gap-2 text-xs text-slate-500">
                  <FontAwesomeIcon icon={faLock} className="mt-0.5" />
                  {L("Unsubscribe any time with one click. We never sell or share your email.", "যেকোনো সময় এক ক্লিকে আনসাবস্ক্রাইব করতে পারবেন। আপনার ইমেইল আমরা কখনো বিক্রি বা শেয়ার করি না।")}
                </p>

                <div className="flex items-center gap-3 text-xs font-semibold text-slate-400">
                  <span className="h-px flex-1 bg-slate-200" />
                  {L("or make a free account: save progress, see your rank", "অথবা ফ্রি অ্যাকাউন্ট: অগ্রগতি সেভ, র‍্যাঙ্ক দেখুন")}
                  <span className="h-px flex-1 bg-slate-200" />
                </div>
                <GoogleButton onCredential={signIn} text="signup_with" />
              </form>
            )}
          </div>
        </div>
      </div>
    </section>
  )
}
