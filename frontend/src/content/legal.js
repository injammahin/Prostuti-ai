// About, privacy and terms. Also used by the server for the first HTML (see vite.config.js), so keep this file free of imports.

export const UPDATED = "2026-12-07"

// Each section: [English heading, Bangla heading, [[English, Bangla], …]]
const privacy = [
  ["What we collect", "আমরা যা সংগ্রহ করি", [
    ["Account: your name, email address and, if you add it, your mobile number. If you sign in with Google, we also receive your Google account ID and profile picture. Passwords are stored only in encrypted (hashed) form.", "অ্যাকাউন্ট: আপনার নাম, ইমেইল এবং দিলে মোবাইল নম্বর। গুগল দিয়ে সাইন ইন করলে গুগল অ্যাকাউন্ট আইডি ও প্রোফাইল ছবি। পাসওয়ার্ড শুধু এনক্রিপ্ট (হ্যাশ) করা অবস্থায় থাকে।"],
    ["Study records: the questions you answer, your test results, mistakes and the exam you are preparing for.", "পড়াশোনার তথ্য: আপনার উত্তর, পরীক্ষার ফল, ভুল এবং কোন পরীক্ষার প্রস্তুতি নিচ্ছেন।"],
    ["Visits: the pages opened, where you came from, your device type and browser, and a random ID kept in your browser so we can count visitors.", "ভিজিট: কোন পাতা দেখলেন, কোথা থেকে এলেন, ডিভাইস ও ব্রাউজারের ধরন এবং দর্শক গোনার জন্য ব্রাউজারে রাখা একটি এলোমেলো আইডি।"],
    ["Activity log: actions such as signing in or starting a practice, with your IP address, to keep the service safe.", "কার্যকলাপের লগ: সাইন ইন বা অনুশীলন শুরুর মতো কাজ ও আইপি ঠিকানা, সেবা নিরাপদ রাখার জন্য।"],
    ["Reports: what you write when you report a mistake in a question or notice.", "রিপোর্ট: প্রশ্ন বা নোটিশের ভুল জানাতে আপনি যা লেখেন।"],
  ]],
  ["How we use it", "যেভাবে ব্যবহার করি", [
    ["To run your account, show your progress, suggest what to practise, fix mistakes and improve the site. We do not sell your information and do not show advertising based on it.", "আপনার অ্যাকাউন্ট চালাতে, অগ্রগতি দেখাতে, কী অনুশীলন করবেন জানাতে, ভুল সংশোধন ও সাইট উন্নত করতে। আমরা আপনার তথ্য বিক্রি করি না এবং এর ভিত্তিতে বিজ্ঞাপন দেখাই না।"],
  ]],
  ["Services that help us", "যেসব সেবা ব্যবহার করি", [
    ["Email provider: sends sign-up and password codes to your email address.", "ইমেইল সেবা: সাইন আপ ও পাসওয়ার্ডের কোড পাঠায়।"],
    ["Google: sign-in (only if you choose it) and the fonts on the site.", "গুগল: সাইন ইন (আপনি চাইলে) এবং সাইটের ফন্ট।"],
    ["AI provider: when you use “Ask AI”, the question and your message are sent to an AI service to write the answer. Please don't type personal details there.", "এআই সেবা: “এআই-কে জিজ্ঞেস করুন” ব্যবহার করলে প্রশ্ন ও আপনার লেখা উত্তর তৈরির জন্য একটি এআই সেবায় পাঠানো হয়। সেখানে ব্যক্তিগত তথ্য লিখবেন না।"],
  ]],
  ["Your browser", "আপনার ব্রাউজার", [
    ["We keep your sign-in, language, bookmarks and study routine in your browser's storage. Clearing site data removes them.", "আপনার সাইন ইন, ভাষা, বুকমার্ক ও পড়ার রুটিন ব্রাউজারে রাখা হয়। সাইট ডেটা মুছলে সেগুলো মুছে যায়।"],
  ]],
  ["Deleting your account", "অ্যাকাউন্ট মুছে ফেলা", [
    ["You can delete your account any time in Settings. Your profile, answers, results, mistakes and activity log are removed permanently. Visit counts and mistake reports stay, without any link to you. Copies in backups disappear as the backups are replaced.", "সেটিংস থেকে যেকোনো সময় অ্যাকাউন্ট মুছতে পারবেন। প্রোফাইল, উত্তর, ফল, ভুল ও কার্যকলাপের লগ স্থায়ীভাবে মুছে যায়। ভিজিটের সংখ্যা ও ভুলের রিপোর্ট থাকে, তবে আপনার সঙ্গে কোনো সংযোগ ছাড়া। ব্যাকআপের কপি ব্যাকআপ বদলানোর সঙ্গে মুছে যায়।"],
    ["You can also view and correct your name and mobile number in Settings.", "সেটিংসে আপনার নাম ও মোবাইল নম্বর দেখতে ও ঠিক করতে পারবেন।"],
  ]],
  ["Changes", "পরিবর্তন", [
    ["If this policy changes, we will update this page and its date.", "এই নীতি বদলালে এই পাতা ও তারিখ হালনাগাদ করা হবে।"],
  ]],
]

