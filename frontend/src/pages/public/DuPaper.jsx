import { useState } from "react"
import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faArrowLeft,
  faBullhorn,
  faCalendarDays,
  faClock,
  faFlag,
  faHourglassHalf,
  faLock,
  faPlay,
} from "@fortawesome/free-solid-svg-icons"
import { PageLoader } from "@/components/Loaders"
import { EmptyState } from "@/components/shared"
import { Button } from "@/components/ui/button"
import ReportDialog from "@/components/ReportDialog"
import { admissionApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

const LETTERS = ["ক", "খ", "গ", "ঘ"]

function shortUnitTitleBn(code, nameBn) {
  switch (code) {
    case "SCIENCE":
      return "বিজ্ঞান"
    case "ARTS_LAW_SOCSCI":
      return "কলা ও সামাজিক"
    case "BUSINESS":
      return "ব্যবসায়"
    case "FINE_ARTS":
      return "চারুকলা"
    case "IBA":
      return "আইবিএ"
    case "GROUP_CHANGE_OLD":
      return "ঘ ইউনিট"
    default:
      return nameBn
  }
}

export default function DuPaper() {
  const { code = "du", unitSlug, session } = useParams()
  const { user, L, num } = useApp()
  const { data, loading, error } = useApi(
    () => admissionApi.publicPaper(code, unitSlug, session),
    [code, unitSlug, session],
    { key: `adm-paper-${code}-${unitSlug}-${session}` }
  )
  const [revealed, setRevealed] = useState({})
  const [reportQ, setReportQ] = useState(null)

  const payload = data?.data
  const inst = payload?.institution
  const unit = payload?.unit
  const set = payload?.set
  const notice = payload?.notice
  const questions = payload?.questions || []
  const FREE_LIMIT = 5
  const isGated = !user && questions.length > FREE_LIMIT
  const visibleQuestions = isGated ? questions.slice(0, FREE_LIMIT) : questions
  const lockedCount = Math.max(0, questions.length - FREE_LIMIT)

  // Short Bangla SEO title (<= 60 chars) + full meta description
  const shortInstBn = inst?.short_bn || (code === "du" ? "ঢাবি" : code.toUpperCase())
  const seoTitle = unit
    ? `${shortInstBn} ${shortUnitTitleBn(unit.code, unit.name_bn)} ${session} প্রশ্ন ও সমাধান | bd3schools`
    : `${shortInstBn} ভর্তি প্রশ্ন ${session} | bd3schools`

  const seoDesc = unit
    ? `${inst?.name_bn || shortInstBn} ${unit.name_bn} (${session}) ভর্তি পরীক্ষার প্রশ্ন, নির্ভুল উত্তরমালা, এইচএসসি অধ্যায়ভিত্তিক বাংলা ব্যাখ্যা এবং সময় ধরে অনলাইন মডেল টেস্ট।`
    : undefined

  const jsonLd =
    unit && set
      ? [
          {
            "@context": "https://schema.org",
            "@type": "BreadcrumbList",
            itemListElement: [
              { "@type": "ListItem", position: 1, name: "Home", item: "https://bd3schools.com/" },
              { "@type": "ListItem", position: 2, name: "Admission", item: "https://bd3schools.com/admission" },
              { "@type": "ListItem", position: 3, name: inst?.name_bn || shortInstBn, item: `https://bd3schools.com/admission/${code}` },
              {
                "@type": "ListItem",
                position: 4,
                name: unit.name_bn,
                item: `https://bd3schools.com/admission/${code}/${unit.slug || unitSlug}`,
              },
              {
                "@type": "ListItem",
                position: 5,
                name: session,
                item: `https://bd3schools.com/admission/${code}/${unit.slug || unitSlug}/${session}`,
              },
            ],
          },
          {
            "@context": "https://schema.org",
            "@type": "FAQPage",
            mainEntity: [
              {
                "@type": "Question",
                name: `${shortInstBn} ${unit.name_bn} ${session} পরীক্ষার নম্বর ও সময় কত?`,
                acceptedAnswer: {
                  "@type": "Answer",
                  text: `পূর্ণমান ${set.total_marks || 100}, সময় ${set.duration_min || 90} মিনিট এবং প্রতিটি ভুল উত্তরের জন্য ${set.negative_mark ?? 0.25} নম্বর কাটা হয়।`,
                },
              },
              {
                "@type": "Question",
                name: `${shortInstBn} ${unit.name_bn} ${session} প্রশ্ন ও বাংলা সমাধান কোথায় পাব?`,
                acceptedAnswer: {
                  "@type": "Answer",
                  text: `bd3schools-এ অধ্যায়ভিত্তিক ট্যাগ ও মূল বাংলা ব্যাখ্যাসহ পুরো প্রশ্নপত্র অনুশীলন করতে পারবেন।`,
                },
              },
            ],
          },
        ]
      : undefined

  useSeo({
    title: seoTitle.slice(0, 60),
    description: seoDesc,
    jsonLd,
  })

  if (loading) return <PageLoader />
  if (error || !payload || !unit || !set) {
    return (
      <EmptyState
        title={L("Question paper not published yet", "প্রশ্নপত্র এখনো প্রকাশিত হয়নি")}
        action={
          <Link to={`/admission/du/${unitSlug}`} className="font-semibold text-primary">
            {L("Back to unit", "ইউনিটে ফিরুন")}
          </Link>
        }
      />
    )
  }

  return (
    <div className="mx-auto max-w-4xl px-4 py-10 sm:px-6">
      <Link
        to={`/admission/${code}/${unit.slug || unitSlug}`}
        className="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-primary"
      >
        <FontAwesomeIcon icon={faArrowLeft} />
        {L(unit.name_en, unit.name_bn)}
      </Link>

      <div className="mt-4 rounded-2xl border bg-card p-6">
        <h1 className="text-xl font-extrabold sm:text-2xl">
          {L(`${inst?.short_en || code.toUpperCase()} ${unit.name_en} — ${session}`, `${shortInstBn} ${unit.name_bn} — ${session}`)}
        </h1>

        <div className="mt-3 flex flex-wrap gap-3 text-xs text-muted-foreground">
          {set.exam_date && (
            <span className="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 font-medium">
              <FontAwesomeIcon icon={faCalendarDays} />
              {L(`Exam date: ${set.exam_date}`, `পরীক্ষার তারিখ: ${set.exam_date}`)}
            </span>
          )}
          <span className="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 font-medium">
            <FontAwesomeIcon icon={faClock} />
            {L(
              `${set.total_marks || 100} marks · ${set.duration_min || 90} min · -${set.negative_mark ?? 0.25} negative`,
              `পূর্ণমান ${num(set.total_marks || 100)} · ${num(set.duration_min || 90)} মিনিট · নেগেটিভ -${set.negative_mark ?? 0.25}`
            )}
          </span>
        </div>

        <div className="mt-4 flex flex-wrap items-center gap-3">
          {!set.is_template && (
            <Link
              to={`/uni/units/${unit.id}`}
              className="inline-flex items-center gap-2 rounded-full bg-primary px-4 py-2 text-xs font-semibold text-primary-foreground hover:opacity-95"
            >
              <FontAwesomeIcon icon={faPlay} />
              {L("Take Timed Exam in /uni", "/uni পোর্টালে সময় ধরে পরীক্ষা দিন")}
            </Link>
          )}
          {notice && (
            <Link
              to={`/notices/${notice.slug}`}
              className="inline-flex items-center gap-2 rounded-full border px-4 py-2 text-xs font-semibold hover:bg-muted"
            >
              <FontAwesomeIcon icon={faBullhorn} className="text-primary" />
              {L("View DU Admission Notice", "ঢাবি ভর্তি বিজ্ঞপ্তি দেখুন")}
            </Link>
          )}
        </div>
      </div>

      {set.is_template ? (
        <div className="mt-6 rounded-2xl border border-dashed bg-muted/30 p-8 text-center">
          <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-500/15 text-amber-600">
            <FontAwesomeIcon icon={faHourglassHalf} className="text-lg" />
          </div>
          <h2 className="mt-3 text-lg font-bold">
            {L(`${session} Question Paper Template Ready`, `${session} প্রশ্নপত্রের টেমপ্লেট প্রস্তুত`)}
          </h2>
          <p className="mx-auto mt-2 max-w-lg text-sm text-muted-foreground">
            {L(
              `Scheduled exam date: ${set.exam_date || "TBA"}. Verified questions and original Bangla explanations will be published here right after the exam.`,
              `নির্ধারিত পরীক্ষার তারিখ: ${set.exam_date || "শীঘ্রই"}। পরীক্ষার দিনেই যাচাইকৃত প্রশ্ন ও মূল বাংলা ব্যাখ্যা এখানে প্রকাশ করা হবে।`
            )}
          </p>
        </div>
      ) : (
        <div className="mt-6 space-y-4">
          {visibleQuestions.map((q, idx) => {
            const showAns = Boolean(revealed[q.id])
            return (
              <div key={q.id} className="rounded-2xl border bg-card p-5">
                <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-muted-foreground">
                  <div className="flex flex-wrap items-center gap-2">
                    <span className="font-bold text-foreground">
                      {L(`Q${q.number_in_paper || idx + 1}`, `প্রশ্ন ${num(q.number_in_paper || idx + 1)}`)}
                    </span>
                    {q.subject && (
                      <span className="rounded-full bg-primary/10 px-2.5 py-0.5 font-semibold text-primary">
                        {L(q.subject.name, q.subject.name_bn || q.subject.name)}
                      </span>
                    )}
                    {q.chapter && q.subject?.slug && (
                      <Link
                        to={`/admission/subject/${q.subject.slug}/${encodeURIComponent(q.chapter)}`}
                        className="rounded-full bg-muted px-2.5 py-0.5 hover:text-primary hover:underline"
                      >
                        {q.chapter}
                      </Link>
                    )}
                  </div>
                  <button
                    type="button"
                    onClick={() => setReportQ(q)}
                    className="inline-flex items-center gap-1 text-xs text-muted-foreground hover:text-destructive"
                  >
                    <FontAwesomeIcon icon={faFlag} />
                    {L("Report mistake", "ভুল জানান")}
                  </button>
                </div>

                <p className="mt-3 text-base font-medium leading-relaxed">{q.body}</p>

                <div className="mt-3 grid gap-2 sm:grid-cols-2">
                  {(q.options || []).map((opt, i) => {
                    const isCorrect = showAns && i === q.answer_index
                    return (
                      <div
                        key={i}
                        className={cn(
                          "rounded-xl border px-3.5 py-2.5 text-sm",
                          isCorrect && "border-emerald-500 bg-emerald-50/70 font-semibold text-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-200"
                        )}
                      >
                        <span className="mr-2 font-bold">{LETTERS[i] || i + 1})</span>
                        {opt}
                      </div>
                    )
                  })}
                </div>

                <div className="mt-3 flex items-center justify-between">
                  <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => setRevealed((prev) => ({ ...prev, [q.id]: !prev[q.id] }))}
                  >
                    {showAns ? L("Hide Answer & Explanation", "উত্তর ও ব্যাখ্যা লুকান") : L("Show Answer & Explanation", "উত্তর ও ব্যাখ্যা দেখুন")}
                  </Button>
                </div>

                {showAns && q.explanation && (
                  <div className="mt-3 rounded-xl bg-muted/50 p-3.5 text-sm leading-relaxed">
                    <span className="font-semibold text-primary">{L("Explanation: ", "ব্যাখ্যা: ")}</span>
                    {q.explanation}
                  </div>
                )}
              </div>
            )
          })}

          {isGated && (
            <div className="rounded-2xl border-2 border-primary/30 bg-primary/5 p-6 text-center shadow-sm sm:p-8">
              <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-primary/15 text-primary">
                <FontAwesomeIcon icon={faLock} className="text-lg" />
              </div>
              <h2 className="mt-3 text-lg font-extrabold sm:text-xl">
                {L(
                  `Unlock all ${lockedCount} remaining questions for free`,
                  `বাকি ${num(lockedCount)}টি প্রশ্ন, উত্তর ও ব্যাখ্যা ফ্রি আনলক করুন`
                )}
              </h2>
              <p className="mx-auto mt-2 max-w-lg text-sm text-muted-foreground">
                {L(
                  "Create a free bd3schools account or log in to view every question, Bangla explanations, timed model tests, and mistake review.",
                  "ফ্রি অ্যাকাউন্ট তৈরি করে বা লগইন করে এই প্রশ্নপত্রের সব প্রশ্ন, বাংলা ব্যাখ্যা, টাইমড মডেল টেস্ট এবং ভুল প্রশ্নের নোটবুক সম্পূর্ণ ফ্রিতে ব্যবহার করুন।"
                )}
              </p>
              <div className="mt-5 flex flex-wrap justify-center gap-3">
                <Link
                  to="/signup"
                  className="inline-flex items-center rounded-full bg-primary px-6 py-2.5 text-sm font-semibold text-primary-foreground hover:opacity-95"
                >
                  {L("Create Free Account", "ফ্রি অ্যাকাউন্ট খুলুন")}
                </Link>
                <Link
                  to="/login"
                  className="inline-flex items-center rounded-full border bg-background px-6 py-2.5 text-sm font-semibold hover:bg-muted"
                >
                  {L("Log in", "লগইন করুন")}
                </Link>
              </div>
            </div>
          )}
        </div>
      )}

      <ReportDialog open={Boolean(reportQ)} onOpenChange={(o) => !o && setReportQ(null)} questionId={reportQ?.id} />
    </div>
  )
}
