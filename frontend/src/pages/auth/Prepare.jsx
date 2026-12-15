import { useEffect, useState } from "react"
import { Link, useNavigate, useParams, useSearchParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowLeft, faCircleCheck, faLock } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { IconBox, Logo } from "@/components/shared"
import { Icon } from "@/components/icon"
import GoogleButton from "@/components/GoogleButton"
import { exams } from "@/lib/data"
import { authApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"

/**
 * "Free <exam> preparation" from a notice: one tap with Google, then straight into that exam's part of the app.
 * Someone already signed in goes there at once.
 */
export default function Prepare() {
  const { exam: slug } = useParams()
  const [params] = useSearchParams()
  const nav = useNavigate()
  const { user, isGuest, login, set, L } = useApp()
  const [busy, setBusy] = useState(false)

  const exam = exams.find((e) => e.slug === slug) ?? exams.find((e) => e.slug === "bcs-general")
  const from = params.get("from")
  const post = params.get("post")
  const back = from ? `/notices/${from}` : "/notices"

  /** Opens this exam in the app, saving it as the one the student is preparing for. */
  const enter = async () => {
    set({ mainExam: exam.slug })
    try {
      const { data } = await authApi.updateMe({ main_exam: exam.slug })
      set({ user: data, mainExam: exam.slug })
    } catch {
      /* the app still opens on this exam */
    }
    nav("/app", { replace: true })
  }

  // Already a member: no sign-in needed.
  useEffect(() => {
    if (user && !isGuest) enter()
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const google = async (credential) => {
    if (busy) return
    setBusy(true)
    try {
      const res = await authApi.google(credential)
      login(res.user, res.token)
      toast.success(L(`Welcome, ${res.user.name.split(" ")[0]}! Your free ${exam.name} preparation is ready.`, `স্বাগতম, ${res.user.name.split(" ")[0]}! আপনার ফ্রি ${exam.nameBn} প্রস্তুতি তৈরি।`))
      await enter()
    } catch (e) {
      toast.error(e.message || L("Google sign-in failed. Please try again.", "গুগল সাইন ইন হয়নি। আবার চেষ্টা করুন।"))
      setBusy(false)
    }
  }

  const benefits = [
    [`Previous ${exam.name} questions with answers`, `বিগত প্রশ্ন ও সমাধান`],
    ["Full model tests with timer and negative marking", "সময় ও নেগেটিভ মার্কিংসহ পূর্ণ মডেল টেস্ট"],
    ["Daily quiz and your weak topics, tracked", "দৈনিক কুইজ ও দুর্বল বিষয়ের হিসাব"],
  ]

  if (user && !isGuest)
    return (
      <div className="grid min-h-dvh place-items-center">
        <span className="size-8 animate-spin rounded-full border-[3px] border-primary/20 border-t-primary" role="status" aria-label="Loading" />
      </div>
    )

  return (
    <div className="flex min-h-dvh flex-col bg-linear-to-b from-primary/10 via-background to-background">
      <header className="pt-safe mx-auto flex w-full max-w-md items-center justify-between px-4 py-3">
        <Link to={back} className="grid size-10 place-items-center rounded-full hover:bg-muted" aria-label={L("Back to the notice", "নোটিশে ফিরে যান")}>
          <FontAwesomeIcon icon={faArrowLeft} />
        </Link>
        <Logo compact />
        <span className="size-10" />
      </header>

      <main className="mx-auto flex w-full max-w-md flex-1 flex-col px-4 pb-8">
        <div className="mt-4 text-center">
          <IconBox tone={exam.color} className="mx-auto size-16 rounded-2xl text-2xl">
            <Icon name={exam.icon} />
          </IconBox>
          <p className="mt-4 inline-flex rounded-full bg-success/12 px-3 py-1 text-xs font-bold text-success-ink">{L("100% free", "সম্পূর্ণ ফ্রি")}</p>
          <h1 className="bn mt-3 text-[1.6rem] leading-tight font-bold">{L(`Free ${exam.name} preparation`, `ফ্রি ${exam.nameBn} প্রস্তুতি`)}</h1>
          {post && <p className="mt-1 text-sm font-semibold text-muted-foreground">{L(`For ${post} and other posts`, `${post} সহ অন্যান্য পদের জন্য`)}</p>}
          <p className="mt-2 text-[0.95rem] text-muted-foreground">{L("Same syllabus as the exam. Start in one tap.", "পরীক্ষার সিলেবাস অনুযায়ী প্রস্তুতি। এক ট্যাপেই শুরু করুন।")}</p>
        </div>

        <ul className="mt-6 space-y-2.5 rounded-2xl border bg-card p-4 shadow-sm">
          {benefits.map(([en, bn]) => (
            <li key={en} className="flex items-start gap-3 text-[0.95rem]">
              <FontAwesomeIcon icon={faCircleCheck} className="mt-1 text-success" />
              <span>{L(en, bn)}</span>
            </li>
          ))}
        </ul>

        <div className="mt-6">
          <GoogleButton onCredential={google} disabled={busy} />
          <p className="mt-3 flex items-center justify-center gap-1.5 text-xs text-muted-foreground">
            <FontAwesomeIcon icon={faLock} className="text-[0.65rem]" /> {L("No password, no payment. We only read your name and email.", "পাসওয়ার্ড বা টাকা লাগবে না। শুধু নাম ও ইমেইল নেওয়া হয়।")}
          </p>
          <p className="mt-2 text-center text-[0.7rem] text-muted-foreground">
            {L("By continuing you agree to our", "চালিয়ে গেলে আপনি আমাদের")} <Link to="/terms" className="underline">{L("Terms", "শর্তাবলি")}</Link> {L("and", "ও")} <Link to="/privacy" className="underline">{L("Privacy policy", "গোপনীয়তা নীতি")}</Link>
            {L(".", "-তে সম্মত হচ্ছেন।")}
          </p>
        </div>
      </main>
    </div>
  )
}
