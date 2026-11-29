import { useEffect, useMemo, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faCalculator,
  faCircleCheck,
  faTriangleExclamation,
  faCircleXmark,
  faArrowRight,
  faCalendarDays,
  faBullhorn,
  faGraduationCap,
} from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Crumbs, PageHeader, HeroCard, Pill } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { useApi } from "@/lib/use-api"
import { noticesApi } from "@/lib/api"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"

const DISTRICTS = [
  "Bagerhat", "Bandarban", "Barguna", "Barishal", "Bhola", "Bogura", "Brahmanbaria", "Chandpur",
  "Chapainawabganj", "Chattogram", "Chuadanga", "Cox's Bazar", "Cumilla", "Dhaka", "Dinajpur",
  "Faridpur", "Feni", "Gaibandha", "Gazipur", "Gopalganj", "Habiganj", "Jamalpur", "Jashore",
  "Jhalokati", "Jhenaidah", "Joypurhat", "Khagrachhari", "Khulna", "Kishoreganj", "Kurigram",
  "Kushtia", "Lakshmipur", "Lalmonirhat", "Madaripur", "Magura", "Manikganj", "Meherpur",
  "Moulvibazar", "Munshiganj", "Mymensingh", "Naogaon", "Narail", "Narayanganj", "Narsingdi",
  "Natore", "Netrokona", "Nilphamari", "Noakhali", "Pabna", "Panchagarh", "Patuakhali",
  "Pirojpur", "Rajbari", "Rajshahi", "Rangamati", "Rangpur", "Satkhira", "Shariatpur",
  "Sherpur", "Sirajganj", "Sunamganj", "Sylhet", "Tangail", "Thakurgaon",
]

const DEGREES = [
  { id: "medical", en: "MBBS / BDS (Medical)", bn: "এমবিবিএস / বিডিএস (মেডিকেল)", rank: 5 },
  { id: "masters", en: "Master's Degree", bn: "স্নাতকোত্তর (মাস্টার্স)", rank: 5 },
  { id: "honours", en: "Bachelor's / Honours (4 years)", bn: "স্নাতক (সম্মান) ৪ বছর", rank: 4 },
  { id: "degree_pass", en: "Degree (Pass Course)", bn: "ডিগ্রি (পাস কোর্স)", rank: 3 },
  { id: "diploma", en: "Diploma / Technical", bn: "ডিপ্লোমা / কারিগরি", rank: 2 },
  { id: "hsc", en: "HSC or equivalent", bn: "এইচএসসি বা সমমান", rank: 1 },
  { id: "ssc", en: "SSC or equivalent", bn: "এসএসসি বা সমমান", rank: 0 },
]

const SUBJECTS = [
  { id: "general", en: "Any / General", bn: "যেকোনো / সাধারণ" },
  { id: "medical", en: "Medical / Dental", bn: "মেডিকেল / ডেন্টাল" },
  { id: "engineering", en: "Engineering / CSE / EEE", bn: "প্রকৌশল / সিএসই / ইইই" },
  { id: "science", en: "Science", bn: "বিজ্ঞান" },
  { id: "commerce", en: "Commerce / BBA / Finance", bn: "বাণিজ্য / বিবিএ / ফিন্যান্স" },
  { id: "arts", en: "Arts / Social Science", bn: "মানবিক / সমাজবিজ্ঞান" },
  { id: "law", en: "Law (LLB)", bn: "আইন (এলএলবি)" },
]

const QUOTAS = [
  { id: "general", en: "General (18–32 years)", bn: "সাধারণ (১৮–৩২ বছর)", maxBonus: 0 },
  { id: "ff", en: "Freedom Fighter's Child (18–32+ years)", bn: "মুক্তিযোদ্ধার সন্তান", maxBonus: 0 },
  { id: "dept", en: "Departmental / Govt Employee", bn: "বিভাগীয় প্রার্থী (সর্বোচ্চ ৪০ বছর)", maxBonus: 8 },
]

