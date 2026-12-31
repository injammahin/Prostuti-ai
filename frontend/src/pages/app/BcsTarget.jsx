import { useState } from "react"
import { Link, Navigate, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faBookOpen, faBullseye, faCheck, faCircleInfo, faCrown, faLightbulb, faListCheck } from "@fortawesome/free-solid-svg-icons"
import { Bar, HeroCard, PageHeader, Ring } from "@/components/shared"
import { SubjectTile } from "@/components/SubjectIcon"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { TARGET_SUBJECTS, TARGET_TOPIC_COUNT, doneIn, isNewTopic, needsAccount, newTopics, readTargetDone, saveTargetDone } from "@/lib/bcs-target"
import { IMPORTANCE_LABEL, importanceOf } from "@/lib/bcs-target-forecast"
import { hasNotes, targetAccent } from "@/lib/bcs-target-topic"
import { cn } from "@/lib/utils"
import { useSeo } from "@/lib/seo"
import { useProPrice } from "@/lib/pro-price"
import ExamCountdown from "@/components/ExamCountdown"
import LiveExamPromo from "@/components/LiveExamPromo"
import StudyPlanCard from "@/components/StudyPlanCard"
import { WeakTopicHubCard } from "@/components/WeakTopicReport"

const GRID = "grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 xl:grid-cols-4"
const CARD =
  "group relative isolate flex h-full w-full flex-col overflow-hidden rounded-2xl border bg-card p-3.5 text-left shadow-[0_1px_2px_rgb(15_40_80/0.04)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_18px_38px_-16px_rgb(15_40_80/0.32)] focus-visible:ring-[3px] focus-visible:ring-primary/30 focus-visible:outline-none md:p-5"

/** Star colours by importance. */
const STAR_TONE = {
  3: "bg-gradient-to-r from-indigo-500 to-violet-500 text-white",
  2: "bg-indigo-500/15 text-indigo-700 dark:text-indigo-300",
  1: "bg-muted text-muted-foreground",
}

const ACTION =
  "inline-flex h-9 items-center justify-center gap-1.5 rounded-full px-1 text-xs font-semibold transition-colors focus-visible:ring-[3px] focus-visible:ring-primary/30 focus-visible:outline-none md:h-10 md:text-sm"

/** "52nd BCS Target": the ten syllabus subjects, and the topics of one subject after it is opened. */
export default function BcsTarget() {
  const { L } = useApp()
  const { subject: slug } = useParams()
  const [done, setDone] = useState(readTargetDone)
  const subject = TARGET_SUBJECTS.find((s) => s.slug === slug)

  useSeo({
    title: L("52nd Special BCS Target — bd3schools", "৫২তম বিশেষ বিসিএস টার্গেট — bd3schools"),
    description: "৫২তম বিসিএস প্রিলিমিনারি সিলেবাসের ১০টি বিষয় ও সব টপিক, আগের পরীক্ষার গড় নম্বরসহ।",
  })

  const toggle = (key) => {
    const next = { ...done }
    if (next[key]) delete next[key]
    else next[key] = 1
    setDone(next)
    saveTargetDone(next)
  }

  if (slug && !subject) return <Navigate to="/app/bcs-target" replace />
  return subject ? <Topics key={slug} subject={subject} done={done} toggle={toggle} /> : <Subjects done={done} />
}

