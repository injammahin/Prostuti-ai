import { useMemo, useState } from "react"

const field = "h-12 w-full rounded-[5px] border border-slate-300 bg-white px-3.5 text-base outline-none focus:border-abroad-blue focus:ring-2 focus:ring-abroad-blue/25"
const money = (value, currency) => `${currency} ${Math.round(value).toLocaleString("en")}`

function Field({ label, hint, children }) {
  return (
    <label className="block">
      <span className="font-bold">{label}</span>
      {hint && <span className="block text-sm text-slate-500">{hint}</span>}
      <span className="mt-1.5 block">{children}</span>
    </label>
  )
}

function CopyButton({ text }) {
  const [copied, setCopied] = useState(false)
  const share = async () => {
    try {
      if (navigator.share) await navigator.share({ text })
      else {
        await navigator.clipboard.writeText(text)
        setCopied(true)
      }
    } catch {
      // The visitor closed the share box.
    }
  }
  return <button type="button" onClick={share} className="mt-5 rounded-[5px] bg-white px-5 py-2.5 font-bold text-abroad-ink hover:bg-abroad-gold">{copied ? "Copied" : "Share my result"}</button>
}

function CostCalculator({ countries }) {
  const [slug, setSlug] = useState(countries[0].slug)
  const country = countries.find((c) => c.slug === slug)
  const start = (c) => ({ tuition: "", living: c.living ?? "", flight: "", scholarship: "" })
  const [values, setValues] = useState(() => start(country))
  const [home, setHome] = useState({ currency: "", rate: "" })
  const number = (value) => Math.max(0, Number(value) || 0)
  const total = Math.max(0, number(values.tuition) + number(values.living) + number(values.flight) + country.fees - number(values.scholarship))
  const own = number(home.rate) ? money(total * number(home.rate), home.currency.trim().toUpperCase() || "in your currency") : null
  const input = (key) => <input type="number" inputMode="decimal" min="0" value={values[key]} onChange={(e) => setValues({ ...values, [key]: e.target.value })} className={field} placeholder="0" />

  return (
    <div className="grid gap-8 md:grid-cols-2">
      <div className="space-y-5">
        <Field label="Country">
          <select value={slug} onChange={(e) => { setSlug(e.target.value); setValues(start(countries.find((c) => c.slug === e.target.value))) }} className={field}>
            {countries.map((c) => <option key={c.slug} value={c.slug}>{c.name}</option>)}
          </select>
        </Field>
        <Field label={`Tuition for one year (${country.currency})`} hint="From your offer letter">{input("tuition")}</Field>
        <Field label={`Living costs for one year (${country.currency})`} hint={country.living ? "Filled in with the official amount you must show" : "Ask your university's international office"}>{input("living")}</Field>
        <Field label={`Flights (${country.currency})`}>{input("flight")}</Field>
        <Field label={`Scholarship (${country.currency})`} hint="We subtract this">{input("scholarship")}</Field>
      </div>
      <div className="space-y-5">
        <div className="rounded-[5px] bg-abroad-ink p-6 text-white" aria-live="polite">
          <p className="text-slate-300">First-year total</p>
          <p className="mt-1 text-4xl font-extrabold tracking-tight tabular-nums">{money(total, country.currency)}</p>
          {own && <p className="mt-2 text-xl font-bold text-abroad-gold tabular-nums">{own}</p>}
          <p className="mt-4 text-sm text-slate-300">{country.fees ? `Includes ${money(country.fees, country.currency)} in official visa, health or processing fees.` : "Add your visa fee to flights. We could not confirm one fixed official fee."}</p>
          <CopyButton text={`My first year in ${country.name}: ${money(total, country.currency)}${own ? ` (${own})` : ""}. Work out yours: https://bd3schools.com/study-abroad/en/tools/cost-calculator`} />
        </div>
        <fieldset className="rounded-[5px] border border-slate-200 p-5">
          <legend className="px-1 font-bold">Show it in my currency</legend>
          <div className="grid grid-cols-2 gap-3">
            <Field label="Currency"><input value={home.currency} maxLength={5} onChange={(e) => setHome({ ...home, currency: e.target.value })} className={field} placeholder="BDT" /></Field>
            <Field label={`1 ${country.currency} equals`}><input type="number" inputMode="decimal" min="0" step="any" value={home.rate} onChange={(e) => setHome({ ...home, rate: e.target.value })} className={field} placeholder="0" /></Field>
          </div>
        </fieldset>
      </div>
    </div>
  )
}

