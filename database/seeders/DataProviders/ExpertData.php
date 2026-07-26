<?php

namespace Database\Seeders\DataProviders;

class ExpertData
{
    public static function getLanguagePools(): array
    {
        return [
            ['Indonesia', 'English'],
            ['Indonesia'],
        ];
    }

    public static function getCertificationPools(): array
    {
        return [
            'Google Analytics Certified',
            'AWS Solutions Architect',
            'PMP (Project Management Professional)',
            'Certified Scrum Master',
            'CFA (Chartered Financial Analyst)',
            'Google Ads Certified',
            'HubSpot Inbound Marketing',
            'Meta Blueprint Certified',
            'Certified Public Accountant (CPA)',
            'Six Sigma Green Belt',
            'TOGAF Certified',
            'ISO 27001 Lead Auditor',
            'Certified Digital Marketing Professional',
            'Salesforce Certified Administrator',
            'Tableau Desktop Specialist',
            'Microsoft Certified: Azure Fundamentals',
            'Certified Information Security Manager (CISM)',
            'ITIL Foundation',
        ];
    }

    public static function getBioPool(): array
    {
        return [
            'Psychological Counseling' => [
                [
                    'Konselor berpengalaman dengan pendekatan berbasis bukti, mencakup CBT, Psikodinamika, Person-Centered Therapy, ACT, dan Solution-Focused Brief Therapy. Terlatih dalam asesmen psikologis, formulasi kasus, penilaian risiko, dan intervensi terstruktur untuk membantu klien memahami pola pikir, emosi, serta dinamika relasi yang memengaruhi kehidupan sehari-hari.',
                    'Dalam sesi konsultasi, fokus utama diarahkan pada proses yang aman, etis, dan kolaboratif. Klien akan dibantu mengidentifikasi akar masalah, menyusun strategi coping yang realistis, serta membangun keterampilan praktis untuk menghadapi stres, konflik interpersonal, kecemasan, burnout, maupun tantangan adaptasi dalam lingkungan kerja dan personal.',
                ],
                [
                    'Spesialis konseling klinis yang memadukan kemampuan diagnostik dengan pendekatan terapeutik seperti CBT, ACT, Narrative Therapy, dan Person-Centered Therapy. Berpengalaman mendampingi individu yang menghadapi tekanan emosional, masalah relasi, perubahan hidup, konflik keluarga, dan tantangan kesehatan mental ringan hingga sedang.',
                    'Pendekatan yang digunakan menekankan hubungan terapeutik yang suportif, reflektif, dan terarah. Setiap sesi dirancang untuk membantu klien memperoleh pemahaman yang lebih jelas tentang kondisi mereka, mengenali pola yang berulang, serta menyusun langkah perubahan yang sesuai dengan kebutuhan, kapasitas, dan konteks kehidupan masing-masing.',
                ],
            ],

            'Hypnotherapy' => [
                [
                    'Praktisi hipnoterapi klinis yang mengintegrasikan teknik hipnosis terapeutik, NLP, EMDR-informed approach, mindfulness, dan MBCT untuk membantu klien mengatasi hambatan bawah sadar, fobia, trauma ringan, kebiasaan tidak produktif, serta pola respons emosional yang mengganggu.',
                    'Sesi dirancang secara bertahap dengan mengutamakan keamanan, kenyamanan, dan kesiapan klien. Proses konsultasi membantu klien memahami pemicu internal, membangun sugesti positif yang relevan, serta mengembangkan respons baru yang lebih adaptif terhadap situasi yang sebelumnya menimbulkan stres, kecemasan, atau rasa tidak berdaya.',
                ],
                [
                    'Berpengalaman membantu klien memahami masalah utama, menyusun opsi solusi, dan menentukan langkah berikutnya secara lebih jelas dan terarah.',
                    'Membantu klien menyelesaikan tantangan profesional maupun personal melalui pendekatan konsultasi yang praktis, terstruktur, dan mudah diterapkan.',
                ],
            ],

            'Business/Career Coaching' => [
                [
                    'Business coach berpengalaman dalam pendampingan strategis yang mencakup perencanaan bisnis, kepemimpinan tim, pengembangan karier, manajemen perubahan, dan peningkatan efektivitas organisasi. Membantu individu, founder, dan tim manajemen memahami tantangan utama serta menyusun prioritas yang lebih jelas dan terukur.',
                    'Pendekatan coaching berfokus pada goal setting, analisis situasi, pemetaan hambatan, dan penyusunan action plan yang realistis. Setiap sesi diarahkan agar klien tidak hanya mendapatkan insight, tetapi juga memiliki langkah konkret untuk meningkatkan performa, memperbaiki proses kerja, mengembangkan tim, atau mengambil keputusan karier yang lebih strategis.',
                ],
                [
                    'Menggabungkan keahlian di bidang strategi bisnis, pengembangan SDM, sales & marketing, career mentoring, dan leadership coaching. Berpengalaman membantu profesional dan organisasi dalam menghadapi transisi karier, pertumbuhan bisnis, perubahan struktur kerja, serta tantangan komunikasi dan produktivitas tim.',
                    'Sesi konsultasi dirancang secara praktis dan berbasis konteks. Klien akan dibantu mengevaluasi kondisi saat ini, menentukan prioritas, mengidentifikasi peluang, serta menyusun rencana pengembangan yang sesuai dengan tujuan jangka pendek maupun jangka panjang, baik untuk kebutuhan personal maupun kebutuhan organisasi.',
                ],
            ],

            'Financial' => [
                [
                    'Konsultan keuangan dengan keahlian mencakup perencanaan keuangan pribadi, analisis investasi, corporate finance, budgeting, financial modeling, dan manajemen risiko. Membantu individu maupun pelaku bisnis memahami kondisi finansial mereka secara lebih objektif dan membuat keputusan berbasis data.',
                    'Dalam sesi konsultasi, klien akan dibantu membaca masalah keuangan secara menyeluruh, mulai dari arus kas, prioritas pengeluaran, tujuan investasi, struktur modal, hingga strategi alokasi aset. Pendekatan yang digunakan menekankan edukasi, transparansi, dan pengambilan keputusan yang sesuai dengan profil risiko serta tujuan jangka panjang klien.',
                ],
                [
                    'Berpengalaman dalam analisis laporan keuangan, strategi pengelolaan aset, perencanaan investasi, dan evaluasi kesehatan finansial untuk individu maupun entitas bisnis. Memiliki pemahaman terkait prinsip pelaporan keuangan, perencanaan pajak dasar, serta pengambilan keputusan finansial yang berorientasi pada keberlanjutan.',
                    'Fokus konsultasi diarahkan pada pemetaan kondisi saat ini, identifikasi risiko, dan penyusunan rekomendasi yang praktis. Klien akan mendapatkan arahan untuk memperbaiki struktur keuangan, mengelola prioritas, menyiapkan rencana keuangan, atau mengevaluasi peluang investasi dengan pendekatan yang lebih rasional dan terukur.',
                ],
            ],

            'Taxes' => [
                [
                    'Spesialis perpajakan dengan pemahaman mendalam tentang kepatuhan pajak pribadi dan korporat, perencanaan pajak yang efisien, transfer pricing, PPN, bea cukai, serta penyelesaian sengketa perpajakan. Berpengalaman membantu klien memahami kewajiban pajak secara lebih jelas dan terstruktur.',
                    'Sesi konsultasi berfokus pada analisis kebutuhan, identifikasi risiko kepatuhan, dan penyusunan langkah yang sesuai dengan regulasi yang berlaku. Klien akan dibantu memahami dokumen yang diperlukan, opsi penyelesaian, serta strategi pengelolaan pajak yang lebih rapi untuk kebutuhan individu, UMKM, maupun bisnis yang sedang berkembang.',
                ],
                [
                    'Berpengalaman menangani perpajakan internasional, dokumentasi ekspor-impor, kepatuhan regulasi perdagangan lintas batas, serta penyusunan strategi pajak untuk bisnis skala menengah hingga korporat. Memahami pentingnya akurasi dokumen, timeline pelaporan, dan mitigasi risiko dalam aktivitas perpajakan.',
                ],
            ],

            'Health & Nutrition' => [
                [
                    'Profesional kesehatan dengan kompetensi di bidang asesmen klinis, perencanaan nutrisi, manajemen berat badan, edukasi pasien, dan promosi kesehatan berbasis bukti. Membantu klien membangun kebiasaan yang lebih sehat melalui pendekatan yang realistis, bertahap, dan sesuai kondisi masing-masing.',
                    'Sesi konsultasi berfokus pada pemahaman pola makan, aktivitas harian, riwayat kesehatan, tujuan pribadi, dan hambatan yang sering muncul dalam perubahan gaya hidup. Klien akan dibantu menyusun rencana yang praktis, mudah diterapkan, serta berorientasi pada hasil jangka panjang, bukan solusi instan yang sulit dipertahankan.',
                ],
                [
                    'Berpengalaman dalam rehabilitasi fungsional, edukasi kesehatan, surveilans penyakit, dan pendekatan preventif untuk mendukung kualitas hidup yang lebih baik. Memadukan perspektif klinis dan kesehatan masyarakat untuk membantu klien memahami hubungan antara gaya hidup, nutrisi, aktivitas fisik, dan kesejahteraan secara menyeluruh.',
                ],
            ],
        ];
    }