const terms = [
  ["About bd3schools", "bd3schools সম্পর্কে", [
    ["bd3schools is an independent exam preparation website. It is not affiliated with BPSC, NTRCA, DPE, Bangladesh Bank or any ministry.", "bd3schools একটি স্বাধীন পরীক্ষা প্রস্তুতির ওয়েবসাইট। বিপিএসসি, এনটিআরসিএ, ডিপিই, বাংলাদেশ ব্যাংক বা কোনো মন্ত্রণালয়ের সঙ্গে যুক্ত নয়।"],
  ]],
  ["Dates, notices and answers", "তারিখ, নোটিশ ও উত্তর", [
    ["We check notices and answers with care, but mistakes can happen and dates can change. Always confirm on the official website, and apply only through the official portal.", "আমরা যত্ন নিয়ে নোটিশ ও উত্তর যাচাই করি, তবু ভুল হতে পারে এবং তারিখ বদলাতে পারে। সবসময় অফিসিয়াল ওয়েবসাইটে মিলিয়ে নিন এবং শুধু অফিসিয়াল পোর্টালে আবেদন করুন।"],
    ["AI answers and score estimates are study help, not official results. Please report any mistake you find.", "এআই উত্তর ও সম্ভাব্য স্কোর পড়ার সহায়তা, অফিসিয়াল ফল নয়। ভুল পেলে জানান।"],
    ["Sets of previous BCS questions may include questions from other BCS papers; those are marked with their BCS and year.", "বিগত বিসিএসের সেটে অন্য বিসিএসের প্রশ্ন থাকতে পারে; সেগুলোতে বিসিএস ও সাল উল্লেখ থাকে।"],
  ]],
  ["Your account", "আপনার অ্যাকাউন্ট", [
    ["Give correct information, keep your password private and use one account per person. You are responsible for what is done with your account.", "সঠিক তথ্য দিন, পাসওয়ার্ড গোপন রাখুন এবং একজন একটি অ্যাকাউন্ট ব্যবহার করুন। আপনার অ্যাকাউন্টের কার্যক্রমের দায় আপনার।"],
  ]],
  ["Fair use", "সঠিক ব্যবহার", [
    ["Use the site for your own study. Do not copy the question bank in bulk, sell its content, attack or overload the site, or try to enter other people's accounts. We may close accounts that do.", "নিজের পড়াশোনার জন্য ব্যবহার করুন। একসঙ্গে প্রশ্নব্যাংক কপি, বিক্রি, সাইটে আক্রমণ বা চাপ সৃষ্টি কিংবা অন্যের অ্যাকাউন্টে ঢোকার চেষ্টা করবেন না। করলে অ্যাকাউন্ট বন্ধ হতে পারে।"],
  ]],
  ["The service", "সেবা", [
    ["bd3schools is free now and provided as it is. Features may change or stop, and we cannot promise it will always be available or that you will pass an exam.", "bd3schools এখন ফ্রি এবং যেমন আছে তেমনভাবে দেওয়া হয়। সুবিধা বদলাতে বা বন্ধ হতে পারে; সবসময় চালু থাকবে বা আপনি পরীক্ষায় পাস করবেন এমন নিশ্চয়তা নেই।"],
  ]],
  ["Changes", "পরিবর্তন", [
    ["If these terms change, we will update this page and its date. Using the site after that means you accept the new terms.", "শর্ত বদলালে এই পাতা ও তারিখ হালনাগাদ হবে। এরপর সাইট ব্যবহার করলে নতুন শর্ত মেনে নেওয়া হয়েছে ধরা হবে।"],
  ]],
]

