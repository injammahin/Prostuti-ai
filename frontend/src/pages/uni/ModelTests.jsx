import { useMemo, useState } from "react"
import { useNavigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faPlay, faStopwatch } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { PageHeader, Panel, IconBox, Segmented } from "@/components/shared"
import { PageLoader } from "@/components/Loaders"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { admissionApi, practiceApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { hscGroups, institutionName } from "@/lib/admission"
import { cn } from "@/lib/utils"

const COUNTS = [20, 40, 60]

export default function UniModelTests() {
  const { user, L, num } = useApp()
  const nav = useNavigate()
  const [group, setGroup] = useState(user?.admission?.group || "science")
  const [count, setCount] = useState(40)
  const [busyKey, setBusyKey] = useState(null)

  const { data, loading } = useApi(() => admissionApi.institutions(), [], { key: "admission-institutions" })

  const matchingUnits = useMemo(() => {
    const insts = data?.data || []
    const list = []
    for (const inst of insts) {
      for (const u of inst.units || []) {
        if ((u.questions_count || 0) <= 0) continue
        const groups = u.usual_groups || []
        const fits =
          groups.includes(group) ||
          (group === "science" && u.code === "A") ||
          (group === "humanities" && (u.code === "B" || u.code === "ARTS_LAW_SOCSCI")) ||
          (group === "business" && (u.code === "C" || u.code === "BUSINESS"))
        if (fits) {
          list.push({ inst, unit: u })
        }
      }
    }
    return list
  }, [data, group])

  if (loading) return <PageLoader />

  const startTest = async (unitId, unitTotal) => {
    setBusyKey(unitId)
    try {
      const targetCount = Math.max(10, Math.min(count, unitTotal))
      const session = await practiceApi.start({ mode: "exam", unit: unitId, count: targetCount })
      if (!session.total) {
        toast.info(L("No questions available yet.", "এখনো কোনো প্রশ্ন নেই।"))
        return
      }
      nav(`/uni/practice/${session.id}`)
    } catch (e) {
      toast.error(e.message || L("Could not start model test.", "মডেল টেস্ট শুরু করা যায়নি।"))
    } finally {
      setBusyKey(null)
    }
  }

  return (
    <div>
      <PageHeader
        title={L("Admission Model Tests", "ভর্তি মডেল টেস্ট")}
        subtitle={L(
          "Timed practice tests by HSC group (Science, Humanities & Business Studies) from real past admission papers.",
          "বিজ্ঞান, মানবিক ও ব্যবসায় শিক্ষা বিভাগের বিগত ভর্তি পরীক্ষার প্রশ্নে সময় ধরে মডেল টেস্ট।"
        )}
      />

      <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
        <Segmented
          value={group}
          onChange={setGroup}
          options={hscGroups.map((g) => ({
            value: g.id,
            label: L(...g.name) + (g.id === user?.admission?.group ? " ★" : ""),
          }))}
        />

        <div className="flex items-center gap-2">
          <span className="text-xs font-medium text-muted-foreground">{L("Questions:", "প্রশ্ন সংখ্যা:")}</span>
          {COUNTS.map((c) => (
            <button
              key={c}
              type="button"
              onClick={() => setCount(c)}
              className={cn(
                "rounded-full border px-3 py-1 text-xs font-semibold",
                count === c ? "border-primary bg-primary text-primary-foreground" : "bg-card hover:bg-muted"
              )}
            >
              {num(c)}
            </button>
          ))}
        </div>
      </div>

      {matchingUnits.length ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {matchingUnits.map(({ inst, unit }) => (
            <Panel key={unit.id} className="flex flex-col justify-between gap-4">
              <div className="flex items-start gap-3">
                <IconBox tone="primary">
                  <FontAwesomeIcon icon={faStopwatch} />
                </IconBox>
                <div className="min-w-0">
                  <div className="text-xs font-semibold text-primary">{institutionName(inst, L, true)}</div>
                  <h3 className="font-bold">{L(unit.name_en, unit.name_bn)}</h3>
                  <p className="mt-1 text-xs text-muted-foreground">
                    {L(`${unit.questions_count} live questions · Timed exam`, `${num(unit.questions_count)}টি প্রশ্ন · সময় ধরে পরীক্ষা`)}
                  </p>
                </div>
              </div>

              <Button
                className="w-full rounded-full"
                disabled={busyKey !== null}
                onClick={() => startTest(unit.id, unit.questions_count)}
              >
                <FontAwesomeIcon icon={faPlay} />
                {busyKey === unit.id
                  ? L("Starting…", "শুরু হচ্ছে…")
                  : L(`Start ${Math.min(count, unit.questions_count)}Q Test`, `${num(Math.min(count, unit.questions_count))} প্রশ্নের টেস্ট`)}
              </Button>
            </Panel>
          ))}
        </div>
      ) : (
        <Panel className="text-center text-sm text-muted-foreground">
          {L("No model tests found for this group yet.", "এই বিভাগের জন্য এখনো মডেল টেস্ট নেই।")}
        </Panel>
      )}
    </div>
  )
}
