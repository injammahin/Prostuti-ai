import { lazy, Suspense, useEffect } from "react"
import { Outlet, useLocation } from "react-router"
import { ReviewPopup } from "@/components/Feedback"
import { FirstPage } from "@/layouts/PublicLayout"

const GoogleOneTap = lazy(() => import("@/components/GoogleOneTap"))

/** bd3schools Abroad: its header and footer come with the page from Laravel (views/seo/abroad/layout.blade.php). */
export default function AbroadLayout() {
  const { pathname } = useLocation()

  useEffect(() => {
    window.scrollTo(0, 0)
  }, [pathname])

  return (
    <>
      <main className="min-h-dvh bg-white">
        <Suspense fallback={<FirstPage />}>
          <Outlet />
        </Suspense>
      </main>
      <Suspense fallback={null}><GoogleOneTap /></Suspense>
      <ReviewPopup english={/^\/study-abroad\/en(\/|$)/.test(pathname)} />
    </>
  )
}