/** Calendar-accurate age between two YYYY-MM-DD dates (standard BPSC/Teletalk calculation). */
function calcExactAge(dobStr, targetStr) {
  if (!dobStr || !targetStr) return null
  const [y1, m1, d1] = dobStr.split("-").map(Number)
  const [y2, m2, d2] = targetStr.split("-").map(Number)
  if (!y1 || !m1 || !d1 || !y2 || !m2 || !d2) return null

  const dobDate = new Date(y1, m1 - 1, d1)
  const targetDate = new Date(y2, m2 - 1, d2)
  if (Number.isNaN(dobDate.getTime()) || Number.isNaN(targetDate.getTime()) || targetDate < dobDate) {
    return null
  }

  let years = y2 - y1
  let months = m2 - m1
  let days = d2 - d1

  if (days < 0) {
    months -= 1
    const prevMonthDays = new Date(y2, m2 - 1, 0).getDate()
    days += prevMonthDays
  }
  if (months < 0) {
    years -= 1
    months += 12
  }

  const totalDays = Math.floor((targetDate - dobDate) / 86400000)
  return { years, months, days, totalDays, decimal: years + months / 12 + days / 365.25 }
}

/** Parse min/max age from notice.age_limit text (fallback 18..32 per Bangladesh govt rule). */
function parseAgeRange(ageLimitText) {
  const txt = String(ageLimitText || "")
  const nums = (txt.replace(/[০-৯]/g, (d) => "০১২৩৪৫৬৭৮৯".indexOf(d)).match(/\d{2}/g) || []).map(Number)
  let min = 18
  let max = 32
  if (nums.length >= 2) {
    min = Math.min(nums[0], nums[1])
    max = Math.max(nums[0], nums[1])
  } else if (nums.length === 1 && nums[0] >= 25) {
    max = nums[0]
  }
  return { min, max }
}

function inferMinDegreeRank(notice) {
  const hay = `${notice.title || ""} ${notice.title_bn || ""} ${notice.eligibility || ""} ${notice.post_name || ""}`.toLowerCase()
  if (hay.includes("mbbs") || hay.includes("bds") || hay.includes("মেডিকেল")) return 5
  if (hay.includes("স্নাতকোত্তর") || hay.includes("master")) return 4
  if (hay.includes("স্নাতক") || hay.includes("honours") || hay.includes("bachelor") || hay.includes("বিসিএস")) return 3
  if (hay.includes("ডিপ্লোমা") || hay.includes("diploma")) return 2
  if (hay.includes("এইচএসসি") || hay.includes("hsc")) return 1
  if (hay.includes("এসএসসি") || hay.includes("ssc")) return 0
  return 3
}

function toIsoDate(d = new Date()) {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, "0")
  const day = String(d.getDate()).padStart(2, "0")
  return `${y}-${m}-${day}`
}

