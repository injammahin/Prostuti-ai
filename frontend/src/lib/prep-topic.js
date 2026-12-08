// Which exam a page is about, read from its title, tags or exam name, to ask guests to "get prepared for" it.
// Every topic is [pattern, English name, Bangla name]; the first match wins, so put narrow topics first.
const TOPICS = [
  [/\bnsi\b|এনএসআই|জাতীয় নিরাপত্তা গোয়েন্দা/i, "the NSI exam", "এনএসআই পরীক্ষা"],
  [/\bntrca\b|শিক্ষক নিবন্ধন|এনটিআরসিএ/i, "the NTRCA exam", "শিক্ষক নিবন্ধন পরীক্ষা"],
  [/primary|প্রাথমিক/i, "the primary teacher exam", "প্রাথমিক শিক্ষক নিয়োগ পরীক্ষা"],
  [/bangladesh bank|বাংলাদেশ ব্যাংক|\bbank|ব্যাংক/i, "bank job exams", "ব্যাংক নিয়োগ পরীক্ষা"],
  [/police|পুলিশ/i, "the police exam", "পুলিশ নিয়োগ পরীক্ষা"],
  [/\barmy\b|sainik|সেনা|সৈনিক/i, "the army exam", "সেনাবাহিনী নিয়োগ পরীক্ষা"],
  [/\bbcs\b|বিসিএস|\bbpsc\b|পিএসসি/i, "the BCS exam", "বিসিএস পরীক্ষা"],
  [/medical|মেডিকেল/i, "the medical admission test", "মেডিকেল ভর্তি পরীক্ষা"],
  [/\bhsc\b|এইচএসসি|admission|ভর্তি|\bdu\b|ঢাবি|গুচ্ছ|\bgst\b|university|বিশ্ববিদ্যালয়|ইউনিট/i, "the university admission test", "বিশ্ববিদ্যালয় ভর্তি পরীক্ষা"],
  [/current affairs|সাম্প্রতিক/i, "current affairs", "সাম্প্রতিক বিষয়াবলি"],
]

/** @returns {[string, string]} the exam in English and Bangla */
export function prepTopic(...texts) {
  const text = texts.filter(Boolean).join(" ")
  const found = TOPICS.find(([pattern]) => pattern.test(text))
  return found ? [found[1], found[2]] : ["your govt job exam", "সরকারি চাকরির পরীক্ষা"]
}
