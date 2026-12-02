import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowRight, faArrowUpRightFromSquare, faBullhorn, faBookOpen, faHourglassHalf, faGraduationCap } from "@fortawesome/free-solid-svg-icons"
import { HeroCard, Panel, SectionTitle, IconBox, NoticeCard, EmptyState, Pill } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { localDigits } from "@/lib/format"
import { groupById, targetById } from "@/lib/admission"
import { admissionNotices } from "@/pages/uni/shared"
import { useNoticesVersion } from "@/lib/notices-store"

function greeting(L) {
  const h = new Date().getHours()
  return h < 12 ? L("Good morning", "শুভ সকাল") : h < 17 ? L("Good afternoon", "শুভ অপরাহ্ন") : L("Good evening", "শুভ সন্ধ্যা")
}

export default function UniHome() {
  useNoticesVersion()
  const { user, L, fmtDate } = useApp()
  const admission = user?.admission ?? {}
  const group = groupById(admission.group)
  const targets = (admission.targets ?? []).map(targetById).filter(Boolean)
  const firstName = (user?.name || "").split(" ")[0]
  const latest = admissionNotices().slice(0, 4)

  return (
    <div className="space-y-6">
      <HeroCard className="pb-6 md:pb-7">
        <p className="text-sm font-medium text-white/70">{fmtDate(new Date(), { weekday: "long", day: "numeric", month: "long" })}</p>
        <h1 className="mt-1 text-[1.6rem] leading-tight md:text-[2.1rem]">
          {greeting(L)}
          {firstName && `, ${firstName}`} 👋
        </h1>
        {group ? (
          <p className="mt-2 max-w-xl text-sm text-white/80 md:text-base">
            {L(
              `${group.name[0]} group${admission.hsc_year ? `, HSC ${admission.hsc_year}` : ""}. In the GST cluster you sit the ${group.gstUnit[0]}.`,
              `${group.name[1]} বিভাগ${admission.hsc_year ? `, এইচএসসি ${localDigits(admission.hsc_year)}` : ""}। গুচ্ছ ভর্তি পরীক্ষায় আপনার ইউনিট: ${group.gstUnit[1]}।`
            )}
          </p>
        ) : (
          <p className="mt-2 max-w-xl text-sm text-white/80 md:text-base">{L("Tell us your HSC group to see your units and subjects.", "আপনার ইউনিট ও বিষয় দেখতে এইচএসসি বিভাগ বেছে নিন।")}</p>
        )}
        {targets.length > 0 && (
          <div className="mt-4 flex flex-wrap gap-2">
            {targets.map((t) => (
              <span key={t.id} className="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">
                {L(...t.short)}
              </span>
            ))}
          </div>
        )}
        <div className="mt-5 flex flex-wrap gap-2.5">
          <Link to="/uni/notices" className="inline-flex h-11 items-center gap-2 rounded-full bg-white px-5 text-sm font-bold text-primary shadow-sm">
            <FontAwesomeIcon icon={faBullhorn} /> {L("Admission notices", "ভর্তি বিজ্ঞপ্তি")}
          </Link>
          <Link to={group ? "/uni/subjects" : "/uni/settings"} className="inline-flex h-11 items-center gap-2 rounded-full bg-white/15 px-5 text-sm font-semibold">
            <FontAwesomeIcon icon={faBookOpen} /> {group ? L("My subjects", "আমার বিষয়") : L("Choose your group", "বিভাগ বেছে নিন")}
          </Link>
        </div>
      </HeroCard>

      <div className="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section>
          <SectionTitle title={L("Latest admission notices", "সর্বশেষ ভর্তি বিজ্ঞপ্তি")} to="/uni/notices" />
          {latest.length ? (
            <div className="space-y-3">
              {latest.map((n) => (
                <NoticeCard key={n.slug} n={n} base="/uni/notices" />
              ))}
            </div>
          ) : (
            <EmptyState
              icon={<FontAwesomeIcon icon={faBullhorn} />}
              title={L("No admission notices yet", "এখনো কোনো ভর্তি বিজ্ঞপ্তি নেই")}
              text={L("Admission circulars, exam dates and results appear here as soon as they are published.", "ভর্তি বিজ্ঞপ্তি, পরীক্ষার তারিখ ও ফলাফল প্রকাশ হলেই এখানে দেখাবে।")}
            />
          )}
        </section>

        <aside className="space-y-6">
          <section>
            <SectionTitle title={L("Your universities", "আপনার লক্ষ্য")} to="/uni/universities" linkLabel={L("Change", "পরিবর্তন")} />
            {targets.length ? (
              <div className="space-y-2">
                {targets.map((t) => (
                  <Panel key={t.id} className="flex items-center gap-3 p-3.5 md:p-3.5">
                    <IconBox tone="primary">
                      <FontAwesomeIcon icon={faGraduationCap} />
                    </IconBox>
                    <span className="min-w-0 flex-1 text-sm font-semibold">{L(...t.name)}</span>
                    {t.url && (
                      <a href={t.url} target="_blank" rel="noopener" className="text-xs font-semibold text-primary" aria-label={L("Official site", "অফিসিয়াল সাইট")}>
                        <FontAwesomeIcon icon={faArrowUpRightFromSquare} />
                      </a>
                    )}
                  </Panel>
                ))}
              </div>
            ) : (
              <Link to="/uni/universities" className="card flex items-center justify-between p-4 text-sm font-semibold text-primary">
                {L("Pick the universities you're aiming for", "লক্ষ্যের বিশ্ববিদ্যালয় বেছে নিন")} <FontAwesomeIcon icon={faArrowRight} />
              </Link>
            )}
          </section>

          <Panel className="border-dashed">
            <div className="flex items-start gap-3">
              <IconBox tone="warning">
                <FontAwesomeIcon icon={faHourglassHalf} />
              </IconBox>
              <div className="min-w-0">
                <p className="font-semibold">
                  {L("Admission question bank & model tests", "ভর্তি প্রশ্নব্যাংক ও মডেল টেস্ট")} <Pill tone="warning">{L("Soon", "শীঘ্রই")}</Pill>
                </p>
                <p className="mt-1 text-sm text-muted-foreground">
                  {L(
                    "Previous admission questions with answers and timed model tests for your units are being prepared.",
                    "আপনার ইউনিটের বিগত ভর্তি প্রশ্ন, উত্তর ও সময় ধরে মডেল টেস্ট তৈরি হচ্ছে।"
                  )}
                </p>
              </div>
            </div>
          </Panel>
        </aside>
      </div>
    </div>
  )
}
