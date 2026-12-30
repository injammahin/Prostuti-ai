import { useParams } from "react-router"
import { subjectAccent } from "@/components/SubjectIcon"
import { bcsTargetApi } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { TARGET_SUBJECTS, needsAccount } from "@/lib/bcs-target"
import { useApi } from "@/lib/use-api"

/** Topic notes, one file per topic, named "<subject>-<topic id>.js"; each is loaded when its page opens. */
const NOTES = import.meta.glob("@/content/target/*.js", { import: "default" })
const loaderFor = (subject, topic) => Object.entries(NOTES).find(([path]) => path.endsWith(`/${subject}-${topic}.js`))?.[1]

export const hasNotes = (subject, topic) => Boolean(loaderFor(subject, topic))

/** The subject's colour, with the brand blue in place of red for Bangla. */
export const targetAccent = (slug) => subjectAccent(slug === "bangla" ? "default" : slug)

/**
 * The topic in the address, its notes and its previous questions. `topic` is undefined when there is no such page.
 * `locked`: a Pro topic and the student has no Pro; `needLogin`: they are not even logged in.
 */
export function useTargetTopic() {
  const { isGuest, isPro } = useApp()
  const { subject: subjectSlug, topic: topicId } = useParams()
  const subject = TARGET_SUBJECTS.find((s) => s.slug === subjectSlug)
  const load = loaderFor(subjectSlug, topicId)
  const topic = load && subject?.topics.find((t) => t.id === topicId)
  const locked = Boolean(topic) && !isPro && needsAccount(subject, topicId)
  const open = Boolean(topic) && !locked
  const path = `${subjectSlug}/${topicId}`
  const notes = useApi(load, [path], { enabled: open, key: `target-notes-${path}` })
  const questions = useApi(() => bcsTargetApi.show(subjectSlug, topicId), [path], { enabled: open, key: `target-questions-${path}` })

  return {
    subject,
    topic,
    locked,
    needLogin: locked && isGuest,
    path,
    notes: notes.data,
    questions: questions.data?.questions,
    practice: questions.data?.practice ?? [],
    error: notes.error || questions.error,
    reload: () => {
      notes.reload()
      questions.reload()
    },
  }
}

const SEEN_KEY = "bd3schools:target-seen"

function readSeen() {
  try {
    return JSON.parse(localStorage.getItem(SEEN_KEY) || "{}") || {}
  } catch {
    return {}
  }
}

function shuffle(list) {
  const out = [...list]
  for (let i = out.length - 1; i > 0; i -= 1) {
    const j = Math.floor(Math.random() * (i + 1))
    ;[out[i], out[j]] = [out[j], out[i]]
  }
  return out
}

/** How many of these questions the student has not practised in this round. */
export function unseenCount(path, pool) {
  const seen = new Set(readSeen()[path])
  return pool.filter((q) => !seen.has(q.id)).length
}

/**
 * `size` random questions. Ones not practised yet come first; once every question has been used a new round begins,
 * filled from the ones practised longest ago.
 */
export function drawQuestions(path, pool, size) {
  const all = readSeen()
  const seen = all[path] ?? []
  const picked = shuffle(pool.filter((q) => !seen.includes(q.id))).slice(0, size)
  const missing = size - picked.length
  if (missing > 0) {
    const old = pool.filter((q) => seen.includes(q.id)).sort((a, b) => seen.indexOf(a.id) - seen.indexOf(b.id))
    picked.push(...shuffle(old.slice(0, Math.max(missing, Math.ceil(old.length / 2)))).slice(0, missing))
  }
  const ids = picked.map((q) => q.id)
  // A new round forgets this pool's older questions; those of the topic's other parts stay.
  const forget = new Set([...ids, ...(missing > 0 ? pool.map((q) => q.id) : [])])
  try {
    localStorage.setItem(SEEN_KEY, JSON.stringify({ ...all, [path]: [...seen.filter((id) => !forget.has(id)), ...ids] }))
  } catch {
    /* storage unavailable */
  }
  return shuffle(picked)
}
