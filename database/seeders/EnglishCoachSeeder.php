<?php

namespace Database\Seeders;

use App\Models\EnglishCoachAssessmentItem;
use App\Models\EnglishCoachLesson;
use App\Models\EnglishCoachTrack;
use Illuminate\Database\Seeder;

class EnglishCoachSeeder extends Seeder
{
    public function run(): void
    {
        $tracks = [
            [
                'code' => '01',
                'slug' => 'business-chat',
                'title' => 'Business Chat',
                'subtitle' => 'Chat formal dan email profesional dengan client internasional',
                'target_skill' => 'business_writing',
                'sort_order' => 1,
            ],
            [
                'code' => '02',
                'slug' => 'client-communication',
                'title' => 'Client Communication',
                'subtitle' => 'Komunikasi dengan calon client dan client selama proyek berjalan',
                'target_skill' => 'speaking',
                'sort_order' => 2,
            ],
            [
                'code' => '03',
                'slug' => 'listening-skills',
                'title' => 'Listening Skills',
                'subtitle' => 'Memahami percakapan client, instruksi revisi, dan meeting',
                'target_skill' => 'listening',
                'sort_order' => 3,
            ],
            [
                'code' => '04',
                'slug' => 'speaking-skills',
                'title' => 'Speaking Skills',
                'subtitle' => 'Menjawab pertanyaan spontan dan menjelaskan pekerjaan teknis',
                'target_skill' => 'speaking',
                'sort_order' => 4,
            ],
            [
                'code' => '05',
                'slug' => 'global-career',
                'title' => 'Global Career',
                'subtitle' => 'Remote job interview dan kolaborasi tim lintas zona waktu',
                'target_skill' => 'vocabulary',
                'sort_order' => 5,
            ],
        ];

        $trackMap = [];
        foreach ($tracks as $trackData) {
            $track = EnglishCoachTrack::updateOrCreate(
                ['slug' => $trackData['slug']],
                array_merge($trackData, ['is_published' => true])
            );
            $trackMap[$trackData['slug']] = $track->id;
        }

        // 12 Business Chat Lessons
        $businessChatLessons = [
            [
                'number' => 1,
                'slug' => 'greeting-a-new-client',
                'title' => 'Greeting a New Client',
                'difficulty' => 'beginner',
                'brief' => 'Calon client dari luar negeri baru saja menghubungi Anda via WhatsApp/Upwork. Balas dengan ramah, ringkas, dan profesional.',
                'prompt' => 'Hi! I saw your portfolio for web and mobile apps. Are you currently available for a new project?',
                'phrases' => [
                    'Hi [Name], thank you for reaching out!',
                    'Yes, I am currently available for new projects.',
                    'I would be happy to learn more about what you are building.',
                ],
            ],
            [
                'number' => 2,
                'slug' => 'introducing-your-services',
                'title' => 'Introducing Your Services',
                'difficulty' => 'beginner',
                'brief' => 'Client menanyakan spesialisasi Anda sebelum membahas fitur aplikasi mereka.',
                'prompt' => 'Could you briefly share what kind of systems or apps you usually build?',
                'phrases' => [
                    'I specialize in building scalable web platforms and mobile apps.',
                    'Recently, I helped a client launch an invoicing and project tracking system.',
                    'My focus is clean architecture, reliability, and clear communication.',
                ],
            ],
            [
                'number' => 3,
                'slug' => 'responding-to-client-inquiries',
                'title' => 'Responding to Client Inquiries',
                'difficulty' => 'elementary',
                'brief' => 'Calon client mengirim pertanyaan singkat tentang estimasi waktu dan biaya pengerjaan.',
                'prompt' => 'Hi, can you please share your estimated timeline and development cost for this project?',
                'phrases' => [
                    'Thank you for sharing your inquiry.',
                    'To give you an accurate estimate, could you share a few details about the main features?',
                    'For a standard MVP, the timeline is typically 3 to 4 weeks.',
                ],
            ],
            [
                'number' => 4,
                'slug' => 'asking-for-project-details',
                'title' => 'Asking for Project Details',
                'difficulty' => 'elementary',
                'brief' => 'Anda membutuhkan brief fitur, referensi desain, atau akses API sebelum menyusun penawaran.',
                'prompt' => 'Sure, we need an internal dashboard for our operations team. What do you need from us to get started?',
                'phrases' => [
                    'Could you share the key user roles and main workflows?',
                    'Do you already have UI designs or reference apps in mind?',
                    'If there is an existing API or database, please let me know.',
                ],
            ],
            [
                'number' => 5,
                'slug' => 'discussing-project-requirements',
                'title' => 'Discussing Project Requirements',
                'difficulty' => 'intermediate',
                'brief' => 'Konfirmasikan scope of work agar tidak terjadi miskomunikasi di tengah pengerjaan.',
                'prompt' => 'We also want automated WhatsApp notifications and PDF export. Does that fit into the initial scope?',
                'phrases' => [
                    'Yes, we can include PDF export in Phase 1.',
                    'For automated WhatsApp notifications, we will need an active provider account.',
                    'Let us confirm these deliverables in the scope of work before kickoff.',
                ],
            ],
            [
                'number' => 6,
                'slug' => 'explaining-project-costs',
                'title' => 'Explaining Project Costs',
                'difficulty' => 'intermediate',
                'brief' => 'Sampaikan rincian biaya, skema DP, dan termin pelunasan dengan jelas dan percaya diri.',
                'prompt' => 'The features look good. How much will this cost and what are your payment terms?',
                'phrases' => [
                    'The estimated cost for this scope is $2,500.',
                    'We work with a milestone schedule: 40% upfront deposit and 60% upon completion.',
                    'This covers development, testing, and deployment to your server.',
                ],
            ],
            [
                'number' => 7,
                'slug' => 'sending-project-proposals',
                'title' => 'Sending Project Proposals',
                'difficulty' => 'intermediate',
                'brief' => 'Tulis pesan pengantar yang rapi saat mengirimkan dokumen proposal penawaran.',
                'prompt' => 'Please send over the written proposal so I can review it with my co-founder tomorrow.',
                'phrases' => [
                    'Please find attached the project proposal covering the scope, milestones, and cost.',
                    'I have also outlined our proposed timeline for each sprint.',
                    'Let me know if you have any questions or would like to adjust anything.',
                ],
            ],
            [
                'number' => 8,
                'slug' => 'following-up-with-clients',
                'title' => 'Following Up with Clients',
                'difficulty' => 'intermediate',
                'brief' => 'Sudah 4 hari sejak Anda mengirim proposal dan client belum membalas. Lakukan follow-up secara sopan.',
                'prompt' => '(No reply for 4 days after sending the proposal. Write a polite follow-up message.)',
                'phrases' => [
                    'Hi [Name], I hope your week is going well.',
                    'I wanted to follow up on the proposal I sent over on Monday.',
                    'Let me know if you need any clarification before moving forward.',
                ],
            ],
            [
                'number' => 9,
                'slug' => 'handling-client-revisions',
                'title' => 'Handling Client Revisions',
                'difficulty' => 'intermediate',
                'brief' => 'Client meminta perubahan layout yang sedikit meluas dari kesepakatan awal.',
                'prompt' => 'Actually, we need to revise the dashboard design and add a multi-currency billing module.',
                'phrases' => [
                    'We can certainly update the dashboard layout as part of this revision round.',
                    'Adding multi-currency billing is outside the initial scope, so I can prepare a separate estimate for it.',
                    'Would you like us to prioritize the layout revision first?',
                ],
            ],
            [
                'number' => 10,
                'slug' => 'discussing-deadlines',
                'title' => 'Discussing Deadlines',
                'difficulty' => 'intermediate',
                'brief' => 'Client menanyakan apakah produk bisa rilis lebih cepat sebelum akhir bulan.',
                'prompt' => 'We have a product demo on the 28th. Can we meet that deadline safely?',
                'phrases' => [
                    'To meet the 28th deadline reliably, I recommend focusing on the core features first.',
                    'We can deliver the demo-ready build by the 25th so you have time to test.',
                    'Remaining secondary items can follow in the next milestone.',
                ],
            ],
            [
                'number' => 11,
                'slug' => 'explaining-project-delays',
                'title' => 'Explaining Project Delays',
                'difficulty' => 'advanced',
                'brief' => 'Terjadi kendala teknis pada integrasi API pihak ketiga yang menggeser jadwal 2 hari.',
                'prompt' => 'Hi, how is the integration going? Are we still on schedule for today?',
                'phrases' => [
                    'I want to give you a transparent update on the API integration.',
                    'We encountered a technical issue with the third-party authentication response.',
                    'We are actively resolving it now and expect to deliver the updated build by Thursday.',
                ],
            ],
            [
                'number' => 12,
                'slug' => 'closing-a-deal',
                'title' => 'Closing a Deal',
                'difficulty' => 'intermediate',
                'brief' => 'Client menyetujui proposal dan siap melakukan pembayaran DP untuk memulai proyek.',
                'prompt' => 'Everything looks great! Let us proceed. Where should we send the initial deposit?',
                'phrases' => [
                    'Wonderful, thank you for confirming! I am excited to work together.',
                    'I have attached the invoice for the 40% initial deposit.',
                    'Once confirmed, we will kick off Sprint 1 immediately and share our first update on Friday.',
                ],
            ],
        ];

        foreach ($businessChatLessons as $item) {
            EnglishCoachLesson::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'track_id' => $trackMap['business-chat'],
                    'lesson_number' => $item['number'],
                    'title' => $item['title'],
                    'difficulty' => $item['difficulty'],
                    'lesson_type' => 'business_chat',
                    'estimated_minutes' => 6,
                    'situation_brief' => $item['brief'],
                    'client_prompt_text' => $item['prompt'],
                    'key_phrases_json' => $item['phrases'],
                    'status' => 'published',
                ]
            );
        }

        // Core lessons for Tracks 02 - 05
        $otherLessons = [
            [
                'track_slug' => 'client-communication',
                'number' => 1,
                'slug' => 'the-project-kickoff',
                'title' => 'The project kickoff',
                'difficulty' => 'intermediate',
                'lesson_type' => 'roleplay',
                'estimated_minutes' => 6,
                'brief' => 'You are leading a kickoff call. Confirm the scope, ask about the timeline, and agree on the next steps.',
                'prompt' => 'Hi! Thanks for joining the kickoff call. Can you walk me through our main scope and target launch timeline?',
                'phrases' => ['Let us confirm the deliverables first.', 'Our target milestone is next Friday.'],
            ],
            [
                'track_slug' => 'listening-skills',
                'number' => 1,
                'slug' => 'a-change-of-plans',
                'title' => 'A change of plans',
                'difficulty' => 'intermediate',
                'lesson_type' => 'listening',
                'estimated_minutes' => 8,
                'brief' => 'Listen for the new day and time, then check your understanding.',
                'prompt' => 'What changed about the meeting?',
                'phrases' => ['Can we move our check-in to Thursday at half past two?'],
            ],
            [
                'track_slug' => 'speaking-skills',
                'number' => 1,
                'slug' => 'client-asks-for-project-updates',
                'title' => 'Client asks for project updates',
                'difficulty' => 'intermediate',
                'lesson_type' => 'speaking',
                'estimated_minutes' => 5,
                'brief' => 'Practice giving clear, reassuring progress updates when a client checks in.',
                'prompt' => 'Hi, how is the development going? Are we still on schedule?',
                'phrases' => ['The development is progressing well.', 'We expect to complete it by next week.'],
            ],
            [
                'track_slug' => 'global-career',
                'number' => 1,
                'slug' => 'the-first-round-interview',
                'title' => 'The first-round interview',
                'difficulty' => 'intermediate',
                'lesson_type' => 'roleplay',
                'estimated_minutes' => 7,
                'brief' => 'Talk about a past project and show how you collaborate across time zones.',
                'prompt' => 'Tell me about a past project you delivered remotely and how you handled async communication.',
                'phrases' => ['In my previous role, I collaborated with a distributed team.', 'We documented daily updates clearly.'],
            ],
        ];

        foreach ($otherLessons as $lesson) {
            EnglishCoachLesson::updateOrCreate(
                ['slug' => $lesson['slug']],
                [
                    'track_id' => $trackMap[$lesson['track_slug']],
                    'lesson_number' => $lesson['number'],
                    'title' => $lesson['title'],
                    'difficulty' => $lesson['difficulty'],
                    'lesson_type' => $lesson['lesson_type'],
                    'estimated_minutes' => $lesson['estimated_minutes'],
                    'situation_brief' => $lesson['brief'],
                    'client_prompt_text' => $lesson['prompt'],
                    'transcript_text' => $lesson['lesson_type'] === 'listening' ? $lesson['phrases'][0] : null,
                    'key_phrases_json' => $lesson['phrases'],
                    'status' => 'published',
                ]
            );
        }

        // 5 Placement Assessment Items
        $assessmentItems = [
            [
                'module_type' => 'business_chat',
                'title' => 'Assessment 1 — Business Chat',
                'prompt_text' => 'Hi, can you please share your estimated timeline and development cost for this project?',
                'question_text' => 'Balas pesan calon client di atas secara profesional.',
                'context_role' => 'International Client',
                'expected_criteria' => ['grammar', 'vocabulary', 'professional_tone', 'clarity', 'relevance'],
                'options' => null,
                'correct_answer' => null,
                'sort_order' => 1,
            ],
            [
                'module_type' => 'listening',
                'title' => 'Assessment 2 — Listening Comprehension',
                'prompt_text' => "Actually, we need to revise the dashboard design. The current version doesn't really match our expectations.",
                'question_text' => 'What does the client want?',
                'context_role' => 'Product Manager (Client)',
                'expected_criteria' => ['comprehension', 'context', 'instruction_clarity'],
                'options' => [
                    'They want to revise the dashboard design because it does not match expectations.',
                    'They want to cancel the project immediately.',
                    'They want to approve the current dashboard design for launch.',
                ],
                'correct_answer' => 'They want to revise the dashboard design because it does not match expectations.',
                'sort_order' => 2,
            ],
            [
                'module_type' => 'speaking',
                'title' => 'Assessment 3 — Speaking Response',
                'prompt_text' => 'Could you explain your current project and what challenges you are facing?',
                'question_text' => 'Jawab pertanyaan di atas (ketik atau rekam jawaban lisan Anda).',
                'context_role' => 'AI English Coach',
                'expected_criteria' => ['fluency', 'pronunciation_intelligibility', 'grammar', 'vocabulary', 'relevance'],
                'options' => null,
                'correct_answer' => null,
                'sort_order' => 3,
            ],
            [
                'module_type' => 'client_meeting',
                'title' => 'Assessment 4 — Client Meeting',
                'prompt_text' => 'If we add a new reporting module this week, how will that affect our launch deadline?',
                'question_text' => 'Berikan respons meeting yang jelas (termasuk meminta klarifikasi atau menjelaskan dampak timeline).',
                'context_role' => 'Client Stakeholder',
                'expected_criteria' => ['understanding', 'clarification', 'explaining_opinion'],
                'options' => null,
                'correct_answer' => null,
                'sort_order' => 4,
            ],
            [
                'module_type' => 'vocabulary',
                'title' => 'Assessment 5 — Professional Vocabulary',
                'prompt_text' => 'We need to finalize the _______ of work and project _______ before sending the initial invoice.',
                'question_text' => 'Pilih pasangan istilah kerja yang paling tepat untuk melengkapi kalimat di atas:',
                'context_role' => 'Workplace Vocabulary',
                'expected_criteria' => ['workplace_terminology'],
                'options' => [
                    'scope / milestone',
                    'homework / score',
                    'revision / vacation',
                ],
                'correct_answer' => 'scope / milestone',
                'sort_order' => 5,
            ],
        ];

        foreach ($assessmentItems as $item) {
            EnglishCoachAssessmentItem::updateOrCreate(
                ['module_type' => $item['module_type'], 'sort_order' => $item['sort_order']],
                array_merge($item, ['is_active' => true])
            );
        }
    }
}