function IeltsCalculator() {
  const parts = ["Listening", "Reading", "Writing", "Speaking"]
  const [scores, setScores] = useState([6.5, 6.5, 6, 6.5])
  const average = scores.reduce((sum, score) => sum + score, 0) / 4
  const overall = Math.floor(average * 2 + 0.5) / 2
  const lowest = Math.min(...scores)
  return (
    <div className="grid gap-8 md:grid-cols-2">
      <div className="grid grid-cols-2 gap-5">
        {parts.map((part, index) => (
          <Field key={part} label={part}>
            <select value={scores[index]} onChange={(e) => setScores(scores.map((score, at) => (at === index ? Number(e.target.value) : score)))} className={field}>
              {Array.from({ length: 19 }, (_, step) => 9 - step / 2).map((band) => <option key={band} value={band}>{band.toFixed(1)}</option>)}
            </select>
          </Field>
        ))}
      </div>
      <div className="rounded-[5px] bg-abroad-ink p-6 text-white" aria-live="polite">
        <p className="text-slate-300">Overall band</p>
        <p className="mt-1 text-6xl font-extrabold tracking-tight tabular-nums">{overall.toFixed(1)}</p>
        <p className="mt-4 text-sm text-slate-300">Your average is {average.toFixed(3).replace(/0+$/, "").replace(/\.$/, "")}. Your lowest part is {lowest.toFixed(1)}, so check the minimum for each part as well.</p>
        <CopyButton text={`My IELTS overall band is ${overall.toFixed(1)}. Work out yours: https://bd3schools.com/study-abroad/en/tools/ielts-band-calculator`} />
      </div>
    </div>
  )
}

const PLAN = "bd3schools:abroad-plan"

function TimelinePlanner({ steps }) {
  const now = useMemo(() => new Date(), [])
  const saved = useMemo(() => {
    try {
      return JSON.parse(localStorage.getItem(PLAN)) ?? {}
    } catch {
      return {}
    }
  }, [])
  const options = Array.from({ length: 24 }, (_, index) => new Date(now.getFullYear(), now.getMonth() + index + 1, 1))
  const key = (date) => `${date.getFullYear()}-${date.getMonth() + 1}`
  const [intake, setIntake] = useState(options.some((date) => key(date) === saved.intake) ? saved.intake : key(options[11]))
  const [done, setDone] = useState(saved.done ?? [])
  const keep = (next) => {
    try {
      localStorage.setItem(PLAN, JSON.stringify(next))
    } catch {
      // Private window: the plan is not kept.
    }
  }
  const [year, month] = intake.split("-").map(Number)
  const thisMonth = new Date(now.getFullYear(), now.getMonth(), 1)
  const label = (date) => date.toLocaleDateString("en-GB", { month: "long", year: "numeric" })

  return (
    <div>
      <div className="flex flex-wrap items-end justify-between gap-4">
        <Field label="My course starts in">
          <select value={intake} onChange={(e) => { setIntake(e.target.value); keep({ intake: e.target.value, done }) }} className={field}>
            {options.map((date) => <option key={key(date)} value={key(date)}>{label(date)}</option>)}
          </select>
        </Field>
        <p className="font-bold text-abroad-blue" aria-live="polite">{done.length} of {steps.length} steps done</p>
      </div>
      <div className="mt-5 h-2.5 overflow-hidden rounded-[3px] bg-slate-200"><div className="h-full bg-abroad-teal transition-[width] duration-500" style={{ width: `${(done.length / steps.length) * 100}%` }} /></div>
      <ol className="mt-6 divide-y divide-slate-200">
        {steps.map(([months, title, text], index) => {
          const date = new Date(year, month - 1 - months, 1)
          const ticked = done.includes(index)
          const late = !ticked && date < thisMonth
          return (
            <li key={title}>
              <label className="flex cursor-pointer gap-4 py-4">
                <input type="checkbox" checked={ticked} onChange={() => { const next = ticked ? done.filter((i) => i !== index) : [...done, index]; setDone(next); keep({ intake, done: next }) }} className="mt-1 size-5 shrink-0 accent-abroad-blue" />
                <span>
                  <span className={`text-sm font-bold ${late ? "text-rose-700" : "text-abroad-blue"}`}>{label(date)}{late && " (do this first)"}</span>
                  <span className={`block font-bold ${ticked ? "text-slate-400 line-through" : ""}`}>{title}</span>
                  <span className="block text-[15px] leading-relaxed text-slate-600">{text}</span>
                </span>
              </label>
            </li>
          )
        })}
      </ol>
      <button type="button" onClick={() => window.print()} className="mt-4 rounded-[5px] border-2 border-abroad-blue px-5 py-2.5 font-bold text-abroad-blue hover:bg-abroad-blue hover:text-white">Print my plan</button>
    </div>
  )
}

const TOOLS = { "cost-calculator": CostCalculator, "ielts-band-calculator": IeltsCalculator, "timeline-planner": TimelinePlanner }

/** The calculators of bd3schools Abroad in English. The Bangla ones are in study-tools.jsx. */
export default function AbroadTool({ tool, ...props }) {
  const Tool = TOOLS[tool]
  return Tool ? <Tool {...props} /> : null
}
