import { useEffect, useMemo, useState } from "react"

/** Bangla number: 12345.6 → "১২,৩৪৫.৬" */
const bn = (value, digits = 0) => Number(value || 0).toLocaleString("bn-BD", { maximumFractionDigits: digits, minimumFractionDigits: 0 })

const input = "mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-slate-900 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
const label = "block text-sm font-semibold text-slate-700"

function Field({ title, hint, children }) {
  return (
    <label className={label}>
      {title}
      {children}
      {hint && <span className="mt-1 block text-xs font-normal text-slate-500">{hint}</span>}
    </label>
  )
}

function NumberField({ title, hint, value, onChange, step = "any" }) {
  return (
    <Field title={title} hint={hint}>
      <input type="number" inputMode="decimal" min="0" step={step} value={value} onChange={(e) => onChange(e.target.value)} className={input} />
    </Field>
  )
}

function Result({ title, value, note }) {
  return (
    <div className="rounded-2xl bg-slate-900 p-5 text-white">
      <p className="text-xs font-semibold text-slate-300">{title}</p>
      <p className="mt-1 text-2xl font-extrabold md:text-3xl">{value}</p>
      {note && <p className="mt-2 text-xs text-slate-300">{note}</p>}
    </div>
  )
}

const num = (value) => Number.parseFloat(value) || 0

function CountrySelect({ countries, value, onChange, only }) {
  return (
    <Field title="দেশ">
      <select value={value} onChange={(e) => onChange(e.target.value)} className={input}>
        {countries.filter((c) => !only || only.includes(c.slug)).map((c) => (
          <option key={c.slug} value={c.slug}>{c.name} ({c.currency})</option>
        ))}
      </select>
    </Field>
  )
}

function CostCalculator({ countries }) {
  const [slug, setSlug] = useState("canada")
  const country = countries.find((c) => c.slug === slug) ?? countries[0]
  const [tuition, setTuition] = useState("")
  const [years, setYears] = useState("2")
  const [living, setLiving] = useState("")
  const [rate, setRate] = useState("")
  const [flight, setFlight] = useState("")
  const fixed = country.fees.reduce((sum, [, amount]) => sum + amount, 0)
  const yearly = (country.yearly ?? []).reduce((sum, [, amount]) => sum + amount, 0)

  useEffect(() => {
    setLiving(country.living_year ? String(country.living_year) : country.monthly ? String(country.monthly.outside * 12) : "")
  }, [country])

  const foreign = (num(tuition) + num(living) + yearly) * num(years) + fixed
  const total = foreign * num(rate) + num(flight)

  return (
    <div className="grid gap-6 md:grid-cols-2">
      <div className="space-y-4">
        <CountrySelect countries={countries} value={slug} onChange={setSlug} />
        <NumberField title={`বছরে টিউশন ফি (${country.currency})`} hint="অফার লেটার বা বিশ্ববিদ্যালয়ের ওয়েবসাইট থেকে" value={tuition} onChange={setTuition} />
        <NumberField title={`বছরে থাকা-খাওয়া (${country.currency})`} hint={country.living_year ? "সরকার নির্ধারিত ন্যূনতম আর্থিক প্রমাণের অঙ্ক বসানো আছে; প্রয়োজনে বদলান" : country.monthly ? "লন্ডনের বাইরের সরকারি মাসিক অঙ্ক × ১২ বসানো আছে; লন্ডনে বেশি" : "নিজের হিসাব বসান"} value={living} onChange={setLiving} />
        <NumberField title="কোর্সের মেয়াদ (বছর)" value={years} onChange={setYears} step="0.5" />
        <NumberField title={`১ ${country.currency} = কত টাকা?`} hint="আজকের ব্যাংক রেট বসান" value={rate} onChange={setRate} />
        <NumberField title="বিমানভাড়া ও অন্যান্য (টাকা)" value={flight} onChange={setFlight} />
      </div>
      <div className="space-y-4">
        <Result title="আনুমানিক মোট খরচ" value={rate ? `৳ ${bn(total)}` : "—"} note={rate ? `${country.currency} ${bn(foreign)} + বিমানভাড়া` : "টাকার হিসাব পেতে বিনিময় হার বসান"} />
        <div className="rounded-2xl border border-slate-200 p-5 text-sm">
          <p className="font-bold text-slate-900">সরকারি ফি (অফিসিয়াল সূত্র থেকে)</p>
          {country.fees.length || country.yearly ? (
            <ul className="mt-2 space-y-1 text-slate-700">
              {country.fees.map(([name, amount]) => <li key={name}>{name}: {country.currency} {bn(amount)}</li>)}
              {(country.yearly ?? []).map(([name, amount]) => <li key={name}>{name}: বছরে {country.currency} {bn(amount)}</li>)}
            </ul>
          ) : (
            <p className="mt-2 text-slate-600">এই দেশের ফি আমরা যাচাই করতে পারিনি — অফিসিয়াল পাতায় দেখে নিজের হিসাবে যোগ করুন।</p>
          )}
          <a href={`/study-abroad/${country.slug}/cost`} className="mt-3 inline-block text-xs font-bold text-slate-900 underline">{country.name}: খরচের বিস্তারিত →</a>
        </div>
      </div>
    </div>
  )
}

