import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowUpRightFromSquare, faCalendarDay, faCircleInfo } from "@fortawesome/free-solid-svg-icons"
import { useApp } from "@/lib/app-context"
import { DATE_STATUS, groupById } from "@/lib/admission"
import { cn } from "@/lib/utils"

/**
 * A unit's test date. Every date is tentative (সম্ভাব্য) until the university's final notice, and says how sure it is.
 */
export function TestDate({ unit, className, compact = false }) {
  const { L, fmtDate } = useApp()
  const status = DATE_STATUS[unit.date_status] ?? DATE_STATUS.verify
  const today = new Date().toISOString().slice(0, 10)

  // In small cards: one tidy chip, with how sure the date is as a coloured dot (its label shows on hover / to readers).
  if (compact && unit.exam_date) {
    const dot = { confirmed: "bg-success", reported: "bg-warning" }[unit.date_status] ?? "bg-muted-foreground/50"
    return (
      <span
        className={cn("inline-flex max-w-full items-center gap-1.5 rounded-full bg-secondary/70 px-2.5 py-1 text-[0.7rem] font-semibold whitespace-nowrap text-foreground/85", className)}
        title={L(...status)}
      >
        <FontAwesomeIcon icon={faCalendarDay} className="text-primary" />
        <span className="truncate">
          {L("Tentative", "সম্ভাব্য")}: {fmtDate(unit.exam_date, { day: "numeric", month: "short", year: "numeric" })}
        </span>
        <span className={cn("size-1.5 shrink-0 rounded-full", dot)} aria-hidden="true" />
        <span className="sr-only">{L(...status)}</span>
      </span>
    )
  }

  if (!unit.exam_date) {
    return (
      <span className={cn("inline-flex items-center gap-1.5 text-xs text-muted-foreground", className)}>
        <FontAwesomeIcon icon={faCalendarDay} /> {L("Date not announced yet", "তারিখ এখনো ঘোষণা হয়নি")}
      </span>
    )
  }

  const held = unit.exam_date < today
  return (
    <span className={cn("inline-flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs", className)}>
      <FontAwesomeIcon icon={faCalendarDay} className="text-primary" />
      <span className="font-semibold text-foreground">
        {held ? L("Held", "অনুষ্ঠিত") : L("Tentative", "সম্ভাব্য")}: {fmtDate(unit.exam_date, { day: "numeric", month: "short", year: "numeric" })}
      </span>
      {!held && <span className="text-muted-foreground">· {L(...status)}</span>}
    </span>
  )
}

/** Which HSC groups usually sit a unit: advice only, never a rule. */
export function GroupsNote({ unit, className }) {
  const { L } = useApp()
  const groups = (unit.usual_groups ?? []).map(groupById).filter(Boolean)
  if (!groups.length) return null
  return (
    <span className={cn("text-xs text-muted-foreground", className)}>
      {L("Usually:", "সাধারণত:")} {groups.map((g) => L(...g.name)).join(", ")}
      {unit.groups_status !== "confirmed" && ` (${L("check the circular", "বিজ্ঞপ্তি দেখে নিন")})`}
    </span>
  )
}

/** Link to the official admission site, or a reminder to use it when we have not checked one. */
export function OfficialSite({ url, className }) {
  const { L } = useApp()
  if (!url) {
    return (
      <p className={cn("flex items-start gap-2 text-xs text-muted-foreground", className)}>
        <FontAwesomeIcon icon={faCircleInfo} className="mt-0.5" />
        {L("Check dates and rules on the university's official website.", "তারিখ ও নিয়ম বিশ্ববিদ্যালয়ের অফিসিয়াল ওয়েবসাইটে দেখে নিন।")}
      </p>
    )
  }
  return (
    <a href={url} target="_blank" rel="noopener" className={cn("inline-flex items-center gap-1.5 text-sm font-semibold text-primary", className)}>
      {L("Official admission site", "অফিসিয়াল ভর্তি সাইট")} <FontAwesomeIcon icon={faArrowUpRightFromSquare} className="text-xs" />
    </a>
  )
}