    public static function getDefaultBioPool(): array
    {
        return [
            'Berpengalaman membantu klien memahami masalah utama, menyusun opsi solusi, dan menentukan langkah berikutnya secara lebih jelas dan terarah.',
            'Membantu klien menyelesaikan tantangan profesional maupun personal melalui pendekatan konsultasi yang praktis, terstruktur, dan mudah diterapkan.',
        ];
    }

    public static function getProfessionPool(): array
    {
        return [
            'Psychological Counseling' => 'Psychological Counseling Specialist',
            'Hypnotherapy' => 'Clinical Hypnotherapy Practitioner',
            'Business/Career Coaching' => 'Business & Career Coach',
            'Financial' => 'Financial Planning Consultant',
            'Taxes' => 'Tax Consultant',
            'Health & Nutrition' => 'Health & Nutrition Consultant',
        ];
    }

    public static function getPackagePriceOptions(): array
    {
        $basicPackagePriceOptions = [
            150000, 160000, 170000, 180000, 190000, 200000, 210000, 220000, 230000, 240000,
            250000, 260000, 270000, 280000, 290000, 300000,
        ];

        return [
            'basic' => $basicPackagePriceOptions,
            'standard' => array_map(fn (int $price): int => $price * 2, $basicPackagePriceOptions),
            'advanced' => array_map(fn (int $price): int => $price * 3, $basicPackagePriceOptions),
        ];
    }