function BankStatementCalculator({ countries }) {
  const [slug, setSlug] = useState("canada")
  const country = countries.find((c) => c.slug === slug)
  const [tuition, setTuition] = useState("")
  const [paid, setPaid] = useState("")
  const [months, setMonths] = useState("12")
  const [city, setCity] = useState("outside")
  const [i20, setI20] = useState("")
  const [rate, setRate] = useState("")

  let amount = 0
  let rule = ""
  if (slug === "canada") {
    amount = num(tuition) + country.living_year
    rule = `প্রথম বছরের টিউশন + বছরে ${country.currency} ${bn(country.living_year)} (১ জন, কুইবেকের বাইরে)। যাতায়াত খরচ আলাদা।`
  } else if (slug === "uk") {
    const counted = Math.min(num(months), country.months)
    amount = Math.max(num(tuition) - num(paid), 0) + country.monthly[city] * counted
    rule = `প্রথম বছরের বাকি টিউশন + মাসে ${country.currency} ${bn(country.monthly[city])} × ${bn(counted)} মাস (সর্বোচ্চ ৯ মাস)।`
  } else {
    amount = num(i20)
    rule = "I-20-এ লেখা প্রথম বছরের মোট খরচের অঙ্ক।"
  }

  return (
    <div className="grid gap-6 md:grid-cols-2">
      <div className="space-y-4">
        <CountrySelect countries={countries} value={slug} onChange={setSlug} only={["canada", "uk", "usa"]} />
        {slug === "usa" ? (
          <NumberField title="I-20-এ লেখা মোট বার্ষিক খরচ (USD)" value={i20} onChange={setI20} />
        ) : (
          <NumberField title={`প্রথম বছরের টিউশন ফি (${country.currency})`} value={tuition} onChange={setTuition} />
        )}
        {slug === "uk" && (
          <>
            <NumberField title="ইতিমধ্যে পরিশোধিত টিউশন (GBP)" value={paid} onChange={setPaid} />
            <NumberField title="কোর্সের মেয়াদ (মাস)" value={months} onChange={setMonths} step="1" />
            <Field title="কোথায় পড়বেন">
              <select value={city} onChange={(e) => setCity(e.target.value)} className={input}>
                <option value="outside">লন্ডনের বাইরে</option>
                <option value="london">লন্ডনে</option>
              </select>
            </Field>
          </>
        )}
        <NumberField title={`১ ${country.currency} = কত টাকা?`} value={rate} onChange={setRate} />
      </div>
      <div className="space-y-4">
        <Result title="ব্যাংকে দেখাতে হবে (ন্যূনতম)" value={`${country.currency} ${bn(amount)}`} note={rate ? `≈ ৳ ${bn(amount * num(rate))}` : "টাকায় দেখতে বিনিময় হার বসান"} />
        <p className="rounded-2xl border border-slate-200 p-4 text-sm leading-relaxed text-slate-700"><b>নিয়ম:</b> {rule} <a href={country.source} target="_blank" rel="noopener nofollow" className="font-bold underline">অফিসিয়াল সূত্র ↗</a></p>
        <p className="text-xs text-slate-500">যুক্তরাজ্যে টাকা নির্দিষ্ট সময় ধরে অ্যাকাউন্টে থাকতে হয়; পরিবার সঙ্গে গেলে অঙ্ক বাড়ে। অন্য দেশের অঙ্ক যাচাই হলে যোগ করা হবে।</p>
      </div>
    </div>
  )
}

