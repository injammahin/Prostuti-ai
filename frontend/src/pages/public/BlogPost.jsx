import { useEffect, useRef } from "react"
import { Link, Navigate, useParams } from "react-router"
import AdSlot from "@/components/AdSlot"
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome"
import { faArrowLeft, faClock, faFilePdf, faFileArrowDown, faBookOpen, faRotateRight, faNewspaper } from "@fortawesome/free-solid-svg-icons"
import { Button } from "@/components/ui/button"
import { Crumbs, EmptyState } from "@/components/shared"
import { useApi } from "@/lib/use-api"
import { blogApi } from "@/lib/api"
import { movedPost } from "@/lib/bcs"
import { useApp } from "@/lib/app-context"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"
import { ABOUT } from "@/content/legal"
import ShareButtons from "@/components/ShareButtons"
import { PostCard } from "@/components/BlogCards"
import PrepSignIn from "@/components/PrepSignIn"
import BlogNextSteps from "@/components/BlogNextSteps"
import LiveExamPromo from "@/components/LiveExamPromo"
import { trackPro } from "@/lib/pro-track"
import { useLiveRegister } from "@/components/LiveExamRegisterButton"
import { useSpotlight } from "@/lib/live-spotlight"

function fileSize(bytes) {
  if (!bytes) return ""
  return bytes > 1024 * 1024 ? `${(bytes / 1024 / 1024).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`
}

/** Solutions of BCS papers moved to /bcs; their old addresses lead there. */
export default function BlogPost() {
  const { slug } = useParams()
  const moved = movedPost(slug)
  return moved ? <Navigate to={moved} replace /> : <Article slug={slug} />
}

