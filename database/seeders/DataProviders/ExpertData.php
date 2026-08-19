<?php

namespace Database\Seeders\DataProviders;

class ExpertData
{
    public static function getConsultantsData(): array
    {
        $parsed = static::parseConsultantsFromPasteMd();
        if (! empty($parsed)) {
            return $parsed;
        }

        return static::getDefaultConsultantsData();
    }

    public static function parseConsultantsFromPasteMd(): ?array
    {
        $filePath = base_path('paste.md');
        if (! file_exists($filePath)) {
            return null;
        }

        $allSkills = \App\Models\Skill::with('subCategory.category')->get();
        if ($allSkills->isEmpty()) {
            return null;
        }

        $skillLookup = [];
        foreach ($allSkills as $s) {
            $skillLookup[strtolower($s->name)] = $s;
        }

        $content = file_get_contents($filePath);
        $lines = explode("\n", $content);

        $currentCat = null;
        $currentSub = null;
        $currentSkill = null;
        $consultantsMap = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '---')) {
                continue;
            }

            if (preg_match('/^\d+\.\s*(.+)/', $line, $m)) {
                $currentCat = trim($m[1]);
                $currentSub = null;
                $currentSkill = null;
                continue;
            }

            if (preg_match('/^[A-Z]\.\s*(.+)/', $line, $m)) {
                $currentSub = trim($m[1]);
                $currentSkill = null;
                continue;
            }

            $cleanLine = ltrim($line, '- ');
            $lowerLine = strtolower($cleanLine);

            if (isset($skillLookup[$lowerLine])) {
                $currentSkill = $skillLookup[$lowerLine]->name;
                $currentSub = $skillLookup[$lowerLine]->subCategory->name;
            } elseif ($currentSkill) {
                $cleanName = trim(preg_replace('/\[cite:.*?\]/', '', $cleanLine));
                if ($cleanName !== '') {
                    if (! isset($consultantsMap[$cleanName])) {
                        $consultantsMap[$cleanName] = [
                            'name' => $cleanName,
                            'subcategories' => [],
                            'skills' => [],
                        ];
                    }
                    if (! in_array($currentSub, $consultantsMap[$cleanName]['subcategories'], true)) {
                        $consultantsMap[$cleanName]['subcategories'][] = $currentSub;
                    }
                    if (! in_array($currentSkill, $consultantsMap[$cleanName]['skills'], true)) {
                        $consultantsMap[$cleanName]['skills'][] = $currentSkill;
                    }
                }
            }
        }

        if (empty($consultantsMap)) {
            return null;
        }

        $formatted = [];
        $femaleRegex = '/\b(irvianty|tria|ainun|rini|arita|shiera|irma|carolina|carlina|eliyana|linda|dhea|novanita|lika)\b/i';

        foreach ($consultantsMap as $name => $info) {
            $primarySub = $info['subcategories'][0] ?? 'Consulting';

            $gender = preg_match($femaleRegex, $name) ? 'female' : 'male';

            $lowerName = strtolower($name);
            $avatarFile = null;
            if (str_contains($lowerName, 'kirdi')) {
                $avatarFile = 'images/people/kirdi-putra.jpeg';
            } elseif (str_contains($lowerName, 'irvianty')) {
                $avatarFile = 'images/people/irvianty-yura.png';
            } elseif (str_contains($lowerName, 'dody')) {
                $avatarFile = 'images/people/dody-triasmara.jpeg';
            } elseif (str_contains($lowerName, 'hermanto')) {
                $avatarFile = 'images/people/hermanto.jpg';
            } elseif (str_contains($lowerName, 'ricky')) {
                $avatarFile = 'images/people/ricky-nuriady.webp';
            } elseif (str_contains($lowerName, 'ebdung')) {
                $avatarFile = 'images/people/ebdung-tripriharto.png';
            } elseif (str_contains($lowerName, 'mardigu')) {
                $avatarFile = 'images/people/mardigu-wowiek.jpeg';
            }

            $skillsListStr = implode(', ', array_slice($info['skills'], 0, 4));

            $formatted[$name] = [
                'name' => $name,
                'subcategories' => $info['subcategories'],
                'skills' => $info['skills'],
                'gender' => $gender,
                'profession' => "{$primarySub} Specialist & Consultant",
                'avatar_file' => $avatarFile,
                'bio' => [
                    "Konsultan dan praktisi profesional di bidang {$primarySub} dengan spesialisasi pada {$skillsListStr}.",
                    'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
                ],
                'certifications' => [
                    "Certified {$primarySub} Specialist",
                    'Professional Performance Coach',
                ],
                'languages' => ['Indonesia', 'English'],
            ];
        }

        return $formatted;
    }

    protected static function getDefaultConsultantsData(): array
    {
        return array (
  'Kirdi Putra' => 
  array (
    'name' => 'Kirdi Putra',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'HR & People Development',
      2 => 'Public Speaking & Voice',
      3 => 'Interpersonal Communication',
      4 => 'Commercial Transformation',
      5 => 'Behavioral & Forensic Analysis',
      6 => 'Hypnotherapy & NLP',
      7 => 'Wellbeing & Holistic Health',
      8 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Transformational Leadership',
      1 => 'Character-Based Leadership',
      2 => 'Basic Interviewing Skill',
      3 => 'Public Speaking',
      4 => 'Professional Communication',
      5 => 'Conflict Resolution & Complaint Handling',
      6 => 'Sales Booster & Powerful Selling',
      7 => 'Microexpression Analysis',
      8 => 'Deception Detection',
      9 => 'Powerful Investigative Interviewing',
      10 => 'Forensic Hypnosis & Profiling',
      11 => 'Clinical Hypnotherapy',
      12 => 'NLP Practitioner Programs',
      13 => 'Trauma Healing',
      14 => 'Stress Management',
      15 => 'Parenting & Family Wellness',
      16 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => 'images/people/kirdi-putra.jpeg',
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Transformational Leadership, Character-Based Leadership, Basic Interviewing Skill, Public Speaking.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Irvianty Yura' => 
  array (
    'name' => 'Irvianty Yura',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'Supervisory & Operations',
      2 => 'HR & People Development',
      3 => 'Interpersonal Communication',
      4 => 'Hypnotherapy & NLP',
      5 => 'Wellbeing & Holistic Health',
    ),
    'skills' => 
    array (
      0 => 'Transformational Leadership',
      1 => 'Effective Supervisory Management',
      2 => 'Learning Design',
      3 => 'Capacity Building',
      4 => 'Retirement Preparation Program',
      5 => 'Service Excellence',
      6 => 'Clinical Hypnotherapy',
      7 => 'Self Transformation & Healing',
      8 => 'Stress Management',
    ),
    'gender' => 'female',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => 'images/people/irvianty-yura.png',
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Transformational Leadership, Effective Supervisory Management, Learning Design, Capacity Building.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Arita Nurantini' => 
  array (
    'name' => 'Arita Nurantini',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'Supervisory & Operations',
      2 => 'Interpersonal Communication',
      3 => 'Occupational & Environmental Safety',
      4 => 'Hospital Operations & Governance',
      5 => 'Clinical & Medical Science',
    ),
    'skills' => 
    array (
      0 => 'Transformational Leadership',
      1 => 'Strategic Management',
      2 => 'Professional Communication',
      3 => 'Conflict Resolution & Complaint Handling',
      4 => 'Certified Risk Professional',
      5 => 'Strategic Hospital Management',
      6 => 'Hospital Administration',
      7 => 'KARS Accreditation',
      8 => 'Patient-Centered Care Culture',
      9 => 'Non-Medical Services Optimization',
      10 => 'Healthcare Hospitality',
      11 => 'Clinical Pharmacy Services',
    ),
    'gender' => 'female',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Transformational Leadership, Strategic Management, Professional Communication, Conflict Resolution & Complaint Handling.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Hermanto Kosasih' => 
  array (
    'name' => 'Hermanto Kosasih',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'HR & People Development',
      2 => 'Interpersonal Communication',
      3 => 'Quality & Process Management',
      4 => 'Behavioral & Forensic Analysis',
      5 => 'Emotional Intelligence (EQ)',
      6 => 'Hypnotherapy & NLP',
      7 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Transformational Leadership',
      1 => 'Situational Leadership',
      2 => 'Talents Mapping & Assessment',
      3 => 'Intercultural Team Facilitation',
      4 => 'Service Excellence',
      5 => 'Total Quality Management',
      6 => 'Graphology & Handwriting Analysis',
      7 => 'EQ Practitioner (6 Seconds)',
      8 => 'Social & Emotional Intelligence',
      9 => 'NLP Practitioner Programs',
      10 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => 'images/people/hermanto.jpg',
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Transformational Leadership, Situational Leadership, Talents Mapping & Assessment, Intercultural Team Facilitation.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Bayu Fiantoro' => 
  array (
    'name' => 'Bayu Fiantoro',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'HR & People Development',
      2 => 'Behavioral & Forensic Analysis',
      3 => 'Emotional Intelligence (EQ)',
      4 => 'Hypnotherapy & NLP',
      5 => 'Wellbeing & Holistic Health',
      6 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Transformational Leadership',
      1 => 'Competency Recruitment & Selection',
      2 => 'Talent & Performance Development',
      3 => 'Powerful Investigative Interviewing',
      4 => 'EQ Practitioner (6 Seconds)',
      5 => 'Clinical Hypnotherapy',
      6 => 'NLP Practitioner Programs',
      7 => 'Stress Management',
      8 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Transformational Leadership, Competency Recruitment & Selection, Talent & Performance Development, Powerful Investigative Interviewing.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Eliyana' => 
  array (
    'name' => 'Eliyana',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'Supervisory & Operations',
      2 => 'Commercial Transformation',
      3 => 'Marketing & PR',
      4 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Transformational Leadership',
      1 => 'SOP & Business Process Development',
      2 => 'Sales Capability & Strategy Execution',
      3 => 'Business Development & Marketing',
      4 => 'Coaching & Counseling',
    ),
    'gender' => 'female',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Transformational Leadership, SOP & Business Process Development, Sales Capability & Strategy Execution, Business Development & Marketing.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'dr. Tria Rosemiarti' => 
  array (
    'name' => 'dr. Tria Rosemiarti',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'Interpersonal Communication',
      2 => 'Commercial Transformation',
      3 => 'Marketing & PR',
      4 => 'Occupational & Environmental Safety',
      5 => 'Clinical & Medical Science',
    ),
    'skills' => 
    array (
      0 => 'Leading High-Performance Teams',
      1 => 'Professional Communication',
      2 => 'Service Excellence',
      3 => 'Sales Booster & Powerful Selling',
      4 => 'Public Relations & Media Handling',
      5 => 'Occupational Health & Worker Hydration',
      6 => 'Healthcare Nutrition Science',
      7 => 'Medical & Scientific Communication',
    ),
    'gender' => 'female',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Leading High-Performance Teams, Professional Communication, Service Excellence, Sales Booster & Powerful Selling.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Wicky Andry' => 
  array (
    'name' => 'Wicky Andry',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'Supervisory & Operations',
      2 => 'Interpersonal Communication',
      3 => 'Commercial Transformation',
      4 => 'Marketing & PR',
      5 => 'Emotional Intelligence (EQ)',
      6 => 'Hypnotherapy & NLP',
      7 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Leading Leaders',
      1 => 'Project Management',
      2 => 'Service Excellence',
      3 => 'Sales Booster & Powerful Selling',
      4 => 'Customer Service & Gathering',
      5 => 'EQ Practitioner (6 Seconds)',
      6 => 'NLP Practitioner Programs',
      7 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Leading Leaders, Project Management, Service Excellence, Sales Booster & Powerful Selling.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Ainun Wulandari' => 
  array (
    'name' => 'Ainun Wulandari',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'Public Speaking & Voice',
      2 => 'Interpersonal Communication',
      3 => 'Financial Planning & Risk',
      4 => 'Entrepreneurship & Business Growth',
      5 => 'Hypnotherapy & NLP',
    ),
    'skills' => 
    array (
      0 => 'Change Management',
      1 => 'Effective Presentation Skills',
      2 => 'Public Speaking',
      3 => 'Professional Communication',
      4 => 'Personal & Business Financial Planning (CFP/RFA)',
      5 => 'Commercial & Trade Strategy',
      6 => 'Clinical Hypnotherapy',
      7 => 'NLP Practitioner Programs',
      8 => 'Self Transformation & Healing',
    ),
    'gender' => 'female',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Change Management, Effective Presentation Skills, Public Speaking, Professional Communication.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Rini Haerinnisya' => 
  array (
    'name' => 'Rini Haerinnisya',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'HR & People Development',
      2 => 'Interpersonal Communication',
      3 => 'Marketing & PR',
      4 => 'Emotional Intelligence (EQ)',
      5 => 'Hypnotherapy & NLP',
      6 => 'Wellbeing & Holistic Health',
      7 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Change Management',
      1 => 'Organization & Culture Development',
      2 => 'Intercultural Team Facilitation',
      3 => 'Strategic Marcomm',
      4 => 'Digital Marketing & Acceleration',
      5 => 'EQ Practitioner (6 Seconds)',
      6 => 'Social & Emotional Intelligence',
      7 => 'NLP Practitioner Programs',
      8 => 'Mindfulness',
      9 => 'Yoga Anatomy & Detox',
      10 => 'Life Coaching',
      11 => 'Executive Coaching',
      12 => 'Strength-Based Coaching',
      13 => 'Clean Language & Symbolic Modelling',
    ),
    'gender' => 'female',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Change Management, Organization & Culture Development, Intercultural Team Facilitation, Strategic Marcomm.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'I Nyoman Sri Aryana' => 
  array (
    'name' => 'I Nyoman Sri Aryana',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'HR & People Development',
      2 => 'Marketing & PR',
      3 => 'Behavioral & Forensic Analysis',
      4 => 'Financial Planning & Risk',
      5 => 'Wellbeing & Holistic Health',
    ),
    'skills' => 
    array (
      0 => 'Self Leadership',
      1 => 'Competency Recruitment & Selection',
      2 => 'Organization & Culture Development',
      3 => 'MICE Operations',
      4 => 'Graphology & Handwriting Analysis',
      5 => 'Personal & Business Financial Planning (CFP/RFA)',
      6 => 'Ayurvedic Therapies',
    ),
    'gender' => 'male',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Self Leadership, Competency Recruitment & Selection, Organization & Culture Development, MICE Operations.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Doni Mandarta' => 
  array (
    'name' => 'Doni Mandarta',
    'subcategories' => 
    array (
      0 => 'Executive Leadership',
      1 => 'Supervisory & Operations',
      2 => 'HR & People Development',
      3 => 'Interpersonal Communication',
    ),
    'skills' => 
    array (
      0 => 'Leadership & Management Development',
      1 => 'Creative Problem Solving & Analytical Thinking',
      2 => 'Impactful Learning Design',
      3 => 'Service Excellence',
    ),
    'gender' => 'male',
    'profession' => 'Executive Leadership Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Executive Leadership dengan spesialisasi pada Leadership & Management Development, Creative Problem Solving & Analytical Thinking, Impactful Learning Design, Service Excellence.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Executive Leadership Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Sandi Utama Suntara' => 
  array (
    'name' => 'Sandi Utama Suntara',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'HR & People Development',
      2 => 'Public Speaking & Voice',
      3 => 'Interpersonal Communication',
      4 => 'Commercial Transformation',
      5 => 'Entrepreneurship & Business Growth',
      6 => 'Hypnotherapy & NLP',
    ),
    'skills' => 
    array (
      0 => 'Strategic Management',
      1 => 'Managerial Skills',
      2 => 'Workplace Transformation',
      3 => 'Talent & Performance Development',
      4 => 'Effective Presentation Skills',
      5 => 'Professional Communication',
      6 => 'Sales Transformation',
      7 => 'Commercial Excellence',
      8 => 'Commercial & Trade Strategy',
      9 => 'Clinical Hypnotherapy',
      10 => 'NLP Practitioner Programs',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada Strategic Management, Managerial Skills, Workplace Transformation, Talent & Performance Development.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Edi Purnomo' => 
  array (
    'name' => 'Edi Purnomo',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'Interpersonal Communication',
      2 => 'Commercial Transformation',
      3 => 'Marketing & PR',
      4 => 'Hypnotherapy & NLP',
      5 => 'Life & Executive Coaching',
      6 => 'Hospital Operations & Governance',
    ),
    'skills' => 
    array (
      0 => 'Strategic Management',
      1 => 'Service Excellence',
      2 => 'Sales Booster & Powerful Selling',
      3 => 'Digital Marketing & Acceleration',
      4 => 'Hospitality Management & Omotenashi',
      5 => 'NLP Practitioner Programs',
      6 => 'Executive Coaching',
      7 => 'Healthcare Hospitality',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada Strategic Management, Service Excellence, Sales Booster & Powerful Selling, Digital Marketing & Acceleration.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Herdianto Purba' => 
  array (
    'name' => 'Herdianto Purba',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'Public Speaking & Voice',
      2 => 'Interpersonal Communication',
      3 => 'Commercial Transformation',
      4 => 'Financial Planning & Risk',
      5 => 'Emotional Intelligence (EQ)',
      6 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Effective Supervisory Management',
      1 => 'Managerial Skills',
      2 => 'Creative Problem Solving & Analytical Thinking',
      3 => 'Effective Presentation Skills',
      4 => 'Professional Communication',
      5 => 'Conflict Resolution & Complaint Handling',
      6 => 'Service Excellence',
      7 => 'Key Account Management',
      8 => 'Sales Booster & Powerful Selling',
      9 => 'Corporate Credit Analysis',
      10 => 'Positive Mental Attitude (PMA)',
      11 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada Effective Supervisory Management, Managerial Skills, Creative Problem Solving & Analytical Thinking, Effective Presentation Skills.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Imam Kurniawan' => 
  array (
    'name' => 'Imam Kurniawan',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'Marketing & PR',
      2 => 'Occupational & Environmental Safety',
      3 => 'Financial Planning & Risk',
    ),
    'skills' => 
    array (
      0 => 'Managerial Skills',
      1 => 'Public Relations & Media Handling',
      2 => 'Advertising & CSR Strategy',
      3 => 'AMDAL (Environmental Impact Analysis)',
      4 => 'Hazardous Waste Management (B3)',
      5 => 'Technical & Maintenance Operations',
      6 => 'Purchasing & Operational Management',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada Managerial Skills, Public Relations & Media Handling, Advertising & CSR Strategy, AMDAL (Environmental Impact Analysis).',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Ady Subagya' => 
  array (
    'name' => 'Ady Subagya',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'Quality & Process Management',
      2 => 'Occupational & Environmental Safety',
      3 => 'Hypnotherapy & NLP',
    ),
    'skills' => 
    array (
      0 => 'Project Management',
      1 => 'SOP & Business Process Development',
      2 => 'Creative Problem Solving & Analytical Thinking',
      3 => 'ISO Compliance & Quality Advisory',
      4 => 'Total Quality Management',
      5 => 'Business Process Reengineering (BPR)',
      6 => 'Visual Office Management (5S)',
      7 => 'Document Control & Electronic Filing',
      8 => 'Behavioral Safety & OHSAS 18001 / ISO 45001',
      9 => 'Mind Technology',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada Project Management, SOP & Business Process Development, Creative Problem Solving & Analytical Thinking, ISO Compliance & Quality Advisory.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Arya Arland' => 
  array (
    'name' => 'Arya Arland',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'Public Speaking & Voice',
      2 => 'Media & Entertainment',
      3 => 'Marketing & PR',
    ),
    'skills' => 
    array (
      0 => 'Project Management',
      1 => 'Voice Over & Dubbing',
      2 => 'Radio Broadcasting',
      3 => 'Strategic Marcomm',
      4 => 'Public Relations & Media Handling',
      5 => 'Brand Image & Crisis Communication',
      6 => 'Digital Marketing & Acceleration',
      7 => 'Advertising & CSR Strategy',
      8 => 'Event Project Management',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada Project Management, Voice Over & Dubbing, Radio Broadcasting, Strategic Marcomm.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Ricky Nuriadi' => 
  array (
    'name' => 'Ricky Nuriadi',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'HR & People Development',
      2 => 'Public Speaking & Voice',
      3 => 'Media & Entertainment',
      4 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Project Management',
      1 => 'Creative Problem Solving & Analytical Thinking',
      2 => 'Talent & Performance Development',
      3 => 'Organization & Culture Development',
      4 => 'Effective Presentation Skills',
      5 => 'Public Speaking',
      6 => 'Assertive Communication',
      7 => 'Master of Ceremony (MC)',
      8 => 'Life Coaching',
      9 => 'Executive Coaching',
      10 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => 'images/people/ricky-nuriady.webp',
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada Project Management, Creative Problem Solving & Analytical Thinking, Talent & Performance Development, Organization & Culture Development.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Dody Triasmara' => 
  array (
    'name' => 'Dody Triasmara',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'HR & People Development',
      2 => 'Marketing & PR',
      3 => 'Quality & Process Management',
      4 => 'Behavioral & Forensic Analysis',
      5 => 'Financial Planning & Risk',
      6 => 'Hypnotherapy & NLP',
      7 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'SOP & Business Process Development',
      1 => 'Creative Problem Solving & Analytical Thinking',
      2 => 'Competency Recruitment & Selection',
      3 => 'Talent & Performance Development',
      4 => 'Basic Interviewing Skill',
      5 => 'Customer Service & Gathering',
      6 => 'Total Quality Management',
      7 => 'Lean Sigma',
      8 => 'Powerful Investigative Interviewing',
      9 => 'Corporate Credit Analysis',
      10 => 'Basic Credit Analysis & Marketing',
      11 => 'Clinical Hypnotherapy',
      12 => 'NLP Practitioner Programs',
      13 => 'Parenting & Family Wellness',
      14 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => 'images/people/dody-triasmara.jpeg',
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada SOP & Business Process Development, Creative Problem Solving & Analytical Thinking, Competency Recruitment & Selection, Talent & Performance Development.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Agus Sofian' => 
  array (
    'name' => 'Agus Sofian',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'Financial Planning & Risk',
    ),
    'skills' => 
    array (
      0 => 'SOP & Business Process Development',
      1 => 'Personal & Business Financial Planning (CFP/RFA)',
      2 => 'Corporate Credit Analysis',
      3 => 'Tax Planning & Fiscal Reporting',
      4 => 'Cost Accounting & Manufacturing Cost',
      5 => 'Accounting System & ERP Implementation',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada SOP & Business Process Development, Personal & Business Financial Planning (CFP/RFA), Corporate Credit Analysis, Tax Planning & Fiscal Reporting.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Agus Hertianto' => 
  array (
    'name' => 'Agus Hertianto',
    'subcategories' => 
    array (
      0 => 'Supervisory & Operations',
      1 => 'Occupational & Environmental Safety',
      2 => 'Fraud & Financial Audit',
      3 => 'Financial Planning & Risk',
    ),
    'skills' => 
    array (
      0 => 'SOP & Business Process Development',
      1 => 'Operational & Strategic Risk Management',
      2 => 'Fraud Investigation & Awareness',
      3 => 'Internal Audit & Verification',
      4 => 'Zero-Based Productivity & Budgeting',
      5 => 'Procurement & e-Procurement Excellence',
    ),
    'gender' => 'male',
    'profession' => 'Supervisory & Operations Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Supervisory & Operations dengan spesialisasi pada SOP & Business Process Development, Operational & Strategic Risk Management, Fraud Investigation & Awareness, Internal Audit & Verification.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Supervisory & Operations Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Carolina M. H. Purwanti' => 
  array (
    'name' => 'Carolina M. H. Purwanti',
    'subcategories' => 
    array (
      0 => 'HR & People Development',
      1 => 'Interpersonal Communication',
      2 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Competency Recruitment & Selection',
      1 => 'Talent & Performance Development',
      2 => 'Organization & Culture Development',
      3 => 'Conflict Resolution & Complaint Handling',
      4 => 'Life Coaching',
      5 => 'Executive Coaching',
      6 => 'Individual & Group Counseling',
    ),
    'gender' => 'female',
    'profession' => 'HR & People Development Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang HR & People Development dengan spesialisasi pada Competency Recruitment & Selection, Talent & Performance Development, Organization & Culture Development, Conflict Resolution & Complaint Handling.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified HR & People Development Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Carlina Agnes Patuwo' => 
  array (
    'name' => 'Carlina Agnes Patuwo',
    'subcategories' => 
    array (
      0 => 'HR & People Development',
      1 => 'Interpersonal Communication',
      2 => 'Marketing & PR',
      3 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Competency Recruitment & Selection',
      1 => 'Talent & Performance Development',
      2 => 'HR Policy & HRIS Implementation',
      3 => 'Secretarial & Office Management',
      4 => 'Professional Communication',
      5 => 'Public Relations & Media Handling',
      6 => 'Executive Coaching',
    ),
    'gender' => 'female',
    'profession' => 'HR & People Development Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang HR & People Development dengan spesialisasi pada Competency Recruitment & Selection, Talent & Performance Development, HR Policy & HRIS Implementation, Secretarial & Office Management.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified HR & People Development Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Sumantri' => 
  array (
    'name' => 'Sumantri',
    'subcategories' => 
    array (
      0 => 'HR & People Development',
      1 => 'Quality & Process Management',
      2 => 'Occupational & Environmental Safety',
      3 => 'Cybersecurity & IT Infrastructure',
    ),
    'skills' => 
    array (
      0 => 'Competency Recruitment & Selection',
      1 => 'Scrum & Agile Methodologies',
      2 => 'Defensive Driving & Fleet Safety',
      3 => 'Database Management & System Analysis',
    ),
    'gender' => 'male',
    'profession' => 'HR & People Development Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang HR & People Development dengan spesialisasi pada Competency Recruitment & Selection, Scrum & Agile Methodologies, Defensive Driving & Fleet Safety, Database Management & System Analysis.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified HR & People Development Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Mohamad Yunus' => 
  array (
    'name' => 'Mohamad Yunus',
    'subcategories' => 
    array (
      0 => 'HR & People Development',
      1 => 'Interpersonal Communication',
      2 => 'Behavioral & Forensic Analysis',
      3 => 'Hypnotherapy & NLP',
      4 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Competency Recruitment & Selection',
      1 => 'Professional Communication',
      2 => 'Graphology & Handwriting Analysis',
      3 => 'Statement Analysis & Lie Detection',
      4 => 'Clinical Hypnotherapy',
      5 => 'NLP Practitioner Programs',
      6 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'HR & People Development Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang HR & People Development dengan spesialisasi pada Competency Recruitment & Selection, Professional Communication, Graphology & Handwriting Analysis, Statement Analysis & Lie Detection.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified HR & People Development Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Cahyadi Pakeh' => 
  array (
    'name' => 'Cahyadi Pakeh',
    'subcategories' => 
    array (
      0 => 'HR & People Development',
      1 => 'Public Speaking & Voice',
      2 => 'Media & Entertainment',
      3 => 'Interpersonal Communication',
    ),
    'skills' => 
    array (
      0 => 'Talent & Performance Development',
      1 => 'Effective Presentation Skills',
      2 => 'Public Speaking',
      3 => 'Master of Ceremony (MC)',
      4 => 'Professional Communication',
      5 => 'Service Excellence',
    ),
    'gender' => 'male',
    'profession' => 'HR & People Development Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang HR & People Development dengan spesialisasi pada Talent & Performance Development, Effective Presentation Skills, Public Speaking, Master of Ceremony (MC).',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified HR & People Development Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Rifky Diaz Farhan Pakaya' => 
  array (
    'name' => 'Rifky Diaz Farhan Pakaya',
    'subcategories' => 
    array (
      0 => 'HR & People Development',
      1 => 'Interpersonal Communication',
      2 => 'Language & Curriculum Development',
    ),
    'skills' => 
    array (
      0 => 'Organization & Culture Development',
      1 => 'Professional Communication',
      2 => 'International Communication Architecture',
      3 => 'CEFR & Cambridge Curriculum Alignment',
    ),
    'gender' => 'male',
    'profession' => 'HR & People Development Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang HR & People Development dengan spesialisasi pada Organization & Culture Development, Professional Communication, International Communication Architecture, CEFR & Cambridge Curriculum Alignment.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified HR & People Development Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Rahmad Syah' => 
  array (
    'name' => 'Rahmad Syah',
    'subcategories' => 
    array (
      0 => 'HR & People Development',
      1 => 'Public Speaking & Voice',
      2 => 'Behavioral & Forensic Analysis',
      3 => 'Hypnotherapy & NLP',
      4 => 'Life & Executive Coaching',
      5 => 'Data Science & Analytics',
    ),
    'skills' => 
    array (
      0 => 'Impactful Learning Design',
      1 => 'Public Speaking',
      2 => 'Face Reading & Graphology',
      3 => 'Clinical Hypnotherapy',
      4 => 'NLP Practitioner Programs',
      5 => 'Coaching & Counseling',
      6 => 'AI Prompting / ChatGPT Prompt Specialist',
    ),
    'gender' => 'male',
    'profession' => 'HR & People Development Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang HR & People Development dengan spesialisasi pada Impactful Learning Design, Public Speaking, Face Reading & Graphology, Clinical Hypnotherapy.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified HR & People Development Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Rudy Yesaya' => 
  array (
    'name' => 'Rudy Yesaya',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Media & Entertainment',
      2 => 'Interpersonal Communication',
      3 => 'Marketing & PR',
    ),
    'skills' => 
    array (
      0 => 'Effective Presentation Skills',
      1 => 'Vocal & Singing Coach',
      2 => 'Master of Ceremony (MC)',
      3 => 'Moderator',
      4 => 'Professional Communication',
      5 => 'Strategic Marcomm',
    ),
    'gender' => 'male',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Effective Presentation Skills, Vocal & Singing Coach, Master of Ceremony (MC), Moderator.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'dr. Indra K. Muhtadi' => 
  array (
    'name' => 'dr. Indra K. Muhtadi',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Media & Entertainment',
      2 => 'Interpersonal Communication',
      3 => 'Hypnotherapy & NLP',
      4 => 'Wellbeing & Holistic Health',
      5 => 'Clinical & Medical Science',
    ),
    'skills' => 
    array (
      0 => 'Effective Presentation Skills',
      1 => 'Public Speaking',
      2 => 'Radio Broadcasting',
      3 => 'Professional Communication',
      4 => 'Clinical Hypnotherapy',
      5 => 'NLP Practitioner Programs',
      6 => 'Stress Management',
      7 => 'Medical & Scientific Communication',
    ),
    'gender' => 'male',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Effective Presentation Skills, Public Speaking, Radio Broadcasting, Professional Communication.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Mada Aryanugraha' => 
  array (
    'name' => 'Mada Aryanugraha',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Financial Planning & Risk',
      2 => 'Entrepreneurship & Business Growth',
      3 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Public Speaking',
      1 => 'Personal & Business Financial Planning (CFP/RFA)',
      2 => 'Insurance & Financial Risk Management',
      3 => 'SME Business Coaching',
      4 => 'Parenting & Family Wellness',
    ),
    'gender' => 'male',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Public Speaking, Personal & Business Financial Planning (CFP/RFA), Insurance & Financial Risk Management, SME Business Coaching.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Shiera Theresia' => 
  array (
    'name' => 'Shiera Theresia',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Media & Entertainment',
      2 => 'Interpersonal Communication',
      3 => 'Marketing & PR',
    ),
    'skills' => 
    array (
      0 => 'Public Speaking',
      1 => 'Voice Over & Dubbing',
      2 => 'Master of Ceremony (MC)',
      3 => 'TV & Event Host',
      4 => 'Radio Broadcasting',
      5 => 'Acting',
      6 => 'Modeling',
      7 => 'Personal Branding & Professional Grooming',
      8 => 'Brand Image & Crisis Communication',
      9 => 'Digital Marketing & Acceleration',
      10 => 'Event Project Management',
      11 => 'Wedding & Party Organizing',
      12 => 'Customer Service & Gathering',
    ),
    'gender' => 'female',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Public Speaking, Voice Over & Dubbing, Master of Ceremony (MC), TV & Event Host.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Lika Satvarini' => 
  array (
    'name' => 'Lika Satvarini',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Interpersonal Communication',
      2 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Public Speaking',
      1 => 'Professional Communication',
      2 => 'Service Excellence',
      3 => 'Personal Branding & Professional Grooming',
      4 => 'Table Manners & Business Etiquette',
      5 => 'Executive Coaching',
    ),
    'gender' => 'female',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Public Speaking, Professional Communication, Service Excellence, Personal Branding & Professional Grooming.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Eka J. Budhiman' => 
  array (
    'name' => 'Eka J. Budhiman',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Commercial Transformation',
      2 => 'Marketing & PR',
      3 => 'Financial Planning & Risk',
      4 => 'Data Science & Analytics',
    ),
    'skills' => 
    array (
      0 => 'Public Speaking',
      1 => 'Consultative Selling',
      2 => 'Strategic Marcomm',
      3 => 'Purchasing & Operational Management',
      4 => 'AI Prompting / ChatGPT Prompt Specialist',
    ),
    'gender' => 'male',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Public Speaking, Consultative Selling, Strategic Marcomm, Purchasing & Operational Management.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Linda Octarina' => 
  array (
    'name' => 'Linda Octarina',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Interpersonal Communication',
      2 => 'Behavioral & Forensic Analysis',
      3 => 'Hypnotherapy & NLP',
      4 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Public Speaking',
      1 => 'Negotiation Skills',
      2 => 'Microexpression Analysis',
      3 => 'Clinical Hypnotherapy',
      4 => 'NLP Practitioner Programs',
      5 => 'Executive Coaching',
    ),
    'gender' => 'female',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Public Speaking, Negotiation Skills, Microexpression Analysis, Clinical Hypnotherapy.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Dhea Dewanti' => 
  array (
    'name' => 'Dhea Dewanti',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Data Science & Analytics',
    ),
    'skills' => 
    array (
      0 => 'Public Speaking',
      1 => 'Data Analysis & Machine Learning',
      2 => 'Data Visualization & Dashboarding',
      3 => 'Predictive Analytics & Forecasting',
    ),
    'gender' => 'female',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Public Speaking, Data Analysis & Machine Learning, Data Visualization & Dashboarding, Predictive Analytics & Forecasting.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Ludwig Suparmo' => 
  array (
    'name' => 'Ludwig Suparmo',
    'subcategories' => 
    array (
      0 => 'Public Speaking & Voice',
      1 => 'Interpersonal Communication',
      2 => 'Marketing & PR',
    ),
    'skills' => 
    array (
      0 => 'Assertive Communication',
      1 => 'Conflict Resolution & Complaint Handling',
      2 => 'Public Relations & Media Handling',
      3 => 'Brand Image & Crisis Communication',
      4 => 'Digital Marketing & Acceleration',
    ),
    'gender' => 'male',
    'profession' => 'Public Speaking & Voice Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Public Speaking & Voice dengan spesialisasi pada Assertive Communication, Conflict Resolution & Complaint Handling, Public Relations & Media Handling, Brand Image & Crisis Communication.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Public Speaking & Voice Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Douwes Lasmana' => 
  array (
    'name' => 'Douwes Lasmana',
    'subcategories' => 
    array (
      0 => 'Interpersonal Communication',
      1 => 'Marketing & PR',
      2 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Service Excellence',
      1 => 'Public Relations & Media Handling',
      2 => 'Digital Marketing & Acceleration',
      3 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Interpersonal Communication Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Interpersonal Communication dengan spesialisasi pada Service Excellence, Public Relations & Media Handling, Digital Marketing & Acceleration, Coaching & Counseling.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Interpersonal Communication Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Fandi Murdani' => 
  array (
    'name' => 'Fandi Murdani',
    'subcategories' => 
    array (
      0 => 'Commercial Transformation',
      1 => 'Financial Planning & Risk',
      2 => 'Life & Executive Coaching',
    ),
    'skills' => 
    array (
      0 => 'Consultative Selling',
      1 => 'Personal & Business Financial Planning (CFP/RFA)',
      2 => 'Insurance & Financial Risk Management',
      3 => 'Coaching & Counseling',
    ),
    'gender' => 'male',
    'profession' => 'Commercial Transformation Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Commercial Transformation dengan spesialisasi pada Consultative Selling, Personal & Business Financial Planning (CFP/RFA), Insurance & Financial Risk Management, Coaching & Counseling.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Commercial Transformation Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Irma Sustika' => 
  array (
    'name' => 'Irma Sustika',
    'subcategories' => 
    array (
      0 => 'Commercial Transformation',
      1 => 'Marketing & PR',
      2 => 'Financial Planning & Risk',
      3 => 'Entrepreneurship & Business Growth',
      4 => 'Hypnotherapy & NLP',
    ),
    'skills' => 
    array (
      0 => 'Sales Booster & Powerful Selling',
      1 => 'Sales Force Motivation',
      2 => 'Event Project Management',
      3 => 'Customer Service & Gathering',
      4 => 'Corporate Credit Analysis',
      5 => 'Insurance & Financial Risk Management',
      6 => 'SME Business Coaching',
      7 => 'Women Entrepreneurship',
      8 => 'Startup Business Mentoring',
      9 => 'Clinical Hypnotherapy',
    ),
    'gender' => 'female',
    'profession' => 'Commercial Transformation Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Commercial Transformation dengan spesialisasi pada Sales Booster & Powerful Selling, Sales Force Motivation, Event Project Management, Customer Service & Gathering.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Commercial Transformation Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Candra Prayogi' => 
  array (
    'name' => 'Candra Prayogi',
    'subcategories' => 
    array (
      0 => 'Marketing & PR',
    ),
    'skills' => 
    array (
      0 => 'Visual Branding & Graphic Design',
      1 => 'Commercial Photography & Art Direction',
      2 => 'Digital Imaging & UI/UX Design',
    ),
    'gender' => 'male',
    'profession' => 'Marketing & PR Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Marketing & PR dengan spesialisasi pada Visual Branding & Graphic Design, Commercial Photography & Art Direction, Digital Imaging & UI/UX Design.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Marketing & PR Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Anggoro Anwar Prasherio' => 
  array (
    'name' => 'Anggoro Anwar Prasherio',
    'subcategories' => 
    array (
      0 => 'Marketing & PR',
    ),
    'skills' => 
    array (
      0 => 'Visual Branding & Graphic Design',
      1 => 'Commercial Photography & Art Direction',
      2 => 'Digital Imaging & UI/UX Design',
    ),
    'gender' => 'male',
    'profession' => 'Marketing & PR Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Marketing & PR dengan spesialisasi pada Visual Branding & Graphic Design, Commercial Photography & Art Direction, Digital Imaging & UI/UX Design.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Marketing & PR Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Shandy Susanto' => 
  array (
    'name' => 'Shandy Susanto',
    'subcategories' => 
    array (
      0 => 'Marketing & PR',
      1 => 'Financial Planning & Risk',
      2 => 'Entrepreneurship & Business Growth',
    ),
    'skills' => 
    array (
      0 => 'Event Project Management',
      1 => 'Food & Beverage Service & Mixology',
      2 => 'Purchasing & Operational Management',
      3 => 'Commercial & Trade Strategy',
    ),
    'gender' => 'male',
    'profession' => 'Marketing & PR Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Marketing & PR dengan spesialisasi pada Event Project Management, Food & Beverage Service & Mixology, Purchasing & Operational Management, Commercial & Trade Strategy.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Marketing & PR Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Novanita Triyanti' => 
  array (
    'name' => 'Novanita Triyanti',
    'subcategories' => 
    array (
      0 => 'Occupational & Environmental Safety',
    ),
    'skills' => 
    array (
      0 => 'Behavioral Safety & OHSAS 18001 / ISO 45001',
      1 => 'SMK3 & Job Safety Analysis (JSA)',
      2 => 'Accident Investigation & HAZOPS',
      3 => 'Occupational Health & Worker Hydration',
    ),
    'gender' => 'female',
    'profession' => 'Occupational & Environmental Safety Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Occupational & Environmental Safety dengan spesialisasi pada Behavioral Safety & OHSAS 18001 / ISO 45001, SMK3 & Job Safety Analysis (JSA), Accident Investigation & HAZOPS, Occupational Health & Worker Hydration.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Occupational & Environmental Safety Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Tides Anugraha' => 
  array (
    'name' => 'Tides Anugraha',
    'subcategories' => 
    array (
      0 => 'Occupational & Environmental Safety',
      1 => 'Cybersecurity & IT Infrastructure',
    ),
    'skills' => 
    array (
      0 => 'Operational & Strategic Risk Management',
      1 => 'Cybersecurity & PDP Consultation',
      2 => 'Penetration Testing & Security Audit',
      3 => 'Incident Response (CSIRT) & Managed Security',
      4 => 'IT Infrastructure & Telecom Engineering',
    ),
    'gender' => 'male',
    'profession' => 'Occupational & Environmental Safety Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Occupational & Environmental Safety dengan spesialisasi pada Operational & Strategic Risk Management, Cybersecurity & PDP Consultation, Penetration Testing & Security Audit, Incident Response (CSIRT) & Managed Security.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Occupational & Environmental Safety Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
  'Davy Rinaldi Latupeirissa' => 
  array (
    'name' => 'Davy Rinaldi Latupeirissa',
    'subcategories' => 
    array (
      0 => 'Fraud & Financial Audit',
      1 => 'Behavioral & Forensic Analysis',
    ),
    'skills' => 
    array (
      0 => 'Fraud Investigation & Awareness',
      1 => 'Internal Audit & Verification',
      2 => 'Credit Card & Internet Fraud',
      3 => 'Expert Auditing Implementation',
      4 => 'Report Writing Fraud',
      5 => 'Powerful Investigative Interviewing',
      6 => 'Forensic Hypnosis & Profiling',
      7 => 'Graphology & Handwriting Analysis',
    ),
    'gender' => 'male',
    'profession' => 'Fraud & Financial Audit Specialist & Consultant',
    'avatar_file' => NULL,
    'bio' => 
    array (
      0 => 'Konsultan dan praktisi profesional di bidang Fraud & Financial Audit dengan spesialisasi pada Fraud Investigation & Awareness, Internal Audit & Verification, Credit Card & Internet Fraud, Expert Auditing Implementation.',
      1 => 'Berpengalaman mendampingi individu maupun perusahaan dalam menyelesaikan tantangan strategis, meningkatkan produktivitas, serta mencapai target performa secara berkelanjutan.',
    ),
    'certifications' => 
    array (
      0 => 'Certified Fraud & Financial Audit Specialist',
      1 => 'Professional Performance Coach',
    ),
    'languages' => 
    array (
      0 => 'Indonesia',
      1 => 'English',
    ),
  ),
);
    }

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
            'Six Sigma Green Belt',
            'ISO 27001 Lead Auditor',
        ];
    }

    public static function getPackagePriceOptions(): array
    {
        return [
            150000, 200000, 250000, 300000, 350000, 400000, 450000, 500000, 600000, 750000,
        ];
    }

    public static function getPackageTemplates(): array
    {
        return [
            [
                'name' => 'Sesi Konsultasi & Bedah Kasus Express',
                'duration_minutes' => 45,
                'description' => '<p>Sesi konsultasi intensif untuk mendiskusikan masalah spesifik, me-review kendala teknis atau strategi, dan mendapatkan arahan solusi langsung dari pakar.</p><ul><li>Diskusi 1-on-1 langsung via Google Meet</li><li>Review dokumen/studi kasus awal</li><li>Rekomendasi langkah taktis (Action Items)</li></ul>',
                'sort_order' => 1,
            ],
            [
                'name' => 'Pendampingan & Penyusunan Strategi Komprehensif',
                'duration_minutes' => 90,
                'description' => '<p>Layanan konsultasi mendalam yang mencakup analisis akar masalah, penyusunan roadmap strategi, serta rekomendasi best-practice industri.</p><ul><li>Sesi interaktif 90 menit</li><li>Analisis mendalam &amp; bedah masalah</li><li>Penyusunan Roadmap / Strategy Framework</li><li>Ringkasan Hasil Konsultasi (PDF) &amp; Rekomendasi Tindak Lanjut</li></ul>',
                'sort_order' => 2,
            ],
        ];
    }

    public static function getPreConsultationQuestionsPool(): array
    {
        return [
            [
                'Tuliskan secara singkat kendala atau tantangan utama yang ingin Anda konsultasikan.',
                'Apa target akhir atau hasil yang ingin Anda capai setelah sesi ini?',
                'Apakah ada berkas/dokumen penunjang yang sudah disiapkan untuk ditinjau?',
            ],
            [
                'Jelaskan konteks singkat masalah saat ini (personal / bisnis).',
                'Apa langkah yang sudah pernah dicoba sebelumnya?',
                'Apa harapan terbesar Anda dari konsultan pada sesi pertama ini?',
            ],
            [
                'Apa aspek spesifik yang paling mendesak untuk dibahas?',
                'Apakah ini konsultasi pertama Anda untuk topik ini?',
            ],
        ];
    }
}