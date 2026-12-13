import { useEffect, useRef, useState } from "react"
import { Link } from "react-router"
import { Button } from "@/components/ui/button"
import { Crumbs } from "@/components/shared"
import { useSeo } from "@/lib/seo"
import { cn } from "@/lib/utils"
import { PHOTO_RESIZER as T } from "@/content/tools"

const PRESETS = {
  photo: { label: "ছবি (Photo)", w: 300, h: 300, kb: 100 },
  signature: { label: "স্বাক্ষর (Signature)", w: 300, h: 80, kb: 60 },
  custom: { label: "নিজের মাপ (Custom)", w: 300, h: 300, kb: 100 },
}

/** Draws the chosen part of the image at the target size and lowers JPG quality until the file fits. */
async function render(img, { w, h, kb }, zoom, x, y) {
  const canvas = document.createElement("canvas")
  canvas.width = w
  canvas.height = h
  const ctx = canvas.getContext("2d")
  ctx.fillStyle = "#fff"
  ctx.fillRect(0, 0, w, h)
  const scale = Math.max(w / img.width, h / img.height) * zoom
  const dw = img.width * scale
  const dh = img.height * scale
  ctx.drawImage(img, (w - dw) * x, (h - dh) * y, dw, dh)
  let blob = null
  for (let q = 0.92; q >= 0.3; q -= 0.07) {
    blob = await new Promise((r) => canvas.toBlob(r, "image/jpeg", q))
    if (blob.size <= kb * 1024) break
  }
  return blob
}

export default function PhotoResizer() {
  useSeo({ title: T.title, description: T.description })
  const [kind, setKind] = useState("photo")
  const [size, setSize] = useState(PRESETS.photo)
  const [img, setImg] = useState(null)
  const [zoom, setZoom] = useState(1)
  const [x, setX] = useState(0.5)
  const [y, setY] = useState(0.5)
  const [result, setResult] = useState(null)
  const [error, setError] = useState("")
  const url = useRef(null)

  const choose = (k) => {
    setKind(k)
    setSize(PRESETS[k])
  }

  const onFile = (e) => {
    const file = e.target.files?.[0]
    if (!file) return
    setError("")
    const image = new Image()
    image.onload = () => setImg(image)
    image.onerror = () => setError("ছবিটি খোলা যায়নি। JPG বা PNG ছবি দিন (আইফোনের HEIC হলে স্ক্রিনশট নিয়ে দিন)।")
    image.src = URL.createObjectURL(file)
  }

  useEffect(() => {
    if (!img || !size.w || !size.h) return
    let active = true
    render(img, size, zoom, x, y).then((blob) => {
      if (!active || !blob) return
      if (url.current) URL.revokeObjectURL(url.current)
      url.current = URL.createObjectURL(blob)
      setResult({ url: url.current, kb: Math.ceil(blob.size / 1024) })
    })
    return () => {
      active = false
    }
  }, [img, size, zoom, x, y])

  const num = (key) => (e) => setSize({ ...size, [key]: Math.max(1, Math.min(4000, Number(e.target.value) || 0)) })

  return (
    <div className="mx-auto max-w-4xl px-4 py-6 md:py-10">
      <Crumbs items={[["Photo & signature resizer"]]} />
      <h1 className="text-[1.5rem] leading-tight font-extrabold md:text-[2rem]">
        {T.h1} <span className="block text-lg font-semibold text-muted-foreground">{T.h1En}</span>
      </h1>
      <p className="mt-3 leading-relaxed">{T.intro}</p>

      <section className="card mt-6 p-4 sm:p-6" aria-label="Resizer">
        <div className="flex flex-wrap gap-2">
          {Object.entries(PRESETS).map(([k, p]) => (
            <Button key={k} type="button" variant={kind === k ? "default" : "outline"} onClick={() => choose(k)}>
              {p.label}
            </Button>
          ))}
        </div>
        <div className="mt-4 flex flex-wrap items-end gap-3 text-sm">
          {[["w", "প্রস্থ (px)"], ["h", "উচ্চতা (px)"], ["kb", "সর্বোচ্চ KB"]].map(([key, label]) => (
            <label key={key} className="grid gap-1">
              {label}
              <input type="number" value={size[key]} onChange={num(key)} disabled={kind !== "custom"} className="w-28 rounded-lg border bg-background px-3 py-2 disabled:opacity-70" />
            </label>
          ))}
          <label className="grid gap-1">
            ফাইল বাছুন
            <input type="file" accept="image/*" onChange={onFile} className="text-sm" />
          </label>
        </div>
        {error && <p className="mt-3 text-sm text-destructive">{error}</p>}
        {img && (
          <div className="mt-5 grid gap-5 sm:grid-cols-[1fr_auto]">
            <div className="grid gap-3 text-sm">
              {[["জুম", zoom, setZoom, 1, 4], ["ডানে-বামে", x, setX, 0, 1], ["উপরে-নিচে", y, setY, 0, 1]].map(([label, value, set, min, max]) => (
                <label key={label} className="grid gap-1">
                  {label}
                  <input type="range" min={min} max={max} step="0.01" value={value} onChange={(e) => set(Number(e.target.value))} />
                </label>
              ))}
            </div>
            {result && (
              <div className="text-center">
                <img src={result.url} alt="রিসাইজ করা ছবির প্রিভিউ" width={size.w} height={size.h} className="mx-auto max-w-[300px] rounded border" style={{ aspectRatio: `${size.w} / ${size.h}`, height: "auto" }} />
                <p className={cn("mt-2 text-sm", result.kb > size.kb ? "text-destructive" : "text-muted-foreground")}>
                  {size.w}×{size.h} px · {result.kb} KB
                </p>
                <Button asChild className="mt-2">
                  <a href={result.url} download={`${kind}-${size.w}x${size.h}.jpg`}>ডাউনলোড (JPG)</a>
                </Button>
              </div>
            )}
          </div>
        )}
      </section>

      <ToolArticle tool={T} />
      <p className="mt-8 text-sm">
        আরও দেখুন: <Link to="/age-calculator" className="font-semibold text-primary">বয়স ক্যালকুলেটর</Link> ·{" "}
        <Link to="/notices" className="font-semibold text-primary">চলমান সরকারি চাকরির বিজ্ঞপ্তি</Link>
      </p>
    </div>
  )
}

/** The guide under a tool: the same sections and FAQ the server sends in the first HTML. */
export function ToolArticle({ tool }) {
  return (
    <div className="bn mt-8 space-y-8 leading-relaxed" lang="bn">
      {tool.sections.map((s) => (
        <section key={s.heading}>
          <h2 className="text-xl font-bold">{s.heading}</h2>
          {s.paragraphs?.map((p) => <p key={p} className="mt-2">{p}</p>)}
          {s.list && <ul className="mt-2 list-disc space-y-1.5 pl-5">{s.list.map((i) => <li key={i}>{i}</li>)}</ul>}
          {s.steps && <ol className="mt-2 list-decimal space-y-1.5 pl-5">{s.steps.map((i) => <li key={i}>{i}</li>)}</ol>}
          {s.note && <p className="mt-3 rounded-xl bg-muted px-4 py-3 text-sm">{s.note}</p>}
        </section>
      ))}
      <section>
        <h2 className="text-xl font-bold">সাধারণ জিজ্ঞাসা (FAQ)</h2>
        <dl className="mt-2 space-y-3">
          {tool.faq.map(([q, a]) => (
            <div key={q}>
              <dt className="font-semibold">{q}</dt>
              <dd className="mt-1 text-muted-foreground">{a}</dd>
            </div>
          ))}
        </dl>
      </section>
    </div>
  )
}
