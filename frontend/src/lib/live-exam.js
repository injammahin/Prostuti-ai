/**
 * Helpers for the weekly live exam (52nd Special BCS prelim style): sections, saved progress, server clock and
 * scoring. Every server field is read defensively, so an older API answer still works (one section, no negative).
 */

/** Section names in the 52nd BCS preliminary order, as [English, Bangla]. */
export const SECTION_NAMES = {
  bangla: ["Bangla", "বাংলা"],
  english: ["English", "English"],
  "bd-affairs": ["Bangladesh", "বাংলাদেশ"],
  "intl-affairs": ["International", "আন্তর্জাতিক"],
  math: ["Mathematical reasoning", "গাণিতিক যুক্তি"],
  "mental-ability": ["Mental ability", "মানসিক দক্ষতা"],
  "general-science": ["General science", "সাধারণ বিজ্ঞান"],
  ict: ["ICT", "তথ্যপ্রযুক্তি"],
  geography: ["Geography", "ভূগোল"],
  ethics: ["Ethics", "নৈতিকতা"],
  all: ["All questions", "সব প্রশ্ন"],
}
const ORDER = Object.keys(SECTION_NAMES)

export const BN_OPTIONS = ["ক", "খ", "গ", "ঘ", "ঙ"]
export const EN_OPTIONS = ["A", "B", "C", "D", "E"]
export const optionLabels = (sectionSlug) => (sectionSlug === "english" ? EN_OPTIONS : BN_OPTIONS)

export const questionKey = (q, idx) => String(q.id ?? q.number ?? idx + 1)

const sectionSlugOf = (q) => {
  const s = q.section ?? q.section_slug
  if (!s) return null
  return typeof s === "string" ? s : s.slug || null
}

/**
 * Groups the questions into sections: [{ slug, en, bn, items: [{ q, key, no }] }], `no` being the 1–150 number used
 * on the paper and in the palette. The server's section list gives the order and names; without one the known
 * BCS order is used, and with no section on any question everything is one section.
 */
export function buildSections(questions, sectionsMeta) {
  const list = Array.isArray(questions) ? questions : []
  const meta = Array.isArray(sectionsMeta) ? sectionsMeta : []
  const hasSections = list.some((q) => sectionSlugOf(q))
  const groups = new Map()
  const metaOf = (slug) => meta.find((m) => m.slug === slug)
  const order = hasSections
    ? [...new Set([...meta.map((m) => m.slug), ...ORDER.filter((s) => list.some((q) => sectionSlugOf(q) === s)), ...list.map((q) => sectionSlugOf(q) || "other")])]
    : ["all"]
  for (const slug of order) {
    const m = metaOf(slug)
    const names = SECTION_NAMES[slug] || [m?.name || m?.nameEn || slug, m?.nameBn || m?.name_bn || m?.name || slug]
    groups.set(slug, { slug, en: m?.name || m?.nameEn || names[0], bn: m?.nameBn || m?.name_bn || names[1], items: [] })
  }
  list.forEach((q, idx) => {
    const slug = hasSections ? sectionSlugOf(q) || "other" : "all"
    groups.get(slug)?.items.push({ q, key: questionKey(q, idx) })
  })
  let no = 0
  const sections = [...groups.values()].filter((g) => g.items.length)
  for (const s of sections) for (const item of s.items) item.no = ++no
  return sections
}

/** The negative mark for one wrong answer: the live exam's own value, else the model test's. */
export const negativeOf = (exam) => Number(exam?.negative_mark ?? exam?.model_test?.negative_marking ?? 0) || 0

/** Server time minus device time, from a response's server_time / server_now. */
export function clockOffset(res) {
  const iso = res?.server_time || res?.server_now || res?.live_exam?.server_time
  const t = iso ? Date.parse(iso) : NaN
  return Number.isFinite(t) ? t - Date.now() : 0
}

const runKey = (slug) => `bd3schools:live-run:${slug}`
const resultKey = (slug) => `bd3schools:live-result:${slug}`

