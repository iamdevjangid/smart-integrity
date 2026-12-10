<?php
declare(strict_types=1);

function seed_initial_data(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $defaultHash = password_hash('Password@123', PASSWORD_BCRYPT);

    // 1. Users: Prof. Bhagyesh Malkan (Faculty) + Harshika Guhe & Peer Students
    $insertUser = $pdo->prepare('
        INSERT INTO users (full_name, email, password_hash, role, roll_or_emp_id, department)
        VALUES (:full_name, :email, :password_hash, :role, :roll_or_emp_id, :department)
    ');

    $users = [
        ['Prof. Bhagyesh Malkan', 'malkan@citypride.edu', $defaultHash, 'faculty', 'FAC-BCA-101', 'Department of Computer Application'],
        ['Harshika Guhe', 'harshika@citypride.edu', $defaultHash, 'student', 'BCA3-2026-014', 'Bachelor of Computer Application (Sem VI)'],
        ['Aarav Deshmukh', 'aarav@citypride.edu', $defaultHash, 'student', 'BCA3-2026-002', 'Bachelor of Computer Application (Sem VI)'],
        ['Sneha Kulkarni', 'sneha@citypride.edu', $defaultHash, 'student', 'BCA3-2026-021', 'Bachelor of Computer Application (Sem VI)'],
        ['Rohan Sharma', 'rohan@citypride.edu', $defaultHash, 'student', 'BCA3-2026-018', 'Bachelor of Computer Application (Sem VI)'],
    ];

    foreach ($users as $u) {
        $insertUser->execute([
            ':full_name' => $u[0],
            ':email' => $u[1],
            ':password_hash' => $u[2],
            ':role' => $u[3],
            ':roll_or_emp_id' => $u[4],
            ':department' => $u[5],
        ]);
    }

    $facultyId = (int)$pdo->query("SELECT user_id FROM users WHERE email = 'malkan@citypride.edu'")->fetchColumn();
    $harshikaId = (int)$pdo->query("SELECT user_id FROM users WHERE email = 'harshika@citypride.edu'")->fetchColumn();
    $aaravId = (int)$pdo->query("SELECT user_id FROM users WHERE email = 'aarav@citypride.edu'")->fetchColumn();
    $snehaId = (int)$pdo->query("SELECT user_id FROM users WHERE email = 'sneha@citypride.edu'")->fetchColumn();
    $rohanId = (int)$pdo->query("SELECT user_id FROM users WHERE email = 'rohan@citypride.edu'")->fetchColumn();

    // 2. Assignment Drives
    $insertAssign = $pdo->prepare('
        INSERT INTO assignments (faculty_id, subject_code, title, description, due_date, max_marks)
        VALUES (:faculty_id, :subject_code, :title, :description, :due_date, :max_marks)
    ');

    $assignments = [
        [
            $facultyId,
            'BCA-301',
            'Natural Language Processing & Vector Space Models',
            'Write a 200-400 word technical essay explaining how TF-IDF weighting and Cosine Similarity detect semantic similarity in academic documents. Submit original work in .pdf or .txt format.',
            date('Y-m-d 23:59:00', strtotime('+7 days')),
            100,
        ],
        [
            $facultyId,
            'BCA-302',
            'On-Premises Database Security & Student Privacy',
            'Analyze why hosting relational student records inside an institutional MySQL database improves legal compliance compared to external SaaS cloud aggregators.',
            date('Y-m-d 23:59:00', strtotime('+14 days')),
            100,
        ],
        [
            $facultyId,
            'BCA-303',
            'Agile-Iterative SDLC for Microservice Web Portals',
            'Discuss the benefits of decoupling a PHP presentation frontend from a Python Flask REST microservice during iterative software development.',
            date('Y-m-d 23:59:00', strtotime('+21 days')),
            100,
        ],
    ];

    foreach ($assignments as $a) {
        $insertAssign->execute([
            ':faculty_id' => $a[0],
            ':subject_code' => $a[1],
            ':title' => $a[2],
            ':description' => $a[3],
            ':due_date' => $a[4],
            ':max_marks' => $a[5],
        ]);
    }

    $a1 = (int)$pdo->query("SELECT assignment_id FROM assignments WHERE subject_code = 'BCA-301'")->fetchColumn();
    $a2 = (int)$pdo->query("SELECT assignment_id FROM assignments WHERE subject_code = 'BCA-302'")->fetchColumn();

    // 3. Seed realistic submissions & pre-computed authentic reports (including Green, Yellow, Red examples)
    $aaravText = "When our class started testing document search last week, I noticed something funny! Exact keyword matching breaks down the moment two students swap a word like 'fast' for 'quick'. That is why Salton's vector space model matters so much in practice. Every document becomes a point in high-dimensional word space, and TF-IDF downweights boring words like 'system' or 'data' that appear everywhere. Once you normalize those term vectors, cosine similarity measures the angle between them rather than raw page length. Personally, I found that comparing a two-page lab writeup against a ten-page seminar report still works fairly! Without length normalization, longer essays would dominate every match score.";

    $snehaText = "When our lab batch tested text matching earlier, I observed how exact string checks fail when students replace words like rapid with swift. Salton's vector space approach solves this issue in practice by turning each submission into a numerical vector. Using TF-IDF weighting reduces common terms that appear across all reports while highlighting rare technical terms. After normalizing these term vectors, cosine similarity calculates the angle between documents instead of comparing raw page length. Even when comparing a short two-page report against a ten-page essay, the directional angle stays reliable. However, without vector normalization, longer assignments would skew the matching result.";

    $rohanText = "Furthermore, Natural Language Processing plays a pivotal role in modern academic evaluation frameworks. Additionally, TF-IDF vectorization transforms unstructured textual documents into structured numerical representations that facilitate automated analysis. Moreover, cosine similarity serves as an essential component for measuring semantic alignment between multi-dimensional document vectors. Consequently, educational institutions can leverage these robust methodologies to optimize performance and enhance efficiency across assessment pipelines. In conclusion, integrating statistical vector space modeling ensures a comprehensive overview of textual originality in today's rapidly evolving academic landscape.";

    $harshikaText = "Keeping student assignments inside our college's own MySQL server solves two real headaches at once. First, nobody wants draft project reports floating around third-party cloud buckets where students have zero control over retention policies. Second, our department gets an instant historical archive across semesters! During our prototype testing at City Pride College, storing extracted text directly alongside submission metadata made peer cross-checking noticeably faster. Sure, managing local backups takes discipline from the IT team—we learned that the hard way during lab trials. Still, keeping academic records on-premises protects student privacy while avoiding recurring SaaS license fees.";

    $insertSub = $pdo->prepare('
        INSERT INTO submissions (assignment_id, student_id, original_filename, file_path, file_type, extracted_text, word_count, marks_awarded, faculty_remarks, evaluated_at)
        VALUES (:assignment_id, :student_id, :original_filename, :file_path, :file_type, :extracted_text, :word_count, :marks_awarded, :faculty_remarks, :evaluated_at)
    ');

    $insertRep = $pdo->prepare('
        INSERT INTO analysis_reports (submission_id, plagiarism_score, ai_score, perplexity_value, burstiness_variance, risk_level, matched_sources_json, flagged_sentences_json, metrics_json)
        VALUES (:submission_id, :plagiarism_score, :ai_score, :perplexity_value, :burstiness_variance, :risk_level, :matched_sources_json, :flagged_sentences_json, :metrics_json)
    ');

    $demoSubs = [
        [
            'assignment_id' => $a1,
            'student_id' => $aaravId,
            'filename' => 'aarav_tfidf_essay.txt',
            'text' => $aaravText,
            'marks' => 88,
            'remarks' => 'Clear explanation with practical lab insight. Verified original work.',
            'evaluated_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'plag' => 2.40,
            'ai' => 7.80,
            'pp' => 94.60,
            'burst' => 1185.40,
            'risk' => 'low',
            'sources' => [],
            'flagged' => [
                ['index' => 0, 'sentence' => 'When our class started testing document search last week, I noticed something funny!', 'flag_type' => 'none', 'plagiarism_sim' => 2.1, 'ai_prob' => 6.0, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 1, 'sentence' => "Exact keyword matching breaks down the moment two students swap a word like 'fast' for 'quick'.", 'flag_type' => 'none', 'plagiarism_sim' => 3.5, 'ai_prob' => 8.2, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 2, 'sentence' => "That is why Salton's vector space model matters so much in practice.", 'flag_type' => 'none', 'plagiarism_sim' => 1.8, 'ai_prob' => 9.1, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 3, 'sentence' => "Every document becomes a point in high-dimensional word space, and TF-IDF downweights boring words like 'system' or 'data' that appear everywhere.", 'flag_type' => 'none', 'plagiarism_sim' => 2.9, 'ai_prob' => 7.4, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 4, 'sentence' => 'Once you normalize those term vectors, cosine similarity measures the angle between them rather than raw page length.', 'flag_type' => 'none', 'plagiarism_sim' => 3.0, 'ai_prob' => 11.2, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 5, 'sentence' => 'Personally, I found that comparing a two-page lab writeup against a ten-page seminar report still works fairly!', 'flag_type' => 'none', 'plagiarism_sim' => 1.2, 'ai_prob' => 5.5, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 6, 'sentence' => 'Without length normalization, longer essays would dominate every match score.', 'flag_type' => 'none', 'plagiarism_sim' => 2.4, 'ai_prob' => 8.9, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
            ],
        ],
        [
            'assignment_id' => $a1,
            'student_id' => $snehaId,
            'filename' => 'sneha_paraphrased_vsm.txt',
            'text' => $snehaText,
            'marks' => null,
            'remarks' => null,
            'evaluated_at' => null,
            'plag' => 48.60,
            'ai' => 18.40,
            'pp' => 71.20,
            'burst' => 492.10,
            'risk' => 'high',
            'sources' => [
                ['submission_id' => 1, 'student_name' => 'Aarav Deshmukh', 'assignment_title' => 'Natural Language Processing & Vector Space Models', 'similarity' => 54.8],
            ],
            'flagged' => [
                ['index' => 0, 'sentence' => 'When our lab batch tested text matching earlier, I observed how exact string checks fail when students replace words like rapid with swift.', 'flag_type' => 'plagiarism', 'plagiarism_sim' => 52.4, 'ai_prob' => 16.0, 'matched_source' => 'Aarav Deshmukh (Natural Language Processing & Vector Space Models)', 'reason' => 'Matches Aarav Deshmukh (52.4% TF-IDF semantic similarity)'],
                ['index' => 1, 'sentence' => "Salton's vector space approach solves this issue in practice by turning each submission into a numerical vector.", 'flag_type' => 'plagiarism', 'plagiarism_sim' => 49.1, 'ai_prob' => 21.5, 'matched_source' => 'Aarav Deshmukh (Natural Language Processing & Vector Space Models)', 'reason' => 'Matches Aarav Deshmukh (49.1% TF-IDF semantic similarity)'],
                ['index' => 2, 'sentence' => 'Using TF-IDF weighting reduces common terms that appear across all reports while highlighting rare technical terms.', 'flag_type' => 'none', 'plagiarism_sim' => 31.2, 'ai_prob' => 19.0, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 3, 'sentence' => 'After normalizing these term vectors, cosine similarity calculates the angle between documents instead of comparing raw page length.', 'flag_type' => 'plagiarism', 'plagiarism_sim' => 64.7, 'ai_prob' => 20.1, 'matched_source' => 'Aarav Deshmukh (Natural Language Processing & Vector Space Models)', 'reason' => 'Matches Aarav Deshmukh (64.7% TF-IDF semantic similarity)'],
                ['index' => 4, 'sentence' => 'Even when comparing a short two-page report against a ten-page essay, the directional angle stays reliable.', 'flag_type' => 'plagiarism', 'plagiarism_sim' => 46.8, 'ai_prob' => 18.0, 'matched_source' => 'Aarav Deshmukh (Natural Language Processing & Vector Space Models)', 'reason' => 'Matches Aarav Deshmukh (46.8% TF-IDF semantic similarity)'],
                ['index' => 5, 'sentence' => 'However, without vector normalization, longer assignments would skew the matching result.', 'flag_type' => 'none', 'plagiarism_sim' => 36.0, 'ai_prob' => 15.8, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
            ],
        ],
        [
            'assignment_id' => $a1,
            'student_id' => $rohanId,
            'filename' => 'rohan_llm_submission.txt',
            'text' => $rohanText,
            'marks' => null,
            'remarks' => null,
            'evaluated_at' => null,
            'plag' => 5.10,
            'ai' => 91.40,
            'pp' => 24.80,
            'burst' => 142.30,
            'risk' => 'high',
            'sources' => [],
            'flagged' => [
                ['index' => 0, 'sentence' => 'Furthermore, Natural Language Processing plays a pivotal role in modern academic evaluation frameworks.', 'flag_type' => 'ai', 'plagiarism_sim' => 4.2, 'ai_prob' => 92.5, 'matched_source' => null, 'reason' => 'Predictable LLM transition phrasing; Low sequence perplexity (24.8)'],
                ['index' => 1, 'sentence' => 'Additionally, TF-IDF vectorization transforms unstructured textual documents into structured numerical representations that facilitate automated analysis.', 'flag_type' => 'ai', 'plagiarism_sim' => 6.1, 'ai_prob' => 89.4, 'matched_source' => null, 'reason' => 'Predictable LLM transition phrasing; Uniform cadence near mean length (132 chars)'],
                ['index' => 2, 'sentence' => 'Moreover, cosine similarity serves as an essential component for measuring semantic alignment between multi-dimensional document vectors.', 'flag_type' => 'ai', 'plagiarism_sim' => 5.8, 'ai_prob' => 93.1, 'matched_source' => null, 'reason' => 'Predictable LLM transition phrasing; Low sequence perplexity (24.8)'],
                ['index' => 3, 'sentence' => 'Consequently, educational institutions can leverage these robust methodologies to optimize performance and enhance efficiency across assessment pipelines.', 'flag_type' => 'ai', 'plagiarism_sim' => 3.9, 'ai_prob' => 94.0, 'matched_source' => null, 'reason' => 'Predictable LLM transition phrasing; Uniform cadence near mean length (132 chars)'],
                ['index' => 4, 'sentence' => "In conclusion, integrating statistical vector space modeling ensures a comprehensive overview of textual originality in today's rapidly evolving academic landscape.", 'flag_type' => 'ai', 'plagiarism_sim' => 5.4, 'ai_prob' => 95.2, 'matched_source' => null, 'reason' => 'Predictable LLM transition phrasing; Low burstiness & synthetic statistical predictability'],
            ],
        ],
        [
            'assignment_id' => $a2,
            'student_id' => $harshikaId,
            'filename' => 'harshika_onprem_privacy.txt',
            'text' => $harshikaText,
            'marks' => 94,
            'remarks' => 'Excellent analysis of institutional MySQL hosting and student data governance.',
            'evaluated_at' => date('Y-m-d H:i:s', strtotime('-6 hours')),
            'plag' => 3.10,
            'ai' => 8.20,
            'pp' => 101.40,
            'burst' => 1094.80,
            'risk' => 'low',
            'sources' => [],
            'flagged' => [
                ['index' => 0, 'sentence' => "Keeping student assignments inside our college's own MySQL server solves two real headaches at once.", 'flag_type' => 'none', 'plagiarism_sim' => 2.5, 'ai_prob' => 6.5, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 1, 'sentence' => 'First, nobody wants draft project reports floating around third-party cloud buckets where students have zero control over retention policies.', 'flag_type' => 'none', 'plagiarism_sim' => 1.9, 'ai_prob' => 9.1, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 2, 'sentence' => 'Second, our department gets an instant historical archive across semesters!', 'flag_type' => 'none', 'plagiarism_sim' => 3.2, 'ai_prob' => 5.0, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 3, 'sentence' => 'During our prototype testing at City Pride College, storing extracted text directly alongside submission metadata made peer cross-checking noticeably faster.', 'flag_type' => 'none', 'plagiarism_sim' => 4.1, 'ai_prob' => 10.4, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 4, 'sentence' => 'Sure, managing local backups takes discipline from the IT team—we learned that the hard way during lab trials.', 'flag_type' => 'none', 'plagiarism_sim' => 2.0, 'ai_prob' => 6.2, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
                ['index' => 5, 'sentence' => 'Still, keeping academic records on-premises protects student privacy while avoiding recurring SaaS license fees.', 'flag_type' => 'none', 'plagiarism_sim' => 3.8, 'ai_prob' => 11.8, 'matched_source' => null, 'reason' => 'Original human-authored sentence'],
            ],
        ],
    ];

    foreach ($demoSubs as $d) {
        $filePath = UPLOADS_PATH . DIRECTORY_SEPARATOR . $d['filename'];
        file_put_contents($filePath, $d['text']);

        $wordCount = str_word_count($d['text']);
        $insertSub->execute([
            ':assignment_id' => $d['assignment_id'],
            ':student_id' => $d['student_id'],
            ':original_filename' => $d['filename'],
            ':file_path' => $filePath,
            ':file_type' => 'txt',
            ':extracted_text' => $d['text'],
            ':word_count' => $wordCount,
            ':marks_awarded' => $d['marks'],
            ':faculty_remarks' => $d['remarks'],
            ':evaluated_at' => $d['evaluated_at'],
        ]);

        $subId = (int)$pdo->lastInsertId();
        $plagCount = count(array_filter($d['flagged'], fn($f) => in_array($f['flag_type'], ['plagiarism', 'both'], true)));
        $aiCount = count(array_filter($d['flagged'], fn($f) => in_array($f['flag_type'], ['ai', 'both'], true)));

        $metrics = [
            'perplexity' => $d['pp'],
            'burstiness_variance' => $d['burst'],
            'word_count' => $wordCount,
            'sentence_count' => count($d['flagged']),
            'plagiarized_sentences' => $plagCount,
            'ai_sentences' => $aiCount,
            'vocabulary_richness' => 68.5,
        ];

        $insertRep->execute([
            ':submission_id' => $subId,
            ':plagiarism_score' => $d['plag'],
            ':ai_score' => $d['ai'],
            ':perplexity_value' => $d['pp'],
            ':burstiness_variance' => $d['burst'],
            ':risk_level' => $d['risk'],
            ':matched_sources_json' => json_encode($d['sources'], JSON_UNESCAPED_UNICODE),
            ':flagged_sentences_json' => json_encode($d['flagged'], JSON_UNESCAPED_UNICODE),
            ':metrics_json' => json_encode($metrics, JSON_UNESCAPED_UNICODE),
        ]);
    }
}
