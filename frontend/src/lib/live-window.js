import { useEffect, useState } from "react"

const MIN = 60 * 1000
/** The popup asks people to register from 30 minutes before the start, and to join until 45 minutes after it. */
export const BEFORE_START = 30 * MIN
export const JOIN_UNTIL = 45 * MIN

/** Friday 7:30–8:45 pm in Bangladesh, the weekly live test's own time: every other popup on the site waits. */
export function isLiveQuietTime(now = Date.now()) {
  const dhaka = new Date(now + 6 * 60 * MIN)
  const minutes = dhaka.getUTCHours() * 60 + dhaka.getUTCMinutes()
  return dhaka.getUTCDay() === 5 && minutes >= 19 * 60 + 30 && minutes < 20 * 60 + 45
}

/** "register" before the start, "join" just after it, or null: the stage of an exam for the popup. */
export function liveStage(exam, now = Date.now()) {
  if (!exam?.starts_at) return null
  const start = Date.parse(exam.starts_at)
  if (now >= start - BEFORE_START && now < start) return "register"
  if (now >= start && now < start + JOIN_UNTIL) return "join"
  return null
}

/** Re-checked every 30 seconds, so a page left open goes quiet at 7:30 pm without a reload. */
export function useLiveQuietTime() {
  const [quiet, setQuiet] = useState(() => isLiveQuietTime())
  useEffect(() => {
    const id = setInterval(() => setQuiet(isLiveQuietTime()), 30 * 1000)
    return () => clearInterval(id)
  }, [])
  return quiet
}
