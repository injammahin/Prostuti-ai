import { useState } from "react"
import { Link, useLocation } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faWandMagicSparkles, faXmark } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import GoogleButton from "@/components/GoogleButton"
import { authApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"

/**
 * Decorated, non-blocking 1-click Google Sign-In banner for guests.
 * Keeps visitors on the exact page they are studying/testing on.
 */
export default function GuestSaveBanner({
  title,
  subtitle,
  compact = false,
  dismissKey,
  onSignedIn,
  className,
}) {
  const { isGuest, login, L } = useApp()
  const { pathname, search } = useLocation()
  const [busy, setBusy] = useState(false)
  const [dismissed, setDismissed] = useState(() => {
    if (!dismissKey) return false
    try {
      return sessionStorage.getItem(`bd3schools:dismiss:${dismissKey}`) === "1"
    } catch {
      return false
    }
  })

  if (!isGuest || dismissed) return null

  const dismiss = () => {
    setDismissed(true)
    if (dismissKey) {
      try {
        sessionStorage.setItem(`bd3schools:dismiss:${dismissKey}`, "1")
      } catch {}
    }
  }

  const handleGoogle = async (credential) => {
    if (busy) return
    setBusy(true)
    try {
      const res = await authApi.google(credential)
      login(res.user, res.token)
      const firstName = res.user?.name?.split(" ")[0] || ""
      toast.success(
        L(
          `Welcome${firstName ? `, ${firstName}` : ""}! Your progress is now saved.`,
          `স্বাগতম${firstName ? `, ${firstName}` : ""}! আপনার অগ্রগতি এখন সংরক্ষিত হচ্ছে।`
        )
      )
      onSignedIn?.(res.user)
    } catch (e) {
      toast.error(e.message || L("Google sign-in failed. Please try again.", "গুগল সাইন ইন হয়নি। আবার চেষ্টা করুন।"))
    } finally {
      setBusy(false)
    }
  }

  const back = pathname.startsWith("/app") ? { from: pathname + search } : undefined

  return (
    <div
      className={cn(
        "relative overflow-hidden rounded-2xl border border-primary/25 bg-gradient-to-r from-primary/8 via-card to-emerald-500/8 shadow-xs",
        compact ? "p-3.5 sm:p-4" : "p-4 sm:p-5",
        className
      )}
    >
      {dismissKey && (
        <button
          type="button"
          onClick={dismiss}
          aria-label={L("Dismiss", "বন্ধ করুন")}
          className="absolute top-2.5 right-2.5 grid size-7 place-items-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
        >
          <FontAwesomeIcon icon={faXmark} className="text-xs" />
        </button>
      )}

      <div className={cn("flex flex-col gap-3.5 lg:flex-row lg:items-center lg:justify-between", dismissKey && "pr-7")}>
        <div className="flex items-start gap-3">
          <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/12 text-primary">
            <FontAwesomeIcon icon={faWandMagicSparkles} />
          </span>
          <div className="min-w-0">
            <p className="text-sm font-bold text-foreground">
              {title || L("Save your scores, bookmarks & AI explanations", "স্কোর, বুকমার্ক ও AI ব্যাখ্যা সংরক্ষণ করুন")}
            </p>
            <p className="mt-0.5 text-xs text-muted-foreground">
              {subtitle || L("1-click free sign-in with Google — stay right on this page.", "গুগল দিয়ে ১ ক্লিকে ফ্রি সাইন ইন — এই পেজেই থাকুন।")}
            </p>
          </div>
        </div>

        <div className="flex flex-col items-stretch gap-1.5 sm:flex-row sm:items-center lg:shrink-0">
          <div className="w-full sm:w-[240px]">
            <GoogleButton onCredential={handleGoogle} disabled={busy} />
          </div>
          <Link
            to="/signup"
            state={back}
            className="text-center text-[0.72rem] font-semibold text-primary hover:underline sm:px-2"
          >
            {L("Use email", "ইমেইল দিয়ে")}
          </Link>
        </div>
      </div>
    </div>
  )
}
