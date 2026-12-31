import { Suspense, useEffect, useRef, useState } from "react"
import { Link, NavLink, Outlet, useLocation, useNavigate } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faHouse,
  faListCheck,
  faPenNib,
  faBullhorn,
  faEllipsis,
  faCalendarDays,
  faChartLine,
  faBook,
  faBell,
  faGear,
  faRoute,
  faChevronDown,
  faRightFromBracket,
  faCheck,
  faShieldHalved,
  faLayerGroup,
  faStopwatch,
  faMagnifyingGlass,
  faUserPlus,
  faArrowRight,
  faBars,
  faBarsStaggered,
  faLock,
  faFileLines,
  faBookOpen,
  faBullseye,
  faTrophy,
  faFire,
  faBolt,
  faEarthAsia,
  faCrown,
  faCalendarCheck,
  faRepeat,
} from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Sheet, SheetContent, SheetHeader, SheetTitle } from "@/components/ui/sheet"
import { FeedbackButton, ProReviewPrompt, ReviewPopup } from "@/components/Feedback"
import FeaturePopup from "@/components/FeaturePopup"
import ProPopup from "@/components/ProPopup"
import { PushPrompt } from "@/components/PushPrompt"
import { InstallButton } from "@/components/InstallApp"
import SupportChat from "@/components/SupportChat"
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { Avatar, AvatarFallback } from "@/components/ui/avatar"
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from "@/components/ui/tooltip"
import { Logo, Pill } from "@/components/shared"
import { LangToggle } from "@/layouts/PublicLayout"
import { useApp } from "@/lib/app-context"
import { exams } from "@/lib/data"
import { adminApi, authApi, questionSearchApi } from "@/lib/api"
import AnnouncementBar from "@/components/AnnouncementBar"
import StickyAiChat from "@/components/StickyAiChat"
import { PageLoader } from "@/components/Loaders"
import { cn } from "@/lib/utils"
import { useProPrice } from "@/lib/pro-price"
import LiveExamPopup from "@/components/LiveExamPopup"
import { useLiveQuietTime } from "@/lib/live-window"

const groups = [
  {
    label: "g_study",
    items: [
      { to: "/app", key: "dashboard", icon: faHouse, end: true },
      { to: "/app/question-bank", key: "questionBank", icon: faBookOpen },
      { to: "/app/flashcards", key: "flashcards", icon: faBolt },
      { to: "/app/practice", key: "practice", icon: faListCheck },
      { to: "/app/model-test", key: "tests", icon: faStopwatch, pro: true },
      { to: "/app/live-exams", key: "liveExams", icon: faTrophy },
      { to: "/app/bcs-papers", key: "papers", icon: faFileLines },
      { to: "/app/bcs-target", key: "bcsTarget", icon: faBullseye, highlight: true, pro: true },
      { to: "/app/bcs-target/plan", key: "studyPlan", icon: faCalendarCheck, pro: true },
      { to: "/app/repeated-questions", key: "repeated", icon: faRepeat, pro: true },
      { to: "/app/notebook", key: "notebook", icon: faBook, locked: true },
      { to: "/app/notices", key: "notices", icon: faBullhorn },
      { to: "/app/current-affairs", key: "currentAffairs", icon: faEarthAsia },
    ],
  },
  {
    label: "g_track",
    items: [
      { to: "/app/progress", key: "progress", icon: faChartLine, locked: true },
      { to: "/app/plan", key: "planner", icon: faRoute },
      { to: "/app/calendar", key: "calendar", icon: faCalendarDays },
      { to: "/app/topic-map", key: "topicMap", icon: faFire },
      { to: "/app/exams", key: "exams", icon: faLayerGroup },
    ],
  },
  {
    label: "g_account",
    items: [
      { to: "/app/alerts", key: "alerts", icon: faBell, locked: true },
      { to: "/app/settings", key: "settings", icon: faGear, locked: true },
    ],
  },
]

const tabs = [
  { to: "/app", key: "today", icon: faHouse, end: true },
  { to: "/app/practice", key: "practice", icon: faListCheck },
  { to: "/app/model-test", key: "tests", icon: faStopwatch },
  { to: "/app/notices", key: "notices", icon: faBullhorn },
]
const moreItems = groups.flatMap((g) => g.items).filter((i) => !tabs.some((t) => t.to === i.to))

const titles = {
  "/app": "dashboard",
  "/app/question-bank": "questionBank",
  "/app/flashcards": "flashcards",
  "/app/viva": "viva",
  "/app/search": "search",
  "/app/practice": "practice",
  "/app/model-test": "tests",
  "/app/live-exams": "liveExams",
  "/app/test": "tests",
  "/app/bcs-papers": "papers",
  "/app/bcs-target/plan": "studyPlan",
  "/app/bcs-target": "bcsTarget",
  "/app/repeated-questions": "repeated",
  "/app/topic-map": "topicMap",
  "/app/notices": "notices",
  "/app/current-affairs": "currentAffairs",
  "/app/progress": "progress",
  "/app/plan": "planner",
  "/app/notebook": "notebook",
  "/app/calendar": "calendar",
  "/app/exams": "exams",
  "/app/alerts": "alerts",
  "/app/settings": "settings",
}

