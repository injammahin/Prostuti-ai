import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faArrowRight,
  faBookOpen,
  faBuildingColumns,
  faBullhorn,
  faCalendarDay,
  faChevronRight,
  faFileLines,
  faHourglassHalf,
  faLayerGroup,
  faListCheck,
  faStopwatch,
} from "@fortawesome/free-solid-svg-icons"
import { HeroCard, SectionTitle, IconBox, NoticeCard, EmptyState, Pill } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { localDigits } from "@/lib/format"
import { DATE_STATUS, fitsGroup, groupById, institutionName } from "@/lib/admission"
import { useInstitutions } from "@/pages/uni/Universities"
import { admissionNotices } from "@/pages/uni/shared"
import { useNoticesVersion } from "@/lib/notices-store"
import { cn } from "@/lib/utils"

function greeting(L) {
  const h = new Date().getHours()
  return h < 12 ? L("Good morning", "শুভ সকাল") : h < 17 ? L("Good afternoon", "শুভ অপরাহ্ন") : L("Good evening", "শুভ সন্ধ্যা")
}

const todayIso = () => new Date().toISOString().slice(0, 10)
const daysUntil = (iso) => Math.max(0, Math.round((new Date(`${iso}T00:00:00`) - new Date(`${todayIso()}T00:00:00`)) / 86400000))
const DOT = { confirmed: "bg-success", reported: "bg-warning" }

/**
 * Upcoming unit tests, soonest first: the student's target universities when they have any, otherwise every
 * university; units their HSC group usually sits come first.
 */
function upcomingTests(institutions, targets, group) {
  const pool = targets.length ? institutions.filter((i) => targets.includes(i.code)) : institutions
  const today = todayIso()
  return pool
    .flatMap((institution) => (institution.units ?? []).map((unit) => ({ unit, institution })))
    .filter(({ unit }) => unit.exam_date && unit.exam_date >= today)
    .filter(({ unit }) => !group || !(unit.usual_groups ?? []).length || unit.usual_groups.includes(group))
    .sort((a, b) => a.unit.exam_date.localeCompare(b.unit.exam_date))
}

/** The four things students come here for, as big friendly tiles. */
function QuickActions() {
  const { L } = useApp()
  const tiles = [
    { to: "/uni/universities", icon: faFileLines, tone: "from-sky-500 to-blue-600", title: L("Previous questions", "বিগত প্রশ্ন"), text: L("Real papers, year by year", "বছরভিত্তিক আসল প্রশ্নপত্র") },
    { to: "/uni/universities", icon: faListCheck, tone: "from-emerald-500 to-teal-600", title: L("Unit practice", "ইউনিট অনুশীলন"), text: L("Mixed questions of your unit", "আপনার ইউনিটের মিশ্র প্রশ্ন") },
    { to: "/uni/subjects", icon: faBookOpen, tone: "from-violet-500 to-purple-600", title: L("Subject practice", "বিষয়ভিত্তিক"), text: L("Physics, Chemistry, English…", "পদার্থ, রসায়ন, ইংরেজি…") },
    { to: "/uni/notices", icon: faBullhorn, tone: "from-amber-500 to-orange-600", title: L("Admission notices", "ভর্তি বিজ্ঞপ্তি"), text: L("Dates, circulars, results", "তারিখ, বিজ্ঞপ্তি, ফলাফল") },
  ]
  return (
    <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
      {tiles.map((t) => (
        <Link key={t.title} to={t.to} className="card group relative overflow-hidden rounded-2xl p-4 transition-all hover:-translate-y-0.5 hover:shadow-md">
          <span className={cn("grid size-11 place-items-center rounded-xl bg-gradient-to-br text-white shadow-sm", t.tone)}>
            <FontAwesomeIcon icon={t.icon} />
          </span>
          <p className="mt-3 text-[0.95rem] leading-tight font-bold group-hover:text-primary">{t.title}</p>
          <p className="mt-0.5 line-clamp-1 text-xs text-muted-foreground">{t.text}</p>
          <FontAwesomeIcon icon={faArrowRight} className="absolute top-4 right-4 text-xs text-muted-foreground/60 transition-transform group-hover:translate-x-0.5 group-hover:text-primary" />
        </Link>
      ))}
    </div>
  )
}

