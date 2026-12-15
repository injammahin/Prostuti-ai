import { useEffect, useRef, useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faChevronLeft, faChevronRight, faQuoteLeft, faStar } from "@fortawesome/free-solid-svg-icons"
import { faStar as faStarEmpty } from "@fortawesome/free-regular-svg-icons"
import { useApi } from "@/lib/use-api"
import { reviewsApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { cn } from "@/lib/utils"

/** How long each card stays before the slider moves on by itself. */
const AUTO_MS = 5000

function Stars({ rating, className }) {
  return (
    <span className={cn("inline-flex gap-0.5 text-amber-400", className)} role="img" aria-label={`${rating} / 5`}>
      {[1, 2, 3, 4, 5].map((n) => (
        <FontAwesomeIcon key={n} icon={n <= rating ? faStar : faStarEmpty} />
      ))}
    </span>
  )
}

function ReviewCard({ review }) {
  const { L, fmtDate } = useApp()
  const name = review.name || L("A student", "একজন শিক্ষার্থী")
  const message = review.message || L("Rated bd3schools", "bd3schools-কে রেটিং দিয়েছেন")

  return (
    <figure className="card relative flex h-full snap-start flex-col p-5 md:p-6">
      <FontAwesomeIcon icon={faQuoteLeft} className="absolute top-5 right-5 text-3xl text-primary/10" aria-hidden="true" />
      <Stars rating={review.rating} />
      <blockquote className={cn("mt-3 flex-1 leading-relaxed", !review.message && "text-muted-foreground italic")}>{message}</blockquote>
      <figcaption className="mt-5 flex items-center gap-3 border-t pt-4">
        <span className="grid size-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-primary to-sky-500 font-bold text-white">
          {name.trim().charAt(0).toUpperCase()}
        </span>
        <span className="min-w-0">
          <span className="block truncate font-semibold">{name}</span>
          <span className="block text-xs text-muted-foreground">{fmtDate(review.date, { day: "numeric", month: "short", year: "numeric" })}</span>
        </span>
      </figcaption>
    </figure>
  )
}

/** Reviews picked in the admin panel ("Show on website"), as a sliding row of cards with the average rating. */
export default function ReviewsSlider({ className }) {
  const { L, num } = useApp()
  const { data } = useApi(() => reviewsApi.list(), [], { key: "reviews" })
  const track = useRef(null)
  const [paused, setPaused] = useState(false)
  const reviews = data?.data?.reviews ?? []
  const average = data?.data?.average ?? 0
  const count = data?.data?.count ?? 0

  const slide = (direction) => {
    const el = track.current
    if (!el) return
    const card = el.firstElementChild
    const step = card ? card.getBoundingClientRect().width + 20 : el.clientWidth
    const atEnd = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4
    if (direction > 0 && atEnd) el.scrollTo({ left: 0, behavior: "smooth" })
    else el.scrollBy({ left: direction * step, behavior: "smooth" })
  }

  useEffect(() => {
    if (paused || reviews.length < 2 || window.matchMedia("(prefers-reduced-motion: reduce)").matches) return
    const timer = setInterval(() => slide(1), AUTO_MS)
    return () => clearInterval(timer)
  }, [paused, reviews.length])

  if (reviews.length === 0) return null

  return (
    <section className={className} aria-labelledby="reviews-title">
      <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
          <h2 id="reviews-title" className="text-2xl font-extrabold md:text-3xl">{L("What students say", "শিক্ষার্থীরা যা বলছেন")}</h2>
          {count > 0 && (
            <p className="mt-2 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
              <span className="text-2xl font-extrabold text-foreground">{num(average.toFixed(1))}</span>
              <Stars rating={Math.round(average)} />
              <span>{L(`average from ${count} ratings`, `${num(count)}টি রেটিংয়ের গড়`)}</span>
            </p>
          )}
        </div>
        {reviews.length > 1 && (
          <div className="flex gap-2">
            <button type="button" onClick={() => slide(-1)} aria-label={L("Previous review", "আগের রিভিউ")} className="grid size-10 place-items-center rounded-full border bg-card transition hover:border-primary/40 hover:text-primary">
              <FontAwesomeIcon icon={faChevronLeft} />
            </button>
            <button type="button" onClick={() => slide(1)} aria-label={L("Next review", "পরের রিভিউ")} className="grid size-10 place-items-center rounded-full border bg-card transition hover:border-primary/40 hover:text-primary">
              <FontAwesomeIcon icon={faChevronRight} />
            </button>
          </div>
        )}
      </div>
      <div
        ref={track}
        onMouseEnter={() => setPaused(true)}
        onMouseLeave={() => setPaused(false)}
        onTouchStart={() => setPaused(true)}
        onFocus={() => setPaused(true)}
        onBlur={() => setPaused(false)}
        className="-mx-1 flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-smooth px-1 pb-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
      >
        {reviews.map((review) => (
          <div key={review.id} className="w-[85%] shrink-0 snap-start sm:w-[calc(50%-0.625rem)] lg:w-[calc(33.333%-0.834rem)]">
            <ReviewCard review={review} />
          </div>
        ))}
      </div>
    </section>
  )
}
