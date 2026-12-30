import { useState } from "react"
import { toast } from "sonner"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faQuoteLeft, faStar, faUsers } from "@fortawesome/free-solid-svg-icons"
import { faStar as faStarEmpty } from "@fortawesome/free-regular-svg-icons"
import { Button } from "@/components/ui/button"
import { useApi } from "@/lib/use-api"
import { reviewsApi, siteApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"
import { useProPrice } from "@/lib/pro-price"

/** The Pro-user count is shown only from this many up, so a tiny number never puts anyone off. */
const MIN_USERS = 20

/** Plain facts about Pro, true for everyone. */
const FACTS = [
  ["10", "Pro model tests", "টি Pro মডেল টেস্ট"],
  ["200", "questions in each", "প্রশ্ন প্রতিটিতে"],
  ["40+", "BCS papers analysed", "বিসিএসের প্রশ্ন বিশ্লেষণ"],
]

/**
 * Trust on the Pro page: real numbers, real reviews from Pro users (shown only after the admin approves them),
 * and a form so Pro users can leave their own.
 */
export default function ProReviews() {
  const { L, num, isPro } = useApp()
  const { price } = useProPrice()
  const facts = [...FACTS, [`৳${num(price)}`, "once, until the 52nd BCS ends, no auto-renew", "একবারই, ৫২তম বিসিএস শেষ পর্যন্ত, অটো-রিনিউ নেই"]]
  const { data } = useApi(() => reviewsApi.list("pro"), [], { key: "reviews-pro" })
  const reviews = data?.reviews ?? []
  const users = data?.pro_users ?? 0

  return (
    <section className="space-y-4">
      <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
        {facts.map(([n, en, bn]) => (
          <div key={en} className="card p-3 text-center">
            <p className="text-xl font-extrabold text-indigo-600 dark:text-indigo-300">{num(n)}</p>
            <p className="bn text-xs text-muted-foreground">{L(en, bn)}</p>
          </div>
        ))}
      </div>

      {users >= MIN_USERS && (
        <p className="bn flex items-center justify-center gap-2 text-sm font-semibold text-indigo-700 dark:text-indigo-300">
          <FontAwesomeIcon icon={faUsers} /> {L(`${users} students are using Pro now`, `এখন ${num(users)} জন শিক্ষার্থী Pro ব্যবহার করছেন`)}
        </p>
      )}

      {reviews.length > 0 && (
        <div>
          <h2 className="bn mb-3 font-bold">
            {L("What Pro users say", "Pro ব্যবহারকারীরা যা বলছেন")}
            {data.count >= 3 && <span className="ml-2 text-sm font-normal text-muted-foreground">★ {num(data.average)} ({num(data.count)})</span>}
          </h2>
          <div className="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0">
            {reviews.slice(0, 10).map((r) => (
              <figure key={r.id} className="card relative w-[85%] shrink-0 snap-start p-4 sm:w-auto">
                <FontAwesomeIcon icon={faQuoteLeft} className="absolute top-4 right-4 text-2xl text-indigo-500/10" aria-hidden="true" />
                <Stars rating={r.rating} />
                <blockquote className="bn mt-2 text-sm leading-relaxed">{r.message}</blockquote>
                <figcaption className="mt-3 text-xs font-semibold text-muted-foreground">
                  {r.name || L("A Pro user", "একজন Pro ব্যবহারকারী")} · <span className="text-indigo-600 dark:text-indigo-300">Pro</span>
                </figcaption>
              </figure>
            ))}
          </div>
        </div>
      )}

      {isPro && <ReviewForm />}
    </section>
  )
}

function Stars({ rating, className }) {
  return (
    <span className={cn("inline-flex gap-0.5 text-amber-400", className)} role="img" aria-label={`${rating} / 5`}>
      {[1, 2, 3, 4, 5].map((n) => (
        <FontAwesomeIcon key={n} icon={n <= rating ? faStar : faStarEmpty} />
      ))}
    </span>
  )
}

/** Pro users tell us how Pro is going; the admin picks which ones appear on the page. */
function ReviewForm() {
  const { L } = useApp()
  const [rating, setRating] = useState(0)
  const [message, setMessage] = useState("")
  const [sending, setSending] = useState(false)
  const [sent, setSent] = useState(false)

  if (sent) {
    return <p className="card bn p-4 text-center text-sm">{L("Thank you for your review!", "আপনার মতামতের জন্য ধন্যবাদ!")}</p>
  }

  const send = async (e) => {
    e.preventDefault()
    setSending(true)
    try {
      await siteApi.sendFeedback({ kind: "pro", rating, message: message.trim(), context: "pro-page" })
      setSent(true)
    } catch {
      toast.error(L("Could not send. Please try again.", "পাঠানো যায়নি। আবার চেষ্টা করুন।"))
    } finally {
      setSending(false)
    }
  }

  return (
    <form onSubmit={send} className="card space-y-3 p-4">
      <p className="bn font-bold">{L("How is Pro helping you?", "Pro আপনার প্রস্তুতিতে কেমন কাজে দিচ্ছে?")}</p>
      <div className="flex gap-1">
        {[1, 2, 3, 4, 5].map((n) => (
          <button key={n} type="button" onClick={() => setRating(n)} className="p-1 text-2xl text-amber-400" aria-label={`${n} / 5`}>
            <FontAwesomeIcon icon={n <= rating ? faStar : faStarEmpty} />
          </button>
        ))}
      </div>
      <textarea
        value={message}
        onChange={(e) => setMessage(e.target.value)}
        rows={3}
        maxLength={2000}
        placeholder={L("What did you get from Pro?", "Pro থেকে কী সুবিধা পেলেন, লিখুন…")}
        className="bn w-full rounded-xl border bg-background p-3 text-sm"
      />
      <Button type="submit" disabled={sending || !rating || message.trim().length < 5} className="rounded-full bg-indigo-600 text-white hover:bg-indigo-700">
        {L("Send review", "মতামত পাঠান")}
      </Button>
    </form>
  )
}
