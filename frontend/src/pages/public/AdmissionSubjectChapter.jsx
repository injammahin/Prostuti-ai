import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowLeft, faLock } from "@fortawesome/free-solid-svg-icons"
import { PageLoader } from "@/components/Loaders"
import { EmptyState } from "@/components/shared"
import { admissionApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"

export default function AdmissionSubjectChapter() {
  const params = useParams()
  const subject = params.subject
  const chapter = params["*"] ?? params.chapter ?? ""
  const { user, L, num } = useApp()
  const decodedChapter = decodeURIComponent(chapter)
  const { data, loading, error } = useApi(
    () => admissionApi.subjectChapter(subject, decodedChapter),
    [subject, decodedChapter],
    { key: `adm-subj-ch-${subject}-${decodedChapter}` }
  )

  const payload = data?.data

  useSeo({
    title: payload
      ? `${payload.subject.name_bn || payload.subject.name} — ${payload.chapter} | bd3schools`
      : "Chapter Questions | bd3schools",
    description: payload
      ? `${payload.subject.name_bn || payload.subject.name} (${payload.chapter}) অধ্যায়ের বিশ্ববিদ্যালয় ভর্তি পরীক্ষার বিগত প্রশ্ন ও বাংলা সমাধান।`
      : undefined,
  })

  if (loading) return <PageLoader />
  if (error || !payload) {
    return <EmptyState title={L("Chapter not found", "অধ্যায় পাওয়া যায়নি")} />
  }

  return (
    <div className="mx-auto max-w-4xl px-4 py-10 sm:px-6">
      <Link to="/admission/du" className="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-primary">
        <FontAwesomeIcon icon={faArrowLeft} />
        {L("DU Question Bank", "ঢাবি প্রশ্নব্যাংক")}
      </Link>

      <div className="mt-4 rounded-2xl border bg-card p-6">
        <span className="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
          {L(payload.subject.name, payload.subject.name_bn || payload.subject.name)}
        </span>
        <h1 className="mt-2 text-2xl font-extrabold">{payload.chapter}</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          {L(`${payload.total} admission questions across universities`, `বিভিন্ন বিশ্ববিদ্যালয়ের মোট ${num(payload.total)}টি ভর্তি প্রশ্ন`)}
        </p>
      </div>

      <div className="mt-6 space-y-4">
        {(() => {
          const allQs = payload.questions || []
          const gated = !user && allQs.length > 5
          const shown = gated ? allQs.slice(0, 5) : allQs
          return (
            <>
              {shown.map((q, idx) => (
          <div key={q.id} className="rounded-2xl border bg-card p-5">
            <div className="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
              <span className="font-bold text-foreground">{num(idx + 1)}.</span>
              {q.institution && (
                <span className="rounded-full bg-muted px-2.5 py-0.5 font-medium">
                  {L(q.institution.short_en || q.institution.name_en, q.institution.short_bn || q.institution.name_bn)}
                </span>
              )}
              {q.unit && <span>{L(q.unit.name_en, q.unit.name_bn)}</span>}
              {q.session && <span>({q.session})</span>}
            </div>
            <p className="mt-2 text-base font-medium">{q.body}</p>
            {Array.isArray(q.options) && q.options.length > 0 && (
              <div className="mt-3 grid gap-2 sm:grid-cols-2">
                {q.options.map((opt, i) => (
                  <div
                    key={i}
                    className={`rounded-xl border px-3 py-2 text-sm ${
                      i === q.answer_index
                        ? "border-emerald-500 bg-emerald-50/70 font-semibold text-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200"
                        : ""
                    }`}
                  >
                    <span className="mr-1.5 font-bold">{["ক", "খ", "গ", "ঘ"][i] || i + 1})</span>
                    {opt}
                  </div>
                ))}
              </div>
            )}
            {q.explanation && (
              <p className="mt-2 rounded-lg bg-muted/50 p-3 text-xs leading-relaxed text-muted-foreground sm:text-sm">
                <strong className="text-foreground">{L("Explanation: ", "ব্যাখ্যা: ")}</strong>
                {q.explanation}
              </p>
            )}
          </div>
              ))}
              {gated && (
                <div className="rounded-2xl border-2 border-primary/30 bg-primary/5 p-6 text-center shadow-sm">
                  <div className="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-primary/15 text-primary">
                    <FontAwesomeIcon icon={faLock} />
                  </div>
                  <h2 className="mt-3 text-lg font-bold">
                    {L(
                      `Log in to unlock ${allQs.length - 5} more questions in this chapter`,
                      `এই অধ্যায়ের বাকি ${num(allQs.length - 5)}টি প্রশ্ন ফ্রি দেখতে লগইন করুন`
                    )}
                  </h2>
                  <div className="mt-4 flex flex-wrap justify-center gap-3">
                    <Link to="/signup" className="rounded-full bg-primary px-5 py-2 text-sm font-semibold text-primary-foreground">
                      {L("Create Free Account", "ফ্রি অ্যাকাউন্ট খুলুন")}
                    </Link>
                    <Link to="/login" className="rounded-full border bg-background px-5 py-2 text-sm font-semibold">
                      {L("Log in", "লগইন করুন")}
                    </Link>
                  </div>
                </div>
              )}
            </>
          )
        })()}
      </div>
    </div>
  )
}
