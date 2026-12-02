import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBullhorn } from "@fortawesome/free-solid-svg-icons"
import { PageHeader, NoticeCard, EmptyState } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { useNoticesVersion } from "@/lib/notices-store"
import { admissionNotices } from "@/pages/uni/shared"

export default function UniNotices() {
  useNoticesVersion()
  const { L } = useApp()
  const list = admissionNotices()

  return (
    <div>
      <PageHeader
        title={L("Admission notices", "ভর্তি বিজ্ঞপ্তি")}
        subtitle={L("Admission circulars, test dates and results. The nearest date comes first.", "ভর্তি বিজ্ঞপ্তি, পরীক্ষার তারিখ ও ফলাফল। সবচেয়ে কাছের তারিখ আগে।")}
      />
      {list.length ? (
        <div className="grid gap-3">
          {list.map((n) => (
            <NoticeCard key={n.slug} n={n} base="/uni/notices" />
          ))}
        </div>
      ) : (
        <EmptyState
          icon={<FontAwesomeIcon icon={faBullhorn} />}
          title={L("No admission notices yet", "এখনো কোনো ভর্তি বিজ্ঞপ্তি নেই")}
          text={L("They appear here as soon as they are published.", "প্রকাশ হলেই এখানে দেখাবে।")}
        />
      )}
    </div>
  )
}
