<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Division;
use App\Models\Upazila;
use App\Models\Madrasah;
use Illuminate\Database\Seeder;

/**
 * Draft seed data — the first 20 madrasahs for MadrasaKhoj.
 *
 * Source: ~/workspace/madrasah-directory/research-20-madrasahs.md
 * (9 Dec 2026). Independent sources only (official sites, Wikipedia,
 * BMEB lists, EIIN lists, the madrasahs' own Facebook pages) —
 * NO data taken from Madaris BD.
 *
 * Rules applied here:
 *  - Unverified fields are left NULL (never invented).
 *  - The 3 founding-year conflicts are NOT resolved by picking one side:
 *    founded_year is NULL and the conflict is written in `data_notes`
 *    (Tamirul Millat 1963 vs 1964; Hathazari 1896 vs 1901;
 *    Rahmania 1986 vs 1988). Same for Sylhet Govt Alia's student
 *    count (650 vs 2,500+).
 *  - `verified` is true because each entry was researched from a named
 *    source (shown on the profile as source + last-verified date).
 *    Moin does final confirmation at live time.
 *
 * Coverage: all 8 divisions (Dhaka 6, Chattogram 4, Mymensingh 3,
 * Sylhet 2, Rajshahi 2, Barishal 1, Rangpur 1, Khulna 1) and all
 * 6 types (Alia 9, Qawmi 7, Nurani 1, Hifz 1, Kindergarten 1,
 * Ebtedayee 1).
 */
