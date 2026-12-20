import { useEffect, useRef, useState } from "react"
import { useLocation, useNavigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faArrowLeft,
  faArrowRight,
  faCheck,
  faGraduationCap,
  faBuildingColumns,
  faLayerGroup,
  faChalkboardUser,
  faUser,
  faClipboardQuestion,
  faStar,
} from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Bar, IconBox } from "@/components/shared"
import { Icon } from "@/components/icon"
import { exams } from "@/lib/data"
import { useApp } from "@/lib/app-context"
import { localDigits } from "@/lib/format"
import { admissionApi, authApi } from "@/lib/api"
import { cn } from "@/lib/utils"
import { fitsGroup, groupById, hscGroups, institutionName, suggestedTargets } from "@/lib/admission"
import { useApi } from "@/lib/use-api"

const educations = [
  { id: "medical", label: "MBBS / BDS (Medical)", hint: "Eligible for Special BCS (Medical) & BCS General", icon: faGraduationCap, suggest: ["bcs-medical", "bcs-general"] },
  { id: "honours", label: "Bachelor's / Honours (4 years)", hint: "Eligible for BCS, Banks, NSI, Petrobangla & NTRCA College", icon: faGraduationCap, suggest: ["bcs-general", "combined-bank", "nsi", "petrobangla"] },
  { id: "masters", label: "Master's Degree", hint: "Post-graduate candidates (BCS, BB, NSI, Petrobangla)", icon: faGraduationCap, suggest: ["bcs-general", "bangladesh-bank", "nsi", "petrobangla"] },
  { id: "degree_pass", label: "Degree (Pass Course)", hint: "Eligible for Primary Teacher, NSI & NTRCA School", icon: faChalkboardUser, suggest: ["primary-teacher", "ntrca", "nsi"] },
  { id: "other", label: "HSC or Diploma", hint: "Higher Secondary or Technical (Primary, Petrobangla SAE, NSI)", icon: faUser, suggest: ["primary-teacher", "petrobangla", "nsi"] },
]

const AUTO_NEXT_MS = 350

function Choice({ active, onClick, children, className }) {
  return (
    <button
      type="button"
      onClick={onClick}
      aria-pressed={active}
      className={cn(
        "tap flex w-full items-center gap-3 rounded-2xl border bg-card p-4 text-left transition-colors",
        active ? "border-primary bg-secondary/60 ring-1 ring-primary" : "hover:border-primary/40",
        className
      )}
    >
      {children}
      <span className={cn("ml-auto grid size-6 shrink-0 place-items-center rounded-full border text-xs", active && "border-primary bg-primary text-primary-foreground")}>
        {active && <FontAwesomeIcon icon={faCheck} />}
      </span>
    </button>
  )
}