const about = [
  ["What is bd3schools?", "bd3schools কী?", [
    ["bd3schools (bd3schools.com) is a free online exam preparation website in Bangladesh. It helps students prepare for the BCS, NTRCA teacher registration, Primary Assistant Teacher, combined bank and Bangladesh Bank exams, and now for public university admission tests too.", "bd3schools (bd3schools.com) বাংলাদেশের একটি ফ্রি অনলাইন পরীক্ষা প্রস্তুতির ওয়েবসাইট। বিসিএস, এনটিআরসিএ শিক্ষক নিবন্ধন, প্রাথমিক সহকারী শিক্ষক, সমন্বিত ব্যাংক ও বাংলাদেশ ব্যাংক পরীক্ষার পাশাপাশি এখন পাবলিক বিশ্ববিদ্যালয়ের ভর্তি পরীক্ষার প্রস্তুতিতেও সাহায্য করে।"],
    ["It is a website, not a school or a school district, and has no connection with schools in other countries.", "এটি একটি ওয়েবসাইট, কোনো স্কুল বা স্কুল ডিস্ট্রিক্ট নয়; অন্য কোনো দেশের স্কুলের সঙ্গে এর সম্পর্ক নেই।"],
  ]],
  ["What you will find here", "এখানে যা পাবেন", [
    ["Previous BCS questions from the 10th to the 50th BCS with answers and explanations.", "১০ম থেকে ৫০তম বিসিএসের প্রশ্ন, উত্তর ও ব্যাখ্যাসহ।"],
    ["Model tests with a real timer and negative marking, and a daily quiz.", "আসল সময় ও নেগেটিভ মার্কিংসহ মডেল টেস্ট এবং প্রতিদিনের কুইজ।"],
    ["Job notices and exam dates with links to the official source.", "অফিসিয়াল সূত্রের লিংকসহ চাকরির নোটিশ ও পরীক্ষার তারিখ।"],
    ["Everything in Bangla and English.", "সবকিছু বাংলা ও ইংরেজিতে।"],
  ]],
  ["How we verify answers", "আমরা যেভাবে উত্তর যাচাই করি", [
    ["Official answer keys: where the authority publishes a key for an exam, its answer is the one we mark.", "অফিসিয়াল উত্তর: কর্তৃপক্ষ কোনো পরীক্ষার উত্তরপত্র প্রকাশ করলে আমরা সেই উত্তরই চিহ্নিত করি।"],
    ["Cross-checked sources: BPSC does not publish a key with explanations for most papers, so answers are compared with textbooks, the constitution, government publications and standard reference books.", "একাধিক সূত্র: বেশির ভাগ প্রশ্নপত্রের ব্যাখ্যাসহ উত্তর বিপিএসসি প্রকাশ করে না, তাই উত্তর পাঠ্যবই, সংবিধান, সরকারি প্রকাশনা ও প্রামাণ্য গ্রন্থের সঙ্গে মিলিয়ে দেখা হয়।"],
    ["Answers belong to their time: a membership number or an office holder is marked as it was when the exam was held, and the explanation gives today's figure where it has changed.", "সময় অনুযায়ী উত্তর: সদস্যসংখ্যা বা পদাধিকারীর মতো তথ্য পরীক্ষার সময়ের হিসাবে চিহ্নিত থাকে; বদলে গেলে ব্যাখ্যায় বর্তমান তথ্য দেওয়া হয়।"],
    ["Corrections: every question has a \"Report a wrong answer\" link. We check each report and correct the page itself; its \"Last updated\" date changes. With thousands of questions some mistakes remain, so please tell us.", "সংশোধন: প্রতিটি প্রশ্নের নিচে ভুল জানানোর লিংক আছে। আমরা প্রতিটি অভিযোগ যাচাই করে সেই পাতাতেই ঠিক করি এবং হালনাগাদের তারিখ বদলায়। হাজার হাজার প্রশ্নের মধ্যে কিছু ভুল থাকতে পারে, পেলে জানান।"],
    ["Notices are written from the official circular and link to it.", "নোটিশ অফিসিয়াল বিজ্ঞপ্তি থেকে লেখা হয় এবং তার লিংক দেওয়া থাকে।"],
  ]],
  ["Independent", "স্বাধীন প্ল্যাটফর্ম", [
    ["bd3schools is not affiliated with BPSC, NTRCA, DPE, Bangladesh Bank or any ministry.", "bd3schools বিপিএসসি, এনটিআরসিএ, ডিপিই, বাংলাদেশ ব্যাংক বা কোনো মন্ত্রণালয়ের সঙ্গে যুক্ত নয়।"],
  ]],
]

