import { useEffect, useState } from "react"
import { loadSettings } from "@/lib/site-settings"

/** Shown until the server answers; the server's PRO_PRICE / PRO_DAYS are the real values. */
export const PRO_DEFAULT = { price: 49, days: 30 }

/** The Pro price and days from the server, so every banner shows the same price as the payment page. */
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
