import { useMemo } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faCalendarCheck } from "@fortawesome/free-solid-svg-icons"
import { useExamDates } from "@/components/ExamCountdown"
import { useApp } from "@/lib/app-context"
import { TARGET_SUBJECTS } from "@/lib/bcs-target"
import { hasNotes } from "@/lib/bcs-target-topic"
import { prelimOf, buildPlan, daysBetween, readPlanState, todayDhaka } from "@/lib/study-plan"

/** One row on the Target hub: today's reading from the study plan, opening the plan. */
export default function StudyPlanCard() {
  const { L, num } = useApp()
  const exam = useExamDates()
  const prelim = prelimOf(exam)
  const today = todayDhaka()
  const start = readPlanState()?.start ?? today
  const plan = useMemo(() => buildPlan({ start, prelim, available: hasNotes }), [start, prelim])
  const day = plan.days[daysBetween(start, today)]
  if (!day) return null

  const read = day.tasks.find((t) => t.kind === "read")
  const names = read?.items.map((it) => {
    const topic = TARGET_SUBJECTS.find((s) => s.slug === it.subject)?.topics.find((t) => t.id === it.topic)
    return topic ? L(topic.name, topic.nameBn) : ""
  }).join(" + ")
  const what = names || (day.kind === "study" ? L("practice", "অনুশীলন") : L("revision + model test", "রিভিশন + মডেল টেস্ট"))

  return (
    <Link to="/app/bcs-target/plan" className="card group flex items-center gap-3 border-primary/30 p-3 text-sm hover:bg-primary/5">
      <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/12 text-primary">
        <FontAwesomeIcon icon={faCalendarCheck} />
      </span>
      <span className="min-w-0 flex-1">
        <span className="bn block truncate font-bold">{L(`Today's study: ${what}`, `আজকের পড়া: ${what}`)}</span>
        <span className="bn block truncate text-xs text-muted-foreground">
          {L(`Day ${day.index + 1} of ${plan.days.length} · daily plan to the prelim`, `দিন ${num(day.index + 1)}/${num(plan.days.length)} · প্রিলি পর্যন্ত প্রতিদিনের পরিকল্পনা`)}
        </span>
      </span>
      <FontAwesomeIcon icon={faArrowRight} className="shrink-0 text-primary transition-transform group-hover:translate-x-1" />
    </Link>
  )
}
