import { useState } from "react"
import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faArrowUpRightFromSquare,
  faBell,
  faBellSlash,
  faCalendarPlus,
  faCircleCheck,
  faClockRotateLeft,
  faFlag,
  faPlay,
  faTriangleExclamation,
  faUserCheck,
} from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { Crumbs, NoticeCard, NoticeTypePill, PageHeader, Panel } from "@/components/shared"
import ShareButtons from "@/components/ShareButtons"
import { ProCard } from "@/components/ProNudge"
import ReportDialog from "@/components/ReportDialog"
import EligibilityDialog from "@/components/EligibilityDialog"
import { notices, exams } from "@/lib/data"
import { fmtDate, relDays, daysUntil, td, examName, noticeTitle, noticeSummary } from "@/lib/format"
import { downloadIcs } from "@/lib/ics"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"
import { noticesApi } from "@/lib/api"
import { useApi } from "@/lib/use-api"
import NotFound from "@/pages/NotFound"
import { useNoticesVersion } from "@/lib/notices-store"

// The notice board's sections ([English, Bangla]), the same keys as Notice::CATEGORIES on the server.
const SECTIONS = {
  bcs: ["BCS", "বিসিএস"],
  bank: ["Bank", "ব্যাংক"],
  primary: ["Primary", "প্রাথমিক"],
  ntrca: ["NTRCA", "এনটিআরসিএ"],
  govt: ["Govt", "সরকারি"],
  autonomous: ["Autonomous", "স্বায়ত্তশাসিত"],
  admission: ["Admission", "ভর্তি"],
  others: ["Others", "অন্যান্য"],
}
import { PageLoader } from "@/components/Loaders"

