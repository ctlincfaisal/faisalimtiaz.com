<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_knowledge', function (Blueprint $table) {
            $table->id();
            $table->string('category', 100)->index();
            $table->string('title');
            $table->longText('content');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        $now = now();
        $records = array_map(
            static fn (array $record): array => array_merge($record, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]),
            $this->knowledgeRecords(),
        );

        DB::table('ai_knowledge')->insert($records);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_knowledge');
    }

    private function knowledgeRecords(): array
    {
        return json_decode(<<<'JSON'
[
    {
        "category": "Professional introduction",
        "title": "Who is Faisal Imtiaz?",
        "content": "Faisal Imtiaz is a freelance mobile and web app developer based in Multan, Pakistan, working with startups and businesses worldwide. He builds Android, iOS, and web applications with React Native, Ionic, Laravel, and related backend technologies. The website says he has been building web and mobile products since 2013."
    },
    {
        "category": "Professional introduction",
        "title": "Current professional focus",
        "content": "Faisal focuses on practical product engineering: discovery, interface design, Laravel backend work, React Native app development, API integration, launch support, maintenance, and SEO-friendly site structure where a project needs it. The website describes him as a Senior React Native Engineer and says he leads client projects through TeckCreators."
    },
    {
        "category": "Work experience",
        "title": "TeckCreators",
        "content": "Faisal has led TeckCreators as CEO and owner from 2018 to the present. The website describes TeckCreators as a delivery-focused team for small to mid-size projects and says it has completed 50+ projects for clients around the world, including mobile applications, websites, LMS platforms, POS systems, blogs, e-commerce stores, tools, and AI extensions."
    },
    {
        "category": "Work experience",
        "title": "Phototrail",
        "content": "Faisal has been CEO and Founder at Phototrail from 2025 to the present. He leads the shared event-album product from strategy to launch. The product lets people at weddings, parties, or gatherings contribute photos and videos into one private album."
    },
    {
        "category": "Work experience",
        "title": "Earlier professional roles",
        "content": "The About page lists Faisal as a senior website developer and virtual assistant at CTL Cables Ltd. from 2014 to 2017; a senior PHP and WordPress developer at Z-Index from 2014 to 2015; and a senior PHP and WordPress developer at Virtual Base from 2013 to 2014."
    },
    {
        "category": "Technical skills",
        "title": "Primary technical skills",
        "content": "The About page lists React JS / React Native, Ionic Framework, Laravel, PHP, HTML5, CSS3, MySQL, Firebase, and JavaScript as professional technical skills. Other technologies named across the website include Node.js, MongoDB, WordPress, Expo, Supabase, and Figma/prototyping."
    },
    {
        "category": "Technical skills",
        "title": "Additional technical background",
        "content": "The About page's education and experience information also mentions C, C#, Java, Python, MATLAB, artificial intelligence, image processing, data analysis, cryptocurrency, blockchain, data mining, Web3, algorithms, and data sciences. These are listed as learning or research topics and should not be presented as current service guarantees unless the user asks about them specifically."
    },
    {
        "category": "Mobile app development",
        "title": "Mobile app development service",
        "content": "Faisal helps international founders and businesses plan, build, launch, and improve mobile products for Android, iOS, or both. The service page covers new mobile products, Android and iOS delivery, cross-platform development, existing app maintenance and upgrades, website-to-mobile app projects, backend/API integration, media-rich products, testing, and release support."
    },
    {
        "category": "Mobile app development",
        "title": "Mobile app technologies and approach",
        "content": "The mobile service page lists React Native, Ionic, Expo, JavaScript, Firebase, Supabase, Laravel, Node.js, MySQL, and API integration as relevant technologies. It says the right approach depends on users, target platforms, product scope, existing systems, and first-release priorities."
    },
    {
        "category": "Web development",
        "title": "Website and web application development",
        "content": "Faisal builds websites and web applications for startups and businesses. The website describes work including business websites, conversion-focused landing pages, marketing and portfolio pages, website improvements and maintenance, and CMS or backend-connected pages. The goal is a responsive, clear, search-friendly site that supports a real business action."
    },
    {
        "category": "Web development",
        "title": "Website development technologies",
        "content": "The website development service lists HTML, CSS, JavaScript, PHP, Laravel, WordPress, and responsive UI as relevant technologies. Pricing is described as based on page count, functionality, and the amount of custom work required."
    },
    {
        "category": "Backend development",
        "title": "Laravel backend and API development",
        "content": "Faisal builds and improves Laravel web applications, APIs, dashboards, and backend systems for startups and businesses. The Laravel service covers custom web applications, backend and API development, admin panels and dashboards, Laravel backends for mobile apps, and existing application maintenance and deployment support."
    },
    {
        "category": "Backend development",
        "title": "Backend technologies and integrations",
        "content": "The Laravel service lists Laravel, PHP, MySQL, JavaScript, and REST APIs as relevant technologies. The mobile service also identifies Laravel, Node.js, Supabase, and Firebase as possible backend or API integration points, depending on the project."
    },
    {
        "category": "Portfolio projects",
        "title": "PhotoTrail",
        "content": "PhotoTrail is a shared event-album mobile app. People at a wedding, party, or gathering can join a private album and contribute photos and videos to a shared timeline. The portfolio lists React Native, Supabase, and Expo, and shows a Google Play release path."
    },
    {
        "category": "Portfolio projects",
        "title": "Prime Circle Finance",
        "content": "Prime Circle Finance is a finance app for checking exchange rates, transferring funds, and managing wallet balances and recent transactions. The portfolio says it has a companion website and mobile store presence for South Africa, with availability on Google Play and the App Store in South Africa only."
    },
    {
        "category": "Portfolio projects",
        "title": "ResQ",
        "content": "ResQ is an on-demand assistance app connecting people with nearby helpers. The portfolio describes service requests, helper matching, live arrival tracking, and in-app payment, and lists React Native and Node.js."
    },
    {
        "category": "Portfolio projects",
        "title": "FsMobility",
        "content": "FsMobility is a taxi booking product with one-tap ride booking, live driver tracking, up-front fare estimates, and an admin dashboard. The portfolio lists Laravel, Admin Dashboard, and MySQL."
    },
    {
        "category": "Portfolio projects",
        "title": "Grubly",
        "content": "Grubly is a food-ordering app for browsing restaurants, customizing meals, placing orders, and tracking delivery. The portfolio lists React Native, Laravel, and MySQL."
    },
    {
        "category": "Portfolio projects",
        "title": "Handiman.com",
        "content": "Handiman.com is a home-services marketplace connecting homeowners with handymen. The portfolio describes handyman discovery, service booking, up-front pricing, and job tracking through completion, and lists Ionic, Laravel, and MySQL."
    },
    {
        "category": "Portfolio projects",
        "title": "Meta Car",
        "content": "Meta Car is a car marketplace UI/UX concept with car search, detailed vehicle listings, and buyer-seller contact flows. The portfolio lists UI/UX Design, Figma, and Prototyping."
    },
    {
        "category": "Portfolio projects",
        "title": "Your Results",
        "content": "Your Results is a mobile results product for live soccer scores, fixtures, and standings. The portfolio describes an Ionic frontend paired with a Laravel backend and lists Ionic, Laravel, and MySQL."
    },
    {
        "category": "Portfolio projects",
        "title": "Melvony",
        "content": "Melvony is a social platform focused on connecting people, conversations, communities, and a mobile feed. The portfolio lists React Native, Laravel, and MySQL."
    },
    {
        "category": "Portfolio projects",
        "title": "Custom Pennants Football",
        "content": "Custom Pennants Football is a Laravel e-commerce store for designing and ordering custom football pennants. The portfolio describes design-your-own tools, team templates, checkout, and store management, and lists Laravel, E-commerce, and MySQL."
    },
    {
        "category": "Freelancing experience",
        "title": "Fiverr experience",
        "content": "The About page says Faisal has worked on Fiverr from 2013 to the present as a website developer and mobile application developer. It says he has completed 50+ projects around the world, with a focus on clear communication and dependable delivery."
    },
    {
        "category": "Freelancing experience",
        "title": "Freelance working style",
        "content": "The website describes Faisal's working style as clear scope, regular updates, and a handoff that includes the details needed for ongoing support. He works remotely with international startups, businesses, and teams on new products, existing codebases, and focused delivery work."
    },
    {
        "category": "Training and teaching experience",
        "title": "MERN Stack Trainer at Erozgaar Multan",
        "content": "Faisal was a MERN Stack Trainer at Erozgaar Multan from 2024 to 2025. The About page says he led hands-on sessions covering MongoDB, Express, React, and Node.js, with a focus on complete web applications and preparation for real client work."
    },
    {
        "category": "Training and teaching experience",
        "title": "Technical Trainer at National Freelance Training Program",
        "content": "Faisal was a Technical Trainer at the National Freelance Training Program from 2021 to 2024. The About page says he mainly taught web development with current technologies and guided students toward building real websites and launching freelance careers."
    },
    {
        "category": "Training and teaching experience",
        "title": "Udemy and YouTube teaching",
        "content": "The About page lists Faisal as a Udemy instructor since 2015 and says he has created YouTube content since 2019. The page does not provide a detailed course or channel-topic inventory, so answers should keep this description general."
    },
    {
        "category": "Development process",
        "title": "Four-step project process",
        "content": "The homepage presents four steps: Discuss Your Idea — share the product, users, current stage, and where a development partner is needed; Plan and Estimate — turn the conversation into practical scope, technical direction, and an estimate; Design and Development — build the agreed experience and connect required systems; Launch and Support — prepare the release work in scope, hand over clearly, and continue with fixes or improvements when needed."
    },
    {
        "category": "Development process",
        "title": "Mobile project process",
        "content": "The mobile service expands the process into discovery, scope and planning, product and technical direction, development, testing, launch, and post-launch support. The exact scope depends on the product, users, target platforms, existing systems, and release priorities."
    },
    {
        "category": "Frequently asked questions",
        "title": "Can Faisal build Android and iOS applications?",
        "content": "Yes. Faisal builds Android and iOS applications, including React Native products and the backend/API connections they need."
    },
    {
        "category": "Frequently asked questions",
        "title": "Can Faisal work with an existing codebase?",
        "content": "Yes. He can review an existing application, clarify the next priority, and take on focused features, fixes, or maintenance."
    },
    {
        "category": "Frequently asked questions",
        "title": "Can Faisal help with MVP development?",
        "content": "Yes. The website says the first release can be defined around the smallest useful product, its key user flows, and the integrations needed to build it responsibly."
    },
    {
        "category": "Frequently asked questions",
        "title": "Can Faisal improve or maintain an existing app?",
        "content": "Yes. He can help with bug fixes, updates, new features, maintenance, and improvements after the first release."
    },
    {
        "category": "Frequently asked questions",
        "title": "How is project cost estimated?",
        "content": "Faisal estimates from the users, workflows, screens, integrations, existing code, and first-release scope rather than using a generic package."
    },
    {
        "category": "Frequently asked questions",
        "title": "Does Faisal provide post-launch support?",
        "content": "Yes. He can stay involved for fixes, maintenance, updates, and future product changes after launch."
    },
    {
        "category": "Contact information",
        "title": "Email, phone, and WhatsApp",
        "content": "Email: ctlinc.faisal@gmail.com. Phone and WhatsApp: +92 300 6770770. The About page identifies Faisal as based in Pakistan, and the website says he works worldwide."
    },
    {
        "category": "Contact information",
        "title": "Public profiles",
        "content": "The website links to Faisal's LinkedIn, Instagram, Facebook, YouTube, Behance, GitHub, Fiverr, and Upwork profiles. For a project enquiry, the primary contact options shown on the site are email, phone, WhatsApp, and the website contact form."
    }
]
JSON, true, 512, JSON_THROW_ON_ERROR);
    }
};
