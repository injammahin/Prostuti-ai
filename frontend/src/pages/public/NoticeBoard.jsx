import { Fragment, useMemo, useState } from "react"
import AdSlot from "@/components/AdSlot"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faCalculator, faMagnifyingGlass, faXmark } from "@fortawesome/free-solid-svg-icons"
import { EmptyState, NoticeCard } from "@/components/shared"
import { Input } from "@/components/ui/input"
import { ProBanner } from "@/components/ProNudge"
import { notices } from "@/lib/data"
import { useApp } from "@/lib/app-context"
import { useNoticesVersion } from "@/lib/notices-store"
import ServerPage from "@/pages/public/ServerPage"
import { useSearchLog } from "@/lib/use-search-log"

/** The public notice board: Laravel's list, with a search through the newest notices. */
export default function NoticeBoard() {
  const { L } = useApp()
  const version = useNoticesVersion()
  const [q, setQ] = useState("")
  const found = useMemo(() => {
    const words = q.trim().toLowerCase()
    return words ? notices.filter((n) => [n.title, n.title_bn, n.org, n.post, n.summary, n.summary_bn].join(" ").toLowerCase().includes(words)) : null
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [q, version])
  useSearchLog(q, "notices", found ? found.length : null)

  return (
    <>
      <div className="mx-auto max-w-3xl px-4 pt-6">
        <ProBanner place="notices" className="mb-3" />
        <div className="relative">
          <FontAwesomeIcon icon={faMagnifyingGlass} className="absolute top-1/2 left-3.5 -translate-y-1/2 text-sm text-muted-foreground" />
          <Input value={q} onChange={(e) => setQ(e.target.value)} placeholder={L("Search circulars, organisations…", "বিজ্ঞপ্তি বা প্রতিষ্ঠান খুঁজুন…")} className="h-11 rounded-full bg-card pl-10 text-base md:text-sm" aria-label="Search notices" />
          {q && (
            <button onClick={() => setQ("")} className="absolute top-1/2 right-3 -translate-y-1/2 text-muted-foreground" aria-label="Clear search">
              <FontAwesomeIcon icon={faXmark} />
            </button>
          )}
        </div>
        <div className="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-primary/20 bg-primary/5 px-3.5 py-2.5 text-xs">
          <span className="text-muted-foreground">
            {L("Not sure which open circulars you qualify for?", "কোন সার্কুলারে আপনার বয়স ও যোগ্যতা আছে বুঝতে পারছেন না?")}
          </span>
          <Link to="/age-calculator" className="inline-flex items-center gap-1.5 font-semibold text-primary hover:underline">
            <FontAwesomeIcon icon={faCalculator} />
            {L("Check age & eligibility", "বয়স ও যোগ্যতা যাচাই করুন")}
          </Link>
          <Link to="/photo-signature-resizer" className="inline-flex items-center gap-1.5 font-semibold text-primary hover:underline">
            {L("Resize photo & signature", "ছবি ও স্বাক্ষর রিসাইজ করুন")}
          </Link>
        </div>
      </div>
      {found ? (
        <div className="mx-auto max-w-3xl space-y-3 px-4 py-6">
          {found.length ? found.map((n, i) => <Fragment key={n.slug}><NoticeCard n={n} />{i % 5 === 4 && <AdSlot className="my-2" />}</Fragment>) : <EmptyState icon={<FontAwesomeIcon icon={faMagnifyingGlass} />} title={L("No notices match", "কোনো নোটিশ পাওয়া যায়নি")} />}
        </div>
      ) : (
        <ServerPage lang="en" />
      )}
    </>
  )
}