const PAPER_NAV_LABELS = {
  "bcs-medical": ["Previous Medical BCS", "বিগত মেডিকেল বিসিএস"],
  nsi: ["Previous NSI questions", "বিগত এনএসআই প্রশ্ন"],
  petrobangla: ["Previous Petrobangla questions", "বিগত পেট্রোবাংলা প্রশ্ন"],
  ntrca: ["Previous NTRCA questions", "বিগত এনটিআরসিএ প্রশ্ন"],
  "primary-teacher": ["Previous Primary questions", "বিগত প্রাথমিক শিক্ষক প্রশ্ন"],
  "combined-bank": ["Previous Bank questions", "বিগত ব্যাংক প্রশ্ন"],
  "bangladesh-bank": ["Previous BB questions", "বিগত বাংলাদেশ ব্যাংক প্রশ্ন"],
}

function navLabel(itemKey, t, mainExam, L) {
  // The admission portal names its items in both languages instead of using the job portal's translation keys.
  if (Array.isArray(itemKey)) return L(...itemKey)
  if (itemKey === "papers" && PAPER_NAV_LABELS[mainExam]) {
    const [en, bn] = PAPER_NAV_LABELS[mainExam]
    return L(en, bn)
  }
  return t("n_" + itemKey)
}

function SideLink({ item, t, collapsed, tooltip = true }) {
  const { isGuest, isPro, L, mainExam } = useApp()
  // The crown "Pro" pill sells the page; a Pro student already has it, so it is hidden for them.
  const proPill = item.pro && !isPro
  const label = navLabel(item.label ?? item.key, t, mainExam, L)
  const hint = item.hint ? L(...item.hint) : t("h_" + item.key)
  if (item.comingSoon) {
    const soonEl = (
      <button
        type="button"
        onClick={() => toast.info(L(`${label} is coming soon!`, `${label} শীঘ্রই আসছে!`))}
        aria-label={`${label} (${L("Coming soon", "শীঘ্রই আসছে")})`}
        className="group relative flex h-11 w-full items-center gap-3 overflow-hidden rounded-xl px-3 text-left text-sm font-medium whitespace-nowrap text-muted-foreground/75 transition-colors hover:bg-muted/70"
      >
        <span className="grid size-7 shrink-0 place-items-center rounded-lg md:size-8 bg-muted/50">
          <FontAwesomeIcon icon={item.icon} className="text-[0.9rem] opacity-60" />
        </span>
        <span className={cn("min-w-0 flex-1 truncate transition-opacity duration-200", collapsed && "opacity-0")}>
          {label}
        </span>
        <span
          className={cn(
            "inline-flex shrink-0 items-center gap-1 rounded-full bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-700 transition-opacity duration-200 dark:text-amber-400",
            collapsed && "opacity-0"
          )}
        >
          <FontAwesomeIcon icon={faLock} className="text-[0.6rem]" />
          {L("Soon", "শীঘ্রই")}
        </span>
      </button>
    )
    if (!tooltip) return soonEl
    return (
      <Tooltip delayDuration={collapsed ? 150 : 500} disableHoverableContent>
        <TooltipTrigger asChild>
          <div>{soonEl}</div>
        </TooltipTrigger>
        <TooltipContent side="right" sideOffset={10} className="rounded-lg px-3 py-1.5 text-xs">
          {L(`${label} — Coming soon`, `${label} — শীঘ্রই আসছে`)}
        </TooltipContent>
      </Tooltip>
    )
  }
  if (isGuest && item.locked) {
    const locked = (
      <Link
        to="/login"
        state={{ from: item.to }}
        aria-label={`${label} (log in to use)`}
        className="group relative flex h-10 items-center gap-3 md:h-11 overflow-hidden rounded-xl px-3 text-sm font-medium whitespace-nowrap text-muted-foreground/70 transition-colors hover:bg-muted"
      >
        <span className="grid size-7 shrink-0 place-items-center rounded-lg md:size-8 bg-muted/50">
          <FontAwesomeIcon icon={item.icon} className="text-[0.9rem] opacity-60" />
        </span>
        <span className={cn("min-w-0 flex-1 truncate transition-opacity duration-200", collapsed && "opacity-0")}>{label}</span>
        <FontAwesomeIcon icon={faLock} className={cn("text-[0.7rem] transition-opacity duration-200", collapsed && "opacity-0")} />
      </Link>
    )
    if (!tooltip) return locked
    return (
      <Tooltip delayDuration={collapsed ? 150 : 700} disableHoverableContent>
        <TooltipTrigger asChild>
          <div>{locked}</div>
        </TooltipTrigger>
        <TooltipContent side="right" sideOffset={10} className="rounded-lg px-3 py-1.5 text-xs">
          {L(`Log in to use ${label}`, `${label} ব্যবহার করতে লগ ইন করুন`)}
        </TooltipContent>
      </Tooltip>
    )
  }
  const link = (
    <NavLink
      to={item.to}
      end={item.end}
      aria-label={label}
      className={({ isActive }) =>
        cn(
          "group relative flex h-10 items-center gap-3 md:h-11 overflow-hidden rounded-xl px-3 text-sm font-medium whitespace-nowrap text-foreground/80 transition-colors hover:bg-muted hover:text-foreground",
          isActive && "active bg-secondary font-semibold text-primary hover:bg-secondary hover:text-primary",
          item.highlight && "nav-highlight my-1 font-semibold text-white hover:text-white"
        )
      }
    >
      <span
        className={cn(
          "grid size-7 shrink-0 place-items-center rounded-lg md:size-8 transition-colors",
          item.highlight ? "bg-white/20" : "bg-muted/70 group-[.active]:bg-primary group-[.active]:text-primary-foreground"
        )}
      >
        <FontAwesomeIcon icon={item.icon} className="text-[0.9rem]" />
      </span>
      <span className={cn("min-w-0 flex-1 truncate transition-opacity duration-200", collapsed && "opacity-0")}>{label}</span>
      {item.badge && (
        <span className={cn("relative shrink-0 rounded-full bg-gradient-to-r from-rose-500 to-orange-500 px-2 py-0.5 text-[10px] font-bold text-white shadow-sm shadow-rose-500/40 transition-opacity duration-200", collapsed && "opacity-0")}>
          <span className="absolute -top-0.5 -right-0.5 flex size-2"><span className="absolute inline-flex size-full animate-ping rounded-full bg-rose-400 opacity-75" /><span className="relative inline-flex size-2 rounded-full bg-rose-500" /></span>
          {L(item.badge[0], item.badge[1])}
        </span>
      )}
      {item.badge && <span className={cn("absolute top-2 left-8 size-1.5 rounded-full bg-rose-500 transition-opacity", collapsed ? "opacity-100" : "opacity-0")} />}
      {proPill && (
        <span className={cn("inline-flex shrink-0 items-center gap-1 rounded-full bg-neutral-900 px-2 py-0.5 text-[10px] leading-4 font-bold text-white transition-opacity duration-200 dark:bg-black dark:ring-1 dark:ring-white/15", collapsed && "opacity-0")}>
          <FontAwesomeIcon icon={faCrown} className="text-[0.65rem] text-amber-400" />
          Pro
        </span>
      )}
      {item.soon && <Pill className={cn("text-[0.6rem] transition-opacity duration-200", collapsed && "opacity-0")}>{L("Soon", "শীঘ্রই")}</Pill>}
      {item.soon && <span className={cn("absolute top-2 left-8 size-1.5 rounded-full bg-warning transition-opacity", collapsed ? "opacity-100" : "opacity-0")} />}
    </NavLink>
  )
  if (!tooltip) return link
  return (
    <Tooltip delayDuration={300}>
      <TooltipTrigger asChild>
        <div>{link}</div>
      </TooltipTrigger>
      <TooltipContent side="right" sideOffset={10} className="rounded-lg px-3 py-1.5 text-xs">
        {collapsed && (
          <span className="block font-semibold">
            {label}
            {item.soon && ` · ${L("Soon", "শীঘ্রই")}`}
          </span>
        )}
        <span className={cn("block", !collapsed && "font-medium")}>{hint}</span>
      </TooltipContent>
    </Tooltip>
  )
}
function ExamSwitcher({ className }) {
  const { mainExam, setMainExam, followed, L } = useApp()
  const current = exams.find((e) => e.slug === mainExam) || exams[0]
  const options = exams.filter((e) => followed.includes(e.slug) || e.tier === 1)
  return (
    <DropdownMenu>
      <DropdownMenuTrigger
        aria-label="Change the exam you are preparing for"
        className={cn("card flex h-11 min-w-0 items-center gap-2.5 rounded-full py-1 pr-3.5 pl-1.5 text-left transition-colors hover:border-primary/30", className)}
      >
        <span className="grid size-8 shrink-0 place-items-center rounded-full bg-secondary text-primary">
          <FontAwesomeIcon icon={faLayerGroup} className="text-xs" />
        </span>
        <span className="min-w-0 leading-tight">
          <span className="block text-[0.65rem] font-medium text-muted-foreground">{L("Preparing for", "প্রস্তুতি নিচ্ছেন")}</span>
          <span className="block truncate text-sm font-semibold">{L(current.name, current.nameBn || current.name)}</span>
        </span>
        <FontAwesomeIcon icon={faChevronDown} className="text-[0.6rem] text-muted-foreground" />
      </DropdownMenuTrigger>
      <DropdownMenuContent align="start" className="w-64 rounded-xl p-1.5">
        <DropdownMenuLabel className="text-xs text-muted-foreground">{L("Which exam are you preparing for?", "কোন পরীক্ষার প্রস্তুতি নিচ্ছেন?")}</DropdownMenuLabel>
        {options.map((e) => (
          <DropdownMenuItem key={e.slug} onClick={() => setMainExam(e.slug)} disabled={e.comingSoon} className="rounded-lg py-2.5">
            <span className="flex-1 font-medium">{L(e.name, e.nameBn || e.name)}</span>
            {e.comingSoon && <span className="text-xs text-muted-foreground">{L("Soon", "শীঘ্রই")}</span>}
            {e.slug === mainExam && <FontAwesomeIcon icon={faCheck} className="text-primary" />}
          </DropdownMenuItem>
        ))}
      </DropdownMenuContent>
    </DropdownMenu>
  )
}

