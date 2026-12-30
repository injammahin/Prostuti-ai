import { useEffect, useState } from "react"
import { liveExamsApi } from "@/lib/api"

// One request per visit: every promo and the top-ranks card share it.
let spotlightPromise = null
export function loadSpotlight() {
  spotlightPromise ??= liveExamsApi.spotlight().catch(() => null)
  return spotlightPromise
}

/** The spotlight (next/live/last weekly live test), or null while loading or when the server has none. */
export function useSpotlight() {
  const [spot, setSpot] = useState(null)
  useEffect(() => {
    let cancelled = false
    loadSpotlight().then((data) => !cancelled && setSpot(data))
    return () => {
      cancelled = true
    }
  }, [])
  return spot
}