function Article({ slug }) {
  const { L, num, fmtDate } = useApp()

  // "Register" links in the article open the registration form here instead of leaving the post.
  const reg = useLiveRegister()
  const spot = useSpotlight()
  const liveRef = useRef({ reg, spot })
  useEffect(() => {
    liveRef.current = { reg, spot }
  })
  useEffect(() => {
    const onClick = (event) => {
      const link = event.target.closest?.(".article a[href^='/live-exam']")
      const { reg: register, spot: spotlight } = liveRef.current
      if (!link || !spotlight?.next || spotlight.live_now || !/রেজিস্টার|register/i.test(link.textContent || "")) return
      event.preventDefault()
      register.open(spotlight.next)
    }
    document.addEventListener("click", onClick)
    return () => document.removeEventListener("click", onClick)
  }, [])

  // Clicks on the Pro box links inside the article, for the admin's Pro activity log.
  useEffect(() => {
    const onClick = (event) => {
      const link = event.target.closest?.(".article .pro-box a, .article a[href^='/app/pro']")
      if (link) trackPro("blog_pro_click", { place: slug, to: link.getAttribute("href") })
    }
    document.addEventListener("click", onClick, true)
    return () => document.removeEventListener("click", onClick, true)
  }, [slug])
  const { data, error, loading, reload } = useApi(() => blogApi.show(slug), [slug], { key: `blog-${slug}` })
  const post = data?.data
  const related = data?.related ?? []

  const postUrl = typeof window !== "undefined" ? `${window.location.origin}/blog/${post?.slug}` : `https://bd3schools.com/blog/${post?.slug}`
  const breadcrumbSchema = post ? {
    "@type": "BreadcrumbList",
    "itemListElement": [
      { "@type": "ListItem", "position": 1, "name": "Home", "item": "https://bd3schools.com" },
      { "@type": "ListItem", "position": 2, "name": "Blog", "item": "https://bd3schools.com/blog" },
      { "@type": "ListItem", "position": 3, "name": post.title, "item": postUrl }
    ]
  } : null

  const writer = post ? ABOUT.team.find((member) => member.name === post.author) : null
  const reviewer = ABOUT.team.find((member) => member.slug === "mahin-nur")

  const articleSchema = post ? {
    "@type": "Article",
    "@id": `${postUrl}#article`,
    "headline": post.title,
    "description": post.meta_description,
    "image": post.cover_image ? (post.cover_image.startsWith("http") ? post.cover_image : `https://bd3schools.com${post.cover_image}`) : "https://bd3schools.com/icon-512.png",
    "datePublished": post.published_at,
    "dateModified": post.updated_at || post.published_at,
    "author": writer
      ? { "@type": "Person", "name": writer.name, "jobTitle": writer.role[0], "url": `https://bd3schools.com/about#team-${writer.slug}`, "worksFor": { "@id": "https://bd3schools.com/#organization" } }
      : { "@id": "https://bd3schools.com/#organization" },
    "publisher": { "@id": "https://bd3schools.com/#organization" },
    "inLanguage": post.lang === "bn" ? "bn-BD" : "en",
    "mainEntityOfPage": postUrl,
  } : null

  const jsonLd = post ? {
    "@context": "https://schema.org",
    "@graph": [
      articleSchema,
      breadcrumbSchema,
    ]
  } : null

  useSeo(
    post
      ? {
          title: post.meta_title,
          description: post.meta_description,
          image: post.cover_image,
          type: "article",
          keywords: [...(post.tags || []), "14 bcs question with solution", "bcs question solution", "bcs preliminary question bank", "bpsc"].join(", "),
          author: post.author,
          jsonLd: jsonLd,
        }
      : {}
  )

  if (loading) {
    return (
      <div className="mx-auto max-w-3xl space-y-4 px-4 py-10">
        <div className="h-5 w-32 animate-pulse rounded bg-muted" />
        <div className="h-10 w-full animate-pulse rounded bg-muted" />
        <div className="aspect-[1.91/1] w-full animate-pulse rounded-2xl bg-muted" />
        {Array.from({ length: 5 }, (_, i) => (
          <div key={i} className="h-4 w-full animate-pulse rounded bg-muted/70" />
        ))}
      </div>
    )
  }

  if (error || !post) {
    const missing = error && /not found|404/i.test(error)
    return (
      <div className="mx-auto max-w-3xl px-4 py-16">
        <EmptyState
          icon={<FontAwesomeIcon icon={faNewspaper} />}
          title={missing ? L("This article isn't available", "এই লেখাটি পাওয়া যাচ্ছে না") : L("Couldn't load the article", "লেখাটি লোড করা যায়নি")}
          text={missing ? L("It may have been moved or unpublished.", "লেখাটি সরানো বা বন্ধ করা হয়ে থাকতে পারে।") : error}
          action={
            <div className="flex gap-2">
              {!missing && (
                <Button variant="outline" className="rounded-full" onClick={reload}>
                  <FontAwesomeIcon icon={faRotateRight} /> {L("Try again", "আবার চেষ্টা করুন")}
                </Button>
              )}
              <Button asChild className="rounded-full">
                <Link to="/blog">{L("All articles", "সব লেখা")}</Link>
              </Button>
            </div>
          }
        />
      </div>
    )
  }

  const isBn = post.lang === "bn"
  // Guests are asked to sign in just before the article's second section, or after it when it is short.
  const at = [...post.body.matchAll(/<h2[\s>]/gi)][1]?.index ?? post.body.length
  const before = post.body.slice(0, at)
  // Only between top-level blocks: a heading inside a box can't be split from it.
  const nested = (before.match(/<(div|section|article|aside|details|blockquote)[\s>]/gi) || []).length !== (before.match(/<\/(div|section|article|aside|details|blockquote)>/gi) || []).length
  const parts = nested ? [post.body, ""] : [before, post.body.slice(at)]
  // The opening paragraph, when the article starts with one; the "next steps" box follows it.
  const intro = parts[0].match(/^\s*<p[\s>][\s\S]*?<\/p>/i)?.[0] ?? ""

  return (
    <div className="mx-auto max-w-6xl px-4 py-6 md:py-10">
      <article className="mx-auto max-w-3xl" lang={isBn ? "bn" : "en"}>
        <Crumbs items={[[L("Blog", "ব্লগ"), "/blog"], [post.title]]} />
        <Link to="/blog" className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground hover:text-foreground">
          <FontAwesomeIcon icon={faArrowLeft} className="text-xs" /> {L("All articles", "সব লেখা")}
        </Link>

        <header className="mt-5">
          <span className="rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold text-primary">{post.category_label}</span>
          <h1 className={cn("mt-3 text-[1.75rem] leading-tight font-bold tracking-tight text-balance md:text-[2.4rem]", isBn && "bn leading-snug")}>{post.title}</h1>
          <p className={cn("mt-3 text-base text-muted-foreground md:text-lg", isBn && "bn")}>{post.excerpt}</p>
          <div className="mt-5 flex flex-wrap items-center justify-between gap-3 border-y py-3">
            <div className="flex items-center gap-3">
              <span className="grid size-9 place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground">{post.author.slice(0, 1)}</span>
              <div className="text-sm">
                <p>
                  <Link to={writer ? `/about#team-${writer.slug}` : "/about"} rel="author" className="font-semibold hover:underline">{post.author}</Link>
                  {writer && <span className="text-muted-foreground"> · {L(...writer.role)}</span>}
                </p>
                {reviewer && reviewer.name !== post.author && (
                  <p className="text-xs text-muted-foreground">
                    {L("Reviewed by", "যাচাই করেছেন")}{" "}
                    <Link to={`/about#team-${reviewer.slug}`} className="font-semibold hover:underline">{reviewer.name}</Link>
                  </p>
                )}
                <p className="text-xs text-muted-foreground">
                  {fmtDate(post.published_at, { day: "numeric", month: "long", year: "numeric" })} ·{" "}
                  {post.updated_at && new Date(post.updated_at).toDateString() !== new Date(post.published_at).toDateString() && new Date(post.updated_at) > new Date(post.published_at) && (
                    <>
                      {L("Updated", "হালনাগাদ")} {fmtDate(post.updated_at, { day: "numeric", month: "long", year: "numeric" })} ·{" "}
                    </>
                  )}
                  <FontAwesomeIcon icon={faClock} className="mx-0.5" />{" "}
                  {L(`${post.reading_minutes} min read`, `${num(post.reading_minutes)} মিনিটে পড়া`)}
                </p>
              </div>
            </div>
            <ShareButtons title={post.title} path={`/blog/${post.slug}`} />
          </div>
        </header>

        {post.cover_image && <img src={post.cover_image} alt={post.title} className="mt-6 aspect-[1200/670] w-full rounded-2xl object-cover" />}

        {intro && <div className={cn("article mt-8", isBn && "bn")} dangerouslySetInnerHTML={{ __html: intro }} />}
        <BlogNextSteps post={post} className={intro ? "my-6" : "mt-8 mb-6"} />
        {data?.popular && <LiveExamPromo source="blog" variant="compact" className="mb-6" />}
        <div className={cn("article", !intro && "mt-2", isBn && "bn")} dangerouslySetInnerHTML={{ __html: parts[0].slice(intro.length) }} />
        <AdSlot />
        <PrepSignIn topic={[post.title, ...(post.tags || [])].join(" ")} className="no-print my-8" />
        {parts[1] && <div className={cn("article", isBn && "bn")} dangerouslySetInnerHTML={{ __html: parts[1] }} />}

        {parts[1] && <AdSlot />}
        {post.attachments?.length > 0 && (
          <section className="mt-10">
            <h2 className="text-lg font-bold">{L("Downloads", "ডাউনলোড")}</h2>
            <div className="mt-3 grid gap-2.5 sm:grid-cols-2">
              {post.attachments.map((f) => (
                <a
                  key={f.url}
                  href={f.url}
                  target="_blank"
                  rel="noopener"
                  download
                  className="card lift group flex items-center gap-3 p-3.5"
                >
                  <span className="grid size-11 shrink-0 place-items-center rounded-xl bg-destructive/10 text-lg text-destructive">
                    <FontAwesomeIcon icon={f.type === "PDF" ? faFilePdf : faFileArrowDown} />
                  </span>
                  <span className="min-w-0 flex-1">
                    <span className={cn("block truncate text-sm font-semibold group-hover:text-primary", isBn && "bn")}>{f.title}</span>
                    <span className="text-xs text-muted-foreground">
                      {f.type}
                      {f.size ? ` · ${fileSize(f.size)}` : ""}
                    </span>
                  </span>
                  <FontAwesomeIcon icon={faFileArrowDown} className="text-muted-foreground group-hover:text-primary" />
                </a>
              ))}
            </div>
          </section>
        )}

        {post.tags?.length > 0 && (
          <div className="mt-8 flex flex-wrap gap-2">
            {post.tags.map((t) => (
              <span key={t} className="rounded-full bg-muted px-3 py-1 text-xs font-medium text-muted-foreground">
                #{t}
              </span>
            ))}
          </div>
        )}

        <BlogNextSteps post={post} end className="mt-10" />
        <LiveExamPromo source="blog" className="mt-8" />

        {/* Turn readers into practising students */}
        <div className="hero mt-10 flex flex-col gap-4 rounded-2xl p-6 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p className="text-lg font-bold">{L("Put it into practice", "এখনই অনুশীলন করুন")}</p>
            <p className="mt-0.5 text-sm text-white/80">
              {L("Solve previous BCS papers with answers and explanations — free.", "বিগত বিসিএসের প্রশ্ন উত্তর ও ব্যাখ্যাসহ সমাধান করুন—সম্পূর্ণ ফ্রি।")}
            </p>
          </div>
          <Button asChild className="h-11 shrink-0 rounded-full bg-white px-6 font-semibold text-primary hover:bg-white/90">
            <Link to="/bcs">
              <FontAwesomeIcon icon={faBookOpen} /> {L("Previous BCS questions", "বিগত বিসিএস প্রশ্ন")}
            </Link>
          </Button>
        </div>

        <div className="mt-8 flex items-center justify-between gap-3 border-t pt-5">
          <ShareButtons title={post.title} path={`/blog/${post.slug}`} />
        </div>
      </article>

      {related.length > 0 && (
        <section className="mt-14">
          <h2 className="text-xl font-bold">{L("Keep reading", "আরও পড়ুন")}</h2>
          <div className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {related.map((p) => (
              <PostCard key={p.slug} post={p} L={L} />
            ))}
          </div>
        </section>
      )}
      {reg.dialog}
    </div>
  )
}