function UserMenu({ showName, portal }) {
  const { user, logout, t, isGuest, isPro, L, num, set } = useApp()
  const { price } = useProPrice()
  const nav = useNavigate()
  // Moving to the other portal is saved on the account, so the next sign-in opens it too. Admission needs the HSC group
  // first, so a student without one answers those questions.
  const switchPortal = () => {
    const { track, to } = portal.switchTo
    // Guests just visit the other portal; nothing is saved for them.
    if (isGuest) return nav(to)
    if (track === "university" && !user?.admission?.group) return nav("/onboarding", { state: { track } })
    set({ user: { ...user, track } })
    authApi.updateMe({ track }).then(({ data }) => set({ user: data })).catch(() => {})
    nav(to)
  }
  const initials = isGuest ? "G" : (user?.name || "U").split(" ").map((s) => s[0]).slice(0, 2).join("")
  return (
    <DropdownMenu>
      <DropdownMenuTrigger className="flex items-center gap-2.5 rounded-full p-0.5 pr-1 transition-colors hover:bg-muted" aria-label="Account menu">
        <Avatar className="size-9 ring-2 ring-primary/15">
          <AvatarFallback className="bg-gradient-to-br from-brand to-brand-strong text-sm font-bold text-white">{initials}</AvatarFallback>
        </Avatar>
        {showName && (
          <span className="hidden text-left leading-tight xl:block">
            <span className="block text-sm font-bold">{user?.name}</span>
            {isPro ? (
              <span className="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400">
                <FontAwesomeIcon icon={faCrown} className="text-[0.65rem]" /> {L("Pro member", "Pro সদস্য")}
              </span>
            ) : (
              <span className="text-xs text-muted-foreground">{isGuest ? L("Guest mode", "অতিথি মোড") : L("Free account", "ফ্রি অ্যাকাউন্ট")}</span>
            )}
          </span>
        )}
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end" className="w-60 rounded-xl p-1.5">
        <DropdownMenuLabel>
          <p className="font-bold">{user?.name}</p>
          <p className="text-xs font-normal text-muted-foreground">{isGuest ? L("Exploring without an account", "অ্যাকাউন্ট ছাড়া ঘুরে দেখছেন") : user?.email}</p>
        </DropdownMenuLabel>
        <DropdownMenuSeparator />
        {isGuest ? (
          <>
            <DropdownMenuItem className="rounded-lg py-2" onClick={() => nav("/signup")}>
              <FontAwesomeIcon icon={faUserPlus} fixedWidth /> {L("Create free account", "ফ্রি অ্যাকাউন্ট খুলুন")}
            </DropdownMenuItem>
            <DropdownMenuItem className="rounded-lg py-2" onClick={() => nav("/login")}>
              <FontAwesomeIcon icon={faArrowRight} fixedWidth /> {t("login")}
            </DropdownMenuItem>
          </>
        ) : (
          <>
            <DropdownMenuItem className="rounded-lg py-2 font-semibold text-indigo-700 dark:text-indigo-400" onClick={() => nav("/app/pro")}>
              <FontAwesomeIcon icon={faCrown} fixedWidth /> {isPro ? L("Pro (renew)", "Pro (মেয়াদ বাড়ান)") : L(`Get Pro — ৳${price}`, `Pro নিন — ৳${num(price)}`)}
            </DropdownMenuItem>
            <DropdownMenuItem className="rounded-lg py-2" onClick={() => nav(portal.settings)}>
              <FontAwesomeIcon icon={faGear} fixedWidth /> {t("settings")}
            </DropdownMenuItem>
            <DropdownMenuItem className="rounded-lg py-2" onClick={switchPortal}>
              <FontAwesomeIcon icon={faRoute} fixedWidth /> {L(...portal.switchTo.label)}
            </DropdownMenuItem>
            {user?.is_admin && (
              <DropdownMenuItem className="rounded-lg py-2" onClick={() => adminApi.openPanel({ newTab: true }).catch((e) => toast.error(e.message))}>
                <FontAwesomeIcon icon={faShieldHalved} fixedWidth /> {L("Admin panel", "অ্যাডমিন প্যানেল")}
              </DropdownMenuItem>
            )}
          </>
        )}
        <DropdownMenuSeparator />
        <DropdownMenuItem
          className="rounded-lg py-2"
          onClick={() => {
            logout()
            nav("/")
          }}
        >
          <FontAwesomeIcon icon={faRightFromBracket} fixedWidth /> {isGuest ? L("Exit guest mode", "অতিথি মোড থেকে বের হন") : t("logout")}
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  )
}

