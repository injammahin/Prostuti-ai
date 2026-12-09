import { useEffect, useMemo, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faFire, faMagnifyingGlass, faArrowRight, faLayerGroup, faChartBar, faFileLines, faListCheck, faBookOpen, faChevronRight, faShareNodes } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Crumbs, PageHeader } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { useApi } from "@/lib/use-api"
import { pastPapersApi } from "@/lib/api"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"
import { useSearchLog } from "@/lib/use-search-log"

/** One blue scale (the site's primary colour) for every heat level. */
function heatClass(count) {
  if (!count) return "bg-muted/50 text-muted-foreground/40"
  if (count <= 4) return "bg-primary/10 text-primary"
  if (count <= 12) return "bg-primary/30 text-primary"
  if (count <= 24) return "bg-primary/65 text-white"
  return "bg-primary text-white"
}

function trendClass(count) {
  if (!count) return "bg-muted"
  if (count === 1) return "bg-primary/30"
  if (count === 2) return "bg-primary/60"
  return "bg-primary"
}

const LEGEND = [
  ["0", "bg-muted/50 ring-1 ring-border"],
  ["1–4", "bg-primary/10"],
  ["5–12", "bg-primary/30"],
  ["13–24", "bg-primary/65"],
  ["25+", "bg-primary"],
]

const PAGE = 20

