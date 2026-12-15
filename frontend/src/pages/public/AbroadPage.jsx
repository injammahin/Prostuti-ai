import { lazy, Suspense, useEffect, useState } from "react"
import { createPortal } from "react-dom"
import { useLocation } from "react-router"
import AdSlot from "@/components/AdSlot"
import { PageHelpful } from "@/components/Feedback"
import StudyToolMount from "@/components/StudyToolMount"
import { subscribeApi } from "@/lib/api"
import { pageLanguage } from "@/lib/page-language"
import ServerPage from "@/pages/public/ServerPage"

const AbroadTool = lazy(() => import("@/components/abroad-tools"))

const saved = {
  get: (key) => {
    try {
      return JSON.parse(localStorage.getItem(key)) ?? []
    } catch {
      return []
    }
  },
  set: (key, value) => {
    try {
      localStorage.setItem(key, JSON.stringify(value))
    } catch {
      // Private window: the ticks last until the page is closed.
    }
  },
}

/** Every /study-abroad page: the server's page with its search, checklist, comparison and calculators switched on. */
export default function AbroadPage() {
  const { pathname } = useLocation()
  const english = pageLanguage(pathname) === "en"
  return (
    <ServerPage lang={english ? "en" : "bn"} keep>
      <Extras english={english} />
      {pathname.startsWith("/study-abroad/tools/") && <StudyToolMount />}
    </ServerPage>
  )
}

function Extras({ english }) {
  const [slots, setSlots] = useState({})

  useEffect(() => {
    const root = document.querySelector("main .abroad")
    if (!root) return
    const tool = root.querySelector("[data-abroad-tool]")
    setSlots({ helpful: root.querySelector("[data-helpful]"), alerts: root.querySelector("[data-alerts]"), ads: [...root.querySelectorAll("[data-ad]")], tool })
    const off = [menu(root), search(root), checklist(root), compare(root)]
    return () => off.forEach((stop) => stop?.())
  }, [])

  const put = (slot, node, key) => slot?.isConnected && createPortal(node, slot, key)
  return (
    <>
      {put(slots.tool, <Suspense fallback={<div className="h-80 animate-pulse rounded-[5px] bg-slate-100" />}><AbroadTool tool={slots.tool?.dataset.abroadTool} {...JSON.parse(slots.tool?.dataset.props || "{}")} /></Suspense>, "tool")}
      {slots.ads?.map((slot, index) => put(slot, <AdSlot />, `ad-${index}`))}
      {put(slots.helpful, <PageHelpful english={english} />, "helpful")}
      {put(slots.alerts, <Alerts english={english} />, "alerts")}
    </>
  )
}

/** The country menu opens on hover and focus (CSS); Escape closes it. */
function menu(root) {
  const box = root.querySelector("[data-menu]")
  if (!box) return
  const close = (event) => {
    if (event.key === "Escape" && box.contains(document.activeElement)) document.activeElement.blur()
  }
  document.addEventListener("keydown", close)
  return () => document.removeEventListener("keydown", close)
}

function search(root) {
  const input = root.querySelector("input[data-search]")
  const list = root.querySelector("[data-search-results]")
  if (!input || !list) return
  const items = JSON.parse(input.dataset.search)
  const show = () => {
    const words = input.value.trim().toLowerCase().split(/\s+/).filter(Boolean)
    const found = words.length ? items.filter(([name, kind]) => words.every((word) => `${name} ${kind}`.toLowerCase().includes(word))).slice(0, 8) : []
    list.hidden = !words.length
    list.replaceChildren(
      ...(found.length ? found : [["Nothing found. Try a country, such as Germany.", "", null]]).map(([name, kind, href]) => {
        const row = document.createElement("li")
        const link = document.createElement(href ? "a" : "p")
        if (href) link.href = href
        link.className = `flex items-center justify-between gap-4 rounded-[5px] px-3 py-2.5 text-sm ${href ? "hover:bg-slate-100 focus:bg-slate-100" : "text-slate-600"}`
        const label = document.createElement("span")
        label.className = "font-semibold"
        label.textContent = name
        const note = document.createElement("span")
        note.className = "text-right text-xs text-slate-500"
        note.textContent = kind
        link.append(label, note)
        row.append(link)
        return row
      })
    )
  }
  const enter = (event) => {
    if (event.key === "Enter") list.querySelector("a")?.click()
  }
  input.addEventListener("input", show)
  input.addEventListener("keydown", enter)
}

