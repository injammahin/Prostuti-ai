import { useEffect, useRef, useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faGoogle } from "@fortawesome/free-brands-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { isBangla, tr } from "@/lib/format"
import { GOOGLE_CLIENT_ID } from "@/lib/api"
import { cn } from "@/lib/utils"

/** Renders Google's official sign-in button (or a placeholder when no client ID is configured). */
export default function GoogleButton({ onCredential, disabled, text = "continue_with" }) {
  const box = useRef(null)
  const [ready, setReady] = useState(false)
  const callback = useRef(onCredential)
  callback.current = onCredential

  useEffect(() => {
    if (!GOOGLE_CLIENT_ID) return
    let initialized = false
    let lastWidth = 0
    const render = () => {
      if (!window.google?.accounts?.id || !box.current) return
      // Google's button is a fixed-width iframe (max 400px), so size it to the form's full width.
      const width = Math.round(Math.min(400, box.current.parentElement?.offsetWidth || 320))
      if (initialized && width === lastWidth) return
      if (!initialized) {
        window.google.accounts.id.initialize({
          client_id: GOOGLE_CLIENT_ID,
          callback: (res) => callback.current(res.credential),
          ux_mode: "popup",
        })
        initialized = true
      }
      lastWidth = width
      box.current.innerHTML = ""
      window.google.accounts.id.renderButton(box.current, {
        theme: "outline",
        size: "large",
        shape: "pill",
        text,
        logo_alignment: "center",
        locale: isBangla() ? "bn" : "en",
        width,
      })
      setReady(true)
    }

    let resizeTimer
    const onResize = () => {
      clearTimeout(resizeTimer)
      resizeTimer = setTimeout(render, 150)
    }
    window.addEventListener("resize", onResize)

    let script = document.getElementById("gsi-client")
    if (window.google?.accounts?.id) render()
    else {
      if (!script) {
        script = document.createElement("script")
        script.id = "gsi-client"
        script.src = "https://accounts.google.com/gsi/client"
        script.async = true
        document.head.appendChild(script)
      }
      script.addEventListener("load", render)
    }
    return () => {
      script?.removeEventListener("load", render)
      window.removeEventListener("resize", onResize)
      clearTimeout(resizeTimer)
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  if (!GOOGLE_CLIENT_ID)
    return (
      <Button type="button" variant="outline" className="h-12 w-full text-[0.95rem]" onClick={() => toast(tr("Google sign-in is coming soon. Please use your email for now.", "গুগল সাইন ইন শিগগিরই আসছে। আপাতত ইমেইল ব্যবহার করুন।"))}>
        <FontAwesomeIcon icon={faGoogle} /> {tr("Continue with Google", "গুগল দিয়ে চালিয়ে যান")}
      </Button>
    )

  return (
    <div className={cn("relative flex min-h-11 w-full justify-center", disabled && "pointer-events-none opacity-60")}>
      <div ref={box} className="flex w-full justify-center" />
      {!ready && <span className="absolute inset-0 h-11 w-full animate-pulse rounded-full bg-muted" />}
    </div>
  )
}
