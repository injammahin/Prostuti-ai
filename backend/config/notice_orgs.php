<?php

/*
|--------------------------------------------------------------------------
| Organisations of the Teletalk job feed
|--------------------------------------------------------------------------
|
| Teletalk short name => [English name, Bangla name, section, high demand]. Used by "php artisan notices:sync-teletalk"
| for the page title ("<Bangla> নিয়োগ বিজ্ঞপ্তি ২০২৬ | <English> Job Circular 2026") and the permanent web address
| ("<english-name>-job-circular-2026"). An organisation that is not listed keeps the name from the feed, gets no Bangla
| name and its section is worked out from the name — add it here once to make its pages better.
|
| Sections: bcs, bank, primary, ntrca, govt, autonomous, others.
|
*/

return [
    'BPSC' => ['BPSC', 'বাংলাদেশ সরকারি কর্ম কমিশন', 'bcs', true],
    'NTRCA' => ['NTRCA', 'এনটিআরসিএ', 'ntrca', true],
    'DPE' => ['Directorate of Primary Education', 'প্রাথমিক শিক্ষা অধিদপ্তর', 'primary', true],
    'BOGMC' => ['Petrobangla', 'পেট্রোবাংলা', 'autonomous', true],
    'BEPZA' => ['BEPZA', 'বেপজা', 'autonomous', true],
    'DGBPO' => ['Bangladesh Post Office', 'ডাক অধিদপ্তর', 'govt', true],
    'BPS' => ['Bangladesh Parliament Secretariat', 'জাতীয় সংসদ সচিবালয়', 'govt', true],
    'DAM' => ['Department of Agricultural Marketing', 'কৃষি বিপণন অধিদপ্তর', 'govt', true],
    'APSCL' => ['Ashuganj Power Station Company', 'আশুগঞ্জ পাওয়ার স্টেশন কোম্পানি', 'autonomous', true],
    'DSCC' => ['Dhaka South City Corporation', 'ঢাকা দক্ষিণ সিটি কর্পোরেশন', 'autonomous', true],
    'DNCC' => ['Dhaka North City Corporation', 'ঢাকা উত্তর সিটি কর্পোরেশন', 'autonomous', true],
    'DMP' => ['Dhaka Metropolitan Police', 'ঢাকা মেট্রোপলিটন পুলিশ', 'govt', true],
    'BPC' => ['Bangladesh Petroleum Corporation', 'বাংলাদেশ পেট্রোলিয়াম কর্পোরেশন', 'autonomous', true],
    'NSD' => ['Department of National Savings', 'জাতীয় সঞ্চয় অধিদপ্তর', 'govt', true],
    'CAG' => ['Office of the Comptroller and Auditor General', 'মহাহিসাব নিরীক্ষক ও নিয়ন্ত্রকের কার্যালয়', 'govt', true],
    'BR' => ['Bangladesh Railway', 'বাংলাদেশ রেলওয়ে', 'govt', true],
    'DGHS' => ['Directorate General of Health Services', 'স্বাস্থ্য অধিদপ্তর', 'govt', true],
    'BPDB' => ['Bangladesh Power Development Board', 'বাংলাদেশ বিদ্যুৎ উন্নয়ন বোর্ড', 'autonomous', true],
    'CSSYLHET' => ['Civil Surgeon Office Sylhet', 'সিভিল সার্জন কার্যালয়, সিলেট', 'govt', true],
    'CSRAJSHAHI' => ['Civil Surgeon Office Rajshahi', 'সিভিল সার্জন কার্যালয়, রাজশাহী', 'govt', false],
    'FRI' => ['Bangladesh Fisheries Research Institute', 'বাংলাদেশ মৎস্য গবেষণা ইনস্টিটিউট', 'autonomous', false],
    'TAX10' => ['Taxes Zone-10 Dhaka', 'কর অঞ্চল-১০, ঢাকা', 'govt', false],
    'TAX14' => ['Taxes Zone-14 Dhaka', 'কর অঞ্চল-১৪, ঢাকা', 'govt', false],
    'TAX15' => ['Taxes Zone-15 Dhaka', 'কর অঞ্চল-১৫, ঢাকা', 'govt', false],
    'TAX17' => ['Taxes Zone-17 Dhaka', 'কর অঞ্চল-১৭, ঢাকা', 'govt', false],
    'TAX18' => ['Taxes Zone-18 Dhaka', 'কর অঞ্চল-১৮, ঢাকা', 'govt', false],
    'TAX24' => ['Taxes Zone-24 Dhaka', 'কর অঞ্চল-২৪, ঢাকা', 'govt', false],
    'CSRAJSHAH' => ['Civil Surgeon Office Rajshahi', 'সিভিল সার্জন কার্যালয়, রাজশাহী', 'govt', false],
    'TAXBOG' => ['Taxes Zone Bogura', 'কর অঞ্চল, বগুড়া', 'govt', false],
    'TAXDIN' => ['Taxes Zone Dinajpur', 'কর অঞ্চল, দিনাজপুর', 'govt', false],
    'BIWTC' => ['BIWTC', 'বিআইডব্লিউটিসি', 'autonomous', false],
    'BHTPA' => ['Bangladesh Hi-Tech Park Authority', 'বাংলাদেশ হাই-টেক পার্ক কর্তৃপক্ষ', 'autonomous', false],
    'AIS' => ['Agriculture Information Service', 'কৃষি তথ্য সার্ভিস', 'govt', false],
    'NACTAR' => ['NACTAR', 'নেকটার', 'govt', false],
    'NACTARS' => ['NACTAR', 'নেকটার', 'govt', false],
    'CCB' => ['Bangladesh Competition Commission', 'বাংলাদেশ প্রতিযোগিতা কমিশন', 'govt', false],
    'TCB' => ['TCB', 'টিসিবি', 'autonomous', false],
    'MOD' => ['Ministry of Defence', 'প্রতিরক্ষা মন্ত্রণালয়', 'govt', false],
    'MODCR' => ['Ministry of Defence Constabulary', 'প্রতিরক্ষা মন্ত্রণালয় কনস্টেবুলারি', 'govt', false],
    'BASB' => ['Bangladesh Armed Services Board', 'বাংলাদেশ সশস্ত্র বাহিনী বোর্ড', 'govt', false],
    'BCSL' => ['Bangladesh Cable Shilpa', 'বাংলাদেশ ক্যাবল শিল্প', 'autonomous', false],
    'DIVCOMBSL' => ['Divisional Commissioner Office Barishal', 'বিভাগীয় কমিশনারের কার্যালয়, বরিশাল', 'govt', false],
    'DCK' => ['Divisional Commissioner Office Khulna', 'বিভাগীয় কমিশনারের কার্যালয়, খুলনা', 'govt', false],
    'ITCNETROKONA' => ['In-Service Training Center Netrokona', 'ইন-সার্ভিস ট্রেনিং সেন্টার, নেত্রকোনা', 'govt', false],
    'DCSIRAJGANJ' => ['DC Office Sirajganj', 'জেলা প্রশাসকের কার্যালয়, সিরাজগঞ্জ', 'govt', false],
    'DCBAGERHAT' => ['DC Office Bagerhat', 'জেলা প্রশাসকের কার্যালয়, বাগেরহাট', 'govt', false],
    'DCJASHORE' => ['DC Office Jashore', 'জেলা প্রশাসকের কার্যালয়, যশোর', 'govt', false],
    'DCKC' => ['DC Office Khagrachhari', 'জেলা প্রশাসকের কার্যালয়, খাগড়াছড়ি', 'govt', false],
    'DCCHANDPUR' => ['DC Office Chandpur', 'জেলা প্রশাসকের কার্যালয়, চাঁদপুর', 'govt', false],
    'DCMAGURA' => ['DC Office Magura', 'জেলা প্রশাসকের কার্যালয়, মাগুরা', 'govt', false],
    'DCRANGAMATI' => ['DC Office Rangamati', 'জেলা প্রশাসকের কার্যালয়, রাঙ্গামাটি', 'govt', false],
    'DCRAJBARI' => ['DC Office Rajbari', 'জেলা প্রশাসকের কার্যালয়, রাজবাড়ী', 'govt', false],
    'DCNOAKHALI' => ['DC Office Noakhali', 'জেলা প্রশাসকের কার্যালয়, নোয়াখালী', 'govt', false],
    'SPOLALMONIRHAT' => ['SP Office Lalmonirhat', 'পুলিশ সুপারের কার্যালয়, লালমনিরহাট', 'govt', false],
    'SPOSHERPUR' => ['SP Office Sherpur', 'পুলিশ সুপারের কার্যালয়, শেরপুর', 'govt', false],
];
