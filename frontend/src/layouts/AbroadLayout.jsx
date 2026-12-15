import { lazy, Suspense, useEffect, useLayoutEffect } from "react"
import { Outlet, useLocation } from "react-router"
import { ReviewPopup } from "@/components/Feedback"
import { FirstPage } from "@/layouts/PublicLayout"
import { useApp } from "@/lib/app-context"
import { pageLanguage } from "@/lib/page-language"

const GoogleOneTap = lazy(() => import("@/components/GoogleOneTap"))

/** bd3schools Abroad: its header and footer come with the page from Laravel (views/seo/abroad/layout.blade.php). */
export default function AbroadLayout() {
  const { pathname } = useLocation()
  const { lang } = useApp()

  // Search engines and screen readers get the language of the page, not of the menus; the website's own comes back on leave.
  useLayoutEffect(() => {
    document.documentElement.lang = pageLanguage(pathname)
    return () => {
      document.documentElement.lang = lang
    }
  }, [pathname, lang])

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
      <ReviewPopup english={pageLanguage(pathname) === "en"} />
    </>
  )
}
