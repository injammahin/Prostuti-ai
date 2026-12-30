import { useEffect, useRef } from "react"
import { useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faDownload, faMedal, faShareNodes } from "@fortawesome/free-solid-svg-icons"
import { faFacebook } from "@fortawesome/free-brands-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { PageHeader } from "@/components/shared"
import { useApp } from "@/lib/app-context"
import { useApi } from "@/lib/use-api"
import { liveExamsApi } from "@/lib/api"
import { cn } from "@/lib/utils"
import LiveExamList from "@/pages/app/LiveExamList"
import { ExamRating } from "@/components/Feedback"

function formatDuration(sec) {
  const m = Math.floor((sec || 0) / 60)
  const s = (sec || 0) % 60
  return `${m}m ${s}s`
}

function RankCardCanvas({ examTitle, rank, totalParticipants, score, userName, canvasRef }) {
  useEffect(() => {
    const canvas = canvasRef.current
    if (!canvas || !rank) return
    const ctx = canvas.getContext("2d")
    const w = 1200
    const h = 630

    // Background gradient
    const grad = ctx.createLinearGradient(0, 0, w, h)
    grad.addColorStop(0, "#0b1930")
    grad.addColorStop(1, "#1b63a8")
    ctx.fillStyle = grad
    ctx.fillRect(0, 0, w, h)

    // Subtle decorative circles
    ctx.fillStyle = "rgba(255,255,255,0.06)"
    ctx.beginPath()
    ctx.arc(1060, 110, 210, 0, Math.PI * 2)
    ctx.fill()
    ctx.beginPath()
    ctx.arc(120, 560, 170, 0, Math.PI * 2)
    ctx.fill()

    // Outer card frame
    ctx.strokeStyle = "rgba(255,255,255,0.18)"
    ctx.lineWidth = 3
    ctx.strokeRect(36, 36, w - 72, h - 72)

    // Brand header
    ctx.fillStyle = "#9fd3f7"
    ctx.font = "bold 28px sans-serif"
    ctx.fillText("bd3schools · NATIONAL LIVE EXAM", 76, 102)

    // Exam title
    ctx.fillStyle = "#ffffff"
    ctx.font = "bold 38px sans-serif"
    ctx.fillText(examTitle.slice(0, 48), 76, 162)

    // Main Rank Headline
    ctx.fillStyle = "#fde047"
    ctx.font = "900 84px sans-serif"
    ctx.fillText(`I ranked #${rank.toLocaleString()} of ${totalParticipants.toLocaleString()}`, 76, 315)

    // Subtitle
    ctx.fillStyle = "#e2e8f0"
    ctx.font = "600 34px sans-serif"
    ctx.fillText(`on bd3schools  ·  Score: ${score}`, 76, 382)

    // Candidate & Footer
    ctx.fillStyle = "#9fd3f7"
    ctx.font = "bold 28px sans-serif"
    ctx.fillText(userName || "Candidate", 76, 530)

    ctx.fillStyle = "#cbd5e1"
    ctx.font = "24px sans-serif"
    ctx.fillText("bd3schools.com/live-exams", 820, 530)
  }, [examTitle, rank, totalParticipants, score, userName, canvasRef])

  return (
    <canvas
      ref={canvasRef}
      width={1200}
      height={630}
      className="w-full max-w-2xl rounded-2xl border shadow-md"
    />
  )
}

