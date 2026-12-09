import { Link, useNavigate } from "react-router"
import { useApp } from "@/lib/app-context"

/** The most visited sections, so a wrong link still leads somewhere useful. Same list as the server's seo/not-found view. */
const POPULAR = [
  ["/notices", "📢", "Job circulars", "চাকরির বিজ্ঞপ্তি"],
  ["/bcs", "📘", "BCS question bank", "বিসিএস প্রশ্ন ব্যাংক"],
  ["/admission", "🎓", "University admission", "বিশ্ববিদ্যালয় ভর্তি"],
  ["/current-affairs", "📰", "Current affairs", "সাম্প্রতিক সাধারণ জ্ঞান"],
  ["/model-tests", "📝", "Model tests", "মডেল টেস্ট"],
  ["/holidays-2027", "🏖️", "Holidays 2027", "সরকারি ছুটি ২০২৭"],
  ["/ajker-tarikh", "📅", "Today's date", "আজকের তারিখ"],
  ["/districts", "🗺️", "64 districts", "৬৪ জেলার তথ্য"],
]

export default function NotFound() {
  const { L } = useApp()
  const navigate = useNavigate()

  return (
    <div className="mx-auto max-w-5xl px-4 py-8 md:py-12">
      <section className="hero relative overflow-hidden rounded-3xl px-6 py-12 text-center md:py-16">
        <p className="text-[5.5rem] leading-none font-extrabold tracking-tight opacity-90 md:text-[8rem]" aria-hidden="true">404</p>
        <h1 className="mt-3 text-2xl font-extrabold md:text-3xl">{L("This page doesn't exist", "পাতাটি খুঁজে পাওয়া যায়নি")}</h1>
        <p className="mx-auto mt-2 max-w-md text-white/85">
          {L("The link may be wrong, or the page has moved. Try one of these instead.", "লিংকটি ভুল হতে পারে, অথবা পাতাটি সরানো হয়েছে। নিচের কোনো একটি দেখুন।")}
        </p>
        <div className="mt-7 flex flex-wrap justify-center gap-3">
          <Link to="/" className="rounded-full bg-white px-5 py-2.5 font-bold text-foreground shadow-sm transition hover:shadow-md">
            {L("Go to home", "হোমে যান")}
          </Link>
          <button type="button" onClick={() => navigate(-1)} className="rounded-full bg-white/15 px-5 py-2.5 font-semibold transition hover:bg-white/25">
            ← {L("Go back", "আগের পাতায়")}
          </button>
        </div>
      </section>

      <h2 className="mt-10 text-lg font-extrabold md:text-xl">{L("Popular on bd3schools", "জনপ্রিয় পাতা")}</h2>
      <ul className="mt-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        {POPULAR.map(([to, icon, en, bn]) => (
          <li key={to}>
            <Link to={to} className="card group flex h-full items-center gap-3 p-4 transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md">
              <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-xl" aria-hidden="true">{icon}</span>
              <span className="min-w-0 font-semibold group-hover:text-primary">{L(en, bn)}</span>
            </Link>
          </li>
        ))}
      </ul>
      <p className="mt-8 text-center text-sm text-muted-foreground">
        {L("Think a link on our site is broken?", "আমাদের সাইটের কোনো লিংক ভাঙা মনে হলে")}{" "}
        <Link to="/contact" className="font-semibold text-primary">{L("Let us know", "আমাদের জানান")}</Link>
      </p>
    </div>
  )
}
