import { lazy, useEffect, useState, Suspense } from "react"
import AnnouncementBar from "@/components/AnnouncementBar"
import { PageLoader } from "@/components/Loaders"
import { Link, NavLink, Outlet, useLocation } from "react-router"
import AdSlot from "@/components/AdSlot"
import { FeedbackButton, PageHelpful, ProReviewPrompt, ReviewPopup } from "@/components/Feedback"
import { PushPrompt, openPushSettings } from "@/components/PushPrompt"
import { InstallBanner, InstallButton } from "@/components/InstallApp"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBars, faArrowRight, faEnvelope, faChevronDown } from "@fortawesome/free-solid-svg-icons"
import { faFacebook } from "@fortawesome/free-brands-svg-icons"
import { Button } from "@/components/ui/button"
import { Logo } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import ServerContent from "@/components/ServerContent"
import { useLazy } from "@/components/use-lazy"
import { firstPageDone, firstPageWaiting, pageAddress, serverPage } from "@/lib/server-page"
import { CONTACT_EMAIL, FACEBOOK_URL } from "@/lib/site"
import { cn } from "@/lib/utils"
import LiveExamPopup from "@/components/LiveExamPopup"
import { useLiveQuietTime } from "@/lib/live-window"

const ProPopup = lazy(() => import("@/components/ProPopup"))

// Loaded after the page: not needed to show it.
const StickyAiChat = lazy(() => import("@/components/StickyAiChat"))
const GuestNewsletter = lazy(() => import("@/components/GuestNewsletter"))
const GoogleOneTap = lazy(() => import("@/components/GoogleOneTap"))

const socials = [
  ["Facebook", faFacebook, FACEBOOK_URL],
  ...(CONTACT_EMAIL ? [["Email", faEnvelope, `mailto:${CONTACT_EMAIL}`]] : []),
]

/** Header links; the practice ones sit together in one dropdown. The blog is in the footer. */
const practiceLinks = [
  ["/daily", "dailyQuiz"],
  ["/model-tests", "tests"],
  ["/live-exams", "liveExams"],
]
const headerLinks = [
  ["/notices", "notices"],
  ["/current-affairs", "currentAffairs"],
  ["/admission", "admission"],
  ["/exams", "exams"],
  ["/bcs", "bcsPapers"],
]
/** The phone menu lists everything flat. */
const links = [...practiceLinks, ...headerLinks, ["/blog", "blog"]]

const navLinkClass = ({ isActive }) =>
  cn(
    "relative shrink-0 rounded-full px-3 py-2 text-sm font-semibold whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground 2xl:px-3.5",
    isActive && "text-primary after:absolute after:inset-x-3 after:-bottom-0.5 after:h-0.5 after:rounded-full after:bg-primary 2xl:after:inset-x-3.5"
  )

function PracticeMenu() {
  const { t, L } = useApp()
  const { pathname } = useLocation()
  const [open, setOpen] = useState(false)
  const active = practiceLinks.some(([to]) => pathname === to || pathname.startsWith(`${to}/`))

  useEffect(() => setOpen(false), [pathname])

  return (
    <div className="relative" onMouseEnter={() => setOpen(true)} onMouseLeave={() => setOpen(false)}>
      <button
        onClick={() => setOpen((o) => !o)}
        aria-expanded={open}
        className={cn(navLinkClass({ isActive: active }), "inline-flex items-center gap-1.5")}
      >
        {L("Practice", "অনুশীলন")}
        <FontAwesomeIcon icon={faChevronDown} className={cn("text-[10px] transition-transform", open && "rotate-180")} />
      </button>
      {open && (
        <div className="absolute top-full left-1/2 z-50 -translate-x-1/2 pt-2">
          <div className="min-w-48 rounded-2xl border bg-popover p-1.5 shadow-lg">
            {practiceLinks.map(([to, k]) => (
              <NavLink
                key={to}
                to={to}
                className={({ isActive }) =>
                  cn("block rounded-xl px-3 py-2 text-sm font-semibold whitespace-nowrap transition-colors hover:bg-muted", isActive ? "text-primary" : "text-muted-foreground hover:text-foreground")
                }
              >
                {t(k)}
              </NavLink>
            ))}
          </div>
        </div>
      )}
    </div>
  )
}

/** The phone menu's code comes when it is about to be opened. */
const loadMenu = () => import("@/components/MobileMenu")
const warmMenu = () => loadMenu().catch(() => {})

