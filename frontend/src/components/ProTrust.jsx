import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faStar, faUserGraduate, faUsers } from "@fortawesome/free-solid-svg-icons"
import { useApp } from "@/lib/app-context"
import { reviewsApi } from "@/lib/api"
import { useProPrice } from "@/lib/pro-price"
import { useApi } from "@/lib/use-api"
import { cn } from "@/lib/utils"

/** The Pro reviews and real Pro-user count, loaded once and shared by every Pro box on the page. */
export function useProTrust() {
  const { min_users: minUsers = 10, students = 0 } = useProPrice()
  const { data } = useApi(() => reviewsApi.list("pro"), [], { key: "reviews-pro" })
  const users = data?.pro_users ?? 0
  return { data, users, students, showUsers: users >= minUsers, showRating: (data?.count ?? 0) >= 3 }
}

/** "★ ৪.৮ (১২ রিভিউ) · ৪০০+ শিক্ষার্থী আমাদের সাথে · ৩৫ জন Pro": the admin's numbers, each once it means something. */
export default function ProTrust({ className }) {
  const { L, num } = useApp()
  const { data, users, students, showUsers, showRating } = useProTrust()
  if (!showUsers && !showRating && !students) return null

  return (
    <p className={cn("bn flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-semibold", className)}>
      {showRating && (
        <span className="inline-flex items-center gap-1">
          <FontAwesomeIcon icon={faStar} className="text-amber-400" /> {num(data.average)}
          <span className="font-normal text-muted-foreground">{L(`(${data.count} reviews)`, `(${num(data.count)} রিভিউ)`)}</span>
        </span>
      )}
      {students > 0 && (
        <span className="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-300">
          <FontAwesomeIcon icon={faUserGraduate} /> {L(`${students}+ students preparing with us`, `${num(students)}+ শিক্ষার্থী আমাদের সাথে প্রস্তুতি নিচ্ছেন`)}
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
