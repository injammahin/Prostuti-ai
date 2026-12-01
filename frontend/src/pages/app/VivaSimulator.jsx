import { useCallback, useEffect, useMemo, useRef, useState } from "react"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import {
  faUserTie,
  faMicrophone,
  faMicrophoneSlash,
  faVolumeHigh,
  faVolumeXmark,
  faPaperPlane,
  faAward,
  faRotateRight,
  faCheckCircle,
  faLightbulb,
  faWandMagicSparkles,
  faLanguage,
  faLocationDot,
  faGraduationCap,
  faBriefcase,
  faFlagCheckered,
} from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { PageHeader, Bar } from "@/components/shared"
import GuestSaveBanner from "@/components/GuestSaveBanner"
import { useApp } from "@/lib/app-context"
import { aiApi } from "@/lib/api"
import { cn } from "@/lib/utils"
import { useSeo } from "@/lib/seo"

const EXAM_OPTIONS = [
  { id: "BCS", en: "BCS Viva", bn: "বিসিএস ভাইভা" },
  { id: "Bank", en: "Bank (AD / Officer)", bn: "ব্যাংক (AD / অফিসার)" },
  { id: "Primary", en: "Primary Assistant Teacher", bn: "প্রাথমিক সহকারী শিক্ষক" },
  { id: "NTRCA", en: "NTRCA / Lecturer", bn: "এনটিআরসিএ / প্রভাষক" },
  { id: "Other Govt", en: "NSI / Other Govt", bn: "এনএসআই / অন্যান্য সরকারি" },
]

const SAMPLE_DISTRICTS = [
  "Dhaka", "Cumilla", "Chattogram", "Sylhet", "Rajshahi",
  "Khulna", "Barishal", "Rangpur", "Mymensingh", "Bogura", "Noakhali", "Jessore",
]

const SAMPLE_SUBJECTS = [
  "Economics", "English", "Bangla", "CSE / IT", "Accounting",
  "Political Science", "Physics", "BBA / Finance", "Sociology", "Law",
]

const TOTAL_TURNS = 6

/**
 * AI Mock Viva Simulator (BCS, Bank, Primary & Govt Viva)
 * Supports standard formal English or native Bengali (প্রমিত বাংলা),
 * with optional voice input (Speech-to-Text) and board voice output (Text-to-Speech).
 */
