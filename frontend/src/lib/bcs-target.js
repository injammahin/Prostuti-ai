import {
  faAnchor, faAtom, faBacteria, faBook, faBookOpen, faCalculator, faChartPie, faCircleNodes, faCloudSunRain, faCoins, faComments, faCompass, faCubes, faDatabase, faDna,
  faDroplet, faEarthAsia, faFeather, faFeatherPointed, faFireFlameCurved, faFlag, faFlask, faGears, faGlobe, faHandshake, faHashtag, faHouseFloodWater, faIndustry, faInfinity,
  faLandmark, faLandmarkDome, faLanguage, faLayerGroup, faLeaf, faLightbulb, faLink, faListOl, faMagnet, faMasksTheater, faMemory, faMicrochip, faMountainSun,
  faNetworkWired, faNewspaper, faPalette, faPenNib, faPenToSquare, faPeopleGroup, faPercent, faPuzzlePiece, faQuoteLeft, faRobot, faRocket, faRuler, faScaleBalanced, faSeedling,
  faShapes, faShieldHalved, faShuffle, faSitemap, faSpellCheck, faSquareRootVariable, faStopwatch, faSubscript, faTemperatureHalf, faTriangleExclamation, faTrophy,
  faUserGroup, faVolumeHigh, faWaveSquare, faWheatAwn, faWifi, faWindowMaximize,
} from "@fortawesome/free-solid-svg-icons"

/**
 * The 52nd BCS preliminary: every subject with its marks and topics.
 * A topic is [id, English, Bangla, icon, average marks in the 35th–50th BCS (left out where not counted)].
 * The ids are saved in the student's browser, so they never change.
 */
