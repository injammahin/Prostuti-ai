import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowUpRightFromSquare, faCheck, faGraduationCap, faPlus } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { PageHeader, Panel, IconBox, Pill } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { admissionTargets } from "@/lib/admission"
import { useSaveAdmission } from "@/pages/uni/shared"
import { cn } from "@/lib/utils"

export default function UniUniversities() {
  const { user, L } = useApp()
  const save = useSaveAdmission()
  const group = user?.admission?.group
  const targets = user?.admission?.targets ?? []

  const toggle = (id) => {
    if (!group) return toast.info(L("Choose your HSC group in Settings first.", "আগে সেটিংসে এইচএসসি বিভাগ বেছে নিন।"))
    save({ group, targets: targets.includes(id) ? targets.filter((t) => t !== id) : [...targets, id] })
  }

  return (
    <div>
      <PageHeader
        title={L("Universities", "বিশ্ববিদ্যালয়")}
        subtitle={L("Mark the admission tests you're aiming for. Dates and circulars are always on the official sites.", "যে ভর্তি পরীক্ষাগুলোর লক্ষ্য, সেগুলো চিহ্নিত করুন। তারিখ ও বিজ্ঞপ্তি সবসময় অফিসিয়াল সাইটে।")}
      />
      <div className="grid gap-3 md:grid-cols-2">
        {admissionTargets.map((t) => {
          const on = targets.includes(t.id)
          const closed = t.groups && group && !t.groups.includes(group)
          return (
            <Panel key={t.id} className={cn("flex items-center gap-3", on && "border-primary ring-1 ring-primary", closed && "opacity-60")}>
              <IconBox tone={on ? "primary" : "muted"}>
                <FontAwesomeIcon icon={faGraduationCap} />
              </IconBox>
              <div className="min-w-0 flex-1">
                <p className="font-semibold">{L(...t.name)}</p>
                <div className="mt-1 flex flex-wrap items-center gap-2 text-xs">
                  {t.groups && <Pill tone="info">{L("Science group only", "শুধু বিজ্ঞান বিভাগ")}</Pill>}
                  {t.url && (
                    <a href={t.url} target="_blank" rel="noopener" className="inline-flex items-center gap-1 font-semibold text-primary">
                      {L("Official site", "অফিসিয়াল সাইট")} <FontAwesomeIcon icon={faArrowUpRightFromSquare} className="text-[0.6rem]" />
                    </a>
                  )}
                </div>
              </div>
              <button
                type="button"
                disabled={closed}
                onClick={() => toggle(t.id)}
                aria-pressed={on}
                className={cn(
                  "grid size-9 shrink-0 place-items-center rounded-full border text-sm transition-colors disabled:pointer-events-none",
                  on ? "border-primary bg-primary text-primary-foreground" : "bg-card text-muted-foreground hover:border-primary/40 hover:text-primary"
                )}
                aria-label={on ? L("Remove from my targets", "লক্ষ্য থেকে বাদ দিন") : L("Add to my targets", "লক্ষ্যে যোগ করুন")}
              >
                <FontAwesomeIcon icon={on ? faCheck : faPlus} />
              </button>
            </Panel>
          )
        })}
      </div>
    </div>
  )
}
