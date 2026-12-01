import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faFilePdf } from "@fortawesome/free-solid-svg-icons"
import { toast } from "sonner"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"

/**
 * Mobile & desktop friendly "Save / Print PDF" button.
 * Temporarily sets document.title so "Save as PDF" uses a clean branded filename.
 */
export function PrintPdfButton({ fileName, className = "" }) {
  const { L } = useApp()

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
              bd3schools.com <span className="font-medium text-muted-foreground">· {L("Free Job Prep", "ফ্রি চাকরি প্রস্তুতি")}</span>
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
        "Downloaded free from bd3schools.com — Practice unlimited questions, live exams & AI explanations.",
        "bd3schools.com থেকে বিনামূল্যে ডাউনলোডকৃত — আনলিমিটেড প্রশ্ন, লাইভ পরীক্ষা ও AI সমাধানের জন্য ভিজিট করুন।"
      )}
    </div>
  )
}
