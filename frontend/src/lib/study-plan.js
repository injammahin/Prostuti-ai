import { FREE_TOPICS, TARGET_SUBJECTS } from "@/lib/bcs-target"
import { FORECAST } from "@/lib/bcs-target-forecast"

/**
 * The day-by-day study plan to the 52nd Special BCS preliminary. Pure: the same start and exam dates always give the
 * same plan, so a student's ticks (saved by day number and task key) stay where they were.
 *
 * - Days run from the start date to two days before the prelim; the day before is left for rest.
 * - A study day: read one topic, practise the topic read the day before (spaced repetition), and 20 intelligence
 *   questions. The reading order alternates a heavy and a light topic from different subjects.
 * - Every 7th day: revise that week's topics and sit a model test. The last two days: full revision and full mocks.
 * - Week 1 uses only the free topics, so it works without Pro.
 * - Weight = past marks and the 52nd forecast, raised for the five subjects of the special BCS MCQ. When the days are
 *   fewer than the topics, the lightest topics of a subject are read together; when there are more, the heaviest are
 *   read again.
 */

export const PLAN_KEY = "bd3-study-plan-v1"
export const DEFAULT_PRELIM = "2027-03-26"
export const FREE_DAYS = 7
/** The prelim date from the admin settings as "YYYY-MM-DD", or the default while they load or when unset. */
export const prelimOf = (exam) => (/^\d{4}-\d{2}-\d{2}/.test(exam?.prelim ?? "") ? exam.prelim.slice(0, 10) : DEFAULT_PRELIM)
/** The 150-mark MCQ of the 52nd Special BCS: these subjects carry 30 marks each. */
const FOCUS = new Set(["bangla", "english", "bd-affairs", "intl-affairs", "math"])
const INTEL = "intelligence"
const DAY = 86400000

/** Today in Bangladesh as "YYYY-MM-DD". */
export const todayDhaka = (now = new Date()) => {
  // Built from parts: some browsers write en-CA dates as M/D/YYYY.
  const parts = Object.fromEntries(
    new Intl.DateTimeFormat("en-US", { timeZone: "Asia/Dhaka", year: "numeric", month: "2-digit", day: "2-digit" }).formatToParts(now).map((p) => [p.type, p.value]),
  )
  return `${parts.year}-${parts.month}-${parts.day}`
}

const toUtc = (date) => Date.UTC(...date.split("-").map((n, i) => (i === 1 ? n - 1 : Number(n))))
/** Whole days from one "YYYY-MM-DD" to another. */
export const daysBetween = (from, to) => Math.round((toUtc(to) - toUtc(from)) / DAY)
/** The "YYYY-MM-DD" a number of days after a date. */
export const addDays = (date, n) => new Date(toUtc(date) + n * DAY).toISOString().slice(0, 10)

/** "8–10" → 9, "2" → 2, missing → undefined. */
function avgMarks(text) {
  const nums = String(text ?? "").match(/\d+(\.\d+)?/g)
  return nums ? nums.reduce((a, b) => a + Number(b), 0) / nums.length : undefined
}

/** How much study time a topic deserves. */
export function topicWeight(subject, topic) {
  const forecast = FORECAST[`${subject.slug}/${topic.id}`]
  const avg = avgMarks(topic.marks)
  const known = [forecast, avg].filter((n) => n !== undefined)
  const base = known.length ? known.reduce((a, b) => a + b, 0) / known.length : (subject.marks / subject.topics.length) * 0.8
  return base * (FOCUS.has(subject.slug) ? 1.5 : 1)
}

const item = (subject, topic) => ({ subject: subject.slug, topic: topic.id })

