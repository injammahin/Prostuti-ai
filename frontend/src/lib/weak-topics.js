import { FREE_TOPICS, TARGET_SUBJECTS } from "@/lib/bcs-target"

const KEY = "bd3-weak-topics-v1"
const MAX_IDS = 3000
/** Answers needed before the report is shown, and per topic before it can count as weak. */
export const WEAK_MIN_ANSWERS = 10
export const WEAK_MIN_PER_TOPIC = 2

/** "subject/topic" => { subject, topic, free }, for the topics of the 52nd BCS Target. */
const TOPICS = new Map(
  TARGET_SUBJECTS.flatMap((subject) => subject.topics.map((topic, i) => [`${subject.slug}/${topic.id}`, { subject, topic, free: i < FREE_TOPICS }])),
)

const keyOf = (q) => (Array.isArray(q?.target) ? `${q.target[0]}/${q.target[1]}` : null)

/**
 * The student's past-paper answers by BCS Target topic, kept in this browser across every paper they solved:
 * { topics: { "bangla/samas": { c: correct, t: answered } }, answered }.
 */
export function readWeakTopics() {
  const { topics } = load()
  return { topics, answered: Object.values(topics).reduce((n, x) => n + x.t, 0) }
}

function load() {
  try {
    const raw = JSON.parse(localStorage.getItem(KEY) || "{}") || {}
    // Keep only well-formed tallies, so an edited or half-written value can never break the report.
    const topics = {}
    if (raw.topics && typeof raw.topics === "object") {
      Object.entries(raw.topics).forEach(([key, x]) => {
        const t = Number(x?.t)
        const c = Number(x?.c)
        if (Number.isInteger(t) && Number.isInteger(c) && t > 0 && c >= 0 && c <= t) topics[key] = { c, t }
      })
    }
    return { topics, ids: Array.isArray(raw.ids) ? raw.ids : [] }
  } catch {
    return { topics: {}, ids: [] }
  }
}

/** Add the answered questions of a paper to the stored tallies; each question id is counted once. */
export function recordAnswers(questions, choices) {
  const store = load()
  const seen = new Set(store.ids)
  let changed = false
  questions.forEach((q) => {
    const key = keyOf(q)
    if (choices[q.id] === undefined || !key || !TOPICS.has(key) || seen.has(q.id)) return
    seen.add(q.id)
    store.ids.push(q.id)
    const tally = (store.topics[key] ||= { c: 0, t: 0 })
    tally.t += 1
    if (choices[q.id] === q.answer_index) tally.c += 1
    changed = true
  })
  if (!changed) return
  try {
    localStorage.setItem(KEY, JSON.stringify({ topics: store.topics, ids: store.ids.slice(-MAX_IDS) }))
  } catch {}
}

/** Tallies of one paper's answers, in the same shape as the stored ones. */
export function tallyPaper(questions, choices) {
  const topics = {}
  let answered = 0
  questions.forEach((q) => {
    const key = keyOf(q)
    if (choices[q.id] === undefined || !key || !TOPICS.has(key)) return
    const tally = (topics[key] ||= { c: 0, t: 0 })
    tally.t += 1
    answered += 1
    if (choices[q.id] === q.answer_index) tally.c += 1
  })
  return { topics, answered }
}

/** True when the paper has questions that map to a BCS Target topic. */
export const hasTargetTopics = (questions) => questions.some((q) => TOPICS.has(keyOf(q)))

/** The weakest topics: lowest accuracy first, with at least WEAK_MIN_PER_TOPIC answers, below 100%. */
export function weakest(topics, limit = 3) {
  return Object.entries(topics)
    .filter(([key, x]) => TOPICS.has(key) && x.t >= WEAK_MIN_PER_TOPIC && x.c < x.t)
    .map(([key, x]) => ({ key, ...TOPICS.get(key), c: x.c, t: x.t, pct: Math.round((x.c / x.t) * 100) }))
    .sort((a, b) => a.pct - b.pct || b.t - a.t)
    .slice(0, limit)
}
