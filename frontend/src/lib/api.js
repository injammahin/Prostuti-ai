// Small fetch wrapper for the Laravel API.
export const API_URL = (import.meta.env.VITE_API_URL || "http://localhost:8000/api/v1").replace(/\/$/, "")
export const BACKEND_URL = API_URL.replace(/\/api\/v1$/, "")
export const GOOGLE_CLIENT_ID = import.meta.env.VITE_GOOGLE_CLIENT_ID || ""

const TOKEN_KEY = "bd3schools:token"
// "Log in as" from the admin panel: the student's token lives only in that browser tab (sessionStorage),
// so the admin's own website sign-in in other tabs is left alone.
const IMPERSONATION_KEY = "bd3schools:impersonation-token"

export const tokenStore = {
  get: () => {
    try {
      return sessionStorage.getItem(IMPERSONATION_KEY) || localStorage.getItem(TOKEN_KEY) || localStorage.getItem("prostuti:token")
    } catch {
      return null
    }
  },
  set: (token) => {
    try {
      if (sessionStorage.getItem(IMPERSONATION_KEY)) {
        if (token) sessionStorage.setItem(IMPERSONATION_KEY, token)
        else sessionStorage.removeItem(IMPERSONATION_KEY)
        return
      }
      if (token) {
        localStorage.setItem(TOKEN_KEY, token)
      } else {
        localStorage.removeItem(TOKEN_KEY)
        localStorage.removeItem("prostuti:token")
      }
    } catch {
      /* storage unavailable */
    }
  },
  /** True in a tab opened with "Log in as" from the admin panel. */
  impersonating: () => {
    try {
      return Boolean(sessionStorage.getItem(IMPERSONATION_KEY))
    } catch {
      return false
    }
  },
  startImpersonation: (token) => {
    sessionStorage.setItem(IMPERSONATION_KEY, token)
  },
}

/**
 * Where this visit started (kept for the browser tab): the ?ref= / ?utm_source= tag of a shared link,
 * or the site that sent the visitor. Lets the admin see which platform quiz takers came from.
 */
let memorySource = null
export function landingSource() {
  if (memorySource) return memorySource
  try {
    const saved = sessionStorage.getItem("bd3schools:source")
    if (saved) return (memorySource = JSON.parse(saved))
  } catch {}
  const params = new URLSearchParams(window.location.search)
  const tag = params.get("ref") || params.get("utm_source") || params.get("src") || undefined
  const referrer = document.referrer || undefined
  memorySource = { source: tag?.slice(0, 30), referrer: referrer?.slice(0, 255) }
  try {
    sessionStorage.setItem("bd3schools:source", JSON.stringify(memorySource))
  } catch {}
  return memorySource
}

/** A random id per browser so the admin can count unique visitors (no personal data). */
let memoryVisitorId = null
export function visitorId() {
  try {
    let id = localStorage.getItem("bd3schools:visitor") || localStorage.getItem("prostuti:visitor")
    if (!id) {
      id = crypto.randomUUID?.() || `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`
      localStorage.setItem("bd3schools:visitor", id)
    }
    return id
  } catch {
    memoryVisitorId ||= `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 12)}`
    return memoryVisitorId
  }
}

export class ApiError extends Error {
  constructor(message, status, errors = {}) {
    super(message)
    this.status = status
    this.errors = errors
  }
}

/** Number of API requests in flight, for the top loading bar. Background requests pass `silent`. */
const pending = { count: 0, listeners: new Set() }
export function onPendingChange(listener) {
  pending.listeners.add(listener)
  return () => pending.listeners.delete(listener)
}
const setPending = (delta) => {
  pending.count = Math.max(0, pending.count + delta)
  pending.listeners.forEach((l) => l(pending.count))
}

