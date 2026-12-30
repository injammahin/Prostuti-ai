import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBell, faCircleCheck, faEnvelope, faEnvelopeCircleCheck, faShareNodes, faTrophy, faUserPen } from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import { Dialog, DialogContent, DialogDescription, DialogTitle } from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { useApp } from "@/lib/app-context"

/**
 * The live exam registration pop-up: a short form, then a success screen (the reminder email is sent by the server).
 * `done` is { email, already } once registered.
 */
export function LiveExamRegisterDialog({ open, onOpenChange, examTitle, startsText, form, setForm, busy, onSubmit, done, onShare }) {
  const { L } = useApp()

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="sm:max-w-md">
        {done ? (
          <div className="flex flex-col items-center py-2 text-center">
            <span className="relative grid size-20 place-items-center">
              <span className="absolute inset-0 animate-ping rounded-full bg-success/25 [animation-iteration-count:2]" />
              <span className="relative grid size-20 animate-in zoom-in-50 place-items-center rounded-full bg-success text-3xl text-white duration-500">
                <FontAwesomeIcon icon={faCircleCheck} />
              </span>
            </span>
            <DialogTitle className="mt-5 text-xl font-bold">
              {done.already ? L("You're already registered!", "আপনি আগেই রেজিস্টার করেছেন!") : L("You're registered!", "রেজিস্ট্রেশন সম্পন্ন!")}
            </DialogTitle>
            <DialogDescription className="mt-1.5 text-sm">
              {L("Your seat is booked for", "আপনার আসন নিশ্চিত:")} <b className="text-foreground">{examTitle}</b>
            </DialogDescription>

            <ul className="mt-5 w-full space-y-2.5 rounded-2xl bg-muted/50 p-4 text-left text-sm">
              <li className="flex items-start gap-3">
                <FontAwesomeIcon icon={faEnvelopeCircleCheck} className="mt-0.5 text-success" />
                <span>
                  {L("Registered with", "রেজিস্টার করা ইমেইল:")} <b className="break-all">{done.email}</b>
                </span>
              </li>
              <li className="flex items-start gap-3">
                <FontAwesomeIcon icon={faBell} className="mt-0.5 text-primary" />
                <span>{L(`A reminder email with your exam link 1 hour before (${startsText}).`, `পরীক্ষার ১ ঘণ্টা আগে পরীক্ষার লিংকসহ রিমাইন্ডার ইমেইল (${startsText})।`)}</span>
              </li>
              <li className="flex items-start gap-3">
                <FontAwesomeIcon icon={faTrophy} className="mt-0.5 text-amber-500" />
                <span>{L("Your national rank by email 30 minutes after it ends.", "পরীক্ষা শেষের ৩০ মিনিট পর ইমেইলে জাতীয় র‍্যাংক।")}</span>
              </li>
            </ul>
            <p className="mt-3 text-xs text-muted-foreground">{L("Can't find it? Check your Spam or Promotions folder.", "ইমেইল না পেলে Spam বা Promotions ফোল্ডার দেখুন।")}</p>

            <div className="mt-5 grid w-full grid-cols-2 gap-2">
              <Button variant="outline" className="h-11 rounded-xl" onClick={onShare}>
                <FontAwesomeIcon icon={faShareNodes} /> {L("Invite friends", "বন্ধুদের জানান")}
              </Button>
              <Button className="h-11 rounded-xl" onClick={() => onOpenChange(false)}>
                {L("Done", "ঠিক আছে")}
              </Button>
            </div>
          </div>
        ) : (
          <form onSubmit={onSubmit} className="space-y-4">
            <div>
              <span className="inline-flex items-center gap-1.5 rounded-full bg-success/12 px-2.5 py-0.5 text-xs font-bold text-success-ink">{L("Free registration", "ফ্রি রেজিস্ট্রেশন")}</span>
              <DialogTitle className="mt-2 text-lg leading-snug font-bold">{examTitle}</DialogTitle>
              <DialogDescription className="mt-1 text-sm">{L(`Starts ${startsText}. We'll email you a reminder with your exam link 1 hour before.`, `শুরু ${startsText}। শুরুর ১ ঘণ্টা আগে পরীক্ষার লিংকসহ রিমাইন্ডার ইমেইল পাবেন।`)}</DialogDescription>
            </div>

            <div className="space-y-1.5">
              <Label htmlFor="live-name">{L("Full name", "পুরো নাম")}</Label>
              <div className="relative">
                <FontAwesomeIcon icon={faUserPen} className="absolute top-1/2 left-3.5 -translate-y-1/2 text-sm text-muted-foreground" />
                <Input id="live-name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} placeholder={L("Your name", "আপনার নাম")} className="h-12 pl-10 text-base" autoComplete="name" required />
              </div>
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="live-email">{L("Email", "ইমেইল")}</Label>
              <div className="relative">
                <FontAwesomeIcon icon={faEnvelope} className="absolute top-1/2 left-3.5 -translate-y-1/2 text-sm text-muted-foreground" />
                <Input id="live-email" type="email" inputMode="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} placeholder="you@gmail.com" className="h-12 pl-10 text-base" autoComplete="email" required />
              </div>
            </div>
            <div className="space-y-1.5">
              <Label htmlFor="live-phone">
                {L("Mobile", "মোবাইল")} <span className="font-normal text-muted-foreground">({L("optional", "ঐচ্ছিক")})</span>
              </Label>
              <Input id="live-phone" type="tel" inputMode="tel" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} placeholder="01XXXXXXXXX" className="h-12 text-base" autoComplete="tel" />
            </div>

            <Button type="submit" disabled={busy} className="h-12 w-full rounded-xl text-base font-semibold">
              {busy ? (
                <span className="size-5 animate-spin rounded-full border-2 border-white/40 border-t-white" />
              ) : (
                <>
                  <FontAwesomeIcon icon={faCircleCheck} /> {L("Register free", "ফ্রি রেজিস্টার করুন")}
                </>
              )}
            </Button>
            <p className="text-center text-xs text-muted-foreground">{L("No payment. Your email is only used for this exam's updates.", "কোনো টাকা লাগবে না। ইমেইল শুধু এই পরীক্ষার আপডেটের জন্য।")}</p>
          </form>
        )}
      </DialogContent>
    </Dialog>
  )
}

/** Phones: an always-visible "Register here" bar at the bottom of the screen, gently pulsing. */
export function LiveExamRegisterBar({ onClick, countdown, label }) {
  const { L } = useApp()
  return (
    <div className="fixed inset-x-0 bottom-0 z-40 border-t bg-card/95 px-3 pt-2.5 pb-[max(0.625rem,env(safe-area-inset-bottom))] shadow-[0_-4px_16px_rgb(0_0_0/0.08)] backdrop-blur sm:hidden">
      {countdown && <p className="mb-1.5 text-center text-xs font-semibold text-muted-foreground">{countdown}</p>}
      <button type="button" onClick={onClick} className="relative flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-primary text-base font-bold text-primary-foreground shadow-lg">
        <span className="absolute inset-0 animate-ping rounded-xl bg-primary/40 [animation-duration:2s]" aria-hidden="true" />
        <span className="relative flex items-center gap-2">
          <FontAwesomeIcon icon={faCircleCheck} /> {label ?? L("Register here — it's free", "এখানে রেজিস্টার করুন — ফ্রি")}
        </span>
      </button>
    </div>
  )
}
