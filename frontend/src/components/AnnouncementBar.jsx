import { Fragment, useEffect, useState } from "react"
import { Link } from "react-router"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faBullhorn, faXmark, faArrowRight } from "@fortawesome/free-solid-svg-icons"
import { loadSettings } from "@/lib/site-settings"
import { serverPage } from "@/lib/server-page"
import { cn } from "@/lib/utils"

const tones = {
  info: "bg-primary text-primary-foreground",
  success: "bg-success text-white",
  warning: "bg-amber-500 text-white",
}

const dismissKey = (text) => `bd3schools:announcement-dismissed:${text}`

/** Not one the visitor closed in this visit. */
function unlessDismissed(announcement) {
  try {
    return announcement && !sessionStorage.getItem(dismissKey(announcement.text)) ? announcement : null
  } catch {
    return announcement ?? null // storage unavailable
  }
}

/** The message the admin sets in Site settings, shown above the page until the visitor closes it. */
export default function AnnouncementBar({ className }) {
  const [announcement, setAnnouncement] = useState(() => unlessDismissed(serverPage.announcement)) // already in the server's HTML, so nothing moves

  useEffect(() => {
    let cancelled = false
    loadSettings().then((settings) => {
      if (cancelled || !settings) return
      setAnnouncement(unlessDismissed(settings.announcement))
    })
    return () => {
      cancelled = true
    }
  }, [])

  if (!announcement) return null

  const close = () => {
    try {
      sessionStorage.setItem(dismissKey(announcement.text), "1")
    } catch {
      /* storage unavailable */
    }
    setAnnouncement(null)
  }

  const internal = announcement.link?.startsWith("/")
  // Longer messages scroll for longer, so the speed stays readable.
  const duration = `${Math.max(18, Math.round(announcement.text.length * 0.22))}s`

  const item = (hidden) => {
    const content = (
      <>
        <FontAwesomeIcon icon={faBullhorn} className="shrink-0 text-xs opacity-80" />
        <span>{announcement.text}</span>
        {announcement.link && <FontAwesomeIcon icon={faArrowRight} className="shrink-0 text-[0.65rem]" />}
      </>
    )
    const props = { className: "inline-flex shrink-0 items-center gap-2 pr-16 underline-offset-2", "aria-hidden": hidden || undefined }
    if (!announcement.link) return <span {...props}>{content}</span>
    const linkProps = { ...props, className: cn(props.className, "hover:underline"), tabIndex: hidden ? -1 : undefined }
    return internal ? (
      <Link to={announcement.link} {...linkProps}>
        {content}
      </Link>
    ) : (
      <a href={announcement.link} target="_blank" rel="noreferrer" {...linkProps}>
        {content}
      </a>
    )
  }

  return (
    <div className={cn("relative z-50 overflow-hidden py-2 pr-10 text-[0.8rem] font-medium whitespace-nowrap md:text-sm", tones[announcement.tone] || tones.info, className)} role="status">
      <div className="overflow-hidden">
        <div className="marquee flex w-max" style={{ "--marquee-duration": duration }}>
          {/* Four copies so even a short message fills wide screens; moving by half (two copies) loops seamlessly. */}
          {[false, true, true, true].map((hidden, i) => (
            <Fragment key={i}>{item(hidden)}</Fragment>
          ))}
        </div>
      </div>
      <button onClick={close} aria-label="Close announcement" className={cn("absolute top-1/2 right-2 grid size-7 -translate-y-1/2 place-items-center rounded-full opacity-90 hover:bg-white/15 hover:opacity-100", tones[announcement.tone] || tones.info)}>
        <FontAwesomeIcon icon={faXmark} className="text-xs" />
      </button>
    </div>
  )
}
