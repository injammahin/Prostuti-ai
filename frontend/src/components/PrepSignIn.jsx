import GuestSaveBanner from "@/components/GuestSaveBanner"
import { useApp } from "@/lib/app-context"
import { prepTopic } from "@/lib/prep-topic"

/**
 * "Get prepared for the NSI exam: sign in free", for guests reading a notice, an article or a question.
 * `topic` is any text about the page (its title, tags, exam) and picks the exam named.
 */
export default function PrepSignIn({ topic, className }) {
  const { L } = useApp()
  const [en, bn] = prepTopic(topic)

  return (
    <GuestSaveBanner
      className={className}
      dismissKey="prep-sign-in"
      title={L(`Get prepared for ${en}: sign in free`, `${bn}-এর প্রস্তুতি শুরু করুন: ফ্রি সাইন ইন`)}
      subtitle={L(
        "Save questions, track your progress and get alerts for new circulars. 1 click with Google.",
        "প্রশ্ন সংরক্ষণ, অগ্রগতি দেখা ও নতুন বিজ্ঞপ্তির অ্যালার্ট। গুগল দিয়ে ১ ক্লিকেই।"
      )}
    />
  )
}
