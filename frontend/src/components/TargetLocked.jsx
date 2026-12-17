import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faLock, faRightToBracket } from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import { useApp } from "@/lib/app-context"
import { FREE_TOPICS } from "@/lib/bcs-target"

/** Shown in place of a 52nd BCS Target topic that needs an account. */
export default function TargetLocked() {
  const { L, num, requireAccount } = useApp()
  return (
    <div className="card flex flex-col items-center gap-3 px-5 py-12 text-center">
      <span className="grid size-14 place-items-center rounded-2xl bg-primary/10 text-2xl text-primary">
        <FontAwesomeIcon icon={faLock} />
      </span>
      <p className="text-lg font-bold">{L("Log in to open this topic", "এই টপিক খুলতে লগইন করুন")}</p>
      <p className="max-w-md text-sm text-muted-foreground">
        {L(
          `The first ${FREE_TOPICS} topics of every subject are open to everyone. A free account opens all the rest.`,
          `প্রতিটি বিষয়ের প্রথম ${num(FREE_TOPICS)}টি টপিক সবার জন্য খোলা। ফ্রি অ্যাকাউন্টে লগইন করলে বাকি সব টপিক খুলবে।`
        )}
      </p>
      <Button className="mt-2 h-11 rounded-full px-6 font-semibold" onClick={() => requireAccount("open every topic")}>
        <FontAwesomeIcon icon={faRightToBracket} /> {L("Log in or sign up", "লগইন বা সাইন আপ করুন")}
      </Button>
    </div>
  )
}