/** Downloads a file from the API with the student's login (for Pro-only files) and saves it under `name`. */
export async function downloadFile(path, name) {
  const token = tokenStore.get()
  const res = await fetch(`${API_URL}${path}`, { headers: { Accept: "application/pdf", "X-Visitor-Id": visitorId(), ...(token ? { Authorization: `Bearer ${token}` } : {}) } }).catch(() => {
    throw new ApiError("Can't reach the server. Check your internet connection and try again.", 0)
  })
  if (!res.ok) {
    const data = await res.json().catch(() => ({}))
    throw new ApiError(data.message || "Something went wrong. Please try again.", res.status)
  }
  const url = URL.createObjectURL(await res.blob())
  const link = Object.assign(document.createElement("a"), { href: url, download: name })
  document.body.appendChild(link)
  link.click()
  link.remove()
  setTimeout(() => URL.revokeObjectURL(url), 60000)
}

export async function api(path, { method = "GET", body, silent = false } = {}) {
  if (!silent) setPending(1)
  try {
    return await request(path, method, body)
  } finally {
    if (!silent) setPending(-1)
  }
}

async function request(path, method, body) {
  const token = tokenStore.get()
  let res
  try {
    res = await fetch(`${API_URL}${path}`, {
      method,
      headers: {
        Accept: "application/json",
        "X-Visitor-Id": visitorId(),
        ...(body ? { "Content-Type": "application/json" } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body ? JSON.stringify(body) : undefined,
    })
  } catch {
    throw new ApiError("Can't reach the server. Check your internet connection and try again.", 0)
  }

  const data = await res.json().catch(() => ({}))
  if (!res.ok) {
    const firstError = data.errors && Object.values(data.errors)[0]?.[0]
    const message =
      res.status === 429 ? "Too many tries. Please wait a minute and try again." : firstError || data.message || "Something went wrong. Please try again."
    throw new ApiError(message, res.status, data.errors)
  }
  return data
}

export const authApi = {
  sendCode: (email, purpose) => api("/auth/send-code", { method: "POST", body: { email, purpose } }),
  register: (fields) => api("/auth/register", { method: "POST", body: fields }),
  login: (email, password) => api("/auth/login", { method: "POST", body: { email, password } }),
  resetPassword: (fields) => api("/auth/reset-password", { method: "POST", body: fields }),
  google: (credential) => api("/auth/google", { method: "POST", body: { credential } }),
  me: () => api("/me"),
  updateMe: (fields) => api("/me", { method: "PATCH", body: fields }),
  logout: () => api("/auth/logout", { method: "POST" }),
  /** Permanently deletes the account and everything in it. */
  deleteMe: () => api("/me", { method: "DELETE", body: { confirm: "DELETE" } }),
}

/**
 * Previous BCS papers, newest first. `questions` is how many are shown: the paper's own ones (`own`) plus those added
 * from other papers (`added`) to make a full set; `total` is how many the real paper had.
 */
export const pastPapersApi = {
  list: async (exam = "bcs-general") => {
    const { papers } = await api(`/past-papers?exam=${encodeURIComponent(exam)}`)
    return { papers: papers.map((p) => ({ ...p, own: p.questions, questions: p.shown })) }
  },
  topicFrequency: (exam = "bcs-general") => api(`/topic-frequency?exam=${encodeURIComponent(exam)}`),
  /** One paper with every question, its answer and explanation, numbered 1 to N. */
  show: async (number, exam = "bcs-general") => {
    const { paper, questions, extra_questions: extra } = await api(`/past-papers/${encodeURIComponent(number)}?exam=${encodeURIComponent(exam)}`)
    // The paper's own questions keep their printed numbers; the others take the free ones.
    const used = new Set(questions.map((q) => q.number).filter(Boolean))
    let next = 1
    const free = () => {
      while (used.has(next)) next += 1
      used.add(next)
      return next
    }
    const all = [...questions, ...extra].map((q) => ({ ...q, number: q.number || free() })).sort((a, b) => a.number - b.number)
    return { paper: { ...paper, own: paper.questions, questions: paper.shown }, questions: all }
  },
}

/** Pro by bKash: price, number to pay, the student's payments; claim sends the TrxID. */
export const proApi = {
  show: () => api("/pro"),
  /** Price and bKash number, for visitors too. */
  plan: () => api("/pro/plan", { silent: true }),
  claim: (body) => api("/pro/payments", { method: "POST", body, silent: true }),
}

/** "52nd BCS Target": the previous questions of one topic with answers, newest paper first. */
export const bcsTargetApi = {
  show: (subject, topic) => api(`/bcs-target/${encodeURIComponent(subject)}/${encodeURIComponent(topic)}`),
  /** Pro: a full subject exam, questions shared across its topics by the 52nd BCS forecast. */
  exam: (subject, count = 30) => api(`/bcs-target/${encodeURIComponent(subject)}/exam?count=${count}`),
}

/** Unrestricted subject + topic question bank reader. */
export const questionBankApi = {
  list: ({ exam = "", subject = "", topic = "all", q = "", page = 1, perPage = 50 } = {}) => {
    const params = new URLSearchParams()
    if (exam) params.set("exam", exam)
    if (subject) params.set("subject", subject)
    if (topic && topic !== "all") params.set("topic", topic)
    if (q) params.set("q", q)
    params.set("page", String(page))
    params.set("per_page", String(perPage))
    return api(`/question-bank?${params.toString()}`)
  },
}

/** Global Central Job Solution search across all exams with repeat badges. */
export const questionSearchApi = {
  search: ({ q = "", exam = "all", subject = "all", repeatedOnly = false, page = 1, perPage = 30 } = {}) => {
    const params = new URLSearchParams()
    if (q) params.set("q", q)
    if (exam && exam !== "all") params.set("exam", exam)
    if (subject && subject !== "all") params.set("subject", subject)
    if (repeatedOnly) params.set("repeated_only", "1")
    params.set("page", String(page))
    params.set("per_page", String(perPage))
    return api(`/questions/search?${params.toString()}`)
  },
}

/** Dynamic model tests and real exam drills. */
export const modelTestsApi = {
  list: (exam) => api(`/model-tests${exam ? `?exam=${encodeURIComponent(exam)}` : ""}`),
  show: (id) => api(`/model-tests/${encodeURIComponent(id)}`),
  submit: (id, answers, usedSeconds) =>
    api(`/model-tests/${encodeURIComponent(id)}/submit`, {
      method: "POST",
      body: { answers, used_seconds: usedSeconds },
    }),
}

/** Blog articles: list (no body) and one article with related posts. */
/** The "get updates by email" box for guests. */
export const subscribeApi = {
  subscribe: (body) => api("/subscribe", { method: "POST", body, silent: true }),
}

/** Reviews the admin chose to show on the website, with the average star rating. */
export const reviewsApi = {
  list: (kind) => api(kind ? `/reviews?kind=${kind}` : "/reviews", { silent: true }),
}

export const blogApi = {
  list: () => api("/posts"),
  show: (slug) => api(`/posts/${encodeURIComponent(slug)}`),
}

export const shareLinksApi = {
  show: (slug) => api(`/share-links/${encodeURIComponent(slug)}`),
}

export const currentAffairsApi = {
  week: (week) => api(`/current-affairs${week ? `?week=${encodeURIComponent(week)}` : ""}`),
}

export const noticesApi = {
  list: () => api("/notices"),
  show: (slug) => api(`/notices/${encodeURIComponent(slug)}`),
}

export const liveExamsApi = {
  list: () => api("/live-exams"),
  show: (slug, token) => api(`/live-exams/${encodeURIComponent(slug)}${token ? `?token=${encodeURIComponent(token)}` : ""}`),
  register: (slug, payload) => api(`/live-exams/${encodeURIComponent(slug)}/register`, { method: "POST", body: payload }),
  questions: (slug, token) => api(`/live-exams/${encodeURIComponent(slug)}/questions${token ? `?token=${encodeURIComponent(token)}` : ""}`),
  submit: (slug, payload) => api(`/live-exams/${encodeURIComponent(slug)}/submit`, { method: "POST", body: payload }),
  myHistory: () => api("/me/live-exams"),
  rank: (slug) => api(`/live-exams/${encodeURIComponent(slug)}/rank`),
  spotlight: () => api("/live-exams/spotlight"),
  interest: (payload) => api("/live-exams/interest", { method: "POST", body: payload }),
}

/** Pages made from the question bank (/bcs, /ntrca …): the same content as at their own address. */
export const pagesApi = {
  show: (path) => api(`/pages?path=${encodeURIComponent(path)}`),
}

export const catalogApi = {
  get: () => api("/catalog"),
}

/** University admission portal: universities, clusters and their units. */
export const admissionApi = {
  institutions: () => api("/admission/institutions"),
  institution: (code) => api(`/admission/institutions/${encodeURIComponent(code)}`),
  unit: (id) => api(`/admission/units/${id}`),
  paper: (id, session) => api(`/admission/units/${id}/papers/${encodeURIComponent(session)}`),
  subjects: () => api("/admission/subjects"),
  duOverview: () => api("/admission/du"),
  duUnit: (unitSlug) => api(`/admission/du/${encodeURIComponent(unitSlug)}`),
  duPaper: (unitSlug, session) => api(`/admission/du/${encodeURIComponent(unitSlug)}/${encodeURIComponent(session)}`),
  publicIndex: () => api("/admission/public"),
  publicInst: (code) => api(`/admission/public/${encodeURIComponent(code)}`),
  publicUnit: (code, unitSlug) => api(`/admission/public/${encodeURIComponent(code)}/${encodeURIComponent(unitSlug)}`),
  publicPaper: (code, unitSlug, session) => api(`/admission/public/${encodeURIComponent(code)}/${encodeURIComponent(unitSlug)}/${encodeURIComponent(session)}`),
  subjectChapter: (subjectSlug, chapter) => api(`/admission/subject/${encodeURIComponent(subjectSlug)}?chapter=${encodeURIComponent(chapter)}`),
}

export const practiceApi = {
  start: ({ mode, exam, subject, count, paper, unit }) =>
    api("/practice/sessions", { method: "POST", body: { mode, exam: exam || undefined, subject: subject || undefined, count, paper: paper || undefined, unit: unit || undefined } }),
  show: (id) => api(`/practice/sessions/${id}`),
  answer: (id, questionId, chosenIndex, timeMs) =>
    api(`/practice/sessions/${id}/answers`, { method: "POST", body: { question_id: questionId, chosen_index: chosenIndex, time_ms: timeMs } }),
  finish: (id) => api(`/practice/sessions/${id}/finish`, { method: "POST" }),
}

export const statsApi = {
  get: (exam) => api(`/me/stats${exam ? `?exam=${encodeURIComponent(exam)}` : ""}`),
}

export const mistakesApi = {
  list: (exam) => api(`/me/mistakes${exam ? `?exam=${encodeURIComponent(exam)}` : ""}`),
}

/** Mistakes reported in a question (its id) or a notice (its slug). */
export const reportsApi = {
  send: ({ target, targetRef, reason, note }) => api("/reports", { method: "POST", body: { target, target_ref: String(targetRef), reason, note: note || undefined } }),
}

export const dailyQuizApi = {
  get: () => api("/daily-quiz"),
  reshuffle: () => api("/daily-quiz/reshuffle", { method: "POST" }),
}

export const siteApi = {
  settings: () => api("/settings"),
  // Browsers driven by automation software (bots, scrapers, test tools) are not visitors.
  trackAd: (kind, campaign, path) => navigator.webdriver ? Promise.resolve() : api("/ad-event", { method: "POST", silent: true, body: { kind, campaign, visitor_id: visitorId(), path } }).catch(() => {}),
  trackPageView: (path, referrer) => navigator.webdriver ? Promise.resolve() : api("/track", { method: "POST", silent: true, body: { visitor_id: visitorId(), path, referrer: referrer || undefined } }).catch(() => {}),
  /** A one-time popup ("site-review", "pro-review") was shown: saved on the account so no device shows it again. */
  promptSeen: (prompt) => (tokenStore.get() ? api(`/me/prompts/${prompt}`, { method: "POST", silent: true }).catch(() => {}) : Promise.resolve()),
  sendFeedback: (body) => {
    const width = window.innerWidth
    const device = width < 640 ? "mobile" : width < 1024 ? "tablet" : "desktop"
    return api("/feedback", { method: "POST", body: { path: window.location.pathname, device, visitor_id: visitorId(), ...body } })
  },
  pushSubscribe: (subscription, topics) => api("/push/subscribe", { method: "POST", silent: true, body: { ...subscription, topics } }),
  pushUnsubscribe: (endpoint) => api("/push/unsubscribe", { method: "POST", silent: true, body: { endpoint } }).catch(() => {}),
  logSearch: (query, source, results) => navigator.webdriver ? Promise.resolve() : api("/search-log", { method: "POST", silent: true, body: { query, source, results, visitor_id: visitorId(), path: window.location.pathname } }).catch(() => {}),
  dailyQuizCompleted: (score, total, seconds, slot) => {
    const { source, referrer } = landingSource()
    return api("/daily-quiz/complete", { method: "POST", silent: true, body: { score, total, seconds, slot, source, referrer } }).catch(() => {})
  },
}

export const adminApi = {
  /** Opens the admin panel. It has its own login (the admin email and password from the server's .env). */
  openPanel: async ({ newTab = false } = {}) => {
    const url = `${BACKEND_URL}/admin`
    if (newTab) window.open(url, "_blank", "noopener")
    else window.location.assign(url)
  },
}

export const aiApi = {
  /** intent: "why_others" | "trick" | "simple" | "free"; history: [{ role: "user"|"assistant", text }] */
  explain: ({ questionId, intent, message, lang, history }) =>
    api("/ai/explain", { method: "POST", body: { question_id: questionId, intent, message: message || undefined, lang, history } }),
  /**
   * Same as explain, but calls onText(textSoFar) as the answer is written, so the first words show in about a second.
   * Resolves with the full reply. Falls back to the one-shot request if streaming isn't available.
   */
  explainStream: async ({ questionId, intent, message, lang, history, onText, signal }) => {
    const body = { question_id: questionId, intent, message: message || undefined, lang, history }
    const token = tokenStore.get()
    let res
    try {
      res = await fetch(`${API_URL}/ai/explain/stream`, {
        method: "POST",
        signal,
        headers: {
          Accept: "text/plain",
          "Content-Type": "application/json",
          "X-Visitor-Id": visitorId(),
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
        body: JSON.stringify(body),
      })
    } catch (e) {
      if (e?.name === "AbortError") throw e
      throw new ApiError("Can't reach the server. Check your internet connection and try again.", 0)
    }
    if (res.status === 429) throw new ApiError("Too many tries. Please wait a minute and try again.", 429)
    if (!res.ok || !res.body) {
      const data = await api("/ai/explain", { method: "POST", body, silent: true })
      onText?.(data.reply ?? "")
      return data.reply ?? ""
    }
    const reader = res.body.getReader()
    const decoder = new TextDecoder()
    let text = ""
    for (;;) {
      const { done, value } = await reader.read()
      if (done) break
      text += decoder.decode(value, { stream: true })
      onText?.(text)
    }
    text += decoder.decode()
    onText?.(text)
    return text
  },
  chat: ({ message, lang, history }) =>
    api("/ai/chat", { method: "POST", body: { message, lang, history } }),
  viva: (payload) =>
    api("/ai/viva", { method: "POST", body: payload }),
}
