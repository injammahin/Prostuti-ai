import { useApp } from "@/lib/app-context"

const MONTHS = ["জানুয়ারি", "ফেব্রুয়ারি", "মার্চ", "এপ্রিল", "মে", "জুন", "জুলাই", "আগস্ট", "সেপ্টেম্বর", "অক্টোবর", "নভেম্বর", "ডিসেম্বর"]
const MONTHS_EN = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"]

/**
 * The launch offer line under a Pro price: the regular price struck through and the real last day. Shown only while
 * the server says the launch price is on, so it disappears on its own when the price goes up.
 */
export default function LaunchNote({ plan, onDark = false, className = "" }) {
  const { L, num } = useApp()
  const launch = plan?.launch
  if (!launch?.until || !launch?.regular_price) return null
  const [, m, d] = launch.until.split("-").map(Number)
  const tone = onDark ? "text-white/90" : "text-rose-700 dark:text-rose-300"
  return (
    <span className={`bn block text-sm font-bold ${tone} ${className}`}>
      <s className="opacity-70">৳{num(launch.regular_price)}</s>{" "}
      {L(`Launch price until ${d} ${MONTHS_EN[m - 1]}, then ৳${launch.regular_price}`, `লঞ্চ অফার ${num(d)} ${MONTHS[m - 1]} পর্যন্ত, এরপর ৳${num(launch.regular_price)}`)}
    </span>
  )
}