function Subjects({ done }) {
  const { L, num } = useApp()
  const finished = TARGET_SUBJECTS.reduce((n, s) => n + doneIn(s, done), 0)

  return (
    <div className="space-y-5 md:space-y-6">
      <HeroCard className="relative overflow-hidden">
        <FontAwesomeIcon icon={faBullseye} className="pointer-events-none absolute -bottom-8 right-28 hidden text-[10rem] text-white/8 md:block" />
        <div className="relative flex items-center justify-between gap-4">
          <div className="min-w-0">
            <span className="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-semibold">
              <span className="size-1.5 rounded-full bg-glow" />
              {L("New 52nd BCS syllabus", "৫২তম বিসিএসের নতুন সিলেবাস")}
            </span>
            <h1 className="mt-2 text-xl leading-tight font-bold md:text-3xl">{L("52nd Special BCS Target", "৫২তম বিশেষ বিসিএস টার্গেট")}</h1>
            <p className="mt-1 text-sm text-white/85">
              {L(`${TARGET_SUBJECTS.length} subjects · ${TARGET_TOPIC_COUNT} topics · 200 marks`, `${num(TARGET_SUBJECTS.length)}টি বিষয় · ${num(TARGET_TOPIC_COUNT)}টি টপিক · ${num(200)} নম্বর`)}
            </p>
            <p className="mt-3 text-sm font-semibold">{L(`${finished} of ${TARGET_TOPIC_COUNT} topics done`, `${num(TARGET_TOPIC_COUNT)}টির মধ্যে ${num(finished)}টি টপিক শেষ`)}</p>
          </div>
          <Ring
            value={(finished / TARGET_TOPIC_COUNT) * 100}
            size={84}
            stroke={8}
            color="stroke-white"
            track="stroke-white/20"
            label={<span className="text-base font-bold">{num(Math.round((finished / TARGET_TOPIC_COUNT) * 100))}%</span>}
          />
        </div>
      </HeroCard>
      <ExamCountdown />
      <LiveExamPromo source="bcs-target" variant="compact" />
      <StudyPlanCard />
      <WeakTopicHubCard />
      <NewTopicsCard />
      {/* The ministry asked for a one-time special BCS (Administration and Police) in December 2026. */}
      <Link to="/blog/52nd-special-bcs-police-admin-update" className="card block border-primary/30 bg-primary/5 p-4 text-sm hover:bg-primary/10">
        <p className="font-bold">{L("52nd Special BCS: 700 Administration and Police posts", "৫২তম বিশেষ বিসিএস: প্রশাসন ও পুলিশে ৭০০ পদ")}</p>
        <p className="mt-1 text-muted-foreground">
          {L(
            "Proposed pattern: 150-mark MCQ in Bangla, English, Bangladesh affairs, international affairs and mathematical reasoning (30 each), then a 50-mark intelligence test and a 100-mark viva. Focus on those five subjects here. The circular is final.",
            "প্রস্তাবিত কাঠামো: ১৫০ নম্বরের এমসিকিউ: বাংলা, ইংরেজি, বাংলাদেশ বিষয়াবলি, আন্তর্জাতিক বিষয়াবলি ও গাণিতিক যুক্তি (প্রতিটি ৩০), এরপর ৫০ নম্বরের বুদ্ধিমত্তা পরীক্ষা ও ১০০ নম্বরের ভাইভা। এখানে ওই পাঁচটি বিষয়ে জোর দিন। চূড়ান্ত হবে বিজ্ঞপ্তি অনুযায়ী।",
          )}
        </p>
        <p className="mt-2 font-semibold text-primary">{L("Read what is confirmed →", "কী নিশ্চিত, বিস্তারিত পড়ুন →")}</p>
      </Link>

      <section>
        <h2 className="mb-3 text-[1.05rem] font-bold">{L("Choose a subject", "বিষয় বেছে নিন")}</h2>
        <div className={cn("stagger", GRID)}>
          {TARGET_SUBJECTS.map((s) => {
            const accent = targetAccent(s.slug)
            const count = doneIn(s, done)
            return (
              <Link key={s.slug} to={`/app/bcs-target/${s.slug}`} className={cn(CARD, "hover:border-transparent")}>
                <span aria-hidden className={cn("pointer-events-none absolute -top-10 -right-10 -z-10 size-36 rounded-full blur-2xl transition-transform duration-500 group-hover:scale-125", accent.glow)} />
                <div className="flex items-start justify-between gap-2">
                  <SubjectTile slug={s.slug} className={cn(accent.tile, "transition-transform duration-300 group-hover:scale-105")} />
                  <span className={cn("rounded-full px-2.5 py-1 text-xs font-bold", accent.tile)}>{L(`${s.marks} marks`, `${num(s.marks)} নম্বর`)}</span>
                </div>
                <h3 className="mt-3 text-[0.92rem] leading-snug font-bold md:text-base">
                  {s.isNew && <span className="mr-1.5 inline-block rounded-full bg-rose-500 px-2 py-0.5 align-middle text-[0.65rem] font-bold text-white">{L("NEW", "নতুন")}</span>}
                  {L(s.name, s.nameBn)}
                </h3>
                <div className="mt-auto pt-4">
                  <div className="mb-1.5 flex items-center justify-between gap-2 text-xs text-muted-foreground">
                    <span>{L(`${count}/${s.topics.length} topics`, `${num(count)}/${num(s.topics.length)} টপিক`)}</span>
                    <FontAwesomeIcon icon={faArrowRight} className={cn("transition-transform group-hover:translate-x-1", accent.text)} />
                  </div>
                  <Bar value={(count / s.topics.length) * 100} tone={accent.bar} className="h-1.5" />
                </div>
              </Link>
            )
          })}
        </div>
      </section>
    </div>
  )
}

