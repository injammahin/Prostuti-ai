import { useMemo, useState } from "react"
import { Link } from "react-router"
import { toast } from "sonner"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faBell,
  faBriefcase,
  faBuilding,
  faBuildingColumns,
  faChalkboardUser,
  faCheck,
  faChevronRight,
  faHourglassHalf,
  faLandmark,
  faSchool,
  faUserTie,
} from "@fortawesome/free-solid-svg-icons"
import { Crumbs, PageHeader, Segmented, IconBox, Pill, NoticeCard, SectionTitle } from "@/components/shared"
import { Icon } from "@/components/icon"
import { exams, examFamilies, notices } from "@/lib/data"
import { daysUntil, fmtDate, relDays, td } from "@/lib/format"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"
import { useNoticesVersion } from "@/lib/notices-store"

/** Sections of the notice board (same keys as Laravel's Notice::CATEGORIES). */
const SECTIONS = [
  { key: "govt", name: "Govt", nameBn: "সরকারি", icon: faLandmark, tone: "primary" },
  { key: "autonomous", name: "Autonomous", nameBn: "স্বায়ত্তশাসিত", icon: faBuilding, tone: "info" },
  { key: "bank", name: "Bank", nameBn: "ব্যাংক", icon: faBuildingColumns, tone: "warning" },
  { key: "bcs", name: "BCS", nameBn: "বিসিএস", icon: faUserTie, tone: "primary" },
  { key: "ntrca", name: "NTRCA", nameBn: "এনটিআরসিএ", icon: faChalkboardUser, tone: "chart5" },
  { key: "primary", name: "Primary", nameBn: "প্রাথমিক", icon: faSchool, tone: "success" },
  { key: "others", name: "Others", nameBn: "অন্যান্য", icon: faBriefcase, tone: "muted" },
]

/** The notice-board section each exam's circulars are in. */
const EXAM_SECTION = { "bcs-general": "bcs", ntrca: "ntrca", "primary-teacher": "primary", "combined-bank": "bank", "bangladesh-bank": "bank" }

const isOpen = (n) => n.status === "open" || n.status === "closing"
const closingSoon = (n) => isOpen(n) && n.applyUntil && daysUntil(n.applyUntil) <= 3

