import { useMemo, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faFire, faMagnifyingGlass, faArrowRight, faLayerGroup, faChartBar } from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { PageHeader, Pill } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { useApi } from "@/lib/use-api"
import { pastPapersApi } from "@/lib/api"
import { cn } from "@/lib/utils"

function heatClass(count) {
  if (!count) return "bg-muted/35 text-muted-foreground/40"
  if (count <= 4) return "bg-sky-100 text-sky-900 dark:bg-sky-950/60 dark:text-sky-200"
  if (count <= 12) return "bg-sky-300 text-sky-950 dark:bg-sky-800 dark:text-sky-100"
  if (count <= 24) return "bg-primary/80 text-white"
  return "bg-primary text-white font-bold"
}

function topicCellClass(count) {
  if (!count) return "bg-muted/30 text-muted-foreground/30"
  if (count === 1) return "bg-sky-100 text-sky-900 dark:bg-sky-950/60 dark:text-sky-200"
  if (count === 2) return "bg-sky-300 text-sky-950 dark:bg-sky-800 dark:text-sky-100"
  return "bg-primary text-white font-bold"
}

export default function TopicMap() {
  const { L, num } = useApp()
  const { data, loading } = useApi(() => pastPapersApi.topicFrequency(), [], { key: "bcs-topic-frequency" })
  const [selectedSubject, setSelectedSubject] = useState("all")
  const [search, setSearch] = useState("")
  const [order, setOrder] = useState("newest")

  const papers = useMemo(() => {
    const list = data?.papers ?? []
    return order === "newest" ? [...list].reverse() : list
  }, [data, order])

  const subjects = data?.subjects ?? []
  const summary = data?.summary ?? {}

  const filteredTopics = useMemo(() => {
    const all = data?.topics ?? []
    const q = search.trim().toLowerCase()
    return all.filter((item) => {
      if (selectedSubject !== "all" && item.subject_slug !== selectedSubject) return false
      if (q && !item.topic.toLowerCase().includes(q) && !item.subject_name.toLowerCase().includes(q)) return false
      return true
    })
  }, [data, selectedSubject, search])

  const recentPapers = useMemo(() => {
    const list = data?.papers ?? []
    return [...list].slice(-12).reverse()
  }, [data])

  return (
    <div className="space-y-6">
      <PageHeader
        title={L("BCS Topic Frequency Map (10th – 50th)", "বিসিএস টপিক ফ্রিকোয়েন্সি ম্যাপ (১০ম – ৫০তম)")}
        subtitle={L(
          "Heatmap of every BCS preliminary paper by subject and topic so you know which chapters appear most often.",
          "১০ম থেকে ৫০তম বিসিএস প্রিলিমিনারি পরীক্ষার বিষয় ও টপিকভিত্তিক ফ্রিকোয়েন্সি হিটম্যাপ—কোন অধ্যায় থেকে সবচেয়ে বেশি প্রশ্ন আসে তা দেখুন।"
        )}
        action={
          <Button asChild size="sm">
            <Link to="/app/practice">
              {L("Start Practice", "অনুশীলন শুরু করুন")} <FontAwesomeIcon icon={faArrowRight} />
            </Link>
          </Button>
        }
      />

      {loading && <div className="h-72 animate-pulse rounded-2xl border bg-muted/40" />}

      {!loading && data && (
        <>
          {/* Summary KPI cards */}
          <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div className="rounded-2xl border bg-card p-4">
              <p className="text-xs text-muted-foreground">{L("Questions Analyzed", "বিশ্লেষিত প্রশ্ন")}</p>
              <p className="mt-1 text-2xl font-extrabold text-primary">{num(summary.total_questions)}</p>
              <p className="mt-0.5 text-xs text-muted-foreground">{L("Across real BCS papers", "আসল বিসিএস প্রশ্নপত্র থেকে")}</p>
            </div>
            <div className="rounded-2xl border bg-card p-4">
              <p className="text-xs text-muted-foreground">{L("BCS Papers Mapped", "ম্যাপ করা বিসিএস")}</p>
              <p className="mt-1 text-2xl font-extrabold">{num(summary.total_papers)}</p>
              <p className="mt-0.5 text-xs text-muted-foreground">{L("10th to latest BCS", "১০ম থেকে সর্বশেষ বিসিএস")}</p>
            </div>
            <div className="rounded-2xl border bg-card p-4">
              <p className="text-xs text-muted-foreground">{L("Distinct Topics", "মোট টপিক")}</p>
              <p className="mt-1 text-2xl font-extrabold">{num(summary.total_topics)}</p>
              <p className="mt-0.5 text-xs text-muted-foreground">{num(summary.total_subjects)} {L("subjects covered", "টি বিষয়")}</p>
            </div>
            <div className="rounded-2xl border bg-primary/5 p-4">
              <p className="text-xs font-medium text-primary">
                <FontAwesomeIcon icon={faFire} className="mr-1" />
                {L("#1 Most Tested Topic", "সর্বাধিক পরীক্ষিত টপিক")}
              </p>
              <p className="mt-1 truncate text-base font-extrabold">{summary.top_topic || "—"}</p>
              <p className="mt-0.5 text-xs text-muted-foreground">{summary.top_subject}</p>
            </div>
          </div>

          {/* Subject x BCS Paper Heatmap */}
          <div className="rounded-2xl border bg-card p-5 shadow-xs">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 className="flex items-center gap-2 text-base font-bold md:text-lg">
                  <FontAwesomeIcon icon={faChartBar} className="text-primary" />
                  {L("Subject × BCS Year Heatmap", "বিষয় ও বিসিএস বছরভিত্তিক হিটম্যাপ")}
                </h2>
                <p className="text-xs text-muted-foreground">
                  {L("Click any subject row to filter high-yield topics below.", "নিচের গুরুত্বপূর্ণ টপিক দেখতে যেকোনো বিষয়ের সারিতে ক্লিক করুন।")}
                </p>
              </div>
              <div className="flex items-center gap-2 text-xs">
                <span className="text-muted-foreground">{L("Order:", "ক্রম:")}</span>
                <button
                  type="button"
                  onClick={() => setOrder("newest")}
                  className={cn("rounded-full border px-2.5 py-1 font-medium", order === "newest" ? "border-primary bg-primary/10 text-primary" : "text-muted-foreground")}
                >
                  {L("Newest first", "নতুন থেকে")}
                </button>
                <button
                  type="button"
                  onClick={() => setOrder("oldest")}
                  className={cn("rounded-full border px-2.5 py-1 font-medium", order === "oldest" ? "border-primary bg-primary/10 text-primary" : "text-muted-foreground")}
                >
                  {L("10th → Latest", "১০ম → সর্বশেষ")}
                </button>
              </div>
            </div>

            <div className="overflow-x-auto pb-2">
              <table className="w-full border-separate border-spacing-1 text-xs">
                <thead>
                  <tr>
                    <th className="sticky left-0 z-10 min-w-[170px] bg-card px-2 py-1.5 text-left font-semibold">
                      {L("Subject", "বিষয়")}
                    </th>
                    <th className="px-2 py-1.5 text-center font-semibold text-muted-foreground">{L("Total", "মোট")}</th>
                    {papers.map((p) => (
                      <th key={p.number} className="min-w-[44px] px-1 py-1 text-center font-semibold">
                        <div>{p.number}</div>
                        <div className="text-[10px] font-normal text-muted-foreground">{p.year || ""}</div>
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {subjects.map((sub) => {
                    const active = selectedSubject === sub.slug
                    return (
                      <tr
                        key={sub.slug}
                        onClick={() => setSelectedSubject(active ? "all" : sub.slug)}
                        className="cursor-pointer transition-opacity hover:opacity-90"
                      >
                        <td
                          className={cn(
                            "sticky left-0 z-10 rounded-lg bg-card px-2.5 py-2 font-semibold",
                            active && "bg-primary/10 text-primary"
                          )}
                        >
                          {L(sub.name, sub.name_bn)}
                        </td>
                        <td className="rounded-lg bg-muted/40 px-2 py-2 text-center font-bold">
                          {num(sub.total)}
                        </td>
                        {papers.map((p) => {
                          const c = sub.by_paper?.[p.number] || 0
                          return (
                            <td
                              key={p.number}
                              title={`${sub.name} · ${p.name} (${p.year ?? ""}): ${c} questions`}
                              className={cn("rounded-md px-1 py-2 text-center font-medium tabular-nums", heatClass(c))}
                            >
                              {c > 0 ? c : "·"}
                            </td>
                          )
                        })}
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>

            <div className="mt-3 flex flex-wrap items-center gap-3 text-[11px] text-muted-foreground">
              <span>{L("Intensity:", "তীব্রতা:")}</span>
              <span className="inline-flex items-center gap-1"><span className="size-3 rounded bg-muted/40 border" /> 0</span>
              <span className="inline-flex items-center gap-1"><span className="size-3 rounded bg-sky-100 dark:bg-sky-950/60" /> 1–4</span>
              <span className="inline-flex items-center gap-1"><span className="size-3 rounded bg-sky-300 dark:bg-sky-800" /> 5–12</span>
              <span className="inline-flex items-center gap-1"><span className="size-3 rounded bg-primary/80" /> 13–24</span>
              <span className="inline-flex items-center gap-1"><span className="size-3 rounded bg-primary" /> 25+</span>
            </div>
          </div>

          {/* High-Yield Topics Breakdown */}
          <div className="rounded-2xl border bg-card p-5 shadow-xs">
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 className="flex items-center gap-2 text-base font-bold md:text-lg">
                  <FontAwesomeIcon icon={faLayerGroup} className="text-primary" />
                  {L("Most Frequent Topics", "সবচেয়ে বেশি আসা টপিকসমূহ")}
                </h2>
                <p className="text-xs text-muted-foreground">
                  {L("Prioritize your study by focusing on topics that repeat across BCS exams.", "যে টপিকগুলো বারবার পরীক্ষায় আসে সেগুলো দিয়ে প্রস্তুতি শুরু করুন।")}
                </p>
              </div>
              <div className="relative w-full sm:w-64">
                <FontAwesomeIcon icon={faMagnifyingGlass} className="absolute top-1/2 left-3 -translate-y-1/2 text-xs text-muted-foreground" />
                <Input
                  value={search}
                  onChange={(e) => setSearch(e.target.value)}
                  placeholder={L("Filter topic…", "টপিক খুঁজুন…")}
                  className="h-9 pl-8 text-sm"
                />
              </div>
            </div>

            {/* Subject filter pills */}
            <div className="mt-4 flex flex-wrap gap-1.5">
              <button
                type="button"
                onClick={() => setSelectedSubject("all")}
                className={cn(
                  "rounded-full border px-3 py-1 text-xs font-semibold transition-colors",
                  selectedSubject === "all" ? "border-primary bg-primary text-primary-foreground" : "text-muted-foreground hover:border-primary/40"
                )}
              >
                {L("All Subjects", "সকল বিষয়")}
              </button>
              {subjects.map((s) => (
                <button
                  key={s.slug}
                  type="button"
                  onClick={() => setSelectedSubject(s.slug)}
                  className={cn(
                    "rounded-full border px-3 py-1 text-xs font-semibold transition-colors",
                    selectedSubject === s.slug ? "border-primary bg-primary text-primary-foreground" : "text-muted-foreground hover:border-primary/40"
                  )}
                >
                  {L(s.name, s.name_bn)}
                </button>
              ))}
            </div>

            <div className="mt-4 overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead>
                  <tr className="border-b text-xs text-muted-foreground">
                    <th className="py-2 pr-4">{L("Topic", "টপিক")}</th>
                    <th className="py-2 pr-4">{L("Subject", "বিষয়")}</th>
                    <th className="py-2 pr-4">{L("Questions", "প্রশ্ন")}</th>
                    <th className="py-2 pr-4">{L("BCS Papers", "কতটি বিসিএস")}</th>
                    <th className="py-2 pr-4">{L("Recent 12 BCS Trend", "সাম্প্রতিক ১২ বিসিএস প্রবণতা")}</th>
                    <th className="py-2 text-right">{L("Action", "অনুশীলন")}</th>
                  </tr>
                </thead>
                <tbody>
                  {filteredTopics.slice(0, 40).map((t, idx) => (
                    <tr key={`${t.subject_slug}-${t.topic}`} className="border-b last:border-none">
                      <td className="py-2.5 pr-4 font-semibold">
                        <span className="mr-2 text-xs text-muted-foreground">{idx + 1}.</span>
                        {t.topic}
                      </td>
                      <td className="py-2.5 pr-4">
                        <Pill tone="muted">{L(t.subject_name, t.subject_bn)}</Pill>
                      </td>
                      <td className="py-2.5 pr-4 font-bold text-primary">{num(t.total)}</td>
                      <td className="py-2.5 pr-4 text-muted-foreground">{num(t.papers_count)} {L("papers", "বার")}</td>
                      <td className="py-2.5 pr-4">
                        <div className="flex items-center gap-1">
                          {recentPapers.map((p) => {
                            const c = t.by_paper?.[p.number] || 0
                            return (
                              <span
                                key={p.number}
                                title={`${p.name}: ${c}`}
                                className={cn("grid size-5 place-items-center rounded text-[10px]", topicCellClass(c))}
                              >
                                {c > 0 ? c : ""}
                              </span>
                            )
                          })}
                        </div>
                      </td>
                      <td className="py-2.5 text-right">
                        <Button asChild size="sm" variant="outline">
                          <Link to="/app/practice">{L("Practice", "অনুশীলন")}</Link>
                        </Button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </>
      )}
    </div>
  )
}
