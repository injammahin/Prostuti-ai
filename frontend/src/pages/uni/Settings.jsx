import { Link, useNavigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faArrowRight,
  faBriefcase,
  faBuildingColumns,
  faCalendarDays,
  faChartPie,
  faCheck,
  faCircleCheck,
  faFlask,
  faGraduationCap,
  faLandmark,
  faLanguage,
  faLayerGroup,
  faRightLeft,
} from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { HeroCard, Panel, IconBox, Pill } from "@/components/shared"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { localDigits } from "@/lib/format"
import { authApi } from "@/lib/api"
import { groupById, hscGroups, institutionName } from "@/lib/admission"
import { useSaveAdmission } from "@/pages/uni/shared"
import { useInstitutions } from "@/pages/uni/Universities"
import { cn } from "@/lib/utils"

const thisYear = new Date().getFullYear()
const HSC_YEARS = [thisYear - 1, thisYear, thisYear + 1, thisYear + 2]
const GROUP_ICONS = { science: faFlask, humanities: faLandmark, business: faChartPie }

/** A card's title row: icon, title, a short line under it, and an optional action on the right. */
function CardTitle({ icon, title, sub, action }) {
  return (
    <div className="mb-4 flex items-start gap-3">
      <IconBox tone="primary">
        <FontAwesomeIcon icon={icon} />
      </IconBox>
      <div className="min-w-0 flex-1">
        <h2 className="leading-tight font-bold">{title}</h2>
        {sub && <p className="mt-0.5 text-sm text-muted-foreground">{sub}</p>}
      </div>
      {action}
    </div>
  )
}

