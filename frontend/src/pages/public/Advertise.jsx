import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faBriefcase,
  faGraduationCap,
  faUserGraduate,
  faImage,
  faPenNib,
  faBullhorn,
  faTrophy,
  faEnvelope,
  faHandshake,
  faPhone,
  faCircleCheck,
  faShieldHalved,
  faArrowRight,
  faChartLine,
} from "@fortawesome/free-solid-svg-icons"
import { Crumbs } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"
import { CONTACT_EMAIL } from "@/lib/site"
import { CONTACT_PHONE, CONTACT_PHONE_LINK } from "@/content/contact"
import { ADVERTISE } from "@/content/advertise"

const ICONS = {
  briefcase: faBriefcase,
  cap: faGraduationCap,
  user: faUserGraduate,
  image: faImage,
  pen: faPenNib,
  bullhorn: faBullhorn,
  trophy: faTrophy,
  envelope: faEnvelope,
  handshake: faHandshake,
}

const mailto = (L) => `mailto:${CONTACT_EMAIL}?subject=${encodeURIComponent(L("Advertising on bd3schools", "bd3schools-এ বিজ্ঞাপন"))}`

/** For brands: who visits bd3schools, the ad formats on offer, how a campaign works, our ad policy and how to reach us. */
export default function Advertise() {
  const { L, fmtDate } = useApp()
  const a = ADVERTISE

  useSeo({ title: a.seo, description: a.description })

  return (
    <div className="mx-auto max-w-5xl px-4 py-6 md:py-10">
      <Crumbs items={[[L(...a.title)]]} />

      {/* Hero */}
      <section className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0b1f3a] via-[#12325c] to-[#1b4f8a] px-6 py-10 text-white shadow-xl md:px-12 md:py-14">
        <div className="pointer-events-none absolute -top-24 -right-16 size-80 rounded-full bg-amber-400/15 blur-3xl" />
        <div className="pointer-events-none absolute -bottom-32 -left-20 size-80 rounded-full bg-sky-400/15 blur-3xl" />
        <span className="relative inline-flex items-center gap-2 rounded-full border border-amber-300/40 bg-amber-300/10 px-3 py-1 text-xs font-bold tracking-wide text-amber-200 uppercase">
          <span className="live-dot size-2 rounded-full bg-amber-300" style={{ "--glow": "#fcd34d" }} /> {L(...a.badge)}
        </span>
        <h1 className="relative mt-4 max-w-3xl text-[1.75rem] leading-tight font-extrabold md:text-[2.6rem]">{L(...a.tagline)}</h1>
        <p className="relative mt-4 max-w-3xl text-[0.98rem] leading-relaxed text-sky-50/85 md:text-lg">{L(...a.intro)}</p>
        <div className="relative mt-7 flex flex-wrap gap-3">
          <a href={`tel:${CONTACT_PHONE_LINK}`} className="inline-flex items-center gap-2 rounded-full bg-amber-400 px-5 py-2.5 font-bold text-[#0b1f3a] shadow-md transition hover:-translate-y-0.5 hover:bg-amber-300">
            <FontAwesomeIcon icon={faPhone} /> {CONTACT_PHONE}
          </a>
          {CONTACT_EMAIL && (
            <a href={mailto(L)} className="inline-flex items-center gap-2 rounded-full border border-white/40 bg-white/10 px-5 py-2.5 font-semibold backdrop-blur transition hover:bg-white/20">
              <FontAwesomeIcon icon={faEnvelope} /> {L("Email us", "ইমেইল করুন")}
            </a>
          )}
        </div>
      </section>

      {/* Audience numbers */}
      <div className="mx-auto -mt-6 grid max-w-3xl grid-cols-3 gap-3 px-2 md:px-6">
        {a.stats.map(([value, label]) => (
          <div key={label[0]} className="card relative rounded-2xl p-4 text-center shadow-md">
            <p className="text-2xl font-extrabold text-primary md:text-3xl">{value}</p>
            <p className="mt-0.5 text-xs font-medium text-muted-foreground md:text-sm">{L(...label)}</p>
          </div>
        ))}
      </div>
      <p className="mt-3 flex items-center justify-center gap-1.5 text-center text-xs text-muted-foreground">
        <FontAwesomeIcon icon={faChartLine} /> {L(...a.statsNote)}
      </p>

      {/* Who you reach */}
      <section className="mt-12">
        <h2 className="text-center text-2xl font-extrabold md:text-3xl">{L("Who you will reach", "কাদের কাছে পৌঁছাবেন")}</h2>
        <div className="mt-6 grid gap-4 md:grid-cols-3">
          {a.audience.map(([icon, name, text]) => (
            <div key={name[0]} className="card rounded-2xl p-5">
              <div className="grid size-11 place-items-center rounded-xl bg-primary/10 text-lg text-primary">
                <FontAwesomeIcon icon={ICONS[icon]} />
              </div>
              <h3 className="mt-3 font-bold">{L(...name)}</h3>
              <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{L(...text)}</p>
            </div>
          ))}
        </div>
      </section>

      {/* Ad formats */}
      <section className="mt-12 rounded-3xl bg-secondary/60 p-6 md:p-9">
        <h2 className="text-2xl font-extrabold">{L("Advertising options", "বিজ্ঞাপনের ধরন")}</h2>
        <div className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {a.formats.map(([icon, name, text]) => (
            <div key={name[0]} className="card group rounded-2xl p-5 transition hover:-translate-y-0.5 hover:border-amber-400/60 hover:shadow-lg">
              <div className="grid size-11 place-items-center rounded-xl bg-amber-400/15 text-lg text-amber-600 transition group-hover:bg-amber-400 group-hover:text-[#0b1f3a]">
                <FontAwesomeIcon icon={ICONS[icon]} />
              </div>
              <h3 className="mt-3 font-bold">{L(...name)}</h3>
              <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{L(...text)}</p>
            </div>
          ))}
        </div>
      </section>

      {/* Ideal for */}
      <section className="mt-12">
        <h2 className="text-2xl font-extrabold">{L("A great fit for", "যাদের জন্য উপযুক্ত")}</h2>
        <ul className="mt-5 flex flex-wrap gap-2.5">
          {a.idealFor.map((item) => (
            <li key={item[0]} className="inline-flex items-center gap-2 rounded-full border bg-card px-4 py-2 text-sm font-medium shadow-sm">
              <FontAwesomeIcon icon={faCircleCheck} className="text-emerald-600" /> {L(...item)}
            </li>
          ))}
        </ul>
      </section>

      {/* How it works */}
      <section className="mt-12">
        <h2 className="text-2xl font-extrabold">{L("How it works", "কীভাবে কাজ করে")}</h2>
        <ol className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {a.steps.map(([name, text], i) => (
            <li key={name[0]} className="card rounded-2xl p-5">
              <span className="grid size-9 place-items-center rounded-full bg-[#12325c] text-sm font-bold text-white">{i + 1}</span>
              <h3 className="mt-3 font-bold">{L(...name)}</h3>
              <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{L(...text)}</p>
            </li>
          ))}
        </ol>
      </section>

      {/* Ad policy */}
      <section className="mt-12">
        <h2 className="text-2xl font-extrabold">{L("Our advertising policy", "আমাদের বিজ্ঞাপন নীতি")}</h2>
        <div className="mt-5 grid gap-4 md:grid-cols-2">
          {a.policy.map((rule) => (
            <div key={rule[0]} className="card flex gap-3 rounded-2xl border-l-4 border-l-emerald-500 p-5">
              <FontAwesomeIcon icon={faShieldHalved} className="mt-1 text-lg text-emerald-600" />
              <p className="text-sm leading-relaxed text-foreground/85">{L(...rule)}</p>
            </div>
          ))}
        </div>
      </section>

      {/* Contact */}
      <section id="contact" className="mt-12 overflow-hidden rounded-3xl bg-gradient-to-br from-[#0b1f3a] to-[#1b4f8a] p-6 text-center text-white shadow-xl md:p-10">
        <h2 className="text-2xl font-extrabold md:text-3xl">{L("Let's plan your campaign", "চলুন আপনার ক্যাম্পেইন সাজাই")}</h2>
        <p className="mx-auto mt-2 max-w-xl text-sky-50/85">{L(...a.cta)}</p>
        <div className="mx-auto mt-7 grid max-w-2xl gap-3 sm:grid-cols-2">
          <a href={`tel:${CONTACT_PHONE_LINK}`} className="flex items-center gap-3 rounded-2xl bg-white p-4 text-left text-[#0b1f3a] shadow-md transition hover:-translate-y-0.5">
            <span className="grid size-12 shrink-0 place-items-center rounded-xl bg-amber-400 text-lg"><FontAwesomeIcon icon={faPhone} /></span>
            <span className="min-w-0">
              <span className="block text-xs font-medium text-slate-500">{L("Call us", "ফোন করুন")}</span>
              <span className="block text-lg font-extrabold">{CONTACT_PHONE}</span>
            </span>
          </a>
          {CONTACT_EMAIL && (
            <a href={mailto(L)} className="flex items-center gap-3 rounded-2xl bg-white p-4 text-left text-[#0b1f3a] shadow-md transition hover:-translate-y-0.5">
              <span className="grid size-12 shrink-0 place-items-center rounded-xl bg-sky-100 text-lg text-[#1b4f8a]"><FontAwesomeIcon icon={faEnvelope} /></span>
              <span className="min-w-0">
                <span className="block text-xs font-medium text-slate-500">{L("Email us", "ইমেইল করুন")}</span>
                <span className="block truncate text-lg font-extrabold">{CONTACT_EMAIL}</span>
              </span>
            </a>
          )}
        </div>
        <a href={mailto(L)} className="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-amber-200 hover:underline">
          {L("Request a quote", "মূল্য জানতে চান")} <FontAwesomeIcon icon={faArrowRight} />
        </a>
      </section>

      <p className="mt-6 text-center text-xs text-muted-foreground">
        {L("Last updated", "সর্বশেষ হালনাগাদ")}: {fmtDate(a.updated, { day: "numeric", month: "long", year: "numeric" })}
      </p>
    </div>
  )
}
