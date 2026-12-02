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
      ["Physics", "পদার্থবিজ্ঞান"],
      ["Chemistry", "রসায়ন"],
      ["Higher Mathematics", "উচ্চতর গণিত"],
      ["Biology", "জীববিজ্ঞান"],
      ["English", "ইংরেজি"],
      ["Bangla", "বাংলা"],
    ],
  },
  {
    id: "humanities",
    name: ["Humanities", "মানবিক"],
    hint: ["Arts, social science & law units", "কলা, সামাজিক বিজ্ঞান ও আইন ইউনিট"],
    gstUnit: ["B unit", "বি ইউনিট"],
    subjects: [
      ["Bangla", "বাংলা"],
      ["English", "ইংরেজি"],
      ["General knowledge: Bangladesh", "সাধারণ জ্ঞান: বাংলাদেশ"],
      ["General knowledge: International", "সাধারণ জ্ঞান: আন্তর্জাতিক"],
    ],
  },
  {
    id: "business",
    name: ["Business Studies", "ব্যবসায় শিক্ষা"],
    hint: ["Business studies units", "ব্যবসায় শিক্ষা ইউনিট"],
    gstUnit: ["C unit", "সি ইউনিট"],
    subjects: [
      ["Accounting", "হিসাববিজ্ঞান"],
      ["Business Organisation & Management", "ব্যবসায় সংগঠন ও ব্যবস্থাপনা"],
      ["Finance, Banking & Insurance", "ফিন্যান্স, ব্যাংকিং ও বিমা"],
      ["English", "ইংরেজি"],
      ["Bangla", "বাংলা"],
    ],
  },
]

/** Admission tests a student can aim for, with the official site to check dates and circulars. */
export const admissionTargets = [
  { id: "du", name: ["University of Dhaka", "ঢাকা বিশ্ববিদ্যালয়"], short: ["DU", "ঢাবি"], url: "https://admission.eis.du.ac.bd" },
  { id: "gst", name: ["GST cluster universities", "গুচ্ছভুক্ত (জিএসটি) বিশ্ববিদ্যালয়"], short: ["GST", "গুচ্ছ"], url: "https://gstadmission.ac.bd" },
  { id: "ru", name: ["University of Rajshahi", "রাজশাহী বিশ্ববিদ্যালয়"], short: ["RU", "রাবি"], url: "https://admission.ru.ac.bd" },
  { id: "cu", name: ["University of Chittagong", "চট্টগ্রাম বিশ্ববিদ্যালয়"], short: ["CU", "চবি"], url: "https://cu.ac.bd" },
  { id: "ju", name: ["Jahangirnagar University", "জাহাঙ্গীরনগর বিশ্ববিদ্যালয়"], short: ["JU", "জাবি"], url: "https://juniv.edu" },
  { id: "ku", name: ["Khulna University", "খুলনা বিশ্ববিদ্যালয়"], short: ["KU", "খুবি"], url: "https://ku.ac.bd" },
  { id: "engineering", name: ["BUET & engineering universities", "বুয়েট ও প্রকৌশল বিশ্ববিদ্যালয়"], short: ["Engineering", "প্রকৌশল"], url: "https://www.buet.ac.bd", groups: ["science"] },
  { id: "medical", name: ["Medical & dental (MBBS/BDS)", "মেডিকেল ও ডেন্টাল (এমবিবিএস/বিডিএস)"], short: ["Medical", "মেডিকেল"], url: "https://dghs.gov.bd", groups: ["science"] },
  { id: "agriculture", name: ["Agricultural universities", "কৃষি বিশ্ববিদ্যালয়সমূহ"], short: ["Agriculture", "কৃষি"], url: null, groups: ["science"] },
]

export const groupById = (id) => hscGroups.find((g) => g.id === id)
export const targetById = (id) => admissionTargets.find((t) => t.id === id)

/** Targets open to a group (engineering, medical and agriculture need the science group). */
export const targetsForGroup = (group) => admissionTargets.filter((t) => !t.groups || t.groups.includes(group))

/** Targets suggested when a student picks their group. */
export const suggestedTargets = (group) => (group === "science" ? ["du", "gst", "engineering"] : ["du", "gst", "ru"])