function SearchBox() {
  const nav = useNavigate()
  const { L, num } = useApp()
  const [val, setVal] = useState("")
  const [open, setOpen] = useState(false)
  const [busy, setBusy] = useState(false)
  const [results, setResults] = useState({ questions: [], notices: [], total: 0 })
  const boxRef = useRef(null)

  useEffect(() => {
    const onDocClick = (e) => {
      if (boxRef.current && !boxRef.current.contains(e.target)) setOpen(false)
    }
    document.addEventListener("mousedown", onDocClick)
    return () => document.removeEventListener("mousedown", onDocClick)
  }, [])

  useEffect(() => {
    const q = val.trim()
    if (q.length < 2) {
      setResults({ questions: [], notices: [], total: 0 })
      setBusy(false)
      return
    }
    let alive = true
    setBusy(true)
    const timer = setTimeout(async () => {
      try {
        const res = await questionSearchApi.search({ q, perPage: 5 })
        if (!alive) return
        setResults({
          questions: res.questions ?? [],
          notices: (res.notices ?? []).slice(0, 2),
          total: res.meta?.total ?? 0,
        })
      } catch {
        if (alive) setResults({ questions: [], notices: [], total: 0 })
      } finally {
        if (alive) setBusy(false)
      }
    }, 240)
    return () => {
      alive = false
      clearTimeout(timer)
    }
  }, [val])

  const goSearch = (qText) => {
    const cleaned = (qText ?? val).trim()
    setOpen(false)
    nav(`/app/search${cleaned ? `?q=${encodeURIComponent(cleaned)}` : ""}`)
  }

  return (
    <div ref={boxRef} className="relative hidden w-80 lg:block">
      <form
        onSubmit={(e) => {
          e.preventDefault()
          goSearch()
        }}
        className="relative"
      >
        <FontAwesomeIcon icon={faMagnifyingGlass} className="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-sm text-muted-foreground" />
        <input
          name="q"
          value={val}
          onFocus={() => setOpen(true)}
          onKeyDown={(e) => e.key === "Escape" && setOpen(false)}
          onChange={(e) => {
            setVal(e.target.value)
            setOpen(true)
          }}
          autoComplete="off"
          placeholder={L("Search any question, topic or notice…", "যেকোনো প্রশ্ন, টপিক বা নোটিশ খুঁজুন…")}
          className="card h-10 w-full rounded-full pr-16 pl-10 text-sm outline-none transition-shadow focus:ring-[3px] focus:ring-primary/15"
        />
        {val && (
          <button
            type="button"
            onClick={() => {
              setVal("")
              setResults({ questions: [], notices: [], total: 0 })
              setOpen(false)
            }}
            aria-label={L("Clear search", "খোঁজা মুছুন")}
            className="absolute top-1/2 right-9.5 grid size-6 -translate-y-1/2 place-items-center rounded-full text-xs text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
          >
            ✕
          </button>
        )}
        <button
          type="submit"
          aria-label={L("Search", "খুঁজুন")}
          className="absolute top-1/2 right-1.5 grid size-7 -translate-y-1/2 place-items-center rounded-full bg-primary text-white transition-opacity hover:opacity-90"
        >
          <FontAwesomeIcon icon={faArrowRight} className="text-xs" />
        </button>
      </form>

      {open && val.trim().length >= 2 && (
        <div className="absolute top-12 right-0 z-50 w-[26rem] overflow-hidden rounded-2xl border bg-card shadow-xl">
          {busy ? (
            <p className="px-4 py-4 text-xs text-muted-foreground">{L("Searching questions...", "প্রশ্ন খোঁজা হচ্ছে...")}</p>
          ) : results.questions.length === 0 && results.notices.length === 0 ? (
            <div className="px-4 py-4 text-xs text-muted-foreground">
              {L("No matching questions or notices found.", "কোনো মিল পাওয়া যায়নি।")}
            </div>
          ) : (
            <div className="max-h-96 divide-y overflow-y-auto">
              {results.notices.map((n) => (
                <Link
                  key={n.slug}
                  to={`/app/notices/${n.slug}`}
                  onClick={() => setOpen(false)}
                  className="flex items-center justify-between gap-2 px-4 py-2.5 text-xs transition-colors hover:bg-muted/60"
                >
                  <div className="min-w-0">
                    <span className="mr-1.5 rounded bg-primary/10 px-1.5 py-px text-[0.65rem] font-semibold text-primary">
                      {L("Notice", "নোটিশ")}
                    </span>
                    <span className="bn font-semibold text-foreground">{L(n.title, n.title_bn || n.title)}</span>
                  </div>
                  <FontAwesomeIcon icon={faArrowRight} className="shrink-0 text-[0.65rem] text-muted-foreground" />
                </Link>
              ))}

              {results.questions.map((q) => (
                <button
                  key={q.id}
                  type="button"
                  onClick={() => goSearch(q.body.slice(0, 60))}
                  className="block w-full px-4 py-2.5 text-left transition-colors hover:bg-muted/60"
                >
                  <div className="mb-1 flex flex-wrap items-center gap-1.5">
                    {(q.repeat_count ?? 1) > 1 ? (
                      <span className="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2 py-px text-[0.65rem] font-bold text-amber-700 dark:text-amber-300">
                        <FontAwesomeIcon icon={faFire} className="text-[0.6rem]" />
                        {L(`Repeated ${num(q.repeat_count)}×`, `${num(q.repeat_count)} বার এসেছে`)}
                      </span>
                    ) : (
                      (q.source || q.exam?.name) && (
                        <span className="rounded-full bg-primary/10 px-2 py-px text-[0.65rem] font-semibold text-primary">
                          {q.source || L(q.exam?.name, q.exam?.name_bn)}
                        </span>
                      )
                    )}
                    {q.subject && (
                      <span className="text-[0.65rem] text-muted-foreground">{L(q.subject.name, q.subject.name_bn)}</span>
                    )}
                  </div>
                  <p className="bn line-clamp-2 text-xs font-medium text-foreground">{q.body}</p>
                </button>
              ))}
            </div>
          )}

          {!busy && results.total > 0 && (
            <button
              type="button"
              onClick={() => goSearch()}
              className="flex w-full items-center justify-between border-t bg-muted/40 px-4 py-2.5 text-xs font-semibold text-primary hover:bg-muted/70"
            >
              <span>{L(`See all ${num(results.total)} results`, `সব ${num(results.total)}টি ফলাফল দেখুন`)}</span>
              <FontAwesomeIcon icon={faArrowRight} className="text-[0.7rem]" />
            </button>
          )}
        </div>
      )}
    </div>
  )
}