export const TARGET_SUBJECTS = [
  {
    // New in the 52nd Special BCS. Its own practice questions come from the API with the topic; there is no subject exam yet.
    slug: "intelligence", name: "Intelligence Test (52nd Special)", nameBn: "বুদ্ধিমত্তা পরীক্ষা (৫২তম বিশেষ)", marks: 50, isNew: true, noSubjectExam: true,
    syllabus: ["50 marks, pass mark 25 · format not published yet: built on past BCS mental-ability questions", "৫০ নম্বর, পাস ২৫ · পিএসসি ধরন এখনো জানায়নি: বিগত বিসিএসের মানসিক দক্ষতার প্রশ্ন ও প্রচলিত ধরন অনুযায়ী"],
    tip: ["Rules are short; speed comes only from practice. Do 20 questions a day and draw diagrams for relations, directions and seating.", "নিয়ম ছোট, গতি আসে শুধু অনুশীলনে। প্রতিদিন ২০টি প্রশ্ন করুন; সম্পর্ক, দিক ও আসনের প্রশ্নে কাগজে এঁকে নিন।"],
    topics: [
      ["series", "Number and letter series", "সংখ্যা ও বর্ণ সিরিজ", faListOl],
      ["analogy", "Analogy", "সাদৃশ্য (Analogy)", faLink],
      ["odd-one", "Odd one out (classification)", "বেমানান খুঁজুন", faShapes],
      ["coding", "Coding and decoding", "কোডিং-ডিকোডিং", faHashtag],
      ["blood-relation", "Blood relations", "রক্তের সম্পর্ক", faUserGroup],
      ["direction", "Direction and distance", "দিক নির্ণয় ও দূরত্ব", faCompass],
      ["ranking", "Ranking, order and seating", "সারি, ক্রম ও আসন বিন্যাস", faTrophy],
      ["calendar-clock", "Calendar and clock", "বার, তারিখ ও ঘড়ি", faStopwatch],
      ["logic", "Syllogism, statement and conclusion", "সিলোজিজম, বিবৃতি ও সিদ্ধান্ত", faSitemap],
      ["puzzles", "Number puzzles and everyday reasoning", "গাণিতিক বুদ্ধি ও বিবিধ ধাঁধা", faPuzzlePiece],
    ],
  },
  {
    slug: "bangla", name: "Bangla Language & Literature", nameBn: "বাংলা ভাষা ও সাহিত্য", marks: 30,
    syllabus: ["Grammar 15 · Ancient and medieval 5 · Modern 10", "ব্যাকরণ ১৫ · প্রাচীন-মধ্যযুগ ৫ · আধুনিক ১০"],
    tip: ["Spelling, phonetics and technical terms come more often now. Rabindranath and Nazrul are asked the most.", "বানান, ধ্বনি ও পারিভাষিক শব্দ এখন বেশি আসে। সবচেয়ে বেশি এসেছেন রবীন্দ্রনাথ ও নজরুল।"],
    topics: [
      ["modern-writers", "Major writers: Rabindranath, Nazrul, Bankim and others", "সাহিত্যিক: রবীন্দ্রনাথ, নজরুল, বঙ্কিম, মধুসূদন ও অন্যান্য", faFeatherPointed, "8–10"],
      ["medieval", "Charyapada, Alaol, Mangalkavya, Srikrishna Kirtan", "চর্যাপদ, আলাওল, মঙ্গলকাব্য, শ্রীকৃষ্ণকীর্তন", faBookOpen, "4–5"],
      ["spelling", "Spelling and sentence correction", "বানান ও বাক্যশুদ্ধি", faSpellCheck, "2–3"],
      ["magazines-war", "Magazines, editors, Liberation War and Language Movement literature", "পত্রিকা ও সম্পাদক; মুক্তিযুদ্ধ ও ভাষা আন্দোলনের সাহিত্য", faNewspaper, "2–3"],
      ["phonetics", "Sounds and letters", "ধ্বনি ও বর্ণ", faVolumeHigh, "2"],
      ["parts-of-speech", "Parts of speech, verbs and roots", "পদ, ক্রিয়া ও ধাতু", faCubes, "1–2"],
      ["sentence", "Sentence, number, gender, punctuation", "বাক্য, বচন, লিঙ্গ, যতি", faPenNib, "1–2"],
      ["synonyms", "Synonyms", "সমার্থক শব্দ", faCircleNodes, "1"],
      ["terms-translation", "Technical terms and translation", "পারিভাষিক শব্দ ও অনুবাদ", faLanguage, "1"],
      ["samas", "Samas (compounds)", "সমাস", faLink, "1"],
      ["word-origin", "Origin of words", "শব্দের উৎস", faSeedling, "1"],
      ["suffix", "Suffixes and word formation", "প্রত্যয় ও শব্দগঠন", faPuzzlePiece, "1"],
      ["antonyms", "Antonyms", "বিপরীত শব্দ", faShuffle, "1"],
      ["sandhi", "Sandhi", "সন্ধি", faHandshake, "0–1"],
      ["idioms", "Idioms", "বাগধারা", faComments, "0–1"],
      ["prefix-case", "Prefixes, case, one-word expressions", "উপসর্গ, কারক, এককথায় প্রকাশ", faLayerGroup, "0–1"],
      ["lines-characters", "Famous lines and characters", "বিখ্যাত চরণ ও চরিত্র", faQuoteLeft],
      ["metre-voice", "Metre, figures of speech, voice, pen names, early prose", "ছন্দ, অলংকার, বাচ্য, ছদ্মনাম ও গদ্যের সূচনা", faMasksTheater],
    ],
  },
  {
    slug: "english", name: "English Language & Literature", nameBn: "English Language & Literature", marks: 30,
    syllabus: ["Language 15 · Literature 15", "ল্যাঙ্গুয়েজ ১৫ · লিটারেচার ১৫"],
    tip: ["Literature is now about 40% of the questions. Start with Shakespeare, Wordsworth, Shaw, Eliot and Shelley.", "এখন প্রায় ৪০% প্রশ্ন Literature থেকে। Shakespeare, Wordsworth, Shaw, Eliot ও Shelley দিয়ে শুরু করুন।"],
    topics: [
      ["writers-works", "Literature: writers, works, characters and quotes", "Literature: লেখক, রচনা, চরিত্র ও উক্তি", faFeather, "10–11"],
      ["vocabulary", "Vocabulary: meaning, synonym, antonym, idiom", "Vocabulary: meaning, synonym, antonym, idiom", faBook, "6–7"],
      ["blanks", "Fill in the blank: tense, right form of verb", "Fill in the blank: tense, right form of verb", faPenToSquare, "3–4"],
      ["parts-clause", "Parts of speech, phrase and clause", "Parts of speech, phrase ও clause চেনা", faCubes, "3–4"],
      ["preposition", "Preposition", "Preposition", faLink, "2"],
      ["correction", "Sentence correction", "Sentence correction", faSpellCheck, "1–2"],
      ["ages", "Literary ages and history of literature", "যুগ ও সাহিত্যের ইতিহাস", faLandmark, "1–2"],
      ["literary-terms", "Literary terms: sonnet, simile, tragedy", "Literary terms: sonnet, simile, tragedy", faMasksTheater, "1–2"],
      ["voice", "Voice", "Voice", faShuffle, "1"],
      ["number-gender", "Number and gender", "Number, gender", faUserGroup, "1"],
      ["spelling", "Spelling", "Spelling", faSubscript, "1"],
      ["narration", "Narration, degree, translation", "Narration, degree, translation", faComments, "0–1"],
    ],
  },
  {
    slug: "bd-affairs", name: "Bangladesh Affairs", nameBn: "বাংলাদেশ বিষয়াবলি", marks: 25,
    syllabus: ["National affairs 6 · Constitution 3 · Politics 3 · Government 3 · Others 2 each", "জাতীয় বিষয়াবলি ৬ · সংবিধান ৩ · রাজনৈতিক ব্যবস্থা ৩ · সরকার ৩ · বাকি অংশ ২ করে"],
    tip: ["1947–1971 alone brings about 7 marks. Check the budget, office holders and statistics against the latest official data.", "শুধু ১৯৪৭–১৯৭১ থেকেই প্রায় ৭ নম্বর আসে। বাজেট, পদাধিকারী ও পরিসংখ্যান সর্বশেষ সরকারি তথ্য দেখে পড়ুন।"],
    topics: [
      ["government", "Government, parliament, judiciary and elections", "সরকার, সংসদ, বিচার ও নির্বাচন", faLandmarkDome, "3–4"],
      ["war-1971", "Liberation War 1971", "মুক্তিযুদ্ধ ১৯৭১", faFlag, "3–4"],
      ["constitution", "Constitution: articles, amendments, principles", "সংবিধান: অনুচ্ছেদ, সংশোধনী, মূলনীতি", faScaleBalanced, "3"],
      ["1952-1970", "Language Movement to 1970, with the Six Points", "ভাষা আন্দোলন থেকে ১৯৭০ (ছয় দফাসহ)", faFireFlameCurved, "3"],
      ["agriculture", "Agriculture, fisheries and forests", "কৃষি, মৎস্য ও বন", faWheatAwn, "2"],
      ["economy", "Economy, budget and banks", "অর্থনীতি, বাজেট ও ব্যাংক", faCoins, "2"],
      ["ancient", "Ancient, Sultanate and Mughal Bengal", "প্রাচীন, সুলতানি ও মুঘল বাংলা", faLandmark, "2"],
      ["culture", "Culture, sports and awards", "সংস্কৃতি, খেলা ও পুরস্কার", faPalette, "2"],
      ["population", "Population and ethnic minorities", "জনসংখ্যা ও ক্ষুদ্র নৃগোষ্ঠী", faPeopleGroup, "1"],
      ["british", "British period", "ব্রিটিশ আমল", faAnchor, "1"],
      ["foreign-recent", "Foreign relations and recent events", "বৈদেশিক সম্পর্ক ও সাম্প্রতিক (জুলাই ২০২৪, গণভোট ২০২৬)", faHandshake, "1"],
      ["industry-places", "Industry and trade; rivers, districts and places", "শিল্প-বাণিজ্য; নদী, জেলা ও স্থান", faIndustry, "0–1"],
    ],
  },
  {
    slug: "intl-affairs", name: "International Affairs", nameBn: "আন্তর্জাতিক বিষয়াবলি", marks: 25,
    syllabus: ["History and geopolitics 5 · Security 5 · Recent 5 · Environment diplomacy 5 · Organisations 5", "ইতিহাস-ভূরাজনীতি ৫ · নিরাপত্তা ৫ · সাম্প্রতিক ৫ · পরিবেশ কূটনীতি ৫ · সংস্থা ৫"],
    tip: ["Organisations and alliances are worth the most time. Follow the news of the last 6–12 months.", "সংস্থা ও জোটে সবচেয়ে বেশি সময় দিন। শেষ ৬–১২ মাসের খবর পড়ুন।"],
    topics: [
      ["countries", "Countries, capitals, straits, borders and regions", "দেশ, রাজধানী, প্রণালী, সীমান্ত ও অঞ্চল", faEarthAsia, "5–7"],
      ["un", "United Nations and its agencies", "জাতিসংঘ ও এর সংস্থা", faGlobe, "4"],
      ["alliances", "Regional and military alliances: SAARC, NATO, OIC", "আঞ্চলিক ও সামরিক জোট (SAARC, NATO, OIC, ASEAN, EU)", faHandshake, "4"],
      ["economic-bodies", "Economic bodies and trade: IMF, WTO, BRICS", "অর্থনৈতিক সংস্থা ও বাণিজ্য (IMF, WTO, BRICS)", faCoins, "2"],
      ["conflicts", "Wars, conflicts and revolutions", "যুদ্ধ, সংঘাত ও বিপ্লব", faFireFlameCurved, "1–2"],
      ["theory-history", "Theories, history and civilisations", "তত্ত্ব, ইতিহাস ও বিশ্বসভ্যতা", faLandmark, "1–2"],
      ["leaders", "Leaders, elections and governments", "নেতা, নির্বাচন ও সরকার", faUserGroup, "1"],
      ["security", "Security, arms and treaties: NPT, CTBT", "নিরাপত্তা, অস্ত্র ও চুক্তি (NPT, CTBT)", faShieldHalved, "1"],
      ["climate-treaties", "Environment and climate treaties", "পরিবেশ ও জলবায়ু চুক্তি (প্যারিস, কিয়োটো, কার্টাগেনা)", faLeaf, "1"],
      ["awards-days", "Awards, days and sports", "পুরস্কার, দিবস ও খেলা", faTrophy, "1"],
    ],
  },
  {
    slug: "geography", name: "Geography, Environment & Disaster Management", nameBn: "ভূগোল, পরিবেশ ও দুর্যোগ ব্যবস্থাপনা", marks: 10,
    syllabus: ["5 parts, 2 marks each", "৫টি অংশ, প্রতিটি ২ নম্বর"],
    tip: ["Disaster and climate questions have almost doubled. Finish the class 9–10 geography book first.", "দুর্যোগ ও জলবায়ুর প্রশ্ন প্রায় দ্বিগুণ হয়েছে। আগে নবম-দশমের ভূগোল বই শেষ করুন।"],
    topics: [
      ["bd-land", "Landforms, rivers and borders of Bangladesh", "বাংলাদেশের ভূপ্রকৃতি, নদী ও সীমানা", faMountainSun, "3–4"],
      ["disaster", "Disasters and their management", "দুর্যোগ ও ব্যবস্থাপনা (চক্র, সতর্কসংকেত, সেন্দাই)", faHouseFloodWater, "2"],
      ["world", "World geography: seas, islands, mountains, straits", "বিশ্ব ভূগোল: সাগর, দ্বীপ, পর্বত, প্রণালী", faEarthAsia, "1"],
      ["climate-change", "Climate change and environment: COP, ozone", "জলবায়ু পরিবর্তন ও পরিবেশ (COP, ওজোন)", faLeaf, "1"],
      ["weather", "Weather and atmosphere", "আবহাওয়া ও বায়ুমণ্ডল", faCloudSunRain, "1"],
      ["lat-long", "Latitude, longitude and time", "অক্ষাংশ, দ্রাঘিমা ও সময় (অঙ্ক)", faCompass, "0–1"],
      ["rocks", "Rocks, soil and earth structure", "শিলা, মাটি ও ভূগঠন", faLayerGroup, "0–1"],
    ],
  },
  {
    slug: "science", name: "General Science", nameBn: "সাধারণ বিজ্ঞান", marks: 15,
    syllabus: ["Physical 5 · Biological 5 · Modern 5", "ভৌত ৫ · জীব ৫ · আধুনিক ৫"],
    tip: ["Diseases and chemistry come more often now. The facts don't change, so old questions help the most.", "রোগ-জীবাণু ও রসায়ন এখন বেশি আসে। তথ্য বদলায় না, তাই পুরোনো প্রশ্ন সবচেয়ে কাজে লাগে।"],
    topics: [
      ["chemistry", "Chemistry: acids, pH, metals, gases, elements", "রসায়ন: এসিড-ক্ষার, pH, ধাতু, গ্যাস, মৌল", faFlask, "3"],
      ["diseases", "Diseases, germs, vaccines and treatment", "রোগ, জীবাণু, টিকা ও চিকিৎসা", faBacteria, "2–3"],
      ["cells", "Cells, DNA, plants and animals", "কোষ, DNA, উদ্ভিদ ও প্রাণী", faDna, "2–3"],
      ["atom-space", "Atoms, radioactivity, space and electronics", "পরমাণু, তেজস্ক্রিয়তা, মহাকাশ, ইলেকট্রনিকস", faAtom, "1–2"],
      ["heat-force", "Heat, force, pressure and measurement", "তাপ, বল, চাপ ও পরিমাপ", faTemperatureHalf, "1–2"],
      ["food", "Food, nutrition and vitamins", "খাদ্য, পুষ্টি ও ভিটামিন", faLeaf, "1"],
      ["body", "Human body: blood and hormones", "মানবদেহ: রক্ত, হরমোন", faDroplet, "1"],
      ["light", "Light", "আলো", faLightbulb, "1"],
      ["electricity", "Electricity and magnetism", "বিদ্যুৎ ও চুম্বক", faMagnet, "1"],
      ["sound", "Sound and waves", "শব্দ ও তরঙ্গ", faWaveSquare, "0–1"],
    ],
  },
  {
    slug: "ict", name: "Computer & Information Technology", nameBn: "কম্পিউটার ও তথ্যপ্রযুক্তি", marks: 15,
    syllabus: ["Computer · Information technology", "কম্পিউটার · তথ্যপ্রযুক্তি"],
    tip: ["Mobile, cloud and AI questions are about three times as common as before.", "মোবাইল, ক্লাউড ও AI থেকে প্রশ্ন আগের চেয়ে প্রায় তিন গুণ বেড়েছে।"],
    topics: [
      ["hardware", "Hardware, CPU, input and output", "হার্ডওয়্যার, CPU, ইনপুট-আউটপুট", faMicrochip, "2"],
      ["internet", "Internet, web and e-commerce", "ইন্টারনেট, ওয়েব, ই-কমার্স", faGlobe, "2"],
      ["number-system", "Number systems, logic gates and codes", "সংখ্যা পদ্ধতি, লজিক গেট, কোড", faHashtag, "1.5"],
      ["mobile", "Mobile and wireless: 2G–5G, Wi-Fi, Bluetooth", "মোবাইল, ওয়্যারলেস (2G–5G, Wi-Fi, Bluetooth)", faWifi, "1.5"],
      ["network", "Networks and protocols: HTTP, DNS, IPv6", "নেটওয়ার্ক ও প্রোটোকল (HTTP, DNS, IPv6)", faNetworkWired, "1.5"],
      ["software", "Software, OS and programming", "সফটওয়্যার, OS, প্রোগ্রামিং", faWindowMaximize, "1.5"],
      ["memory", "Memory and storage: RAM, ROM, cache", "মেমোরি ও স্টোরেজ (RAM, ROM, ক্যাশ)", faMemory, "1.5"],
      ["cloud-ai", "Cloud, AI, robots, IoT and blockchain", "ক্লাউড, AI, রোবট, IoT, ব্লকচেইন", faRobot, "1.5"],
      ["cyber", "Cyber security", "সাইবার নিরাপত্তা", faShieldHalved, "1"],
      ["database", "Databases: SQL, primary key", "ডেটাবেজ (SQL, primary key)", faDatabase, "0.5"],
      ["history", "History and types of computers", "ইতিহাস ও প্রকারভেদ", faStopwatch, "0.5"],
    ],
  },
  {
    slug: "math", name: "Mathematical Reasoning", nameBn: "গাণিতিক যুক্তি", marks: 20,
    syllabus: ["5 parts, 4 marks each", "৫টি অংশ, প্রতিটি ৪ নম্বর"],
    tip: ["Seen again and again: the value of x ± 1/x, arranging letters of a word, compound interest and |x − a| < b.", "বারবার আসে: x ± 1/x এর মান, শব্দের অক্ষর সাজানো, চক্রবৃদ্ধি মুনাফা ও |x − a| < b।"],
    topics: [
      ["algebra", "Algebra: formulas, values, equations", "বীজগণিত: সূত্র, মান নির্ণয়, সমীকরণ", faSquareRootVariable, "3"],
      ["percent", "Percentage, profit and loss, interest", "শতকরা, লাভ-ক্ষতি, মুনাফা", faPercent, "2"],
      ["permutation", "Permutation, combination, probability", "বিন্যাস, সমাবেশ, সম্ভাবনা", faShuffle, "2"],
      ["geometry", "Lines, angles, triangles and circles", "রেখা, কোণ, ত্রিভুজ, বৃত্ত", faShapes, "2"],
      ["log", "Indices and logarithms", "সূচক ও লগারিদম", faSubscript, "2"],
      ["numbers", "Numbers, LCM, HCF and fractions", "সংখ্যা, ল.সা.গু-গ.সা.গু, ভগ্নাংশ", faCalculator, "1–2"],
      ["series", "Series and sequences", "ধারা ও অনুক্রম", faListOl, "1–2"],
      ["mensuration", "Mensuration: area and volume", "পরিমিতি (ক্ষেত্রফল, আয়তন)", faRuler, "1–2"],
      ["ratio", "Ratio, work and speed", "অনুপাত, কাজ, গতি", faGears, "1"],
      ["sets", "Sets and functions", "সেট ও ফাংশন", faCircleNodes, "1"],
      ["inequality", "Inequalities", "অসমতা", faInfinity, "1"],
      ["stats-trig", "Statistics and trigonometry", "পরিসংখ্যান, ত্রিকোণমিতি", faChartPie, "0–1"],
    ],
  },
  {
    slug: "mental", name: "Mental Ability", nameBn: "মানসিক দক্ষতা", marks: 15,
    syllabus: ["6 parts", "৬টি অংশ"],
    tip: ["Practice matters most here: solve 10–15 questions every day.", "এখানে অনুশীলনই মূল কৌশল: প্রতিদিন ১০–১৫টি প্রশ্ন সমাধান করুন।"],
    topics: [
      ["verbal", "Verbal reasoning", "ভাষাগত যৌক্তিক বিচার", faComments],
      ["problem-solving", "Problem solving", "সমস্যা সমাধান", faPuzzlePiece],
      ["spelling-language", "Spelling and language", "বানান ও ভাষা", faSpellCheck],
      ["mechanical", "Mechanical reasoning", "যান্ত্রিক দক্ষতা", faGears],
      ["space", "Space relation", "স্থানাঙ্ক সম্পর্ক", faCubes],
      ["numerical", "Numerical ability", "সংখ্যাগত ক্ষমতা", faCalculator],
    ],
  },
  {
    slug: "ethics", name: "Ethics, Values & Good Governance", nameBn: "নৈতিকতা, মূল্যবোধ ও সুশাসন", marks: 15,
    syllabus: ["A short syllabus, now worth 15 marks", "ছোট সিলেবাস, এখন ১৫ নম্বর"],
    tip: ["Marks went up from 10 to 15 and the syllabus is short, so a little time brings a lot.", "নম্বর ১০ থেকে ১৫ হয়েছে, সিলেবাস ছোট: কম সময়ে বেশি নম্বর।"],
    topics: [
      ["definitions", "Values and good governance: meaning and relation", "মূল্যবোধ ও সুশাসনের সংজ্ঞা ও সম্পর্ক", faScaleBalanced],
      ["importance", "Importance for people, citizens and society", "ব্যক্তি, নাগরিক ও সমাজে গুরুত্ব", faPeopleGroup],
      ["development", "Effect on national development", "জাতীয় উন্নয়নে প্রভাব", faRocket],
      ["establishing", "How they are established in society", "সমাজে প্রতিষ্ঠার উপায়", faSitemap],
      ["absence", "Harm to society when they are missing", "অনুপস্থিতিতে সমাজের ক্ষতি", faTriangleExclamation],
    ],
  },
].map((s) => ({ ...s, topics: s.topics.map(([id, name, nameBn, icon, marks]) => ({ id, name, nameBn, icon, marks })) }))

