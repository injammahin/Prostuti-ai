/** Notes for mobile and wireless technology. **bold** marks what to memorise. Section ids match the question groups in the API. */
export default {
  intro: "স্ট্যান্ডার্ড নম্বর (802.11, 802.15, 802.16) আর প্রজন্মের বৈশিষ্ট্য: দুটিই ঘুরেফিরে আসে।",
  sections: [
    {
      id: "generations",
      title: "মোবাইল প্রজন্ম ও শব্দ",
      rows: [
        ["GPRS", "**General Packet Radio Service** (৪৬তম)"],
        ["4G-এর মান ঠিক করে", "**ITU** (৪৪তম)"],
        ["মোবাইলে যোগাযোগের মোড", "**Full-duplex** (৪০তম)"],
        ["GSM", "Global System for Mobile Communications"],
        ["CDMA", "Code Division Multiple Access"],
        ["LTE", "Long Term Evolution"],
        ["SIM", "Subscriber Identity Module"],
        ["IMEI", "International Mobile Equipment Identity; **১৫ অঙ্ক**, দেখতে ***#06#**"],
        ["মোবাইলের জনক", "**মার্টিন কুপার**, ১৯৭৩"],
      ],
      table: {
        head: ["প্রজন্ম", "মূল বৈশিষ্ট্য"],
        rows: [
          ["1G", "**অ্যানালগ**, শুধু কথা"],
          ["2G", "**ডিজিটাল**, SMS, MMS; GSM ও CDMA"],
          ["2.5G", "**GPRS**"],
          ["3G", "ভিডিও কল, মোবাইল ইন্টারনেট (UMTS)"],
          ["**4G**", "**ব্রডব্যান্ড ইন্টারনেট** (৩৫তম), LTE, VoLTE"],
          ["**5G**", "অতি উচ্চ গতি, খুব কম ল্যাটেন্সি, IoT"],
        ],
      },
    },
    {
      id: "wireless",
      title: "তারহীন প্রযুক্তি",
      rows: [
        ["WiMAX", "**Worldwide Interoperability for Microwave Access** (৩৬তম)"],
        ["তারহীন দ্রুতগতির ইন্টারনেট", "**WiMAX** (৩২তম)"],
        ["Piconet", "**Bluetooth Network** (৪৪তম); ১টি master, সর্বোচ্চ ৭টি সক্রিয় slave"],
        ["Bluetooth, Wi-Fi, WiMAX-এ দূরত্ব কম", "**Bluetooth** (৪১তম)"],
        ["Li-Fi", "**LED আলো** দিয়ে ডেটা পাঠানো"],
      ],
      table: {
        head: ["প্রযুক্তি", "স্ট্যান্ডার্ড", "নেটওয়ার্ক ও দূরত্ব"],
        rows: [
          ["**Bluetooth**", "**IEEE 802.15** (৪৩তম)", "**PAN** (৪০তম); ১০–১০০ মিটার (৪১তম)"],
          ["**Wi-Fi**", "**IEEE 802.11** (৩৬তম)", "WLAN; তারহীন সংযোগ (৩৭তম)"],
          ["**WiMAX**", "**IEEE 802.16**", "WMAN; প্রায় ৫০ কিমি"],
          ["NFC", "ISO 14443", "কয়েক সেন্টিমিটার; কার্ড ছুঁইয়ে পেমেন্ট"],
        ],
      },
      tip: "স্ট্যান্ডার্ড মনে রাখুন ছোট থেকে বড় নয়: **১১ Wi-Fi, ১৫ Bluetooth, ১৬ WiMAX**।",
    },
    {
      id: "signals",
      title: "সিগন্যাল, অবস্থান ও ট্যাগ",
      rows: [
        ["টিভি রিমোট", "**ইনফ্রারেড** (৩৬ ও ৪০তম)"],
        ["RFID", "**Radio Frequency Identification** (৪১তম)"],
        ["GPS-এর জন্য লাগে", "**স্যাটেলাইট সিগন্যাল** (৫০তম)"],
        ["মোবাইল অপারেটর অবস্থান বের করে", "**Triangulation** (৫০তম): অন্তত ৩টি টাওয়ারের দূরত্ব"],
        ["GPS", "Global Positioning System (যুক্তরাষ্ট্র); রাশিয়া GLONASS, ইউরোপ Galileo, চীন BeiDou"],
        ["স্যাটেলাইট ও মোবাইল টাওয়ারে", "**মাইক্রোওয়েভ**"],
      ],
    },
  ],
}
