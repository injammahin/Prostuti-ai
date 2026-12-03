// The admission portal (/uni) for students preparing for public university admission tests, next to the job portal
// (/app). Keys here match User::HSC_GROUPS and User::ADMISSION_TARGETS on the server.

/** Where a signed-in student belongs: the admission portal or the job portal. */
export const portalPath = (user) => (user?.track === "university" ? "/uni" : "/app")

/** HSC groups: they decide which admission units a student sits and which subjects matter. */
export const hscGroups = [
  {
    id: "science",
    name: ["Science", "বিজ্ঞান"],
    hint: ["Science units, engineering, medical & agriculture", "বিজ্ঞান ইউনিট, ইঞ্জিনিয়ারিং, মেডিকেল ও কৃষি"],
    gstUnit: ["A unit", "এ ইউনিট"],
    subjects: [
      ["Physics", "পদার্থবিজ্ঞান", "physics"],
      ["Chemistry", "রসায়ন", "chemistry"],
      ["Higher Mathematics", "উচ্চতর গণিত", "mathematics"],
      ["Biology", "জীববিজ্ঞান", "biology"],
      ["English", "ইংরেজি", "english"],
      ["Bangla", "বাংলা", "bangla"],
    ],
  },
  {
    id: "humanities",
    name: ["Humanities", "মানবিক"],
    hint: ["Arts, social science & law units", "কলা, সামাজিক বিজ্ঞান ও আইন ইউনিট"],
    gstUnit: ["B unit", "বি ইউনিট"],
    subjects: [
      ["Bangla", "বাংলা", "bangla"],
      ["English", "ইংরেজি", "english"],
      ["General Knowledge", "সাধারণ জ্ঞান", "general-knowledge"],
      ["Economics", "অর্থনীতি", "economics"],
      ["ICT", "তথ্য ও যোগাযোগ প্রযুক্তি", "ict"],
    ],
  },
  {
    id: "business",
    name: ["Business Studies", "ব্যবসায় শিক্ষা"],
    hint: ["Business studies units", "ব্যবসায় শিক্ষা ইউনিট"],
    gstUnit: ["C unit", "সি ইউনিট"],
    subjects: [
      ["Accounting", "হিসাববিজ্ঞান", "accounting"],
      ["Business Organisation & Management", "ব্যবসায় সংগঠন ও ব্যবস্থাপনা", "management"],
      ["Finance, Banking & Insurance", "ফিন্যান্স, ব্যাংকিং ও বিমা", "finance"],
      ["Marketing", "উৎপাদন ব্যবস্থাপনা ও বিপণন", "marketing"],
      ["English", "ইংরেজি", "english"],
      ["Bangla", "বাংলা", "bangla"],
    ],
  },
]

export const groupById = (id) => hscGroups.find((g) => g.id === id)

/** Universities suggested when a student picks their group (codes of the admission list on the server). */
export const suggestedTargets = (group) => (group === "science" ? ["du", "gst", "buet"] : ["du", "gst", "ru"])

/** Whether any unit of a university or cluster is usually sat by this group (advice only; never blocks a choice). */
export const fitsGroup = (institution, group) => !group || (institution.units ?? []).some((u) => (u.usual_groups ?? []).includes(group))

/** The display name of a university or cluster, short when asked. */
export const institutionName = (institution, L, short = false) =>
  short ? L(institution.short_en || institution.name_en, institution.short_bn || institution.name_bn) : L(institution.name_en, institution.name_bn)

/** The next unit test that has not happened yet, or null. */
export function nextTest(institution) {
  const today = new Date().toISOString().slice(0, 10)
  return (institution.units ?? []).filter((u) => u.exam_date && u.exam_date >= today).sort((a, b) => a.exam_date.localeCompare(b.exam_date))[0] ?? null
}

/** How sure a date is, as the admission list marks it. */
export const DATE_STATUS = {
  confirmed: ["Confirmed by 2+ news reports", "২+ সংবাদমাধ্যমে নিশ্চিত"],
  reported: ["Reported by one source", "একটি সূত্রে প্রকাশিত"],
  previous_session: ["From last session", "গত সেশনের তথ্য"],
  verify: ["Not confirmed yet", "এখনো নিশ্চিত নয়"],
}
