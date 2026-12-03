<?php

use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NOTICES = [
        [
            'slug' => 'du-admission-circular-2026-27',
            'title' => 'Dhaka University (DU) Undergraduate Admission 2026-27 Schedule',
            'title_bn' => 'ঢাকা বিশ্ববিদ্যালয় (ঢাবি) স্নাতক ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি ও সময়সূচি',
            'org' => 'University of Dhaka',
            'org_bn' => 'ঢাকা বিশ্ববিদ্যালয়',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'https://admission.eis.du.ac.bd',
            'exam_date' => '2026-12-12',
            'summary' => 'DU 2026-27 unit test dates: IBA (5 Dec), Science (12 Dec), Arts/Law/SocSci (19 Dec), Fine Arts (22 Dec), Business (26 Dec).',
            'summary_bn' => 'ঢাবি ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ: আইবিএ ৫ ডিসেম্বর, বিজ্ঞান ১২ ডিসেম্বর, কলা ও সামাজিক ১৯ ডিসেম্বর, চারুকলা ২২ ডিসেম্বর এবং ব্যবসায় শিক্ষা ২৬ ডিসেম্বর।',
            'meta_description' => 'ঢাকা বিশ্ববিদ্যালয় (DU) ২০২৬-২৭ ভর্তি পরীক্ষার ইউনিটভিত্তিক তারিখ, আবেদন তথ্য ও বিগত প্রশ্ন অনুশীলন।',
        ],
        [
            'slug' => 'ru-admission-circular-2026-27',
            'title' => 'Rajshahi University (RU) Admission 2026-27 Exam Schedule',
            'title_bn' => 'রাজশাহী বিশ্ববিদ্যালয় (রাবি) ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি ও তারিখ',
            'org' => 'University of Rajshahi',
            'org_bn' => 'রাজশাহী বিশ্ববিদ্যালয়',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'http://admission.ru.ac.bd',
            'exam_date' => '2027-02-12',
            'summary' => 'RU 2026-27 admission tests rescheduled to February 2027: B unit (12 Feb), C unit (13 Feb), A unit (20 Feb).',
            'summary_bn' => 'রাবি ২০২৬-২৭ ভর্তি পরীক্ষা ফেব্রুয়ারি ২০২৭-এ অনুষ্ঠিত হবে: বি ইউনিট ১২ ফেব্রুয়ারি, সি ইউনিট ১৩ ফেব্রুয়ারি এবং এ ইউনিট ২০ ফেব্রুয়ারি।',
            'meta_description' => 'রাজশাহী বিশ্ববিদ্যালয় (RU) ২০২৬-২৭ এ, বি ও সি ইউনিটের ভর্তি পরীক্ষার তারিখ ও তথ্য।',
        ],
        [
            'slug' => 'ju-admission-circular-2026-27',
            'title' => 'Jahangirnagar University (JU) Admission 2026-27 Updates & Units',
            'title_bn' => 'জাহাঙ্গীরনগর বিশ্ববিদ্যালয় (জাবি) ভর্তি ২০২৬-২৭ ইউনিট ও তথ্য',
            'org' => 'Jahangirnagar University',
            'org_bn' => 'জাহাঙ্গীরনগর বিশ্ববিদ্যালয়',
            'type' => 'circular',
            'status' => 'open',
            'url' => 'https://ju-admission.org',
            'exam_date' => null,
            'summary' => 'JU faculty-based units (A, B, C, D, E) admission circular and preparation updates for 2026-27.',
            'summary_bn' => 'জাহাঙ্গীরনগর বিশ্ববিদ্যালয়ের অনুষদভিত্তিক A, B, C, D ও E ইউনিট ভর্তি ২০২৬-২৭-এর সর্বশেষ তথ্য ও প্রস্তুতি।',
            'meta_description' => 'জাহাঙ্গীরনগর বিশ্ববিদ্যালয় (JU) ২০২৬-২৭ ভর্তি পরীক্ষার ইউনিট ও আবেদন নির্দেশিকা।',
        ],
        [
            'slug' => 'jnu-admission-circular-2026-27',
            'title' => 'Jagannath University (JnU) Own Admission Test 2026-27',
            'title_bn' => 'জগন্নাথ বিশ্ববিদ্যালয় (জবি) নিজস্ব ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি',
            'org' => 'Jagannath University',
            'org_bn' => 'জগন্নাথ বিশ্ববিদ্যালয়',
            'type' => 'circular',
            'status' => 'open',
            'url' => 'https://jnu.ac.bd',
            'exam_date' => '2027-01-01',
            'summary' => 'Jagannath University conducts its own admission test for A, B, C, D and E units.',
            'summary_bn' => 'জগন্নাথ বিশ্ববিদ্যালয় নিজস্ব পদ্ধতিতে এ, বি, সি, ডি ও ই ইউনিটের ভর্তি পরীক্ষা গ্রহণ করবে।',
            'meta_description' => 'জগন্নাথ বিশ্ববিদ্যালয় (JnU) ২০২৬-২৭ নিজস্ব ভর্তি পরীক্ষার বিজ্ঞপ্তি ও ইউনিটভিত্তিক তথ্য।',
        ],
        [
            'slug' => 'cu-admission-circular-2026-27',
            'title' => 'Chittagong University (CU) Admission 2026-27 Units & Dates',
            'title_bn' => 'চট্টগ্রাম বিশ্ববিদ্যালয় (চবি) ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি ও সময়সূচি',
            'org' => 'University of Chittagong',
            'org_bn' => 'চট্টগ্রাম বিশ্ববিদ্যালয়',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'https://admission.cu.ac.bd',
            'exam_date' => '2027-01-29',
            'summary' => 'Chittagong University A, B, B1, B2, C, D and D1 unit admission schedule and preparation resources.',
            'summary_bn' => 'চট্টগ্রাম বিশ্ববিদ্যালয়ের এ, বি, সি ও ডি ইউনিট ভর্তি পরীক্ষা ২০২৬-২৭-এর তারিখ ও প্রস্তুতি তথ্য।',
            'meta_description' => 'চট্টগ্রাম বিশ্ববিদ্যালয় (CU) ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ, ইউনিট ও যোগ্যতা।',
        ],
        [
            'slug' => 'ku-admission-circular-2026-27',
            'title' => 'Khulna University (KU) Admission 2026-27 Schedule & Units',
            'title_bn' => 'খুলনা বিশ্ববিদ্যালয় (খুবি) ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি ও তারিখ',
            'org' => 'Khulna University',
            'org_bn' => 'খুলনা বিশ্ববিদ্যালয়',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'https://ku.ac.bd',
            'exam_date' => '2027-02-05',
            'summary' => 'Khulna University admission test updates for A, B, C and D units.',
            'summary_bn' => 'খুলনা বিশ্ববিদ্যালয়ের এ, বি, সি ও ডি ইউনিটের ২০২৬-২৭ ভর্তি পরীক্ষার সময়সূচি ও নির্দেশিকা।',
            'meta_description' => 'খুলনা বিশ্ববিদ্যালয় (KU) ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ ও ইউনিট তথ্য।',
        ],
        [
            'slug' => 'buet-admission-circular-2026-27',
            'title' => 'BUET Undergraduate Admission 2026-27 Circular & Exam Date',
            'title_bn' => 'বুয়েট (BUET) স্নাতক ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি ও তারিখ',
            'org' => 'BUET',
            'org_bn' => 'বাংলাদেশ প্রকৌশল বিশ্ববিদ্যালয় (বুয়েট)',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'https://ugadmission.buet.ac.bd',
            'exam_date' => '2027-04-16',
            'summary' => 'BUET Engineering and Architecture preliminary and written admission test updates for 2026-27.',
            'summary_bn' => 'বুয়েট ইঞ্জিনিয়ারিং ও আর্কিটেকচার ২০২৬-২৭ প্রিলিমিনারি ও লিখিত ভর্তি পরীক্ষার তথ্য।',
            'meta_description' => 'বুয়েট (BUET) ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ, যোগ্যতা ও বিগত প্রশ্ন।',
        ],
        [
            'slug' => 'kuet-admission-circular-2026-27',
            'title' => 'KUET Undergraduate Admission 2026-27 Schedule',
            'title_bn' => 'খুলনা প্রকৌশল ও প্রযুক্তি বিশ্ববিদ্যালয় (কুয়েট) ভর্তি ২০২৬-২৭',
            'org' => 'KUET',
            'org_bn' => 'কুয়েট (KUET)',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'https://admission.kuet.ac.bd',
            'exam_date' => '2027-04-08',
            'summary' => 'KUET Engineering undergraduate admission circular and exam date for 2026-27.',
            'summary_bn' => 'কুয়েট (KUET) স্নাতক প্রকৌশল ভর্তি ২০২৬-২৭ পরীক্ষার তারিখ ও আবেদন তথ্য।',
            'meta_description' => 'কুয়েট (KUET) ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ ও বিগত প্রশ্ন সমাধান।',
        ],
        [
            'slug' => 'ruet-admission-circular-2026-27',
            'title' => 'RUET Undergraduate Admission 2026-27 Circular',
            'title_bn' => 'রাজশাহী প্রকৌশল ও প্রযুক্তি বিশ্ববিদ্যালয় (রুয়েট) ভর্তি ২০২৬-২৭',
            'org' => 'RUET',
            'org_bn' => 'রুয়েট (RUET)',
            'type' => 'circular',
            'status' => 'open',
            'url' => 'https://admission.ruet.ac.bd',
            'exam_date' => null,
            'summary' => 'RUET Engineering admission circular updates and previous question bank.',
            'summary_bn' => 'রুয়েট (RUET) স্নাতক ভর্তি ২০২৬-২৭ বিজ্ঞপ্তি ও বিগত বছরের প্রশ্ন অনুশীলন।',
            'meta_description' => 'রুয়েট (RUET) ২০২৬-২৭ ভর্তি পরীক্ষার বিজ্ঞপ্তি ও বিগত প্রশ্ন।',
        ],
        [
            'slug' => 'mist-admission-circular-2026-27',
            'title' => 'MIST Undergraduate Admission 2026-27 Exam Schedule',
            'title_bn' => 'মিলিটারি ইনস্টিটিউট অব সায়েন্স অ্যান্ড টেকনোলজি (MIST) ভর্তি ২০২৬-২৭',
            'org' => 'MIST',
            'org_bn' => 'এমআইএসটি (MIST)',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'https://admission.mist.ac.bd',
            'exam_date' => '2026-12-18',
            'summary' => 'MIST A, B and C unit engineering & architecture admission test schedule.',
            'summary_bn' => 'MIST-এর এ, বি ও সি ইউনিট ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ ও নির্দেশিকা।',
            'meta_description' => 'MIST ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ, সিলেবাস ও প্রস্তুতি।',
        ],
        [
            'slug' => 'gst-cluster-admission-circular-2026-27',
            'title' => 'GST Cluster (20 Universities) Admission 2026-27 Schedule',
            'title_bn' => 'জিএসটি (GST) গুচ্ছ ২০ বিশ্ববিদ্যালয় ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি',
            'org' => 'GST Admission',
            'org_bn' => 'জিএসটি গুচ্ছ ভর্তি কমিটি',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'https://gstadmission.ac.bd',
            'exam_date' => '2027-03-19',
            'summary' => 'GST combined admission test for 20 general, science and technology universities (A, B, C, D units).',
            'summary_bn' => '২০টি সাধারণ, বিজ্ঞান ও প্রযুক্তি বিশ্ববিদ্যালয়ের সমন্বিত জিএসটি গুচ্ছ ২০২৬-২৭ ভর্তি পরীক্ষার তথ্য।',
            'meta_description' => 'জিএসটি (GST) গুচ্ছ ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ, ২০ বিশ্ববিদ্যালয়ের তালিকা ও প্রশ্নব্যাংক।',
        ],
        [
            'slug' => 'agri-cluster-admission-circular-2026-27',
            'title' => 'Agricultural Universities Cluster (9 Universities) Admission 2026-27',
            'title_bn' => 'কৃষি গুচ্ছ ৯ বিশ্ববিদ্যালয় ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি',
            'org' => 'Agri Cluster Admission',
            'org_bn' => 'কৃষি গুচ্ছ ভর্তি কমিটি',
            'type' => 'schedule',
            'status' => 'exam',
            'url' => 'https://acas.edu.bd',
            'exam_date' => '2027-01-02',
            'summary' => 'Combined admission test schedule for 9 public agricultural universities in Bangladesh.',
            'summary_bn' => 'বাংলাদেশের ৯টি সরকারি কৃষি বিশ্ববিদ্যালয়ের সমন্বিত ভর্তি পরীক্ষা ২০২৬-২৭-এর তারিখ ও তথ্য।',
            'meta_description' => 'কৃষি গুচ্ছ ২০২৬-২৭ ভর্তি পরীক্ষার তারিখ, নম্বর বণ্টন ও বিগত প্রশ্ন।',
        ],
        [
            'slug' => 'medical-mbbs-bds-admission-circular-2026-27',
            'title' => 'Medical & Dental (MBBS/BDS) Admission Test 2026-27 Circular',
            'title_bn' => 'মেডিকেল ও ডেন্টাল (MBBS/BDS) ভর্তি পরীক্ষা ২০২৬-২৭ বিজ্ঞপ্তি',
            'org' => 'DGME',
            'org_bn' => 'স্বাস্থ্য শিক্ষা অধিদপ্তর (DGME)',
            'type' => 'circular',
            'status' => 'open',
            'url' => 'https://dgme.gov.bd',
            'exam_date' => null,
            'summary' => 'MBBS and BDS public & private medical college admission circular, GPA requirements and syllabus.',
            'summary_bn' => 'সরকারি ও বেসরকারি মেডিকেল ও ডেন্টাল কলেজ (MBBS/BDS) ২০২৬-২৭ ভর্তি পরীক্ষার তথ্য ও প্রস্তুতি।',
            'meta_description' => 'মেডিকেল (MBBS) ও ডেন্টাল (BDS) ২০২৬-২৭ ভর্তি বিজ্ঞপ্তি, যোগ্যতা ও বিগত প্রশ্ন।',
        ],
    ];

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $now = now();
        $today = $now->toDateString();

        foreach (self::NOTICES as $n) {
            DB::table('notices')->updateOrInsert(
                ['slug' => $n['slug']],
                [
                    'title' => $n['title'],
                    'title_bn' => $n['title_bn'],
                    'org' => $n['org'],
                    'org_bn' => $n['org_bn'],
                    'type' => $n['type'],
                    'category' => 'admission',
                    'status' => $n['status'],
                    'summary' => $n['summary'],
                    'summary_bn' => $n['summary_bn'],
                    'meta_description' => $n['meta_description'],
                    'url' => $n['url'],
                    'apply_url' => $n['url'],
                    'published_on' => $today,
                    'exam_date' => $n['exam_date'],
                    'verified_on' => $today,
                    'is_published' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        PageShell::refresh();
    }

    public function down(): void
    {
        DB::table('notices')->whereIn('slug', array_column(self::NOTICES, 'slug'))->delete();
    }
};
