import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faCrown, faFilePdf } from "@fortawesome/free-solid-svg-icons"
import { useNavigate } from "react-router"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { trackPro } from "@/lib/pro-track"

/**
 * Mobile & desktop friendly "Save / Print PDF" button, a Pro feature: without Pro it leads to the Pro page
 * (unless `free`). Temporarily sets document.title so "Save as PDF" uses a clean branded filename.
 */
export function PrintPdfButton({ fileName, className = "", free = false }) {
  const { L, isPro } = useApp()
  const navigate = useNavigate()

  if (!isPro && !free) {
    return (
      <Button
        type="button"
        variant="outline"
        onClick={() => {
          trackPro("pdf_locked_click", { place: window.location.pathname })
          navigate("/app/pro")
        }}
        className={`h-9 rounded-full border-indigo-300 px-4 text-xs font-semibold text-indigo-700 hover:bg-indigo-50 dark:text-indigo-200 ${className}`}
      >
        <FontAwesomeIcon icon={faFilePdf} />
        <span>{L("Save PDF", "PDF ডাউনলোড")}</span>
        <span className="inline-flex items-center gap-1 rounded-full bg-neutral-900 px-1.5 py-px text-[10px] font-bold text-white"><FontAwesomeIcon icon={faCrown} className="text-amber-400" />Pro</span>
      </Button>
    )
  }

  const handlePrint = () => {
    const prevTitle = document.title
    if (fileName) {
      document.title = `bd3schools - ${fileName}`
    }
    toast.info(
      L(
        "Choose “Save as PDF” in the print dialog to download and share.",
        "প্রিন্ট মেনু থেকে “Save as PDF” বেছে নিয়ে ডাউনলোড ও শেয়ার করুন।"
      ),
      { duration: 4000 }
    )
    setTimeout(() => {
      window.print()
      document.title = prevTitle
    }, 120)
  }

  return (
    <Button
      type="button"
      variant="outline"
      onClick={handlePrint}
      className={`h-9 rounded-full border-primary/30 px-4 text-xs font-semibold text-primary hover:bg-primary/8 ${className}`}
    >
      <FontAwesomeIcon icon={faFilePdf} />
      <span>{L("Save PDF", "PDF ডাউনলোড")}</span>
    </Button>
  )
}

/**
 * Branded header, subtle watermark across all printed pages, and footer shown only in PDF/print mode.
 */
export function PrintBranding({ title, subtitle }) {
  const { L } = useApp()
  return (
    <>
      <div className="print-only print-watermark" aria-hidden="true">
        bd3schools.com
      </div>
      <div className="print-only mb-4 border-b-2 border-primary/30 pb-3">
        <div className="flex items-center justify-between gap-4">
          <div>
            <p className="text-base font-extrabold tracking-tight text-primary">
              bd3schools.com <span className="font-medium text-muted-foreground">· {L("Job Prep", "চাকরি প্রস্তুতি")}</span>
            </p>
            {title && <h2 className="bn mt-0.5 text-lg font-bold text-foreground">{title}</h2>}
            {subtitle && <p className="bn text-xs text-muted-foreground">{subtitle}</p>}
          </div>
          <div className="text-right text-[10px] text-muted-foreground">
            <p className="font-semibold">https://bd3schools.com</p>
            <p>{L("BCS · Bank · Primary · NTRCA", "বিসিএস · ব্যাংক · প্রাথমিক · এনটিআরসিএ")}</p>
          </div>
        </div>
      </div>
    </>
  )
}

export function PrintFooter() {
  const { L } = useApp()
  return (
    <div className="print-only mt-6 border-t pt-2 text-center text-[10px] text-muted-foreground">
      {L(
        "Downloaded from bd3schools.com — Practice questions, live exams & AI explanations.",
        "bd3schools.com থেকে ডাউনলোডকৃত — প্রশ্ন অনুশীলন, লাইভ পরীক্ষা ও AI সমাধানের জন্য ভিজিট করুন।"
      )}
    </div>
  )
}
