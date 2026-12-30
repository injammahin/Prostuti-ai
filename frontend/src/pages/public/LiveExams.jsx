import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faTrophy, faCalendarDays, faClock, faUsers, faArrowRight, faBolt } from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import { Crumbs, PageHeader, Pill, EmptyState } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { useApi } from "@/lib/use-api"
import { liveExamsApi } from "@/lib/api"
import { useSeo } from "@/lib/seo"
import { useLiveRegister } from "@/components/LiveExamRegisterButton"

function formatDhaka(iso) {
  if (!iso) return ""
  return new Date(iso).toLocaleString("en-GB", {
    timeZone: "Asia/Dhaka",
    weekday: "short",
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "numeric",
    minute: "2-digit",
    hour12: true,
  }) + " (BD)"
}

export default function LiveExams() {
  const { L, num } = useApp()
  const reg = useLiveRegister()
  const { data, loading } = useApi(() => liveExamsApi.list(), [], { key: "public-live-exams" })
  const exams = data?.live_exams ?? []

  useSeo({
    title: "Weekly Free Live Exam & National Rank | সাপ্তাহিক ফ্রি লাইভ পরীক্ষা — bd3schools",
    description:
      "Register for bd3schools weekly free live exams (BCS, Bank, Primary, NSI, Petrobangla). Take the live test at the scheduled time and get your national rank & shareable rank card.",
    keywords: "weekly live exam bd, bcs live model test, free live exam bangladesh, national rank bd3schools",
  })

  return (
    <div className="mx-auto max-w-5xl px-4 py-8">
      <Crumbs items={[[L("Live Exams", "লাইভ পরীক্ষা")]]} />

      <PageHeader
        title={L("Weekly Free Live Exams", "সাপ্তাহিক ফ্রি লাইভ পরীক্ষা")}
        subtitle={L(
          "Register free, receive a 1-hour reminder email before the exam, compete nationwide, and get your official national rank 30 minutes after the exam ends.",
          "বিনামূল্যে রেজিস্ট্রেশন করুন, পরীক্ষার ১ ঘণ্টা আগে ইমেইল রিমাইন্ডার পান, এবং পরীক্ষা শেষের ৩০ মিনিট পর জাতীয় র‍্যাংক ও র‍্যাংক কার্ড দেখুন।"
        )}
      />

      {loading && (
        <div className="mt-8 grid gap-4 md:grid-cols-2">
          {[1, 2].map((i) => (
            <div key={i} className="h-44 animate-pulse rounded-2xl border bg-muted/40" />
          ))}
        </div>
      )}

      {!loading && exams.length === 0 && (
        <div className="mt-8">
          <EmptyState
            icon={<FontAwesomeIcon icon={faTrophy} />}
            title={L("No live exams scheduled right now", "এখনো কোনো লাইভ পরীক্ষা নির্ধারিত হয়নি")}
            subtitle={L("The weekly live model test runs every Friday at 8:00 PM. Check back soon.", "সাপ্তাহিক লাইভ মডেল টেস্ট হয় প্রতি শুক্রবার রাত ৮টায়। শিগগিরই ফিরে আসুন।")}
          />
        </div>
      )}

      <div className="mt-6 grid gap-4 md:grid-cols-2">
        {exams.map((exam) => {
          const isLive = exam.phase === "live"
          const isCompleted = exam.phase === "completed"
          return (
            <div key={exam.id} className="flex flex-col justify-between rounded-2xl border bg-card p-5 shadow-xs">
              <div>
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <Pill tone={isLive ? "danger" : isCompleted ? "muted" : "primary"}>
                    {isLive && <FontAwesomeIcon icon={faBolt} className="mr-1" />}
                    {isLive
                      ? L("LIVE NOW", "এখন চলছে")
                      : exam.phase === "upcoming"
                        ? L("Registration Open", "রেজিস্ট্রেশন চলছে")
                        : exam.phase === "awaiting_results"
                          ? L("Results Preparing", "ফলাফল প্রস্তুত হচ্ছে")
                          : L("Results Published", "ফলাফল প্রকাশিত")}
                  </Pill>
                  <span className="text-xs text-muted-foreground">
                    <FontAwesomeIcon icon={faUsers} className="mr-1" />
                    {num(exam.registrations_count)} {L("registered", "রেজিস্টার্ড")}
                  </span>
                </div>

                <h2 className="mt-3 text-lg font-bold tracking-tight">
                  {L(exam.title, exam.title_bn || exam.title)}
                </h2>
                {exam.description && (
                  <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">{exam.description}</p>
                )}

                <div className="mt-4 space-y-1.5 text-xs text-muted-foreground">
                  <div>
                    <FontAwesomeIcon icon={faCalendarDays} className="mr-1.5 text-primary" />
                    {formatDhaka(exam.starts_at)}
                  </div>
                  {exam.model_test && (
                    <div>
                      <FontAwesomeIcon icon={faClock} className="mr-1.5 text-primary" />
                      {num(exam.model_test.total_questions)} {L("questions", "প্রশ্ন")} · {num(exam.model_test.total_marks)} {L("marks", "নম্বর")} · {num(exam.model_test.duration_minutes)} {L("min", "মিনিট")}
                    </div>
                  )}
                </div>
              </div>

              <div className="mt-5 flex flex-wrap gap-2">
                {!isLive && !isCompleted && !exam.my_registration && !reg.isRegistered(exam.slug) ? (
                  <Button type="button" className="flex-1" onClick={() => reg.open(exam)}>
                    {L("Register Free", "ফ্রি রেজিস্ট্রেশন")}
                    <FontAwesomeIcon icon={faArrowRight} />
                  </Button>
                ) : (
                <Button asChild className="flex-1">
                  <Link to={`/live-exam/${exam.slug}`}>
                    {isLive
                      ? L("Enter Live Exam", "লাইভ পরীক্ষায় অংশ নিন")
                      : isCompleted
                        ? L("View Details", "বিস্তারিত দেখুন")
                        : L("Register Free", "ফ্রি রেজিস্ট্রেশন")}
                    <FontAwesomeIcon icon={faArrowRight} />
                  </Link>
                </Button>
                )}
                {isCompleted && (
                  <Button asChild variant="outline">
                    <Link to={`/app/live-exams/${exam.slug}/rank`}>
                      <FontAwesomeIcon icon={faTrophy} /> {L("Rank", "র‍্যাংক")}
                    </Link>
                  </Button>
                )}
              </div>
            </div>
          )
        })}
      </div>
      {reg.dialog}
    </div>
  )
}
