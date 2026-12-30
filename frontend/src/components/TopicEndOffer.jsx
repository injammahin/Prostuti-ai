import { useEffect } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faCircleCheck, faCrown, faLock } from "@fortawesome/free-solid-svg-icons"
import ExamCountdown from "@/components/ExamCountdown"
import ProTrust from "@/components/ProTrust"
import LaunchNote from "@/components/LaunchNote"
import { useApp } from "@/lib/app-context"
import { TARGET_SUBJECTS, TARGET_TOPIC_COUNT } from "@/lib/bcs-target"
import { proPeriod, useProPrice } from "@/lib/pro-price"
import { trackPro } from "@/lib/pro-track"

/**
 * At the end of a free topic, when the student has just seen the quality: what the rest of the subject holds and
 * the one-time price. Hidden for Pro students.
 */
export default function TopicEndOffer({ subject, topic }) {
  const { L, num, isPro } = useApp()
  const plan = useProPrice()
  const [periodEn, periodBn] = proPeriod(plan, num)
  const rest = subject.topics.filter((t) => t.id !== topic.id)

  useEffect(() => {
    if (!isPro) trackPro("topic_end_view", { topic: `${subject.slug}/${topic.id}` }, { once: true })
  }, [isPro, subject.slug, topic.id])

  if (isPro) return null

  return (
    <section className="no-print card relative isolate overflow-hidden border-indigo-500/30 p-4 md:p-6">
      <span aria-hidden className="pointer-events-none absolute -top-20 -right-16 -z-10 size-64 rounded-full bg-violet-500/15 blur-3xl" />
      <p className="bn flex items-center gap-2 text-sm font-semibold text-emerald-700 dark:text-emerald-300">
        <FontAwesomeIcon icon={faCircleCheck} /> {L("You just read this topic free.", "এই টপিকটি আপনি ফ্রি পড়লেন।")}
      </p>
      <h2 className="bn mt-2 text-lg font-extrabold md:text-xl">
        {L(`${rest.length} more ${subject.name} topics are ready, the same way`, `${subject.nameBn}-এর আরও ${num(rest.length)}টি টপিক একইভাবে তৈরি`)}
      </h2>
      <ul className="mt-3 grid gap-1.5 sm:grid-cols-2">
        {rest.slice(0, 4).map((t) => (
          <li key={t.id} className="bn flex items-center gap-2 rounded-xl bg-muted/60 px-3 py-2 text-sm">
            <FontAwesomeIcon icon={faLock} className="text-xs text-indigo-500" />
            <span className="min-w-0 truncate">{L(t.name, t.nameBn)}</span>
          </li>
        ))}
      </ul>
      <p className="bn mt-3 text-sm text-muted-foreground">
        {L(
          `All ${TARGET_TOPIC_COUNT} topics of the ${TARGET_SUBJECTS.length} subjects (with the intelligence test), subject exams with timer and negative marking, and 10 Pro model tests.`,
          `বুদ্ধিমত্তা পরীক্ষাসহ ${num(TARGET_SUBJECTS.length)} বিষয়ের সব ${num(TARGET_TOPIC_COUNT)}টি টপিক, টাইমার ও নেগেটিভ মার্কিংসহ বিষয়ভিত্তিক পরীক্ষা, আর ১০টি Pro মডেল টেস্ট।`,
        )}
      </p>
      <ExamCountdown className="mt-4" />
      <div className="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p className="text-2xl font-extrabold text-indigo-700 dark:text-indigo-300">
            ৳{num(plan.price)} <span className="bn text-sm font-semibold text-muted-foreground">{L(periodEn, periodBn)}</span>
          </p>
          <LaunchNote plan={plan} />
          <ProTrust className="mt-1" />
        </div>
        <Link
          to="/app/pro"
          onClick={() => trackPro("topic_end_click", { topic: `${subject.slug}/${topic.id}` })}
          className="inline-flex h-12 items-center justify-center gap-2 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 px-6 font-bold text-white shadow-lg shadow-indigo-500/30 hover:from-indigo-600 hover:to-violet-600"
        >
          <FontAwesomeIcon icon={faCrown} /> {L("Open every topic", "সব টপিক খুলুন")} <FontAwesomeIcon icon={faArrowRight} />
        </Link>
      </div>
    </section>
  )
}
