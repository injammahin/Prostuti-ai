import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faStar, faUsers } from "@fortawesome/free-solid-svg-icons"
import { useApp } from "@/lib/app-context"
import { reviewsApi } from "@/lib/api"
import { useProPrice } from "@/lib/pro-price"
import { useApi } from "@/lib/use-api"
import { cn } from "@/lib/utils"

/** The Pro reviews and real Pro-user count, loaded once and shared by every Pro box on the page. */
export function useProTrust() {
  const { min_users: minUsers = 10 } = useProPrice()
  const { data } = useApi(() => reviewsApi.list("pro"), [], { key: "reviews-pro" })
  const users = data?.pro_users ?? 0
  return { data, users, showUsers: users >= minUsers, showRating: (data?.count ?? 0) >= 3 }
}

/** "★ ৪.৮ (১২ রিভিউ) · ৩৫ জন Pro": only real numbers, and only once they are big enough to mean something. */
export default function ProTrust({ className }) {
  const { L, num } = useApp()
  const { data, users, showUsers, showRating } = useProTrust()
  if (!showUsers && !showRating) return null

  return (
    <p className={cn("bn flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-semibold", className)}>
      {showRating && (
        <span className="inline-flex items-center gap-1">
          <FontAwesomeIcon icon={faStar} className="text-amber-400" /> {num(data.average)}
          <span className="font-normal text-muted-foreground">{L(`(${data.count} reviews)`, `(${num(data.count)} রিভিউ)`)}</span>
        </span>
      )}
      {showUsers && (
        <span className="inline-flex items-center gap-1.5 text-indigo-700 dark:text-indigo-300">
          <FontAwesomeIcon icon={faUsers} /> {L(`${users} students on Pro now`, `এখন ${num(users)} জন Pro ব্যবহার করছেন`)}
        </span>
      )}
    </p>
  )
}