export default function TopicMap({ publicView = false }) {
  const { L, num, mainExam } = useApp()
  const targetExam = publicView ? "bcs-general" : (mainExam || "bcs-general")
  const { data, loading } = useApi(() => pastPapersApi.topicFrequency(targetExam), [targetExam], {
    key: `topic-frequency-${targetExam}`,
  })

  useSeo(
    publicView
      ? {
          title: "BCS Topic Frequency Map (10th – 50th BCS Analysis) | বিসিএস টপিক ম্যাপ — bd3schools",
          description:
            "Interactive heatmap & data analysis of 5,300+ real BCS preliminary questions (10th to 50th BCS) by subject, year, and high-yield topics.",
          keywords:
            "bcs topic frequency map, bcs question analysis 10th to 50th, bcs subject wise marks distribution, বিসিএস প্রশ্ন বিশ্লেষণ, bd3schools",
        }
      : undefined
  )
  const [selectedSubject, setSelectedSubject] = useState("all")
  const [search, setSearch] = useState("")
  const [order, setOrder] = useState("newest")

  useEffect(() => {
    setSelectedSubject("all")
    setShown(PAGE)
  }, [mainExam])
  const [shown, setShown] = useState(PAGE)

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
  useSearchLog(search, "topics", filteredTopics.length)

  const recentPapers = useMemo(() => {
    const list = data?.papers ?? []
    return [...list].slice(-12).reverse()
  }, [data])

  const pickSubject = (slug) => {
    setSelectedSubject(slug)
    setShown(PAGE)
  }

  const examLabel = data?.exam ? L(data.exam.name, data.exam.name_bn || data.exam.name) : L("BCS", "বিসিএস")

  const kpis = [
    { icon: faListCheck, label: L("Questions analysed", "বিশ্লেষিত প্রশ্ন"), value: num(summary.total_questions), note: L(`From ${examLabel} papers`, `${examLabel} প্রশ্নপত্র থেকে`) },
    { icon: faFileLines, label: L("Papers / sets mapped", "ম্যাপ করা প্রশ্নপত্র"), value: num(summary.total_papers), note: L("Across exam years", "বিগত সালের প্রশ্ন") },
    { icon: faBookOpen, label: L("Distinct topics", "মোট টপিক"), value: num(summary.total_topics), note: L(`${summary.total_subjects ?? 0} subjects`, `${num(summary.total_subjects)}টি বিষয়`) },
  ]

  return (
    <div className={cn("space-y-6", publicView && "mx-auto max-w-6xl px-4 py-8")}>
      {publicView && <Crumbs items={[[L("BCS Topic Map", "বিসিএস টপিক ম্যাপ")]]} />}
      <PageHeader
        title={L(`${examLabel} topic frequency map`, `${examLabel} টপিক ফ্রিকোয়েন্সি ম্যাপ`)}
        subtitle={L(`Which subjects and topics come up most in ${examLabel}, so you study what matters first.`, `${examLabel} পরীক্ষায় কোন বিষয় ও টপিক থেকে সবচেয়ে বেশি প্রশ্ন আসে—গুরুত্বপূর্ণগুলো আগে পড়ুন।`)}
        action={
          <div className="flex items-center gap-2">
            <Button
              type="button"
              variant="outline"
              size="sm"
              className="rounded-full"
              onClick={() => {
                navigator.clipboard?.writeText(`${window.location.origin}/bcs-topic-map`)
                toast.success(L("Share link copied!", "শেয়ার লিংক কপি হয়েছে!"))
              }}
            >
              <FontAwesomeIcon icon={faShareNodes} /> {L("Share", "শেয়ার")}
            </Button>
            <Button asChild size="sm" className="rounded-full">
              <Link to="/app/practice">
                {L("Start practice", "অনুশীলন শুরু করুন")} <FontAwesomeIcon icon={faArrowRight} />
              </Link>
            </Button>
          </div>
        }
      />

      {loading && (
        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
            {[0, 1, 2, 3].map((i) => (
              <div key={i} className="h-24 animate-pulse rounded-2xl border bg-muted/40" />
            ))}
          </div>
          <div className="h-80 animate-pulse rounded-2xl border bg-muted/40" />
        </div>
      )}

      {!loading && data && (
        <>
          {/* Summary */}
          <div className="grid grid-cols-3 gap-2 sm:gap-3 lg:grid-cols-4">
            {kpis.map((k) => (
              <div key={k.label} className="card min-w-0 p-3 sm:p-4">
                <span className="grid size-7 place-items-center rounded-lg bg-primary/10 text-primary">
                  <FontAwesomeIcon icon={k.icon} className="text-[0.7rem]" />
                </span>
                <p className="mt-2 text-xl leading-none font-extrabold tabular-nums sm:text-2xl">{k.value}</p>
                <p className="mt-1 line-clamp-2 text-[0.7rem] leading-tight font-medium text-muted-foreground sm:text-xs">{k.label}</p>
                <p className="mt-0.5 hidden truncate text-xs text-muted-foreground sm:block">{k.note}</p>
              </div>
            ))}
            <div className="hero col-span-3 rounded-2xl p-4 lg:col-span-1">
              <p className="flex items-center gap-1.5 text-xs font-semibold text-white/85">
                <FontAwesomeIcon icon={faFire} className="text-amber-300" />
                {L("Most tested topic", "সবচেয়ে বেশি আসা টপিক")}
              </p>
              <p className="bn mt-2 truncate text-xl leading-tight font-extrabold">{summary.top_topic || "—"}</p>
              <p className="mt-1 truncate text-xs text-white/80">{summary.top_subject}</p>
            </div>
          </div>

          {/* Subject × BCS heatmap */}
          <section className="card overflow-hidden">
            <div className="flex flex-wrap items-start justify-between gap-3 p-4 md:p-5">
              <div className="min-w-0">
                <h2 className="flex items-center gap-2 text-base font-bold md:text-lg">
                  <FontAwesomeIcon icon={faChartBar} className="text-primary" />
                  {L("Subject × BCS heatmap", "বিষয় × বিসিএস হিটম্যাপ")}
                </h2>
                <p className="mt-0.5 text-xs text-muted-foreground">{L("Questions per subject in each BCS. Tap a subject to see its top topics below.", "প্রতি বিসিএসে প্রতিটি বিষয়ের প্রশ্নসংখ্যা। বিষয়ে ট্যাপ করলে নিচে তার গুরুত্বপূর্ণ টপিক দেখাবে।")}</p>
              </div>
              <div className="inline-flex rounded-full bg-muted p-1 text-xs font-semibold">
                {[
                  ["newest", L("Newest first", "নতুন আগে")],
                  ["oldest", L("10th first", "১০ম আগে")],
                ].map(([value, label]) => (
                  <button
                    key={value}
                    type="button"
                    onClick={() => setOrder(value)}
                    className={cn("rounded-full px-3 py-1.5 transition-colors", order === value ? "bg-card text-primary shadow-sm" : "text-muted-foreground")}
                  >
                    {label}
                  </button>
                ))}
              </div>
            </div>

            <div className="overflow-x-auto border-t [scrollbar-width:thin]">
              <table className="border-separate border-spacing-0 text-xs">
                <thead>
                  <tr>
                    <th className="sticky left-0 z-20 w-28 min-w-28 border-r bg-card px-2.5 py-2 text-left font-semibold text-muted-foreground shadow-[6px_0_8px_-6px_rgb(0_0_0/0.15)] md:w-48 md:min-w-48 md:px-3">
                      {L("Subject", "বিষয়")}
                    </th>
                    {papers.map((p) => (
                      <th key={p.key} className="px-0.5 py-2 text-center font-semibold" title={p.name}>
                        <div className="leading-tight whitespace-nowrap">{p.short || p.number}</div>
                        <div className="text-[10px] font-normal text-muted-foreground">{p.year ? `'${String(p.year).slice(2)}` : ""}</div>
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {subjects.map((sub) => {
                    const active = selectedSubject === sub.slug
                    return (
                      <tr key={sub.slug} onClick={() => pickSubject(active ? "all" : sub.slug)} className="group cursor-pointer">
                        <td
                          className={cn(
                            "sticky left-0 z-10 border-t border-r bg-card px-2.5 py-1 shadow-[6px_0_8px_-6px_rgb(0_0_0/0.15)] transition-colors group-hover:bg-muted md:px-3",
                            active && "bg-secondary group-hover:bg-secondary"
                          )}
                        >
                          {/* Phones: name above its total; wider screens: side by side. */}
                          <div className="flex flex-col gap-0.5 md:flex-row md:items-center md:justify-between md:gap-2">
                            <span className={cn("line-clamp-2 text-[11px] leading-tight font-semibold md:text-xs", active && "text-primary")} title={sub.name}>
                              {L(sub.name, sub.name_bn)}
                            </span>
                            <span className="w-fit shrink-0 rounded-md bg-muted px-1.5 py-0.5 text-[10px] font-bold text-muted-foreground tabular-nums">{num(sub.total)}</span>
                          </div>
                        </td>
                        {papers.map((p) => {
                          const c = sub.by_paper?.[p.key] || 0
                          return (
                            <td key={p.key} className={cn("border-t p-0.5", active && "bg-secondary/60")}>
                              <div
                                title={`${sub.name} · ${p.name}${p.year ? ` (${p.year})` : ""}: ${c} ${c === 1 ? "question" : "questions"}`}
                                className={cn("grid h-7 min-w-8 place-items-center rounded-md px-1 text-[10px] font-semibold tabular-nums md:h-8 md:min-w-9 md:text-[11px]", heatClass(c))}
                              >
                                {c > 0 ? c : ""}
                              </div>
                            </td>
                          )
                        })}
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>

            <div className="flex flex-wrap items-center gap-x-3 gap-y-1.5 border-t px-4 py-3 text-[11px] text-muted-foreground md:px-5">
              <span className="font-medium">{L("Questions per paper:", "প্রতি পরীক্ষায় প্রশ্ন:")}</span>
              {LEGEND.map(([label, cls]) => (
                <span key={label} className="inline-flex items-center gap-1.5">
                  <span className={cn("size-3 rounded", cls)} /> {label}
                </span>
              ))}
              <span className="ml-auto hidden text-muted-foreground/80 sm:inline">{L("Scroll sideways for older papers →", "পুরোনো পরীক্ষা দেখতে পাশে স্ক্রল করুন →")}</span>
            </div>
          </section>

          {/* Most frequent topics */}
          <section className="card p-4 md:p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
              <div className="min-w-0">
                <h2 className="flex items-center gap-2 text-base font-bold md:text-lg">
                  <FontAwesomeIcon icon={faLayerGroup} className="text-primary" />
                  {L("Most frequent topics", "সবচেয়ে বেশি আসা টপিক")}
                </h2>
                <p className="mt-0.5 text-xs text-muted-foreground">{L("Study these first: they repeat across BCS exams.", "এগুলো আগে পড়ুন: বারবার বিসিএসে আসে।")}</p>
              </div>
              <div className="relative w-full sm:w-64">
                <FontAwesomeIcon icon={faMagnifyingGlass} className="absolute top-1/2 left-3.5 -translate-y-1/2 text-xs text-muted-foreground" />
                <Input value={search} onChange={(e) => { setSearch(e.target.value); setShown(PAGE) }} placeholder={L("Search a topic…", "টপিক খুঁজুন…")} className="h-10 rounded-full pl-9 text-sm" />
              </div>
            </div>

            {/* Subject filter: one scrollable row on phones */}
            <div className="-mx-4 mt-4 flex gap-1.5 overflow-x-auto px-4 pb-1 [scrollbar-width:none] md:mx-0 md:flex-wrap md:px-0">
              {[{ slug: "all", name: "All subjects", name_bn: "সব বিষয়" }, ...subjects].map((s) => (
                <button
                  key={s.slug}
                  type="button"
                  onClick={() => pickSubject(s.slug)}
                  className={cn(
                    "shrink-0 rounded-full border px-3 py-1.5 text-xs font-semibold whitespace-nowrap transition-colors",
                    selectedSubject === s.slug ? "border-primary bg-primary text-primary-foreground" : "bg-card text-muted-foreground hover:border-primary/40 hover:text-foreground"
                  )}
                >
                  {L(s.name, s.name_bn)}
                </button>
              ))}
            </div>

            <ol className="mt-4 divide-y overflow-hidden rounded-2xl border">
              {filteredTopics.slice(0, shown).map((t, idx) => (
                <li key={`${t.subject_slug}-${t.topic}`} className="flex items-center gap-3 px-3 py-3 md:px-4">
                  <span className={cn("grid size-8 shrink-0 place-items-center rounded-lg text-xs font-bold tabular-nums", idx < 3 ? "bg-amber-400/20 text-amber-700 dark:text-amber-300" : "bg-muted text-muted-foreground")}>
                    {idx + 1}
                  </span>
                  <div className="min-w-0 flex-1">
                    <p className="bn truncate font-semibold">{t.topic}</p>
                    <p className="mt-0.5 truncate text-xs text-muted-foreground">{L(t.subject_name, t.subject_bn)}</p>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                      <b className="text-primary">{num(t.total)}</b> {L("questions", "প্রশ্ন")} · {L(`${t.papers_count} papers`, `${num(t.papers_count)}টি পরীক্ষায়`)}
                    </p>
                  </div>
                  <div className="hidden items-end gap-0.5 lg:flex" title={L("Recent papers", "সাম্প্রতিক পরীক্ষা")}>
                    {recentPapers.map((p) => {
                      const c = t.by_paper?.[p.key] || 0
                      return <span key={p.key} title={`${p.name}: ${c}`} className={cn("w-2 rounded-sm", trendClass(c))} style={{ height: `${c ? Math.min(28, 8 + c * 6) : 6}px` }} />
                    })}
                  </div>
                  <Link to="/app/practice" className="grid size-9 shrink-0 place-items-center rounded-full border text-muted-foreground transition-colors hover:border-primary hover:text-primary md:h-9 md:w-auto md:gap-1.5 md:px-3.5 md:text-xs md:font-semibold" aria-label={L("Practise this topic", "এই টপিক অনুশীলন")}>
                    <span className="hidden md:inline">{L("Practice", "অনুশীলন")}</span>
                    <FontAwesomeIcon icon={faChevronRight} className="text-[0.65rem]" />
                  </Link>
                </li>
              ))}
              {filteredTopics.length === 0 && <li className="px-4 py-10 text-center text-sm text-muted-foreground">{L("No topic matches your search.", "এই নামে কোনো টপিক পাওয়া যায়নি।")}</li>}
            </ol>

            {filteredTopics.length > shown && (
              <div className="mt-4 text-center">
                <Button variant="outline" className="rounded-full" onClick={() => setShown((n) => n + PAGE)}>
                  {L(`Show more (${filteredTopics.length - shown} left)`, `আরও দেখুন (${num(filteredTopics.length - shown)}টি বাকি)`)}
                </Button>
              </div>
            )}
          </section>
        </>
      )}
    </div>
  )
}