export default function VivaSimulator() {
  const { L, isGuest, mainExam } = useApp()

  useSeo({
    title: "AI Mock Viva Simulator (BCS, Bank & Primary) | এআই মক ভাইভা — bd3schools",
    description:
      "বিসিএস, ব্যাংক ও প্রাইমারি চাকরির বাস্তবসম্মত এআই মক ভাইভা বোর্ড — নিজ জেলা, স্নাতক বিষয় ও ইংরেজি বা বাংলা ভাষায় অনুশীলন এবং তাৎক্ষণিক ফিডব্যাক।",
  })

  // Setup state
  const [phase, setPhase] = useState("setup") // "setup" | "board" | "summary"
  const [vivaLang, setVivaLang] = useState("bn") // "bn" | "en"
  const [exam, setExam] = useState(() => {
    const m = (mainExam || "").toLowerCase()
    if (m.includes("bank")) return "Bank"
    if (m.includes("primary")) return "Primary"
    if (m.includes("ntrca")) return "NTRCA"
    return "BCS"
  })
  const [cadre, setCadre] = useState("")
  const [district, setDistrict] = useState("")
  const [subject, setSubject] = useState("")
  const [voiceEnabled, setVoiceEnabled] = useState(true)

  // Live board state
  const [turn, setTurn] = useState(1)
  const [loading, setLoading] = useState(false)
  const [currentBoard, setCurrentBoard] = useState(null) // { speaker, topic, question }
  const [lastFeedback, setLastFeedback] = useState(null) // { score, verdict, strengths, improve, model_answer }
  const [history, setHistory] = useState([]) // [{ role: 'board'|'candidate', text, speaker, topic }]
  const [answer, setAnswer] = useState("")
  const [summary, setSummary] = useState(null)
  const [listening, setListening] = useState(false)

  const recognitionRef = useRef(null)
  const speechSupported = useMemo(
    () => typeof window !== "undefined" && ("SpeechRecognition" in window || "webkitSpeechRecognition" in window),
    []
  )

  const stopSpeaking = useCallback(() => {
    if (typeof window !== "undefined" && "speechSynthesis" in window) {
      window.speechSynthesis.cancel()
    }
  }, [])

  const speakText = useCallback(
    (text) => {
      if (!voiceEnabled || !text || typeof window === "undefined" || !("speechSynthesis" in window)) return
      try {
        window.speechSynthesis.cancel()
        const utter = new SpeechSynthesisUtterance(text)
        const voices = window.speechSynthesis.getVoices()
        if (vivaLang === "bn") {
          utter.lang = "bn-BD"
          const bnVoice = voices.find((v) => v.lang.toLowerCase().startsWith("bn"))
          if (bnVoice) utter.voice = bnVoice
          utter.rate = 0.96
        } else {
          utter.lang = "en-GB"
          const enVoice =
            voices.find((v) => v.lang === "en-GB") ||
            voices.find((v) => v.lang.toLowerCase().startsWith("en"))
          if (enVoice) utter.voice = enVoice
          utter.rate = 0.98
        }
        window.speechSynthesis.speak(utter)
      } catch {
        // Ignore TTS failures on unsupported browsers
      }
    },
    [voiceEnabled, vivaLang]
  )

  useEffect(() => {
    return () => {
      stopSpeaking()
      if (recognitionRef.current) {
        try {
          recognitionRef.current.stop()
        } catch {}
      }
    }
  }, [stopSpeaking])

  const toggleMic = () => {
    if (!speechSupported) {
      toast.info(L("Voice input is not supported in this browser. Please type your answer.", "এই ব্রাউজারে ভয়েস ইনপুট সাপোর্ট করে না। অনুগ্রহ করে টাইপ করুন।"))
      return
    }
    if (listening && recognitionRef.current) {
      recognitionRef.current.stop()
      setListening(false)
      return
    }
    try {
      const SR = window.SpeechRecognition || window.webkitSpeechRecognition
      const rec = new SR()
      rec.lang = vivaLang === "bn" ? "bn-BD" : "en-US"
      rec.interimResults = true
      rec.continuous = true
      const baseText = answer ? answer.trim() + " " : ""
      rec.onresult = (event) => {
        let transcript = ""
        for (let i = 0; i < event.results.length; i += 1) {
          transcript += event.results[i][0].transcript
        }
        setAnswer(baseText + transcript)
      }
      rec.onerror = () => setListening(false)
      rec.onend = () => setListening(false)
      recognitionRef.current = rec
      rec.start()
      setListening(true)
    } catch {
      setListening(false)
      toast.error(L("Could not start microphone.", "মাইক্রোফোন চালু করা যায়নি।"))
    }
  }

  const startViva = async (e) => {
    e?.preventDefault()
    if (!district.trim() || !subject.trim()) {
      toast.error(
        L("Please enter your home district and graduation subject.", "অনুগ্রহ করে আপনার নিজ জেলা ও স্নাতক বিষয় লিখুন।")
      )
      return
    }
    setLoading(true)
    setLastFeedback(null)
    setSummary(null)
    setHistory([])
    setTurn(1)
    try {
      const res = await aiApi.viva({
        action: "start",
        lang: vivaLang,
        exam,
        cadre: cadre.trim(),
        district: district.trim(),
        subject: subject.trim(),
        turn: 1,
        history: [],
      })
      const boardTurn = {
        speaker: res.speaker || (vivaLang === "bn" ? "বোর্ড চেয়ারম্যান" : "Board Chairman"),
        topic: res.topic || (vivaLang === "bn" ? "পরিচিতি" : "Introduction"),
        question: res.question,
      }
      setCurrentBoard(boardTurn)
      setHistory([{ role: "board", text: res.question, speaker: boardTurn.speaker, topic: boardTurn.topic }])
      setPhase("board")
      speakText(res.question)
    } catch (err) {
      toast.error(err?.message || L("Could not start viva board.", "ভাইভা বোর্ড শুরু করা যায়নি।"))
    } finally {
      setLoading(false)
    }
  }

  const submitAnswer = async () => {
    const trimmed = answer.trim()
    if (!trimmed) {
      toast.error(L("Please type or speak your answer first.", "অনুগ্রহ করে আপনার উত্তর লিখুন বা বলুন।"))
      return
    }
    if (listening && recognitionRef.current) {
      try {
        recognitionRef.current.stop()
      } catch {}
      setListening(false)
    }
    stopSpeaking()
    setLoading(true)

    const nextHistory = [...history, { role: "candidate", text: trimmed }]
    const isFinalTurn = turn >= TOTAL_TURNS

    try {
      const res = await aiApi.viva({
        action: isFinalTurn ? "finish" : "answer",
        lang: vivaLang,
        exam,
        cadre: cadre.trim(),
        district: district.trim(),
        subject: subject.trim(),
        turn: isFinalTurn ? turn : turn + 1,
        answer: trimmed,
        history: nextHistory,
      })

      if (isFinalTurn || res.summary) {
        setHistory(nextHistory)
        setSummary(res.summary)
        setPhase("summary")
      } else {
        const boardTurn = {
          speaker: res.speaker || (vivaLang === "bn" ? "বোর্ড সদস্য" : "Board Member"),
          topic: res.topic || "",
          question: res.question,
        }
        setLastFeedback(res.feedback || null)
        setCurrentBoard(boardTurn)
        setHistory([
          ...nextHistory,
          { role: "board", text: res.question, speaker: boardTurn.speaker, topic: boardTurn.topic },
        ])
        setTurn((t) => t + 1)
        setAnswer("")
        speakText(res.question)
      }
    } catch (err) {
      toast.error(err?.message || L("Could not submit answer.", "উত্তর পাঠানো যায়নি।"))
    } finally {
      setLoading(false)
    }
  }

  const finishEarly = async () => {
    stopSpeaking()
    setLoading(true)
    try {
      const res = await aiApi.viva({
        action: "finish",
        lang: vivaLang,
        exam,
        cadre: cadre.trim(),
        district: district.trim(),
        subject: subject.trim(),
        turn,
        answer: answer.trim() || "(Candidate requested to conclude board)",
        history,
      })
      setSummary(res.summary)
      setPhase("summary")
    } catch (err) {
      toast.error(err?.message || L("Could not generate viva summary.", "ফলাফল তৈরি করা যায়নি।"))
    } finally {
      setLoading(false)
    }
  }

  const resetViva = () => {
    stopSpeaking()
    setPhase("setup")
    setCurrentBoard(null)
    setLastFeedback(null)
    setHistory([])
    setAnswer("")
    setSummary(null)
    setTurn(1)
  }

  return (
    <div className="mx-auto max-w-4xl space-y-6">
      <PageHeader
        title={L("AI Mock Viva Board", "এআই মক ভাইভা বোর্ড")}
        subtitle={L(
          "Realistic BCS, Bank & Primary viva simulation with district, subject & instant coaching",
          "বিসিএস, ব্যাংক ও প্রাইমারি চাকরির বাস্তবসম্মত ভাইভা অনুশীলন ও তাৎক্ষণিক মূল্যায়ন"
        )}
      />

      {/* PHASE 1: SETUP */}
      {phase === "setup" && (
        <form onSubmit={startViva} className="space-y-6 rounded-2xl border bg-card p-5 shadow-sm sm:p-7">
          {/* Language Selection */}
          <div>
            <label className="mb-2.5 flex items-center gap-2 text-sm font-semibold">
              <FontAwesomeIcon icon={faLanguage} className="text-primary" />
              {L("Select Viva Board Language", "ভাইভা বোর্ডের ভাষা নির্বাচন করুন")}
            </label>
            <div className="grid gap-3 sm:grid-cols-2">
              <button
                type="button"
                onClick={() => setVivaLang("bn")}
                className={cn(
                  "rounded-xl border p-4 text-left transition-all",
                  vivaLang === "bn"
                    ? "border-primary bg-primary/8 ring-2 ring-primary/20"
                    : "hover:border-primary/40 hover:bg-muted/40"
                )}
              >
                <div className="flex items-center justify-between">
                  <span className="text-base font-bold">বাংলা (প্রমিত বাংলা)</span>
                  <span className="rounded-full bg-primary/15 px-2.5 py-0.5 text-xs font-semibold text-primary">
                    Native Accent
                  </span>
                </div>
                <p className="mt-1 text-xs text-muted-foreground">
                  বিসিএস, প্রাইমারি ও সরকারি চাকরির বোর্ডের মতো শুদ্ধ প্রমিত বাংলায় প্রশ্ন ও ফিডব্যাক।
                </p>
              </button>

              <button
                type="button"
                onClick={() => setVivaLang("en")}
                className={cn(
                  "rounded-xl border p-4 text-left transition-all",
                  vivaLang === "en"
                    ? "border-primary bg-primary/8 ring-2 ring-primary/20"
                    : "hover:border-primary/40 hover:bg-muted/40"
                )}
              >
                <div className="flex items-center justify-between">
                  <span className="text-base font-bold">English (Standard Viva)</span>
                  <span className="rounded-full bg-primary/15 px-2.5 py-0.5 text-xs font-semibold text-primary">
                    Formal Board
                  </span>
                </div>
                <p className="mt-1 text-xs text-muted-foreground">
                  Crisp, formal English board questions like BCS Cadre & Bangladesh Bank AD viva.
                </p>
              </button>
            </div>
          </div>

          {/* Target Exam */}
          <div>
            <label className="mb-2 flex items-center gap-2 text-sm font-semibold">
              <FontAwesomeIcon icon={faBriefcase} className="text-primary" />
              {L("Target Exam", "লক্ষ্য পরীক্ষা")}
            </label>
            <div className="flex flex-wrap gap-2">
              {EXAM_OPTIONS.map((opt) => (
                <button
                  key={opt.id}
                  type="button"
                  onClick={() => setExam(opt.id)}
                  className={cn(
                    "rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors sm:text-sm",
                    exam === opt.id
                      ? "border-primary bg-primary text-primary-foreground"
                      : "bg-background hover:bg-muted"
                  )}
                >
                  {L(opt.en, opt.bn)}
                </button>
              ))}
            </div>
          </div>

          {/* District & Subject */}
          <div className="grid gap-5 sm:grid-cols-2">
            <div>
              <label className="mb-1.5 flex items-center gap-2 text-sm font-semibold">
                <FontAwesomeIcon icon={faLocationDot} className="text-primary" />
                {L("Home District", "নিজ জেলা")}
              </label>
              <input
                type="text"
                value={district}
                onChange={(e) => setDistrict(e.target.value)}
                placeholder={L("e.g. Cumilla, Sylhet, Rajshahi", "যেমন: কুমিল্লা, সিলেট, রাজশাহী")}
                className="w-full rounded-xl border bg-background px-3.5 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
              />
              <div className="mt-2 flex flex-wrap gap-1.5">
                {SAMPLE_DISTRICTS.slice(0, 6).map((d) => (
                  <button
                    key={d}
                    type="button"
                    onClick={() => setDistrict(d)}
                    className="rounded-md bg-muted px-2 py-0.5 text-[11px] text-muted-foreground hover:bg-primary/10 hover:text-primary"
                  >
                    {d}
                  </button>
                ))}
              </div>
            </div>

            <div>
              <label className="mb-1.5 flex items-center gap-2 text-sm font-semibold">
                <FontAwesomeIcon icon={faGraduationCap} className="text-primary" />
                {L("Graduation Subject", "স্নাতক বিষয়")}
              </label>
              <input
                type="text"
                value={subject}
                onChange={(e) => setSubject(e.target.value)}
                placeholder={L("e.g. Economics, CSE, English", "যেমন: অর্থনীতি, ইংরেজি, সিএসই")}
                className="w-full rounded-xl border bg-background px-3.5 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
              />
              <div className="mt-2 flex flex-wrap gap-1.5">
                {SAMPLE_SUBJECTS.slice(0, 6).map((s) => (
                  <button
                    key={s}
                    type="button"
                    onClick={() => setSubject(s)}
                    className="rounded-md bg-muted px-2 py-0.5 text-[11px] text-muted-foreground hover:bg-primary/10 hover:text-primary"
                  >
                    {s}
                  </button>
                ))}
              </div>
            </div>
          </div>

          {/* Optional Cadre / Post & Voice Toggle */}
          <div className="grid gap-4 sm:grid-cols-2 sm:items-end">
            <div>
              <label className="mb-1.5 block text-sm font-semibold">
                {L("Preferred Cadre / Post (Optional)", "পছন্দের ক্যাডার বা পদ (ঐচ্ছিক)")}
              </label>
              <input
                type="text"
                value={cadre}
                onChange={(e) => setCadre(e.target.value)}
                placeholder={L("e.g. Administration, Foreign Affairs, AD", "যেমন: প্রশাসন, পররাষ্ট্র, সহকারী পরিচালক")}
                className="w-full rounded-xl border bg-background px-3.5 py-2.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
              />
            </div>

            <button
              type="button"
              onClick={() => setVoiceEnabled((v) => !v)}
              className="flex items-center justify-between rounded-xl border bg-muted/30 px-4 py-2.5 text-sm"
            >
              <span className="flex items-center gap-2 font-medium">
                <FontAwesomeIcon icon={voiceEnabled ? faVolumeHigh : faVolumeXmark} className="text-primary" />
                {L("Board Voice Read-Aloud", "বোর্ডের প্রশ্ন ভয়েসে শুনুন")}
              </span>
              <span
                className={cn(
                  "rounded-full px-2.5 py-0.5 text-xs font-semibold",
                  voiceEnabled ? "bg-emerald-500/15 text-emerald-700" : "bg-muted text-muted-foreground"
                )}
              >
                {voiceEnabled ? L("On", "চালু") : L("Off", "বন্ধ")}
              </span>
            </button>
          </div>

          <Button type="submit" size="lg" className="w-full rounded-xl text-base font-semibold" disabled={loading}>
            <FontAwesomeIcon icon={faUserTie} className="mr-2" />
            {loading
              ? L("Preparing Viva Board...", "ভাইভা বোর্ড প্রস্তুত হচ্ছে...")
              : L("Enter the Viva Board", "ভাইভা বোর্ডে প্রবেশ করুন")}
          </Button>
        </form>
      )}

      {/* PHASE 2: LIVE VIVA BOARD */}
      {phase === "board" && currentBoard && (
        <div className="space-y-5">
          {/* Top Status Bar */}
          <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card px-4 py-3">
            <div className="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
              <span className="rounded-full bg-primary/10 px-3 py-1 font-semibold text-primary">
                {exam}
              </span>
              <span className="rounded-full bg-muted px-3 py-1 font-medium">{district}</span>
              <span className="rounded-full bg-muted px-3 py-1 font-medium">{subject}</span>
              <span className="rounded-full border px-2.5 py-0.5 text-xs font-semibold">
                {vivaLang === "bn" ? "বাংলা" : "English"}
              </span>
            </div>
            <div className="flex items-center gap-2">
              <span className="text-xs font-semibold text-muted-foreground">
                {L(`Question ${turn} / ${TOTAL_TURNS}`, `প্রশ্ন ${turn} / ${TOTAL_TURNS}`)}
              </span>
              <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={() => {
                  const next = !voiceEnabled
                  setVoiceEnabled(next)
                  if (!next) stopSpeaking()
                }}
              >
                <FontAwesomeIcon icon={voiceEnabled ? faVolumeHigh : faVolumeXmark} />
              </Button>
              <Button type="button" variant="outline" size="sm" onClick={finishEarly} disabled={loading}>
                <FontAwesomeIcon icon={faFlagCheckered} className="mr-1.5" />
                {L("End Viva", "শেষ করুন")}
              </Button>
            </div>
          </div>

          <Bar value={(turn / TOTAL_TURNS) * 100} />

          {/* Instant Feedback from Previous Answer */}
          {lastFeedback && (
            <div className="rounded-2xl border border-amber-500/30 bg-amber-50/70 p-4 dark:bg-amber-950/20 sm:p-5">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2 text-sm font-bold text-amber-900 dark:text-amber-200">
                  <FontAwesomeIcon icon={faWandMagicSparkles} />
                  {L("Instant Board Coaching on Your Previous Answer", "আপনার আগের উত্তরের তাৎক্ষণিক মূল্যায়ন")}
                </div>
                <span className="rounded-full bg-amber-500/20 px-3 py-0.5 text-xs font-bold text-amber-900 dark:text-amber-200">
                  {lastFeedback.score}/10 · {lastFeedback.verdict}
                </span>
              </div>

              <div className="mt-3 grid gap-3 sm:grid-cols-2">
                <div className="rounded-xl bg-background/80 p-3 text-xs sm:text-sm">
                  <div className="mb-1 flex items-center gap-1.5 font-semibold text-emerald-700 dark:text-emerald-400">
                    <FontAwesomeIcon icon={faCheckCircle} />
                    {L("What Worked", "ভালো দিক")}
                  </div>
                  <p className="text-muted-foreground">{lastFeedback.strengths}</p>
                </div>
                <div className="rounded-xl bg-background/80 p-3 text-xs sm:text-sm">
                  <div className="mb-1 flex items-center gap-1.5 font-semibold text-amber-700 dark:text-amber-400">
                    <FontAwesomeIcon icon={faLightbulb} />
                    {L("How to Improve", "যেভাবে আরও ভালো করবেন")}
                  </div>
                  <p className="text-muted-foreground">{lastFeedback.improve}</p>
                </div>
              </div>

              {lastFeedback.model_answer && (
                <div className="mt-3 rounded-xl border bg-background/90 p-3 text-xs sm:text-sm">
                  <span className="font-semibold text-primary">
                    {L("Model Viva Response: ", "আদর্শ ভাইভা উত্তর: ")}
                  </span>
                  <span className="text-foreground">{lastFeedback.model_answer}</span>
                </div>
              )}
            </div>
          )}

          {/* Active Board Question Card */}
          <div className="rounded-2xl border bg-card p-5 shadow-sm sm:p-7">
            <div className="flex items-center justify-between gap-3">
              <div className="flex items-center gap-3">
                <div className="flex h-11 w-11 items-center justify-center rounded-full bg-primary/10 text-primary">
                  <FontAwesomeIcon icon={faUserTie} className="text-lg" />
                </div>
                <div>
                  <div className="text-sm font-bold">{currentBoard.speaker}</div>
                  {currentBoard.topic && (
                    <div className="text-xs text-muted-foreground">{currentBoard.topic}</div>
                  )}
                </div>
              </div>
              <Button
                type="button"
                variant="ghost"
                size="sm"
                onClick={() => speakText(currentBoard.question)}
                title={L("Listen again", "আবার শুনুন")}
              >
                <FontAwesomeIcon icon={faVolumeHigh} className="mr-1.5" />
                {L("Listen", "শুনুন")}
              </Button>
            </div>

            <p className="mt-4 text-base font-medium leading-relaxed sm:text-lg">
              {currentBoard.question}
            </p>

            {/* Candidate Answer Box */}
            <div className="mt-5 space-y-3">
              <textarea
                rows={4}
                value={answer}
                onChange={(e) => setAnswer(e.target.value)}
                onKeyDown={(e) => {
                  if ((e.ctrlKey || e.metaKey) && e.key === "Enter") submitAnswer()
                }}
                placeholder={
                  vivaLang === "bn"
                    ? "বোর্ডকে আপনার উত্তর এখানে লিখুন বা মাইক্রোফোন ব্যবহার করে বলুন..."
                    : "Type your answer to the board here, or tap the mic to speak..."
                }
                className="w-full rounded-xl border bg-background p-3.5 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
              />

              <div className="flex flex-wrap items-center justify-between gap-2">
                <Button
                  type="button"
                  variant={listening ? "destructive" : "outline"}
                  onClick={toggleMic}
                  className="rounded-xl"
                >
                  <FontAwesomeIcon icon={listening ? faMicrophoneSlash : faMicrophone} className="mr-2" />
                  {listening
                    ? L("Stop Mic", "মাইক বন্ধ করুন")
                    : L("Speak Answer", "মুখে উত্তর দিন")}
                </Button>

                <Button
                  type="button"
                  onClick={submitAnswer}
                  disabled={loading}
                  className="rounded-xl px-6 font-semibold"
                >
                  <FontAwesomeIcon icon={faPaperPlane} className="mr-2" />
                  {loading
                    ? L("Board Reviewing...", "বোর্ড মূল্যায়ন করছে...")
                    : turn >= TOTAL_TURNS
                    ? L("Submit Final Answer", "শেষ উত্তর জমা দিন")
                    : L("Submit Answer", "উত্তর দিন")}
                </Button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* PHASE 3: FINAL BOARD SCORECARD */}
      {phase === "summary" && summary && (
        <div className="space-y-5 rounded-2xl border bg-card p-6 shadow-sm sm:p-8">
          <div className="flex flex-col items-center text-center">
            <div className="flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
              <FontAwesomeIcon icon={faAward} className="text-2xl" />
            </div>
            <h2 className="mt-3 text-xl font-bold sm:text-2xl">
              {L("Viva Board Evaluation Complete", "ভাইভা বোর্ডের মূল্যায়ন সম্পন্ন")}
            </h2>
            <div className="mt-2 inline-flex items-baseline gap-2 rounded-full bg-primary/10 px-5 py-1.5">
              <span className="text-2xl font-extrabold text-primary">{summary.overall_score}</span>
              <span className="text-sm text-muted-foreground">/ {summary.max_score || 200}</span>
              {summary.grade && (
                <span className="ml-1 rounded-full bg-primary px-2.5 py-0.5 text-xs font-semibold text-primary-foreground">
                  {summary.grade}
                </span>
              )}
            </div>
            <p className="mt-3 max-w-2xl text-sm leading-relaxed text-muted-foreground">
              {summary.board_impression}
            </p>
          </div>

          <div className="grid gap-4 sm:grid-cols-2">
            <div className="rounded-xl border bg-emerald-50/50 p-4 dark:bg-emerald-950/20">
              <h3 className="mb-2 flex items-center gap-2 text-sm font-bold text-emerald-700 dark:text-emerald-400">
                <FontAwesomeIcon icon={faCheckCircle} />
                {L("Key Strengths", "আপনার শক্তিশালী দিক")}
              </h3>
              <ul className="space-y-1.5 text-xs sm:text-sm text-muted-foreground">
                {(summary.key_strengths || []).map((s, idx) => (
                  <li key={idx}>• {s}</li>
                ))}
              </ul>
            </div>

            <div className="rounded-xl border bg-amber-50/50 p-4 dark:bg-amber-950/20">
              <h3 className="mb-2 flex items-center gap-2 text-sm font-bold text-amber-700 dark:text-amber-400">
                <FontAwesomeIcon icon={faLightbulb} />
                {L("Focus Areas Before Real Viva", "আসল ভাইভার আগে যা ঝালাই করবেন")}
              </h3>
              <ul className="space-y-1.5 text-xs sm:text-sm text-muted-foreground">
                {(summary.focus_areas || []).map((f, idx) => (
                  <li key={idx}>• {f}</li>
                ))}
              </ul>
            </div>
          </div>

          {isGuest && <GuestSaveBanner />}

          <div className="flex flex-wrap justify-center gap-3 pt-2">
            <Button onClick={resetViva} size="lg" className="rounded-xl">
              <FontAwesomeIcon icon={faRotateRight} className="mr-2" />
              {L("Start Another Mock Viva", "আরেকটি মক ভাইভা দিন")}
            </Button>
          </div>
        </div>
      )}
    </div>
  )
}