const FAQS = [
  {
    qBn: "সরকারি চাকরির বয়স হিসাব করার নিয়ম কী?",
    qEn: "How is age calculated for Bangladesh govt jobs?",
    aBn: "বিজ্ঞপ্তিতে উল্লিখিত নির্ধারিত তারিখ (Cutoff Date) থেকে আপনার জন্ম তারিখ বিয়োগ করে বছর, মাস ও দিন হিসাব করা হয়। সাধারণত আবেদনের শেষ তারিখ অথবা মাসের ১ তারিখকে ভিত্তি ধরা হয়।",
    aEn: "Your date of birth is subtracted from the cutoff date specified in the circular (usually the application deadline or the 1st of the month) to get your exact age in years, months, and days.",
  },
  {
    qBn: "বর্তমানে সরকারি চাকরিতে আবেদনের সর্বোচ্চ বয়সসীমা কত?",
    qEn: "What is the current maximum age limit for govt jobs in Bangladesh?",
    aBn: "সরকারি, স্বায়ত্তশাসিত ও আধা-স্বায়ত্তশাসিত প্রতিষ্ঠানে প্রবেশের সর্বোচ্চ বয়সসীমা ৩২ বছর। তবে কিছু বিশেষ বা বিভাগীয় পদের ক্ষেত্রে বিজ্ঞপ্তি অনুযায়ী বয়সসীমা ভিন্ন হতে পারে।",
    aEn: "The standard maximum entry age for government and autonomous jobs in Bangladesh is 32 years, though departmental or specialized posts may specify different limits in their circular.",
  },
  {
    qBn: "বিসিএস পরীক্ষার জন্য বয়স কত হতে হয়?",
    qEn: "What is the age limit for BCS preliminary?",
    aBn: "সাধারণ বিসিএস ক্যাডারের জন্য বয়স ২১ থেকে ৩২ বছরের মধ্যে হতে হয়। বিজ্ঞপ্তিতে উল্লিখিত তারিখে বয়স ৩২ বছর পূর্ণ হলে আবেদন করা যায় না।",
    aEn: "For BCS cadres, candidates must be between 21 and 32 years old as of the cutoff date announced in the BPSC circular.",
  },
]