/** Joins the lightest units of one subject until there are at most `max` units (free topics are never joined). */
function mergeUnits(units, max) {
  const list = [...units]
  let cap = 3
  while (list.length > max) {
    let best = -1
    let bestW = Infinity
    for (let i = 0; i < list.length; i++) {
      if (list[i].free || list[i].items.length >= cap) continue
      for (let j = i + 1; j < list.length; j++) {
        const [a, b] = [list[i], list[j]]
        if (b.free || b.subject !== a.subject || b.items.length + a.items.length > cap) continue
        if (a.weight + b.weight < bestW) {
          bestW = a.weight + b.weight
          best = [i, j]
        }
      }
    }
    if (best === -1) {
      if (cap >= 12) break
      cap += 3
      continue
    }
    const [i, j] = best
    list[i] = { ...list[i], items: [...list[i].items, ...list[j].items], weight: list[i].weight + list[j].weight }
    list.splice(j, 1)
  }
  // Still too many (very few days left): keep the heaviest, free topics first.
  if (list.length > max) return [...list].sort((a, b) => Number(b.free) - Number(a.free) || b.weight - a.weight).slice(0, max)
  return list
}

/** Heavy, light, heavy, light…, never the same subject twice in a row when it can be helped. */
function interleave(units) {
  const sorted = [...units].sort((a, b) => b.weight - a.weight)
  const half = Math.ceil(sorted.length / 2)
  const queues = [sorted.slice(0, half), sorted.slice(half)]
  const out = []
  let turn = 0
  while (queues[0].length || queues[1].length) {
    const q = queues[turn].length ? queues[turn] : queues[1 - turn]
    const prev = out.at(-1)?.subject
    let k = q.findIndex((u, idx) => idx < 6 && u.subject !== prev)
    if (k === -1) k = 0
    out.push(q.splice(k, 1)[0])
    turn = 1 - turn
  }
  return out
}

/**
 * Builds the plan. Returns { start, prelim, days: [{ index, date, kind: "study" | "revision" | "final", free, tasks }] }.
 * A task: { key, kind: "read" | "practice" | "intel" | "revise" | "mock", items: [{ subject, topic }], repeat?, link }.
 * `available(subjectSlug, topicId)` leaves out topics with no notes yet.
 */
