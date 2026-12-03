import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowLeft, faCalendarDays, faFileLines } from "@fortawesome/free-solid-svg-icons"
import { PageLoader } from "@/components/Loaders"
import { EmptyState } from "@/components/shared"
import { admissionApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"

export default function DuUnit() {
  const { code = "du", unitSlug } = useParams()
  const { L, num } = useApp()
  const { data, loading, error } = useApi(() => admissionApi.publicUnit(code, unitSlug), [code, unitSlug], { key: `adm-unit-${code}-${unitSlug}` })

  const unit = data?.data
  const inst = unit?.institution

  useSeo({
    title: unit
      ? L(`${inst?.short_en || code.toUpperCase()} ${unit.name_en} Past Papers | bd3schools`, `${inst?.short_bn || ""} ${unit.name_bn} বিগত প্রশ্ন | bd3schools`)
      : "Admission Unit Papers | bd3schools",
    description: unit
      ? L(
          `Previous admission question papers and solutions for ${inst?.name_en || code.toUpperCase()} ${unit.name_en}.`,
          `${inst?.name_bn || ""} ${unit.name_bn}-এর বিগত বছরের ভর্তি পরীক্ষার প্রশ্নপত্র ও বাংলা সমাধান।`
        )
      : undefined,
  })

  if (loading) return <PageLoader />
  if (error || !unit) {
    return (
      <EmptyState
        title={L("Unit not found", "ইউনিট পাওয়া যায়নি")}
        action={<Link to={`/admission/${code}`} className="font-semibold text-primary">{L("Back to university", "বিশ্ববিদ্যালয় পাতায় ফিরুন")}</Link>}
      />
    )
  }

  return (
    <div className="mx-auto max-w-4xl px-4 py-10 sm:px-6">
      <Link to={`/admission/${code}`} className="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-primary">
        <FontAwesomeIcon icon={faArrowLeft} />
        {L(inst?.name_en || "All Units", inst?.name_bn || "সব ইউনিট")}
      </Link>

      <div className="mt-4 rounded-2xl border bg-card p-6">
        <h1 className="text-2xl font-extrabold sm:text-3xl">{L(unit.name_en, unit.name_bn)}</h1>
        {Array.isArray(unit.aliases) && unit.aliases.length > 0 && (
          <p className="mt-1 text-xs text-muted-foreground">{unit.aliases.join(" · ")}</p>
        )}
        {unit.note && <p className="mt-2 text-sm text-muted-foreground">{unit.note}</p>}
        <div className="mt-4 flex flex-wrap gap-3 text-xs text-muted-foreground">
          {unit.exam_date && (
            <span className="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 font-medium">
              <FontAwesomeIcon icon={faCalendarDays} />
              {L(`Next exam: ${unit.exam_date}`, `পরবর্তী পরীক্ষা: ${unit.exam_date}`)}
            </span>
          )}
          <Link to={`/uni/units/${unit.id}`} className="rounded-full bg-primary/10 px-3 py-1 font-semibold text-primary hover:underline">
            {L("Practice in /uni portal →", "/uni পোর্টালে অনুশীলন →")}
          </Link>
        </div>
      </div>

      <h2 className="mb-3 mt-8 text-lg font-bold">{L("Question Papers by Session", "সেশনভিত্তিক প্রশ্নপত্র")}</h2>
      {unit.sessions?.length ? (
        <div className="grid gap-3 sm:grid-cols-2">
          {unit.sessions.map((s) => (
            <Link
              key={s.session}
              to={`/admission/${code}/${unit.slug || unitSlug}/${s.session}`}
              className="flex items-center justify-between rounded-xl border bg-card p-4 transition-colors hover:border-primary/40"
            >
              <div className="flex items-center gap-3">
                <span className="grid h-10 w-10 place-items-center rounded-lg bg-primary/10 text-primary">
                  <FontAwesomeIcon icon={faFileLines} />
                </span>
                <div>
                  <div className="font-bold">
                    {s.session} {s.is_template && <span className="ml-1 rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] text-amber-700">{L("Upcoming", "আসন্ন")}</span>}
                  </div>
                  <div className="text-xs text-muted-foreground">
                    {s.is_template
                      ? L(`Exam: ${s.exam_date || "TBA"}`, `পরীক্ষা: ${s.exam_date || "শীঘ্রই"}`)
                      : L(`${s.questions_count} questions · ${s.duration_min} min`, `${num(s.questions_count)}টি প্রশ্ন · ${num(s.duration_min)} মিনিট`)}
                  </div>
                </div>
              </div>
              <span className="text-xs font-semibold text-primary">{L("Open →", "দেখুন →")}</span>
            </Link>
          ))}
        </div>
      ) : (
        <div className="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
          {L("Published papers for this unit are being reviewed and will appear here soon.", "এই ইউনিটের প্রশ্নপত্র যাচাই চলছে, শীঘ্রই প্রকাশিত হবে।")}
        </div>
      )}
    </div>
  )
}
