import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBuildingColumns, faCheck, faChevronRight, faLayerGroup, faPlus } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { PageHeader, Segmented, EmptyState } from "@/components/shared"
import { PageLoader } from "@/components/Loaders"
import { useApp } from "@/lib/app-context"
import { admissionApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { fitsGroup, institutionName, nextTest } from "@/lib/admission"
import { useSaveAdmission } from "@/pages/uni/shared"
import { TestDate } from "@/pages/uni/parts"
import { cn } from "@/lib/utils"
import { useState } from "react"

/** Shared by the list and the home page: every university and cluster with its units. */
export const useInstitutions = () => useApi(admissionApi.institutions, [], { key: "admission-institutions" })

export function InstitutionCard({ institution, targets = [], onToggle, group }) {
  const { L, num } = useApp()
  const on = targets.includes(institution.code)
  const next = nextTest(institution)
  const isCluster = institution.admission_type === "cluster"
  const units = institution.units.length
  const otherGroups = group && !fitsGroup(institution, group)

  return (
    <div
      className={cn(
        "card group relative flex h-full items-start gap-3 rounded-2xl p-3.5 transition-all md:p-4",
        on ? "border-primary bg-secondary/30 ring-1 ring-primary" : "hover:-translate-y-0.5 hover:border-primary/30 hover:shadow-md"
      )}
    >
      <span className={cn("grid size-10 shrink-0 place-items-center rounded-xl text-[0.95rem] transition-colors", on ? "bg-primary text-primary-foreground" : "bg-secondary text-primary")}>
        <FontAwesomeIcon icon={isCluster ? faLayerGroup : faBuildingColumns} />
      </span>

      <div className="min-w-0 flex-1">
        {/* The whole card opens the university; the ＋ button stays clickable above it. */}
        <Link to={`/uni/universities/${institution.code}`} className="line-clamp-2 text-[0.95rem] leading-snug font-bold transition-colors after:absolute after:inset-0 after:rounded-2xl group-hover:text-primary">
          {institutionName(institution, L)}
        </Link>
        <p className="mt-1 flex items-center gap-1.5 truncate text-xs text-muted-foreground">
          <span className={cn("font-semibold", isCluster ? "text-info-ink" : "text-foreground/70")}>{isCluster ? L("Cluster", "গুচ্ছ") : L("Own test", "নিজস্ব পরীক্ষা")}</span>
          <span aria-hidden="true">·</span>
          <span>{L(`${units} unit${units === 1 ? "" : "s"}`, `${num(units)}টি ইউনিট`)}</span>
          {institution.members_count > 0 && (
            <>
              <span aria-hidden="true">·</span>
              <span>{L(`${institution.members_count} universities`, `${num(institution.members_count)}টি বিশ্ববিদ্যালয়`)}</span>
            </>
          )}
        </p>
        {(next || otherGroups) && (
          <div className="mt-2.5 flex flex-wrap items-center gap-1.5">
            {next && <TestDate unit={next} compact />}
            {otherGroups && <span className="rounded-full bg-muted px-2 py-1 text-[0.7rem] font-medium text-muted-foreground">{L("Usually other groups", "সাধারণত অন্য বিভাগ")}</span>}
          </div>
        )}
      </div>

      {onToggle ? (
        <button
          type="button"
          onClick={() => onToggle(institution.code)}
          aria-pressed={on}
          className={cn(
            "relative z-10 grid size-8 shrink-0 place-items-center rounded-full border text-xs transition-colors",
            on ? "border-primary bg-primary text-primary-foreground" : "bg-card text-muted-foreground hover:border-primary/40 hover:text-primary"
          )}
          aria-label={on ? L("Remove from my targets", "লক্ষ্য থেকে বাদ দিন") : L("Add to my targets", "লক্ষ্যে যোগ করুন")}
        >
          <FontAwesomeIcon icon={on ? faCheck : faPlus} />
        </button>
      ) : (
        <FontAwesomeIcon icon={faChevronRight} className="mt-1.5 text-xs text-muted-foreground transition-transform group-hover:translate-x-0.5" />
      )}
    </div>
  )
}

export default function UniUniversities() {
  const { user, L } = useApp()
  const save = useSaveAdmission()
  const { data, loading, error } = useInstitutions()
  const [show, setShow] = useState("all")
  const group = user?.admission?.group
  const targets = user?.admission?.targets ?? []

  const toggle = (code) => {
    if (!group) return toast.info(L("Choose your HSC group in Settings first.", "আগে সেটিংসে এইচএসসি বিভাগ বেছে নিন।"))
    save({ group, targets: targets.includes(code) ? targets.filter((t) => t !== code) : [...targets, code] })
  }

  if (loading) return <PageLoader />
  const institutions = (data?.data ?? []).filter((i) => show === "all" || (show === "mine" ? targets.includes(i.code) : i.admission_type === show))

  return (
    <div>
      <PageHeader
        title={L("Universities & units", "বিশ্ববিদ্যালয় ও ইউনিট")}
        subtitle={L("Choose a university, then a unit to practise its previous questions. Tick ＋ to add it to your targets.", "বিশ্ববিদ্যালয় বেছে নিন, তারপর ইউনিট বেছে বিগত প্রশ্ন ও অনুশীলন করুন। লক্ষ্যে যোগ করতে ＋ চাপুন।")}
      />
      <Segmented
        className="mb-5"
        value={show}
        onChange={setShow}
        options={[
          { value: "all", label: L("All", "সব") },
          { value: "mine", label: L("My targets", "আমার লক্ষ্য") },
          { value: "own_test", label: L("Own test", "নিজস্ব পরীক্ষা") },
          { value: "cluster", label: L("Clusters", "গুচ্ছ") },
        ]}
      />
      {error ? (
        <EmptyState title={L("Could not load the list", "তালিকা আনা যায়নি")} text={L("Check your connection and try again.", "ইন্টারনেট সংযোগ দেখে আবার চেষ্টা করুন।")} />
      ) : institutions.length ? (
        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
          {institutions.map((i) => (
            <InstitutionCard key={i.code} institution={i} targets={targets} onToggle={toggle} group={group} />
          ))}
        </div>
      ) : (
        <EmptyState title={L("No universities here yet", "এখানে এখনো কোনো বিশ্ববিদ্যালয় নেই")} text={show === "mine" ? L("Tap ＋ on a university to add it to your targets.", "লক্ষ্যে যোগ করতে বিশ্ববিদ্যালয়ের ＋ চাপুন।") : undefined} />
      )}
    </div>
  )
}