/** The hero's countdown to the next test. */
function Countdown({ test }) {
  const { L, num, fmtDate } = useApp()
  if (!test) return null
  const days = daysUntil(test.unit.exam_date)
  return (
    <Link
      to={`/uni/units/${test.unit.id}`}
      className="group flex items-center gap-4 rounded-2xl bg-white/12 p-4 ring-1 ring-white/20 backdrop-blur transition-colors hover:bg-white/18 md:w-72 md:flex-col md:items-stretch md:gap-2 md:p-5"
    >
      <div className="text-center md:text-left">
        <p className="hidden text-xs font-semibold tracking-wide text-white/70 uppercase md:block">{L("Next test", "পরবর্তী পরীক্ষা")}</p>
        <p className="text-4xl leading-none font-extrabold md:mt-1 md:text-5xl">{num(days)}</p>
        <p className="mt-1 text-xs font-semibold text-white/75">{L(days === 1 ? "day left" : "days left", "দিন বাকি")}</p>
      </div>
      <div className="min-w-0 flex-1 border-l border-white/20 pl-4 md:border-t md:border-l-0 md:pt-2 md:pl-0">
        <p className="truncate font-bold">{L(test.unit.name_en, test.unit.name_bn)}</p>
        <p className="truncate text-xs text-white/75">{institutionName(test.institution, L, true)}</p>
        <p className="mt-1 inline-flex items-center gap-1.5 text-xs text-white/85">
          <FontAwesomeIcon icon={faCalendarDay} />
          {L("Tentative", "সম্ভাব্য")}: {fmtDate(test.unit.exam_date, { day: "numeric", month: "short", year: "numeric" })}
        </p>
      </div>
    </Link>
  )
}

/** Next few tests as a date timeline; each row opens the unit. */
function UpcomingList({ tests }) {
  const { L, num, fmtDate } = useApp()
  if (!tests.length) {
    return <EmptyState icon={<FontAwesomeIcon icon={faCalendarDay} />} title={L("No test dates yet", "এখনো কোনো পরীক্ষার তারিখ নেই")} text={L("Dates appear here as universities announce them.", "বিশ্ববিদ্যালয় তারিখ ঘোষণা করলেই এখানে দেখাবে।")} />
  }
  return (
    <div className="card divide-y overflow-hidden rounded-2xl p-0">
      {tests.map(({ unit, institution }) => {
        const days = daysUntil(unit.exam_date)
        const d = new Date(`${unit.exam_date}T00:00:00`)
        return (
          <Link key={unit.id} to={`/uni/units/${unit.id}`} className="group flex items-center gap-3 px-3.5 py-3 transition-colors hover:bg-secondary/40 md:px-4">
            <span className="grid w-12 shrink-0 place-items-center rounded-xl bg-secondary py-1.5 text-center leading-none text-primary">
              <span className="text-lg font-extrabold">{num(d.getDate())}</span>
              <span className="mt-0.5 text-[0.65rem] font-semibold">{fmtDate(unit.exam_date, { month: "short" })}</span>
            </span>
            <span className="min-w-0 flex-1">
              <span className="block truncate text-sm font-bold group-hover:text-primary">{L(unit.name_en, unit.name_bn)}</span>
              <span className="flex items-center gap-1.5 truncate text-xs text-muted-foreground">
                <span className={cn("size-1.5 shrink-0 rounded-full", DOT[unit.date_status] ?? "bg-muted-foreground/50")} title={L(...(DATE_STATUS[unit.date_status] ?? DATE_STATUS.verify))} />
                {institutionName(institution, L, true)}
              </span>
            </span>
            <span className={cn("shrink-0 rounded-full px-2.5 py-1 text-[0.7rem] font-bold", days <= 30 ? "bg-destructive/10 text-destructive-ink" : days <= 90 ? "bg-warning/15 text-warning-ink" : "bg-muted text-muted-foreground")}>
              {L(`${days} days`, `${num(days)} দিন`)}
            </span>
          </Link>
        )
      })}
    </div>
  )
}

/** A target university with direct links to its units. */
function TargetCard({ institution, group }) {
  const { L } = useApp()
  const units = (institution.units ?? []).filter((u) => !group || !(u.usual_groups ?? []).length || u.usual_groups.includes(group))
  const shown = units.length ? units : institution.units ?? []
  return (
    <div className="card rounded-2xl p-3.5">
      <Link to={`/uni/universities/${institution.code}`} className="group flex items-center gap-3">
        <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-primary text-sm text-primary-foreground">
          <FontAwesomeIcon icon={institution.admission_type === "cluster" ? faLayerGroup : faBuildingColumns} />
        </span>
        <span className="min-w-0 flex-1 truncate text-sm font-bold group-hover:text-primary">{institutionName(institution, L)}</span>
        <FontAwesomeIcon icon={faChevronRight} className="text-[0.65rem] text-muted-foreground" />
      </Link>
      {shown.length > 0 && (
        <div className="mt-2.5 flex flex-wrap gap-1.5">
          {shown.slice(0, 5).map((u) => (
            <Link key={u.id} to={`/uni/units/${u.id}`} className="rounded-full border bg-card px-2.5 py-1 text-[0.72rem] font-semibold transition-colors hover:border-primary hover:bg-secondary/50 hover:text-primary">
              {L(u.name_en, u.name_bn)}
            </Link>
          ))}
        </div>
      )}
    </div>
  )
}