class MadrasahSeeder extends Seeder
{
    public function run(): void
    {
        $verifiedAt = '2026-12-09';

        // Verified coordinates — ONLY the 17 "sure" rows from
        // ~/workspace/madrasah-directory/research-coordinates.md
        // (9 Dec 2026). Copy the values exactly; the 3 madrasahs
        // NOT listed here (Ar Rayhan, Jamia Islamia Yunusia,
        // Bilchali Ebtedayee) keep NULL coordinates — no guessing,
        // no district-centre pins, no Madaris BD data.
        $coordinates = [
            'jamia-qurania-arabia-lalbagh' => [23.717888, 90.389546, 'Place listing (lalbaghjamia.com)'],
            'government-madrasah-e-alia-dhaka' => [23.7227, 90.3942, 'Wikipedia'],
            'tamirul-millat-kamil-madrasah' => [23.70607, 90.428778, 'Place listing (tamirulmillat.com)'],
            'darunnazat-siddikia-kamil-madrasah' => [23.707597, 90.49811, 'Place listing (dskm.ac.bd)'],
            'jamia-rahmania-arabia' => [23.7575146, 90.3587233, 'Wikipedia'],
            'hathazari-madrasah' => [22.504404, 91.807477, 'Place listing (darululoomhathazari.com)'],
            'patiya-madrasah' => [22.29611, 91.983066, 'Place listing (jamiahislamiahpatiya.com)'],
            'jamea-ahmadia-sunnia-kamil-madrasah' => [22.374923, 91.836793, 'Place listing (jaskm.edu.bd)'],
            'jamia-tawakkulia-renga' => [24.788973, 91.908178, 'Instagram place listing'],
            'sylhet-government-alia-madrasah' => [24.899796, 91.868172, 'Place listing (sylgovaliamadrasa.edu.bd)'],
            'jhalakathi-ns-kamil-madrasah' => [22.658071, 90.195761, 'Wikipedia'],
            'dhap-satgara-baitul-mukarram-kamil-madrasah' => [25.757887, 89.227814, 'Place listing (dsmkmr.edu.bd)'],
            'khulna-alia-kamil-madrasah' => [22.806996, 89.571185, 'Place listing (kakm.edu.bd)'],
            'madinatul-ulum-kamil-madrasah' => [24.370411, 88.623871, 'Place listing (BMEB subdomain)'],
            'jamia-islamia-momenshahi' => [24.74671, 90.409878, 'Instagram place listing'],
            'jamia-mohammadia-tahfijul-quran' => [24.694307, 90.36762, 'Facebook place listing'],
            'markazun-nur-madrasah' => [24.461079, 90.212262, 'Place listing'],
        ];

        $rows = [
            [
                'name' => 'Jamia Qurania Arabia Lalbagh',
                'name_bn' => 'জামিয়া কুরআনিয়া আরাবিয়া লালবাগ',
                'slug' => 'jamia-qurania-arabia-lalbagh',
                'type' => 'qawmi', 'gender' => null, 'level' => 'dawra',
                'address' => 'Shaista Khan Road, Lalbagh, Dhaka',
                'district' => 'dhaka', 'division' => 'dhaka',
                'phone' => '02-9677520', 'email' => 'lalbaghjamia@gmail.com',
                'website' => 'http://www.lalbaghjamia.com/',
                'founded_year' => 1950, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'লালবাগ মাদ্রাসা নামে পরিচিত কওমি জামিয়া। কিন্ডারগার্টেন থেকে স্নাতকোত্তর পর্যন্ত ৭টি বিভাগ, হিফজসহ।',
                'eiin' => null, 'source' => 'Wikipedia / lalbaghjamia.com',
                'data_notes' => null,
            ],
            [
                'name' => 'Government Madrasah-e-Alia',
                'name_bn' => 'সরকারী মাদ্রাসা-ই-আলিয়া',
                'slug' => 'government-madrasah-e-alia-dhaka',
                'type' => 'alia', 'gender' => null, 'level' => null,
                'address' => '1/2 Orphanage Road, Bakshibazar, Dhaka-1211',
                'district' => 'dhaka', 'division' => 'dhaka',
                'phone' => '+880258610577', 'email' => null,
                'website' => 'http://www.dhkgovmalia.edu.bd/',
                'founded_year' => 1780, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'ঢাকার সরকারি আলিয়া মাদ্রাসা।',
                'eiin' => null, 'source' => 'Wikipedia / dhkgovmalia.edu.bd',
                'data_notes' => null,
            ],
            [
                'name' => 'Tamirul Millat Kamil Madrasah',
                'name_bn' => "তা'মীরুল মিল্লাত কামিল মাদরাসা",
                'slug' => 'tamirul-millat-kamil-madrasah',
                'type' => 'alia', 'gender' => null, 'level' => 'kamil',
                'address' => '315, Mirhajirbag, Jatrabari, Dhaka-1204',
                'district' => 'dhaka', 'division' => 'dhaka',
                'phone' => null, 'email' => null,
                'website' => 'https://tamirulmillat.com/',
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'কামিল স্তর পর্যন্ত আলিয়া মাদ্রাসা। মহিলা শাখা আলাদা প্রতিষ্ঠান হিসেবে আছে (মাতুয়াইল, ডেমরা)।',
                'eiin' => null, 'source' => 'FindGlocal / tamirulmillat.com',
                'data_notes' => 'প্রতিষ্ঠার সাল নিয়ে অমিল: ১৯৬৩ বনাম ১৯৬৪ (২০২৫ সালের একটি ভিডিওতে ১৯৬৪ বলা হয়েছে)। মাদ্রাসার কাছ থেকে নিশ্চিত করা বাকি।',
            ],
            [
                'name' => 'Darunnazat Siddikia Kamil Madrasah',
                'name_bn' => 'দারুন্নাজাত সিদ্দীকিয়া কামিল মাদরাসা',
                'slug' => 'darunnazat-siddikia-kamil-madrasah',
                'type' => 'alia', 'gender' => 'both', 'level' => 'kamil',
                'address' => 'Sarulia, Demra, Dhaka',
                'district' => 'dhaka', 'division' => 'dhaka',
                'phone' => null, 'email' => null, 'website' => null,
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'কামিল স্তর পর্যন্ত আলিয়া মাদ্রাসা।',
                'eiin' => '107906', 'source' => 'BMEB EIIN তালিকা / KemonSchool',
                'data_notes' => null,
            ],
            [
                'name' => 'Jamia Rahmania Arabia',
                'name_bn' => 'জামিয়া রাহমানিয়া আরাবিয়া',
                'slug' => 'jamia-rahmania-arabia',
                'type' => 'qawmi', 'gender' => null, 'level' => 'dawra',
                'address' => 'Sat Masjid Road, Mohammadpur, Dhaka-1207',
                'district' => 'dhaka', 'division' => 'dhaka',
                'phone' => null, 'email' => null, 'website' => null,
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'মোহাম্মদপুরের কওমি জামিয়া। দাওরা-ই-হাদিস, ইফতা, তাফসির পর্যন্ত।',
                'eiin' => null, 'source' => 'Wikipedia',
                'data_notes' => 'প্রতিষ্ঠার সাল নিয়ে অমিল: ১৯৮৬ বনাম ১৯৮৮ (উইকিপিডিয়ায় বর্তমান জায়গায় আনুষ্ঠানিকভাবে ১৯৮৮ সালে স্থাপিত লেখা আছে)। মাদ্রাসার কাছ থেকে নিশ্চিত করা বাকি।',
            ],
            [
                'name' => 'Ar Rayhan International Madrasah',
                'name_bn' => 'আর রায়হান ইন্টারন্যাশনাল মাদ্রাসা',
                'slug' => 'ar-rayhan-international-madrasah',
                'type' => 'nurani', 'gender' => 'both', 'level' => null,
                'address' => 'Middle Sanarpar (beside London Market), Siddhirganj, Narayanganj',
                'district' => 'narayanganj', 'division' => 'dhaka',
                'phone' => '+8801725-127422', 'email' => 'admin@arrayhanmadrasah.com',
                'website' => 'https://www.arrayhanmadrasah.com/',
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'নূরানী (৬–৮ বছর), নাজেরা, হিফজুল কুরআন, কিতাব (মাদানী নিসাব)। মেয়েদের আলাদা শাখা আছে।',
                'eiin' => null, 'source' => 'arrayhanmadrasah.com (অফিসিয়াল)',
                'data_notes' => 'দ্বিতীয় ফোন: +8801959-496960',
            ],
            [
                'name' => 'Al-Jamiatul Ahlia Darul Ulum Moinul Islam, Hathazari',
                'name_bn' => 'আল-জামিয়াতুল আহলিয়া দারুল উলূম মুঈনুল ইসলাম, হাটহাজারী',
                'slug' => 'hathazari-madrasah',
                'upazila' => 'chattogram-hathazari',
                'type' => 'qawmi', 'gender' => null, 'level' => 'dawra',
                'address' => 'Hathazari, Chattogram',
                'district' => 'chattogram', 'division' => 'chattogram',
                'phone' => null, 'email' => null, 'website' => null,
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'হাটহাজারী মাদ্রাসা নামে পরিচিত দেশের প্রাচীনতম ও বৃহত্তম দেওবন্দি ধারার কওমি জামিয়া।',
                'eiin' => null, 'source' => 'Wikipedia',
                'data_notes' => 'প্রতিষ্ঠার সাল নিয়ে অমিল: ১৮৯৬ বনাম ১৯০১ (বর্তমান জায়গায় স্থানান্তর ১৯০১ সালে; কিছু উৎসে প্রতিষ্ঠা ১৯০১ লেখা আছে)। মাদ্রাসার কাছ থেকে নিশ্চিত করা বাকি।',
            ],
            [
                'name' => 'Al-Jamiah Al-Islamiah Patiya',
                'name_bn' => 'আল-জামিয়া আল-ইসলামিয়া পটিয়া',
                'slug' => 'patiya-madrasah',
                'upazila' => 'chattogram-patiya',
                'type' => 'qawmi', 'gender' => null, 'level' => 'dawra',
                'address' => 'Patiya, Chattogram (চট্টগ্রাম শহর থেকে প্রায় ২৬ কিমি দক্ষিণ-পূর্বে)',
                'district' => 'chattogram', 'division' => 'chattogram',
                'phone' => null, 'email' => null,
                'website' => 'https://jamiahislamiahpatiya.com/',
                'founded_year' => 1938, 'muhtamim' => null,
                'teachers_count' => 150, 'students_count' => 5000,
                'description' => 'প্রাথমিক থেকে দাওরা-ই-হাদিস পর্যন্ত; বিভাগ: নূরানী, নাজেরা, হিফজ।',
                'eiin' => null, 'source' => 'Wikipedia / jamiahislamiahpatiya.com (অফিসিয়াল)',
                'data_notes' => 'শিক্ষক প্রায় ১৫০, ছাত্র প্রায় ৫,০০০ — অফিসিয়াল সাইট অনুযায়ী।',
            ],
            [
                'name' => 'Jamea Ahmadia Sunnia Kamil Madrasah',
                'name_bn' => 'জামেয়া আহমদিয়া সুন্নিয়া কামিল মাদরাসা',
                'slug' => 'jamea-ahmadia-sunnia-kamil-madrasah',
                'type' => 'alia', 'gender' => null, 'level' => 'kamil',
                'address' => 'Sholashahar, Post: Chandgaon-4212, Panchlaish, Chattogram',
                'district' => 'chattogram', 'division' => 'chattogram',
                'phone' => '02334455476 / 01309-104702',
                'email' => 'jasactg@gmail.com / jaskmctg@gmail.com',
                'website' => 'https://www.jaskm.edu.bd/',
                'founded_year' => 1954, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'এবতেদায়ী থেকে কামিল পর্যন্ত আলিয়া মাদ্রাসা।',
                'eiin' => '104702', 'source' => 'Wikipedia / jaskm.edu.bd (অফিসিয়াল)',
                'data_notes' => null,
            ],
            [
                'name' => 'Jamia Islamia Yunusia',
                'name_bn' => 'জামেয়া ইসলামিয়া ইউনুছিয়া',
                'slug' => 'jamia-islamia-yunusia',
                'upazila' => 'brahmanbaria-brahmanbaria-sadar',
                'type' => 'qawmi', 'gender' => null, 'level' => 'dawra',
                'address' => 'Paikpara, Brahmanbaria',
                'district' => 'brahmanbaria', 'division' => 'chattogram',
                'phone' => '01712023673', 'email' => null, 'website' => null,
                'founded_year' => 1914, 'muhtamim' => 'Mufti Mubarakullah',
                'teachers_count' => null, 'students_count' => null,
                'description' => 'ব্রাহ্মণবাড়িয়ার কওমি জামিয়া। দাওরা (মাস্টার্স সমমান) পর্যন্ত।',
                'eiin' => null, 'source' => 'Wikipedia / Education Center Bangladesh',
                'data_notes' => null,
            ],
            [
                'name' => 'Jamia Tawakkulia Renga Madrasah',
                'name_bn' => 'জামিয়া তাওয়াক্কুলিয়া রেঙ্গা',
                'slug' => 'jamia-tawakkulia-renga',
                'upazila' => 'sylhet-dakshin-surma',
                'type' => 'qawmi', 'gender' => null, 'level' => 'dawra',
                'address' => 'Renga, Mogla Bazar, South Surma, Sylhet',
                'district' => 'sylhet', 'division' => 'sylhet',
                'phone' => null, 'email' => null,
                'website' => 'https://rengamadrasah.com/',
                'founded_year' => 1919, 'muhtamim' => null,
                'teachers_count' => 42, 'students_count' => 1500,
                'description' => 'রেঙ্গা মাদ্রাসা নামে পরিচিত। প্রাথমিক থেকে স্নাতকোত্তর পর্যন্ত কওমি জামিয়া।',
                'eiin' => null, 'source' => 'Wikipedia / rengamadrasah.com',
                'data_notes' => 'ছাত্র প্রায় ১,৫০০ ও শিক্ষক/কর্মচারী ৪২ — ২০১৫ সালের হিসাব। ফোন (সিলেট ডিরেক্টরি তালিকায় +8808212878027) অফিসিয়াল সাইট থেকে যাচাই হয়নি বলে বসানো হয়নি।',
            ],
            [
                'name' => 'Sylhet Government Alia Madrasah',
                'name_bn' => 'সিলেট সরকারী আলিয়া মাদ্রাসা',
                'slug' => 'sylhet-government-alia-madrasah',
                'upazila' => 'sylhet-sylhet-sadar',
                'type' => 'alia', 'gender' => null, 'level' => 'kamil',
                'address' => 'Chawhatta, Sylhet',
                'district' => 'sylhet', 'division' => 'sylhet',
                'phone' => null, 'email' => null, 'website' => null,
                'founded_year' => 1913, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'সরকার পরিচালিত কামিল স্তরের আলিয়া মাদ্রাসা। দাখিল থেকে কামিল/স্নাতকোত্তর পর্যন্ত। ১৯৩৫ সালে প্রথম কামিল মর্যাদা পায়।',
                'eiin' => '130439', 'source' => 'Wikipedia',
                'data_notes' => 'ছাত্র সংখ্যায় অমিল: উইকিপিডিয়ায় ৬৫০, ২০২৫ সালের সংবাদে ২,৫০০+। তাই সংখ্যাটা খালি রাখা হয়েছে।',
            ],
            [
                'name' => 'Jhalakathi N. S. Kamil Madrasah',
                'name_bn' => 'ঝালকাঠি এন এস কামিল মাদ্রাসা',
                'slug' => 'jhalakathi-ns-kamil-madrasah',
                'upazila' => 'jhalokati-jhalokati-sadar',
                'type' => 'alia', 'gender' => 'boys', 'level' => 'kamil',
                'address' => 'Basanda, Jhalokathi',
                'district' => 'jhalokati', 'division' => 'barishal',
                'phone' => null, 'email' => null, 'website' => null,
                'founded_year' => 1950, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => 7000,
                'description' => 'দাখিল, আলিম, ফাজিল, কামিল স্তরের আলিয়া মাদ্রাসা।',
                'eiin' => '101688', 'source' => 'Wikipedia / EIIN তালিকা',
                'data_notes' => 'ছাত্র প্রায় ৭,০০০ — উইকিপিডিয়া অনুযায়ী। ফোন (ফেসবুক মন্তব্যে পাওয়া উপাধ্যক্ষের নম্বর) অফিসিয়ালভাবে যাচাই হয়নি বলে বসানো হয়নি।',
            ],
            [
                'name' => 'Dhap Satgara Baitul Mukarram Kamil Madrasah',
                'name_bn' => 'ধাপ-সাতগাড়া বাইতুল মুকাররম কামিল মাদ্রাসা',
                'slug' => 'dhap-satgara-baitul-mukarram-kamil-madrasah',
                'upazila' => 'rangpur-rangpur-sadar',
                'type' => 'alia', 'gender' => null, 'level' => 'kamil',
                'address' => 'Rangpur Sadar, Rangpur',
                'district' => 'rangpur', 'division' => 'rangpur',
                'phone' => null, 'email' => null, 'website' => null,
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'কামিল স্তর পর্যন্ত আলিয়া মাদ্রাসা।',
                'eiin' => '127450', 'source' => 'BMEB EIIN তালিকা',
                'data_notes' => null,
            ],
            [
                'name' => 'Khulna Alia Kamil Madrasah',
                'name_bn' => 'খুলনা আলিয়া কামিল মাদ্রাসা',
                'slug' => 'khulna-alia-kamil-madrasah',
                'type' => 'alia', 'gender' => 'boys', 'level' => 'kamil',
                'address' => '88 Khan Jahan Ali Road, Khulna Sadar, Khulna',
                'district' => 'khulna', 'division' => 'khulna',
                'phone' => null, 'email' => null,
                'website' => 'http://kakm.edu.bd/',
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'কামিল স্তর পর্যন্ত আলিয়া মাদ্রাসা।',
                'eiin' => '117162', 'source' => 'EIIN তালিকা / kakm.edu.bd',
                'data_notes' => 'ফোন ডিরেক্টরি তালিকায় আছে, অফিসিয়ালভাবে যাচাই হয়নি বলে বসানো হয়নি।',
            ],
            [
                'name' => 'Madinatul Ulum Kamil Madrasah',
                'name_bn' => 'মাদিনাতুল উলুম কামিল মাদ্রাসা',
                'slug' => 'madinatul-ulum-kamil-madrasah',
                'type' => 'alia', 'gender' => 'both', 'level' => 'kamil',
                'address' => 'Upor Vadra, Boalia, Rajshahi',
                'district' => 'rajshahi', 'division' => 'rajshahi',
                'phone' => '+880721751138', 'email' => null,
                'website' => 'http://126477.ebmeb.gov.bd/',
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'কামিল স্তর পর্যন্ত আলিয়া মাদ্রাসা।',
                'eiin' => '126477', 'source' => 'BMEB (126477.ebmeb.gov.bd) / EIIN তালিকা',
                'data_notes' => null,
            ],
            [
                'name' => 'Bilchali Swatva Ebtedayee Madrasa',
                'name_bn' => 'বিলচালি স্বতন্ত্র ইবতেদায়ী মাদ্রাসা',
                'slug' => 'bilchali-ebtedayee-madrasa',
                'upazila' => 'natore-natore-sadar',
                'type' => 'ebtedayee', 'gender' => null, 'level' => 'ebtedayee',
                'address' => 'Sadar, Natore',
                'district' => 'natore', 'division' => 'rajshahi',
                'phone' => null, 'email' => null, 'website' => null,
                'founded_year' => null, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'স্বতন্ত্র ইবতেদায়ী মাদ্রাসা।',
                'eiin' => null, 'source' => 'BMEB অনুমোদন নথি (৪ ডিসেম্বর ২০২৫)',
                'data_notes' => '৪ ডিসেম্বর ২০২৫ তারিখের BMEB নথিতে ৪১টি স্বতন্ত্র ইবতেদায়ী মাদ্রাসাকে স্থাপনের অনুমতি দেওয়া হয় — এই মাদ্রাসাটি সেই তালিকার ১ নম্বর। অনুমতি মানেই পাঠদানের অনুমোদন নয় (নথিতে শর্ত লেখা আছে)।',
            ],
            [
                'name' => 'Al-Jamiatul Islamia, Momenshahi',
                'name_bn' => 'আল-জামিয়াতুল ইসলামিয়া, মোমেনশাহী',
                'slug' => 'jamia-islamia-momenshahi',
                'upazila' => 'mymensingh-mymensingh-sadar',
                'type' => 'qawmi', 'gender' => null, 'level' => null,
                'address' => 'Charpara, Kristopur Road, Mymensingh Sadar',
                'district' => 'mymensingh', 'division' => 'mymensingh',
                'phone' => '01715-291094', 'email' => null, 'website' => null,
                'founded_year' => 1942, 'muhtamim' => 'Anwarul Haque',
                'teachers_count' => null, 'students_count' => null,
                'description' => 'জামিয়া ইসলামিয়া মোমেনশাহী — ময়মনসিংহের কওমি মাদ্রাসা।',
                'eiin' => null, 'source' => 'Education Center Bangladesh',
                'data_notes' => 'মুহতামিমের ঘরে মহাপরিচালকের নাম বসানো হয়েছে (Education Center Bangladesh অনুযায়ী)।',
            ],
            [
                'name' => 'Jamia Mohammadia Tahfijul Quran Madrasa',
                'name_bn' => 'জামিয়া মোহাম্মাদিয়া তাহফিজুল কোরআন মাদরাসা',
                'slug' => 'jamia-mohammadia-tahfijul-quran',
                'upazila' => 'mymensingh-mymensingh-sadar',
                'type' => 'hifz', 'gender' => null, 'level' => 'hifz',
                'address' => 'Sotiar par, Ghagra, Gopal nagar, Mymensingh Sadar',
                'district' => 'mymensingh', 'division' => 'mymensingh',
                'phone' => '01746-371530', 'email' => 'jmtahfijul.quran@gmail.com',
                'website' => null,
                'founded_year' => 2019, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'নূরানী, নাজেরা, হিফজ বিভাগের মাদ্রাসা।',
                'eiin' => null, 'source' => 'Education Center Bangladesh / নিজের ফেসবুক পেজ',
                'data_notes' => 'ফেসবুক: facebook.com/tahfijul.quran.madrasa',
            ],
            [
                'name' => 'Markazun-Nur Madrasah o Kindergarten',
                'name_bn' => 'মারকাযুন-নূর মাদ্রাসা ও কিন্ডারগার্টেন',
                'slug' => 'markazun-nur-madrasah',
                'upazila' => 'mymensingh-fulbaria',
                'type' => 'kindergarten', 'gender' => 'girls', 'level' => null,
                'address' => 'Keranichala, Kahalgaon, Fulbaria, Mymensingh',
                'district' => 'mymensingh', 'division' => 'mymensingh',
                'phone' => '0186261243, 01775864306',
                'email' => 'markazunnur@gmail.com',
                'website' => 'https://markazunnoor.pages.dev/',
                'founded_year' => 2025, 'muhtamim' => null,
                'teachers_count' => null, 'students_count' => null,
                'description' => 'নূরানী কিন্ডারগার্টেন (৪–৮ বছর, প্লে–কেজি, ইকরা বোর্ড), কিতাব বিভাগ — মেয়েদের (৮+ বছর, ১ম–৩য় শ্রেণি, বেফাক বোর্ড), হিফয (ন্যূনতম ৫ পারা)।',
                'eiin' => null, 'source' => 'markazunnoor.pages.dev (অফিসিয়াল, সরাসরি যাচাই)',
                'data_notes' => 'লিঙ্গ "মেয়ে" কিতাব বিভাগের জন্য; নূরানী কিন্ডারগার্টেনের লিঙ্গ উৎসে আলাদা করে লেখা নেই।',
            ],
        ];

        foreach ($rows as $row) {
            $district = District::where('slug', $row['district'])->firstOrFail();
            $division = Division::where('slug', $row['division'])->firstOrFail();
            // Only the 11 madrasahs whose upazila is confidently known
            // from their verified address get an upazila; the rest
            // stay null (Dhaka-city thanas are not upazilas).
            $upazilaId = isset($row['upazila'])
                ? Upazila::where('slug', $row['upazila'])->firstOrFail()->id
                : null;

            Madrasah::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'name_bn' => $row['name_bn'],
                    'type' => $row['type'],
                    'gender' => $row['gender'], // null stays null — never guess gender
                    'level' => $row['level'],
                    'residential' => false,
                    'admission_open' => false,
                    'address' => $row['address'],
                    'district_id' => $district->id,
                    'upazila_id' => $upazilaId,
                    'division_id' => $division->id,
                    'phone' => $row['phone'],
                    'email' => $row['email'],
                    'website' => $row['website'],
                    'founded_year' => $row['founded_year'],
                    'muhtamim' => $row['muhtamim'],
                    'teachers_count' => $row['teachers_count'],
                    'students_count' => $row['students_count'],
                    'description' => $row['description'],
                    'verified' => true,
                    'eiin' => $row['eiin'],
                    'source' => $row['source'],
                    'last_verified_at' => $verifiedAt,
                    'data_notes' => $row['data_notes'],
                    // Coordinates only for the 17 verified rows above;
                    // the other 3 stay NULL.
                    'latitude' => $coordinates[$row['slug']][0] ?? null,
                    'longitude' => $coordinates[$row['slug']][1] ?? null,
                    'coordinates_source' => $coordinates[$row['slug']][2] ?? null,
                ]
            );
        }
    }
}
