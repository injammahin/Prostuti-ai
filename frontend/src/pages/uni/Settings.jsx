import { useNavigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBriefcase, faCheck } from "@fortawesome/free-solid-svg-icons"
import { PageHeader, Panel, IconBox } from "@/components/shared"
import { Button } from "@/components/ui/button"
import { LangToggle } from "@/layouts/PublicLayout"
import { useApp } from "@/lib/app-context"
import { localDigits } from "@/lib/format"
import { authApi } from "@/lib/api"
import { hscGroups, targetsForGroup } from "@/lib/admission"
import { useSaveAdmission } from "@/pages/uni/shared"
import { cn } from "@/lib/utils"

const thisYear = new Date().getFullYear()
const HSC_YEARS = [thisYear - 1, thisYear, thisYear + 1, thisYear + 2]

export default function UniSettings() {
  const { user, set, L } = useApp()
  const nav = useNavigate()
  const save = useSaveAdmission()
  const admission = user?.admission ?? {}

  const pickGroup = (group) => {
    // Targets the new group cannot sit (engineering, medical and agriculture need science) are dropped.
    const allowed = targetsForGroup(group).map((t) => t.id)
    save({ group, targets: (admission.targets ?? []).filter((t) => allowed.includes(t)) })
  }

  const toJobs = () => {
    set({ user: { ...user, track: "job" } })
    authApi.updateMe({ track: "job" }).then(({ data }) => set({ user: data })).catch(() => {})
    nav("/app")
  }

  return (
    <div className="max-w-2xl">
      <PageHeader title={L("Settings", "সেটিংস")} subtitle={L("Your admission details. Changes are saved at once.", "আপনার ভর্তি-সংক্রান্ত তথ্য। পরিবর্তন সঙ্গে সঙ্গে সংরক্ষিত হয়।")} />

      <Panel>
        <p className="font-semibold">{L("HSC group", "এইচএসসি বিভাগ")}</p>
        <div className="mt-3 grid gap-2 sm:grid-cols-3">
          {hscGroups.map((g) => (
            <button
              key={g.id}
              type="button"
              onClick={() => pickGroup(g.id)}
              aria-pressed={admission.group === g.id}
              className={cn("h-12 rounded-xl border bg-card font-semibold", admission.group === g.id && "border-primary bg-primary text-primary-foreground")}
            >
              {L(...g.name)}
            </button>
          ))}
        </div>

        <p className="mt-6 font-semibold">{L("HSC exam year", "এইচএসসি পরীক্ষার সাল")}</p>
        <div className="mt-3 grid grid-cols-4 gap-2">
          {HSC_YEARS.map((y) => (
            <button
              key={y}
              type="button"
              disabled={!admission.group}
              onClick={() => save({ hsc_year: y })}
              className={cn("h-12 rounded-xl border bg-card font-semibold disabled:opacity-50", admission.hsc_year === y && "border-primary bg-primary text-primary-foreground")}
            >
              {localDigits(y)}
            </button>
          ))}
        </div>

        <p className="mt-6 font-semibold">{L("Language", "ভাষা")}</p>
        <LangToggle className="mt-3" />
      </Panel>

      <Panel className="mt-5 flex items-center gap-3">
        <IconBox tone="muted">
          <FontAwesomeIcon icon={faBriefcase} />
        </IconBox>
        <div className="min-w-0 flex-1">
          <p className="font-semibold">{L("Preparing for a government job instead?", "সরকারি চাকরির প্রস্তুতি নিতে চান?")}</p>
          <p className="text-sm text-muted-foreground">{L("Switch to the job portal: BCS, bank, primary, NTRCA and more.", "চাকরির পোর্টালে যান: বিসিএস, ব্যাংক, প্রাথমিক, এনটিআরসিএ ও আরও।")}</p>
        </div>
        <Button variant="outline" className="rounded-full" onClick={toJobs}>
          {L("Switch", "পরিবর্তন")}
        </Button>
      </Panel>

      {admission.group && (
        <p className="mt-4 flex items-center gap-2 text-sm text-success-ink">
          <FontAwesomeIcon icon={faCheck} /> {L("Saved on your account.", "আপনার অ্যাকাউন্টে সংরক্ষিত।")}
        </p>
      )}
    </div>
  )
}
