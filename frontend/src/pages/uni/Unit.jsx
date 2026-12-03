import { useState } from "react"
import { Link, useNavigate, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faFileLines, faListCheck, faPlay, faHourglassHalf } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { PageHeader, Panel, IconBox, Segmented, EmptyState } from "@/components/shared"
import { PageLoader } from "@/components/Loaders"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { admissionApi, practiceApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { institutionName } from "@/lib/admission"
import { GroupsNote, OfficialSite, TestDate } from "@/pages/uni/parts"
import { cn } from "@/lib/utils"

const COUNTS = [10, 20, 30, 50]

function Soon({ text }) {
  const { L } = useApp()
  return (
    <div className="flex items-start gap-3 rounded-xl border border-dashed bg-muted/30 p-4 text-sm text-muted-foreground">
      <FontAwesomeIcon icon={faHourglassHalf} className="mt-0.5 text-warning-ink" />
      <span>
        <b className="block font-semibold text-foreground">{L("Being added", "যোগ করা হচ্ছে")}</b>
        {text}
      </span>
    </div>
  )
}

export default function UniUnit() {
  const { id } = useParams()
  const { L, num } = useApp()
  const nav = useNavigate()
  const { data, loading, error } = useApi(() => admissionApi.unit(id), [id], { key: `admission-unit-${id}` })
  const [subject, setSubject] = useState("")
  const [count, setCount] = useState(20)
  const [busy, setBusy] = useState(null)
  const [chosenTab, setTab] = useState(null)

  if (loading) return <PageLoader />
  const unit = data?.data
  if (error || !unit) {
    return <EmptyState title={L("Unit not found", "ইউনিট পাওয়া যায়নি")} action={<Link to="/uni/universities" className="font-semibold text-primary">{L("All universities", "সব বিশ্ববিদ্যালয়")}</Link>} />
  }

  const start = async (key, options) => {
    setBusy(key)
    try {
      const session = await practiceApi.start({ unit: unit.id, ...options })
      if (!session.total) {
        toast.info(L("No questions here yet.", "এখানে এখনো কোনো প্রশ্ন নেই।"))
        return
      }
      nav(`/uni/practice/${session.id}`)
    } catch (e) {
      toast.error(e.message || L("Could not start. Please try again.", "শুরু করা যায়নি। আবার চেষ্টা করুন।"))
    } finally {
      setBusy(null)
    }
  }

  // Open on previous questions when there are any, otherwise on practice.
  const tab = chosenTab ?? (unit.sessions.length || !unit.total ? "past" : "practice")
  const practiceTotal = subject ? (unit.subjects.find((s) => s.slug === subject)?.total ?? 0) : unit.total
  // A choice larger than the questions available falls back to the smallest option.
  const chosenCount = count > practiceTotal ? COUNTS[0] : count

  return (
    <div>
      <PageHeader back={`/uni/universities/${unit.institution.code}`} title={L(unit.name_en, unit.name_bn)} subtitle={institutionName(unit.institution, L)} />

      {/* Date, usual groups and the official site as one row of chips (scrolls sideways on small phones). */}
      <div className="no-scrollbar -mx-4 mb-2 flex items-center gap-2 overflow-x-auto px-4 md:mx-0 md:px-0">
        {unit.exam_date ? <TestDate unit={unit} compact className="shrink-0 bg-card ring-1 ring-border" /> : <TestDate unit={unit} className="shrink-0 rounded-full bg-card px-2.5 py-1 whitespace-nowrap ring-1 ring-border" />}
        {(unit.usual_groups ?? []).length > 0 && (
          <span className="shrink-0 rounded-full bg-card px-2.5 py-1 text-[0.7rem] font-medium whitespace-nowrap ring-1 ring-border">
            <GroupsNote unit={unit} className="text-[0.7rem]" />
          </span>
        )}
        {unit.institution.official_url && (
          <OfficialSite url={unit.institution.official_url} className="shrink-0 rounded-full bg-card px-2.5 py-1 text-[0.7rem] whitespace-nowrap ring-1 ring-border" />
        )}
      </div>
      {(unit.covers || unit.note) && (
        <p className="mb-2 text-xs text-muted-foreground">
          {unit.covers && <>{L("Covers:", "অন্তর্ভুক্ত:")} {unit.covers} </>}
          {unit.note}
        </p>
      )}

      {/* Two options as tabs on one line: previous questions | practice. */}
      <div role="tablist" className="mt-4 mb-4 grid grid-cols-2 gap-1 rounded-full border bg-card p-1 shadow-sm">
        {[
          { key: "past", icon: faFileLines, label: L("Previous questions", "বিগত প্রশ্ন"), badge: unit.sessions.length },
          { key: "practice", icon: faListCheck, label: L("Practice", "অনুশীলন"), badge: unit.total },
        ].map((t) => (
          <button
            key={t.key}
            type="button"
            role="tab"
            aria-selected={tab === t.key}
            onClick={() => setTab(t.key)}
            className={cn(
              "flex h-10 min-w-0 items-center justify-center gap-2 rounded-full px-3 text-sm font-semibold transition-all",
              tab === t.key ? "bg-primary text-primary-foreground shadow-md shadow-primary/20" : "text-muted-foreground hover:text-foreground"
            )}
          >
            <FontAwesomeIcon icon={t.icon} className="shrink-0" />
            <span className="truncate">{t.label}</span>
            {t.badge > 0 && (
              <span className={cn("hidden shrink-0 rounded-full px-1.5 text-[0.7rem] sm:inline", tab === t.key ? "bg-white/20" : "bg-muted")}>{num(t.badge)}</span>
            )}
          </button>
        ))}
      </div>

      <div>
        {/* Option 1: previous admission questions of this unit, one paper per session. */}
        <Panel className={cn("flex-col", tab === "past" ? "flex" : "hidden")}>
          <div className="mb-4 flex items-center gap-3">
            <IconBox tone="primary">
              <FontAwesomeIcon icon={faFileLines} />
            </IconBox>
            <div>
              <h2 className="text-lg font-bold">{L("Previous questions", "বিগত প্রশ্ন")}</h2>
              <p className="text-sm text-muted-foreground">{L("Real questions from past admission tests, with answers.", "আগের ভর্তি পরীক্ষার আসল প্রশ্ন, উত্তরসহ।")}</p>
            </div>
          </div>
          {unit.sessions.length ? (
            // Every session on one line (scrolls sideways); each opens that year's question paper.
            <div className="no-scrollbar flex gap-2 overflow-x-auto pb-1">
              {unit.sessions.map((s) => (
                <Link
                  key={s.session}
                  to={`/uni/units/${unit.id}/papers/${encodeURIComponent(s.session)}`}
                  className="group flex shrink-0 flex-col items-center rounded-xl border bg-card px-3.5 py-2 text-center transition-all hover:-translate-y-0.5 hover:border-primary hover:bg-secondary/40"
                >
                  <span className="text-sm font-bold whitespace-nowrap group-hover:text-primary">{s.session}</span>
                  <span className="text-[0.7rem] whitespace-nowrap text-muted-foreground">{L(`${s.total} Qs`, `${num(s.total)}টি প্রশ্ন`)}</span>
                </Link>
              ))}
            </div>
          ) : (
            <Soon text={L("Previous questions of this unit are being added. Check back soon.", "এই ইউনিটের বিগত প্রশ্ন যোগ করা হচ্ছে। শিগগিরই আবার দেখুন।")} />
          )}
        </Panel>

        {/* Option 2: practice from all of this unit's questions, new ones first. */}
        <Panel className={cn("flex-col", tab === "practice" ? "flex" : "hidden")}>
          <div className="mb-4 flex items-center gap-3">
            <IconBox tone="success">
              <FontAwesomeIcon icon={faListCheck} />
            </IconBox>
            <div>
              <h2 className="text-lg font-bold">{L("Practice", "অনুশীলন")}</h2>
              <p className="text-sm text-muted-foreground">{L("Mixed questions of this unit; ones you haven't answered come first.", "এই ইউনিটের মিশ্র প্রশ্ন; যেগুলো আগে উত্তর দেননি সেগুলো আগে।")}</p>
            </div>
          </div>
          {unit.total ? (
            <>
              {unit.subjects.length > 1 && (
                <>
                  <p className="mb-2 text-sm font-medium">{L("Subject", "বিষয়")}</p>
                  <Segmented
                    className="mb-4"
                    value={subject}
                    onChange={setSubject}
                    options={[{ value: "", label: L("All subjects", "সব বিষয়") }, ...unit.subjects.map((s) => ({ value: s.slug, label: L(s.name, s.name_bn || s.name) }))]}
                  />
                </>
              )}
              <p className="mb-2 text-sm font-medium">{L("How many questions?", "কয়টি প্রশ্ন?")}</p>
              <div className="mb-5 grid grid-cols-4 gap-2">
                {COUNTS.map((c) => (
                  <button
                    key={c}
                    type="button"
                    disabled={c > practiceTotal && c !== COUNTS[0]}
                    onClick={() => setCount(c)}
                    className={cn("h-11 rounded-xl border bg-card font-semibold disabled:opacity-40", chosenCount === c && "border-primary bg-primary text-primary-foreground")}
                  >
                    {num(c)}
                  </button>
                ))}
              </div>
              <Button
                className="mt-auto h-12 rounded-full text-base"
                disabled={busy !== null}
                onClick={() => start("drill", { mode: "drill", subject: subject || undefined, count: Math.max(5, Math.min(chosenCount, practiceTotal)) })}
              >
                <FontAwesomeIcon icon={faPlay} /> {busy === "drill" ? L("Opening…", "খুলছে…") : L("Start practice", "অনুশীলন শুরু করুন")}
              </Button>
              <p className="mt-2 text-center text-xs text-muted-foreground">{L(`${practiceTotal} questions available`, `${num(practiceTotal)}টি প্রশ্ন আছে`)}</p>
            </>
          ) : (
            <Soon text={L("Practice questions for this unit are being added. Check back soon.", "এই ইউনিটের অনুশীলনের প্রশ্ন যোগ করা হচ্ছে। শিগগিরই আবার দেখুন।")} />
          )}
        </Panel>
      </div>

      {Array.isArray(unit.chapters) && unit.chapters.length > 0 && (
        <Panel className="mt-6">
          <h2 className="mb-3 text-base font-bold">{L("Questions by HSC Chapter", "এইচএসসি অধ্যায়ভিত্তিক পরিসংখ্যান")}</h2>
          <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            {unit.chapters.map((ch) => (
              <Link
                key={`${ch.subject_slug}-${ch.chapter}`}
                to={`/admission/subject/${ch.subject_slug}/${encodeURIComponent(ch.chapter)}`}
                className="flex items-center justify-between rounded-xl border bg-card px-3.5 py-2.5 text-sm transition-colors hover:border-primary/40"
              >
                <div className="min-w-0 pr-2">
                  <div className="truncate font-semibold">{ch.chapter}</div>
                  <div className="text-xs text-muted-foreground">{L(ch.subject_name, ch.subject_name_bn || ch.subject_name)}</div>
                </div>
                <span className="shrink-0 rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-bold text-primary">
                  {num(ch.total)}
                </span>
              </Link>
            ))}
          </div>
        </Panel>
      )}
    </div>
  )
}
