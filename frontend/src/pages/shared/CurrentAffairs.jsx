import { useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faEarthAsia, faArrowUpRightFromSquare, faEye, faEyeSlash } from "@fortawesome/free-solid-svg-icons"
import { PageHeader, EmptyState } from "@/components/shared"
import { ProBanner } from "@/components/ProNudge"
import { useApp } from "@/lib/app-context"
import { useApi } from "@/lib/use-api"
import { currentAffairsApi } from "@/lib/api"
import { cn } from "@/lib/utils"

const SCOPES = [
  ["national", ["National", "জাতীয়"]],
  ["international", ["International", "আন্তর্জাতিক"]],
]

/** Weekly current affairs in the job and university portals: pick a week, then national or international. */
export default function CurrentAffairs() {
  const { L, num } = useApp()
  const [week, setWeek] = useState(null)
  const [scope, setScope] = useState("national")
  const [hidden, setHidden] = useState(false)
  const { data, loading } = useApi(() => currentAffairsApi.week(week), [week])

  const weeks = data?.weeks ?? []
  const current = data?.week
  const items = data?.items?.[scope] ?? []

  return (
    <div>
      <PageHeader
        title={L("Weekly current affairs", "সাপ্তাহিক সাম্প্রতিক বিষয়াবলি")}
        subtitle={L("National and international, as questions with answers. New every Sunday.", "জাতীয় ও আন্তর্জাতিক, প্রশ্নোত্তর আকারে। প্রতি রবিবার নতুন।")}
      />

      <ProBanner place="app-current-affairs" className="mb-3" />

      {weeks.length > 0 && (
        <div className="-mx-4 mb-3 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none]">
          {weeks.map((w, i) => (
            <button
              key={w.week}
              onClick={() => setWeek(w.week)}
              className={cn(
                "shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-medium whitespace-nowrap transition-colors",
                w.week === current ? "border-primary bg-primary text-primary-foreground" : "bg-card hover:border-primary/50",
              )}
            >
              {i === 0 && <span className="mr-1.5 rounded-full bg-amber-400 px-1.5 text-[10px] font-bold text-amber-950">{L("NEW", "নতুন")}</span>}
              {w.label}
            </button>
          ))}
        </div>
      )}

      <div className="mb-4 flex items-center gap-2">
        <div className="grid flex-1 grid-cols-2 rounded-full bg-secondary p-1">
          {SCOPES.map(([key, label]) => {
            const count = data?.items?.[key]?.length ?? 0
            return (
              <button
                key={key}
                onClick={() => setScope(key)}
                className={cn("rounded-full py-2 text-sm font-semibold transition-colors", scope === key ? "bg-card text-primary shadow-sm" : "text-muted-foreground")}
              >
                {L(...label)} <span className="text-xs opacity-70">({num(count)})</span>
              </button>
            )
          })}
        </div>
        <button
          onClick={() => setHidden((h) => !h)}
          className="card grid size-10 shrink-0 place-items-center rounded-full text-muted-foreground"
          title={hidden ? L("Show answers", "উত্তর দেখান") : L("Hide answers to test yourself", "নিজেকে যাচাই করতে উত্তর লুকান")}
        >
          <FontAwesomeIcon icon={hidden ? faEyeSlash : faEye} />
        </button>
      </div>

      {loading && !data ? (
        <div className="grid gap-3">{[0, 1, 2].map((i) => <div key={i} className="card h-24 animate-pulse" />)}</div>
      ) : items.length === 0 ? (
        <EmptyState icon={<FontAwesomeIcon icon={faEarthAsia} />} title={L("Nothing here yet", "এখনো কিছু নেই")} text={L("New questions come every Sunday.", "প্রতি রবিবার নতুন প্রশ্ন যোগ হয়।")} />
      ) : (
        <ol className="grid gap-3">
          {items.map((item, i) => (
            <Question key={item.id} item={item} n={i + 1} hidden={hidden} />
          ))}
        </ol>
      )}

      {current && (
        <a href={`/current-affairs/week/${current}`} target="_blank" rel="noopener" className="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">
          {L("Open this week's page to share", "এই সপ্তাহের পাতা খুলুন ও শেয়ার করুন")} <FontAwesomeIcon icon={faArrowUpRightFromSquare} className="text-xs" />
        </a>
      )}
    </div>
  )
}

function Question({ item, n, hidden }) {
  const { L, num } = useApp()
  const [open, setOpen] = useState(false)
  const showAnswer = !hidden || open

  return (
    <li className="card bn p-4">
      <div className="flex gap-3">
        <span className="grid size-7 shrink-0 place-items-center rounded-full bg-primary/10 text-sm font-bold text-primary">{num(n)}</span>
        <div className="min-w-0 flex-1">
          {item.topic && <p className="mb-0.5 text-xs font-semibold text-muted-foreground">{item.topic}</p>}
          <p className="font-semibold leading-snug">{item.question}</p>
          {showAnswer ? (
            <>
              <p className="mt-2 rounded-lg bg-success/10 px-3 py-1.5 font-semibold text-success-ink">{L("Answer", "উত্তর")}: {item.answer}</p>
              <p className="mt-2 text-sm leading-relaxed text-muted-foreground">{item.detail}</p>
              <a href={item.path} target="_blank" rel="noopener" className="mt-1.5 inline-block text-xs font-semibold text-primary">
                {L("Details & source", "বিস্তারিত ও সূত্র")} →
              </a>
            </>
          ) : (
            <button onClick={() => setOpen(true)} className="mt-2 rounded-full border px-3 py-1 text-xs font-semibold text-primary">
              {L("Show answer", "উত্তর দেখুন")}
            </button>
          )}
        </div>
      </div>
    </li>
  )
}