const CHECKS = [
  ["passport", "পাসপোর্টের মেয়াদ পুরো কোর্স + কয়েক মাস পর্যন্ত আছে"],
  ["offer", "স্বীকৃত/নিবন্ধিত প্রতিষ্ঠানের অফার লেটার আছে (DLI / CRICOS / SEVP / লাইসেন্সধারী স্পনসর ইত্যাদি)"],
  ["english", "প্রোগ্রামের চাওয়া ইংরেজি স্কোর (IELTS/PTE ইত্যাদি) আছে"],
  ["funds", "সরকারি ন্যূনতম অঙ্কের সমান বা বেশি আর্থিক প্রমাণ আছে"],
  ["source", "টাকার উৎস (আয়, সঞ্চয়, সম্পত্তি বিক্রি) কাগজে ব্যাখ্যা করা যায়"],
  ["docs", "সনদ, ট্রান্সক্রিপ্ট ও প্রয়োজনীয় সত্যায়ন প্রস্তুত"],
  ["plan", "কেন এই কোর্স, দেশ ও প্রতিষ্ঠান — পরিষ্কার স্টাডি প্ল্যান লেখা আছে"],
  ["gap", "পড়াশোনার বিরতি (গ্যাপ) থাকলে তার প্রমাণসহ ব্যাখ্যা আছে"],
  ["refusal", "আগে ভিসা প্রত্যাখ্যান হলে তার কারণ ঠিক করা হয়েছে"],
  ["health", "দেশ চাইলে স্বাস্থ্য পরীক্ষা/বিমা/TB টেস্টের পরিকল্পনা আছে"],
]

function EligibilityChecker() {
  const [done, setDone] = useState({})
  const count = CHECKS.filter(([key]) => done[key]).length
  const percent = Math.round((count / CHECKS.length) * 100)
  const missing = CHECKS.filter(([key]) => !done[key])

  return (
    <div className="grid gap-6 md:grid-cols-[1.4fr_1fr]">
      <ul className="space-y-2">
        {CHECKS.map(([key, text]) => (
          <li key={key}>
            <label className="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-3 text-sm text-slate-700 has-[:checked]:border-emerald-300 has-[:checked]:bg-emerald-50">
              <input type="checkbox" checked={!!done[key]} onChange={(e) => setDone({ ...done, [key]: e.target.checked })} className="mt-0.5 size-4 shrink-0 accent-slate-900" />
              {text}
            </label>
          </li>
        ))}
      </ul>
      <div className="space-y-4">
        <Result title="আপনার প্রস্তুতি" value={`${bn(percent)}%`} note={percent === 100 ? "সব প্রস্তুত — আবেদনের আগে অফিসিয়াল চেকলিস্টে আরেকবার মিলিয়ে নিন।" : `${bn(missing.length)}টি বিষয় বাকি`} />
        <div className="h-2 overflow-hidden rounded-full bg-slate-200"><div className="h-full bg-slate-900 transition-all" style={{ width: `${percent}%` }} /></div>
        <p className="text-xs leading-relaxed text-slate-500">এটি নিজের প্রস্তুতি যাচাইয়ের সাধারণ চেকলিস্ট; ভিসা অনুমোদনের নিশ্চয়তা নয়। প্রতিটি দেশের নির্দিষ্ট চেকলিস্ট দেশের "ভিসা চেকলিস্ট" পাতায় আছে।</p>
      </div>
    </div>
  )
}

