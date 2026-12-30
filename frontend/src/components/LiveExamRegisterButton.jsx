import { useState } from "react"
import { toast } from "sonner"
import { LiveExamRegisterDialog } from "@/components/LiveExamRegister"
import { liveExamsApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"

const tokenKey = (slug) => `bd3schools:live-token:${slug}`

/** True when this browser holds a registration for the exam (the exam page saves its token under the same key). */
export function hasLiveRegistration(slug) {
  try {
    return Boolean(slug && localStorage.getItem(tokenKey(slug)))
  } catch {
    return false
  }
}

/**
 * Registration in place: `open(exam)` shows the form (filled in for a logged-in student) wherever a Register button is,
 * instead of sending the visitor to the exam page. Render `dialog` once in the component.
 */
export function useLiveRegister({ onRegistered } = {}) {
  const { L, user } = useApp()
  const [exam, setExam] = useState(null)
  const [open, setOpen] = useState(false)
  const [form, setForm] = useState({ name: "", email: "", phone: "" })
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(null)
  const [registered, setRegistered] = useState({})

  const openFor = (target) => {
    if (!target?.slug) return
    setExam(target)
    setForm({ name: user?.name ?? "", email: user?.email ?? "", phone: "" })
    setDone(null)
    setOpen(true)
  }

  const submit = async (event) => {
    event?.preventDefault?.()
    if (!form.name.trim() || !form.email.trim()) {
      toast.error(L("Please enter your name and email.", "আপনার নাম ও ইমেইল দিন।"))
      return
    }
    setBusy(true)
    try {
      const res = await liveExamsApi.register(exam.slug, { name: form.name.trim(), email: form.email.trim(), phone: form.phone.trim() || undefined })
      const token = res.registration?.token || ""
      if (token) {
        try {
          localStorage.setItem(tokenKey(exam.slug), token)
        } catch {}
      }
      setRegistered((r) => ({ ...r, [exam.slug]: true }))
      setDone({ email: res.registration?.email || form.email.trim(), already: Boolean(res.already_registered) })
      onRegistered?.(exam.slug)
    } catch (err) {
      toast.error(err?.message || L("Registration failed.", "রেজিস্ট্রেশন ব্যর্থ হয়েছে।"))
    } finally {
      setBusy(false)
    }
  }

  const share = async () => {
    const url = `${window.location.origin}/live-exam/${exam?.slug}`
    try {
      if (navigator.share) {
        await navigator.share({ title: exam?.title, url })
      } else {
        await navigator.clipboard.writeText(url)
        toast.success(L("Link copied", "লিংক কপি হয়েছে"))
      }
    } catch {}
  }

  const startsText = exam?.starts_at
    ? new Date(exam.starts_at).toLocaleString(L("en-GB", "bn-BD"), { timeZone: "Asia/Dhaka", weekday: "long", day: "numeric", month: "long", hour: "numeric", minute: "2-digit" })
    : ""

  const dialog = (
    <LiveExamRegisterDialog
      open={open}
      onOpenChange={setOpen}
      examTitle={exam?.title_bn || exam?.title || ""}
      startsText={startsText}
      form={form}
      setForm={setForm}
      busy={busy}
      onSubmit={submit}
      done={done}
      onShare={share}
    />
  )

  return { open: openFor, dialog, isRegistered: (slug) => Boolean(registered[slug]) || hasLiveRegistration(slug) }
}