export default function Exams({ inApp = false }) {
  const noticesVersion = useNoticesVersion()
  const { followed, toggleFollow, user, L, num } = useApp()
  const [family, setFamily] = useState("all")
  useSeo(
    inApp
      ? {}
      : {
          title: "Govt Job Exams & Open Circulars | সরকারি চাকরির পরীক্ষা ও বিজ্ঞপ্তি | bd3schools",
          description: "Open govt, autonomous and bank job circulars by type, deadlines closing soon, and exam format, marks and syllabus for BCS, NTRCA, Primary and bank jobs.",
        }
  )
  const list = exams.filter((e) => family === "all" || e.family === family)
  const base = inApp ? "/app/exams" : "/exams"
  const noticeBase = inApp ? "/app/notices" : "/notices"
  const sectionLink = (key) => (inApp ? "/app/notices" : `/notices/category/${key}`)

  const { open, bySection, soon } = useMemo(() => {
    const open = notices.filter(isOpen)
    const bySection = Object.fromEntries(SECTIONS.map((s) => [s.key, open.filter((n) => n.category === s.key)]))
    const soon = open
      .filter((n) => n.applyUntil && daysUntil(n.applyUntil) >= 0)
      .sort((a, b) => a.applyUntil.localeCompare(b.applyUntil))
      .slice(0, 5)
    return { open, bySection, soon }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [noticesVersion])

  /** Open circulars of an exam: linked to it, or in its section without an exam of their own. */
  const examNotices = (slug) => open.filter((n) => n.exam === slug || (!n.exam && n.category === EXAM_SECTION[slug]))

  const body = (
    <>
      {!inApp && <Crumbs items={[[L("Exams", "পরীক্ষা")]]} />}
      <PageHeader
        title={L("Exams & job circulars", "পরীক্ষা ও নিয়োগ বিজ্ঞপ্তি")}
        subtitle={L(
          `${open.length} circulars are open right now. Pick a type to see them, or prepare for your exam below.`,
          `এই মুহূর্তে ${num(open.length)}টি বিজ্ঞপ্তিতে আবেদন চলছে। ধরন বেছে দেখুন, অথবা নিচে আপনার পরীক্ষার প্রস্তুতি নিন।`
        )}
      />

      {/* Open circulars by type */}
      <section>
        <SectionTitle title={L("Open circulars by type", "ধরন অনুযায়ী চলমান বিজ্ঞপ্তি")} to={noticeBase} linkLabel={L("All notices", "সব নোটিশ")} />
        <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
          {SECTIONS.map((s) => {
            const items = bySection[s.key] ?? []
            const urgent = items.filter(closingSoon).length
            return (
              <Link
                key={s.key}
                to={sectionLink(s.key)}
                className={cn("card lift group flex items-center gap-2.5 p-3", !items.length && "opacity-60")}
              >
                <IconBox tone={s.tone} className="size-9 text-sm">
                  <FontAwesomeIcon icon={s.icon} />
                </IconBox>
                <div className="min-w-0 flex-1">
                  <p className="truncate text-sm font-semibold leading-tight">{L(s.name, s.nameBn)}</p>
                  <p className="text-xs text-muted-foreground">
                    <span className="text-base font-extrabold text-foreground">{num(items.length)}</span> {L("open", "চলমান")}
                  </p>
                  {urgent > 0 && (
                    <p className="flex items-center gap-1 text-[0.7rem] font-semibold text-destructive-ink">
                      <FontAwesomeIcon icon={faHourglassHalf} className="text-[0.6rem]" /> {L(`${urgent} closing soon`, `${num(urgent)}টি শেষের পথে`)}
                    </p>
                  )}
                </div>
              </Link>
            )
          })}
        </div>
      </section>

      {/* Deadlines first */}
      {soon.length > 0 && (
        <section className="mt-8">
          <SectionTitle title={L("Closing soon", "শেষ সময় ঘনিয়ে এসেছে")} to={inApp ? "/app/calendar" : "/calendar"} linkLabel={L("Exam calendar", "পরীক্ষার ক্যালেন্ডার")} />
          <div className="space-y-2.5">
            {soon.map((n) => (
              <NoticeCard key={n.slug} n={n} compact base={noticeBase} />
            ))}
          </div>
        </section>
      )}

      {/* Exam preparation */}
      <section className="mt-8">
        <SectionTitle title={L("Prepare for your exam", "পরীক্ষার প্রস্তুতি")} />
        <Segmented options={[{ value: "all", label: L("All", "সব") }, ...examFamilies.map((f) => ({ value: f.id, label: L(f.name, f.nameBn) }))]} value={family} onChange={setFamily} />
        <div className="mt-4 grid gap-3 md:grid-cols-2">
          {list.map((e) => {
            const items = examNotices(e.slug)
            const next = items.filter((n) => n.applyUntil && daysUntil(n.applyUntil) >= 0).sort((a, b) => a.applyUntil.localeCompare(b.applyUntil))[0]
            const on = followed.includes(e.slug)
            return (
              <div key={e.slug} className="flex flex-col rounded-2xl border bg-card p-4">
                <Link to={`${base}/${e.slug}`} className="flex items-start gap-3">
                  <IconBox tone={e.color}>
                    <Icon name={e.icon} />
                  </IconBox>
                  <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                      <p className="font-semibold">{L(e.name, e.nameBn)}</p>
                      {e.comingSoon ? <Pill>{L("Prep soon", "শিগগিরই")}</Pill> : <Pill tone="success">{L("Full prep", "পূর্ণ প্রস্তুতি")}</Pill>}
                    </div>
                    <p className="bn text-sm text-muted-foreground">{L(e.nameBn, e.name)} · {td(e.orgShort)}</p>
                    <p className="mt-2 line-clamp-2 text-sm text-muted-foreground">{td(e.summary)}</p>
                  </div>
                  <FontAwesomeIcon icon={faChevronRight} className="mt-1 text-xs text-muted-foreground" />
                </Link>
                {next && (
                  <Link to={`${noticeBase}/${next.slug}`} className="mt-3 flex items-center gap-2 rounded-xl bg-secondary/60 px-3 py-2 text-xs">
                    <FontAwesomeIcon icon={faHourglassHalf} className={cn(daysUntil(next.applyUntil) <= 3 ? "text-destructive-ink" : "text-primary")} />
                    <span className="min-w-0 flex-1 truncate font-medium">{next.heading || next.title}</span>
                    <span className={cn("shrink-0 font-semibold", daysUntil(next.applyUntil) <= 3 ? "text-destructive-ink" : "text-muted-foreground")}>
                      {fmtDate(next.applyUntil, false)} · {relDays(next.applyUntil)}
                    </span>
                  </Link>
                )}
                <div className="mt-3 flex items-center justify-between border-t pt-3">
                  <Link to={sectionLink(EXAM_SECTION[e.slug] ?? "others")} className="text-xs font-semibold text-primary">
                    {L(`${items.length} open ${items.length === 1 ? "circular" : "circulars"}`, `${num(items.length)}টি চলমান বিজ্ঞপ্তি`)}
                  </Link>
                  <button
                    onClick={() => {
                      if (!user) return toast(L("Log in to follow exams", "পরীক্ষা ফলো করতে লগ ইন করুন"))
                      toggleFollow(e.slug)
                    }}
                    className={cn(
                      "flex h-8 items-center gap-1.5 rounded-full border px-3 text-xs font-semibold",
                      on ? "border-primary bg-secondary text-secondary-foreground" : "hover:bg-muted"
                    )}
                    aria-pressed={on}
                  >
                    <FontAwesomeIcon icon={on ? faCheck : faBell} /> {on ? L("Following", "ফলো করছেন") : L("Follow", "ফলো করুন")}
                  </button>
                </div>
              </div>
            )
          })}
        </div>
      </section>
    </>
  )
  return inApp ? body : <div className="mx-auto max-w-5xl px-4 py-6 md:py-10">{body}</div>
}
