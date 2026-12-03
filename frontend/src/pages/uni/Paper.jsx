import { useState } from "react"
import { Link, useNavigate, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faEye, faEyeSlash, faFlag, faPlay } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { PageHeader, EmptyState } from "@/components/shared"
import { PageLoader } from "@/components/Loaders"
import { Button } from "@/components/ui/button"
import ReportDialog from "@/components/ReportDialog"
import { useApp } from "@/lib/app-context"
import { admissionApi, practiceApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import { institutionName } from "@/lib/admission"
import { cn } from "@/lib/utils"

const LETTERS = [
  ["A", "ক"],
  ["B", "খ"],
  ["C", "গ"],
  ["D", "ঘ"],
  ["E", "ঙ"],
]

/** One previous admission paper of a unit, shown like the real question paper, with a button to practise it. */
export default function UniPaper() {
  const { id, session } = useParams()
  const { L, num } = useApp()
  const nav = useNavigate()
  const { data, loading, error } = useApi(() => admissionApi.paper(id, session), [id, session], { key: `admission-paper-${id}-${session}` })
  const [revealed, setRevealed] = useState({})
  const [showAll, setShowAll] = useState(false)
  const [reportQ, setReportQ] = useState(null)
  const [busy, setBusy] = useState(false)

  if (loading) return <PageLoader />
  const paper = data?.data
  if (error || !paper) {
    return (
      <EmptyState
        title={L("Paper not found", "প্রশ্নপত্র পাওয়া যায়নি")}
        action={
          <Link to={`/uni/units/${id}`} className="font-semibold text-primary">
            {L("Back to unit", "ইউনিটে ফিরুন")}
          </Link>
        }
      />
    )
  }

  const { unit, set, questions } = paper

  const practise = async () => {
    setBusy(true)
    try {
      const s = await practiceApi.start({ unit: unit.id, mode: "past", paper: session, count: Math.min(200, Math.max(5, questions.length)) })
      if (!s.total) return toast.info(L("No questions here yet.", "এখানে এখনো কোনো প্রশ্ন নেই।"))
      nav(`/uni/practice/${s.id}`)
    } catch (e) {
      toast.error(e.message || L("Could not start. Please try again.", "শুরু করা যায়নি। আবার চেষ্টা করুন।"))
    } finally {
      setBusy(false)
    }
  }

  const meta = [
    L(`${questions.length} questions`, `${num(questions.length)}টি প্রশ্ন`),
    set?.total_marks && L(`${set.total_marks} marks`, `পূর্ণমান ${num(set.total_marks)}`),
    set?.duration_min && L(`${set.duration_min} min`, `${num(set.duration_min)} মিনিট`),
    set?.negative_mark != null && L(`−${set.negative_mark} per wrong`, `ভুলে −${set.negative_mark}`),
  ].filter(Boolean)

  return (
    <div>
      <PageHeader
        back={`/uni/units/${unit.id}`}
        title={L(`${session} session`, `${session} সেশন`)}
        subtitle={`${L(unit.name_en, unit.name_bn)} · ${institutionName(unit.institution, L)}`}
      />

      {/* Paper facts and the two actions, kept on top while scrolling. */}
      <div className="sticky top-2 z-20 mb-5 flex items-center gap-2 rounded-2xl border bg-card/95 p-2 pl-3.5 shadow-sm backdrop-blur">
        <p className="no-scrollbar min-w-0 flex-1 overflow-x-auto text-xs whitespace-nowrap text-muted-foreground">{meta.join(" · ")}</p>
        <Button variant="outline" size="sm" className="h-9 shrink-0 rounded-full" onClick={() => setShowAll((v) => !v)} aria-pressed={showAll}>
          <FontAwesomeIcon icon={showAll ? faEyeSlash : faEye} />
          <span className="hidden sm:inline">{showAll ? L("Hide answers", "উত্তর লুকান") : L("Show answers", "উত্তর দেখুন")}</span>
        </Button>
        <Button size="sm" className="h-9 shrink-0 rounded-full" disabled={busy} onClick={practise}>
          <FontAwesomeIcon icon={faPlay} /> {busy ? L("Opening…", "খুলছে…") : L("Practice", "অনুশীলন")}
        </Button>
      </div>

      {/* The paper itself: a white printed sheet, two columns on desktop like the real question paper. */}
      <article className="mx-auto max-w-5xl rounded-md border border-neutral-200 bg-white px-4 py-6 font-serif text-neutral-900 shadow-md sm:px-8 md:px-10 md:py-9">
        <header className="mb-5 border-b-2 border-neutral-800 pb-3 text-center">
          <p className="text-xs tracking-wide text-neutral-500 uppercase">{institutionName(unit.institution, L)}</p>
          <h2 className="mt-1 text-lg font-bold md:text-xl">
            {L(`${unit.name_en} Admission Test ${session}`, `${unit.name_bn} ভর্তি পরীক্ষা ${session}`)}
          </h2>
          <p className="mt-1 text-sm font-semibold">{meta.join("  ·  ")}</p>
        </header>

        <div className="md:columns-2 md:gap-10 md:[column-rule:1px_solid_#d4d4d4]">
          {questions.map((q, idx) => {
            const open = showAll || Boolean(revealed[q.id])
            const subjectName = q.subject ? L(q.subject.name, q.subject.name_bn || q.subject.name) : null
            const newSection = subjectName && subjectName !== (questions[idx - 1]?.subject ? L(questions[idx - 1].subject.name, questions[idx - 1].subject.name_bn || questions[idx - 1].subject.name) : null)
            return (
              <div key={q.id} className="break-inside-avoid">
                {newSection && <h3 className="mt-1 mb-2 text-[0.95rem] font-bold underline underline-offset-4">{subjectName}</h3>}
                <div className="group mb-4 flex gap-2 text-[0.95rem] leading-snug">
                  <span className="w-7 shrink-0 text-right font-bold">{num(q.number_in_paper || idx + 1)}.</span>
                  <div className="min-w-0 flex-1">
                    <p className="font-bold">
                      {q.body}
                      <button
                        type="button"
                        onClick={() => setReportQ(q)}
                        className="ml-2 align-middle font-sans text-[0.65rem] font-normal text-neutral-400 opacity-0 transition-opacity group-hover:opacity-100 hover:text-red-600 focus:opacity-100"
                        aria-label={L("Report a mistake", "ভুল জানান")}
                      >
                        <FontAwesomeIcon icon={faFlag} />
                      </button>
                    </p>
                    <ol className="mt-1 space-y-0.5">
                      {(q.options || []).map((opt, i) => (
                        <li key={i}>
                          <span className={cn("px-0.5", open && i === q.answer_index && "bg-yellow-300/90")}>
                            {L(...(LETTERS[i] ?? [String(i + 1), num(i + 1)]))}. {opt}
                          </span>
                        </li>
                      ))}
                    </ol>
                    {open && q.explanation && <p className="mt-1.5 border-l-2 border-yellow-400 pl-2 font-sans text-xs leading-relaxed text-neutral-600">{q.explanation}</p>}
                    {!showAll && (
                      <button type="button" className="mt-1 font-sans text-xs font-semibold text-primary" onClick={() => setRevealed((r) => ({ ...r, [q.id]: !r[q.id] }))}>
                        {open ? L("Hide answer", "উত্তর লুকান") : L("Show answer", "উত্তর দেখুন")}
                      </button>
                    )}
                  </div>
                </div>
              </div>
            )
          })}
        </div>
      </article>

      <div className="mt-6 flex justify-center">
        <Button className="h-11 rounded-full px-6" disabled={busy} onClick={practise}>
          <FontAwesomeIcon icon={faPlay} /> {L("Practice this paper", "এই প্রশ্নপত্র অনুশীলন করুন")}
        </Button>
      </div>

      <ReportDialog open={Boolean(reportQ)} onOpenChange={(o) => !o && setReportQ(null)} questionId={reportQ?.id} />
    </div>
  )
}
