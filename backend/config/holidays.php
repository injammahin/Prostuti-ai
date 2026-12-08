<?php

/*
 * Government holidays of Bangladesh, by year, as approved by the cabinet (2 November 2026) and published by gazette
 * (5 November 2026). Types: "general" (সাধারণ ছুটি), "executive" (নির্বাহী আদেশে ছুটি). Religious dates marked "moon"
 * depend on the moon sighting and may move by a day.
 */

return [
    'hijri_offset' => (int) env('HIJRI_OFFSET', -1),

    2027 => [
        'approved' => '2026-11-02',
        'gazette' => '2026-11-05',
        'sources' => [
            ['প্রথম আলো: Public holidays 2027', 'https://en.prothomalo.com/bangladesh/dv8n7bn17x'],
            ['ইত্তেফাক: ২০২৭ সালের সরকারি ছুটির তালিকা অনুমোদন', 'https://www.ittefaq.com.bd/818725/'],
        ],
        'holidays' => [
            ['date' => '2027-01-24', 'bn' => 'শবে বরাত', 'en' => 'Shab-e-Barat', 'type' => 'executive', 'moon' => true],
            ['date' => '2027-02-21', 'bn' => 'শহীদ দিবস ও আন্তর্জাতিক মাতৃভাষা দিবস', 'en' => 'Shaheed Day & International Mother Language Day', 'type' => 'general'],
            ['date' => '2027-03-05', 'bn' => 'জুমাতুল বিদা', 'en' => "Jumu'atul Bida", 'type' => 'general', 'moon' => true],
            ['date' => '2027-03-07', 'bn' => 'শবে কদর', 'en' => 'Shab-e-Qadr', 'type' => 'executive', 'moon' => true],
            ['date' => '2027-03-08', 'bn' => 'ঈদুল ফিতরের ছুটি', 'en' => 'Eid-ul-Fitr holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'fitr'],
            ['date' => '2027-03-09', 'bn' => 'ঈদুল ফিতরের ছুটি', 'en' => 'Eid-ul-Fitr holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'fitr'],
            ['date' => '2027-03-10', 'bn' => 'ঈদুল ফিতর', 'en' => 'Eid-ul-Fitr', 'type' => 'general', 'moon' => true, 'eid' => 'fitr'],
            ['date' => '2027-03-11', 'bn' => 'ঈদুল ফিতরের ছুটি', 'en' => 'Eid-ul-Fitr holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'fitr'],
            ['date' => '2027-03-12', 'bn' => 'ঈদুল ফিতরের ছুটি', 'en' => 'Eid-ul-Fitr holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'fitr'],
            ['date' => '2027-03-26', 'bn' => 'স্বাধীনতা ও জাতীয় দিবস', 'en' => 'Independence & National Day', 'type' => 'general'],
            ['date' => '2027-04-13', 'bn' => 'চৈত্র সংক্রান্তি (শুধু তিন পার্বত্য জেলায়)', 'en' => 'Chaitra Sankranti (hill districts only)', 'type' => 'general', 'note' => 'রাঙ্গামাটি, খাগড়াছড়ি ও বান্দরবান'],
            ['date' => '2027-04-14', 'bn' => 'বাংলা নববর্ষ', 'en' => 'Bengali New Year', 'type' => 'executive'],
            ['date' => '2027-05-01', 'bn' => 'মে দিবস', 'en' => 'May Day', 'type' => 'general'],
            ['date' => '2027-05-15', 'bn' => 'ঈদুল আজহার ছুটি', 'en' => 'Eid-ul-Azha holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'azha'],
            ['date' => '2027-05-16', 'bn' => 'ঈদুল আজহার ছুটি', 'en' => 'Eid-ul-Azha holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'azha'],
            ['date' => '2027-05-17', 'bn' => 'ঈদুল আজহা', 'en' => 'Eid-ul-Azha', 'type' => 'general', 'moon' => true, 'eid' => 'azha'],
            ['date' => '2027-05-18', 'bn' => 'ঈদুল আজহার ছুটি', 'en' => 'Eid-ul-Azha holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'azha'],
            ['date' => '2027-05-19', 'bn' => 'ঈদুল আজহার ছুটি', 'en' => 'Eid-ul-Azha holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'azha'],
            ['date' => '2027-05-20', 'bn' => 'বুদ্ধ পূর্ণিমা', 'en' => 'Buddha Purnima', 'type' => 'general'],
            ['date' => '2027-05-20', 'bn' => 'ঈদুল আজহার ছুটি', 'en' => 'Eid-ul-Azha holiday', 'type' => 'executive', 'moon' => true, 'eid' => 'azha'],
            ['date' => '2027-06-16', 'bn' => 'আশুরা', 'en' => 'Ashura', 'type' => 'executive', 'moon' => true],
            ['date' => '2027-08-05', 'bn' => 'জুলাই গণঅভ্যুত্থান দিবস', 'en' => 'July Mass Uprising Day', 'type' => 'general'],
            ['date' => '2027-08-15', 'bn' => 'ঈদে মিলাদুন্নবী (সা.)', 'en' => 'Eid-e-Miladunnabi', 'type' => 'general', 'moon' => true],
            ['date' => '2027-08-25', 'bn' => 'শুভ জন্মাষ্টমী', 'en' => 'Janmashtami', 'type' => 'general'],
            ['date' => '2027-10-09', 'bn' => 'দুর্গাপূজা (নবমী)', 'en' => 'Durga Puja (Nabami)', 'type' => 'executive'],
            ['date' => '2027-10-10', 'bn' => 'দুর্গাপূজা (বিজয়া দশমী)', 'en' => 'Durga Puja (Bijoya Dashami)', 'type' => 'general'],
            ['date' => '2027-11-07', 'bn' => 'জাতীয় বিপ্লব ও সংহতি দিবস', 'en' => 'National Revolution & Solidarity Day', 'type' => 'general'],
            ['date' => '2027-12-16', 'bn' => 'বিজয় দিবস', 'en' => 'Victory Day', 'type' => 'general'],
            ['date' => '2027-12-25', 'bn' => 'যিশুখ্রিস্টের জন্মদিন (বড়দিন)', 'en' => 'Christmas Day', 'type' => 'general'],
        ],
        // Up to three a year, chosen by religion; the gazette gives them without dates here.
        'optional' => [
            ['মুসলিম', 'শবে মেরাজ, ঈদুল ফিতরের পর তৃতীয় দিন, ঈদুল আজহার পর চতুর্থ দিন, আখেরি চাহার শোম্বা ইত্যাদি'],
            ['হিন্দু', 'সরস্বতী পূজা, দোলযাত্রা ইত্যাদি'],
            ['খ্রিস্টান', 'ইংরেজি নববর্ষ ইত্যাদি'],
            ['বৌদ্ধ', 'মাঘী পূর্ণিমা ইত্যাদি'],
        ],
    ],
];
