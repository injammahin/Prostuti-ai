import { useEffect, useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faHourglassHalf } from "@fortawesome/free-solid-svg-icons"
import { useApp } from "@/lib/app-context"
import { loadSettings } from "@/lib/site-settings"
import { cn } from "@/lib/utils"

const DAY = 86400000

/** Whole days from today to a "YYYY-MM-DD" date (0 on the day itself). */
function daysTo(date) {
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  return Math.round((new Date(`${date}T00:00:00`) - today) / DAY)
}

/** The exam dates the admin set in Site settings, or null when the countdown is off. */
export function useExamDates() {
  const [exam, setExam] = useState(null)
  useEffect(() => {
    let cancelled = false
    loadSettings().then((settings) => !cancelled && setExam(settings?.exam ?? null))
    return () => {
      cancelled = true
    }
  }, [])
  return exam
}

/**
 * "আবেদন শেষ ৩১ জানুয়ারি (আর ৩২ দিন) · প্রিলি আর ~৮৬ দিন": a real deadline from the admin's dates. Each part hides
 * once its day has passed, and the whole strip once the exam is over.
 */
export default function ExamCountdown({ className, tone = "light", official }) {
  const { L, num, fmtDate } = useApp()
  const exam = useExamDates()
  if (!exam) return null

  const applyLeft = exam.apply_until ? daysTo(exam.apply_until) : -1
  const prelimLeft = exam.prelim ? daysTo(exam.prelim) : -1
  if (applyLeft < 0 && prelimLeft < 0) return null

  const parts = []
  if (applyLeft >= 0) {
    const date = fmtDate(exam.apply_until, { day: "numeric", month: "long" })
    parts.push(applyLeft === 0 ? L(`Applications close today`, `আজ আবেদনের শেষ দিন`) : L(`Last day to apply ${date}`, `আবেদনের শেষ দিন ${date}`))
  }
  if (prelimLeft >= 0) parts.push(exam.approx ? L(`Prelims in about ${prelimLeft} days`, `প্রিলির বাকি প্রায় ${num(prelimLeft)} দিন`) : L(`Prelims in ${prelimLeft} days`, `প্রিলির বাকি ${num(prelimLeft)} দিন`))

  return (
    <p
      className={cn(
        "bn flex flex-wrap items-center gap-2 rounded-2xl px-3.5 py-2.5 text-sm font-semibold",
        tone === "light" ? "bg-rose-500/10 text-rose-700 dark:text-rose-300" : "bg-white/15 text-white",
        className,
      )}
    >
      <FontAwesomeIcon icon={faHourglassHalf} className="shrink-0" />
      <span className="min-w-0">
        {exam.name && <span className="font-bold">{exam.name}: </span>}
        {parts.join(" · ")}
      </span>
      {official && (
        <a href={official} target="_blank" rel="noreferrer" className="ml-auto shrink-0 rounded-full bg-white/70 px-2.5 py-1 text-xs font-bold underline-offset-2 hover:underline dark:bg-white/10">
          {L("See the official notice", "অফিসিয়াল বিজ্ঞপ্তি দেখুন")}
        </a>
      )}
    </p>
  )
}