export default function LiveExamRank() {
  const { slug } = useParams()
  const { L, num } = useApp()
  const canvasRef = useRef(null)

  const { data: listData, loading: listLoading } = useApi(
    () => (slug ? Promise.resolve(null) : liveExamsApi.myHistory()),
    [slug],
    { key: slug ? undefined : "my-live-exams" }
  )

  const { data: rankData, loading: rankLoading } = useApi(
    () => (slug ? liveExamsApi.rank(slug) : Promise.resolve(null)),
    [slug],
    { key: slug ? `live-rank-${slug}` : undefined }
  )

  const downloadCard = () => {
    const canvas = canvasRef.current
    if (!canvas) return
    const url = canvas.toDataURL("image/png")
    const a = document.createElement("a")
    a.href = url
    a.download = `bd3schools-rank-${slug}.png`
    a.click()
    toast.success(L("Rank card image downloaded!", "র‍্যাংক কার্ড ডাউনলোড হয়েছে!"))
  }

  const shareOnFacebook = () => {
    const shareUrl = `https://bd3schools.com/live-exam/${slug}`
    const fb = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}`
    window.open(fb, "_blank", "noopener,noreferrer")
  }

  if (!slug) return <LiveExamList exams={listData?.live_exams ?? []} loading={listLoading} />

  if (rankLoading) {
    return <div className="h-64 animate-pulse rounded-2xl border bg-muted/40" />
  }

  const exam = rankData?.live_exam
  const mySub = rankData?.my_submission
  const total = rankData?.total_participants ?? 0
  const published = Boolean(rankData?.results_published)
  const leaderboard = rankData?.leaderboard ?? []

  return (
    <div className="space-y-6">
      <PageHeader
        title={exam ? L(exam.title, exam.title_bn || exam.title) : L("National Rank", "জাতীয় র‍্যাংক")}
        subtitle={L("Official national merit list & shareable rank card.", "জাতীয় মেধাতালিকা ও শেয়ারযোগ্য র‍্যাংক কার্ড।")}
      />

      {exam && <ExamRating context={`Live exam: ${exam.title}`} />}

      {!published && (
        <div className="rounded-2xl border border-indigo-500/30 bg-indigo-500/10 p-5 text-sm">
          {L(
            "National ranks are published 30 minutes after the exam ends. Please check back shortly or wait for your result email.",
            "পরীক্ষা শেষের ৩০ মিনিট পর জাতীয় র‍্যাংক প্রকাশিত হয়। অনুগ্রহ করে একটু পর আবার দেখুন অথবা ইমেইলের জন্য অপেক্ষা করুন।"
          )}
        </div>
      )}

      {published && mySub && mySub.rank && (
        <div className="space-y-6 rounded-2xl border bg-card p-6">
          <div className="grid gap-4 sm:grid-cols-4">
            <div className="rounded-xl bg-primary/10 p-4">
              <p className="text-xs text-muted-foreground">{L("National Rank", "জাতীয় র‍্যাংক")}</p>
              <p className="mt-1 text-2xl font-extrabold text-primary">
                #{num(mySub.rank)} <span className="text-sm font-medium text-muted-foreground">/ {num(total)}</span>
              </p>
            </div>
            <div className="rounded-xl bg-muted/40 p-4">
              <p className="text-xs text-muted-foreground">{L("Score", "স্কোর")}</p>
              <p className="mt-1 text-2xl font-extrabold">{mySub.score}</p>
            </div>
            <div className="rounded-xl bg-muted/40 p-4">
              <p className="text-xs text-muted-foreground">{L("Correct / Wrong", "সঠিক / ভুল")}</p>
              <p className="mt-1 text-xl font-bold">
                {num(mySub.correct)} / {num(mySub.wrong)}
              </p>
            </div>
            <div className="rounded-xl bg-muted/40 p-4">
              <p className="text-xs text-muted-foreground">{L("Top Percentile", "পার্সেন্টাইল")}</p>
              <p className="mt-1 text-xl font-bold">{mySub.percentile ? `${mySub.percentile}%` : "—"}</p>
            </div>
          </div>

          <div className="space-y-3">
            <h2 className="text-base font-bold">{L("Shareable Rank Card Image", "শেয়ারযোগ্য র‍্যাংক কার্ড")}</h2>
            <RankCardCanvas
              examTitle={exam?.title || "Weekly Live Exam"}
              rank={mySub.rank}
              totalParticipants={total}
              score={mySub.score}
              userName={mySub.name}
              canvasRef={canvasRef}
            />
            <div className="flex flex-wrap gap-3">
              <Button onClick={downloadCard}>
                <FontAwesomeIcon icon={faDownload} /> {L("Download Rank Card (PNG)", "র‍্যাংক কার্ড ডাউনলোড করুন")}
              </Button>
              <Button variant="outline" onClick={shareOnFacebook}>
                <FontAwesomeIcon icon={faFacebook} /> {L("Share on Facebook", "ফেসবুকে শেয়ার করুন")}
              </Button>
              <Button
                variant="outline"
                onClick={() => {
                  navigator.clipboard?.writeText(`I ranked #${mySub.rank} of ${total} on bd3schools! https://bd3schools.com/live-exam/${slug}`)
                  toast.success(L("Rank text copied!", "র‍্যাংক টেক্সট কপি হয়েছে!"))
                }}
              >
                <FontAwesomeIcon icon={faShareNodes} /> {L("Copy Share Text", "টেক্সট কপি করুন")}
              </Button>
            </div>
          </div>
        </div>
      )}

      {published && !mySub && (
        <div className="rounded-2xl border bg-card p-5 text-sm text-muted-foreground">
          {L(
            "No submission found for your signed-in email on this live exam.",
            "আপনার লগইন করা ইমেইলে এই লাইভ পরীক্ষার কোনো উত্তরপত্র পাওয়া যায়নি।"
          )}
        </div>
      )}

      {published && leaderboard.length > 0 && (
        <div className="rounded-2xl border bg-card p-6">
          <h2 className="mb-4 flex items-center gap-2 text-lg font-bold">
            <FontAwesomeIcon icon={faMedal} className="text-violet-600" />
            {L("National Leaderboard (Top 50)", "জাতীয় মেধাতালিকা (শীর্ষ ৫০)")}
          </h2>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead>
                <tr className="border-b text-xs text-muted-foreground">
                  <th className="py-2 pr-4">{L("Rank", "র‍্যাংক")}</th>
                  <th className="py-2 pr-4">{L("Candidate", "পরীক্ষার্থী")}</th>
                  <th className="py-2 pr-4">{L("Score", "স্কোর")}</th>
                  <th className="py-2 pr-4">{L("Correct / Wrong", "সঠিক / ভুল")}</th>
                  <th className="py-2">{L("Time", "সময়")}</th>
                </tr>
              </thead>
              <tbody>
                {leaderboard.map((row) => (
                  <tr key={`${row.rank}-${row.name}`} className={cn("border-b last:border-none", row.is_me && "bg-primary/10 font-semibold")}>
                    <td className="py-2.5 pr-4 font-bold">#{num(row.rank)}</td>
                    <td className="py-2.5 pr-4">
                      {row.name} {row.is_me && <span className="ml-1 text-xs text-primary">({L("You", "আপনি")})</span>}
                    </td>
                    <td className="py-2.5 pr-4 font-bold">{row.score}</td>
                    <td className="py-2.5 pr-4 text-muted-foreground">
                      {num(row.correct)} / {num(row.wrong)}
                    </td>
                    <td className="py-2.5 text-muted-foreground">{formatDuration(row.used_seconds)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  )
}
