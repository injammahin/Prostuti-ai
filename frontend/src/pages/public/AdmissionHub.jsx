import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBullhorn, faGraduationCap } from "@fortawesome/free-solid-svg-icons"
import { PageLoader } from "@/components/Loaders"
import { EmptyState } from "@/components/shared"
import { admissionApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"

export default function AdmissionHub() {
  const { L, num } = useApp()
  const { data, loading, error } = useApi(() => admissionApi.publicIndex(), [], { key: "admission-public-hub" })

  useSeo({
    title: L("University Admission Question Bank | bd3schools", "বিশ্ববিদ্যালয় ভর্তি প্রশ্নব্যাংক ও সমাধান | bd3schools"),
    description: L(
      "Previous admission test questions for DU, RU, JU, CU, JnU, KU, BUET, KUET, RUET, MIST, GST, Agri, and Medical with Bangla explanations.",
      "ঢাবি, রাবি, জাবি, চবি, জবি, খুবি, বুয়েট, কুয়েট, রুয়েট, MIST, গুচ্ছ, কৃষি ও মেডিকেল ভর্তির বিগত প্রশ্ন, সমাধান ও বিজ্ঞপ্তি।"
    ),
  })

  if (loading) return <PageLoader />
  const payload = data?.data
  if (error || !payload) {
    return <EmptyState title={L("Could not load admission hub", "ভর্তি তথ্য লোড করা যায়নি")} />
  }

  const { institutions = [], notices = [] } = payload

  return (
    <div className="mx-auto max-w-5xl px-4 py-10 sm:px-6">
      <div className="mb-8 rounded-2xl border bg-card p-6 sm:p-8">
        <div className="inline-flex items-center gap-2 rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
          <FontAwesomeIcon icon={faGraduationCap} />
          {L("Public University & Medical Admission", "পাবলিক বিশ্ববিদ্যালয়, ইঞ্জিনিয়ারিং ও মেডিকেল ভর্তি")}
        </div>
        <h1 className="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
          {L("All University Admission Question Banks", "সব বিশ্ববিদ্যালয়ের ভর্তি প্রশ্নব্যাংক ও সমাধান")}
        </h1>
        <p className="mt-2 max-w-2xl text-sm text-muted-foreground sm:text-base">
          {L(
            "Browse unit-wise previous questions, Bangla explanations, and latest admission circulars. Create a free account to unlock full papers and timed model tests.",
            "ইউনিট ও সেশনভিত্তিক বিগত ভর্তি প্রশ্ন, বাংলা ব্যাখ্যা ও ভর্তি বিজ্ঞপ্তি। ফ্রি অ্যাকাউন্টে সব প্রশ্ন ও টাইমড মডেল টেস্ট আনলক করুন।"
          )}
        </p>
      </div>

      <h2 className="mb-4 text-lg font-bold">{L("Universities & Clusters", "বিশ্ববিদ্যালয় ও গুচ্ছসমূহ")}</h2>
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {institutions.map((inst) => (
          <Link
            key={inst.code}
            to={`/admission/${inst.code}`}
            className="group flex flex-col justify-between rounded-2xl border bg-card p-5 transition-all hover:border-primary/40 hover:shadow-sm"
          >
            <div>
              <span className="rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-bold uppercase text-primary">
                {inst.short_en || inst.code}
              </span>
              <h3 className="mt-2.5 text-base font-bold group-hover:text-primary">
                {L(inst.name_en, inst.name_bn)}
              </h3>
              <p className="mt-1 text-xs text-muted-foreground">
                {L(`${inst.units_count} units`, `${num(inst.units_count)}টি ইউনিট`)}
              </p>
            </div>
            <div className="mt-4 flex items-center justify-between border-t pt-3 text-xs font-medium text-muted-foreground">
              <span>{L(`${inst.questions_count} questions`, `${num(inst.questions_count)}টি প্রশ্ন`)}</span>
              <span className="text-primary group-hover:underline">{L("Open →", "দেখুন →")}</span>
            </div>
          </Link>
        ))}
      </div>

      {notices.length > 0 && (
        <div className="mt-10">
          <h2 className="mb-4 flex items-center gap-2 text-lg font-bold">
            <FontAwesomeIcon icon={faBullhorn} className="text-primary" />
            {L("Latest Admission Circulars & Dates", "সর্বশেষ ভর্তি বিজ্ঞপ্তি ও পরীক্ষার তারিখ")}
          </h2>
          <div className="grid gap-3 sm:grid-cols-2">
            {notices.map((n) => (
              <Link
                key={n.slug}
                to={`/notices/${n.slug}`}
                className="rounded-xl border bg-card p-4 transition-colors hover:border-primary/40"
              >
                <div className="text-sm font-semibold">{L(n.title, n.title_bn || n.title)}</div>
                <div className="mt-1 text-xs text-muted-foreground">
                  {n.exam_date ? L(`Exam: ${n.exam_date}`, `পরীক্ষা: ${n.exam_date}`) : L(n.org, n.org_bn || n.org)}
                </div>
              </Link>
            ))}
          </div>
        </div>
      )}
    </div>
  )
}
