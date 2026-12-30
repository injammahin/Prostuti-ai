import { useEffect, useState } from "react"
import { loadSettings } from "@/lib/site-settings"

/** Shown until the server answers; the server's PRO_PRICE / PRO_UNTIL are the real values. */
const LAUNCH_ENDS = Date.parse("2027-01-31T23:59:59+06:00")
export const PRO_DEFAULT = Date.now() <= LAUNCH_ENDS
  ? { price: 99, days: 30, until: "2027-12-31", min_users: 10, launch: { until: "2027-01-31", regular_price: 149 } }
  : { price: 149, days: 30, until: "2027-12-31", min_users: 10, launch: null }

/** The Pro price and its end date from the server, so every banner shows the same offer as the payment page. */
export function useProPrice() {
  const [plan, setPlan] = useState(PRO_DEFAULT)
  useEffect(() => {
    let cancelled = false
    loadSettings().then((settings) => {
      if (!cancelled && settings?.pro?.price) setPlan(settings.pro)
    })
    return () => {
      cancelled = true
    }
  }, [])
  return plan
}

/** What one payment gives, as [English, Bangla]: "until the 52nd BCS ends", or "30 days" when sold by days. */
export function proPeriod(plan, num = String) {
  return plan?.until ? ["one payment, until the 52nd BCS ends", "একবারই, ৫২তম বিসিএস শেষ পর্যন্ত"] : [`${plan?.days ?? 30} days`, `${num(plan?.days ?? 30)} দিন`]
}