export default function UniSettings() {
  const { user, set, L, lang, isGuest } = useApp()
  const nav = useNavigate()
  const saveAdmission = useSaveAdmission()
  const { data: institutionsData } = useInstitutions()
  const admission = user?.admission ?? {}
  const group = groupById(admission.group)
  const targets = (admission.targets ?? []).map((code) => institutionsData?.data?.find((i) => i.code === code)).filter(Boolean)
  const initials = (user?.name || "S").split(" ").map((s) => s[0]).slice(0, 2).join("").toUpperCase()

  const save = (change) => {
    saveAdmission(change)
    toast.success(L("Saved", "সংরক্ষিত হয়েছে"), { duration: 1500 })
  }

  // Which universities fit a group is only advice, so the student's targets stay as they are.
  const pickGroup = (id) => id !== admission.group && save({ group: id })

  const toJobs = () => {
    set({ user: { ...user, track: "job" } })
    if (!isGuest) authApi.updateMe({ track: "job" }).then(({ data }) => set({ user: data })).catch(() => {})
    nav("/app")
  }

  return (
    <div className="mx-auto max-w-6xl space-y-5 md:space-y-6">
      {/* Who the student is and what they are preparing for, at a glance. */}
      <HeroCard className="flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-5">
        <span className="grid size-16 shrink-0 place-items-center rounded-2xl bg-white/15 text-2xl font-extrabold ring-1 ring-white/25 md:size-20 md:text-3xl">{initials}</span>
        <div className="min-w-0 flex-1">
          <p className="text-sm font-medium text-white/70">{L("Settings", "সেটিংস")}</p>
          <h1 className="truncate text-2xl leading-tight font-bold md:text-[1.9rem]">{user?.name || L("Student", "শিক্ষার্থী")}</h1>
          {user?.email && <p className="truncate text-sm text-white/75">{user.email}</p>}
          <div className="mt-3 flex flex-wrap gap-2">
            <span className="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">
              <FontAwesomeIcon icon={faGraduationCap} /> {L("University admission", "বিশ্ববিদ্যালয় ভর্তি")}
            </span>
            {group && <span className="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">{L(...group.name)}</span>}
            {admission.hsc_year && (
              <span className="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">
                {L("HSC", "এইচএসসি")} {localDigits(admission.hsc_year)}
              </span>
            )}
          </div>
        </div>
        <p className="flex items-center gap-1.5 text-xs text-white/75 sm:self-end">
          <FontAwesomeIcon icon={faCircleCheck} /> {isGuest ? L("Kept on this device", "এই ডিভাইসে সংরক্ষিত") : L("Changes save automatically", "পরিবর্তন নিজে থেকেই সংরক্ষিত হয়")}
        </p>
      </HeroCard>

      <div className="grid gap-5 md:gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div className="space-y-5 md:space-y-6">
          <Panel className="md:p-6">
            <CardTitle icon={faGraduationCap} title={L("HSC group", "এইচএসসি বিভাগ")} sub={L("Decides your units and subjects.", "আপনার ইউনিট ও বিষয় এ অনুযায়ী ঠিক হয়।")} />
            <div className="grid gap-3 sm:grid-cols-3">
              {hscGroups.map((g) => {
                const on = admission.group === g.id
                return (
                  <button
                    key={g.id}
                    type="button"
                    onClick={() => pickGroup(g.id)}
                    aria-pressed={on}
                    className={cn(
                      "group relative flex items-center gap-3 rounded-2xl border bg-card p-4 text-left transition-all sm:flex-col sm:items-start",
                      on ? "border-primary bg-secondary/50 shadow-md shadow-primary/10 ring-1 ring-primary" : "hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-sm"
                    )}
                  >
                    <span className={cn("grid size-11 shrink-0 place-items-center rounded-xl text-lg transition-colors", on ? "bg-primary text-primary-foreground" : "bg-muted text-muted-foreground group-hover:text-primary")}>
                      <FontAwesomeIcon icon={GROUP_ICONS[g.id]} />
                    </span>
                    <span className="min-w-0 flex-1">
                      <span className="block font-bold">{L(...g.name)}</span>
                      <span className="mt-0.5 block text-xs text-muted-foreground">
                        {L("GST:", "গুচ্ছ:")} {L(...g.gstUnit)}
                      </span>
                    </span>
                    {on && (
                      <span className="grid size-6 shrink-0 place-items-center rounded-full bg-primary text-[0.65rem] text-primary-foreground sm:absolute sm:top-3 sm:right-3">
                        <FontAwesomeIcon icon={faCheck} />
                      </span>
                    )}
                  </button>
                )
              })}
            </div>
          </Panel>

          <Panel className="md:p-6">
            <CardTitle icon={faCalendarDays} title={L("HSC exam year", "এইচএসসি পরীক্ষার সাল")} sub={L("Admission tests follow a few months after the HSC result.", "এইচএসসির ফলের কয়েক মাস পর ভর্তি পরীক্ষা হয়।")} />
            <div className="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
              {HSC_YEARS.map((y) => {
                const on = admission.hsc_year === y
                return (
                  <button
                    key={y}
                    type="button"
                    disabled={!admission.group}
                    onClick={() => !on && save({ hsc_year: y })}
                    aria-pressed={on}
                    className={cn(
                      "h-14 rounded-2xl border bg-card text-lg font-bold tabular-nums transition-all disabled:opacity-50",
                      on ? "border-primary bg-primary text-primary-foreground shadow-md shadow-primary/20" : "hover:border-primary/40 hover:text-primary"
                    )}
                  >
                    {localDigits(y)}
                  </button>
                )
              })}
            </div>
            {!admission.group && <p className="mt-3 text-xs text-muted-foreground">{L("Choose your group first.", "আগে বিভাগ বেছে নিন।")}</p>}
          </Panel>

          <Panel className="md:p-6">
            <CardTitle
              icon={faBuildingColumns}
              title={L("Target universities", "লক্ষ্যের বিশ্ববিদ্যালয়")}
              sub={L("Shown first on your home page.", "হোম পেজে এগুলো আগে দেখাবে।")}
              action={
                <Link to="/uni/universities" className="shrink-0 rounded-full border bg-card px-3.5 py-1.5 text-sm font-semibold text-primary transition-colors hover:border-primary/40">
                  {L("Manage", "পরিবর্তন")}
                </Link>
              }
            />
            {targets.length ? (
              <div className="flex flex-wrap gap-2">
                {targets.map((t) => (
                  <Link
                    key={t.code}
                    to={`/uni/universities/${t.code}`}
                    className="inline-flex items-center gap-2 rounded-full border bg-secondary/40 py-1.5 pr-3.5 pl-1.5 text-sm font-semibold transition-colors hover:border-primary/40 hover:text-primary"
                  >
                    <span className="grid size-7 place-items-center rounded-full bg-card text-xs text-primary">
                      <FontAwesomeIcon icon={t.admission_type === "cluster" ? faLayerGroup : faBuildingColumns} />
                    </span>
                    {institutionName(t, L, true)}
                  </Link>
                ))}
              </div>
            ) : (
              <Link to="/uni/universities" className="flex items-center justify-between gap-3 rounded-2xl border border-dashed p-4 text-sm font-semibold text-primary">
                {L("Pick the universities you're aiming for", "লক্ষ্যের বিশ্ববিদ্যালয় বেছে নিন")} <FontAwesomeIcon icon={faArrowRight} />
              </Link>
            )}
          </Panel>
        </div>

        <aside className="space-y-5 md:space-y-6">
          <Panel className="md:p-6">
            <CardTitle icon={faLanguage} title={L("Language", "ভাষা")} sub={L("For menus and pages.", "মেনু ও পাতার ভাষা।")} />
            <div className="grid grid-cols-2 gap-1 rounded-2xl bg-muted p-1" role="radiogroup" aria-label={L("Language", "ভাষা")}>
              {[
                ["bn", "বাংলা"],
                ["en", "English"],
              ].map(([value, label]) => (
                <button
                  key={value}
                  type="button"
                  role="radio"
                  aria-checked={lang === value}
                  onClick={() => set({ lang: value })}
                  className={cn("h-11 rounded-xl text-sm font-bold transition-all", lang === value ? "bg-card text-primary shadow-sm" : "text-muted-foreground hover:text-foreground")}
                >
                  {label}
                </button>
              ))}
            </div>
          </Panel>

          <Panel className="relative overflow-hidden md:p-6">
            <div className="pointer-events-none absolute -top-12 -right-12 size-36 rounded-full bg-primary/5" aria-hidden="true" />
            <CardTitle icon={faBriefcase} title={L("Government job preparation", "সরকারি চাকরির প্রস্তুতি")} sub={L("BCS, bank, primary, NTRCA and more.", "বিসিএস, ব্যাংক, প্রাথমিক, এনটিআরসিএ ও আরও।")} />
            <Button variant="outline" className="h-11 w-full rounded-full font-semibold" onClick={toJobs}>
              <FontAwesomeIcon icon={faRightLeft} /> {L("Switch to the job portal", "চাকরির পোর্টালে যান")}
            </Button>
            <p className="mt-3 text-xs text-muted-foreground">{L("Your admission details stay saved; come back any time.", "আপনার ভর্তি-সংক্রান্ত তথ্য সংরক্ষিত থাকবে; যেকোনো সময় ফিরে আসতে পারবেন।")}</p>
          </Panel>

          {group && (
            <Panel className="bg-secondary/40 md:p-6">
              <p className="text-sm font-semibold">{L("Your subjects", "আপনার বিষয়")}</p>
              <div className="mt-3 flex flex-wrap gap-1.5">
                {group.subjects.map((s) => (
                  <Pill key={s[0]} tone="primary">
                    {L(...s)}
                  </Pill>
                ))}
              </div>
              <Link to="/uni/subjects" className="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-primary">
                {L("See subjects", "বিষয় দেখুন")} <FontAwesomeIcon icon={faArrowRight} className="text-xs" />
              </Link>
            </Panel>
          )}
        </aside>
      </div>
    </div>
  )
}
