<?php

/*
 * Static page content (Privacy Policy + About). Full English
 * translation of lang/bn/pages.php — same keys, same section order.
 */

return [
    'contact' => [
        'title' => 'Contact',
        'hero_title' => 'Contact us',
        'hero_text' => 'Contact us with questions, corrections or suggestions. We value your cooperation.',
        'email_card' => 'Email us',
        'copy' => 'Copy',
        'copied' => 'Copied',
        'facebook_card' => 'Facebook page',
        'facebook_btn' => 'Contact on Facebook',
        'quick_submit' => 'Submit a madrasah',
        'quick_submit_text' => 'Submit your madrasah if it is not listed yet.',
        'quick_claim' => 'Claim a madrasah profile',
        'quick_claim_text' => 'If you represent a listed madrasah, claim its profile.',
        'form_title' => 'Send us a message',
        'form_text' => 'Share your feedback, questions or suggestions.',
        'form_email' => 'Email',
        'form_subject' => 'Subject',
        'form_name_ph' => 'Enter your full name',
        'form_email_ph' => 'you@example.com',
        'form_subject_ph' => 'What is this about?',
        'form_message_ph' => 'Write your message in detail…',
        'form_send_btn' => 'Send message',
        'topics_title' => 'What can you contact us about?',
        'topics' => ['Correcting madrasah information', 'Listing a new madrasah', 'Help with claiming a profile', 'Reporting a website error or problem', 'General questions and suggestions'],
        'meta_description' => 'Contact MadrasaKhoj — email, Facebook page, and links to submit or claim a madrasah profile.',
        'intro' => 'Contact us with questions, corrections or suggestions. We usually reply within 1-2 working days.',
        'email_heading' => 'Email',
        'support_label' => 'General support',
        'admin_label' => 'Administrative matters',
        'facebook_heading' => 'Facebook',
        'facebook_text' => 'You can message our Facebook page:',
        'quick_heading' => 'Quick links',
        'submit_text' => 'Submit your madrasah if it is not listed yet',
        'form_heading' => 'Send a message',
        'form_name' => 'Your name',
        'form_contact' => 'Phone or email',
        'form_message' => 'Message',
        'form_send' => 'Send',
        'sent' => 'Thank you! Your message has been sent.',
        'claim_text' => 'If you represent a listed madrasah, claim its profile from the claim button on the profile page',
    ],
    'privacy' => [
        'title' => 'Privacy Policy',
        'meta_description' => 'What data MadrasaKhoj collects, how it uses cookies, and how to ask for your information to be corrected or deleted.',
        'updated' => 'Last updated: 11 December 2026',
        'intro' => [
            'MadrasaKhoj is a verified directory of madrasahs in Bangladesh. This policy explains what information the site collects from you, why it collects it, and what is done with it.',
        ],
        'sections' => [
            [
                'heading' => 'What data we collect',
                'paragraphs' => [
                    'When you register as a representative, we collect your name, email address and password, along with the madrasah information you enter yourself — its name, type, district, upazila and union, address, phone number, email and website. Your madrasah information is not published until an admin approves it.',
                    'When you submit a madrasah, write a review or apply for a job, we collect only what you type in the form — your name, phone number, comment or message. Reviews are checked by an admin before they are published; reviews do not ask for a phone number.',
                    'We keep two counts in our own database: how many times a madrasah profile has been viewed, and how many times its phone, email or website links have been clicked. Each is counted at most once per session, and search-engine bots are not counted. These counts carry no identity — only totals.',
                    'Admin login attempts, successful and failed, are logged with the IP address for security. Passwords are never logged.',
                ],
            ],
            [
                'heading' => 'Cookies',
                'paragraphs' => [
                    'Session cookie: keeps you logged in. It lasts at most 120 minutes, can only be read by this site (HttpOnly) and is SameSite=Lax.',
                    'Language cookie: remembers whether you chose Bengali or English. It lasts one year.',
                    'Favorites cookie: lets you save favourite madrasahs without an account. It holds only a list of madrasah IDs — at most 100 — and no personal information. The cookie is encrypted and HttpOnly, so it stays in your own browser.',
                    'As a progressive web app (PWA), the site caches some pages and images on your device so it can be opened offline. That cache stays on your device.',
                ],
            ],
            [
                'heading' => 'Third-party services',
                'paragraphs' => [
                    'For Bengali fonts, your browser contacts Google Fonts (the stylesheet from fonts.googleapis.com, font files from fonts.gstatic.com). For map tiles, it contacts OpenStreetMap (tile.openstreetmap.org). These requests send your IP address and general browser information to those services — as happens whenever any website loads a font or an image.',
                    'This site does not use Google Analytics or any other analytics service. Your browsing behaviour is not sent to any third party.',
                ],
            ],
            [
                'heading' => 'Future advertising',
                'paragraphs' => [
                    'This site currently shows no advertising. In the future, advertising may be shown through Google AdSense. Google and its advertising partners may then use cookies to show ads based on your previous visits to this and other websites. If you want to turn off personalised advertising, you can do so on Google\'s Ads Settings page (adssettings.google.com).',
                ],
            ],
            [
                'heading' => 'Keeping, correcting and deleting data',
                'paragraphs' => [
                    'Your information is kept only as long as it is needed for the purposes above. If a representative\'s account or madrasah information is wrong, representatives can send a correction request themselves, and an admin approves it after checking.',
                    'If you want your personal information corrected or deleted, contact the admin at the address below. The admin will check your request and act on it.',
                ],
            ],
            [
                'heading' => 'Children\'s data',
                'paragraphs' => [
                    'This site does not knowingly collect personal information directly from children. Accounts are only for adult representatives of madrasahs. If a child\'s information was submitted by mistake, tell the admin and it will be deleted.',
                ],
            ],
            [
                'heading' => 'Changes to this policy',
                'paragraphs' => [
                    'If this policy changes, it will be updated here, and the last-updated date at the top will show it. If you keep using the site after a change, that means you accept the new policy.',
                ],
            ],
            [
                'heading' => 'Contact',
                'paragraphs' => [
                    'For any question or request about privacy, contact us at: admin@madrasakhoj.com.',
                ],
            ],
        ],
    ],

    'about' => [
        'title' => 'About Us',
        'meta_description' => 'What MadrasaKhoj is, why this directory exists, how information is verified, and what you can do on the site.',
        'intro' => [
            'MadrasaKhoj is a verified directory of madrasahs in Bangladesh — addresses, contacts, admissions and job information in one place.',
        ],
        'sections' => [
            [
                'heading' => 'What is MadrasaKhoj',
                'paragraphs' => [
                    'MadrasaKhoj is a directory for finding madrasahs across all divisions of Bangladesh — Alia, Qawmi, Nurani, Hifz, Kindergarten and Ebtedayee, every type of madrasah. You can search madrasahs in 64 districts, 503 upazilas and 12 cities. The directory started with 20 madrasahs.',
                ],
            ],
            [
                'heading' => 'Why this directory',
                'paragraphs' => [
                    'Looking for a madrasah often means wrong or outdated phone numbers, unclear admission information and pages scattered across the web. MadrasaKhoj aims to keep verified, correct information in one place — so that parents, students and teachers can easily find the right madrasah and contact it directly.',
                ],
            ],
            [
                'heading' => 'How information is verified',
                'paragraphs' => [
                    'Each madrasah\'s information is gathered from official lists, the madrasah\'s own website and its Facebook page, and similar sources. Information that cannot be verified is left blank — never guessed. Madrasah representatives can send update requests for their own information, and it is published only after an admin checks and approves it. Reviews are also checked by an admin before publication, as are job postings.',
                ],
            ],
            [
                'heading' => 'What you can do on the site',
                'paragraphs' => [
                    'Search madrasahs by name, type, district or upazila — including Banglish spelling (typing madrasha still finds madrasa). See madrasahs on a map, browse district and upazila pages, save favourites, compare two or three madrasahs side by side. View job postings and apply, read madrasah notices, and read verified reviews.',
                ],
            ],
            [
                'heading' => 'Who runs it',
                'paragraphs' => [
                    'MadrasaKhoj is run by MoinWeb — the web development agency of Moin Uddin.',
                ],
            ],
            [
                'heading' => 'Contact',
                'paragraphs' => [
                    'If you find any information wrong, you can report it from the madrasah\'s profile page, and for any question contact us at: admin@madrasakhoj.com.',
                ],
            ],
        ],
        // Redesign presentation data (11 Dec 2026). Every line here
        // restates the section paragraphs above — no new claims.
        'hero' => [
            'eyebrow' => 'MadrasaKhoj Bangladesh',
            'heading' => 'Find, learn about, and connect with madrasahs in Bangladesh',
            'cta' => 'Find a madrasah',
        ],
        // Real directory coverage only: 64 districts, 503 upazilas,
        // 12 cities, 20 starting madrasahs, 6 types.
        'stats' => [
            ['value' => '64', 'label' => 'Districts'],
            ['value' => '503', 'label' => 'Upazilas'],
            ['value' => '12', 'label' => 'Cities'],
            ['value' => '20', 'label' => 'Madrasahs', 'dynamic' => true],
            ['value' => '6', 'label' => 'Types'],
        ],
        // Three points drawn from the "Why this directory" paragraph.
        'why_points' => [
            [
                'icon' => 'alert',
                'title' => 'Wrong, outdated information',
                'text' => 'Wrong or outdated phone numbers, unclear admission information, and pages scattered across the web.',
            ],
            [
                'icon' => 'shield-check',
                'title' => 'Verified, correct information in one place',
                'text' => 'Parents, students and teachers can easily find the right madrasah.',
            ],
            [
                'icon' => 'phone',
                'title' => 'Contact directly',
                'text' => 'Contact the madrasah of your choice directly.',
            ],
        ],
        // Three steps drawn from the verification paragraph.
        'verify_steps' => [
            [
                'num' => '1',
                'title' => 'Gathering information',
                'text' => 'Information is gathered from official lists, the madrasah\'s own website and Facebook page, and similar sources.',
            ],
            [
                'num' => '2',
                'title' => 'Verification',
                'text' => 'Information that cannot be verified is left blank — never guessed.',
            ],
            [
                'num' => '3',
                'title' => 'Approval and publication',
                'text' => 'Representatives\' update requests, reviews and job postings are published only after an admin checks and approves them.',
            ],
        ],
        // Six features from the "What you can do on the site" paragraph.
        // Routes live in the Blade view, not here.
        'features' => [
            [
                'title' => 'Find a madrasah',
                'text' => 'Search by name, type, district or upazila — Banglish spelling works too.',
            ],
            [
                'title' => 'Favourites',
                'text' => 'Save favourite madrasahs without an account.',
            ],
            [
                'title' => 'See madrasah details',
                'text' => 'See the map, address, contact and admission details on the profile.',
            ],
            [
                'title' => 'Job postings',
                'text' => 'View teacher and staff vacancies and apply.',
            ],
            [
                'title' => 'Read notices',
                'text' => 'Read madrasah announcements on the notice board.',
            ],
            [
                'title' => 'Submit a madrasah',
                'text' => 'Submit a new madrasah — an admin verifies it before publishing.',
            ],
        ],
        'contact_cta' => 'Send an email',
    ],
];