function checklist(root) {
  const box = root.querySelector("[data-checklist]")
  if (!box) return
  const key = `bd3schools:abroad-checklist:${box.dataset.checklist}`
  const inputs = [...box.querySelectorAll("input[type=checkbox]")]
  const progress = box.querySelector("[data-progress]")
  const done = saved.get(key)
  inputs.forEach((input) => (input.checked = done.includes(input.value)))
  const update = () => {
    const ticked = inputs.filter((input) => input.checked).map((input) => input.value)
    const bangla = root.classList.contains("bn")
    const digits = (value) => (bangla ? String(value).replace(/\d/g, (digit) => "০১২৩৪৫৬৭৮৯"[digit]) : value)
    if (ticked.length === inputs.length) progress.textContent = bangla ? "সব প্রস্তুত" : "All ready"
    else progress.textContent = bangla ? `${digits(inputs.length)}টির মধ্যে ${digits(ticked.length)}টি প্রস্তুত` : `${ticked.length} of ${inputs.length} ready`
    return ticked
  }
  update()
  box.addEventListener("change", () => saved.set(key, update()))
}

function compare(root) {
  const box = root.querySelector("[data-compare]")
  if (!box) return
  const inputs = [...box.querySelectorAll("fieldset input")]
  const key = "bd3schools:abroad-compare"
  const last = saved.get(key)
  if (last.length) inputs.forEach((input) => (input.checked = last.includes(input.value)))
  const update = () => {
    const chosen = inputs.filter((input) => input.checked).map((input) => input.value)
    box.querySelectorAll("[data-col]").forEach((cell) => (cell.hidden = chosen.length > 0 && !chosen.includes(cell.dataset.col)))
    return chosen
  }
  update()
  box.querySelector("fieldset").addEventListener("change", () => saved.set(key, update()))
}

/** Email box above the footer. */
function Alerts({ english }) {
  const [email, setEmail] = useState("")
  const [state, setState] = useState("idle")
  const submit = async (event) => {
    event.preventDefault()
    setState("sending")
    try {
      await subscribeApi.subscribe({ email, exam: "other", source: "study-abroad" })
      setState("done")
    } catch {
      setState("error")
    }
  }
  const t = (en, bn) => (english ? en : bn)
  return (
    <section className="bg-abroad-blue text-white" aria-label={t("Scholarship alerts", "স্কলারশিপ অ্যালার্ট")}>
      <div className="mx-auto grid max-w-6xl items-center gap-6 px-4 py-12 md:grid-cols-2">
        <div>
          <p className="text-2xl font-extrabold tracking-tight">{t("Hear when scholarships open", "স্কলারশিপ খুললে ইমেইলে জানুন")}</p>
          <p className="mt-2 text-sky-100">{t("We email you about new scholarships and visa rule changes. Unsubscribe at any time.", "নতুন স্কলারশিপ ও ভিসার নিয়ম বদলালে ইমেইল পাবেন। যেকোনো সময় বন্ধ করা যায়।")}</p>
        </div>
        {state === "done" ? (
          <p className="rounded-[5px] bg-white/15 p-4 font-semibold" role="status">{t("You are on the list. Thank you!", "আপনার ইমেইল যোগ হয়েছে। ধন্যবাদ!")}</p>
        ) : (
          <form onSubmit={submit}>
            <div className="flex flex-col gap-3 sm:flex-row sm:gap-2">
              <label className="sr-only" htmlFor="abroad-email">{t("Your email address", "আপনার ইমেইল")}</label>
              <input id="abroad-email" type="email" required value={email} onChange={(event) => setEmail(event.target.value)} placeholder="you@example.com" className="h-12 w-full min-w-0 shrink-0 rounded-[5px] bg-white text-base sm:w-auto sm:flex-1 px-4 text-abroad-ink outline-none placeholder:text-slate-500 focus:ring-4 focus:ring-abroad-teal" />
              <button disabled={state === "sending"} className="h-12 shrink-0 rounded-[5px] bg-abroad-gold px-6 font-bold text-abroad-ink hover:brightness-105 disabled:opacity-60">{state === "sending" ? t("Sending", "পাঠানো হচ্ছে") : t("Email me", "জানাবেন")}</button>
            </div>
            {state === "error" && <p className="mt-2 text-sm" role="alert">{t("That did not go through. Check the address and try again.", "পাঠানো যায়নি। ঠিকানাটি দেখে আবার চেষ্টা করুন।")}</p>}
          </form>
        )}
      </div>
    </section>
  )
}
