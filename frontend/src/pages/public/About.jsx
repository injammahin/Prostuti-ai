import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faBookOpen,
  faStopwatch,
  faBullhorn,
  faEarthAsia,
  faGraduationCap,
  faBolt,
  faShieldHalved,
  faEnvelope,
  faArrowRight,
  faCircleCheck,
  faChevronDown,
  faStar,
} from "@fortawesome/free-solid-svg-icons"
import { faFacebook, faLinkedin } from "@fortawesome/free-brands-svg-icons"
import { Crumbs } from "@/components/shared"
import ReviewsSlider from "@/components/ReviewsSlider"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"
import { CONTACT_EMAIL, FACEBOOK_URL } from "@/lib/site"
import { ABOUT, PAGES, UPDATED } from "@/content/legal"

const ICONS = { book: faBookOpen, timer: faStopwatch, bell: faBullhorn, globe: faEarthAsia, cap: faGraduationCap, bolt: faBolt }

/** Who we are, what the site offers, how answers are checked, our promises, FAQ and contact. */
export default function About() {
  const { L, fmtDate } = useApp()
  const { title, seo, description, sections } = PAGES.about
  const verify = sections.find(([heading]) => heading === "How we verify answers")
  const { launch, founder, team } = ABOUT

  useSeo({ title: seo, description })

  return (
    <div className="mx-auto max-w-5xl px-4 py-6 md:py-10">
      <Crumbs items={[[L(...title)]]} />

      {/* Hero */}
      <section className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#123f6b] via-[#1b63a8] to-[#2b86c9] px-6 py-10 text-white shadow-xl md:px-12 md:py-14">
        <div className="pointer-events-none absolute -top-24 -right-20 size-72 rounded-full bg-white/10 blur-2xl" />
        <div className="pointer-events-none absolute -bottom-28 -left-16 size-72 rounded-full bg-sky-300/20 blur-3xl" />
        <p className="relative text-sm font-semibold tracking-wide text-sky-100 uppercase">{L(...title)}</p>
        <h1 className="relative mt-2 max-w-3xl text-[1.7rem] leading-tight font-extrabold md:text-[2.5rem]">{L(...ABOUT.tagline)}</h1>
        <p className="relative mt-4 max-w-3xl text-[0.98rem] leading-relaxed text-sky-50/90 md:text-lg">{L(...ABOUT.intro)}</p>
        <div className="relative mt-7 flex flex-wrap gap-3">
          <Link to="/daily" className="inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 font-semibold text-[#123f6b] shadow-md transition hover:-translate-y-0.5">
            {L("Try today's free quiz", "আজকের ফ্রি কুইজ দিন")} <FontAwesomeIcon icon={faArrowRight} />
          </Link>
          <Link to="/admission" className="inline-flex items-center gap-2 rounded-full border border-white/40 bg-white/10 px-5 py-2.5 font-semibold backdrop-blur transition hover:bg-white/20">
            <FontAwesomeIcon icon={faGraduationCap} /> {L("University admission", "বিশ্ববিদ্যালয় ভর্তি")}
          </Link>
        </div>
      </section>

      {/* Highlights */}
      <div className="-mt-6 grid grid-cols-2 gap-3 px-2 md:grid-cols-4 md:px-6">
        {ABOUT.highlights.map(([big, small]) => (
          <div key={big[0]} className="card relative rounded-2xl p-4 text-center shadow-md">
            <p className="text-lg font-extrabold text-primary md:text-xl">{L(...big)}</p>
            <p className="mt-0.5 text-xs text-muted-foreground md:text-sm">{L(...small)}</p>
          </div>
        ))}
      </div>

      {/* New: university admission */}
      <section className="mt-10 overflow-hidden rounded-3xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-amber-50 p-6 md:p-9 dark:border-emerald-900 dark:from-emerald-950/40 dark:via-card dark:to-amber-950/20">
        <div className="flex flex-col gap-6 md:flex-row md:items-center">
          <div className="grid size-16 shrink-0 place-items-center rounded-2xl bg-emerald-600 text-2xl text-white shadow-lg">
            <FontAwesomeIcon icon={faGraduationCap} />
          </div>
          <div className="min-w-0 flex-1">
            <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-400 px-2.5 py-0.5 text-xs font-bold text-amber-950">
              <FontAwesomeIcon icon={faStar} /> {L("NEW", "নতুন")}
            </span>
            <h2 className="mt-2 text-xl font-extrabold md:text-2xl">{L(...launch.title)}</h2>
            <p className="mt-2 leading-relaxed text-foreground/80">{L(...launch.text)}</p>
            <ul className="mt-3 flex flex-wrap gap-2">
              {launch.points.map((p) => (
                <li key={p[0]} className="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 text-sm font-medium shadow-sm dark:bg-card">
                  <FontAwesomeIcon icon={faCircleCheck} className="text-emerald-600" /> {L(...p)}
                </li>
              ))}
            </ul>
          </div>
          <Link to={launch.link[0]} className="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-emerald-600 px-5 py-3 font-semibold text-white shadow-md transition hover:bg-emerald-700">
            {L(...launch.link[1])} <FontAwesomeIcon icon={faArrowRight} />
          </Link>
        </div>
      </section>

      {/* What you get */}
      <section className="mt-12">
        <h2 className="text-center text-2xl font-extrabold md:text-3xl">{L("What you get, for free", "যা পাবেন, সম্পূর্ণ ফ্রি")}</h2>
        <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {ABOUT.offers.map(([icon, name, text, to]) => (
            <Link key={to} to={to} className="card group rounded-2xl p-5 transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-lg">
              <div className="grid size-11 place-items-center rounded-xl bg-primary/10 text-lg text-primary transition group-hover:bg-primary group-hover:text-white">
                <FontAwesomeIcon icon={ICONS[icon]} />
              </div>
              <h3 className="mt-3 font-bold">{L(...name)}</h3>
              <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{L(...text)}</p>
            </Link>
          ))}
        </div>
      </section>

      {/* Who is behind it */}
      <section className="mt-12">
        <h2 className="text-2xl font-extrabold">{L("Who is behind bd3schools", "bd3schools-এর পেছনে কে")}</h2>
        <div className="card mt-5 flex flex-col items-center gap-6 rounded-3xl p-6 text-center md:flex-row md:items-start md:p-8 md:text-left">
          <img
            src={founder.photo}
            alt={founder.name}
            width="160"
            height="160"
            loading="lazy"
            className="size-36 shrink-0 rounded-3xl object-cover shadow-lg ring-4 ring-primary/15 md:size-40"
          />
          <div className="min-w-0">
            <h3 className="text-xl font-extrabold">{founder.name}</h3>
            <p className="mt-0.5 font-semibold text-primary">{L(...founder.role)}</p>
            <p className="mt-3 leading-relaxed text-foreground/80">{L(...founder.bio)}</p>
            <a
              href={founder.linkedin}
              target="_blank"
              rel="noreferrer"
              className="mt-4 inline-flex items-center gap-2 rounded-full bg-[#0a66c2] px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-[#004182]"
            >
              <FontAwesomeIcon icon={faLinkedin} /> {L("View on LinkedIn", "লিংকডইনে দেখুন")}
            </a>
          </div>
        </div>
      </section>

      {/* The team: each member's card is what article bylines link to */}
      <section className="mt-12" id="team">
        <h2 className="text-2xl font-extrabold">{L("Our team", "আমাদের টিম")}</h2>
        <p className="mt-2 text-muted-foreground">
          {L("The people who write, check and design everything on bd3schools.", "যাঁরা bd3schools-এর সবকিছু লেখেন, যাচাই করেন ও ডিজাইন করেন।")}{" "}
          <Link to="/editorial-policy" className="font-semibold text-primary hover:underline">{L("How we write and check content →", "আমরা কীভাবে লিখি ও যাচাই করি →")}</Link>
        </p>
        <div className="mt-5 grid gap-4 sm:grid-cols-2">
          {team.map((member) => (
            <article key={member.slug} id={`team-${member.slug}`} className="card flex scroll-mt-24 gap-4 p-5">
              {member.photo ? (
                <img src={member.photo} alt={member.name} width="56" height="56" loading="lazy" className="size-14 shrink-0 rounded-2xl object-cover" />
              ) : (
                <span className="grid size-14 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-primary to-sky-500 text-xl font-extrabold text-white" aria-hidden="true">{member.name.charAt(0)}</span>
              )}
              <div className="min-w-0">
                <h3 className="font-extrabold">{member.name}</h3>
                <p className="text-sm font-semibold text-primary">{L(...member.role)}</p>
                <p className="mt-2 text-sm leading-relaxed text-foreground/80">{L(...member.bio)}</p>
              </div>
            </article>
          ))}
        </div>
      </section>

      {/* How we verify answers */}
      {verify && (
        <section className="mt-12 rounded-3xl bg-secondary/60 p-6 md:p-9">
          <h2 className="text-2xl font-extrabold">{L(verify[0], verify[1])}</h2>
          <ol className="mt-5 grid gap-4 md:grid-cols-2">
            {verify[2].map(([en, bn], i) => (
              <li key={en} className="card flex gap-3 rounded-2xl p-4">
                <span className="grid size-8 shrink-0 place-items-center rounded-full bg-primary text-sm font-bold text-white">{i + 1}</span>
                <p className="text-[0.95rem] leading-relaxed text-foreground/85">{L(en, bn)}</p>
              </li>
            ))}
          </ol>
        </section>
      )}

      {/* Our promises */}
      <section className="mt-12">
        <h2 className="text-2xl font-extrabold">{L("Our promises to you", "আপনার প্রতি আমাদের প্রতিশ্রুতি")}</h2>
        <div className="mt-5 grid gap-4 md:grid-cols-2">
          {ABOUT.promises.map(([head, text]) => (
            <div key={head[0]} className="card flex gap-3 rounded-2xl border-l-4 border-l-emerald-500 p-5">
              <FontAwesomeIcon icon={faShieldHalved} className="mt-1 text-lg text-emerald-600" />
              <div>
                <h3 className="font-bold">{L(...head)}</h3>
                <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{L(...text)}</p>
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* FAQ */}
      <section className="mt-12">
        <h2 className="text-2xl font-extrabold">{L("Common questions", "সাধারণ জিজ্ঞাসা")}</h2>
        <div className="mt-5 space-y-3">
          {ABOUT.faq.map(([q, a]) => (
            <details key={q[0]} className="card group rounded-2xl p-5 open:shadow-md">
              <summary className="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold">
                {L(...q)}
                <FontAwesomeIcon icon={faChevronDown} className="text-sm text-muted-foreground transition group-open:rotate-180" />
              </summary>
              <p className="mt-3 leading-relaxed text-foreground/80">{L(...a)}</p>
            </details>
          ))}
        </div>
      </section>

      <ReviewsSlider className="mt-12" />

      {/* Contact */}
      <section className="mt-12 rounded-3xl border bg-card p-6 text-center md:p-10">
        <h2 className="text-2xl font-extrabold">{L("Talk to us", "আমাদের সঙ্গে যোগাযোগ")}</h2>
        <p className="mx-auto mt-2 max-w-xl text-muted-foreground">
          {L("Questions, a wrong answer, or an idea for the site? We read every message.", "প্রশ্ন, ভুল উত্তর বা নতুন কোনো আইডিয়া? প্রতিটি বার্তা আমরা পড়ি।")}
        </p>
        <div className="mx-auto mt-6 grid max-w-3xl gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {CONTACT_EMAIL && (
            <a href={`mailto:${CONTACT_EMAIL}`} className="flex items-center gap-3 rounded-2xl border p-4 text-left transition hover:border-primary/40 hover:shadow-md">
              <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary"><FontAwesomeIcon icon={faEnvelope} /></span>
              <span className="min-w-0">
                <span className="block text-xs text-muted-foreground">{L("Email", "ইমেইল")}</span>
                <span className="block truncate font-semibold">{CONTACT_EMAIL}</span>
              </span>
            </a>
          )}
          {FACEBOOK_URL && (
            <a href={FACEBOOK_URL} target="_blank" rel="noreferrer" className="flex items-center gap-3 rounded-2xl border p-4 text-left transition hover:border-[#1877f2]/40 hover:shadow-md">
              <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-[#1877f2]/10 text-lg text-[#1877f2]"><FontAwesomeIcon icon={faFacebook} /></span>
              <span className="min-w-0">
                <span className="block text-xs text-muted-foreground">Facebook</span>
                <span className="block font-semibold">{L("bd3schools page", "bd3schools পেজ")}</span>
              </span>
            </a>
          )}
          <Link to="/advertise" className="flex items-center gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-left transition hover:border-amber-400 hover:shadow-md dark:border-amber-800 dark:bg-amber-950/30">
            <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-amber-400 text-[#0b1f3a]"><FontAwesomeIcon icon={faBullhorn} /></span>
            <span className="min-w-0">
              <span className="block text-xs text-muted-foreground">{L("For brands", "ব্র্যান্ডের জন্য")}</span>
              <span className="block font-semibold">{L("Advertise with us", "বিজ্ঞাপন দিন")}</span>
            </span>
          </Link>
        </div>
        <Link to="/contact" className="mt-5 inline-block text-sm font-semibold text-primary hover:underline">
          {L("Report a wrong answer →", "ভুল উত্তর জানান →")}
        </Link>
      </section>

      <p className="mt-6 text-center text-xs text-muted-foreground">
        {L("Last updated", "সর্বশেষ হালনাগাদ")}: {fmtDate(UPDATED, { day: "numeric", month: "long", year: "numeric" })}
      </p>
    </div>
  )
}