function NavGroups({ groups, t, collapsed = false, tooltip = true, onNavigate }) {
  const { L } = useApp()
  return groups.map((g) => (
    <div key={String(g.label)}>
      <div className="relative h-7">
        <p className={cn("px-3.5 text-[0.7rem] font-semibold tracking-wider whitespace-nowrap text-muted-foreground/80 uppercase transition-opacity duration-200", collapsed && "opacity-0")}>
          {Array.isArray(g.label) ? L(...g.label) : t(g.label)}
        </p>
        <span className={cn("absolute top-2 left-3.5 h-px w-5 bg-border transition-opacity duration-200", collapsed ? "opacity-100" : "opacity-0")} />
      </div>
      <div className="space-y-0.5" onClick={onNavigate}>
        {g.items.map((i) => (
          <SideLink key={i.to} item={i} t={t} collapsed={collapsed} tooltip={tooltip} />
        ))}
      </div>
    </div>
  ))
}
/** The job portal (/app): what its menu, phone tabs, titles and top bar hold. */
const jobPortal = {
  home: "/app",
  groups,
  tabs,
  moreItems,
  titles,
  settings: "/app/settings",
  alerts: "/app/alerts",
  search: true,
  aiChat: true,
  Switcher: ExamSwitcher,
  switchTo: { track: "university", to: "/uni", label: ["University admission portal", "বিশ্ববিদ্যালয় ভর্তি পোর্টাল"] },
}

