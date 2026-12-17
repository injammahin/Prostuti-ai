/** Notes for cloud computing, AI and new technology. **bold** marks what to memorise. Section ids match the question groups in the API. */
export default {
  intro: "আগের চেয়ে প্রায় তিন গুণ প্রশ্ন আসছে। ক্লাউডের মডেল তিনটি সবার আগে।",
  sections: [
    {
      id: "cloud",
      title: "ক্লাউড কম্পিউটিং",
      rows: [
        ["সার্ভিস মডেল", "IaaS, PaaS, SaaS: **সবগুলো** (৪১তম)"],
        ["সেবার মডেল নয় (বিকল্পে)", "**CaaS** (৪৪তম)"],
        ["ক্লাউড মানে", "চাহিদা অনুযায়ী কম্পিউটিং সেবা (৩৭ ও ৪৬তম); **ভার্চুয়াল রিসোর্স** (৫০তম)"],
        ["Pay as You Go", "**ক্লাউড কম্পিউটিং** (৪৩তম): যত ব্যবহার, তত বিল"],
        ["অ্যামাজনের ক্লাউড", "**AWS** (৪৪তম); মাইক্রোসফটের Azure, গুগলের GCP"],
        ["ক্লাউডের বৈশিষ্ট্য নয়", "**নিজের কেনা সার্ভার** (৪৫তম)"],
      ],
      table: {
        head: ["মডেল", "কী দেয়", "উদাহরণ"],
        rows: [
          ["**IaaS**", "অবকাঠামো: ভার্চুয়াল সার্ভার, স্টোরেজ", "AWS EC2"],
          ["**PaaS**", "**অ্যাপ তৈরির প্ল্যাটফর্ম** (৪৭তম)", "Google App Engine"],
          ["**SaaS**", "তৈরি সফটওয়্যার", "Gmail, Google Docs"],
        ],
      },
      list: [
        "ধরন: **Public** (সবার), **Private** (এক প্রতিষ্ঠানের), **Hybrid** (মিশ্র), **Community** (কয়েক প্রতিষ্ঠানের)।",
      ],
      tip: "কে কী সামলায়: IaaS-এ **আপনি বেশি**, SaaS-এ **সেবাদাতা প্রায় সব**।",
    },
    {
      id: "ai",
      title: "কৃত্রিম বুদ্ধিমত্তা",
      rows: [
        ["AI-এর জনক", "**জন ম্যাকার্থি**; শব্দটি পরিচিত হয় ১৯৫৬ সালের ডার্টমাউথ সম্মেলনে"],
        ["টুরিং টেস্ট", "**অ্যালান টুরিং**, ১৯৫০: যন্ত্র মানুষের মতো আচরণ করে কি না"],
        ["Face Recognition", "**Applied AI** (৪৩ ও ৪৬তম)"],
        ["LLM চালাতে সবচেয়ে জরুরি", "**Graphics Card (GPU)** (৪৭তম)"],
        ["LLM", "Large Language Model; ChatGPT (OpenAI), Gemini (Google), Claude (Anthropic), Llama (Meta)"],
        ["GPT", "Generative Pre-trained Transformer"],
        ["Machine Learning", "ডেটা থেকে যন্ত্রের নিজে শেখা: supervised, unsupervised, reinforcement"],
        ["Neural Network", "মস্তিষ্কের নিউরনের আদলে; বহু স্তর হলে **Deep Learning**"],
        ["রোবটিক্সের তিন সূত্র", "**আইজ্যাক আসিমভ**"],
        ["নাগরিকত্ব পাওয়া প্রথম রোবট", "**সোফিয়া** (সৌদি আরব, ২০১৭)"],
      ],
      list: [
        "AI-এর ভুল তথ্য বানিয়ে বলা হলো **hallucination**; নকল ছবি-ভিডিও হলো **deepfake**।",
      ],
    },
    {
      id: "emerging",
      title: "IoT, ব্লকচেইন ও অন্যান্য",
      rows: [
        ["Precision Agriculture", "**IoT ও সেন্সর** (৪৭তম)"],
        ["IoT", "ইন্টারনেটে যুক্ত যন্ত্র; শব্দটি **কেভিন অ্যাশটনের** (১৯৯৯)"],
        ["Blockchain-এর প্রতি block-এ", "ডেটা, hash, আগের block-এর hash: **সবগুলো** (৪৩তম)"],
        ["Bitcoin", "**সাতোশি নাকামোতো**; চালু ২০০৯"],
        ["Quantum Computing-এর জনক", "**ডেভিড ডয়েচ** (৪৭তম); এর একক **qubit**"],
        ["VR / AR", "পুরো কৃত্রিম জগৎ / বাস্তবের ওপর কৃত্রিম স্তর"],
        ["Biometrics", "আঙুলের ছাপ, মুখ, চোখের আইরিশ"],
        ["3D Printing", "স্তরে স্তরে বস্তু তৈরি"],
        ["Big Data-র ৩ V", "Volume, Velocity, Variety"],
      ],
    },
  ],
}
