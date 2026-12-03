import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faChevronRight, faCircleInfo, faFileLines, faListCheck } from "@fortawesome/free-solid-svg-icons"
import { PageHeader, Panel, Pill, SectionTitle, EmptyState } from "@/components/shared"
import { PageLoader } from "@/components/Loaders"
import { useApp } from "@/lib/app-context"
import { admissionApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { institutionName } from "@/lib/admission"
import { GroupsNote, OfficialSite, TestDate } from "@/pages/uni/parts"

export default function UniUniversity() {
  const { code } = useParams()
  const { L, num } = useApp()
  const { data, loading, error } = useApi(() => admissionApi.institution(code), [code], { key: `admission-institution-${code}` })

  if (loading) return <PageLoader />
  const institution = data?.data
  if (error || !institution) {
    return <EmptyState title={L("University not found", "বিশ্ববিদ্যালয় পাওয়া যায়নি")} action={<Link to="/uni/universities" className="font-semibold text-primary">{L("All universities", "সব বিশ্ববিদ্যালয়")}</Link>} />
  }
  const isCluster = institution.admission_type === "cluster"

  return (
    <div>
      <PageHeader
        back="/uni/universities"
        title={institutionName(institution, L)}
        subtitle={
          isCluster
            ? L("One shared admission test for all the universities below.", "নিচের সব বিশ্ববিদ্যালয়ের জন্য একটি সমন্বিত ভর্তি পরীক্ষা।")
            : L("The university holds its own admission test for each unit.", "বিশ্ববিদ্যালয় প্রতিটি ইউনিটের জন্য নিজস্ব ভর্তি পরীক্ষা নেয়।")
        }
      />

      <Panel className="mb-6 space-y-2">
        <div className="flex flex-wrap items-center gap-2">
          <Pill tone={isCluster ? "info" : "muted"}>{isCluster ? L("Cluster", "গুচ্ছ") : L("Own test", "নিজস্ব পরীক্ষা")}</Pill>
          {institution.total_seats && <Pill tone="primary">{L(`${institution.total_seats.toLocaleString("en")} seats`, `মোট আসন ${num(institution.total_seats)}`)}</Pill>}
        </div>
        {institution.application_note && <p className="text-sm">{institution.application_note}</p>}
        {institution.note && (
          <p className="flex items-start gap-2 text-sm text-muted-foreground">
            <FontAwesomeIcon icon={faCircleInfo} className="mt-1 text-primary" /> {institution.note}
          </p>
        )}
        <OfficialSite url={institution.official_url} />
        <p className="text-xs text-muted-foreground">
          {L(
            "All dates are tentative: the UGC postponed admission tests this year, so check each unit's date on the official site before the test.",
            "সব তারিখ সম্ভাব্য: এ বছর ইউজিসি ভর্তি পরীক্ষা পিছিয়েছে, তাই পরীক্ষার আগে প্রতিটি ইউনিটের তারিখ অফিসিয়াল সাইটে দেখে নিন।"
          )}
        </p>
      </Panel>

      <SectionTitle title={L("Choose a unit", "ইউনিট বেছে নিন")} />
      <div className="grid gap-3 md:grid-cols-2">
        {institution.units.map((unit) => (
          <Link key={unit.id} to={`/uni/units/${unit.id}`} className="card lift group flex items-start gap-3 p-4">
            <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-secondary text-sm font-extrabold text-primary">{unit.short || unit.code.slice(0, 3)}</span>
            <span className="min-w-0 flex-1">
              <span className="block font-semibold transition-colors group-hover:text-primary">{L(unit.name_en, unit.name_bn)}</span>
              <TestDate unit={unit} className="mt-1" />
              <GroupsNote unit={unit} className="mt-1 block" />
              <span className="mt-2 flex flex-wrap gap-3 text-xs font-semibold text-muted-foreground">
                <span>
                  <FontAwesomeIcon icon={faFileLines} className="mr-1" />
                  {L(`${unit.previous_count} previous questions`, `${num(unit.previous_count)}টি বিগত প্রশ্ন`)}
                </span>
                <span>
                  <FontAwesomeIcon icon={faListCheck} className="mr-1" />
                  {L(`${unit.questions_count} practice questions`, `${num(unit.questions_count)}টি অনুশীলনের প্রশ্ন`)}
                </span>
              </span>
            </span>
            <FontAwesomeIcon icon={faChevronRight} className="mt-1 text-xs text-muted-foreground" />
          </Link>
        ))}
      </div>

      {institution.members?.length > 0 && (
        <section className="mt-8">
          <SectionTitle title={L(`Universities in this cluster (${institution.members.length})`, `এই গুচ্ছের বিশ্ববিদ্যালয় (${num(institution.members.length)})`)} />
          <Panel className="divide-y p-0 md:p-0">
            {institution.members.map((m) => (
              <div key={m.name_en} className="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                <span className="font-medium">{L(m.name_en, m.name_bn)}</span>
                <span className="shrink-0 text-muted-foreground tabular-nums">
                  {m.seats ? L(`${m.seats.toLocaleString("en")} seats`, `${num(m.seats)} আসন`) : m.seats_note ? L(`Seats: ${m.seats_note}`, `আসন: ${m.seats_note}`) : "—"}
                </span>
              </div>
            ))}
          </Panel>
        </section>
      )}
    </div>
  )
}
