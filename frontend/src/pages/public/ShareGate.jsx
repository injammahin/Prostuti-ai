import { useEffect, useState } from "react"
import { Link, Navigate, useNavigate, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faLock } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Logo, Pill } from "@/components/shared"
import GoogleButton from "@/components/GoogleButton"
import { authApi, shareLinksApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { exams } from "@/lib/data"
import { useSeo } from "@/lib/seo"

export default function ShareGate() {
  const { slug } = useParams()
  const { user, isGuest, login, loginGuest, set, L } = useApp()
  const nav = useNavigate()

  const [link, setLink] = useState(null)
  const [loadingLink, setLoadingLink] = useState(true)
  const [notFound, setNotFound] = useState(false)
  const [signingIn, setSigningIn] = useState(false)
  const [error, setError] = useState("")

  useEffect(() => {
    let active = true
    setLoadingLink(true)
    setNotFound(false)
    shareLinksApi
      .show(slug)
      .then((res) => {
        if (!active) return
        const data = res?.data
        if (!data) {
          setNotFound(true)
          return
        }
        setLink(data)
        if (data.exam_slug) set({ main: data.exam_slug })
      })
      .catch(() => {
        if (active) setNotFound(true)
      })
      .finally(() => {
        if (active) setLoadingLink(false)
      })
    return () => {
      active = false
    }
  }, [slug])

  useSeo({
    title: link ? `${link.title} — bd3schools` : "bd3schools",
    description: link?.description || "BCS, NSI, Petrobangla and Govt job exam preparation.",
  })

  // If login is not required, enter as guest and redirect straight to the panel.
  useEffect(() => {
    if (!link || link.require_login) return
    if (!user) loginGuest()
    else nav(link.target_path || "/app", { replace: true })
  }, [link, user, loginGuest, nav])

  if (loadingLink) {
    return (
      <div className="grid min-h-dvh place-items-center bg-background">
        <span className="size-8 animate-spin rounded-full border-[3px] border-primary/20 border-t-primary" role="status" aria-label="Loading" />
      </div>
    )
  }

  if (notFound || !link) {
    return <Navigate to="/" replace />
  }

  // Already signed in with a real account -> go straight to the target panel.
  if (user && !isGuest) {
    return <Navigate to={link.target_path || "/app"} replace />
  }

  const examInfo = exams.find((e) => e.slug === link.exam_slug)

  const handleGoogle = async (credential) => {
    if (signingIn) return
    setSigningIn(true)
    setError("")
    try {
      const res = await authApi.google(credential)
      login(res.user, res.token)
      if (link.exam_slug) {
        set({ main: link.exam_slug })
        authApi.updateProfile({ primary_exam: link.exam_slug }).catch(() => {})
      }
      const first = res.user.name.split(" ")[0]
      toast.success(L(`Welcome, ${first}!`, `স্বাগতম, ${first}!`))
      nav(link.target_path || "/app", { replace: true })
    } catch (err) {
      setError(err.message || L("Google sign-in failed.", "গুগল লগইন ব্যর্থ হয়েছে।"))
    } finally {
      setSigningIn(false)
    }
  }

  return (
    <div className="grid min-h-dvh place-items-center bg-gradient-to-b from-secondary/40 via-background to-background px-4 py-10">
      <div className="w-full max-w-md rounded-3xl border bg-card p-6 shadow-sm sm:p-8">
        <div className="flex items-center justify-between gap-3">
          <Logo />
          {examInfo && <Pill tone="primary">{L(examInfo.name, examInfo.nameBn)}</Pill>}
        </div>

        <h1 className="mt-6 text-xl font-extrabold tracking-tight sm:text-2xl">{link.title}</h1>
        {link.description && (
          <p className="mt-2.5 text-sm leading-relaxed text-muted-foreground whitespace-pre-line">{link.description}</p>
        )}

        <div className="mt-6 rounded-2xl border bg-secondary/40 p-4 text-xs text-muted-foreground">
          <p className="flex items-center gap-2 font-semibold text-foreground">
            <FontAwesomeIcon icon={faLock} className="text-primary" />
            <span>{L("Sign in with Google to continue", "চালিয়ে যেতে গুগল দিয়ে লগইন করুন")}</span>
          </p>
          <p className="mt-1">
            {L(
              "After signing in, you will be redirected straight to the selected exam panel.",
              "লগইন করার সাথে সাথেই আপনি নির্ধারিত পরীক্ষার প্যানেলে চলে যাবেন।"
            )}
          </p>
        </div>

        <div className="mt-5">
          <GoogleButton onCredential={handleGoogle} disabled={signingIn} />
        </div>

        {error && <p className="mt-3 text-center text-sm text-destructive">{error}</p>}

        <div className="mt-5 text-center text-xs text-muted-foreground">
          <Link
            to="/login"
            state={{ from: link.target_path || "/app" }}
            className="inline-flex items-center gap-1.5 font-semibold text-primary hover:underline"
          >
            <span>{L("Or sign in with email", "অথবা ইমেইল দিয়ে লগইন করুন")}</span>
            <FontAwesomeIcon icon={faArrowRight} className="text-[0.7rem]" />
          </Link>
        </div>
      </div>
    </div>
  )
}
