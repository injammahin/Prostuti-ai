import { useLocation, useNavigate } from "react-router"
import { toast } from "sonner"
import { authApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"

/**
 * Signs a guest in with the credential Google gives (One Tap or the Google button) and keeps them on the page.
 * New students first pick their exam, then come back here.
 */
export function useGoogleSignIn() {
  const { login, L } = useApp()
  const nav = useNavigate()
  const { pathname } = useLocation()

  return async (credential) => {
    try {
      const res = await authApi.google(credential)
      login(res.user, res.token)
      const first = res.user.name.split(" ")[0]
      toast.success(res.is_new_user ? L(`Welcome to bd3schools, ${first}! 🎉`, `bd3schools-এ স্বাগতম, ${first}! 🎉`) : L(`Welcome back, ${first}!`, `আবার স্বাগতম, ${first}!`))
      if (res.is_new_user) nav("/onboarding", { state: { from: pathname } })
    } catch {
      toast.error(L("Google sign-in failed. Please try again.", "গুগল দিয়ে সাইন ইন হয়নি। আবার চেষ্টা করুন।"))
    }
  }
}
