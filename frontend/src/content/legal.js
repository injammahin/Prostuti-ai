// About, privacy and terms. Also used by the server for the first HTML (see vite.config.js), so keep this file free of imports.

export const UPDATED = "2026-12-13"

// Each section: [English heading, Bangla heading, [[English, Bangla], …]]
const privacy = [
  ["What we collect", "আমরা যা সংগ্রহ করি", [
    ["Account: your name, email address and, if you add it, your mobile number. If you sign in with Google, we also receive your Google account ID and profile picture. Passwords are stored only in encrypted (hashed) form.", "অ্যাকাউন্ট: আপনার নাম, ইমেইল এবং দিলে মোবাইল নম্বর। গুগল দিয়ে সাইন ইন করলে গুগল অ্যাকাউন্ট আইডি ও প্রোফাইল ছবি। পাসওয়ার্ড শুধু এনক্রিপ্ট (হ্যাশ) করা অবস্থায় থাকে।"],
    ["Study records: the questions you answer, your test results, mistakes and the exam you are preparing for.", "পড়াশোনার তথ্য: আপনার উত্তর, পরীক্ষার ফল, ভুল এবং কোন পরীক্ষার প্রস্তুতি নিচ্ছেন।"],
    ["Visits: the pages opened, where you came from, your device type and browser, and a random ID kept in your browser so we can count visitors. What you type in the site's search boxes is saved too, so we can add what people look for.", "ভিজিট: কোন পাতা দেখলেন, কোথা থেকে এলেন, ডিভাইস ও ব্রাউজারের ধরন এবং দর্শক গোনার জন্য ব্রাউজারে রাখা একটি এলোমেলো আইডি। সাইটের সার্চ বক্সে যা খোঁজেন তাও সংরক্ষণ করা হয়, যাতে মানুষ যা খোঁজে তা আমরা যোগ করতে পারি।"],
    ["Reviews and feedback: the rating, message and (only if you give it) email you send us, with the page and device type, so we can fix problems and reply to you.", "রিভিউ ও মতামত: আপনি যে রেটিং, মন্তব্য ও (দিলে তবেই) ইমেইল পাঠান, সঙ্গে কোন পাতা ও ডিভাইসের ধরন — যাতে আমরা সমস্যা ঠিক করতে ও আপনাকে উত্তর দিতে পারি।"],
    ["Email updates: if you sign up for updates without an account, your email address, the exam you chose and the page you signed up on. We use it only to send you notices and important updates; every email has a one-click unsubscribe link.", "ইমেইল আপডেট: অ্যাকাউন্ট ছাড়া আপডেটের জন্য সাইন আপ করলে আপনার ইমেইল ঠিকানা, বেছে নেওয়া পরীক্ষা এবং কোন পাতা থেকে সাইন আপ করেছেন। এটি শুধু বিজ্ঞপ্তি ও গুরুত্বপূর্ণ আপডেট পাঠাতে ব্যবহার হয়; প্রতিটি ইমেইলে এক ক্লিকে আনসাবস্ক্রাইবের লিংক থাকে।"],
    ["Activity log: actions such as signing in or starting a practice, with your IP address, to keep the service safe.", "কার্যকলাপের লগ: সাইন ইন বা অনুশীলন শুরুর মতো কাজ ও আইপি ঠিকানা, সেবা নিরাপদ রাখার জন্য।"],
    ["Reports: what you write when you report a mistake in a question or notice.", "রিপোর্ট: প্রশ্ন বা নোটিশের ভুল জানাতে আপনি যা লেখেন।"],
  ]],
  ["How we use it", "যেভাবে ব্যবহার করি", [
    ["To run your account, show your progress, suggest what to practise, fix mistakes in questions and notices, keep the site secure and improve it.", "আপনার অ্যাকাউন্ট চালাতে, অগ্রগতি দেখাতে, কী অনুশীলন করবেন জানাতে, প্রশ্ন ও নোটিশের ভুল ঠিক করতে, সাইট নিরাপদ রাখতে ও উন্নত করতে।"],
    ["We do not sell your personal information, and we do not share your answers, scores or account details with advertisers.", "আমরা আপনার ব্যক্তিগত তথ্য বিক্রি করি না এবং আপনার উত্তর, স্কোর বা অ্যাকাউন্টের তথ্য বিজ্ঞাপনদাতাদের দিই না।"],
  ]],
  ["Services that help us", "যেসব সেবা ব্যবহার করি", [
    ["Email provider: sends sign-up and password codes to your email address.", "ইমেইল সেবা: সাইন আপ ও পাসওয়ার্ডের কোড পাঠায়।"],
    ["Google: sign-in (only if you choose it) and the fonts on the site.", "গুগল: সাইন ইন (আপনি চাইলে) এবং সাইটের ফন্ট।"],
    ["AI provider: when you use “Ask AI”, the question and your message are sent to an AI service to write the answer. Please don't type personal details there.", "এআই সেবা: “এআই-কে জিজ্ঞেস করুন” ব্যবহার করলে প্রশ্ন ও আপনার লেখা উত্তর তৈরির জন্য একটি এআই সেবায় পাঠানো হয়। সেখানে ব্যক্তিগত তথ্য লিখবেন না।"],
    ["Google AdSense: shows the ads on the site (see “Advertising”).", "গুগল অ্যাডসেন্স: সাইটে বিজ্ঞাপন দেখায় (“বিজ্ঞাপন” অংশ দেখুন)।"],
    ["Cloudflare: protects the site from bots and attacks and makes it load faster. It may process your IP address and set security cookies for this.", "ক্লাউডফ্লেয়ার: বট ও আক্রমণ থেকে সাইট রক্ষা করে এবং দ্রুত লোড করে। এজন্য আপনার আইপি ঠিকানা ব্যবহার ও নিরাপত্তা কুকি রাখতে পারে।"],
  ]],
  ["Push notifications", "পুশ নোটিফিকেশন", [
    ["If you turn on notifications, your browser gives us a subscription address and keys so we can send alerts about the topics you chose (new notices, results, daily quiz, live exams). We store it with your topics and, if you are signed in, your account. We send at most 3 automatic alerts a day.", "নোটিফিকেশন চালু করলে আপনার ব্রাউজার আমাদের একটি সাবস্ক্রিপশন ঠিকানা ও কি দেয়, যাতে আপনার বেছে নেওয়া বিষয়ে (নতুন বিজ্ঞপ্তি, ফলাফল, প্রতিদিনের কুইজ, লাইভ পরীক্ষা) সতর্কবার্তা পাঠাতে পারি। এটি আপনার বেছে নেওয়া বিষয় এবং সাইন ইন করা থাকলে আপনার অ্যাকাউন্টের সঙ্গে রাখা হয়। দিনে সর্বোচ্চ ৩টি স্বয়ংক্রিয় সতর্কবার্তা পাঠানো হয়।"],
    ["Turn them off any time from “🔔 Notifications” at the bottom of any page or in your browser's site settings; we then delete the subscription.", "যেকোনো পাতার নিচের “🔔 নোটিফিকেশন” থেকে বা ব্রাউজারের সাইট সেটিংস থেকে যেকোনো সময় বন্ধ করতে পারবেন; তখন সাবস্ক্রিপশনটি মুছে ফেলা হয়।"],
  ]],
  ["Cookies and browser storage", "কুকি ও ব্রাউজার স্টোরেজ", [
    ["Essential: keeping you signed in and remembering your language, bookmarks and study routine.", "প্রয়োজনীয়: সাইন ইন রাখা এবং ভাষা, বুকমার্ক ও পড়ার রুটিন মনে রাখা।"],
    ["Visitor counting: a random ID used to count unique visitors. It does not contain your name or email.", "দর্শক গণনা: আলাদা দর্শক গোনার একটি এলোমেলো আইডি। এতে আপনার নাম বা ইমেইল থাকে না।"],
    ["Security: detecting bots and protecting the site.", "নিরাপত্তা: বট শনাক্ত করা ও সাইট রক্ষা।"],
    ["Advertising: cookies set by Google and its partners to show and measure ads.", "বিজ্ঞাপন: বিজ্ঞাপন দেখাতে ও পরিমাপ করতে গুগল ও তার অংশীদারদের কুকি।"],
    ["You can clear or block cookies in your browser settings. Clearing site data signs you out and removes saved bookmarks and preferences on that device.", "ব্রাউজারের সেটিংস থেকে কুকি মুছতে বা বন্ধ করতে পারবেন। সাইট ডেটা মুছলে সাইন আউট হয়ে যাবেন এবং ওই ডিভাইসে সংরক্ষিত বুকমার্ক ও পছন্দ মুছে যাবে।"],
  ]],
  ["Advertising", "বিজ্ঞাপন", [
    ["Most of bd3schools is free; an optional paid Pro plan adds extra 52nd BCS material. To keep the free part free, we show ads served by Google AdSense.", "bd3schools-এর বেশির ভাগ অংশ ফ্রি; ঐচ্ছিক Pro প্ল্যানে ৫২তম বিসিএসের বাড়তি কনটেন্ট পাওয়া যায়। ফ্রি অংশ ফ্রি রাখতে আমরা Google AdSense-এর বিজ্ঞাপন দেখাই।"],
    ["Third-party vendors, including Google, use cookies to serve ads based on your prior visits to this website and other websites.", "গুগলসহ তৃতীয় পক্ষের বিক্রেতারা এই ও অন্যান্য ওয়েবসাইটে আপনার আগের ভিজিটের ভিত্তিতে বিজ্ঞাপন দেখাতে কুকি ব্যবহার করে।"],
    ["Google's use of advertising cookies enables it and its partners to serve ads to you based on your visit to this site and/or other sites on the internet.", "বিজ্ঞাপন কুকির মাধ্যমে গুগল ও তার অংশীদাররা এই সাইট এবং/অথবা ইন্টারনেটের অন্যান্য সাইটে আপনার ভিজিটের ভিত্তিতে বিজ্ঞাপন দেখাতে পারে।"],
    ["You can opt out of personalised advertising at Google Ads Settings: https://adssettings.google.com", "ব্যক্তিগতকৃত বিজ্ঞাপন বন্ধ করতে Google Ads Settings দেখুন: https://adssettings.google.com"],
    ["You can also opt out of some third-party vendors' use of cookies for personalised advertising at https://www.aboutads.info/choices", "কিছু তৃতীয় পক্ষের ব্যক্তিগতকৃত বিজ্ঞাপনের কুকি বন্ধ করতে পারবেন: https://www.aboutads.info/choices"],
    ["How Google uses information from sites that use its services: https://policies.google.com/technologies/partner-sites", "গুগলের সেবা ব্যবহারকারী সাইটের তথ্য গুগল যেভাবে ব্যবহার করে: https://policies.google.com/technologies/partner-sites"],
    ["We never show ads inside live exams or practice sessions, and we do not promote coaching centres.", "লাইভ পরীক্ষা বা অনুশীলনের ভেতরে আমরা কখনো বিজ্ঞাপন দেখাই না এবং কোচিং সেন্টারের প্রচার করি না।"],
  ]],
  ["Deleting your account", "অ্যাকাউন্ট মুছে ফেলা", [
    ["You can delete your account any time in Settings. Your profile, answers, results, mistakes and activity log are removed permanently. Visit counts and mistake reports stay, without any link to you. Copies in backups disappear as the backups are replaced.", "সেটিংস থেকে যেকোনো সময় অ্যাকাউন্ট মুছতে পারবেন। প্রোফাইল, উত্তর, ফল, ভুল ও কার্যকলাপের লগ স্থায়ীভাবে মুছে যায়। ভিজিটের সংখ্যা ও ভুলের রিপোর্ট থাকে, তবে আপনার সঙ্গে কোনো সংযোগ ছাড়া। ব্যাকআপের কপি ব্যাকআপ বদলানোর সঙ্গে মুছে যায়।"],
    ["You can also view and correct your name and mobile number in Settings.", "সেটিংসে আপনার নাম ও মোবাইল নম্বর দেখতে ও ঠিক করতে পারবেন।"],
  ]],
  ["Data security", "তথ্যের নিরাপত্তা", [
    ["We use HTTPS encryption, hashed passwords and access controls to protect your data. No system is completely secure, but we work to keep your information safe.", "আপনার তথ্য রক্ষায় আমরা HTTPS এনক্রিপশন, হ্যাশ করা পাসওয়ার্ড ও প্রবেশ নিয়ন্ত্রণ ব্যবহার করি। কোনো ব্যবস্থাই সম্পূর্ণ নিরাপদ নয়, তবে আমরা আপনার তথ্য সুরক্ষিত রাখতে কাজ করি।"],
  ]],
  ["Children", "শিশু", [
    ["bd3schools is meant for students preparing for job and university admission exams. We do not knowingly collect personal information from children under 13. If you believe a child has given us personal information, contact us and we will delete it.", "bd3schools চাকরি ও বিশ্ববিদ্যালয় ভর্তি পরীক্ষার প্রস্তুতির জন্য। আমরা জেনেশুনে ১৩ বছরের কম বয়সী শিশুর ব্যক্তিগত তথ্য সংগ্রহ করি না। কোনো শিশু তথ্য দিয়েছে মনে হলে আমাদের জানান, আমরা তা মুছে দেব।"],
  ]],
  ["Independence", "স্বাধীন প্ল্যাটফর্ম", [
    ["bd3schools is an independent website. It is not affiliated with BPSC, NTRCA, DPE, Bangladesh Bank or any government ministry.", "bd3schools একটি স্বাধীন ওয়েবসাইট। বিপিএসসি, এনটিআরসিএ, ডিপিই, বাংলাদেশ ব্যাংক বা কোনো সরকারি মন্ত্রণালয়ের সঙ্গে যুক্ত নয়।"],
  ]],
  ["Changes", "পরিবর্তন", [
    ["We may update this policy from time to time. Changes will be posted on this page with a new “Last updated” date.", "আমরা সময়ে সময়ে এই নীতি হালনাগাদ করতে পারি। পরিবর্তন এই পাতায় নতুন তারিখসহ প্রকাশ করা হবে।"],
  ]],
  ["Contact us", "যোগাযোগ", [
    ["Questions about this policy or your data: email bd3schools@gmail.com or use https://bd3schools.com/contact", "এই নীতি বা আপনার তথ্য নিয়ে প্রশ্ন থাকলে ইমেইল করুন bd3schools@gmail.com অথবা https://bd3schools.com/contact"],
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

// How content is made and checked: the editorial policy page (/editorial-policy).
const editorial = [
  ["Who makes our content", "কারা আমাদের কনটেন্ট তৈরি করেন", [
    ["Articles, notices, current affairs and question explanations are written by the bd3schools team. Every article shows the name of the team member who wrote it, and you can read about each of us on the About page.", "আর্টিকেল, নোটিশ, সাম্প্রতিক বিষয়াবলি ও প্রশ্নের ব্যাখ্যা লেখেন bd3schools টিম। প্রতিটি আর্টিকেলে লেখকের নাম থাকে, এবং আমাদের প্রত্যেকের পরিচয় “আমাদের সম্পর্কে” পাতায় দেখতে পাবেন।"],
    ["Before anything is published, it is reviewed by our admin, who is responsible for what appears on the site.", "প্রকাশের আগে প্রতিটি লেখা আমাদের অ্যাডমিন যাচাই করেন, এবং সাইটে যা প্রকাশিত হয় তার দায়িত্ব তাঁর।"],
  ]],
  ["Where our information comes from", "আমাদের তথ্যের উৎস", [
    ["Job notices are written from the official circular, and the circular or the official website is linked on every notice.", "চাকরির নোটিশ অফিসিয়াল বিজ্ঞপ্তি থেকে লেখা হয়, এবং প্রতিটি নোটিশে মূল বিজ্ঞপ্তি বা অফিসিয়াল ওয়েবসাইটের লিংক থাকে।"],
    ["Current affairs come from official sources and established news outlets, and each item names its source.", "সাম্প্রতিক বিষয়াবলি নেওয়া হয় অফিসিয়াল সূত্র ও প্রতিষ্ঠিত সংবাদমাধ্যম থেকে, এবং প্রতিটি তথ্যের সঙ্গে সূত্রের নাম থাকে।"],
    ["Answers to previous questions are checked against official answer keys where they exist, and against standard textbooks and reference books.", "বিগত প্রশ্নের উত্তর অফিসিয়াল উত্তরমালা (যেখানে আছে) এবং প্রচলিত পাঠ্যবই ও সহায়ক বইয়ের সঙ্গে মিলিয়ে দেখা হয়।"],
    ["When something is not confirmed officially, we say so clearly instead of guessing.", "কোনো তথ্য অফিসিয়ালি নিশ্চিত না হলে আমরা অনুমান না করে তা স্পষ্টভাবে জানাই।"],
  ]],
  ["Tools we use", "আমরা যেসব টুল ব্যবহার করি", [
    ["Like most publishers, we use software tools, including AI tools, to help with research, drafting, translation and checking. These tools only assist: a team member reviews, edits and fact-checks everything before it is published, and the team is responsible for it.", "অন্যান্য প্রকাশকের মতো আমরাও গবেষণা, খসড়া, অনুবাদ ও যাচাইয়ে সহায়তার জন্য এআইসহ বিভিন্ন সফটওয়্যার টুল ব্যবহার করি। এসব টুল শুধু সহায়ক: প্রকাশের আগে টিমের একজন সদস্য প্রতিটি লেখা পড়েন, সম্পাদনা করেন ও তথ্য যাচাই করেন, এবং এর দায়িত্ব আমাদের টিমের।"],
    ["The “Ask AI” helper on the site is clearly labelled. Its answers are generated automatically, so check important facts with the explanation or the official source.", "সাইটের “এআই সহায়ক” স্পষ্টভাবে চিহ্নিত। এর উত্তর স্বয়ংক্রিয়ভাবে তৈরি হয়, তাই গুরুত্বপূর্ণ তথ্য ব্যাখ্যা বা অফিসিয়াল সূত্রের সঙ্গে মিলিয়ে নিন।"],
  ]],
  ["Corrections", "ভুল সংশোধন", [
    ["If you find a mistake, use “Report a wrong answer” under any question or the contact page. We check every report and correct the page itself.", "কোনো ভুল পেলে প্রশ্নের নিচে “ভুল জানান” বা যোগাযোগ পাতা ব্যবহার করুন। প্রতিটি রিপোর্ট যাচাই করে আমরা পাতাটিই ঠিক করে দিই।"],
    ["Important changes to an article are shown with an “Updated” date.", "আর্টিকেলে গুরুত্বপূর্ণ পরিবর্তন হলে “হালনাগাদ” তারিখ দেখানো হয়।"],
  ]],
  ["Independence and advertising", "স্বাধীনতা ও বিজ্ঞাপন", [
    ["bd3schools is independent and is not part of any government body, university or exam authority.", "bd3schools একটি স্বাধীন প্ল্যাটফর্ম; এটি কোনো সরকারি সংস্থা, বিশ্ববিদ্যালয় বা পরীক্ষা কর্তৃপক্ষের অংশ নয়।"],
    ["Ads help keep the site free. Advertisers have no say in what we write, and ads are always marked as ads.", "বিজ্ঞাপন সাইটটিকে ফ্রি রাখতে সাহায্য করে। আমরা কী লিখি তাতে বিজ্ঞাপনদাতাদের কোনো ভূমিকা নেই, এবং বিজ্ঞাপন সবসময় বিজ্ঞাপন হিসেবেই চিহ্নিত থাকে।"],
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
  // The people behind bd3schools, shown on the About page and as authors of articles.
  team: [
    {
      slug: "mahin-nur",
      name: "Mahin Nur",
      photo: "/team/mahin-nur.jpg",
      role: ["Founder & Admin", "প্রতিষ্ঠাতা ও অ্যাডমিন"],
      bio: [
        "Runs bd3schools day to day. Mahin reviews every article, notice and answer before it goes live, reads the mistakes students report and decides what the site covers next.",
        "bd3schools-এর প্রতিদিনের কাজ পরিচালনা করেন। প্রকাশের আগে প্রতিটি আর্টিকেল, নোটিশ ও উত্তর যাচাই করেন, শিক্ষার্থীদের পাঠানো ভুলের রিপোর্ট দেখেন এবং সাইটে নতুন কী যোগ হবে তা ঠিক করেন।",
      ],
    },
    {
      slug: "nowrin",
      name: "Nowrin",
      photo: "/team/nowrin.jpg",
      role: ["Content Writer", "কনটেন্ট রাইটার"],
      bio: [
        "Writes study guides, job circular summaries and the weekly current affairs. Nowrin works from official circulars and trusted news sources and keeps older articles up to date.",
        "প্রস্তুতি গাইড, চাকরির বিজ্ঞপ্তির সারসংক্ষেপ ও সাপ্তাহিক সাম্প্রতিক বিষয়াবলি লেখেন। অফিসিয়াল বিজ্ঞপ্তি ও নির্ভরযোগ্য সংবাদসূত্র থেকে কাজ করেন এবং পুরোনো লেখাগুলো হালনাগাদ রাখেন।",
      ],
    },
    {
      slug: "injam",
      name: "Injam",
      photo: "/team/injam.jpg",
      role: ["Content Writer", "কনটেন্ট রাইটার"],
      bio: [
        "Writes preparation articles and question explanations for BCS, bank, primary and university admission exams, and corrects the answers students report as wrong.",
        "বিসিএস, ব্যাংক, প্রাথমিক ও বিশ্ববিদ্যালয় ভর্তি পরীক্ষার প্রস্তুতিমূলক আর্টিকেল ও প্রশ্নের ব্যাখ্যা লেখেন, এবং শিক্ষার্থীরা যেসব উত্তর ভুল বলে জানান সেগুলো সংশোধন করেন।",
      ],
    },
    {
      slug: "parvez",
      name: "Parvez",
      photo: "/team/parvez.jpg",
      role: ["Graphics Designer", "গ্রাফিক্স ডিজাইনার"],
      bio: [
        "Designs the article covers, infographics and visuals across bd3schools, so notices and lessons are easy to understand at a glance.",
        "bd3schools-এর আর্টিকেল কভার, ইনফোগ্রাফিক ও অন্যান্য ভিজ্যুয়াল ডিজাইন করেন, যাতে নোটিশ ও পড়া এক নজরে সহজে বোঝা যায়।",
      ],
    },
  ],
  highlights: [
    [["Free practice", "ফ্রি অনুশীলন"], ["Question bank and past papers, free", "প্রশ্নব্যাংক ও বিগত প্রশ্ন ফ্রি"]],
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
  "editorial-policy": { sections: editorial, title: ["Editorial policy", "সম্পাদকীয় নীতি"], seo: "Editorial Policy: How We Write & Check Content | সম্পাদকীয় নীতি | bd3schools", description: "Who writes bd3schools content, where the information comes from, how every page is checked before publishing and how we correct mistakes." },
  terms: { sections: terms, title: ["Terms of use", "ব্যবহারের শর্তাবলি"], seo: "Terms of Use | ব্যবহারের শর্তাবলি | bd3schools", description: "The terms for using bd3schools, the free exam preparation website. bd3schools ব্যবহারের শর্তাবলি।" },
}
