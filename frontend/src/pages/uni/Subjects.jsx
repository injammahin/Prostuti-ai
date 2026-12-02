import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBookOpen, faCircleInfo } from "@fortawesome/free-solid-svg-icons"
import { PageHeader, Panel, IconBox, Pill, EmptyState, Segmented } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { hscGroups, groupById } from "@/lib/admission"
import { useState } from "react"

export default function UniSubjects() {
  const { user, L } = useApp()
  const [shown, setShown] = useState(user?.admission?.group || "science")
  const group = groupById(shown)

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
            {group.subjects.map((s) => (
              <Panel key={s[0]} className="flex items-center gap-3">
                <IconBox tone="primary">
                  <FontAwesomeIcon icon={faBookOpen} />
                </IconBox>
                <div className="min-w-0 flex-1">
                  <p className="font-semibold">{L(...s)}</p>
                  <p className="text-xs text-muted-foreground">{L("Practice questions coming soon", "অনুশীলনের প্রশ্ন শীঘ্রই আসছে")}</p>
                </div>
                <Pill tone="warning">{L("Soon", "শীঘ্রই")}</Pill>
              </Panel>
            ))}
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