export function LangToggle({ className }) {
  const { lang, set } = useApp()
  return (
    <button
      onClick={() => set({ lang: lang === "en" ? "bn" : "en" })}
      className={cn("h-9 rounded-full border bg-card px-3.5 text-sm font-semibold transition-colors hover:border-primary/40 hover:text-primary", className)}
      aria-label="Switch language"
    >
      {lang === "en" ? "বাংলা" : "English"}
    </button>
  )
}

/** While a page's code loads: the content the server sent, or the usual placeholder. */
export function FirstPage() {
  const element = firstPageWaiting()
  useEffect(() => () => firstPageDone(), [])
  if (element) return <ServerContent element={element} />
  return <PageLoader className="mx-auto max-w-6xl px-4 py-8" />
}

export default function PublicLayout() {
  const { t, L, num, user, isGuest } = useApp()
  const liveQuiet = useLiveQuietTime()
  const [open, setOpen] = useState(false)
  const MobileMenu = useLazy(loadMenu, open, () => setOpen(false))
  const [scrolled, setScrolled] = useState(false)
  const { pathname, search } = useLocation()

  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname, search])
  useEffect(() => {
    const on = () => setScrolled(window.scrollY > 8)
    on()
    window.addEventListener("scroll", on, { passive: true })
    return () => window.removeEventListener("scroll", on)
  }, [])

  return (
    <div className="flex min-h-dvh flex-col bg-white dark:bg-background">
      <AnnouncementBar />
      <header
        className={cn(
          "pt-safe sticky top-0 z-40 transition-[background-color,box-shadow] duration-300",
          scrolled ? "bg-white/85 shadow-sm backdrop-blur-xl dark:bg-background/85" : "bg-transparent"
        )}
      >
        <div className="relative mx-auto flex h-16 max-w-6xl items-center gap-4 px-4 md:h-[4.5rem]">
          <Logo />
          <nav className="absolute left-1/2 hidden -translate-x-1/2 items-center gap-0.5 whitespace-nowrap xl:flex">
            <PracticeMenu />
            {headerLinks.map(([to, k]) => (
              <NavLink key={to} to={to} className={navLinkClass}>
                {t(k)}
              </NavLink>
            ))}
          </nav>
          <div className="ml-auto flex items-center gap-2">
            <LangToggle className="hidden sm:block" />
            <InstallButton />
            {user && !isGuest ? (
              <Button asChild className="h-10 px-5">
                <Link to="/app">
                  {t("dashboard")} <FontAwesomeIcon icon={faArrowRight} />
                </Link>
              </Button>
            ) : (
              <>
                <Button asChild className="btn-shine h-10 px-5">
                  <Link to="/login">{t("signIn")}</Link>
                </Button>
              </>
            )}
            <button className="grid size-10 place-items-center rounded-full hover:bg-muted xl:hidden" onPointerDown={warmMenu} onClick={() => setOpen(true)} aria-label="Open menu">
              <FontAwesomeIcon icon={faBars} />
            </button>
          </div>
        </div>
      </header>

      {MobileMenu && <MobileMenu open={open} onOpenChange={setOpen} links={links} />}

      {/* A full screen high from the start, so parts that load later never push a visible footer down. */}
      <main className="min-h-dvh flex-1">
        {/* The home hero pulls itself up under the header; z-10 keeps this slot on top of it, so the banner is never covered. */}
        <AdSlot key={`${pathname}-top`} className={pathname === "/" ? "z-10 mt-4" : "mt-4"} />
        <div key={pathname} className={pageAddress({ pathname, search }) === serverPage.path ? undefined : "rise"}>
          <Suspense fallback={<FirstPage />}>
            <Outlet />
          </Suspense>
        </div>
        {pathname !== "/" && <PageHelpful key={`${pathname}-helpful`} className="mt-10" />}
        <Suspense fallback={null}><GuestNewsletter className="mt-12" /></Suspense>
        <AdSlot key={`${pathname}-end`} />
      </main>
      {/* Friday 7:30–8:45 pm the live test popup is the only one. */}
      {liveQuiet ? (
        <LiveExamPopup />
      ) : (
        <>
          <Suspense fallback={null}><GoogleOneTap /></Suspense>
          <Suspense fallback={null}><ProPopup /></Suspense>
          <ReviewPopup />
          <ProReviewPrompt />
          <PushPrompt />
          <InstallBanner />
        </>
      )}
      <FeedbackButton />

      <footer className="mt-16 border-t border-border bg-white text-foreground dark:bg-card">
        <div className="mx-auto max-w-6xl px-4 py-12">
          <div className="grid gap-10 md:grid-cols-2 lg:grid-cols-12">
            <div className="lg:col-span-4">
              <Logo />
              <p className="mt-4 max-w-md text-sm leading-relaxed text-muted-foreground">
                {L(
                  "Prepare for Special BCS (Medical), BCS General, Petrobangla, NSI, NTRCA, Primary Assistant Teacher, and Bank jobs with adaptive practice, model tests, and verified notices. Free.",
                  "স্পেশাল বিসিএস (মেডিকেল), বিসিএস সাধারণ, পেট্রোবাংলা, এনএসআই, এনটিআরসিএ, প্রাথমিক শিক্ষক ও ব্যাংক পরীক্ষার প্রস্তুতি নিন অনুশীলন, মডেল টেস্ট ও যাচাইকৃত নোটিশের মাধ্যমে। সম্পূর্ণ ফ্রি।"
                )}
              </p>
              <div className="mt-5 flex items-center gap-3">
                {socials.map(([label, ic, url]) => (
                  <a
                    key={label}
                    href={url}
                    target={url.startsWith("mailto:") ? undefined : "_blank"}
                    rel={url.startsWith("mailto:") ? undefined : "noreferrer"}
                    aria-label={label}
                    className="grid size-9 place-items-center rounded-full border border-border text-muted-foreground transition-colors hover:border-primary/40 hover:text-primary"
                  >
                    <FontAwesomeIcon icon={ic} />
                  </a>
                ))}
                {CONTACT_EMAIL && (
                  <a
                    href={`mailto:${CONTACT_EMAIL}`}
                    className="text-sm font-medium text-muted-foreground transition-colors hover:text-primary hover:underline"
                  >
                    {CONTACT_EMAIL}
                  </a>
                )}
              </div>
            </div>

            <div className="text-sm lg:col-span-2">
              <p className="mb-3.5 font-semibold text-foreground">{L("Prepare", "প্রস্তুতি")}</p>
              <ul className="space-y-2.5 text-muted-foreground">
                <li><Link to="/admission" className="transition-colors hover:text-primary">{L("University admission", "বিশ্ববিদ্যালয় ভর্তি প্রস্তুতি")}</Link></li>
                <li><Link to="/bcs" className="transition-colors hover:text-primary">{L("BCS questions", "বিসিএস প্রশ্ন ও সমাধান")}</Link></li>
                <li><Link to="/exams/bcs-medical" className="transition-colors hover:text-primary">{L("Special BCS (Medical)", "স্পেশাল বিসিএস (মেডিকেল)")}</Link></li>
                <li><Link to="/exams/petrobangla" className="transition-colors hover:text-primary">{L("Petrobangla", "পেট্রোবাংলা")}</Link></li>
                <li><Link to="/exams/nsi" className="transition-colors hover:text-primary">{L("NSI Recruitment", "এনএসআই নিয়োগ")}</Link></li>
                <li><Link to="/ntrca" className="transition-colors hover:text-primary">{L("NTRCA", "এনটিআরসিএ")}</Link></li>
                <li><Link to="/primary-teacher" className="transition-colors hover:text-primary">{L("Primary Teacher", "প্রাথমিক শিক্ষক")}</Link></li>
                <li><Link to="/bank-jobs" className="transition-colors hover:text-primary">{L("Bank jobs", "ব্যাংক চাকরি")}</Link></li>
              </ul>
            </div>

            <div className="text-sm lg:col-span-2">
              <p className="mb-3.5 font-semibold text-foreground">{L("Tools & Practice", "টুলস ও অনুশীলন")}</p>
              <ul className="space-y-2.5 text-muted-foreground">
                <li><Link to="/model-tests" className="transition-colors hover:text-primary">{L("Model tests", "মডেল টেস্ট")}</Link></li>
                <li><Link to="/live-exams" className="transition-colors hover:text-primary">{L("Weekly live exams", "সাপ্তাহিক লাইভ পরীক্ষা")}</Link></li>
                <li><Link to="/daily" className="transition-colors hover:text-primary">{L("Daily quiz", "আজকের কুইজ")}</Link></li>
                <li><Link to="/photo-signature-resizer" className="transition-colors hover:text-primary">{L("Photo & signature resizer", "ছবি ও স্বাক্ষর রিসাইজার")}</Link></li>
                <li><Link to="/age-calculator" className="transition-colors hover:text-primary">{L("Age & eligibility calculator", "বয়স ও যোগ্যতা ক্যালকুলেটর")}</Link></li>
                <li><Link to="/bcs-topic-map" className="transition-colors hover:text-primary">{L("BCS topic frequency map", "বিসিএস টপিক ম্যাপ")}</Link></li>
                <li><Link to="/exams" className="transition-colors hover:text-primary">{L("Exam syllabus & marks", "সিলেবাস ও নম্বর বণ্টন")}</Link></li>
                <li><Link to="/calendar" className="transition-colors hover:text-primary">{L("Exam calendar", "পরীক্ষার ক্যালেন্ডার")}</Link></li>
              </ul>
            </div>

            <div className="text-sm lg:col-span-2">
              <p className="mb-3.5 font-semibold text-foreground">{L("Others", "অন্যান্য")}</p>
              <ul className="space-y-2.5 text-muted-foreground">
                <li><Link to="/ajker-tarikh" className="transition-colors hover:text-primary">{L("Today's date", "আজকের তারিখ")}</Link></li>
                <li><Link to="/holidays-2027" className="transition-colors hover:text-primary">{L("Holiday list 2027", "সরকারি ছুটির তালিকা ২০২৭")}</Link></li>
                <li><Link to="/calendar-2027" className="transition-colors hover:text-primary">{L("Calendar 2027", "ক্যালেন্ডার ২০২৭")}</Link></li>
                <li><Link to="/districts" className="transition-colors hover:text-primary">{L("64 districts", "৬৪ জেলার তথ্য")}</Link></li>
                <li><Link to="/study-abroad/en" className="transition-colors hover:text-primary">{L("Study abroad", "বিদেশে উচ্চশিক্ষা")}</Link></li>
                <li><Link to="/pdf-library" className="transition-colors hover:text-primary">{L("PDF library", "PDF লাইব্রেরি")}</Link></li>
              </ul>
            </div>

            <div className="text-sm lg:col-span-2">
              <p className="mb-3.5 font-semibold text-foreground">{L("Stay updated", "আপডেট থাকুন")}</p>
              <ul className="space-y-2.5 text-muted-foreground">
                <li><Link to="/notices" className="transition-colors hover:text-primary">{L("Notice board", "নোটিশ বোর্ড")}</Link></li>
                <li><Link to="/current-affairs" className="transition-colors hover:text-primary">{L("Weekly current affairs", "সাপ্তাহিক সাম্প্রতিক বিষয়াবলি")}</Link></li>
                <li><Link to="/blog" className="transition-colors hover:text-primary">{t("blog")}</Link></li>
                <li><button type="button" onClick={openPushSettings} className="transition-colors hover:text-primary">🔔 {L("Notifications", "নোটিফিকেশন")}</button></li>
                <li><Link to="/about" className="transition-colors hover:text-primary">{L("About bd3schools", "bd3schools সম্পর্কে")}</Link></li>
                <li><Link to="/contact" className="transition-colors hover:text-primary">{L("Contact & report", "যোগাযোগ ও ভুল জানান")}</Link></li>
                <li><Link to="/advertise" className="transition-colors hover:text-primary">{L("Advertise with us", "বিজ্ঞাপন দিন")}</Link></li>
                <li><Link to="/privacy" className="transition-colors hover:text-primary">{L("Privacy policy", "গোপনীয়তা নীতি")}</Link></li>
                <li><Link to="/terms" className="transition-colors hover:text-primary">{L("Terms", "শর্তাবলি")}</Link></li>
                <li><Link to="/editorial-policy" className="transition-colors hover:text-primary">{L("Editorial policy", "সম্পাদকীয় নীতি")}</Link></li>
              </ul>
            </div>
          </div>
        </div>

        <div className="border-t border-border/70 bg-muted/20">
          <div className="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-5 text-xs leading-relaxed text-muted-foreground md:flex-row md:items-center md:justify-between">
            <p className="max-w-3xl">
              {L(
                "bd3schools is an independent preparation platform and is not affiliated with BPSC or any ministry. Always confirm dates on the official website and apply only through the official portal.",
                "bd3schools একটি স্বাধীন প্রস্তুতি প্ল্যাটফর্ম; বিপিএসসি বা কোনো মন্ত্রণালয়ের সঙ্গে যুক্ত নয়। তারিখ সবসময় অফিসিয়াল ওয়েবসাইটে যাচাই করুন এবং শুধু অফিসিয়াল পোর্টালেই আবেদন করুন।"
              )}
            </p>
            <p className="shrink-0 font-medium">© {num("2026")} bd3schools</p>
          </div>
        </div>
      </footer>
      <Suspense fallback={null}><StickyAiChat /></Suspense>
    </div>
  )
}