// The About page's own layout: each text is [English, Bangla].
export const ABOUT = {
  tagline: ["Free exam preparation for government jobs and university admission in Bangladesh", "বাংলাদেশের সরকারি চাকরি ও বিশ্ববিদ্যালয় ভর্তি পরীক্ষার ফ্রি প্রস্তুতি"],
  intro: [
    "bd3schools (bd3schools.com) is a free online preparation platform for Bangladeshi students and job seekers. Practise real previous questions with answers and explanations, take timed model tests, read verified job notices and stay up to date with weekly current affairs, in Bangla and English.",
    "bd3schools (bd3schools.com) বাংলাদেশের শিক্ষার্থী ও চাকরিপ্রার্থীদের জন্য একটি ফ্রি অনলাইন প্রস্তুতি প্ল্যাটফর্ম। ব্যাখ্যাসহ বিগত বছরের আসল প্রশ্ন অনুশীলন, সময় ধরে মডেল টেস্ট, যাচাই করা চাকরির নোটিশ এবং সাপ্তাহিক সাম্প্রতিক বিষয়াবলি, বাংলা ও ইংরেজিতে।",
  ],
  launch: {
    title: ["New: free university admission preparation", "নতুন: বিশ্ববিদ্যালয় ভর্তি প্রস্তুতি, সম্পূর্ণ ফ্রি"],
    text: [
      "bd3schools is no longer only for job exams. HSC students can now prepare for public university admission tests for free: previous questions of each university by unit and session, laid out like the real question paper, with practice tests, subject-wise study and admission notices.",
      "bd3schools এখন শুধু চাকরির পরীক্ষার জন্য নয়। এইচএসসি শিক্ষার্থীরাও এখন সম্পূর্ণ ফ্রিতে পাবলিক বিশ্ববিদ্যালয়ের ভর্তি পরীক্ষার প্রস্তুতি নিতে পারবেন: প্রতিটি বিশ্ববিদ্যালয়ের ইউনিট ও সেশন অনুযায়ী আসল প্রশ্নপত্রের মতো সাজানো বিগত প্রশ্ন, অনুশীলন টেস্ট, বিষয়ভিত্তিক পড়া ও ভর্তি বিজ্ঞপ্তি।",
    ],
    points: [
      ["Science, Arts and Commerce", "বিজ্ঞান, মানবিক ও ব্যবসায় শিক্ষা"],
      ["Questions by university, unit and session", "বিশ্ববিদ্যালয়, ইউনিট ও সেশন অনুযায়ী প্রশ্ন"],
      ["Countdown to your admission tests", "ভর্তি পরীক্ষার কাউন্টডাউন"],
    ],
    link: ["/admission", ["Start admission preparation", "ভর্তি প্রস্তুতি শুরু করুন"]],
  },
  founder: {
    name: "Mahin Nur",
    role: ["Founder & Developer, bd3schools", "প্রতিষ্ঠাতা ও ডেভেলপার, bd3schools"],
    photo: "/team/mahin-nur.jpg",
    linkedin: "https://www.linkedin.com/in/in-jam-ifta-khar-nur-89063820a/",
    bio: [
      "Mahin Nur built bd3schools to give every student in Bangladesh, in a village or a city, the same quality of exam preparation for free. He designs and develops the platform himself and oversees how questions, answers and notices are checked before they go live.",
      "মাহিন নূর bd3schools তৈরি করেছেন, যাতে গ্রাম বা শহর, বাংলাদেশের প্রতিটি শিক্ষার্থী বিনামূল্যে একই মানের পরীক্ষা প্রস্তুতি পায়। তিনি নিজেই প্ল্যাটফর্মটি ডিজাইন ও ডেভেলপ করেন এবং প্রশ্ন, উত্তর ও নোটিশ প্রকাশের আগে যাচাইয়ের কাজ তত্ত্বাবধান করেন।",
    ],
  },
  highlights: [
    [["100% free", "১০০% ফ্রি"], ["No fee to practise, ever", "অনুশীলনে কোনো ফি নেই"]],
    [["10th–50th BCS", "১০ম–৫০তম বিসিএস"], ["Previous questions solved", "বিগত প্রশ্নের সমাধান"]],
    [["Every Sunday", "প্রতি রবিবার"], ["New current affairs", "নতুন সাম্প্রতিক বিষয়াবলি"]],
    [["বাংলা + English", "বাংলা + English"], ["Use it in either language", "যেকোনো ভাষায় ব্যবহার"]],
  ],
  offers: [
    ["book", ["Previous questions", "বিগত প্রশ্ন"], ["BCS, bank, NTRCA, primary teacher and NSI papers with the correct answer and a short explanation.", "বিসিএস, ব্যাংক, এনটিআরসিএ, প্রাথমিক শিক্ষক ও এনএসআই প্রশ্ন, সঠিক উত্তর ও সংক্ষিপ্ত ব্যাখ্যাসহ।"], "/bcs"],
    ["timer", ["Model tests & live exams", "মডেল টেস্ট ও লাইভ পরীক্ষা"], ["Full tests with a real timer and negative marking, and weekly live exams with a merit list.", "আসল সময় ও নেগেটিভ মার্কিংসহ পূর্ণ পরীক্ষা এবং মেধাতালিকাসহ সাপ্তাহিক লাইভ পরীক্ষা।"], "/model-tests"],
    ["bell", ["Job notices", "চাকরির নোটিশ"], ["Government job circulars with posts, last date, fee and the link to the official circular.", "পদ, শেষ তারিখ, ফি ও অফিসিয়াল বিজ্ঞপ্তির লিংকসহ সরকারি চাকরির বিজ্ঞপ্তি।"], "/notices"],
    ["globe", ["Weekly current affairs", "সাপ্তাহিক সাম্প্রতিক বিষয়াবলি"], ["National and international events as questions and answers, with the source, every Sunday.", "জাতীয় ও আন্তর্জাতিক ঘটনা প্রশ্নোত্তর আকারে, সূত্রসহ, প্রতি রবিবার।"], "/current-affairs"],
    ["cap", ["University admission", "বিশ্ববিদ্যালয় ভর্তি"], ["Previous admission questions of public universities by unit and session, with practice.", "পাবলিক বিশ্ববিদ্যালয়ের ইউনিট ও সেশন অনুযায়ী বিগত ভর্তি প্রশ্ন ও অনুশীলন।"], "/admission"],
    ["bolt", ["Daily quiz", "প্রতিদিনের কুইজ"], ["Ten new questions every day, no sign-up needed.", "প্রতিদিন ১০টি নতুন প্রশ্ন, সাইন আপ ছাড়াই।"], "/daily"],
  ],
  promises: [
    [["We never ask for money to apply for a job", "চাকরির আবেদনের জন্য আমরা কখনো টাকা চাই না"], ["bd3schools does not take applications or fees for any job. Apply only on the official portal named in the circular (for example Teletalk).", "bd3schools কোনো চাকরির আবেদন বা ফি নেয় না। শুধু বিজ্ঞপ্তিতে উল্লেখিত অফিসিয়াল পোর্টালে (যেমন টেলিটক) আবেদন করুন।"]],
    [["Every notice links to its official source", "প্রতিটি নোটিশে অফিসিয়াল সূত্রের লিংক"], ["Notices are written from the official circular, and the circular itself is linked so you can check it.", "নোটিশ অফিসিয়াল বিজ্ঞপ্তি থেকে লেখা হয়, এবং মিলিয়ে দেখার জন্য মূল বিজ্ঞপ্তির লিংক দেওয়া থাকে।"]],
    [["Your data is not sold", "আপনার তথ্য বিক্রি হয় না"], ["We use your account only to save your progress. You can delete your account any time from Settings.", "আপনার অ্যাকাউন্ট শুধু অগ্রগতি সংরক্ষণে ব্যবহার হয়। সেটিংস থেকে যেকোনো সময় অ্যাকাউন্ট মুছতে পারবেন।"]],
    [["Independent", "স্বাধীন প্ল্যাটফর্ম"], ["bd3schools is not part of BPSC, NTRCA, DPE, Bangladesh Bank, any university or any ministry.", "bd3schools বিপিএসসি, এনটিআরসিএ, ডিপিই, বাংলাদেশ ব্যাংক, কোনো বিশ্ববিদ্যালয় বা মন্ত্রণালয়ের অংশ নয়।"]],
  ],
  faq: [
    [["Is bd3schools free?", "bd3schools কি ফ্রি?"], ["Yes. Practice, model tests, notices, the daily quiz and current affairs are free.", "হ্যাঁ। অনুশীলন, মডেল টেস্ট, নোটিশ, প্রতিদিনের কুইজ ও সাম্প্রতিক বিষয়াবলি সবই ফ্রি।"]],
    [["Is bd3schools safe and legitimate?", "bd3schools কি নিরাপদ ও বিশ্বস্ত?"], ["Yes. bd3schools is a study website: it does not sell jobs, take application fees or ask for payment details. Notices link to the official circular, and you can reach us by email or on Facebook.", "হ্যাঁ। bd3schools একটি পড়াশোনার ওয়েবসাইট: এটি চাকরি বিক্রি করে না, আবেদন ফি নেয় না এবং পেমেন্টের তথ্য চায় না। নোটিশে অফিসিয়াল বিজ্ঞপ্তির লিংক থাকে, এবং ইমেইল বা ফেসবুকে আমাদের সঙ্গে যোগাযোগ করা যায়।"]],
    [["Does bd3schools help with university admission?", "bd3schools কি বিশ্ববিদ্যালয় ভর্তির প্রস্তুতিতে সাহায্য করে?"], ["Yes. Besides job exams, bd3schools now has a free university admission section with previous admission questions by university, unit and session, practice tests and admission notices.", "হ্যাঁ। চাকরির পরীক্ষার পাশাপাশি bd3schools-এ এখন ফ্রি বিশ্ববিদ্যালয় ভর্তি প্রস্তুতি আছে: বিশ্ববিদ্যালয়, ইউনিট ও সেশন অনুযায়ী বিগত ভর্তি প্রশ্ন, অনুশীলন টেস্ট ও ভর্তি বিজ্ঞপ্তি।"]],
    [["Is bd3schools a government website?", "bd3schools কি সরকারি ওয়েবসাইট?"], ["No. It is an independent preparation website. Always confirm dates on the official website before applying.", "না। এটি একটি স্বাধীন প্রস্তুতির ওয়েবসাইট। আবেদনের আগে সবসময় অফিসিয়াল ওয়েবসাইটে তারিখ মিলিয়ে নিন।"]],
    [["Is bd3schools connected with any school?", "bd3schools কি কোনো স্কুলের সঙ্গে যুক্ত?"], ["No. bd3schools is a Bangladeshi website for exam preparation. It is not a school or school district and has no connection with schools in other countries.", "না। bd3schools বাংলাদেশের একটি পরীক্ষা প্রস্তুতির ওয়েবসাইট। এটি কোনো স্কুল বা স্কুল ডিস্ট্রিক্ট নয়, এবং অন্য কোনো দেশের স্কুলের সঙ্গে এর সম্পর্ক নেই।"]],
    [["I found a wrong answer. What should I do?", "ভুল উত্তর পেলে কী করব?"], ["Press \"Report a wrong answer\" under the question, or write to us. We check every report and correct the page.", "প্রশ্নের নিচে \"ভুল জানান\" চাপুন, অথবা আমাদের লিখুন। প্রতিটি রিপোর্ট যাচাই করে পাতাটি ঠিক করা হয়।"]],
  ],
}

export const PAGES = {
  about: { sections: about, title: ["About bd3schools", "bd3schools সম্পর্কে"], seo: "About Us & How We Verify Answers | আমাদের সম্পর্কে | bd3schools", description: "bd3schools is a free exam preparation website in Bangladesh for BCS, bank, NTRCA and primary jobs, and now university admission. Who we are and how we verify answers." },
  privacy: { sections: privacy, title: ["Privacy policy", "গোপনীয়তা নীতি"], seo: "Privacy Policy | গোপনীয়তা নীতি | bd3schools", description: "What bd3schools collects about you, why, and how to see or delete it. bd3schools-এর গোপনীয়তা নীতি।" },
  terms: { sections: terms, title: ["Terms of use", "ব্যবহারের শর্তাবলি"], seo: "Terms of Use | ব্যবহারের শর্তাবলি | bd3schools", description: "The terms for using bd3schools, the free exam preparation website. bd3schools ব্যবহারের শর্তাবলি।" },
}