const read = (key) => {
  try {
    return JSON.parse(localStorage.getItem(key) || "null")
  } catch {
    return null
  }
}
const write = (key, value) => {
  try {
    if (value == null) localStorage.removeItem(key)
    else localStorage.setItem(key, JSON.stringify(value))
  } catch {
    // Storage blocked (private mode): progress just cannot be resumed after a refresh.
  }
}

/** The exam in progress on this device: questions, answers, marks and position. Kept for 6 hours at most. */
export const readRun = (slug) => {
  const run = read(runKey(slug))
  return run && Date.now() - (run.savedAt || 0) < 6 * 3600 * 1000 ? run : null
}
export const writeRun = (slug, run) => write(runKey(slug), run ? { ...run, savedAt: Date.now() } : null)

/** The question paper ({ questions, sections }), stored once apart from the answers so each tap saves little. */
const paperKey = (slug) => `bd3schools:live-paper:${slug}`
export const readPaper = (slug) => read(paperKey(slug))
export const writePaper = (slug, paper) => write(paperKey(slug), paper)

/** The answer to the submit (score, sections) and the paper, kept so the result screen survives a refresh. */
export const readResult = (slug) => read(resultKey(slug))
export const writeResult = (slug, result) => write(resultKey(slug), result)

/**
 * Per-section correct / wrong / skipped and score. Uses the server's section scores when given, as an array
 * [{ slug, correct, wrong, skipped|unanswered, score }] or an object keyed by slug; otherwise only the answered count.
 */
export function sectionScores(serverSections, sections, answers, neg) {
  const bySlug = {}
  if (Array.isArray(serverSections)) {
    for (const s of serverSections) if (s?.slug) bySlug[s.slug] = s
  } else if (serverSections && typeof serverSections === "object") {
    Object.assign(bySlug, serverSections)
  }
  return sections.map((s) => {
    const server = bySlug[s.slug]
    const answered = s.items.filter((it) => answers?.[it.key] != null).length
    if (!server) return { slug: s.slug, en: s.en, bn: s.bn, total: s.items.length, answered, known: false }
    const correct = Number(server.correct ?? 0)
    const wrong = Number(server.wrong ?? 0)
    const skipped = Number(server.skipped ?? server.unanswered ?? s.items.length - correct - wrong)
    const score = server.score != null ? Number(server.score) : Math.round((correct - wrong * neg) * 100) / 100
    return { slug: s.slug, en: s.en, bn: s.bn, total: s.items.length, answered, correct, wrong, skipped, score, known: true }
  })
}

const pad = (n) => String(n).padStart(2, "0")

/** 5400 → "01:30:00", 59 → "00:59". */
export function clockText(sec) {
  const s = Math.max(0, Math.floor(sec))
  const h = Math.floor(s / 3600)
  const m = Math.floor((s % 3600) / 60)
  return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s % 60)}` : `${pad(m)}:${pad(s % 60)}`
}

/** A time of day in Dhaka, e.g. "9:30 PM" (shown with Bangla digits by the caller's num). */
export function dhakaTime(iso) {
  if (!iso) return ""
  return new Date(iso).toLocaleTimeString("en-US", { timeZone: "Asia/Dhaka", hour: "numeric", minute: "2-digit", hour12: true })
}

/** A merit position in Bangla: 1 → ১ম, 2 → ২য়, 4 → ৪র্থ, 6 → ৬ষ্ঠ, 87 → ৮৭তম (num turns the digits). */
export function bnOrdinal(n, num) {
  const suffix = { 1: "ম", 2: "য়", 3: "য়", 4: "র্থ", 5: "ম", 6: "ষ্ঠ", 7: "ম", 8: "ম", 9: "ম", 10: "ম" }[n] || "তম"
  return `${num(n)}${suffix}`
}

/** "87th", "1st", "22nd". */
export function enOrdinal(n) {
  const v = n % 100
  const s = v >= 11 && v <= 13 ? "th" : { 1: "st", 2: "nd", 3: "rd" }[n % 10] || "th"
  return `${n.toLocaleString("en-US")}${s}`
}

/** The correct option index of a solved question, whichever name the server used. */
export const answerOf = (q) => {
  const a = q?.answer ?? q?.answer_index ?? q?.correct_index ?? q?.correct
  return a == null || a === "" ? null : Number(a)
}
