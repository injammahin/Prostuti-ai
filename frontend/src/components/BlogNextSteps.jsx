import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBolt, faBookOpen, faClipboardCheck, faUserPlus } from "@fortawesome/free-solid-svg-icons"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"

// Where a reader of an article goes next, read from its category, tags and title. First match wins.
// Admission links use institution codes (/admission/:code), not article slugs.
const ADMISSION = [
  [/\bdu\b|ঢাবি|ঢাকা বিশ্ববিদ্যালয়|dhaka university/i, "/admission/du"],
  [/\bgst\b|গুচ্ছ/i, "/admission/gst"],
  [/\bbuet\b|বুয়েট/i, "/admission/buet"],
  [/\bru\b|রাবি|রাজশাহী বিশ্ববিদ্যালয়/i, "/admission/ru"],
  [/admission|ভর্তি|বিশ্ববিদ্যালয়|ইউনিট/i, "/admission"],
]

const HUBS = {
  bcs: ["/bcs", "BCS questions & solutions", "বিসিএস প্রশ্ন ও সমাধান"],
  bank: ["/bank-jobs", "Bank job questions", "ব্যাংক জবের প্রশ্ন"],
  ntrca: ["/ntrca", "NTRCA questions", "শিক্ষক নিবন্ধনের প্রশ্ন"],
  primary: ["/primary-teacher", "Primary teacher questions", "প্রাথমিক শিক্ষকের প্রশ্ন"],
  "current-affairs": ["/current-affairs", "Current affairs", "সাম্প্রতিক বিষয়াবলি"],
}

/** The practice page that fits the article best. */
export function blogPracticeLink(post) {
  const text = [post.title, post.slug, ...(post.tags || [])].join(" ")
  const admission = ADMISSION.find(([pattern]) => pattern.test(text))
  if (admission) return [admission[1], "Admission questions & solutions", "ভর্তি পরীক্ষার প্রশ্ন ও সমাধান"]
  const tagged = Object.keys(HUBS).find((key) => new RegExp(`\\b${key}\\b`, "i").test(text))
  return HUBS[post.category] || HUBS[tagged] || HUBS.bcs
}

/** "What next" after (and inside) an article: today's quiz, a model test, matching questions, sign-up. */
export default function BlogNextSteps({ post, end = false, className }) {
  const { L, user, isGuest } = useApp()
  const [path, en, bn] = blogPracticeLink(post)
  const links = [
    ["/daily", faBolt, L("Today's free quiz", "আজকের ফ্রি কুইজ"), L("10 questions · 5 min", "১০টি প্রশ্ন · ৫ মিনিট")],
    [path, faBookOpen, L(en, bn), L("With answers & explanations", "উত্তর ও ব্যাখ্যাসহ")],
    ["/model-tests", faClipboardCheck, L("Free model test", "ফ্রি মডেল টেস্ট"), L("Exam-style, instant result", "পরীক্ষার মতো, সাথে সাথে ফল")],
  ]

  return (
    <section className={cn("no-print rounded-2xl border bg-card p-4 sm:p-5", className)} aria-label={L("Next steps", "পরবর্তী ধাপ")}>
      <p className="bn text-base font-bold">{end ? L("Done reading? Test yourself now", "পড়া শেষ? এখনই নিজেকে যাচাই করুন") : L("Practise while you read", "পড়ার সাথে অনুশীলন করুন")}</p>
      <div className="mt-3 grid gap-2 sm:grid-cols-3">
        {links.map(([to, icon, title, sub]) => (
          <Link key={to} to={to} className="lift flex min-h-14 items-center gap-3 rounded-xl border bg-background p-3 hover:border-primary">
            <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"><FontAwesomeIcon icon={icon} /></span>
            <span className="min-w-0">
              <span className="bn block text-sm font-semibold leading-snug">{title}</span>
              <span className="bn block text-xs text-muted-foreground">{sub}</span>
            </span>
          </Link>
        ))}
      </div>
      {end && (!user || isGuest) && (
        <Link to="/signup" className="mt-3 flex min-h-12 items-center justify-center gap-2 rounded-full bg-primary px-5 font-semibold text-primary-foreground">
          <FontAwesomeIcon icon={faUserPlus} /> {L("Sign up free: save progress & get daily quiz alerts", "ফ্রি সাইন আপ: অগ্রগতি সংরক্ষণ ও দৈনিক কুইজ অ্যালার্ট")}
        </Link>
      )}
    </section>
  )
}