export default function Onboarding() {
  const { set, lang, user, L } = useApp()
  const nav = useNavigate()
  const location = useLocation()
  const returnTo = location.state?.from
  // Coming from "University admission portal" in the menu: start straight at the admission questions.
  const startTrack = location.state?.track ?? ""
  const [step, setStep] = useState(() => (location.state?.track ? 1 : 0))
  const [furthest, setFurthest] = useState(() => (location.state?.track ? 1 : 0)) // furthest step reached, so users can go forward again after going back
  const autoNext = useRef(null)
  useEffect(() => () => clearTimeout(autoNext.current), [])
  const goTo = (n) => {
    clearTimeout(autoNext.current)
    setStep(n)
    setFurthest((f) => Math.max(f, n))
    window.scrollTo({ top: 0 })
  }
  const [form, setForm] = useState({
    track: startTrack,
    education: "",
    targets: [],
    main: "",
    date: "2027-03-15",
    hours: 3,
    lang,
    group: user?.admission?.group ?? "",
    hscYear: user?.admission?.hsc_year ?? new Date().getFullYear(),
    uniTargets: user?.admission?.targets ?? [],
  })
  const up = (p) => setForm((f) => ({ ...f, ...p }))
  const thisYear = new Date().getFullYear()
  // The universities and clusters of the admission portal (loaded when needed).
  const { data: institutionsData } = useApi(admissionApi.institutions, [], { enabled: form.track === "university", key: "admission-institutions" })
  const institutions = institutionsData?.data ?? []

  // First question for everyone: a government job, or a public university admission test.
  const trackStep = {
    title: L("What are you preparing for?", "আপনি কিসের প্রস্তুতি নিচ্ছেন?"),
    sub: L("We'll open the portal made for it. You can switch any time.", "সেই অনুযায়ী আপনার পোর্টাল খুলবে। পরে যেকোনো সময় পরিবর্তন করা যাবে।"),
    ok: !!form.track,
    body: (
      <div className="space-y-3">
        {[
          { id: "job", icon: faBuildingColumns, title: L("Government job preparation", "সরকারি চাকরির প্রস্তুতি"), hint: L("BCS, bank, primary teacher, NTRCA, NSI and more", "বিসিএস, ব্যাংক, প্রাথমিক শিক্ষক, এনটিআরসিএ, এনএসআই ও আরও") },
          { id: "university", icon: faGraduationCap, title: L("Public university admission", "পাবলিক বিশ্ববিদ্যালয় ভর্তি প্রস্তুতি"), hint: L("DU, GST cluster, RU, CU, JU, engineering, medical and more", "ঢাবি, গুচ্ছ, রাবি, চবি, জাবি, প্রকৌশল, মেডিকেল ও আরও") },
        ].map((o) => (
          <Choice
            key={o.id}
            active={form.track === o.id}
            onClick={() => {
              up({ track: o.id })
              clearTimeout(autoNext.current)
              autoNext.current = setTimeout(() => goTo(1), AUTO_NEXT_MS)
            }}
          >
            <IconBox tone="primary">
              <FontAwesomeIcon icon={o.icon} />
            </IconBox>
            <span>
              <span className="block font-semibold">{o.title}</span>
              <span className="text-sm text-muted-foreground">{o.hint}</span>
            </span>
          </Choice>
        ))}
      </div>
    ),
  }

  const languageChoice = (
    <div>
      <p className="mb-2 text-sm font-medium">{L("App language", "অ্যাপের ভাষা")}</p>
      <div className="grid grid-cols-2 gap-2">
        {[
          ["bn", "বাংলা"],
          ["en", "English"],
        ].map(([v, l]) => (
          <button key={v} onClick={() => up({ lang: v })} className={cn("h-12 rounded-xl border bg-card font-semibold", form.lang === v && "border-primary bg-primary text-primary-foreground")}>
            {l}
          </button>
        ))}
      </div>
    </div>
  )

  const uniSteps = [
    {
      title: L("Which HSC group are you in?", "এইচএসসিতে আপনার বিভাগ কোনটি?"),
      sub: L("Your group decides your admission units and subjects.", "বিভাগ অনুযায়ী আপনার ভর্তি ইউনিট ও বিষয় ঠিক হয়।"),
      ok: !!form.group,
      body: (
        <div className="space-y-3">
          {hscGroups.map((g) => (
            <Choice
              key={g.id}
              active={form.group === g.id}
              onClick={() => {
                up({ group: g.id, uniTargets: form.uniTargets.length ? form.uniTargets : suggestedTargets(g.id) })
                clearTimeout(autoNext.current)
                autoNext.current = setTimeout(() => goTo(2), AUTO_NEXT_MS)
              }}
            >
              <IconBox tone="primary">
                <FontAwesomeIcon icon={faGraduationCap} />
              </IconBox>
              <span>
                <span className="block font-semibold">{L(...g.name)}</span>
                <span className="text-sm text-muted-foreground">{L(...g.hint)}</span>
              </span>
            </Choice>
          ))}
        </div>
      ),
    },
    {
      title: L("When is your HSC exam?", "আপনার এইচএসসি পরীক্ষা কোন সালে?"),
      sub: L("Admission tests usually follow a few months after the HSC result.", "সাধারণত এইচএসসির ফলের কয়েক মাস পর ভর্তি পরীক্ষা হয়।"),
      ok: !!form.hscYear,
      body: (
        <div className="grid grid-cols-2 gap-2">
          {[thisYear - 1, thisYear, thisYear + 1, thisYear + 2].map((y) => (
            <button key={y} onClick={() => up({ hscYear: y })} className={cn("h-14 rounded-xl border bg-card text-lg font-semibold", form.hscYear === y && "border-primary bg-primary text-primary-foreground")}>
              {localDigits(y)}
            </button>
          ))}
        </div>
      ),
    },
    {
      title: L("Which universities are you aiming for?", "কোন বিশ্ববিদ্যালয়ে ভর্তির লক্ষ্য?"),
      sub: L("Pick all that apply. You can change them later.", "যতগুলো প্রযোজ্য বেছে নিন। পরে পরিবর্তন করা যাবে।"),
      ok: form.uniTargets.length > 0,
      body: (
        <div className="space-y-3">
          {!institutions.length && <p className="text-sm text-muted-foreground">{L("Loading universities…", "বিশ্ববিদ্যালয়ের তালিকা আসছে…")}</p>}
          {/* Universities that usually take the student's group come first; the rest stay selectable (advice only). */}
          {[...institutions].sort((a, b) => Number(fitsGroup(b, form.group)) - Number(fitsGroup(a, form.group))).map((t) => {
            const on = form.uniTargets.includes(t.code)
            return (
              <Choice key={t.code} active={on} onClick={() => up({ uniTargets: on ? form.uniTargets.filter((x) => x !== t.code) : [...form.uniTargets, t.code] })}>
                <IconBox tone="primary">
                  <FontAwesomeIcon icon={t.admission_type === "cluster" ? faLayerGroup : faBuildingColumns} />
                </IconBox>
                <span className="min-w-0">
                  <span className="block font-semibold">{institutionName(t, L)}</span>
                  {!fitsGroup(t, form.group) && <span className="text-xs text-muted-foreground">{L("Usually for other groups — check the circular", "সাধারণত অন্য বিভাগের জন্য — বিজ্ঞপ্তি দেখে নিন")}</span>}
                </span>
              </Choice>
            )
          })}
        </div>
      ),
    },
    {
      title: L("Your study time", "আপনার পড়ার সময়"),
      sub: L("You can change this any time.", "যেকোনো সময় পরিবর্তন করা যাবে।"),
      ok: true,
      body: (
        <div className="space-y-6">
          <div>
            <p className="mb-2 text-sm font-medium">{L("Hours you can study per day", "প্রতিদিন কত ঘণ্টা পড়তে পারবেন")}</p>
            <div className="grid grid-cols-5 gap-2">
              {[1, 2, 3, 4, 6].map((h) => (
                <button key={h} onClick={() => up({ hours: h })} className={cn("h-12 rounded-xl border bg-card font-semibold", form.hours === h && "border-primary bg-primary text-primary-foreground")}>
                  {h}
                  {h === 6 ? "+" : ""}h
                </button>
              ))}
            </div>
          </div>
          {languageChoice}
        </div>
      ),
    },
    {
      title: L("All set! Your admission portal is ready", "সব প্রস্তুত! আপনার ভর্তি পোর্টাল তৈরি"),
      sub: L("Admission notices, your subjects and your target universities in one place.", "ভর্তি বিজ্ঞপ্তি, আপনার বিষয় ও লক্ষ্যের বিশ্ববিদ্যালয় এক জায়গায়।"),
      ok: true,
      body: (
        <div className="rounded-2xl border bg-card p-6 text-center">
          <div className="mx-auto grid size-16 place-items-center rounded-2xl bg-primary/10 text-2xl text-primary">
            <FontAwesomeIcon icon={faGraduationCap} />
          </div>
          <p className="mt-4 text-lg font-bold">
            {L(...(groupById(form.group)?.name ?? ["", ""]))} · {L("HSC", "এইচএসসি")} {localDigits(form.hscYear)}
          </p>
          <p className="mt-1 text-sm text-muted-foreground">{form.uniTargets.map((code) => institutions.find((t) => t.code === code)).filter(Boolean).map((t) => institutionName(t, L, true)).join(" · ")}</p>
          <ul className="mx-auto mt-4 max-w-xs space-y-2 text-left text-sm text-muted-foreground">
            <li>✓ {L("Admission circulars, dates and results", "ভর্তি বিজ্ঞপ্তি, তারিখ ও ফলাফল")}</li>
            <li>✓ {L("Subjects of your units", "আপনার ইউনিটের বিষয়")}</li>
            <li>✓ {L("Official admission sites of your targets", "লক্ষ্যের বিশ্ববিদ্যালয়ের অফিসিয়াল ভর্তি সাইট")}</li>
          </ul>
        </div>
      ),
    },
  ]

  const jobSteps = [
    {
      title: "What's your education?",
      sub: "We'll suggest exams that fit you.",
      ok: !!form.education,
      body: (
        <div className="space-y-3">
          {educations.map((e) => (
            <Choice
              key={e.id}
              active={form.education === e.id}
              onClick={() => {
                const changed = form.education !== e.id
                up(changed ? { education: e.id, targets: e.suggest, main: e.suggest[0] } : {})
                clearTimeout(autoNext.current)
                autoNext.current = setTimeout(() => goTo(2), AUTO_NEXT_MS)
              }}
            >
              <IconBox tone="primary">
                <FontAwesomeIcon icon={e.icon} />
              </IconBox>
              <span>
                <span className="block font-semibold">{e.label}</span>
                <span className="text-sm text-muted-foreground">{e.hint}</span>
              </span>
            </Choice>
          ))}
        </div>
      ),
    },
    {
      title: "Which exams are you preparing for?",
      sub: "Pick all that apply, then tap ★ on your main target.",
      ok: form.targets.length > 0 && form.main,
      body: (
        <div className="space-y-3">
          {exams.map((e) => {
            const on = form.targets.includes(e.slug)
            return (
              <div key={e.slug} className="relative">
                <Choice
                  active={on}
                  onClick={() => {
                    const targets = on ? form.targets.filter((x) => x !== e.slug) : [...form.targets, e.slug]
                    up({ targets, main: targets.includes(form.main) ? form.main : targets[0] || "" })
                  }}
                  className="pr-24"
                >
                  <IconBox tone={e.color}>
                    <Icon name={e.icon} />
                  </IconBox>
                  <span className="min-w-0">
                    <span className="block truncate font-semibold">{e.name}</span>
                    <span className="text-sm text-muted-foreground">{e.comingSoon ? "Alerts now · prep soon" : "Full preparation"}</span>
                  </span>
                </Choice>
                {on && (
                  <button
                    onClick={() => up({ main: e.slug })}
                    className={cn(
                      "absolute top-1/2 right-14 grid size-8 -translate-y-1/2 place-items-center rounded-full text-sm",
                      form.main === e.slug ? "bg-warning/20 text-[oklch(0.55_0.13_70)]" : "text-muted-foreground hover:bg-muted"
                    )}
                    aria-label={`Make ${e.name} main target`}
                  >
                    <FontAwesomeIcon icon={faStar} />
                  </button>
                )}
              </div>
            )
          })}
        </div>
      ),
    },
    {
      title: "Plan your preparation",
      sub: "We'll build a daily plan around this. You can change it any time.",
      ok: !!form.date,
      body: (
        <div className="space-y-6">
          <div>
            <label htmlFor="date" className="mb-2 block text-sm font-medium">Expected exam date</label>
            <Input id="date" type="date" value={form.date} onChange={(e) => up({ date: e.target.value })} className="h-12 rounded-xl text-base" />
            <p className="mt-1.5 text-xs text-muted-foreground">Not sure? Pick an estimate — we update it when the official date is announced.</p>
          </div>
          <div>
            <p className="mb-2 text-sm font-medium">Hours you can study per day</p>
            <div className="grid grid-cols-5 gap-2">
              {[1, 2, 3, 4, 6].map((h) => (
                <button
                  key={h}
                  onClick={() => up({ hours: h })}
                  className={cn("h-12 rounded-xl border bg-card font-semibold", form.hours === h && "border-primary bg-primary text-primary-foreground")}
                >
                  {h}{h === 6 ? "+" : ""}h
                </button>
              ))}
            </div>
          </div>
          <div>
            <p className="mb-2 text-sm font-medium">App language</p>
            <div className="grid grid-cols-2 gap-2">
              {[
                ["bn", "বাংলা"],
                ["en", "English"],
              ].map(([v, l]) => (
                <button key={v} onClick={() => up({ lang: v })} className={cn("h-12 rounded-xl border bg-card font-semibold", form.lang === v && "border-primary bg-primary text-primary-foreground")}>
                  {l}
                </button>
              ))}
            </div>
          </div>
        </div>
      ),
    },
    {
      title: "All set! Your preparation is ready",
      sub: "We've customized your target exams, syllabus, and study plan. Start with a quick 10-question practice — it takes about 5 minutes.",
      ok: true,
      body: (
        <div className="rounded-2xl border bg-card p-6 text-center">
          <div className="mx-auto grid size-16 place-items-center rounded-2xl bg-primary/10 text-2xl text-primary">
            <FontAwesomeIcon icon={faCheck} />
          </div>
          <p className="mt-4 text-lg font-bold">{exams.find((e) => e.slug === form.main)?.name || "BCS"} Preparation</p>
          <p className="mt-1 text-sm text-muted-foreground">Your personalized dashboard, question bank, and daily routine are configured.</p>
          <ul className="mx-auto mt-4 max-w-xs space-y-2 text-left text-sm text-muted-foreground">
            <li>✓ Full access to 10th–50th BCS question bank</li>
            <li>✓ Unlimited model tests with instant analysis</li>
            <li>✓ Daily streak & subject progress tracking</li>
          </ul>
        </div>
      ),
    },
  ]

  const steps = [trackStep, ...(form.track === "university" ? uniSteps : jobSteps)]
  const s = steps[step]
  // First action after sign-up is a short practice, not an empty dashboard.
  const done = (target) => {
    if (form.track === "university") {
      const admission = { group: form.group, hsc_year: form.hscYear, targets: form.uniTargets }
      set({ lang: form.lang, user: { ...user, track: "university", admission } })
      authApi
        .updateMe({ track: "university", admission })
        .then(({ data }) => set({ user: data }))
        .catch(() => {})
      nav(returnTo?.startsWith("/uni") ? returnTo : "/uni", { replace: true })
      return
    }

    const mainExam = form.main || "bcs-general"
    set({ followed: form.targets, mainExam, lang: form.lang, user: { ...user, track: "job" } })
    authApi
      .updateMe({ main_exam: mainExam, track: "job" })
      .then(({ data }) => set({ user: data }))
      .catch(() => {})
    try {
      // Pre-fill the Study routine so users don't answer the same questions twice.
      const hours = Math.min(4, form.hours)
      localStorage.setItem(
        "bd3schools:plan:settings",
        JSON.stringify({ exam: mainExam, targetDate: form.date, dailyHours: hours, studyDays: [6, 0, 1, 2, 3, 4, 5], created: true })
      )
    } catch {}
    // Deep links (returnTo) win; otherwise start a 10-question warm-up or today's quiz.
    const first = target === "daily" ? "/daily" : `/app/practice/session?mode=drill&exam=${mainExam}&n=10`
    nav(returnTo || first, { replace: true })
  }

  return (
    <div className="flex min-h-dvh flex-col bg-background">
      <header className="pt-safe sticky top-0 z-10 bg-background">
        <div className="mx-auto flex h-14 max-w-lg items-center gap-3 px-4">
          <button
            onClick={() => (step ? goTo(step - 1) : nav("/"))}
            className="-ml-2 grid size-10 place-items-center rounded-full hover:bg-muted"
            aria-label="Previous step"
          >
            <FontAwesomeIcon icon={faArrowLeft} />
          </button>
          <Bar value={((step + 1) / steps.length) * 100} className="flex-1" />
          <span className="text-sm text-muted-foreground tabular-nums">
            {step + 1}/{steps.length}
          </span>
          <button
            onClick={() => goTo(step + 1)}
            disabled={step >= steps.length - 1 || step >= furthest || !s.ok}
            className="-mr-2 grid size-10 place-items-center rounded-full hover:bg-muted disabled:pointer-events-none disabled:opacity-0"
            aria-label="Next step"
          >
            <FontAwesomeIcon icon={faArrowRight} />
          </button>
        </div>
      </header>

      <main className="mx-auto w-full max-w-lg flex-1 px-4 pt-4 pb-32">
        <h1 className="text-2xl font-bold tracking-tight">{s.title}</h1>
        <p className="mt-1 mb-6 text-muted-foreground">{s.sub}</p>
        {s.body}
      </main>

      <footer className="pb-safe fixed inset-x-0 bottom-0 border-t bg-background/95 backdrop-blur">
        <div className="mx-auto flex max-w-lg gap-3 p-4">
          {step === steps.length - 1 ? (
            form.track === "university" ? (
              <Button className="h-12 w-full rounded-full text-base font-bold shadow-md" onClick={() => done()}>
                Go to Home / হোমপেজে যান →
              </Button>
            ) : (
              <div className="flex w-full flex-col gap-2">
                <Button className="h-12 w-full rounded-full text-base font-bold shadow-md" onClick={() => done("practice")}>
                  ১০টি প্রশ্নে প্রথম প্র্যাকটিস শুরু করুন →
                </Button>
                <button type="button" onClick={() => done("daily")} className="h-11 w-full rounded-full text-sm font-semibold text-primary hover:bg-primary/5">
                  অথবা আজকের কুইজ দিন
                </button>
              </div>
            )
          ) : (
            <Button className="h-12 w-full rounded-full text-base" disabled={!s.ok} onClick={() => goTo(step + 1)}>
              Continue
            </Button>
          )}
        </div>
      </footer>
    </div>
  )
}
