import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowLeft, faArrowRight, faBullhorn, faCalendarDays, faGraduationCap } from "@fortawesome/free-solid-svg-icons"
import { PageLoader } from "@/components/Loaders"
import { EmptyState } from "@/components/shared"
import { admissionApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"

export default function DuLanding() {
  const { code = "du" } = useParams()
  const { L, num } = useApp()
  const { data, loading, error } = useApi(() => admissionApi.publicInst(code), [code], { key: `admission-inst-${code}` })

  const payload = data?.data
  const inst = payload?.institution

  useSeo({
    title: inst
      ? L(`${inst.short_en || inst.code.toUpperCase()} Admission Question Bank | bd3schools`, `${inst.short_bn || inst.name_bn} ভর্তি প্রশ্নব্যাংক ও সমাধান | bd3schools`)
      : L("University Admission Question Bank | bd3schools", "বিশ্ববিদ্যালয় ভর্তি প্রশ্নব্যাংক | bd3schools"),
    description: inst
      ? L(
          `Previous ${inst.name_en} admission test questions by unit and session with Bangla explanations and timed practice.`,
          `${inst.name_bn}-এর সব ইউনিটের বিগত ভর্তি পরীক্ষার প্রশ্ন, নির্ভুল উত্তর, বাংলা ব্যাখ্যা এবং সময় ধরে অনুশীলন।`
        )
      : undefined,
  })

  if (loading) return <PageLoader />
  if (error || !payload || !inst) {
    return <EmptyState title={L("Could not load admission data", "ভর্তি তথ্য লোড করা যায়নি")} />
  }

  const { units = [], notices = [] } = payload

  return (
    <div className="mx-auto max-w-5xl px-4 py-10 sm:px-6">
      <Link to="/admission" className="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-primary">
        <FontAwesomeIcon icon={faArrowLeft} />
        {L("All Universities", "সব বিশ্ববিদ্যালয়")}
      </Link>

      <div className="mb-8 rounded-2xl border bg-card p-6 sm:p-8">
        <div className="inline-flex items-center gap-2 rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
          <FontAwesomeIcon icon={faGraduationCap} />
          {L(inst.name_en, inst.name_bn)}
        </div>
        <h1 className="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
          {L(`${inst.name_en} Previous Question Bank`, `${inst.name_bn} ভর্তি প্রশ্নব্যাংক`)}
        </h1>
        <p className="mt-2 max-w-2xl text-sm text-muted-foreground sm:text-base">
          {L(
            "Unit-wise past admission papers with original Bangla explanations, HSC chapter tagging, and timed practice in the /uni portal.",
            "ইউনিট ও সেশনভিত্তিক বিগত ভর্তি পরীক্ষার প্রশ্ন, মৌলিক বাংলা ব্যাখ্যা, এইচএসসি অধ্যায় ট্যাগিং এবং /uni পোর্টালে সময় ধরে মডেল টেস্ট।"
          )}
        </p>
        <div className="mt-5 flex flex-wrap gap-3">
          {code === "du" && (
            <Link
              to="/admission/du/science-unit/2026-27"
              className="inline-flex items-center gap-2 rounded-full bg-primary px-4 py-2 text-xs font-semibold text-primary-foreground hover:opacity-95 sm:text-sm"
            >
              {L("2026-27 Science Unit (12 Dec)", "২০২৬-২৭ বিজ্ঞান ইউনিট (১২ ডিসে)")}
              <FontAwesomeIcon icon={faArrowRight} />
            </Link>
          )}
          <Link
            to={`/uni/universities/${code}`}
            className="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold hover:bg-muted sm:text-sm"
          >
            {L("Open /uni Practice Portal", "/uni অনুশীলন পোর্টাল")}
          </Link>
        </div>
      </div>

      <h2 className="mb-4 text-lg font-bold">{L("Admission Units", "ইউনিটসমূহ")}</h2>
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {units.map((u) => (
          <Link
            key={u.id}
            to={`/admission/${code}/${u.slug || u.code}`}
            className="group flex flex-col justify-between rounded-2xl border bg-card p-5 transition-all hover:border-primary/40 hover:shadow-sm"
          >
            <div>
              <div className="flex items-center justify-between gap-2">
                <span className="rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-bold text-primary">
                  {u.short ? `${u.short} Unit` : u.code}
                </span>
                {u.exam_date && (
                  <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
                    <FontAwesomeIcon icon={faCalendarDays} />
                    {u.exam_date}
                  </span>
                )}
              </div>
              <h3 className="mt-3 text-base font-bold group-hover:text-primary">
                {L(u.name_en, u.name_bn)}
              </h3>
              {Array.isArray(u.aliases) && u.aliases.length > 0 && (
                <p className="mt-1 text-xs text-muted-foreground">{u.aliases.join(" · ")}</p>
              )}
            </div>
            <div className="mt-4 flex items-center justify-between border-t pt-3 text-xs font-medium text-muted-foreground">
              <span>{L(`${u.published_sets_count} papers`, `${num(u.published_sets_count)}টি প্রশ্নপত্র`)}</span>
              <span className="text-primary group-hover:underline">
                {L("Browse sessions →", "সেশন দেখুন →")}
              </span>
            </div>
          </Link>
        ))}
      </div>

      {notices.length > 0 && (
        <div className="mt-10">
          <h2 className="mb-4 flex items-center gap-2 text-lg font-bold">
            <FontAwesomeIcon icon={faBullhorn} className="text-primary" />
            {L("Latest Admission Notices", "সর্বশেষ ভর্তি বিজ্ঞপ্তি")}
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
                  {n.exam_date ? L(`Exam: ${n.exam_date}`, `পরীক্ষা: ${n.exam_date}`) : n.org}
                </div>
              </Link>
            ))}
          </div>
        </div>
      )}
    </div>
  )
}