/** "Pro-তে নতুন": topics added in the last two weeks, so students see the course growing. Hidden when nothing is new. */
function NewTopicsCard() {
  const { L, num, isPro } = useApp()
  const [items] = useState(() => newTopics())
  if (!items.length) return null
  const shown = items.slice(0, 6)
  return (
    <section className="card relative isolate overflow-hidden p-4 md:p-5">
      <span aria-hidden className="pointer-events-none absolute -top-14 -right-10 -z-10 size-44 rounded-full bg-rose-200/50 blur-3xl dark:bg-rose-500/10" />
      <div className="flex items-center justify-between gap-2">
        <h2 className="text-[1.02rem] font-bold">
          <span className="mr-1.5 inline-block rounded-full bg-rose-500 px-2 py-0.5 align-middle text-[0.65rem] font-bold text-white">{L("NEW", "নতুন")}</span>
          {L("Just added to Pro", "Pro-তে নতুন যোগ হয়েছে")}
        </h2>
        <span className="text-xs font-semibold text-muted-foreground">{L(`${items.length} topics`, `${num(items.length)}টি টপিক`)}</span>
      </div>
      <div className="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        {shown.map(({ subject, topic, key }) => {
          const locked = !isPro && needsAccount(subject, topic.id)
          return (
            <Link key={key} to={locked ? "/app/pro" : `/app/bcs-target/${key}`} className="flex items-center gap-3 rounded-xl border bg-card/70 p-2.5 transition-colors hover:border-primary/40 hover:bg-primary/5">
              <span className={cn("grid size-9 shrink-0 place-items-center rounded-lg text-sm", targetAccent(subject.slug).tile)}>
                <FontAwesomeIcon icon={topic.icon} />
              </span>
              <span className="min-w-0 flex-1">
                <span className="block truncate text-sm font-semibold">{L(topic.name, topic.nameBn)}</span>
                <span className="block truncate text-xs text-muted-foreground">{L(subject.name, subject.nameBn)}</span>
              </span>
              {locked ? <FontAwesomeIcon icon={faCrown} className="text-indigo-500" /> : <FontAwesomeIcon icon={faArrowRight} className="text-xs text-muted-foreground" />}
            </Link>
          )
        })}
      </div>
    </section>
  )
}

