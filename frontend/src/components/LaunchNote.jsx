import { useEffect, useState } from "react"
import { useApp } from "@/lib/app-context"

const MONTHS = ["জানুয়ারি", "ফেব্রুয়ারি", "মার্চ", "এপ্রিল", "মে", "জুন", "জুলাই", "আগস্ট", "সেপ্টেম্বর", "অক্টোবর", "নভেম্বর", "ডিসেম্বর"]
const MONTHS_EN = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"]

/** The launch offer's last moment: the end of its last day in Bangladesh (UTC+6). */
const launchEnd = (launch) => (launch?.until ? Date.parse(`${launch.until}T23:59:59+06:00`) : NaN)

/** Milliseconds left in the launch offer, refreshed every `tick` ms; null when there is no running offer. */
function useLaunchLeft(launch, tick = 60000) {
  const end = launchEnd(launch)
  const [now, setNow] = useState(() => Date.now())
  useEffect(() => {
    if (Number.isNaN(end)) return undefined
    const id = setInterval(() => setNow(Date.now()), tick)
    return () => clearInterval(id)
  }, [end, tick])
  if (Number.isNaN(end) || end <= now) return null
  return end - now
}

/** The running launch offer as numbers for custom layouts: regular price, saving and the last day; null when none runs. */
export function useLaunchOffer(plan) {
  const launch = plan?.launch
  const left = useLaunchLeft(launch)
  if (!launch?.until || !launch?.regular_price || left === null) return null
  const [, m, d] = launch.until.split("-").map(Number)
  return { regular: launch.regular_price, saving: launch.regular_price - (plan?.price ?? 0), day: d, monthBn: MONTHS[m - 1], monthEn: MONTHS_EN[m - 1] }
}

/**
 * The launch offer line under a Pro price: the regular price struck through, the saving, the real last day and how many
 * days are left. Shown only while the server says the launch price is on, so it disappears on its own when the price goes up.
 */
export default function LaunchNote({ plan, onDark = false, className = "" }) {
  const { L, num } = useApp()
  const launch = plan?.launch
  const left = useLaunchLeft(launch)
  if (!launch?.until || !launch?.regular_price || left === null) return null
  const [, m, d] = launch.until.split("-").map(Number)
  const days = Math.ceil(left / 86400000)
  const saving = launch.regular_price - (plan?.price ?? 0)
  const tone = onDark ? "text-white/90" : "text-rose-700 dark:text-rose-300"
  const chip = onDark ? "bg-white/20 text-white" : "bg-rose-600 text-white"
  const urgent =
    days <= 1
      ? L(`Last day today! ৳${launch.regular_price} from tomorrow`, `আজই শেষ দিন! কাল থেকে ৳${num(launch.regular_price)}`)
      : days <= 7
        ? L(`Only ${days} days left, then ৳${launch.regular_price}`, `আর মাত্র ${num(days)} দিন, এরপর ৳${num(launch.regular_price)}`)
        : L(`${days} days left, then ৳${launch.regular_price}`, `আর ${num(days)} দিন বাকি, এরপর ৳${num(launch.regular_price)}`)
  return (
    <span className={`bn block text-sm font-bold ${tone} ${className}`}>
      <s className="opacity-70">৳{num(launch.regular_price)}</s>{" "}
      {saving > 0 && <span className={`mx-0.5 inline-block rounded-full px-2 py-px text-xs ${chip}`}>{L(`Save ৳${saving}`, `৳${num(saving)} ছাড়`)}</span>}{" "}
      {L(`Launch price until ${d} ${MONTHS_EN[m - 1]}`, `লঞ্চ অফার ${num(d)} ${MONTHS[m - 1]} পর্যন্ত`)}
      <span className="block">⏳ {urgent}</span>
    </span>
  )
}

/** A ticking days / hours / minutes / seconds clock to the end of the launch price, for the Pro page. */
export function LaunchCountdown({ plan, className = "" }) {
  const { L, num } = useApp()
  const left = useLaunchLeft(plan?.launch, 1000)
  if (left === null || !plan?.launch?.regular_price) return null
  const s = Math.floor(left / 1000)
  const parts = [
    [Math.floor(s / 86400), L("days", "দিন")],
    [Math.floor((s % 86400) / 3600), L("hrs", "ঘণ্টা")],
    [Math.floor((s % 3600) / 60), L("min", "মিনিট")],
    [s % 60, L("sec", "সেকেন্ড")],
  ]
  return (
    <div className={`bn ${className}`}>
      <p className="text-xs font-semibold text-white/85">{L(`Price goes up to ৳${plan.launch.regular_price} in`, `দাম ৳${num(plan.launch.regular_price)} হতে বাকি`)}</p>
      <div className="mt-1 flex gap-1.5">
        {parts.map(([v, label]) => (
          <span key={label} className="min-w-12 rounded-lg bg-black/25 px-2 py-1 text-center">
            <span className="block text-lg leading-6 font-extrabold tabular-nums">{num(String(v).padStart(2, "0"))}</span>
            <span className="block text-[10px] text-white/80">{label}</span>
          </span>
        ))}
      </div>
    </div>
  )
}
