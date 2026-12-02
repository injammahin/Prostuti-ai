import { toast } from "sonner"
import { authApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { notices } from "@/lib/data"
import { keyDate } from "@/lib/format"

/** Notices of the board's Admission section, the soonest upcoming date first, then the newest. */
export function admissionNotices() {
  const today = new Date().toISOString().slice(0, 10)
  // Only a deadline or exam date counts as upcoming; the publish date does not.
  const upcoming = (n) => {
    const { date, label } = keyDate(n)
    return date && label !== "Published" && date >= today ? date : null
  }

  return notices
    .filter((n) => n.category === "admission")
    .sort((a, b) => {
      const [da, db] = [upcoming(a), upcoming(b)]
      if (da && db) return da.localeCompare(db)
      if (da || db) return da ? -1 : 1
      return String(b.published).localeCompare(String(a.published))
    })
}

/** Saves the student's admission details on their account (kept on the page for guests). */
export function useSaveAdmission() {
  const { user, set, isGuest, L } = useApp()
  return (admission) => {
    const next = { ...(user?.admission ?? {}), ...admission }
    set({ user: { ...user, admission: next } })
    if (isGuest) return
    authApi
      .updateMe({ admission: next })
      .then(({ data }) => set({ user: data }))
      .catch(() => toast.error(L("Could not save. Please try again.", "সংরক্ষণ করা যায়নি। আবার চেষ্টা করুন।")))
  }
}