export default function AgeCalculator() {
  const { L, num, fmtDate } = useApp()
  const todayStr = useMemo(() => toIsoDate(new Date()), [])
  const [dob, setDob] = useState("1998-05-14")
  const [cutoff, setCutoff] = useState(todayStr)
  const [degree, setDegree] = useState("honours")
  const [subject, setSubject] = useState("general")
  const [district, setDistrict] = useState("Dhaka")
  const [quota, setQuota] = useState("general")

  const { data: noticeData, loading: noticesLoading } = useApi(() => noticesApi.list(), [], { key: "age-calc-notices" })

  useSeo({
    title: "সরকারি চাকরির বয়স ক্যালকুলেটর ২০২৬ | Govt Job Age Calculator BD & Eligibility Checker — bd3schools",
    description:
      "সরকারি চাকরির বয়স ক্যালকুলেটর (Govt Job Age Calculator Bangladesh): জন্ম তারিখ, ডিগ্রি ও জেলা দিয়ে সঠিক বয়স (বছর, মাস, দিন) হিসাব করুন এবং চলমান কোন কোন সরকারি নিয়োগ বিজ্ঞপ্তিতে আবেদন করতে পারবেন তা দেখুন।",
    keywords:
      "সরকারি চাকরির বয়স ক্যালকুলেটর, age calculator for govt job, govt job age calculator bd, bcs age calculator 2026, চাকরির যোগ্যতা যাচাই, সরকারি চাকরি বয়স সীমা ৩২, bd3schools",
  })

  // Inject WebApplication + FAQPage JSON-LD for rich search results
  useEffect(() => {
    const schema = {
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "WebApplication",
          name: "সরকারি চাকরির বয়স ক্যালকুলেটর | Govt Job Age Calculator BD",
          url: "https://bd3schools.com/age-calculator",
          applicationCategory: "UtilityApplication",
          operatingSystem: "All",
          offers: { "@type": "Offer", price: "0", priceCurrency: "BDT" },
        },
        {
          "@type": "FAQPage",
          mainEntity: FAQS.map((f) => ({
            "@type": "Question",
            name: f.qBn,
            acceptedAnswer: { "@type": "Answer", text: f.aBn },
          })),
        },
      ],
    }
    const script = document.createElement("script")
    script.type = "application/ld+json"
    script.id = "age-calculator-jsonld"
    script.textContent = JSON.stringify(schema)
    document.head.appendChild(script)
    return () => {
      document.getElementById("age-calculator-jsonld")?.remove()
    }
  }, [])

  const age = useMemo(() => calcExactAge(dob, cutoff), [dob, cutoff])
  const degObj = DEGREES.find((d) => d.id === degree) || DEGREES[2]
  const quotaObj = QUOTAS.find((q) => q.id === quota) || QUOTAS[0]

  const circularChecks = useMemo(() => {
    const all = noticeData?.data ?? []
    const relevant = all.filter((n) => n.type === "circular" || n.status === "open" || n.status === "closing")
    return relevant.slice(0, 15).map((n) => {
      const refDate = (n.applyUntil || n.apply_until || n.published || n.published_on || cutoff || todayStr).slice(0, 10)
      const ageAtCutoff = calcExactAge(dob, refDate)
      const { min, max } = parseAgeRange(n.ageLimit || n.age_limit)
      const effectiveMax = max + quotaObj.maxBonus
      const minDegRank = inferMinDegreeRank(n)

      let status = "eligible"
      let reasonEn = `Age within ${min}–${effectiveMax} yrs on cutoff date & degree matches.`
      let reasonBn = `নির্ধারিত তারিখে বয়স ${num(min)}–${num(effectiveMax)} বছরের মধ্যে এবং শিক্ষাগত যোগ্যতা সামঞ্জস্যপূর্ণ।`

      if (!ageAtCutoff) {
        status = "check"
        reasonEn = "Enter a valid date of birth."
        reasonBn = "সঠিক জন্ম তারিখ দিন।"
      } else if (ageAtCutoff.years < min) {
        status = "ineligible"
        reasonEn = `Under minimum age (${min} years required).`
        reasonBn = `সর্বনিম্ন বয়সসীমা (${num(min)} বছর) পূর্ণ হয়নি।`
      } else if (ageAtCutoff.years > effectiveMax || (ageAtCutoff.years === effectiveMax && (ageAtCutoff.months > 0 || ageAtCutoff.days > 0))) {
        status = "ineligible"
        reasonEn = `Exceeds maximum age limit (${effectiveMax} years) on ${refDate}.`
        reasonBn = `${refDate} তারিখে সর্বোচ্চ বয়সসীমা (${num(effectiveMax)} বছর) অতিক্রম করেছে।`
      } else if (degObj.rank < minDegRank) {
        status = "check"
        reasonEn = "Age qualifies, but check the circular's minimum degree requirement."
        reasonBn = "বয়স ঠিক আছে, তবে বিজ্ঞপ্তির ন্যূনতম শিক্ষাগত যোগ্যতা মিলিয়ে নিন।"
      }

      return { notice: n, refDate, ageAtCutoff, status, reasonEn, reasonBn, min, effectiveMax }
    })
  }, [noticeData, dob, cutoff, todayStr, degObj.rank, quotaObj.maxBonus, num])

  const tracks = useMemo(() => {
    const list = [
      {
        slug: "bcs-medical",
        name: "Special BCS (Medical)",
        nameBn: "বিশেষ বিসিএস (মেডিকেল)",
        minAge: 21,
        maxAge: 32,
        okDeg: degree === "medical" || subject === "medical",
        to: "/app/bcs-papers",
      },
      {
        slug: "bcs-general",
        name: "BCS General",
        nameBn: "বিসিএস সাধারণ",
        minAge: 21,
        maxAge: 32,
        okDeg: degObj.rank >= 3,
        to: "/app/bcs-papers",
      },
      {
        slug: "nsi",
        name: "NSI (AD / Field Officer / Staff)",
        nameBn: "এনএসআই নিয়োগ",
        minAge: 18,
        maxAge: 32,
        okDeg: degObj.rank >= 0,
        to: "/blog/nsi-job-circular-2026",
      },
      {
        slug: "petrobangla",
        name: "Petrobangla (AM / AO / SAE)",
        nameBn: "পেট্রোবাংলা নিয়োগ",
        minAge: 18,
        maxAge: 32,
        okDeg: degObj.rank >= 2,
        to: "/blog/petrobangla-job-circular-2026",
      },
      {
        slug: "bank",
        name: "Bangladesh Bank & Combined Bank",
        nameBn: "বাংলাদেশ ব্যাংক ও সমন্বিত ব্যাংক",
        minAge: 21,
        maxAge: 32,
        okDeg: degObj.rank >= 3,
        to: "/app/model-test",
      },
      {
        slug: "primary",
        name: "Primary Assistant Teacher",
        nameBn: "প্রাথমিক সহকারী শিক্ষক",
        minAge: 21,
        maxAge: 32,
        okDeg: degObj.rank >= 3,
        to: "/app/model-test",
      },
      {
        slug: "ntrca",
        name: "NTRCA Teacher Registration",
        nameBn: "এনটিআরসিএ শিক্ষক নিবন্ধন",
        minAge: 18,
        maxAge: 35,
        okDeg: degObj.rank >= 3,
        to: "/app/model-test",
      },
    ]

    return list.map((t) => {
      const effMax = t.maxAge + quotaObj.maxBonus
      const ageOk = age && age.years >= t.minAge && (age.years < effMax || (age.years === effMax && age.months === 0 && age.days === 0))
      return { ...t, effMax, eligible: Boolean(ageOk && t.okDeg), ageOk: Boolean(ageOk) }
    })
  }, [age, degree, subject, degObj.rank, quotaObj.maxBonus])

  return (
    <div className="mx-auto max-w-6xl space-y-8 px-4 py-6 md:py-10">
      <Crumbs items={[[L("Age & Eligibility Calculator", "বয়স ও যোগ্যতা ক্যালকুলেটর")]]} />

      <PageHeader
        title={L("Govt Job Age Calculator & Eligibility Checker", "সরকারি চাকরির বয়স ক্যালকুলেটর ও যোগ্যতা যাচাই")}
        subtitle={L(
          "Calculate your exact age in years, months, and days on any cutoff date and see which open Bangladesh govt job circulars and BCS exams you qualify for.",
          "জন্ম তারিখ, ডিগ্রি ও জেলা দিয়ে নির্ভুল বয়স (বছর, মাস, দিন) হিসাব করুন এবং চলমান কোন কোন সরকারি চাকরি ও বিসিএস পরীক্ষায় আবেদন করতে পারবেন তা দেখুন।"
        )}
      />

      {/* Main Calculator Card */}
      <div className="grid gap-6 lg:grid-cols-[1.05fr_0.95fr]">
        <div className="card space-y-4 p-5 md:p-6">
          <div className="flex items-center gap-2.5">
            <span className="grid size-10 place-items-center rounded-xl bg-primary/10 text-primary">
              <FontAwesomeIcon icon={faCalculator} />
            </span>
            <div>
              <h2 className="text-base font-bold">{L("Enter your details", "আপনার তথ্য দিন")}</h2>
              <p className="text-xs text-muted-foreground">{L("Instant calculation — no signup needed", "তাৎক্ষণিক হিসাব — কোনো লগইন প্রয়োজন নেই")}</p>
            </div>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="calc-dob">{L("Date of birth", "জন্ম তারিখ")}</Label>
              <Input id="calc-dob" type="date" value={dob} onChange={(e) => setDob(e.target.value)} className="h-11" />
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="calc-cutoff">{L("Age as of (Cutoff date)", "বয়স হিসাবের তারিখ")}</Label>
              <Input id="calc-cutoff" type="date" value={cutoff} onChange={(e) => setCutoff(e.target.value)} className="h-11" />
            </div>
          </div>

          <div className="flex flex-wrap gap-1.5">
            {[
              [todayStr, L("Today", "আজ")],
              ["2026-11-01", L("1 Nov 2026 (NSI)", "১ নভে ২০২৬ (NSI)")],
              ["2026-09-01", L("1 Sep 2026 (Petrobangla)", "১ সেপ্ট ২০২৬ (পেট্রোবাংলা)")],
              ["2027-01-01", L("1 Jan 2027", "১ জানু ২০২৭")],
            ].map(([d, label]) => (
              <button
                key={d}
                type="button"
                onClick={() => setCutoff(d)}
                className={cn(
                  "rounded-full border px-3 py-1 text-xs font-medium transition-colors",
                  cutoff === d ? "border-primary bg-primary/10 text-primary" : "bg-card text-muted-foreground hover:bg-muted"
                )}
              >
                {label}
              </button>
            ))}
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="calc-deg">{L("Highest degree", "সর্বোচ্চ শিক্ষাগত যোগ্যতা")}</Label>
              <select
                id="calc-deg"
                value={degree}
                onChange={(e) => setDegree(e.target.value)}
                className="h-11 w-full rounded-md border bg-card px-3 text-sm outline-none focus:border-primary"
              >
                {DEGREES.map((d) => (
                  <option key={d.id} value={d.id}>{L(d.en, d.bn)}</option>
                ))}
              </select>
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="calc-sub">{L("Subject / Background", "বিষয় / বিভাগ")}</Label>
              <select
                id="calc-sub"
                value={subject}
                onChange={(e) => setSubject(e.target.value)}
                className="h-11 w-full rounded-md border bg-card px-3 text-sm outline-none focus:border-primary"
              >
                {SUBJECTS.map((s) => (
                  <option key={s.id} value={s.id}>{L(s.en, s.bn)}</option>
                ))}
              </select>
            </div>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <div className="space-y-1.5">
              <Label htmlFor="calc-dist">{L("Home district", "নিজ জেলা")}</Label>
              <select
                id="calc-dist"
                value={district}
                onChange={(e) => setDistrict(e.target.value)}
                className="h-11 w-full rounded-md border bg-card px-3 text-sm outline-none focus:border-primary"
              >
                {DISTRICTS.map((d) => (
                  <option key={d} value={d}>{d}</option>
                ))}
              </select>
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="calc-quota">{L("Age limit category", "বয়সসীমা ক্যাটাগরি")}</Label>
              <select
                id="calc-quota"
                value={quota}
                onChange={(e) => setQuota(e.target.value)}
                className="h-11 w-full rounded-md border bg-card px-3 text-sm outline-none focus:border-primary"
              >
                {QUOTAS.map((q) => (
                  <option key={q.id} value={q.id}>{L(q.en, q.bn)}</option>
                ))}
              </select>
            </div>
          </div>
        </div>

        {/* Exact Age Result Card */}
        <div className="space-y-4">
          <HeroCard className="p-5 md:p-6">
            <span className="inline-flex items-center gap-1.5 rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-semibold">
              <FontAwesomeIcon icon={faCalendarDays} />
              <span>{L(`Age on ${fmtDate(cutoff)}`, `${fmtDate(cutoff)} তারিখে বয়স`)}</span>
            </span>

            {age ? (
              <>
                <div className="mt-4 grid grid-cols-3 gap-3 text-center">
                  <div className="rounded-2xl bg-white/15 p-3">
                    <p className="text-3xl font-extrabold tabular-nums">{num(age.years)}</p>
                    <p className="mt-0.5 text-xs text-white/80">{L("Years", "বছর")}</p>
                  </div>
                  <div className="rounded-2xl bg-white/15 p-3">
                    <p className="text-3xl font-extrabold tabular-nums">{num(age.months)}</p>
                    <p className="mt-0.5 text-xs text-white/80">{L("Months", "মাস")}</p>
                  </div>
                  <div className="rounded-2xl bg-white/15 p-3">
                    <p className="text-3xl font-extrabold tabular-nums">{num(age.days)}</p>
                    <p className="mt-0.5 text-xs text-white/80">{L("Days", "দিন")}</p>
                  </div>
                </div>
                <p className="mt-4 text-sm text-white/85">
                  {L(
                    `Total ${num(age.totalDays.toLocaleString())} days · District: ${district} · ${degObj.en}`,
                    `মোট ${num(age.totalDays.toLocaleString())} দিন · জেলা: ${district} · ${degObj.bn}`
                  )}
                </p>
              </>
            ) : (
              <p className="mt-4 text-sm text-white/85">
                {L("Please enter a valid date of birth before the cutoff date.", "হিসাবের তারিখের আগের একটি সঠিক জন্ম তারিখ দিন।")}
              </p>
            )}
          </HeroCard>

          {/* Major Exam Tracks Eligibility */}
          <div className="card p-5">
            <h3 className="flex items-center gap-2 text-sm font-bold">
              <FontAwesomeIcon icon={faGraduationCap} className="text-primary" />
              <span>{L("Exam tracks you qualify for", "আপনার উপযোগী পরীক্ষা সমূহ")}</span>
            </h3>
            <div className="mt-3 space-y-2">
              {tracks.map((t) => (
                <Link
                  key={t.slug}
                  to={t.to}
                  className="flex items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 text-sm transition-colors hover:border-primary/40 hover:bg-muted/40"
                >
                  <div className="min-w-0">
                    <p className="truncate font-semibold">{L(t.name, t.nameBn)}</p>
                    <p className="text-xs text-muted-foreground">
                      {L(`Age ${t.minAge}–${t.effMax} yrs`, `বয়স ${num(t.minAge)}–${num(t.effMax)} বছর`)}
                    </p>
                  </div>
                  <div className="flex shrink-0 items-center gap-2">
                    <Pill tone={t.eligible ? "success" : "muted"}>
                      {t.eligible ? L("Eligible", "যোগ্য") : !t.ageOk ? L("Age mismatch", "বয়স মিলছে না") : L("Degree mismatch", "ডিগ্রি মিলছে না")}
                    </Pill>
                    <FontAwesomeIcon icon={faArrowRight} className="text-xs text-muted-foreground" />
                  </div>
                </Link>
              ))}
            </div>
          </div>
        </div>
      </div>

      {/* Open Circulars Live Matcher */}
      <section className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 className="flex items-center gap-2 text-lg font-bold md:text-xl">
              <FontAwesomeIcon icon={faBullhorn} className="text-primary" />
              <span>{L("Open circulars matched to your profile", "চলমান নিয়োগ বিজ্ঞপ্তি ও আপনার যোগ্যতা")}</span>
            </h2>
            <p className="text-xs text-muted-foreground">
              {L(
                "Shows your exact age on each circular's own cutoff date.",
                "প্রতিটি বিজ্ঞপ্তির নিজস্ব শেষ তারিখে আপনার সঠিক বয়স হিসাব করে দেখানো হয়েছে।"
              )}
            </p>
          </div>
          <Button asChild variant="outline" className="rounded-full">
            <Link to="/notices">{L("All job notices", "সব চাকরির নোটিশ")}</Link>
          </Button>
        </div>

        {noticesLoading ? (
          <div className="grid gap-3 md:grid-cols-2">
            {[1, 2, 3, 4].map((i) => (
              <div key={i} className="card h-32 animate-pulse bg-muted/40" />
            ))}
          </div>
        ) : circularChecks.length === 0 ? (
          <div className="card p-6 text-sm text-muted-foreground">
            {L("No open circulars found right now. Check the notice board for updates.", "এই মুহূর্তে কোনো চলমান বিজ্ঞপ্তি পাওয়া যায়নি। আপডেটের জন্য নোটিশ বোর্ড দেখুন।")}
          </div>
        ) : (
          <div className="grid gap-3 md:grid-cols-2">
            {circularChecks.map(({ notice: n, refDate, ageAtCutoff, status, reasonEn, reasonBn }) => (
              <div key={n.slug} className="card flex flex-col justify-between p-4.5">
                <div>
                  <div className="flex items-start justify-between gap-2">
                    <span className="text-xs font-semibold text-primary">{L(n.org, n.org_bn || n.org)}</span>
                    <Pill tone={status === "eligible" ? "success" : status === "ineligible" ? "danger" : "warning"}>
                      <FontAwesomeIcon
                        icon={status === "eligible" ? faCircleCheck : status === "ineligible" ? faCircleXmark : faTriangleExclamation}
                        className="mr-1"
                      />
                      {status === "eligible" ? L("Eligible", "যোগ্য") : status === "ineligible" ? L("Not eligible", "যোগ্য নয়") : L("Check circular", "যাচাই করুন")}
                    </Pill>
                  </div>
                  <h3 className="mt-1.5 font-bold leading-snug">{L(n.title, n.title_bn || n.title)}</h3>
                  {ageAtCutoff && (
                    <p className="mt-2 text-xs font-medium text-foreground/85">
                      {L(
                        `Age on ${fmtDate(refDate)}: ${ageAtCutoff.years}y ${ageAtCutoff.months}m ${ageAtCutoff.days}d`,
                        `${fmtDate(refDate)} তারিখে বয়স: ${num(ageAtCutoff.years)} বছর ${num(ageAtCutoff.months)} মাস ${num(ageAtCutoff.days)} দিন`
                      )}
                    </p>
                  )}
                  <p className="mt-1 text-xs text-muted-foreground">{L(reasonEn, reasonBn)}</p>
                </div>
                <div className="mt-3 flex items-center gap-2 border-t pt-3">
                  <Button asChild size="sm" className="rounded-full">
                    <Link to={`/notices/${n.slug}`}>{L("View circular", "বিজ্ঞপ্তি দেখুন")}</Link>
                  </Button>
                  <Button asChild size="sm" variant="outline" className="rounded-full">
                    <Link to="/app/model-test">{L("Practice test", "মডেল টেস্ট")}</Link>
                  </Button>
                </div>
              </div>
            ))}
          </div>
        )}
      </section>

      {/* SEO Guide & FAQ Section */}
      <section className="card space-y-5 p-5 md:p-7">
        <div>
          <h2 className="text-lg font-bold md:text-xl">
            {L("Bangladesh Govt Job Age Limit & Calculation Guide (2026)", "সরকারি চাকরির বয়স হিসাব ও যোগ্যতা যাচাই নির্দেশিকা (২০২৬)")}
          </h2>
          <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
            {L(
              "To apply for BCS, NSI, Petrobangla, Bangladesh Bank, Combined Banks, NTRCA, or Primary Assistant Teacher jobs in Bangladesh, your age must fall within the circular's limit on its specified cutoff date. Use this free tool to check your exact age in years, months, and days and match your degree with active circulars.",
              "বাংলাদেশে বিসিএস, এনএসআই, পেট্রোবাংলা, বাংলাদেশ ব্যাংক, সমন্বিত ব্যাংক, এনটিআরসিএ বা প্রাথমিক সহকারী শিক্ষক নিয়োগে আবেদনের জন্য বিজ্ঞপ্তিতে উল্লিখিত তারিখে আপনার সঠিক বয়স নির্ধারিত সীমার মধ্যে থাকতে হবে। এই ফ্রি টুলের মাধ্যমে বছর, মাস ও দিন অনুযায়ী সঠিক বয়স এবং নিজ ডিগ্রি ও জেলা অনুযায়ী আবেদনযোগ্য চাকরির তালিকা সহজেই দেখতে পারবেন।"
            )}
          </p>
        </div>

        <div className="grid gap-4 md:grid-cols-3">
          {FAQS.map((f, i) => (
            <div key={i} className="rounded-2xl border bg-muted/20 p-4">
              <h3 className="text-sm font-bold">{L(f.qEn, f.qBn)}</h3>
              <p className="mt-1.5 text-xs leading-relaxed text-muted-foreground">{L(f.aEn, f.aBn)}</p>
            </div>
          ))}
        </div>
      </section>
    </div>
  )
}