export default function AppLayout() {
  return <PortalLayout portal={jobPortal} />
}

/**
 * The frame both portals share (sidebar, top bar, phone tabs, guest banner); each portal brings its own menu and pages.
 */
export function PortalLayout({ portal }) {
  return (
    <TooltipProvider>
      <AppFrame portal={portal} />
    </TooltipProvider>
  )
}

function AppFrame({ portal }) {
  const { t, isGuest, set, mainExam, sidebarCollapsed: collapsed, L, fmtDate } = useApp()
  const liveQuiet = useLiveQuietTime()
  const [drawer, setDrawer] = useState(false)
  const { pathname } = useLocation()
  const { home, groups, tabs, moreItems, titles, Switcher } = portal
  const immersive = /\/app\/(practice\/session|(model-)?test\/run)/.test(pathname)
  const moreActive = moreItems.some((s) => pathname.startsWith(s.to))
  const title = titles[pathname] ?? titles[Object.keys(titles).filter((k) => k !== home && pathname.startsWith(k))[0]] ?? titles[home]
  const today = fmtDate(new Date(), { weekday: "long", day: "numeric", month: "long" })

  return (
    <div
      className={cn("portal min-h-dvh transition-[padding] duration-300", collapsed ? "lg:pl-[5.25rem]" : "lg:pl-[17rem]")}
      style={{ "--sidebar-w": collapsed ? "5.25rem" : "17rem" }}
    >
      {/* Desktop sidebar */}
      <aside
        className={cn(
          "fixed inset-y-0 left-0 z-30 hidden flex-col overflow-clip border-r bg-sidebar transition-[width] duration-300 lg:flex",
          collapsed ? "w-[5.25rem]" : "w-[17rem]"
        )}
      >
        <div className="flex h-[4.5rem] shrink-0 items-center overflow-clip px-6">
          <Logo className={cn("[&>span]:transition-opacity [&>span]:duration-200", collapsed && "[&>span]:opacity-0")} />
        </div>
        <nav
          className="no-scrollbar flex-1 space-y-5 overflow-x-hidden overflow-y-auto px-[1.125rem] pt-2 pb-6"
          onScroll={(e) => {
            if (e.currentTarget.scrollLeft) e.currentTarget.scrollLeft = 0
          }}
        >
          <NavGroups groups={groups} t={t} collapsed={collapsed} />
        </nav>
      </aside>

      {/* Mobile / tablet drawer */}
      <Sheet open={drawer} onOpenChange={setDrawer}>
        <SheetContent side="left" onOpenAutoFocus={(e) => e.preventDefault()} className="w-[85%] max-w-[18rem] gap-0 p-0">
          <SheetHeader className="h-16 justify-center border-b px-5">
            <SheetTitle asChild>
              <div>
                <Logo />
              </div>
            </SheetTitle>
          </SheetHeader>
          <nav className="no-scrollbar flex-1 space-y-4 overflow-y-auto px-3 py-3 md:space-y-6 md:py-4">
            <NavGroups groups={groups} t={t} tooltip={false} onNavigate={(e) => e.target.closest("a") && setDrawer(false)} />
          </nav>
          <div className="pb-safe flex items-center gap-2 border-t px-4 py-3">
            <LangToggle />
            <InstallButton label />
          </div>
        </SheetContent>
      </Sheet>

      {!immersive && <AnnouncementBar />}

      {/* Top bar */}
      {!immersive && (
        <header className="pt-safe sticky top-0 z-20 border-b border-transparent bg-background/95 backdrop-blur-md">
          <div className="flex h-16 items-center gap-2 px-3 sm:gap-2.5 sm:px-4 md:h-[4.5rem] md:px-6 lg:px-8">
            <button
              onClick={() => setDrawer(true)}
              aria-label="Open menu"
              className="grid size-10 shrink-0 place-items-center rounded-xl text-muted-foreground transition-colors hover:bg-muted hover:text-foreground lg:hidden"
            >
              <FontAwesomeIcon icon={faBars} className="text-[1.05rem]" />
            </button>
            <Logo compact className="hidden sm:flex lg:hidden" />
            <Tooltip>
              <TooltipTrigger asChild>
                <button
                  onClick={() => set({ sidebarCollapsed: !collapsed })}
                  aria-label={collapsed ? "Expand sidebar" : "Collapse sidebar"}
                  aria-expanded={!collapsed}
                  className="hidden size-10 shrink-0 place-items-center rounded-xl border bg-card text-muted-foreground transition-colors hover:text-primary lg:grid"
                >
                  <FontAwesomeIcon icon={collapsed ? faBars : faBarsStaggered} />
                </button>
              </TooltipTrigger>
              <TooltipContent side="bottom" className="rounded-lg px-3 py-1.5 text-xs font-semibold">
                {collapsed ? L("Show full menu", "পূর্ণ মেনু দেখান") : L("Make menu smaller", "মেনু ছোট করুন")}
              </TooltipContent>
            </Tooltip>
            <div className="hidden min-w-0 lg:ml-1 lg:block">
              <p className="text-lg leading-tight font-semibold">{navLabel(title, t, mainExam, L)}</p>
              <p className="text-xs text-muted-foreground">{today}</p>
            </div>
            {Switcher && <Switcher className="max-w-[46vw] sm:max-w-none lg:ml-5" />}
            <div className="ml-auto flex items-center gap-1 sm:gap-1.5">
              {portal.search && (
                <>
                  <SearchBox />
                  <Link
                    to="/app/search"
                    aria-label={L("Search questions", "প্রশ্ন খুঁজুন")}
                    className="grid size-9 place-items-center rounded-full text-muted-foreground hover:bg-muted lg:hidden"
                  >
                    <FontAwesomeIcon icon={faMagnifyingGlass} />
                  </Link>
                </>
              )}
              <SupportChat />
              <LangToggle className="hidden md:block" />
              <InstallButton className="hidden md:flex" />
              {portal.alerts && (
                <Link
                  to={portal.alerts}
                  className="relative grid size-10 place-items-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                  aria-label="Alerts"
                >
                  <FontAwesomeIcon icon={faBell} className="text-[1.05rem]" />
                  <span className="absolute top-2 right-2.5 size-2 rounded-full bg-destructive ring-2 ring-background" />
                </Link>
              )}
              <UserMenu showName portal={portal} />
            </div>
          </div>
        </header>
      )}

      <main className={cn("w-full px-4 md:px-6 lg:px-8", immersive ? "py-0" : "pt-2 pb-28 md:pt-4 md:pb-12")}>
        {isGuest && !immersive && (
          <div className="no-print mb-5 flex items-center gap-3 rounded-2xl border border-primary/15 bg-secondary/60 p-3 pr-3.5">
            <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-primary text-primary-foreground">
              <FontAwesomeIcon icon={faUserPlus} className="text-sm" />
            </span>
            <p className="min-w-0 flex-1 text-sm">
              <b className="font-semibold">{L("You're exploring as a guest.", "আপনি অতিথি হিসেবে ঘুরে দেখছেন।")}</b>{" "}
              <span className="hidden text-muted-foreground sm:inline">{L("Create a free account to save progress, bookmarks and alerts.", "অগ্রগতি ও নোটিফিকেশন সংরক্ষণে ফ্রি অ্যাকাউন্ট খুলুন।")}</span>
            </p>
            <Link to="/signup" className="shrink-0 rounded-full bg-primary px-3.5 py-2 text-xs font-semibold text-primary-foreground">
              {L("Sign up free", "ফ্রি সাইন আপ")}
            </Link>
          </div>
        )}
        {/* Changing the exam reopens the page for it — except during a test, where answers must not be lost. */}
        <div key={immersive || pathname.endsWith("/result") ? pathname : `${pathname}:${mainExam}`} className={immersive ? undefined : "rise"}>
          <Suspense fallback={<PageLoader />}>
            <Outlet />
          </Suspense>
        </div>
      </main>

      {/* Feedback and the review popup; never during a test. */}
      {!immersive && (
        <>
          <FeedbackButton className="bottom-20 md:bottom-4" />
          {/* Friday 7:30–8:45 pm the live test popup is the only one. */}
          {liveQuiet ? (
            <LiveExamPopup />
          ) : (
            <>
              <ReviewPopup />
              <ProReviewPrompt />
              <FeaturePopup />
              <ProPopup />
              <PushPrompt />
            </>
          )}
        </>
      )}

      {/* Phone bottom nav */}
      {!immersive && (
        <nav className="pb-safe fixed inset-x-0 bottom-0 z-30 border-t bg-card/95 backdrop-blur-md md:hidden" aria-label="Main">
          <div className="mx-auto grid h-16 max-w-lg grid-cols-5">
            {tabs.map((i) => (
              <NavLink key={i.to} to={i.to} end={i.end} className="flex items-center justify-center" aria-label={i.label ? L(...i.label) : t(i.key)}>
                {({ isActive }) => (
                  <span className={cn("flex flex-col items-center gap-1 text-[0.68rem] font-semibold text-muted-foreground transition-colors", isActive && "text-primary")}>
                    <span className={cn("grid h-7 w-12 place-items-center rounded-full transition-colors", isActive && "bg-secondary")}>
                      <FontAwesomeIcon icon={i.icon} className="text-[1.05rem]" />
                    </span>
                    {i.label ? L(...i.label) : t(i.key)}
                  </span>
                )}
              </NavLink>
            ))}
            <button onClick={() => setDrawer(true)} className="flex items-center justify-center" aria-label={t("more")}>
              <span className={cn("flex flex-col items-center gap-1 text-[0.68rem] font-semibold text-muted-foreground", moreActive && "text-primary")}>
                <span className={cn("grid h-7 w-12 place-items-center rounded-full", moreActive && "bg-secondary")}>
                  <FontAwesomeIcon icon={faEllipsis} className="text-[1.05rem]" />
                </span>
                {t("more")}
              </span>
            </button>
          </div>
        </nav>
      )}
      {!immersive && portal.aiChat && (
        <div className="no-print">
          <StickyAiChat />
        </div>
      )}
    </div>
  )
}