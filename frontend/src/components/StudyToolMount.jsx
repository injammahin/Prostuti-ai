import { lazy, Suspense, useEffect, useState } from "react"
import { createPortal } from "react-dom"
import { useLocation } from "react-router"

const StudyTool = lazy(() => import("@/components/study-tools"))

/** Puts the calculator into the <div data-tool> of a server-rendered /study-abroad/tools/… page. */
export default function StudyToolMount() {
  const { pathname } = useLocation()
  const [slot, setSlot] = useState(null)

  useEffect(() => {
    let frame
    const find = () => {
      const element = document.querySelector("main [data-tool]")
      if (element) {
        element.replaceChildren()
        setSlot(element)
      } else frame = requestAnimationFrame(find)
    }
    find()
    return () => cancelAnimationFrame(frame)
  }, [pathname])

  if (!slot?.isConnected) return null
  const props = JSON.parse(slot.dataset.props || "{}")
  return createPortal(
    <Suspense fallback={<p className="text-sm text-slate-500">লোড হচ্ছে…</p>}>
      <StudyTool tool={slot.dataset.tool} {...props} />
    </Suspense>,
    slot,
    `tool-${pathname}`,
  )
}