export default function UniHome() {
  useNoticesVersion()
  const { user, L, num, fmtDate } = useApp()
  const admission = user?.admission ?? {}
  const group = groupById(admission.group)
  const targetCodes = admission.targets ?? []
  const { data: institutionsData } = useInstitutions()
  const institutions = institutionsData?.data ?? []
  const targets = targetCodes.map((code) => institutions.find((i) => i.code === code)).filter(Boolean)
  const tests = upcomingTests(institutions, targetCodes, admission.group)
  const firstName = (user?.name || "").split(" ")[0]
  const latest = admissionNotices().slice(0, 4)
  const suggestions = institutions.filter((i) => !targetCodes.includes(i.code) && fitsGroup(i, admission.group)).slice(0, 4)

  return (
    <div className="space-y-7">
      <HeroCard className="relative overflow-hidden pb-6 md:pb-7">
        {/* Soft decorative light, behind the content. */}
        <span aria-hidden="true" className="pointer-events-none absolute -top-20 -right-16 size-72 rounded-full bg-white/10 blur-3xl" />
        <span aria-hidden="true" className="pointer-events-none absolute -bottom-24 left-1/3 size-64 rounded-full bg-sky-300/15 blur-3xl" />

        <div className="relative flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
          <div className="min-w-0">
            <p className="text-sm font-medium text-white/70">{fmtDate(new Date(), { weekday: "long", day: "numeric", month: "long" })}</p>
            <h1 className="mt-1 text-[1.6rem] leading-tight md:text-[2.1rem]">
              {greeting(L)}
              {firstName && `, ${firstName}`} 👋
            </h1>
            <p className="mt-2 max-w-xl text-sm text-white/80 md:text-base">
              {group
                ? L(
                    `${group.name[0]} group${admission.hsc_year ? `, HSC ${admission.hsc_year}` : ""}. In the GST cluster you sit the ${group.gstUnit[0]}.`,
                    `${group.name[1]} বিভাগ${admission.hsc_year ? `, এইচএসসি ${localDigits(admission.hsc_year)}` : ""}। গুচ্ছ ভর্তি পরীক্ষায় আপনার ইউনিট: ${group.gstUnit[1]}।`
                  )
                : L("Tell us your HSC group to see your units and subjects.", "আপনার ইউনিট ও বিষয় দেখতে এইচএসসি বিভাগ বেছে নিন।")}
            </p>
            {targets.length > 0 && (
              <div className="mt-3 flex flex-wrap gap-1.5">
                {targets.map((t) => (
                  <Link key={t.code} to={`/uni/universities/${t.code}`} className="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold ring-1 ring-white/15 hover:bg-white/25">
                    {institutionName(t, L, true)}
                  </Link>
                ))}
              </div>
            )}
            <div className="mt-5 flex flex-wrap gap-2.5">
              <Link to={tests[0] ? `/uni/units/${tests[0].unit.id}` : "/uni/universities"} className="inline-flex h-11 items-center gap-2 rounded-full bg-white px-5 text-sm font-bold text-primary shadow-sm transition-transform hover:-translate-y-0.5">
                <FontAwesomeIcon icon={faListCheck} /> {L("Start practising", "অনুশীলন শুরু করুন")}
              </Link>
              <Link to="/uni/notices" className="inline-flex h-11 items-center gap-2 rounded-full bg-white/15 px-5 text-sm font-semibold ring-1 ring-white/20 hover:bg-white/25">
                <FontAwesomeIcon icon={faBullhorn} /> {L("Admission notices", "ভর্তি বিজ্ঞপ্তি")}
              </Link>
            </div>
          </div>
          <Countdown test={tests[0]} />
        </div>
      </HeroCard>

      <QuickActions />

      <div className="grid gap-7 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div className="min-w-0 space-y-7">
          <section>
            <SectionTitle title={targets.length ? L("Your upcoming tests", "আপনার আসন্ন পরীক্ষা") : L("Upcoming admission tests", "আসন্ন ভর্তি পরীক্ষা")} to="/uni/universities" />
            <UpcomingList tests={tests.slice(0, 5)} />
            <p className="mt-2 text-[0.7rem] text-muted-foreground">{L("All dates are tentative until each university's final notice.", "প্রতিটি বিশ্ববিদ্যালয়ের চূড়ান্ত বিজ্ঞপ্তি পর্যন্ত সব তারিখ সম্ভাব্য।")}</p>
          </section>

          <section>
            <SectionTitle title={L("Latest admission notices", "সর্বশেষ ভর্তি বিজ্ঞপ্তি")} to="/uni/notices" />
            {latest.length ? (
              <div className="space-y-3">
                {latest.map((n) => (
                  <NoticeCard key={n.slug} n={n} base="/uni/notices" />
                ))}
              </div>
            ) : (
              <EmptyState
                icon={<FontAwesomeIcon icon={faBullhorn} />}
                title={L("No admission notices yet", "এখনো কোনো ভর্তি বিজ্ঞপ্তি নেই")}
                text={L("Admission circulars, exam dates and results appear here as soon as they are published.", "ভর্তি বিজ্ঞপ্তি, পরীক্ষার তারিখ ও ফলাফল প্রকাশ হলেই এখানে দেখাবে।")}
              />
            )}
          </section>
        </div>

        <aside className="space-y-7">
          <section>
            <SectionTitle title={L("Your universities", "আপনার লক্ষ্য")} to="/uni/universities" linkLabel={targets.length ? L("Change", "পরিবর্তন") : L("Choose", "বেছে নিন")} />
            {targets.length ? (
              <div className="space-y-2.5">
                {targets.map((t) => (
                  <TargetCard key={t.code} institution={t} group={admission.group} />
                ))}
              </div>
            ) : (
              <div className="card rounded-2xl p-4">
                <p className="text-sm font-semibold">{L("Where are you aiming?", "কোথায় ভর্তি হতে চান?")}</p>
                <p className="mt-0.5 text-xs text-muted-foreground">{L("Add universities to see their dates and units here.", "লক্ষ্য যোগ করলে তাদের তারিখ ও ইউনিট এখানে দেখাবে।")}</p>
                <div className="mt-3 flex flex-wrap gap-1.5">
                  {suggestions.map((i) => (
                    <Link key={i.code} to={`/uni/universities/${i.code}`} className="rounded-full border px-2.5 py-1 text-xs font-semibold hover:border-primary hover:text-primary">
                      {institutionName(i, L, true)}
                    </Link>
                  ))}
                </div>
                <Link to="/uni/universities" className="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">
                  {L("See all universities", "সব বিশ্ববিদ্যালয় দেখুন")} <FontAwesomeIcon icon={faArrowRight} className="text-xs" />
                </Link>
              </div>
            )}
          </section>

          {group && (
            <section>
              <SectionTitle title={L("Your subjects", "আপনার বিষয়")} to="/uni/subjects" />
              <div className="card flex flex-wrap gap-1.5 rounded-2xl p-3.5">
                {group.subjects.map(([en, bn]) => (
                  <Link key={en} to="/uni/subjects" className="rounded-full bg-secondary/70 px-3 py-1.5 text-xs font-semibold text-foreground/85 transition-colors hover:bg-primary hover:text-primary-foreground">
                    {L(en, bn)}
                  </Link>
                ))}
              </div>
            </section>
          )}

          {/* How to use the portal, in four steps. */}
          <section className="card rounded-2xl p-4">
            <p className="mb-3 text-sm font-bold">{L("How to prepare here", "এখানে যেভাবে প্রস্তুতি নেবেন")}</p>
            <ol className="space-y-2.5">
              {[
                L("Pick your university", "বিশ্ববিদ্যালয় বেছে নিন"),
                L("Open your unit", "আপনার ইউনিট খুলুন"),
                L("Solve previous papers", "বিগত প্রশ্ন সমাধান করুন"),
                L("Practise weak subjects", "দুর্বল বিষয় অনুশীলন করুন"),
              ].map((step, i) => (
                <li key={step} className="flex items-center gap-2.5 text-sm">
                  <span className="grid size-6 shrink-0 place-items-center rounded-full bg-primary/10 text-xs font-bold text-primary">{num(i + 1)}</span>
                  {step}
                </li>
              ))}
            </ol>
          </section>

          <div className="flex items-start gap-3 rounded-2xl border border-dashed p-4">
            <IconBox tone="warning">
              <FontAwesomeIcon icon={faStopwatch} />
            </IconBox>
            <div className="min-w-0">
              <p className="text-sm font-semibold">
                {L("Timed model tests", "সময় ধরে মডেল টেস্ট")} <Pill tone="warning">{L("Soon", "শীঘ্রই")}</Pill>
              </p>
              <p className="mt-1 text-xs text-muted-foreground">
                <FontAwesomeIcon icon={faHourglassHalf} className="mr-1" />
                {L("Full timed tests for your units are being prepared.", "আপনার ইউনিটের পূর্ণাঙ্গ সময় ধরা মডেল টেস্ট তৈরি হচ্ছে।")}
              </p>
            </div>
          </div>
        </aside>
      </div>
    </div>
  )
}