    public static function getPackageTemplates(): array
    {
        return [
            [
                'tier' => 'basic',
                'name' => 'Basic Review',
                'subtitle' => 'Untuk masalah ringan / pertanyaan spesifik',
                'duration_minutes' => 60,
                'features' => [
                    'Review singkat masalah',
                    'Rekomendasi awal',
                    'E-Certificate',
                ],
                'is_popular' => false,
                'sort_order' => 1,
            ],
            [
                'tier' => 'standard',
                'name' => 'Standard Strategy',
                'subtitle' => 'Untuk masalah sedang / butuh analisis',
                'duration_minutes' => 60,
                'features' => [
                    'Analisis kondisi saat ini',
                    'Rekomendasi strategi',
                    'Action plan sederhana',
                    'E-Certificate',
                ],
                'is_popular' => true,
                'sort_order' => 2,
            ],
            [
                'tier' => 'advanced',
                'name' => 'Advanced Solution',
                'subtitle' => 'Untuk masalah kompleks / butuh arahan mendalam',
                'duration_minutes' => 90,
                'features' => [
                    'Audit mendalam',
                    'Strategic roadmap',
                    'Dokumen rekomendasi',
                    'E-Certificate',
                ],
                'is_popular' => false,
                'sort_order' => 3,
            ],
        ];
    }

    public static function getPreConsultationQuestionsPool(): array
    {
        return [
            'basic' => [
                ['Apa keluhan utama Anda?', 'Sejak kapan keluhan ini dirasakan?']
            ],
            'standard' => [
                ['Apa keluhan utama Anda?', 'Apa goal yang ingin dicapai dari sesi ini?', 'Apakah sebelumnya pernah berkonsultasi mengenai hal ini?']
            ],
            'advanced' => [
                ['Apa keluhan/masalah detail Anda?', 'Sebutkan ekspektasi solusi yang diinginkan.', 'Dokumen pendukung apa saja yang sudah disiapkan?', 'Tuliskan riwayat singkat masalah ini.']
            ]
        ];
    }
}
