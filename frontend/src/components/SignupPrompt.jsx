import { useState } from "react"
import { Link, useLocation } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faUserPlus, faCircleCheck, faLock } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from "@/components/ui/dialog"
import { Button } from "@/components/ui/button"
import GoogleButton from "@/components/GoogleButton"
import { authApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"

const perks = [
  ["Save progress, bookmarks and wrong answers", "অগ্রগতি, বুকমার্ক ও ভুল উত্তর সংরক্ষণ"],
  ["Personal study plan and streaks", "নিজস্ব পড়ার রুটিন ও ধারাবাহিকতা"],
  ["Alerts for circulars and deadlines", "সার্কুলার ও শেষ তারিখের অ্যালার্ট"],
  ["AI tutor explanations anytime", "যেকোনো সময় AI টিউটরের ব্যাখ্যা"],
]

export default function SignupPrompt() {
  const { signup, setSignup, login, L } = useApp()
  const { pathname, search } = useLocation()
  const [busy, setBusy] = useState(false)
  // Bring the user back to this page once they've signed up or signed in.
  const back = pathname.startsWith("/app") ? { from: pathname + search } : undefined
  const close = () => setSignup({ open: false, reason: "" })

  const handleGoogle = async (credential) => {
    if (busy) return
    setBusy(true)
    try {
      const res = await authApi.google(credential)
      login(res.user, res.token)
      const firstName = res.user?.name?.split(" ")[0] || ""
      toast.success(L(`Welcome${firstName ? `, ${firstName}` : ""}! You're signed in.`, `স্বাগতম${firstName ? `, ${firstName}` : ""}! সাইন ইন সম্পন্ন।`))
      close()
    } catch (e) {
      toast.error(e.message || L("Google sign-in failed. Please try again.", "গুগল সাইন ইন হয়নি। আবার চেষ্টা করুন।"))
    } finally {
      setBusy(false)
    }
  }

  return (
    <Dialog open={signup.open} onOpenChange={(v) => !v && close()}>
      <DialogContent className="w-[calc(100vw-2.5rem)] max-w-[calc(100vw-2.5rem)] sm:w-full sm:max-w-md overflow-hidden rounded-3xl p-0">
        <div className="hero px-6 pt-6 pb-5">
          <div className="grid size-12 place-items-center rounded-2xl bg-white/15 text-xl">
            <FontAwesomeIcon icon={faUserPlus} />
          </div>
          <DialogHeader className="mt-4 text-left">
            <DialogTitle className="text-xl text-white">{L("Continue in 1 click", "১ ক্লিকে চালিয়ে যান")}</DialogTitle>
            <DialogDescription className="text-white/80">
              {L(
                signup.reason ? `Log in or create a free account to ${signup.reason}.` : "Log in or create a free account to keep your preparation in one place.",
                signup.reason ? "এই সুবিধাটি পেতে লগইন করুন অথবা বিনামূল্যে অ্যাকাউন্ট খুলুন।" : "আপনার সব প্রস্তুতি এক জায়গায় রাখতে লগইন করুন অথবা বিনামূল্যে অ্যাকাউন্ট খুলুন।"
              )}
            </DialogDescription>
          </DialogHeader>
        </div>
        <div className="space-y-4 p-6 pt-5">
          <ul className="space-y-2 text-sm">
            {perks.map(([p, pBn]) => (
              <li key={p} className="flex items-center gap-2.5">
                <FontAwesomeIcon icon={faCircleCheck} className="text-success" /> {L(p, pBn)}
              </li>
            ))}
          </ul>

          <div className="space-y-2.5 pt-1">
            <GoogleButton onCredential={handleGoogle} disabled={busy} />
            <p className="flex items-center justify-center gap-1.5 text-[0.72rem] text-muted-foreground">
              <FontAwesomeIcon icon={faLock} className="text-[0.65rem]" />
              {L("No password needed · Stay on this exact page", "পাসওয়ার্ড লাগবে না · এই পেজেই থাকবেন")}
            </p>
            <div className="grid grid-cols-2 gap-2 pt-1">
              <Button asChild variant="outline" className="h-10 rounded-full text-xs font-semibold" onClick={close}>
                <Link to="/signup" state={back}>{L("Sign up with email", "ইমেইল দিয়ে খুলুন")}</Link>
              </Button>
              <Button asChild variant="ghost" className="h-10 rounded-full text-xs font-semibold" onClick={close}>
                <Link to="/login" state={back}>{L("Already have account", "অ্যাকাউন্ট আছে")}</Link>
              </Button>
            </div>
          </div>
        </div>
      </DialogContent>
    </Dialog>
  )
}