function ScholarshipFinder({ scholarships }) {
  const [country, setCountry] = useState("")
  const [query, setQuery] = useState("")
  const countries = useMemo(() => [...new Map(scholarships.map((s) => [s.country, s.country_bn])).entries()], [scholarships])
  const list = scholarships.filter((s) => (!country || s.country === country) && (!query || `${s.name} ${s.level} ${s.covers}`.toLowerCase().includes(query.toLowerCase())))

  return (
    <div>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field title="দেশ">
          <select value={country} onChange={(e) => setCountry(e.target.value)} className={input}>
            <option value="">সব দেশ</option>
            {countries.map(([slug, name]) => <option key={slug} value={slug}>{name}</option>)}
          </select>
        </Field>
        <Field title="খুঁজুন (যেমন: মাস্টার্স, পিএইচডি)">
          <input value={query} onChange={(e) => setQuery(e.target.value)} className={input} placeholder="মাস্টার্স" />
        </Field>
      </div>
      <p className="mt-5 text-sm font-semibold text-slate-600">{bn(list.length)}টি স্কলারশিপ</p>
      <ul className="mt-3 space-y-3">
        {list.map((s) => (
          <li key={s.slug} className="rounded-2xl border border-slate-200 p-5">
            <div className="flex flex-wrap items-start justify-between gap-2">
              <div>
                <p className="font-extrabold text-slate-900">{s.name}</p>
                <p className="text-xs text-slate-500">{s.country_bn} · {s.level}</p>
              </div>
              <span className="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{s.status}</span>
            </div>
            <p className="mt-3 text-sm text-slate-700"><b>সুবিধা:</b> {s.covers}</p>
            <p className="mt-1 text-sm text-slate-700"><b>বাংলাদেশি:</b> {s.bd}</p>
            <a href={s.url} target="_blank" rel="noopener" className="mt-3 inline-block text-sm font-bold underline">অফিসিয়াল পাতা ↗</a>
          </li>
        ))}
      </ul>
    </div>
  )
}

const MILESTONES = [
  [12, "দেশ, কোর্স ও বিশ্ববিদ্যালয়ের তালিকা তৈরি; বাজেট ঠিক করা"],
  [10, "IELTS/PTE ইত্যাদি পরীক্ষা দেওয়া; পাসপোর্ট হালনাগাদ"],
  [9, "স্টেটমেন্ট অব পারপাস, রেফারেন্স ও কাগজ প্রস্তুত; স্কলারশিপের আবেদন"],
  [8, "বিশ্ববিদ্যালয়ে আবেদন জমা (অনেক প্রতিষ্ঠানের ডেডলাইন এর আগেই — যাচাই করুন)"],
  [6, "অফার লেটার গ্রহণ, ডিপোজিট; CAS / CoE / I-20 / PAL সংগ্রহ"],
  [5, "আর্থিক প্রমাণ (ব্যাংক/ব্লকড অ্যাকাউন্ট) চূড়ান্ত; স্বাস্থ্য পরীক্ষা"],
  [4, "ভিসার আবেদন ও বায়োমেট্রিক্স"],
  [2, "থাকার ব্যবস্থা ও বিমা"],
  [1, "বিমান টিকিট, প্রি-ডিপারচার প্রস্তুতি"],
]
const MONTHS = ["জানুয়ারি", "ফেব্রুয়ারি", "মার্চ", "এপ্রিল", "মে", "জুন", "জুলাই", "আগস্ট", "সেপ্টেম্বর", "অক্টোবর", "নভেম্বর", "ডিসেম্বর"]

