import { useState } from "react"
import { Link, useNavigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBookOpen, faCircleInfo, faPlay } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { PageHeader, Panel, IconBox, Pill, EmptyState, Segmented } from "@/components/shared"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { admissionApi, practiceApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { hscGroups, groupById } from "@/lib/admission"

export default function UniSubjects() {
  const { user, L, num } = useApp()
  const nav = useNavigate()
  const [shown, setShown] = useState(user?.admission?.group || "science")
  const [busySlug, setBusySlug] = useState(null)
  const { data } = useApi(() => admissionApi.subjects(), [], { key: "admission-subjects-counts" })
  const counts = data?.data || {}
  const group = groupById(shown)

  const startSubjectPractice = async (slug) => {
    setBusySlug(slug)
    try {
      const session = await practiceApi.start({ mode: "drill", subject: slug, count: 20 })
      if (!session.total) {
        toast.info(L("No questions available for this subject yet.", "এই বিষয়ের প্রশ্ন এখনো যোগ হয়নি।"))
        return
      }
      nav(`/uni/practice/${session.id}`)
    } catch (e) {
      toast.error(e.message || L("Could not start practice.", "অনুশীলন শুরু করা যায়নি।"))
    } finally {
      setBusySlug(null)
    }
  }

  return (
    <div>
      <PageHeader
        title={L("My subjects", "আমার বিষয়")}
        subtitle={L("The subjects admission tests usually cover for each HSC group.", "প্রতিটি এইচএসসি বিভাগের ভর্তি পরীক্ষায় সাধারণত যে বিষয়গুলো থাকে।")}
      />

      <Segmented
        className="mb-5"
        value={shown}
        onChange={setShown}
        options={hscGroups.map((g) => ({ value: g.id, label: L(...g.name) + (g.id === user?.admission?.group ? " ★" : "") }))}
      />

      {group ? (
        <>
          <p className="mb-3 text-sm text-muted-foreground">
            {L(`GST cluster: ${group.gstUnit[0]}.`, `গুচ্ছ ভর্তি পরীক্ষা: ${group.gstUnit[1]}।`)} {L(...group.hint)}
          </p>
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {group.subjects.map((s) => {
              const [en, bn, slug] = s
              const total = counts[slug]?.total ?? 0
              return (
                <Panel
                  key={en}
                  role={total > 0 ? "button" : undefined}
                  tabIndex={total > 0 ? 0 : undefined}
                  onClick={total > 0 && busySlug === null ? () => startSubjectPractice(slug) : undefined}
                  onKeyDown={
                    total > 0 && busySlug === null
                      ? (e) => {
                          if (e.key === "Enter" || e.key === " ") {
                            e.preventDefault()
                            startSubjectPractice(slug)
                          }
                        }
                      : undefined
                  }
                  className={`flex items-center gap-3 transition-all ${
                    total > 0 ? "cursor-pointer hover:border-primary/40 hover:shadow-sm" : ""
                  }`}
                >
                  <IconBox tone={total > 0 ? "success" : "primary"}>
                    <FontAwesomeIcon icon={faBookOpen} />
                  </IconBox>
                  <div className="min-w-0 flex-1">
                    <p className="font-semibold">{L(en, bn)}</p>
                    <p className="text-xs text-muted-foreground">
                      {total > 0
                        ? L(`${total} live questions`, `${num(total)}টি প্রশ্ন আছে`)
                        : L("Practice questions coming soon", "অনুশীলনের প্রশ্ন শীঘ্রই আসছে")}
                    </p>
                  </div>
                  {total > 0 ? (
                    <span className="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-primary px-3.5 py-1.5 text-xs font-semibold text-primary-foreground">
                      <FontAwesomeIcon icon={faPlay} />
                      {busySlug === slug ? L("Opening…", "খুলছে…") : L("Practice", "অনুশীলন")}
                    </span>
                  ) : (
                    <Pill tone="warning">{L("Soon", "শীঘ্রই")}</Pill>
                  )}
                </Panel>
              )
            })}
          </div>
        </>
      ) : (
        <EmptyState icon={<FontAwesomeIcon icon={faBookOpen} />} title={L("Choose your group", "বিভাগ বেছে নিন")} />
      )}

      <Panel className="mt-6 flex items-start gap-3 bg-secondary/40">
        <FontAwesomeIcon icon={faCircleInfo} className="mt-0.5 text-primary" />
        <p className="text-sm text-muted-foreground">
          {L(
            "Each university sets its own subjects, marks and required GPA every year. Always check the official admission circular of the university you apply to.",
            "প্রতিটি বিশ্ববিদ্যালয় প্রতিবছর নিজস্ব বিষয়, নম্বর ও প্রয়োজনীয় জিপিএ ঠিক করে। আবেদনের আগে সংশ্লিষ্ট বিশ্ববিদ্যালয়ের অফিসিয়াল ভর্তি বিজ্ঞপ্তি দেখে নিন।"
          )}{" "}
          <Link to="/uni/universities" className="font-semibold text-primary">
            {L("Official admission sites", "অফিসিয়াল ভর্তি সাইট")}
          </Link>
        </p>
      </Panel>
    </div>
  )
}