/** Topics of each subject open to everyone; the rest need Pro. The API has the same limit. */
export const FREE_TOPICS = 1

export const needsAccount = (subject, topicId) => subject.topics.findIndex((t) => t.id === topicId) >= FREE_TOPICS

export const TARGET_TOPIC_COUNT = TARGET_SUBJECTS.reduce((n, s) => n + s.topics.length, 0)

/**
 * Topics added after the first release (17 December 2026), with the day each went live (Bangladesh date).
 * Add every new topic here: it then carries a "নতুন" badge for NEW_FOR_DAYS days and is listed under "Pro-তে নতুন".
 */
const ADDED_ON = {
  ...Object.fromEntries(["series", "analogy", "odd-one", "coding", "blood-relation", "direction", "ranking", "calendar-clock", "logic", "puzzles"].map((id) => [`intelligence/${id}`, "2026-12-30"])),
}
const NEW_FOR_DAYS = 14

const addedAt = (key) => (ADDED_ON[key] ? Date.parse(`${ADDED_ON[key]}T00:00:00+06:00`) : NaN)

/** True for a topic added in the last NEW_FOR_DAYS days. */
export const isNewTopic = (key, now = Date.now()) => {
  const at = addedAt(key)
  return !Number.isNaN(at) && now >= at && now - at < NEW_FOR_DAYS * 86400000
}

/** The topics still new, newest first: [{ subject, topic, key, added }]. */
export const newTopics = (now = Date.now()) =>
  TARGET_SUBJECTS.flatMap((subject) => subject.topics.map((topic) => ({ subject, topic, key: `${subject.slug}/${topic.id}`, added: ADDED_ON[`${subject.slug}/${topic.id}`] })))
    .filter((t) => isNewTopic(t.key, now))
    .sort((a, b) => (a.added < b.added ? 1 : -1))

const DONE_KEY = "bd3schools:target-52"

/** Topics the student has finished, as { "bangla/samas": 1 }. Kept in this browser. */
export function readTargetDone() {
  try {
    return JSON.parse(localStorage.getItem(DONE_KEY) || "{}") || {}
  } catch {
    return {}
  }
}

export function saveTargetDone(done) {
  try {
    localStorage.setItem(DONE_KEY, JSON.stringify(done))
  } catch {}
}

export const doneIn = (subject, done) => subject.topics.filter((t) => done[`${subject.slug}/${t.id}`]).length