function DeadlineTracker() {
  const now = new Date()
  const [month, setMonth] = useState(8)
  const [year, setYear] = useState(now.getFullYear() + 1)
  const key = `study-deadlines:${year}-${month}`
  const [done, setDone] = useState({})
  useEffect(() => setDone(JSON.parse(localStorage.getItem(key) || "{}")), [key])
  const toggle = (index) => {
    const next = { ...done, [index]: !done[index] }
    setDone(next)
    localStorage.setItem(key, JSON.stringify(next))
  }

  return (
    <div>
      <div className="grid gap-4 sm:grid-cols-2">
        <Field title="ইনটেকের মাস">
          <select value={month} onChange={(e) => setMonth(Number(e.target.value))} className={input}>
            {MONTHS.map((name, index) => <option key={name} value={index}>{name}</option>)}
          </select>
        </Field>
        <Field title="ইনটেকের বছর">
          <select value={year} onChange={(e) => setYear(Number(e.target.value))} className={input}>
            {[0, 1, 2].map((add) => <option key={add} value={now.getFullYear() + add}>{bn(now.getFullYear() + add).replace(/,/g, "")}</option>)}
          </select>
        </Field>
      </div>
      <ol className="mt-6 space-y-2">
        {MILESTONES.map(([before, task], index) => {
          const date = new Date(year, month - before, 1)
          const late = date < new Date(now.getFullYear(), now.getMonth(), 1) && !done[index]
          return (
            <li key={task}>
              <label className={`flex cursor-pointer items-start gap-3 rounded-xl border p-3 text-sm ${done[index] ? "border-emerald-300 bg-emerald-50" : late ? "border-rose-200 bg-rose-50/60" : "border-slate-200"}`}>
                <input type="checkbox" checked={!!done[index]} onChange={() => toggle(index)} className="mt-0.5 size-4 shrink-0 accent-slate-900" />
                <span className="w-32 shrink-0 font-bold text-slate-900">{MONTHS[date.getMonth()]} {bn(date.getFullYear()).replace(/,/g, "")}</span>
                <span className="text-slate-700">{task}{late && <b className="ml-2 text-rose-600">· সময় পেরিয়েছে</b>}</span>
              </label>
            </li>
          )
        })}
      </ol>
      <p className="mt-4 text-xs text-slate-500">টিক চিহ্ন এই ব্রাউজারে সংরক্ষিত থাকে। এটি সাধারণ পরিকল্পনা — প্রতিটি বিশ্ববিদ্যালয় ও স্কলারশিপের নিজস্ব ডেডলাইন আগে দেখুন।</p>
    </div>
  )
}

/** UGC uniform grading system for Bangladeshi universities. */
const UGC = [
  [80, 100, "A+", 4.0], [75, 79, "A", 3.75], [70, 74, "A-", 3.5], [65, 69, "B+", 3.25], [60, 64, "B", 3.0],
  [55, 59, "B-", 2.75], [50, 54, "C+", 2.5], [45, 49, "C", 2.25], [40, 44, "D", 2.0], [0, 39, "F", 0],
]

