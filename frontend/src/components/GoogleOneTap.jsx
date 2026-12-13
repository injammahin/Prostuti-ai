import { useEffect, useRef } from "react"
import { useLocation } from "react-router"
import { GOOGLE_CLIENT_ID } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { useGoogleSignIn } from "@/lib/use-google-sign-in"
import { isBusy } from "@/components/Feedback"

/** Wait a little so the page is read first and the prompt doesn't jump at people. */
const DELAY_MS = 4000
const SHOWN_KEY = "bd3schools:one-tap-shown"

function loadGoogle(onReady) {
  if (window.google?.accounts?.id) return onReady()
  let script = document.getElementById("gsi-client")
  if (!script) {
    script = document.createElement("script")
    script.id = "gsi-client"
    script.src = "https://accounts.google.com/gsi/client"
    script.async = true
    document.head.appendChild(script)
  }
  script.addEventListener("load", onReady, { once: true })
}

/**
 * Google One Tap on public pages: guests see "Continue as …" with their Google account and sign up in one tap.
 * Shown once per visit; Google itself waits longer each time someone closes it.
 */
export default function GoogleOneTap() {
  const { isGuest } = useApp()
  const { pathname } = useLocation()
  const signIn = useGoogleSignIn()
  const handler = useRef(signIn)
  handler.current = signIn
  const blocked = !GOOGLE_CLIENT_ID || !isGuest || isBusy(pathname)

  useEffect(() => {
    if (blocked) return
    try {
      if (sessionStorage.getItem(SHOWN_KEY)) return
    } catch {
      // Private mode: may be offered on each page load, Google still limits it.
    }
    const timer = setTimeout(() => {
      loadGoogle(() => {
        window.google.accounts.id.initialize({
          client_id: GOOGLE_CLIENT_ID,
          callback: (res) => handler.current(res.credential),
          auto_select: false,
          cancel_on_tap_outside: true,
          itp_support: true,
          use_fedcm_for_prompt: true,
          context: "signup",
        })
        window.google.accounts.id.prompt()
        try {
          sessionStorage.setItem(SHOWN_KEY, "1")
        } catch {
          // ignore
        }
      })
    }, DELAY_MS)
    return () => clearTimeout(timer)
  }, [blocked])

  // Signed in another way (or the page became an exam): close the prompt.
  useEffect(() => {
    if (blocked) window.google?.accounts?.id?.cancel()
  }, [blocked])

  return null
}
