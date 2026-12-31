import { useEffect, useRef, useState } from "react"
import { Link, useParams } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBookOpen, faCircleCheck, faFilePdf, faSpinner } from "@fortawesome/free-solid-svg-icons"
import ProLocked from "@/components/ProLocked"
import { PageHeader } from "@/components/shared"
import { Button } from "@/components/ui/button"
import { downloadFile } from "@/lib/api"
import { useApp } from "@/lib/app-context"
import { trackPro } from "@/lib/pro-track"
import { useSeo } from "@/lib/seo"
import { pdfIsFree } from "@/lib/bcs-pdf"

/**
 * A past BCS question-solution PDF: downloads straight away for a Pro student (and for anyone on the free sample
 * paper); everyone else sees what Pro opens.
 * Reading the questions online stays free for all.
 */
export default function BcsPdf() {
  const { number } = useParams()
  const { L, num, isPro } = useApp()
  const n = Number(number)
  // Pro students and the free sample paper download; everyone else sees what Pro opens.
  const allowed = isPro || pdfIsFree(n)
  const [state, setState] = useState("idle") // idle | loading | done | error
  const [error, setError] = useState("")
  const started = useRef(false)
  useSeo({ title: `${n}th BCS question solution PDF` })

  const download = async () => {
    setState("loading")
    setError("")
    try {
      await downloadFile(`/bcs-pdfs/${n}`, `${n}th-bcs-question-solution-bd3schools.pdf`)
      trackPro("pdf_download", { place: `/app/bcs-pdf/${n}` })
      setState("done")
    } catch (e) {
      setError(e.message)
      setState("error")
    }
  }

  // A Pro student who opens the page gets the file at once.
  useEffect(() => {
    if (!allowed || started.current || !n) return
    started.current = true
    download()
  }, [allowed, n]) // eslint-disable-line react-hooks/exhaustive-deps

  useEffect(() => {
    if (!allowed && n) trackPro("pdf_locked_view", { place: `/app/bcs-pdf/${n}` }, { once: true })
  }, [allowed, n])

  const title = L(`${n}th BCS question solution PDF`, `${num(n)}তম বিসিএস প্রশ্ন সমাধান PDF`)
  const readOnline = (
    <Link to={`/app/bcs-papers/${n}`} className="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:underline">
      <FontAwesomeIcon icon={faBookOpen} /> {L("Read it online for free", "অনলাইনে ফ্রি পড়ুন")}
    </Link>
  )

  if (!allowed) {
    return (
      <div className="mx-auto max-w-3xl space-y-4">
        <PageHeader back="/app/bcs-papers" title={title} subtitle={L("PDF download is part of Pro", "PDF ডাউনলোড Pro সদস্যদের জন্য")} />
        <ProLocked />
        <p className="text-center">{readOnline}</p>
      </div>
    )
  }

  return (
    <div className="mx-auto max-w-xl space-y-4">
      <PageHeader back="/app/bcs-papers" title={title} />
      <div className="card flex flex-col items-center gap-3 p-8 text-center">
        <span className="grid size-16 place-items-center rounded-2xl bg-rose-50 text-3xl text-rose-600 dark:bg-rose-500/10">
          <FontAwesomeIcon icon={state === "done" ? faCircleCheck : faFilePdf} className={state === "done" ? "text-emerald-600" : ""} />
        </span>
        <p className="bn text-lg font-bold">
          {state === "loading" ? L("Downloading…", "ডাউনলোড হচ্ছে…") : state === "done" ? L("Downloaded", "ডাউনলোড হয়েছে") : title}
        </p>
        {state === "done" && <p className="bn text-sm text-muted-foreground">{L("Check your phone's Downloads folder.", "ফোনের Downloads ফোল্ডারে দেখুন।")}</p>}
        {state === "error" && <p className="bn text-sm text-rose-600">{error}</p>}
        <Button onClick={download} disabled={state === "loading"} className="h-11 rounded-full px-6 font-semibold">
          <FontAwesomeIcon icon={state === "loading" ? faSpinner : faFilePdf} spin={state === "loading"} /> {state === "done" ? L("Download again", "আবার ডাউনলোড") : L("Download PDF", "PDF ডাউনলোড")}
        </Button>
        {readOnline}
      </div>
    </div>
  )
}