function CgpaConverter() {
  const [cgpa, setCgpa] = useState("")
  const [marks, setMarks] = useState("")
  const fromCgpa = cgpa === "" ? null : UGC.find((row) => num(cgpa) >= row[3])
  const fromMarks = marks === "" ? null : UGC.find((row) => Math.floor(num(marks)) >= row[0])

  return (
    <div>
      <div className="grid gap-6 md:grid-cols-2">
        <div className="space-y-3">
          <NumberField title="CGPA (৪-এর মধ্যে)" value={cgpa} onChange={setCgpa} step="0.01" />
          <Result title="সমতুল্য লেটার গ্রেড" value={fromCgpa ? fromCgpa[2] : "—"} note={fromCgpa ? `UGC স্কেলে এই গ্রেডের নম্বরসীমা ${bn(fromCgpa[0])}–${bn(fromCgpa[1])}%` : "CGPA বসান"} />
        </div>
        <div className="space-y-3">
          <NumberField title="নম্বর (%)" value={marks} onChange={setMarks} />
          <Result title="গ্রেড পয়েন্ট" value={fromMarks ? `${fromMarks[2]} · ${bn(fromMarks[3], 2)}` : "—"} note="UGC-র অভিন্ন গ্রেডিং পদ্ধতি অনুযায়ী" />
        </div>
      </div>
      <table className="mt-6 w-full text-left text-sm">
        <thead className="text-xs text-slate-500"><tr><th className="py-2">নম্বর (%)</th><th>লেটার গ্রেড</th><th>গ্রেড পয়েন্ট</th></tr></thead>
        <tbody className="divide-y divide-slate-200">
          {UGC.map(([from, to, letter, point]) => <tr key={letter}><td className="py-2">{bn(from)}–{bn(to)}</td><td className="font-bold">{letter}</td><td>{bn(point, 2)}</td></tr>)}
        </tbody>
      </table>
      <p className="mt-4 text-xs text-slate-500">বিদেশি বিশ্ববিদ্যালয় নিজস্ব পদ্ধতিতে মূল্যায়ন করে (যেমন WES বা ক্রেডেনশিয়াল মূল্যায়ন); তাদের ওয়েবসাইটে দেশভিত্তিক শর্ত দেখুন।</p>
    </div>
  )
}

/** IELTS overall band: average of four, .25 rounds up to .5 and .75 up to the next whole band. */
const overallBand = (bands) => {
  const average = bands.reduce((sum, band) => sum + band, 0) / bands.length
  const whole = Math.floor(average)
  const fraction = average - whole
  return fraction < 0.25 ? whole : fraction < 0.75 ? whole + 0.5 : whole + 1
}
const BANDS = Array.from({ length: 19 }, (_, index) => index / 2)

function IeltsBandCalculator() {
  const [bands, setBands] = useState({ listening: 6.5, reading: 6.5, writing: 6, speaking: 6.5 })
  const names = { listening: "Listening", reading: "Reading", writing: "Writing", speaking: "Speaking" }
  const overall = overallBand(Object.values(bands))

  return (
    <div className="grid gap-6 md:grid-cols-2">
      <div className="grid grid-cols-2 gap-4">
        {Object.entries(names).map(([key, name]) => (
          <Field key={key} title={name}>
            <select value={bands[key]} onChange={(e) => setBands({ ...bands, [key]: Number(e.target.value) })} className={input}>
              {BANDS.map((band) => <option key={band} value={band}>{band.toFixed(1)}</option>)}
            </select>
          </Field>
        ))}
      </div>
      <div className="space-y-4">
        <Result title="ওভারঅল ব্যান্ড" value={overall.toFixed(1)} note={`গড় ${(Object.values(bands).reduce((a, b) => a + b, 0) / 4).toFixed(3)} → অফিসিয়াল রাউন্ডিং নিয়মে`} />
        <p className="text-xs leading-relaxed text-slate-500">নিয়ম (ielts.org): চার অংশের গড় নিকটতম অর্ধ-ব্যান্ডে রাউন্ড হয়; গড় .25 হলে উপরের অর্ধ-ব্যান্ডে, .75 হলে উপরের পূর্ণ ব্যান্ডে যায়।</p>
      </div>
    </div>
  )
}

const TOOLS = {
  "cost-calculator": CostCalculator,
  "bank-statement-calculator": BankStatementCalculator,
  "eligibility-checker": EligibilityChecker,
  "scholarship-finder": ScholarshipFinder,
  "deadline-tracker": DeadlineTracker,
  "cgpa-converter": CgpaConverter,
  "ielts-band-calculator": IeltsBandCalculator,
}

export default function StudyTool({ tool, ...props }) {
  const Tool = TOOLS[tool]
  return Tool ? <Tool {...props} /> : null
}
