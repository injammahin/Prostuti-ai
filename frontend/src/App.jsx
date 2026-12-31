import { lazy, Suspense, useEffect, useRef } from "react"
import { BrowserRouter, Link, Navigate, Route, Routes, useLocation, useNavigate } from "react-router"
import { authApi, BACKEND_URL, blogApi, landingSource, modelTestsApi, pastPapersApi, siteApi, tokenStore } from "@/lib/api"
import { prefetchApi } from "@/lib/use-api"
import { useNoIndex } from "@/lib/seo"
import { TopLoadingBar } from "@/components/Loaders"
import { loadNotices } from "@/lib/notices-store"
import LazyToaster from "@/components/LazyToaster"
import { AppProvider, useApp } from "@/lib/app-context"
import PublicLayout from "@/layouts/PublicLayout"
import AbroadLayout from "@/layouts/AbroadLayout"
import LazySignupPrompt from "@/components/LazySignupPrompt"

// Note where this visit came from (shared link tag or referring site) before any in-app navigation changes the URL.
landingSource()

// Pages load on demand. The ones most visitors open next are fetched in the background after the first paint, the
// others when someone points at or touches a link to them. The app's own pages only for people heading there.
const sitePages = []
const appPages = []
const linkedPages = []
const p = (f, path) => {
  if (path) linkedPages.push([path, f])
  else sitePages.push(f)
  return lazy(f)
}
const a = (f) => {
  appPages.push(f)
  return lazy(f)
}
/** Fetches the page a link leads to while the visitor is still on their way to clicking it. */
function warmLink(event) {
  const link = event.target.closest?.("a[href]")
  if (!link || link.origin !== window.location.origin) return
  linkedPages.forEach(([path, load]) => path.test(link.pathname) && load().catch(() => {}))
}
/** Runs once the page itself is done, so it never competes with what the visitor is waiting for. */
function whenIdle(run) {
  // Not on data-saver or very slow connections.
  const connection = navigator.connection
  if (connection?.saveData || /2g/.test(connection?.effectiveType ?? "")) return
  const start = () => setTimeout(() => ("requestIdleCallback" in window ? window.requestIdleCallback(run, { timeout: 4000 }) : run()), 3000)
  if (document.readyState === "complete") start()
  else window.addEventListener("load", start, { once: true })
}
const preload = (list) => list.forEach((load) => load().catch(() => {}))
/** The lists people open next, so those pages appear with their content. */
function prefetchData() {
  prefetchApi("past-papers", pastPapersApi.list)
  prefetchApi("blog", blogApi.list)
  prefetchApi("model-tests-list", modelTestsApi.list)
}
const AppLayout = a(() => import("@/layouts/AppLayout"))
const Landing = p(() => import("@/pages/public/Landing"))
const Notices = a(() => import("@/pages/public/Notices"))
const DailyQuiz = p(() => import("@/pages/public/DailyQuiz"), /^\/daily/)
const NoticeDetail = a(() => import("@/pages/public/NoticeDetail"))
const Calendar = p(() => import("@/pages/public/Calendar"), /^\/calendar$/)
const Exams = p(() => import("@/pages/public/Exams"), /^\/exams$/)
const ExamDetail = p(() => import("@/pages/public/ExamDetail"), /^\/exams\//)
const AgeCalculator = p(() => import("@/pages/public/AgeCalculator"), /^\/age-calculator/)
const PhotoResizer = p(() => import("@/pages/public/PhotoResizer"), /^\/photo-signature/)
const LiveExams = p(() => import("@/pages/public/LiveExams"), /^\/live-exams/)
const LiveExamDetail = p(() => import("@/pages/public/LiveExamDetail"), /^\/live-exam\//)
const ShareGate = p(() => import("@/pages/public/ShareGate"), /^\/go\//)
const Blog = p(() => import("@/pages/public/Blog"))
const BlogPost = p(() => import("@/pages/public/BlogPost"))
const NoticeBoard = p(() => import("@/pages/public/NoticeBoard"))
const NoticePage = p(() => import("@/pages/public/NoticePage"))
const ServerPage = p(() => import("@/pages/public/ServerPage"))
const LazyProCard = lazy(() => import("@/components/ProNudge").then((m) => ({ default: m.ProCard })))
/** A Laravel page with the Pro card under its content (BCS papers, current affairs, model tests). */
function ServerProPage({ place }) {
  return (
    <ServerPage>
      <Suspense fallback={null}>
        <div className="no-print mx-auto max-w-4xl px-4 pb-10">
          <LazyProCard place={place} />
        </div>
      </Suspense>
    </ServerPage>
  )
}
const AbroadPage = p(() => import("@/pages/public/AbroadPage"), /^\/study-abroad/)
const AdmissionHub = p(() => import("@/pages/public/AdmissionHub"), /^\/admission$/)
const DuLanding = p(() => import("@/pages/public/DuLanding"), /^\/admission\/[^/]+$/)
const DuUnit = p(() => import("@/pages/public/DuUnit"), /^\/admission\/[^/]+\/[^/]+$/)
const DuPaper = p(() => import("@/pages/public/DuPaper"), /^\/admission\/[^/]+\/[^/]+\/[^/]+$/)
const AdmissionSubjectChapter = p(() => import("@/pages/public/AdmissionSubjectChapter"), /^\/admission\/subject\//)
const Legal = p(() => import("@/pages/public/Legal"), /^\/(privacy|terms|editorial-policy)$/)
const About = p(() => import("@/pages/public/About"), /^\/about/)
const Advertise = p(() => import("@/pages/public/Advertise"), /^\/advertise/)
const Login = p(() => import("@/pages/auth/Login"), /^\/(login|signup)/)
const Onboarding = a(() => import("@/pages/auth/Onboarding"))
const Prepare = p(() => import("@/pages/auth/Prepare"), /^\/prepare\//)
const NotFound = p(() => import("@/pages/NotFound"))

const Today = a(() => import("@/pages/app/Today"))
const UniLayout = a(() => import("@/layouts/UniLayout"))
const UniHome = a(() => import("@/pages/uni/Home"))
const UniSubjects = a(() => import("@/pages/uni/Subjects"))
const UniModelTests = a(() => import("@/pages/uni/ModelTests"))
const UniNotices = a(() => import("@/pages/uni/Notices"))
const UniUniversities = a(() => import("@/pages/uni/Universities"))
const UniSettings = a(() => import("@/pages/uni/Settings"))
const UniUniversity = a(() => import("@/pages/uni/University"))
const UniUnit = a(() => import("@/pages/uni/Unit"))
const UniPractice = a(() => import("@/pages/uni/Practice"))
const UniPaper = a(() => import("@/pages/uni/Paper"))
const CurrentAffairs = a(() => import("@/pages/shared/CurrentAffairs"))
const Practice = a(() => import("@/pages/app/Practice"))
const QuestionBank = a(() => import("@/pages/app/QuestionBank"))
const Flashcards = a(() => import("@/pages/app/Flashcards"))
const VivaSimulator = a(() => import("@/pages/app/VivaSimulator"))
const Session = a(() => import("@/pages/app/Session"))
const ModelTests = a(() => import("@/pages/app/ModelTests"))
const TestRun = a(() => import("@/pages/app/TestRun"))
const PastPapers = a(() => import("@/pages/app/PastPapers"))
const BcsTarget = a(() => import("@/pages/app/BcsTarget"))
const BcsTargetTopic = a(() => import("@/pages/app/BcsTargetTopic"))
const StudyPlan = a(() => import("@/pages/app/StudyPlan"))
const RepeatedQuestions = a(() => import("@/pages/app/RepeatedQuestions"))
const BcsPdf = a(() => import("@/pages/app/BcsPdf"))
const BcsTargetPractice = a(() => import("@/pages/app/BcsTargetPractice"))
const BcsTargetExam = a(() => import("@/pages/app/BcsTargetExam"))
const PaperSolutions = a(() => import("@/pages/app/PaperSolutions"))
const TestResult = a(() => import("@/pages/app/TestResult"))
const Written = a(() => import("@/pages/app/Written"))
const WrittenAnswer = a(() => import("@/pages/app/WrittenAnswer"))
const WrittenResult = a(() => import("@/pages/app/WrittenResult"))
const Plan = a(() => import("@/pages/app/Plan"))
const ProPlan = a(() => import("@/pages/app/ProPlan"))
const Progress = a(() => import("@/pages/app/Progress"))
const Notebook = a(() => import("@/pages/app/Notebook"))
const Alerts = a(() => import("@/pages/app/Alerts"))
const Settings = a(() => import("@/pages/app/Settings"))
const LiveExamRank = a(() => import("@/pages/app/LiveExamRank"))
const TopicMap = a(() => import("@/pages/app/TopicMap"))
const QuestionSearch = p(() => import("@/pages/public/QuestionSearch"), /^\/search/)

/** Small parts the visitor may open next (not needed for the first paint). */
const siteParts = [() => import("@/components/MobileMenu"), () => import("@/components/SignupPrompt")]

function Loader() {
  return (
    <div className="grid min-h-[50dvh] place-items-center">
      <span className="size-8 animate-spin rounded-full border-[3px] border-primary/20 border-t-primary" role="status" aria-label="Loading" />
    </div>
  )
}

/** Pages that need a real account — guests are sent to login and brought back afterwards. */
/**
 * A page that keeps the student's own data (plan, progress, notebook…). A guest stays on the site and sees why a free
 * account is needed, with the way in; they are not thrown out to the login page.
 */
function MembersOnly({ children }) {
  const { isGuest, L } = useApp()
  const loc = useLocation()
  if (!isGuest) return children
  return (
    <div className="card mx-auto mt-6 max-w-md p-6 text-center">
      <p className="bn text-lg font-bold">{L("This part saves your own progress", "এই অংশে আপনার নিজের অগ্রগতি সংরক্ষিত থাকে")}</p>
      <p className="bn mt-2 text-sm text-muted-foreground">
        {L("Make a free account in 10 seconds with Google to use it. Everything else stays open as a guest.", "ব্যবহার করতে Google দিয়ে ১০ সেকেন্ডে ফ্রি অ্যাকাউন্ট খুলুন। বাকি সবকিছু গেস্ট হিসেবেই খোলা থাকবে।")}
      </p>
      <div className="mt-5 flex flex-col gap-2 sm:flex-row sm:justify-center">
        <Link to="/login" state={{ from: loc.pathname }} className="inline-flex h-11 items-center justify-center rounded-full bg-primary px-6 font-semibold text-primary-foreground">
          {L("Free account", "ফ্রি অ্যাকাউন্ট খুলুন")}
        </Link>
        <Link to="/app" className="inline-flex h-11 items-center justify-center rounded-full border px-6 font-semibold">
          {L("Keep exploring", "ঘুরে দেখুন")}
        </Link>
      </div>
    </div>
  )
}

/**
 * Opened by "Log in as" in the admin panel: signs only this tab in as the student.
 * The short-lived token arrives in the #fragment and is removed from the address bar at once.
 */
function Impersonate() {
  const { login } = useApp()
  const nav = useNavigate()
  useEffect(() => {
    const token = new URLSearchParams(window.location.hash.slice(1)).get("token")
    window.history.replaceState(null, "", window.location.pathname)
    if (!token) {
      nav("/", { replace: true })
      return
    }
    tokenStore.startImpersonation(token)
    authApi
      .me()
      .then(({ data }) => {
        login(data, token)
        nav("/app", { replace: true })
      })
      .catch(() => {
        tokenStore.set(null)
        nav("/", { replace: true })
      })
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])
  return <Loader />
}

/** Shown on every page of a "Log in as" tab, so it is never mistaken for the admin's own session. */
function ImpersonationBar() {
  const { user } = useApp()
  if (!tokenStore.impersonating()) return null
  return (
    <div className="sticky top-0 z-[60] flex items-center justify-center gap-3 bg-amber-500 px-3 py-1.5 text-center text-xs font-semibold text-black">
      <span>Admin view: you are logged in as {user?.name || "a student"}{user?.email ? ` (${user.email})` : ""}.</span>
      <button
        type="button"
        className="rounded-full bg-black/80 px-3 py-0.5 text-white hover:bg-black"
        onClick={() => {
          tokenStore.set(null)
          window.close()
          window.location.replace("/")
        }}
      >
        Exit
      </button>
    </div>
  )
}

/** The admin panel lives on the Laravel backend (Filament). */
function GoToAdminPanel() {
  window.location.replace(`${BACKEND_URL}/admin`)
  return null
}

/**
 * Public entry to the previous BCS papers (website menu). Members go straight in;
 * visitors are signed in as a guest first, so they can read and practise right away
 * and are asked to sign up when they want to keep their results.
 */
function OpenBcsPapers() {
  const { user, loginGuest } = useApp()
  const { pathname } = useLocation()
  useEffect(() => {
    if (!user) loginGuest()
  }, [user, loginGuest])
  if (!user) return <Loader />
  return <Navigate to={`/app${pathname}`} replace />
}

/**
 * The job portal's home; signed-in students preparing for university admission are sent to their own portal.
 * Guests always start here: the university portal is one click away in the menu.
 */
function JobHome() {
  const { user, isGuest } = useApp()
  if (!isGuest && user?.track === "university") return <Navigate to="/uni" replace />
  return <Today />
}

function RequireAuth({ children }) {
  const { user } = useApp()
  const loc = useLocation()
  if (!user) return <Navigate to="/login" replace state={{ from: loc.pathname }} />
  return children
}

/**
 * The portals (/app, /uni): a visitor who opens any link into them (announcement bar, Pro banner, blog link) is
 * let in as a guest at once instead of being sent to the login page. Pages that need an account ask for one inside.
 */
function GuestWelcome({ children }) {
  const { user, loginGuest } = useApp()
  useEffect(() => {
    if (!user) loginGuest()
  }, [user, loginGuest])
  if (!user) return <Loader />
  return children
}

/** Sends one page view to the server each time the page changes (for the admin's visitor stats). */
function PageTracker() {
  const { pathname } = useLocation()
  const lastPath = useRef(null)
  useNoIndex(pathname)
  useEffect(() => {
    if (lastPath.current === pathname) return
    const referrer = lastPath.current === null ? document.referrer : undefined
    lastPath.current = pathname
    const t = setTimeout(() => {
      // Google Analytics: one page_view per route, sent after the page has set its title.
      window.gtag?.("event", "page_view", { page_location: location.href, page_path: pathname, page_title: document.title })
    }, 1200)
    // Our own visitor count: only once a person has had the page on screen for 3 seconds (bots rarely do).
    // A page opened in a background tab is counted when it is first looked at.
    let seen = null
    const count = () => {
      if (document.visibilityState !== "visible" || seen) return
      seen = setTimeout(() => {
        if (document.visibilityState === "visible") siteApi.trackPageView(pathname, referrer)
        else seen = null
      }, 3000)
    }
    count()
    document.addEventListener("visibilitychange", count)
    return () => {
      clearTimeout(t)
      clearTimeout(seen)
      document.removeEventListener("visibilitychange", count)
    }
  }, [pathname])
  return null
}

/** Fetches in the background what is likely to be opened next. */
function Preloader() {
  const { pathname } = useLocation()
  const { user } = useApp()
  const forApp = Boolean(user) || /^\/(app|uni|login|signup|onboarding|bcs-papers)(\/|$)/.test(pathname)
  useEffect(() => {
    whenIdle(() => {
      preload([...siteParts, ...sitePages])
      prefetchData()
    })
  }, [])
  useEffect(() => {
    const events = ["pointerover", "touchstart", "focusin"]
    events.forEach((event) => document.addEventListener(event, warmLink, { passive: true }))
    return () => events.forEach((event) => document.removeEventListener(event, warmLink))
  }, [])
  useEffect(() => {
    if (forApp) whenIdle(() => preload(appPages))
  }, [forApp])
  return null
}

function AppRoutes() {
  return (
    <Suspense fallback={<Loader />}>
      <Routes>
        <Route element={<AbroadLayout />}>
          <Route path="study-abroad" element={<Navigate to="/study-abroad/en" replace />} />
          <Route path="study-abroad/*" element={<AbroadPage />} />
        </Route>
        <Route element={<PublicLayout />}>
          <Route index element={<Landing />} />
          <Route path="daily" element={<DailyQuiz />} />
          <Route path="notices" element={<NoticeBoard />} />
          <Route path="notices/category/:category" element={<NoticeBoard />} />
          <Route path="notices/:slug" element={<NoticePage />} />
          <Route path="age-calculator" element={<AgeCalculator />} />
          <Route path="photo-signature-resizer" element={<PhotoResizer />} />
          <Route path="bcs-topic-map" element={<TopicMap publicView />} />
          <Route path="search" element={<QuestionSearch publicView />} />
          <Route path="live-exams" element={<LiveExams />} />
          <Route path="live-exam/:slug" element={<LiveExamDetail />} />
          <Route path="contact" element={<ServerPage />} />
          <Route path="questions/*" element={<ServerPage />} />
          <Route path="current-affairs" element={<ServerProPage place="current-affairs" />} />
          <Route path="current-affairs/*" element={<ServerProPage place="current-affairs" />} />
          <Route path="calendar" element={<Calendar />} />
          <Route path="exams" element={<Exams />} />
          <Route path="exams/:slug" element={<ExamDetail />} />
          <Route path="blog" element={<Blog />} />
          <Route path="blog/:slug" element={<BlogPost />} />
          <Route path="bcs" element={<ServerProPage place="bcs" />} />
          <Route path="bcs/*" element={<ServerProPage place="bcs-paper" />} />
          <Route path="ntrca" element={<ServerPage />} />
          <Route path="primary-teacher" element={<ServerPage />} />
          <Route path="bank-jobs" element={<ServerPage />} />
          <Route path="model-tests" element={<ServerProPage place="model-tests" />} />
          <Route path="holidays-2027" element={<ServerPage />} />
          <Route path="calendar-2027" element={<ServerPage />} />
          <Route path="ajker-tarikh" element={<ServerPage />} />
          <Route path="pdf-library" element={<ServerPage />} />
          <Route path="districts" element={<ServerPage />} />
          <Route path="districts/:district" element={<ServerPage />} />
          <Route path="quiz" element={<Navigate to="/daily" replace />} />
          <Route path="about" element={<About />} />
          <Route path="advertise" element={<Advertise />} />
          <Route path="privacy" element={<Legal page="privacy" />} />
          <Route path="terms" element={<Legal page="terms" />} />
          <Route path="editorial-policy" element={<Legal page="editorial-policy" />} />
          <Route path="doctors" element={<Navigate to="/exams" replace />} />
          <Route path="admission" element={<AdmissionHub />} />
          <Route path="admission/subject/:subject/*" element={<AdmissionSubjectChapter />} />
          <Route path="admission/:code" element={<DuLanding />} />
          <Route path="admission/:code/:unitSlug" element={<DuUnit />} />
          <Route path="admission/:code/:unitSlug/:session" element={<DuPaper />} />
        </Route>
        <Route path="bcs-papers" element={<OpenBcsPapers />} />
        <Route path="bcs-papers/:number" element={<OpenBcsPapers />} />
        <Route path="impersonate" element={<Impersonate />} />
        <Route path="prepare/:exam" element={<Prepare />} />
        <Route path="go/:slug" element={<ShareGate />} />
        <Route path="login" element={<Login mode="login" />} />
        <Route path="signup" element={<Login mode="signup" />} />
        <Route path="onboarding" element={<RequireAuth><Onboarding /></RequireAuth>} />

        <Route path="app" element={<GuestWelcome><AppLayout /></GuestWelcome>}>
          <Route index element={<JobHome />} />
          <Route path="question-bank" element={<QuestionBank />} />
          <Route path="flashcards" element={<Flashcards />} />
          <Route path="viva" element={<VivaSimulator />} />
          <Route path="search" element={<QuestionSearch />} />
          <Route path="practice" element={<Practice />} />
          <Route path="practice/session" element={<Session />} />
          <Route path="model-test" element={<ModelTests />} />
          <Route path="model-test/run" element={<TestRun />} />
          <Route path="model-test/result" element={<TestResult />} />
          <Route path="test" element={<Navigate to="/app/model-test" replace />} />
          <Route path="test/run" element={<Navigate to="/app/model-test/run" replace />} />
          <Route path="test/result" element={<Navigate to="/app/model-test/result" replace />} />
          <Route path="test/*" element={<Navigate to="/app/model-test" replace />} />
          <Route path="bcs-papers" element={<PastPapers />} />
          <Route path="bcs-papers/:number" element={<PaperSolutions />} />
          <Route path="bcs-target" element={<BcsTarget />} />
          <Route path="bcs-target/plan" element={<StudyPlan />} />
          <Route path="repeated-questions" element={<RepeatedQuestions />} />
          <Route path="bcs-pdf/:number" element={<BcsPdf />} />
          <Route path="bcs-target/:subject" element={<BcsTarget />} />
          <Route path="bcs-target/:subject/exam" element={<MembersOnly><BcsTargetExam /></MembersOnly>} />
          <Route path="bcs-target/:subject/:topic" element={<BcsTargetTopic />} />
          <Route path="bcs-target/:subject/:topic/practice" element={<BcsTargetPractice />} />
          <Route path="topic-map" element={<TopicMap />} />
          <Route path="written/*" element={<Navigate to="/app/practice" replace />} />
          <Route path="written" element={<Navigate to="/app/practice" replace />} />
          <Route path="medical" element={<Navigate to="/app/practice" replace />} />
          <Route path="pro" element={<ProPlan />} />
          <Route path="plan" element={<MembersOnly><Plan /></MembersOnly>} />
          <Route path="progress" element={<MembersOnly><Progress /></MembersOnly>} />
          <Route path="notebook" element={<MembersOnly><Notebook /></MembersOnly>} />
          <Route path="notices" element={<Notices inApp />} />
          <Route path="notices/:slug" element={<NoticeDetail inApp />} />
          <Route path="current-affairs" element={<CurrentAffairs />} />
          <Route path="calendar" element={<Calendar inApp />} />
          <Route path="exams" element={<Exams inApp />} />
          <Route path="exams/:slug" element={<ExamDetail inApp />} />
          <Route path="viva" element={<Navigate to="/app" replace />} />
          <Route path="alerts" element={<MembersOnly><Alerts /></MembersOnly>} />
          <Route path="settings" element={<MembersOnly><Settings /></MembersOnly>} />
          <Route path="live-exams" element={<MembersOnly><LiveExamRank /></MembersOnly>} />
          <Route path="live-exams/:slug/rank" element={<MembersOnly><LiveExamRank /></MembersOnly>} />
        </Route>

        {/* The admission portal for public university admission students: same frame, its own pages. */}
        <Route path="uni" element={<GuestWelcome><UniLayout /></GuestWelcome>}>
          <Route index element={<UniHome />} />
          <Route path="subjects" element={<UniSubjects />} />
          <Route path="model-tests" element={<UniModelTests />} />
          <Route path="notices" element={<UniNotices />} />
          <Route path="notices/:slug" element={<NoticeDetail inApp base="/uni/notices" />} />
          <Route path="current-affairs" element={<CurrentAffairs />} />
          <Route path="universities" element={<UniUniversities />} />
          <Route path="universities/:code" element={<UniUniversity />} />
          <Route path="units/:id" element={<UniUnit />} />
          <Route path="units/:id/papers/:session" element={<UniPaper />} />
          <Route path="practice/:id" element={<UniPractice />} />
          <Route path="settings" element={<UniSettings />} />
          <Route path="*" element={<Navigate to="/uni" replace />} />
        </Route>

        <Route path="admin/*" element={<GoToAdminPanel />} />
        <Route path="*" element={<NotFound />} />
      </Routes>
    </Suspense>
  )
}

export default function App() {
  useEffect(() => {
    loadNotices()
  }, [])
  return (
    <AppProvider>
      <BrowserRouter>
        <TopLoadingBar />
        <PageTracker />
        <ImpersonationBar />
        <Preloader />
        <AppRoutes />
        <LazySignupPrompt />
      </BrowserRouter>
      <LazyToaster />
    </AppProvider>
  )
}