export function buildPlan({ start, prelim = DEFAULT_PRELIM, subjects = TARGET_SUBJECTS, available = () => true, freeTopics = FREE_TOPICS, freeDays = FREE_DAYS } = {}) {
  const total = Math.max(0, daysBetween(start, prelim) - 1)
  const finalFrom = Math.max(0, total - 2)
  const kindOf = (i) => (i >= finalFrom ? "final" : i % 7 === 6 ? "revision" : "study")
  const kinds = Array.from({ length: total }, (_, i) => kindOf(i))
  const studyDays = kinds.filter((k) => k === "study").length

  const freeStudy = kinds.slice(0, freeDays).filter((k) => k === "study").length

  // Units to read, outside the intelligence test (which has its own daily slot).
  const units = []
  const intel = []
  for (const s of subjects) {
    s.topics.forEach((t, idx) => {
      if (!available(s.slug, t.id)) return
      const free = idx < freeTopics
      if (s.slug === INTEL) intel.push({ ...item(s, t), free })
      else units.push({ subject: s.slug, items: [item(s, t)], weight: topicWeight(s, t), free })
    })
  }
  // Only the free topics that week 1 needs stay on their own; the rest are planned like any other topic.
  const keep = new Set([...units].filter((u) => u.free).sort((a, b) => b.weight - a.weight).slice(0, freeStudy))
  units.forEach((u) => (u.free = keep.has(u)))
  const merged = mergeUnits(units, studyDays)
  const freeUnits = interleave(merged.filter((u) => u.free))
  const head = freeUnits.slice(0, freeStudy)
  const order = [...head, ...interleave([...freeUnits.slice(freeStudy), ...merged.filter((u) => !u.free)])]
  // Spare days: read the heaviest units again.
  const byWeight = [...merged].sort((a, b) => b.weight - a.weight)
  for (let r = 0; order.length < studyDays && byWeight.length; r++) order.push({ ...byWeight[r % byWeight.length], repeat: Math.floor(r / byWeight.length) + 1 })

  const freeIntel = intel.filter((t) => t.free)
  const paidIntel = intel.filter((t) => !t.free)
  const seenIntel = new Set()
  let intelTurn = 0
  const intelTask = (i) => {
    const pool = i < freeDays || !paidIntel.length ? (freeIntel.length ? freeIntel : intel) : [...paidIntel, ...freeIntel]
    if (!pool.length) return null
    const t = i < freeDays ? pool[i % pool.length] : pool[intelTurn++ % pool.length]
    const first = !seenIntel.has(t.topic)
    seenIntel.add(t.topic)
    const path = `/app/bcs-target/${t.subject}/${t.topic}`
    return { key: `i:${t.topic}`, kind: "intel", items: [t], first, link: first ? path : `${path}/practice` }
  }
  const topicPath = (u) => `/app/bcs-target/${u.items[0].subject}/${u.items[0].topic}`

  const days = []
  let next = 0
  let pending = null
  let weekRead = []
  for (let i = 0; i < total; i++) {
    const kind = kinds[i]
    const tasks = []
    if (kind === "study") {
      const unit = order[next++]
      if (pending) tasks.push({ key: `p:${pending.items[0].subject}/${pending.items[0].topic}`, kind: "practice", items: pending.items, subject: pending.subject, link: `${topicPath(pending)}/practice` })
      if (unit) {
        tasks.unshift({ key: `r:${unit.items[0].subject}/${unit.items[0].topic}`, kind: "read", items: unit.items, subject: unit.subject, repeat: unit.repeat, link: topicPath(unit) })
        weekRead.push(unit)
      }
      pending = unit ?? null
    } else if (kind === "revision") {
      const items = weekRead.flatMap((u) => u.items)
      if (items.length) tasks.push({ key: "rev", kind: "revise", items, link: `/app/bcs-target/${items[0].subject}/${items[0].topic}` })
      tasks.push({ key: "mock", kind: "mock", items: [], link: "/app/model-test" })
      weekRead = []
    } else {
      if (pending && i === finalFrom) {
        tasks.push({ key: `p:${pending.items[0].subject}/${pending.items[0].topic}`, kind: "practice", items: pending.items, subject: pending.subject, link: `${topicPath(pending)}/practice` })
        pending = null
      }
      tasks.push({ key: i === total - 1 ? "rev-last" : "rev-all", kind: "revise", items: [], final: true, link: "/app/bcs-target" })
      tasks.push({ key: "mock", kind: "mock", items: [], full: true, link: "/app/model-test" })
    }
    if (kind !== "final") {
      const intelT = intelTask(i)
      if (intelT) tasks.push(intelT)
    }
    days.push({ index: i, date: addDays(start, i), kind, free: i < freeDays, tasks })
  }
  return { start, prelim, days }
}

/** The saved plan state: { start, done: { [dayIndex]: [taskKey] } }, or null. */
export function readPlanState() {
  try {
    const saved = JSON.parse(localStorage.getItem(PLAN_KEY) ?? "null")
    if (typeof saved?.start !== "string" || !/^\d{4}-\d{2}-\d{2}$/.test(saved.start) || Number.isNaN(toUtc(saved.start))) return null
    // A start date ahead of today (the phone's clock was wrong) would hide today: start today instead.
    const start = saved.start > todayDhaka() ? todayDhaka() : saved.start
    // Only lists of task keys survive, so a broken value can never crash the ticks.
    const done = {}
    if (start === saved.start && saved.done && typeof saved.done === "object") {
      Object.entries(saved.done).forEach(([day, keys]) => {
        if (Array.isArray(keys)) done[day] = keys.filter((k) => typeof k === "string")
      })
    }
    return { start, done }
  } catch {
    return null
  }
}

export function savePlanState(state) {
  try {
    localStorage.setItem(PLAN_KEY, JSON.stringify(state))
  } catch {
    // private mode: the plan still works for this visit
  }
}

export const isDayDone = (day, done) => day.tasks.length > 0 && day.tasks.every((t) => done[day.index]?.includes(t.key))

/** Days in a row, up to today, with every task ticked (today counts only once it is complete). */
export function streakOf(plan, done, todayIndex) {
  let n = 0
  let i = Math.min(todayIndex, plan.days.length - 1)
  if (i >= 0 && !isDayDone(plan.days[i], done)) i--
  for (; i >= 0 && isDayDone(plan.days[i], done); i--) n++
  return n
}
