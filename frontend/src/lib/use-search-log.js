import { useEffect, useRef } from "react"
import { siteApi } from "@/lib/api"

/**
 * Tells the admin what visitors search for: once they stop typing for a moment, the search and how many
 * results it found are logged (each distinct search once per page). `results` may be null while loading.
 */
export function useSearchLog(query, source, results, { delay = 1500 } = {}) {
  const sent = useRef(new Set())

  useEffect(() => {
    const text = (query || "").trim()
    if (text.length < 2 || results === null || results === undefined) return
    const key = text.toLowerCase()
    if (sent.current.has(key)) return
    const timer = setTimeout(() => {
      sent.current.add(key)
      siteApi.logSearch(text.slice(0, 120), source, results)
    }, delay)
    return () => clearTimeout(timer)
  }, [query, source, results, delay])
}