function Topics({ subject, done, toggle }) {
  const { L, num, isPro } = useApp()
  const { price } = useProPrice()
  const accent = targetAccent(subject.slug)
  const count = doneIn(subject, done)

  return (
    <div className="space-y-5 md:space-y-6">
      <PageHeader back="/app/bcs-target" title={L(subject.name, subject.nameBn)} subtitle={L("52nd Special BCS Target", "৫২তম বিশেষ বিসিএস টার্গেট")} className="mb-4 md:mb-5" />

      <div className="card relative isolate overflow-hidden p-4 md:p-6">
        <span aria-hidden className={cn("pointer-events-none absolute -top-16 -right-10 -z-10 size-56 rounded-full blur-3xl", accent.glow)} />
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
          <div className="flex min-w-0 flex-1 items-center gap-4">
            <SubjectTile slug={subject.slug} size="lg" className={accent.tile} />
            <div className="min-w-0">
              <p className={cn("text-lg font-bold md:text-xl", accent.text)}>{L(`${subject.marks} marks`, `${num(subject.marks)} নম্বর`)}</p>
              <p className="text-sm text-muted-foreground">{L(...subject.syllabus)}</p>
            </div>
          </div>
          {!subject.noSubjectExam && (
          <div className="grid gap-2 sm:flex sm:flex-col lg:flex-row">
            <Button asChild className="h-11 rounded-full px-5 font-semibold">
              <Link to={`/app/practice/session?mode=drill&subject=${subject.slug}&exam=bcs-general`}>
                <FontAwesomeIcon icon={faListCheck} /> {L("Practise this subject", "এই বিষয় অনুশীলন করুন")}
              </Link>
            </Button>
            <Button asChild className="h-11 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-5 font-semibold text-white shadow-md shadow-indigo-500/25 hover:from-indigo-600 hover:to-violet-600">
              <Link to={`/app/bcs-target/${subject.slug}/exam`}>
                <FontAwesomeIcon icon={faCrown} /> {L("Full subject exam", "পূর্ণ বিষয় পরীক্ষা")}
              </Link>
            </Button>
          </div>
          )}
        </div>
        <div className="mt-4">
          <p className="mb-1.5 text-xs font-semibold text-muted-foreground">
            {L(`${count} of ${subject.topics.length} topics done`, `${num(subject.topics.length)}টির মধ্যে ${num(count)}টি টপিক শেষ`)}
          </p>
          <Bar value={(count / subject.topics.length) * 100} tone={accent.bar} />
        </div>
        <p className="mt-4 flex items-start gap-2 text-sm">
          <FontAwesomeIcon icon={faLightbulb} className="mt-1 text-amber-500" />
          <span>{L(...subject.tip)}</span>
        </p>
      </div>

      {isPro ? (
        <p className="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-3 py-1 text-xs font-bold text-white">
          <FontAwesomeIcon icon={faCrown} /> {L("Pro active", "Pro সক্রিয়")}
        </p>
      ) : (
        <Link to="/app/pro" className="flex items-center gap-3 rounded-2xl border border-indigo-400/60 bg-gradient-to-r from-indigo-100 via-yellow-50 to-violet-100 px-4 py-3 text-sm hover:from-indigo-200 dark:from-indigo-500/15 dark:via-yellow-500/5 dark:to-violet-500/15">
          <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-400 to-violet-500 text-white">
            <FontAwesomeIcon icon={faCrown} />
          </span>
          <span className="min-w-0 flex-1">
            <span className="block font-bold text-indigo-800 dark:text-indigo-200">{L(`Pro: every topic + subject exams — ৳${price} once, until the 52nd BCS ends`, `Pro: সব টপিক + বিষয়ভিত্তিক পরীক্ষা — একবারই ৳${num(price)}, পরীক্ষা শেষ পর্যন্ত`)}</span>
            <span className="block text-xs text-muted-foreground">{L(`The first topic of every subject is free for everyone.`, `প্রতিটি বিষয়ের প্রথম টপিক সবার জন্য ফ্রি।`)}</span>
          </span>
          <FontAwesomeIcon icon={faArrowRight} className="text-indigo-700 dark:text-indigo-300" />
        </Link>
      )}

      <div className={cn("stagger", GRID)}>
        {subject.topics.map((topic) => {
          const key = `${subject.slug}/${topic.id}`
          const isDone = Boolean(done[key])
          const locked = !isPro && hasNotes(subject.slug, topic.id) && needsAccount(subject, topic.id)
          const { stars, expected } = importanceOf(key)
          return (
            <div key={topic.id} className={cn(CARD, "p-3", isDone && "border-emerald-500/50")}>
              <span aria-hidden className={cn("pointer-events-none absolute -top-12 -right-12 -z-10 size-32 rounded-full blur-2xl transition-transform duration-500 group-hover:scale-125", isDone ? "bg-emerald-200/60" : accent.glow)} />
              <div className="flex items-start justify-between gap-2">
                <span className={cn("grid size-11 shrink-0 place-items-center rounded-xl text-lg transition-transform duration-300 group-hover:scale-105 md:size-12", accent.tile)}>
                  <FontAwesomeIcon icon={topic.icon} />
                </span>
                {locked ? (
                  <span className="inline-flex h-7 items-center gap-1 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-2.5 text-[0.7rem] font-bold text-white">
                    <FontAwesomeIcon icon={faCrown} /> Pro
                  </span>
                ) : (
                  <button
                    type="button"
                    aria-pressed={isDone}
                    onClick={() => toggle(key)}
                    className={cn(
                      "inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-full border px-2 text-[0.7rem] font-semibold whitespace-nowrap transition-colors md:gap-1.5 md:px-2.5 md:text-xs",
                      isDone ? "border-emerald-600 bg-emerald-600 text-white" : "bg-card/80 text-muted-foreground hover:border-emerald-500 hover:text-emerald-700"
                    )}
                  >
                    <FontAwesomeIcon icon={faCheck} className="text-[0.65rem]" /> {isDone ? L("Done", "শেষ") : L("Mark done", "শেষ করেছি")}
                  </button>
                )}
              </div>
              <h3 className="mt-3 text-[0.88rem] leading-snug font-semibold [overflow-wrap:anywhere] md:text-[0.95rem]">
                {isNewTopic(key) && <span className="mr-1.5 inline-block rounded-full bg-rose-500 px-2 py-0.5 align-middle text-[0.62rem] font-bold text-white">{L("NEW", "নতুন")}</span>}
                {L(topic.name, topic.nameBn)}
              </h3>
              {topic.marks && <p className={cn("mt-1 text-xs font-bold", accent.text)}>{L(`~${topic.marks} marks`, `গড়ে ${num(topic.marks)} নম্বর`)}</p>}
              <div className="mt-2 flex flex-wrap items-center gap-1.5">
                <span className={cn("rounded-full px-2 py-0.5 text-[0.68rem] font-bold whitespace-nowrap", STAR_TONE[stars])}>
                  {"★".repeat(stars)} {L(...IMPORTANCE_LABEL[stars])}
                </span>
              </div>
              {expected !== undefined && (
                <p className="mt-1 text-[0.7rem] leading-snug text-muted-foreground">{L(`~${expected} questions likely in the 52nd`, `৫২তম-এ আনুমানিক ~${num(expected)}টি প্রশ্ন`)}</p>
              )}
              <div className="mt-auto pt-3.5">
                {locked ? (
                  <Link to="/app/pro" className={cn(ACTION, "w-full bg-gradient-to-r from-indigo-500 to-violet-500 text-white hover:from-indigo-600 hover:to-violet-600 after:absolute after:inset-0")}>
                    <FontAwesomeIcon icon={faCrown} className="text-[0.7rem]" /> {L("Open with Pro", "Pro দিয়ে খুলুন")}
                  </Link>
                ) : hasNotes(subject.slug, topic.id) ? (
                  <div className="grid grid-cols-2 gap-1.5 md:gap-2">
                    <Link to={`/app/bcs-target/${key}`} className={cn(ACTION, "bg-primary text-primary-foreground hover:bg-primary/90")}>
                      <span className="hidden text-xs sm:inline"><FontAwesomeIcon icon={faBookOpen} /></span> {L("Read", "পড়ুন")}
                    </Link>
                    <Link to={`/app/bcs-target/${key}/practice`} className={cn(ACTION, "border border-primary/40 text-primary hover:bg-primary/8")}>
                      <span className="hidden text-xs sm:inline"><FontAwesomeIcon icon={faListCheck} /></span> {L("Practise", "প্র্যাকটিস")}
                    </Link>
                  </div>
                ) : (
                  <p className="text-xs text-muted-foreground">{L("Notes are being added", "নোট যোগ করা হচ্ছে")}</p>
                )}
              </div>
            </div>
          )
        })}
      </div>

      <p className="flex items-start gap-2 text-xs text-muted-foreground">
        <FontAwesomeIcon icon={faCircleInfo} className="mt-0.5" />
        <span>
          {subject.topics.some((t) => t.marks) &&
            L("Topic marks are averages from the 35th to 50th BCS papers, not a promise for the 52nd. ", "টপিকের নম্বর ৩৫তম–৫০তম বিসিএসের প্রশ্নের গড়, ৫২তমতে একই আসবে এমন নিশ্চয়তা নেই। ")}
          {L("Stars and question counts are estimates from our analysis of previous papers. ", "তারকা ও প্রশ্নসংখ্যা বিগত প্রশ্নের বিশ্লেষণ থেকে আনুমানিক হিসাব। ")}
          {L("If the 52nd BCS circular changes the marks, that is final.", "৫২তম বিসিএসের বিজ্ঞপ্তিতে মানবণ্টন বদলালে সেটিই চূড়ান্ত।")}
        </span>
      </p>
    </div>
  )
}
