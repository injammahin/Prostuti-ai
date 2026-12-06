import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faHouse,
  faBookOpen,
  faStopwatch,
  faBullhorn,
  faBuildingColumns,
  faGear,
  faGraduationCap,
  faChevronRight,
  faEarthAsia,
} from "@fortawesome/free-solid-svg-icons"
import { PortalLayout } from "@/layouts/AppLayout"
import { useApp } from "@/lib/app-context"
import { groupById } from "@/lib/admission"
import { cn } from "@/lib/utils"

const groups = [
  {
    label: ["Study", "পড়াশোনা"],
    items: [
      { to: "/uni", key: "uni-home", label: ["Home", "হোম"], hint: ["Your admission plan for today", "আজকের ভর্তি প্রস্তুতি"], icon: faHouse, end: true },
      {
        to: "/uni/universities",
        key: "uni-universities",
        label: ["Universities & units", "বিশ্ববিদ্যালয় ও ইউনিট"],
        hint: ["Pick a unit: previous questions and practice", "ইউনিট বেছে নিন: বিগত প্রশ্ন ও অনুশীলন"],
        icon: faBuildingColumns,
      },
      { to: "/uni/subjects", key: "uni-subjects", label: ["My subjects", "আমার বিষয়"], hint: ["Subjects of your group's units", "আপনার ইউনিটের বিষয়"], icon: faBookOpen },
      { to: "/uni/model-tests", key: "uni-tests", label: ["Model tests", "মডেল টেস্ট"], hint: ["Timed tests for Science, Arts & Commerce", "বিজ্ঞান, মানবিক ও ব্যবসায় শিক্ষার মডেল টেস্ট"], icon: faStopwatch },
      { to: "/uni/notices", key: "uni-notices", label: ["Admission notices", "ভর্তি বিজ্ঞপ্তি"], hint: ["Circulars, dates and results", "বিজ্ঞপ্তি, তারিখ ও ফলাফল"], icon: faBullhorn },
      { to: "/uni/current-affairs", key: "uni-current-affairs", label: ["Current affairs", "সাম্প্রতিক বিষয়াবলি"], hint: ["National & international, every Sunday", "জাতীয় ও আন্তর্জাতিক, প্রতি রবিবার"], icon: faEarthAsia },
    ],
  },
  {
    label: ["Account", "অ্যাকাউন্ট"],
    items: [{ to: "/uni/settings", key: "uni-settings", label: ["Settings", "সেটিংস"], hint: ["Group, HSC year and targets", "বিভাগ, এইচএসসি সাল ও লক্ষ্য"], icon: faGear, locked: true }],
  },
]

const tabs = [
  { to: "/uni", key: "uni-home", label: ["Home", "হোম"], icon: faHouse, end: true },
  { to: "/uni/universities", key: "uni-universities", label: ["Practice", "অনুশীলন"], icon: faBuildingColumns },
  { to: "/uni/notices", key: "uni-notices", label: ["Notices", "নোটিশ"], icon: faBullhorn },
  { to: "/uni/subjects", key: "uni-subjects", label: ["Subjects", "বিষয়"], icon: faBookOpen },
]

const items = groups.flatMap((g) => g.items)
const titles = {
  ...Object.fromEntries(items.map((i) => [i.to, i.label])),
  "/uni/units": ["Unit", "ইউনিট"],
  "/uni/practice": ["Practice", "অনুশীলন"],
}

/** Top-bar badge: which portal this is and the student's group; opens settings to change it. */
function TrackBadge({ className }) {
  const { user, L } = useApp()
  const group = groupById(user?.admission?.group)
  return (
    <Link
      to="/uni/settings"
      className={cn("card flex h-11 min-w-0 items-center gap-2.5 rounded-full py-1 pr-3.5 pl-1.5 text-left transition-colors hover:border-primary/30", className)}
    >
      <span className="grid size-8 shrink-0 place-items-center rounded-full bg-secondary text-primary">
        <FontAwesomeIcon icon={faGraduationCap} className="text-xs" />
      </span>
      <span className="min-w-0 leading-tight">
        <span className="block text-[0.65rem] font-medium text-muted-foreground">{L("University admission", "বিশ্ববিদ্যালয় ভর্তি")}</span>
        <span className="block truncate text-sm font-semibold">{group ? L(...group.name) : L("Choose your group", "বিভাগ বেছে নিন")}</span>
      </span>
      <FontAwesomeIcon icon={faChevronRight} className="text-[0.6rem] text-muted-foreground" />
    </Link>
  )
}

const uniPortal = {
  home: "/uni",
  groups,
  tabs,
  moreItems: items.filter((i) => !tabs.some((t) => t.to === i.to)),
  titles,
  settings: "/uni/settings",
  alerts: null,
  search: false,
  aiChat: false,
  Switcher: TrackBadge,
  switchTo: { track: "job", to: "/app", label: ["Job preparation portal", "চাকরির প্রস্তুতি পোর্টাল"] },
}

export default function UniLayout() {
  return <PortalLayout portal={uniPortal} />
}