export default function NoticeDetail({ inApp = false, base: portalBase }) {
  const noticesVersion = useNoticesVersion()
  const { slug } = useParams()
  const { followed, toggleFollow, requireAccount, user, L } = useApp()
  const [report, setReport] = useState(false)
  const [elig, setElig] = useState(false)
  const listed = notices.find((x) => x.slug === slug)
  // Older notices are not in the list.
  const { data: single, loading } = useApi(() => noticesApi.show(slug), [slug], { key: `notice:${slug}`, enabled: !listed && noticesVersion > 0 })
  const n = listed ?? single?.data
  // Before the latest notices arrive, a brand-new notice isn't in the list yet — wait instead of saying "not found".
  if (!n && (noticesVersion === 0 || loading)) return <PageLoader className="mx-auto max-w-3xl px-4 py-8" />
  if (!n) return <NotFound />
  const exam = exams.find((e) => e.slug === n.exam)
  const following = followed.includes(n.exam)
  const base = portalBase ?? (inApp ? "/app/notices" : "/notices")
  const related = notices.filter((x) => x.exam === n.exam && x.slug !== n.slug).slice(0, 3)

  const details = [
    [L("Post", "পদের নাম"), n.post],
    [L("Vacancies", "পদসংখ্যা"), n.vacancies],
    [L("Eligibility", "যোগ্যতা"), n.eligibility],
    [L("Age limit", "বয়সসীমা"), n.ageLimit],
    [L("Application fee", "আবেদন ফি"), n.fee],
    [L("How to apply", "আবেদনের নিয়ম"), n.howToApply?.join("\n")],
  ].filter(([, v]) => v)

  const dates = [
    ["Published", n.published],
    ["Apply from", n.applyFrom],
    ["Apply until", n.applyUntil],
    ["Exam date", n.examDate],
    ["Updated", n.updated?.slice(0, 10)],
  ].filter(([, v]) => v)

  const follow = () => {
    if (!requireAccount("get deadline & exam date reminders")) return
    toggleFollow(n.exam)
    toast.success(following
        ? L(`Stopped alerts for ${exam?.name}`, `${examName(exam)}: অ্যালার্ট বন্ধ হয়েছে`)
        : L(`You'll get alerts for ${exam?.name}`, `${examName(exam)}: অ্যালার্ট পাবেন`))
  }

  const content = (
    <article>
      {!inApp && <Crumbs items={[[L("Notices", "নোটিশ"), "/notices"], [noticeTitle(n)]]} />}
      <PageHeader back={base} title={<span className="text-lg md:text-2xl">{noticeTitle(n)}</span>} subtitle={n.type === "circular" && n.title_bn ? <span className={L("bn", "")}>{L(n.title_bn, n.title)}</span> : undefined} />

      <div className="-mt-2 mb-4 flex flex-wrap items-center gap-2 text-sm">
        {SECTIONS[n.category] && (
          <Link to={`/notices/category/${n.category}`} className="rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary hover:bg-primary/15">
            {L(...SECTIONS[n.category])}
          </Link>
        )}
        <NoticeTypePill type={n.type} />
        <span className="font-medium">{td(n.org)}</span>
        {exam && (
          <Link to={`${inApp ? "/app" : ""}/exams/${exam.slug}`} className="text-primary hover:underline">
            {examName(exam)}
          </Link>
        )}
      </div>

      {n.verifiedAt && (
        <div className="mb-4 flex items-center gap-2 rounded-xl bg-success/10 px-3 py-2.5 text-sm text-success">
          <FontAwesomeIcon icon={faCircleCheck} />
          <span>
            {L("Verified against the official source on", "অফিসিয়াল সূত্রে যাচাই করা হয়েছে:")} <b>{fmtDate(n.verifiedAt)}</b>
          </span>
        </div>
      )}

      <div className="grid gap-4 md:grid-cols-[1fr_280px]">
        <div className="space-y-4">
          <Panel>
            <h2 className="mb-2 text-sm font-semibold text-muted-foreground">{L("Summary", "সারসংক্ষেপ")}</h2>
            <p className="leading-relaxed">{noticeSummary(n)}</p>
            {n.summary_bn && (
              <p className="mt-3 leading-relaxed" lang={L("bn", "en")}>
                {L(n.summary_bn, n.summary)}
              </p>
            )}
            <p className="mt-3 text-xs text-muted-foreground">{L("Summary written by the bd3schools team. Read the full notice on the official website.", "সারসংক্ষেপ bd3schools টিমের লেখা। পূর্ণ নোটিশ অফিসিয়াল ওয়েবসাইটে পড়ুন।")}</p>
          </Panel>

          {details.length > 0 && (
            <Panel className="p-0 md:p-0">
              <h2 className="px-4 pt-4 text-sm font-semibold text-muted-foreground md:px-5">{L("At a glance", "এক নজরে")}</h2>
              <dl className="divide-y">
                {details.map(([label, value]) => (
                  <div key={label} className="flex justify-between gap-4 px-4 py-3 text-sm md:px-5">
                    <dt className="text-muted-foreground">{label}</dt>
                    <dd className="text-right font-semibold whitespace-pre-line">{value}</dd>
                  </div>
                ))}
              </dl>
            </Panel>
          )}

          <Panel className="p-0 md:p-0">
            <h2 className="px-4 pt-4 text-sm font-semibold text-muted-foreground md:px-5">{L("Key dates", "গুরুত্বপূর্ণ তারিখ")}</h2>
            <ul className="divide-y">
              {dates.map(([label, iso]) => {
                const days = daysUntil(iso)
                const upcoming = days >= 0
                return (
                  <li key={label} className="flex items-center justify-between gap-3 px-4 py-3 md:px-5">
                    <span className="text-sm text-muted-foreground">{td(label)}</span>
                    <span className="text-right">
                      <span className="font-semibold">{fmtDate(iso)}</span>
                      {upcoming && label !== "Published" && (
                        <span className={cn("block text-xs", days <= 3 ? "text-destructive" : "text-muted-foreground")}>{relDays(iso)}</span>
                      )}
                    </span>
                  </li>
                )
              })}
            </ul>
          </Panel>

          {(n.official || n.url) && (
            <Panel>
              <h2 className="mb-2 text-sm font-semibold text-muted-foreground">{L("Official source", "অফিসিয়াল সূত্র")}</h2>
              <ul className="space-y-1.5 font-semibold text-primary">
                {n.official && (
                  <li>
                    <a href={n.official.url} target="_blank" rel="noopener" className="hover:underline">
                      {L(`${n.official.name} website`, `${td(n.official.name)} ওয়েবসাইট`)}: {n.official.url.replace(/^https?:\/\/(www\.)?/, "")}
                    </a>
                  </li>
                )}
                {n.url && (
                  <li>
                    <a href={n.url} target="_blank" rel="noopener" className="hover:underline">
                      {L("Read this notice at the official source", "অফিসিয়াল সূত্রে নোটিশটি পড়ুন")}
                    </a>
                  </li>
                )}
              </ul>
            </Panel>
          )}

          {n.changes.length > 0 && (
            <Panel className="border-warning/40 bg-warning/5">
              <h2 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                <FontAwesomeIcon icon={faClockRotateLeft} className="text-warning" /> {L("What changed", "যা পরিবর্তন হয়েছে")}
              </h2>
              <ul className="space-y-2 text-sm">
                {n.changes.map((c, i) => (
                  <li key={i}>
                    <span className="font-medium">{td(c.field)}:</span> <span className="text-muted-foreground line-through">{c.old}</span> →{" "}
                    <span className="font-semibold">{c.new}</span>
                    <span className="block text-xs text-muted-foreground">{L(`Updated ${fmtDate(c.at)}. Followers were alerted.`, `${fmtDate(c.at)} হালনাগাদ। ফলোয়ারদের জানানো হয়েছে।`)}</span>
                  </li>
                ))}
              </ul>
            </Panel>
          )}

          {n.type === "circular" && (
            <Panel className="flex items-center gap-3">
              <FontAwesomeIcon icon={faUserCheck} className="text-xl text-primary" />
              <div className="flex-1">
                <p className="font-semibold">{L("Am I eligible?", "আমি কি আবেদন করতে পারব?")}</p>
                <p className="text-sm text-muted-foreground">{L("Quick check against age and degree.", "বয়স ও ডিগ্রি দিয়ে দ্রুত যাচাই।")}</p>
              </div>
              <Button variant="outline" className="rounded-full" onClick={() => setElig(true)}>
                {L("Check", "যাচাই")}
              </Button>
            </Panel>
          )}

          {n.exam && (
            <Panel className="flex flex-col gap-3 border-primary/25 bg-gradient-to-r from-primary/6 via-card to-emerald-500/6 sm:flex-row sm:items-center sm:justify-between">
              <div className="min-w-0">
                <p className="font-semibold text-foreground">
                  {L(`Practice ${exam?.name || "this exam"} questions`, `${examName(exam) || "এই পরীক্ষার"} প্রশ্ন অনুশীলন করুন`)}
                </p>
                <p className="mt-0.5 text-xs text-muted-foreground">
                  {L("Try 5 quick questions right now or browse the full chapter-wise question bank.", "এখনই ৫টি দ্রুত প্রশ্ন সমাধান করুন অথবা পুরো প্রশ্ন ব্যাংক পড়ুন।")}
                </p>
              </div>
              <div className="flex shrink-0 flex-wrap gap-2">
                <Button asChild className="h-9 rounded-full px-4 text-xs font-semibold">
                  <Link to={`/app/practice/session?mode=drill&exam=${encodeURIComponent(n.exam)}&n=5`}>
                    <FontAwesomeIcon icon={faPlay} className="text-[0.7rem]" />
                    {L("Solve 5 questions", "৫টি প্রশ্ন দিন")}
                  </Link>
                </Button>
                <Button asChild variant="outline" className="h-9 rounded-full px-4 text-xs font-semibold">
                  <Link to="/app/question-bank">
                    {L("Question bank", "প্রশ্ন ব্যাংক")}
                  </Link>
                </Button>
              </div>
            </Panel>
          )}
        </div>

        {/* Actions */}
        <aside className="space-y-3 md:sticky md:top-20 md:self-start">
          {n.url && (
            <Button asChild className="h-11 w-full rounded-full">
              <a href={n.url} target="_blank" rel="noopener">
                {L("Open official notice", "অফিসিয়াল নোটিশ দেখুন")} <FontAwesomeIcon icon={faArrowUpRightFromSquare} />
              </a>
            </Button>
          )}
          <div className="grid grid-cols-2 gap-2 md:grid-cols-1">
            <Button variant="outline" className="h-11 rounded-full" onClick={follow}>
              <FontAwesomeIcon icon={following ? faBellSlash : faBell} /> {following ? L("Alerts on", "অ্যালার্ট চালু") : L("Remind me", "রিমাইন্ডার পান")}
            </Button>
            <Button variant="outline" className="h-11 rounded-full" onClick={() => downloadIcs(n)}>
              <FontAwesomeIcon icon={faCalendarPlus} /> {L("Add to calendar", "ক্যালেন্ডারে যোগ")}
            </Button>
            <Button variant="ghost" className="col-span-2 h-11 rounded-full text-muted-foreground md:col-span-1" onClick={() => setReport(true)}>
              <FontAwesomeIcon icon={faFlag} /> {L("Report error", "ভুল জানান")}
            </Button>
          </div>
          <p className="flex gap-2 rounded-xl bg-muted p-3 text-xs leading-relaxed text-muted-foreground">
            <FontAwesomeIcon icon={faTriangleExclamation} className="mt-0.5" />
            {L("Apply only through the official portal. bd3schools is not affiliated with BPSC or any ministry.", "শুধু অফিসিয়াল পোর্টালেই আবেদন করুন। bd3schools বিপিএসসি বা কোনো মন্ত্রণালয়ের সঙ্গে যুক্ত নয়।")}
          </p>
        </aside>
      </div>

      {!portalBase && <ProCard place={inApp ? "app-notice-detail" : "notice-detail"} className="mt-6" />}

      <ShareButtons title={noticeTitle(n)} path={`/notices/${n.slug}`} className="mt-6" />

      {related.length > 0 && (
        <section className="mt-8">
          <h2 className="mb-3 font-semibold">{L(`More for ${exam?.name}`, `${examName(exam)}: আরও নোটিশ`)}</h2>
          <div className="space-y-3">
            {related.map((r) => (
              <NoticeCard key={r.slug} n={r} compact base={base} />
            ))}
          </div>
        </section>
      )}

      <ReportDialog open={report} onOpenChange={setReport} target="notice" targetRef={n.slug} />
      <EligibilityDialog open={elig} onOpenChange={setElig} notice={n} />
    </article>
  )

  return inApp ? content : <div className="mx-auto max-w-4xl px-4 py-6 md:py-10">{content}</div>
}
