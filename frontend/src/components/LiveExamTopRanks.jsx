import { useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faTrophy, faArrowRight } from "@fortawesome/free-solid-svg-icons"
import { useSpotlight } from "@/lib/live-spotlight"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"

const DAY = 86400000
const MEDALS = ["🥇", "🥈", "🥉"]

/** The top 5 of last Friday's live test, shown for one day after the results come out. */
export default function LiveExamTopRanks({ className }) {
  const { L, num } = useApp()
  const spot = useSpotlight()
  const [now] = useState(() => Date.now())
  const last = spot?.last
  if (!last?.top?.length) return null
  const ended = last.ended_at ? new Date(last.ended_at).getTime() : 0
  if (!ended || now - ended > DAY) return null

  return (
    <div className={cn("no-print card overflow-hidden p-0", className)}>
      <div className="flex items-center justify-between gap-3 bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-white">
        <p className="bn flex min-w-0 items-center gap-2 text-sm font-bold">
          <FontAwesomeIcon icon={faTrophy} className="text-amber-300" />
          <span className="truncate">{L("Top 5 of last Friday's live test", "গত শুক্রবারের লাইভ টেস্টের সেরা ৫")}</span>
        </p>
        {last.total > 0 && <span className="bn shrink-0 text-xs text-white/80">{L(`${last.total} took part`, `অংশ নিয়েছেন ${num(last.total)} জন`)}</span>}
      </div>
      <ol className="divide-y divide-border/70">
        {last.top.slice(0, 5).map((row) => (
          <li key={`${row.rank}-${row.name}`} className="flex items-center gap-3 px-4 py-2">
            <span className={cn("grid size-7 shrink-0 place-items-center rounded-full text-sm font-bold", row.rank <= 3 ? "text-lg" : "bg-muted text-muted-foreground")}>
              {row.rank <= 3 ? MEDALS[row.rank - 1] : num(row.rank)}
            </span>
            <span className="bn min-w-0 flex-1 truncate text-sm font-semibold">{row.name}</span>
            <span className="shrink-0 text-sm font-bold text-indigo-600 tabular-nums dark:text-indigo-300">{num(row.score)}</span>
          </li>
        ))}
      </ol>
      <Link to={`/app/live-exams/${last.slug}/rank`} className="bn flex items-center justify-center gap-2 border-t px-4 py-2.5 text-sm font-semibold text-primary hover:bg-muted/50">
        {L("See full merit list and your rank", "পুরো মেধাতালিকা ও আপনার অবস্থান দেখুন")} <FontAwesomeIcon icon={faArrowRight} className="text-xs" />
      </Link>
    </div>
  )
}
