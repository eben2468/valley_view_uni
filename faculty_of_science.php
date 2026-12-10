<?php
$pageTitle = "Faculty of Science - Valley View University";
$activePage = "academics";
require_once 'includes/db_connect.php';

/* ---------------------------------------------------------------------------
   Faculty of Science — everything below the hero comes from the same records
   the rest of the site uses:
     • programmes   → academic_programs (Programmes pages, course_details.php)
     • staff        → directory (Faculty Encyclopedia, profile.php)
     • research     → research_units / research_publications (VVU Scholar)
   --------------------------------------------------------------------------- */
function fos_e($v) { return htmlspecialchars(strip_tags((string) $v), ENT_QUOTES, 'UTF-8'); }

/* Departments as the faculty is organised (directory "department" values per unit). */
$fos_departments = [
    'computing' => [
        'name'    => 'Computing Sciences & Engineering',
        'units'   => ['Computer Science & Information Technology', 'Mathematics', 'Biomedical Sciences'],
        'hod_key' => 'HOD Computing',
        'summary' => 'Home of the faculty’s computing, information technology, mathematics and biomedical engineering programmes, at diploma and degree level.',
    ],
    'nursing' => [
        'name'    => 'Nursing & Health Sciences',
        'units'   => ['Nursing and Midwifery'],
        'hod_key' => 'Nursing and Health Sciences',
        'summary' => 'Prepares general nurses, mental health nurses and midwives through the School of Nursing and Midwifery.',
    ],
    'agric' => [
        'name'    => 'Agribusiness & Agricultural Science',
        'units'   => ['Agribusiness & Agricultural Science'],
        'hod_key' => 'Agribusiness',
        'summary' => 'Combines agricultural science with the business of farming, preparing graduates for modern agriculture and agribusiness.',
    ],
];

/* Editable text (Admin › Academic Pages › Faculty of Science). These are the
   starting values; once stored, the admin's edits are used instead. */
require_once 'includes/faculty_page_content.php';
$fp = fp_content($pdo, 'faculty_of_science', [
    'title' => 'Faculty of Science',
    'page'  => [
        'hero_badge'        => 'Faculty of Science',
        'hero_title'        => 'Innovate.',
        'hero_subtitle'     => 'Discover. Inspire.',
        'hero_description'  => 'Shaping the future through scientific exploration and groundbreaking discovery at Valley View University.',
        'hero_image'        => 'images/faculty_of_science_hero.png',
        'cta_title'         => 'Ready to Join Us?',
        'cta_subtitle'      => 'Start your journey towards becoming a globally-employable science professional today.',
        'cta_button_text'   => 'Apply Now',
        'cta_button_link'   => 'apply.php',
        'cta_button_text_2' => 'Contact Us',
        'cta_button_link_2' => 'contact_us.php',
    ],
    'sections' => [
        'intro' => [
            'subtitle'    => 'About the Faculty',
            'title'       => 'Excellence in Scientific Education',
            'description' => "The Faculty of Science (FOS) has a firm belief that students should have an impeccable educational experience that encourages scholarship through the application of scientific knowledge in teaching, learning and research.\n\nAt FOS, we devote our time to promoting top-notch programmes that develop highly skilled and globally employable graduates. Our holistic education empowers students to solve real-life problems and fulfil the will of God.",
            'image'       => 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80',
        ],
        'leadership' => [
            'subtitle'    => 'Leadership',
            'title'       => 'Faculty Leadership',
            'description' => 'The Dean’s office and heads of department guide teaching, research and student life across the faculty.',
        ],
        'mission_vision' => [
            'title' => 'Mission & Vision',
            'items' => [
                ['title' => 'Our Mission', 'subtitle' => 'What drives us', 'description' => 'To serve as an international centre of excellence in the provision of high-quality holistic education and professional training in computing sciences, as well as a leading centre for cutting-edge advanced research and development.'],
                ['title' => 'Our Vision', 'subtitle' => 'Where we are going', 'description' => 'To be the most preferred centre of excellence in research in Applied Sciences, producing precocious graduates who are critical thinkers and creative, with high ethical and professional standards of service to God and humanity.'],
            ],
        ],
        'departments' => [
            'subtitle'    => 'Departments',
            'title'       => 'How the Faculty is Organised',
            'description' => 'Three departments bring together the faculty’s teaching, research and clinical training.',
        ],
        'dept_computing' => ['title' => $fos_departments['computing']['name'], 'description' => $fos_departments['computing']['summary']],
        'dept_nursing'   => ['title' => $fos_departments['nursing']['name'],   'description' => $fos_departments['nursing']['summary']],
        'dept_agric'     => ['title' => $fos_departments['agric']['name'],     'description' => $fos_departments['agric']['summary']],
        'programmes' => [
            'subtitle'    => 'Study with Us',
            'title'       => 'Academic Programmes',
            'description' => 'Four-year degrees and two-year diplomas. Select a programme to see its full details, entry requirements and career paths.',
        ],
        'research' => [
            'subtitle'    => 'Research',
            'title'       => 'Research at the Faculty',
            'description' => 'Faculty members publish across computing, engineering, mathematics, nursing and the health sciences. Browse their work, profiles and citations on VVU Scholar, the university’s research portal.',
        ],
        'plan' => [
            'subtitle' => 'Plan Your Studies',
            'title'    => 'Everything You Need to Get Started',
            'items'    => [
                ['title' => 'Entry Requirements', 'subtitle' => 'View requirements', 'link' => 'entry-requirement.php', 'description' => 'The grades and subjects you need for our degree and diploma programmes.'],
                ['title' => 'Fees', 'subtitle' => 'See the fee schedule', 'link' => 'fees-structure.php', 'description' => 'Science, nursing and agriculture fees for the current academic year.'],
                ['title' => 'Academic Calendar', 'subtitle' => 'Open the calendar', 'link' => 'academic_calendar.php', 'description' => 'Semester dates, registration periods and examinations.'],
                ['title' => 'Faculty Members', 'subtitle' => 'Browse staff', 'link' => 'faculty_encyclopedia.php?faculty_group=' . rawurlencode('Faculty of Science (FOS)'), 'description' => 'Find lecturers in the Faculty of Science and their departments.'],
            ],
        ],
    ],
]);
foreach ($fos_departments as $k => &$d) {
    $s = fp_s($fp, 'dept_' . $k);
    if ($s['title'] !== '')       { $d['name'] = $s['title']; }
    if ($s['description'] !== '') { $d['summary'] = $s['description']; }
}
unset($d);

/* Programmes */
$fos_programmes = [];
try {
    $rows = $pdo->query("
        SELECT id, title, level, duration, department_id, category_id
          FROM academic_programs
         WHERE is_active = 1
           AND category_id = 5
         ORDER BY display_order, title")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $p) {
        $t = $p['title'];
        if ((int) $p['department_id'] === 5)       { $dept = 'nursing'; }
        elseif (stripos($t, 'agri') !== false)      { $dept = 'agric'; }
        else                                        { $dept = 'computing'; }
        if (stripos($t, 'diploma') === 0)          { $lvl = 'diploma'; }
        else                                        { $lvl = 'undergraduate'; }
        $p['dept'] = $dept;
        $fos_programmes[$lvl][] = $p;
    }
} catch (Exception $e) { $fos_programmes = []; }
$fos_prog_total = array_sum(array_map('count', $fos_programmes));
$fos_prog_by_dept = [];
foreach ($fos_programmes as $list) { foreach ($list as $p) { $fos_prog_by_dept[$p['dept']] = ($fos_prog_by_dept[$p['dept']] ?? 0) + 1; } }

/* Staff */
$fos_staff_by_unit = [];
$fos_leaders = [];
try {
    $stmt = $pdo->query("
        SELECT id, name, job_title, department
          FROM directory
         WHERE is_active = 1 AND faculty_group LIKE '%(FOS)%'
         ORDER BY sort_order, name");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
        $fos_staff_by_unit[$s['department']] = ($fos_staff_by_unit[$s['department']] ?? 0) + 1;
        $jt = (string) $s['job_title'];
        if (preg_match('/dean|hod/i', $jt)) {
            $rank = stripos($jt, 'vice dean') !== false ? 2 : (preg_match('/\bdean\b/i', $jt) ? 1 : 3);
            $fos_leaders[] = $s + ['rank' => $rank];
        }
    }
    usort($fos_leaders, fn($a, $b) => $a['rank'] <=> $b['rank']);
} catch (Exception $e) { }
$fos_staff_total = array_sum($fos_staff_by_unit);

foreach ($fos_departments as $k => &$d) {
    $d['staff'] = 0;
    foreach ($d['units'] as $u) { $d['staff'] += $fos_staff_by_unit[$u] ?? 0; }
    $d['head'] = null;
    foreach ($fos_leaders as $l) {
        if (stripos($l['job_title'], $d['hod_key']) !== false && preg_match('/hod/i', $l['job_title'])) { $d['head'] = $l; break; }
    }
    $d['programmes'] = $fos_prog_by_dept[$k] ?? 0;
    $d['list'] = [];
    foreach (['undergraduate', 'diploma'] as $lv) {
        foreach ($fos_programmes[$lv] ?? [] as $p) { if ($p['dept'] === $k) { $d['list'][] = $p; } }
    }
}
unset($d);

/* Research (VVU Scholar): the faculty plus its departments */
$fos_research = null;
foreach ([' AND p.vvu_output = 1', ''] as $vvu) {
    try {
        $family = "(SELECT id FROM research_units f WHERE f.id = u.id OR f.parent_id = u.id)";
        $stmt = $pdo->prepare("
            SELECT u.slug,
                   (SELECT COUNT(*) FROM research_scholars s WHERE s.is_active = 1 AND s.unit_id IN $family) AS scholars,
                   (SELECT COUNT(*) FROM research_publications p LEFT JOIN research_scholars ps ON ps.id = p.scholar_id
                     WHERE p.is_active = 1$vvu AND (p.unit_id IN $family OR ps.unit_id IN $family)) AS publications,
                   (SELECT COALESCE(SUM(p.citations), 0) FROM research_publications p LEFT JOIN research_scholars ps ON ps.id = p.scholar_id
                     WHERE p.is_active = 1$vvu AND (p.unit_id IN $family OR ps.unit_id IN $family)) AS citations
              FROM research_units u
             WHERE u.slug = 'faculty-of-science' AND u.is_active = 1
             LIMIT 1");
        $stmt->execute();
        $fos_research = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        break;
    } catch (Exception $e) { $fos_research = null; }
}

$fos_levels = [
    'undergraduate' => ['Undergraduate Degrees', 'Four-year bachelor’s programmes'],
    'diploma'       => ['Diplomas', 'Two-year diploma programmes'],
];
$fos_dept_short = ['computing' => 'Computing & Engineering', 'nursing' => 'Nursing & Health', 'agric' => 'Agriculture'];

function fos_initials($name) {
    $name = preg_replace('/^(Prof\.|Dr\.|Mr\.|Mrs\.|Ms\.)\s+/i', '', trim($name));
    $parts = preg_split('/\s+/', $name);
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}
?>

<?php include "includes/header.php"; ?>
<link rel="stylesheet" href="css/vvu-modern.css?v=2.7">

<style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes slowZoom {
        0% { transform: scale(1); }
        100% { transform: scale(1.1); }
    }
    .animate-slow-zoom { animation: slowZoom 20s linear infinite alternate; }
    .animate-fadeInUp { animation: fadeInUp 0.8s ease-out forwards; }

    /* ---------- Faculty of Science (fos-) ---------- */
    .fos-wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
    .fos-sec { padding: 88px 0; }
    .fos-sec--grey { background: #f6f8fb; }
    .fos-head { max-width: 680px; margin: 0 auto 44px; text-align: center; }
    .fos-head--left { margin-left: 0; text-align: left; }
    .fos-kicker { display: block; margin-bottom: 10px; color: #b45309 !important; font-size: 12px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; }
    .fos-title { font-family: var(--vvu-title-font); font-weight: 500; color: #172554; font-size: 34px; line-height: 1.2; margin-bottom: 14px; }
    .fos-lead { color: #64748b; font-size: 16.5px; font-weight: 400; line-height: 1.75; margin: 0; }
    .fos-lead + .fos-lead { margin-top: 14px; }

    /* Intro */
    .fos-intro { display: grid; grid-template-columns: 1.05fr .95fr; gap: 64px; align-items: center; }
    .fos-facts { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-top: 34px; border: 1px solid #e5e7eb; border-radius: 14px; background: #fff; overflow: hidden; }
    .fos-fact { padding: 18px 16px; text-align: center; }
    .fos-fact + .fos-fact { border-left: 1px solid #eef2f7; }
    .fos-fact-num { display: block; font-family: var(--vvu-title-font); color: #1e3a8a !important; font-size: 30px; font-weight: 600; line-height: 1.1; }
    .fos-fact-lbl { display: block; margin-top: 6px; color: #64748b !important; font-size: 11px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; }
    .fos-photo { position: relative; padding: 0 22px 22px 0; }
    .fos-photo::before { content: ""; position: absolute; right: 0; bottom: 0; width: 78%; height: 82%; border-radius: 22px; background: linear-gradient(135deg, #1e3a8a, #172554); }
    .fos-photo img { position: relative; display: block; width: 100%; height: 440px; object-fit: cover; border-radius: 20px; box-shadow: 0 24px 48px -24px rgba(23,37,84,.5); }

    /* Leadership */
    .fos-leaders { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 20px; }
    .fos-leader { display: flex; align-items: center; gap: 16px; padding: 20px; background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; text-decoration: none; transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease; }
    .fos-leader:hover { transform: translateY(-3px); border-color: #c9d4ea; box-shadow: 0 18px 36px -22px rgba(23,37,84,.45); }
    .fos-mono { flex-shrink: 0; display: grid; place-items: center; width: 56px; height: 56px; border-radius: 50%; background: linear-gradient(135deg, #1e3a8a, #172554); color: #fbbf24 !important; font-family: var(--vvu-title-font); font-size: 18px; font-weight: 600; }
    .fos-leader--dean .fos-mono { width: 64px; height: 64px; font-size: 20px; box-shadow: 0 0 0 3px #fff, 0 0 0 5px #fbbf24; }
    .fos-leader-name { display: block; color: #172554 !important; font-size: 16px; font-weight: 600; line-height: 1.3; }
    .fos-leader-role { display: block; margin-top: 4px; color: #64748b !important; font-size: 13px; font-weight: 400; line-height: 1.45; }
    .fos-more { display: inline-flex; align-items: center; gap: 8px; margin-top: 26px; color: #1e3a8a !important; font-size: 14px; font-weight: 600; text-decoration: none; }
    .fos-more:hover { color: #b45309 !important; }
    .fos-center { text-align: center; }

    /* Mission & Vision band */
    .fos-mv { background: linear-gradient(135deg, #172554 0%, #1e3a8a 100%); padding: 80px 0; }
    .fos-mv-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0; }
    .fos-mv-item { padding: 8px 48px; }
    .fos-mv-item + .fos-mv-item { border-left: 1px solid rgba(255,255,255,.14); }
    .fos-mv-kicker { display: block; margin-bottom: 12px; color: #fbbf24 !important; font-size: 12px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; }
    .fos-mv-title { font-family: var(--vvu-title-font); font-weight: 500; color: #fff; font-size: 28px; line-height: 1.2; margin-bottom: 14px; }
    .fos-mv-text { color: rgba(255,255,255,.82); font-size: 16px; font-weight: 400; line-height: 1.8; margin: 0; }

    /* Departments */
    .fos-depts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; }
    .fos-dept--wide { grid-column: 1 / -1; }
    .fos-dept--wide .fos-dept-name { min-height: 0; }
    .fos-dept--wide .fos-dept-body { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr); column-gap: 48px; align-content: start; }
    .fos-dept--wide .fos-dept-progs { grid-column: 2; grid-row: 1 / span 3; margin-bottom: 0; }
    .fos-dept--wide .fos-dept-progs ul { display: grid; grid-template-columns: 1fr 1fr; column-gap: 28px; }
    .fos-dept--wide .fos-dept-progs li + li { border-top: 0; }
    .fos-dept--wide .fos-dept-progs li { border-bottom: 1px solid #f1f5f9; }
    .fos-dept--wide .fos-dept-head { align-self: end; }
    .fos-dept--wide .fos-dept-units { align-self: start; align-items: flex-start; }
    .fos-dept { display: flex; flex-direction: column; background: #fff; border: 1px solid #e5e7eb; border-radius: 18px; overflow: hidden; transition: transform .3s ease, box-shadow .3s ease; }
    .fos-dept:hover { transform: translateY(-3px); box-shadow: 0 20px 40px -24px rgba(23,37,84,.45); }
    .fos-dept-top { padding: 24px 24px 20px; background: linear-gradient(135deg, #172554, #1e3a8a); }
    .fos-dept-tag { display: block; margin-bottom: 8px; color: #fbbf24 !important; font-size: 11px; font-weight: 600; letter-spacing: .16em; text-transform: uppercase; }
    .fos-dept-name { font-family: var(--vvu-title-font); font-weight: 500; color: #fff; font-size: 21px; line-height: 1.25; }
    .fos-dept-body { display: flex; flex-direction: column; flex-grow: 1; padding: 22px 24px 24px; }
    .fos-dept-text { color: #475569; font-size: 14.5px; line-height: 1.65; margin: 0 0 18px; }
    .fos-dept-progs { flex-grow: 1; margin-bottom: 18px; }
    .fos-dept-progs-lbl { display: block; margin-bottom: 6px; color: #b45309 !important; font-size: 11px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; }
    .fos-dept-progs ul { list-style: none; margin: 0; padding: 0; }
    .fos-dept-progs li + li { border-top: 1px solid #f1f5f9; }
    .fos-dept-progs a { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; color: #172554 !important; font-size: 14px; font-weight: 500; line-height: 1.4; text-decoration: none; transition: color .2s ease; }
    .fos-dept-progs a span { flex-shrink: 0; color: #94a3b8 !important; transition: transform .2s ease, color .2s ease; }
    .fos-dept-progs a:hover { color: #1e3a8a !important; }
    .fos-dept-progs a:hover span { color: #1e3a8a !important; transform: translateX(3px); }
    .dark .fos-dept-progs a { color: #e2e8f0 !important; }
    .dark .fos-dept-progs li + li { border-color: #1f2937; }
    .fos-dept-units { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 16px; }
    .fos-chip { padding: 4px 10px; border-radius: 999px; background: #eef2ff; color: #1e3a8a !important; font-size: 12px; font-weight: 500; }
    .fos-dept-head { padding-top: 14px; border-top: 1px solid #f1f5f9; color: #64748b; font-size: 13px; }
    .fos-dept-head b { color: #172554; font-weight: 600; }

    /* Programmes */
    .fos-levels { display: grid; grid-template-columns: 2fr 1fr; gap: 22px; align-items: start; }
    .fos-level--undergraduate { grid-row: span 2; }
    .fos-level--undergraduate .fos-progs { display: grid; grid-template-columns: 1fr 1fr; column-gap: 8px; }
    .fos-level { background: #fff; border: 1px solid #e5e7eb; border-radius: 18px; overflow: hidden; }
    .fos-level-head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; padding: 20px 22px 16px; border-bottom: 1px solid #eef2f7; }
    .fos-level-title { font-family: var(--vvu-title-font); font-weight: 500; color: #172554; font-size: 20px; }
    .fos-level-count { color: #b45309 !important; font-size: 12px; font-weight: 600; letter-spacing: .08em; white-space: nowrap; }
    .fos-level-note { padding: 10px 22px 0; color: #94a3b8; font-size: 12.5px; }
    .fos-progs { list-style: none; margin: 0; padding: 8px 10px 12px; }
    .fos-prog a { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px; border-radius: 10px; text-decoration: none; transition: background-color .2s ease; }
    .fos-prog a:hover { background: #f6f8fb; }
    .fos-prog-name { display: block; color: #172554 !important; font-size: 15px; font-weight: 600; line-height: 1.35; }
    .fos-prog-meta { display: block; margin-top: 3px; color: #64748b !important; font-size: 12.5px; }
    .fos-prog-arrow { flex-shrink: 0; color: #94a3b8 !important; transition: transform .2s ease, color .2s ease; }
    .fos-prog a:hover .fos-prog-arrow { color: #1e3a8a !important; transform: translateX(3px); }

    /* Research */
    .fos-research { display: grid; grid-template-columns: 1fr 1.1fr; gap: 56px; align-items: center; padding: 44px; border-radius: 22px; background: #fff; border: 1px solid #e5e7eb; box-shadow: 0 24px 48px -32px rgba(23,37,84,.35); }
    .fos-rstats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
    .fos-rstat { padding: 22px 16px; border-radius: 14px; background: linear-gradient(135deg, #172554, #1e3a8a); text-align: center; }
    .fos-rstat b { display: block; color: #fff; font-family: var(--vvu-title-font); font-size: 32px; font-weight: 600; line-height: 1.1; }
    .fos-rstat span { display: block; margin-top: 6px; color: #fcd34d !important; font-size: 11px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; }
    .fos-btn { display: inline-flex; align-items: center; gap: 8px; margin-top: 24px; padding: 11px 20px; border-radius: 10px; background: #1e3a8a; color: #fff !important; font-size: 14px; font-weight: 600; text-decoration: none; transition: background-color .2s ease; }
    .fos-btn:hover { background: #172554; }
    .fos-source { margin-top: 12px; color: #94a3b8; font-size: 12px; }

    /* Plan your studies */
    .fos-links { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
    .fos-link { display: flex; flex-direction: column; padding: 22px; background: #fff; border: 1px solid #e5e7eb; border-radius: 16px; text-decoration: none; transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease; }
    .fos-link:hover { transform: translateY(-3px); border-color: #c9d4ea; box-shadow: 0 18px 36px -22px rgba(23,37,84,.45); }
    .fos-link-title { color: #172554 !important; font-size: 16px; font-weight: 600; margin-bottom: 6px; }
    .fos-link-text { color: #64748b !important; font-size: 13.5px; line-height: 1.6; flex-grow: 1; }
    .fos-link-go { margin-top: 14px; color: #1e3a8a !important; font-size: 13px; font-weight: 600; }

    /* Dark mode */
    .dark .fos-sec--grey { background: #0b1120; }
    .dark .fos-title, .dark .fos-level-title { color: #f1f5f9; }
    .dark .fos-lead, .dark .fos-dept-text { color: #94a3b8; }
    .dark .fos-facts, .dark .fos-leader, .dark .fos-dept, .dark .fos-level, .dark .fos-research, .dark .fos-link { background: #111827; border-color: #1f2937; }
    .dark .fos-leader-name, .dark .fos-prog-name, .dark .fos-link-title, .dark .fos-dept-head b { color: #f1f5f9 !important; }
    .dark .fos-fact-num { color: #fbbf24 !important; }
    .dark .fos-prog a:hover { background: #1f2937; }
    .dark .fos-level-head, .dark .fos-dept-head { border-color: #1f2937; }

    @media (max-width: 1024px) {
        .fos-intro, .fos-research { grid-template-columns: 1fr; gap: 40px; }
        .fos-depts, .fos-levels { grid-template-columns: 1fr; max-width: 640px; margin: 0 auto; }
        .fos-dept--wide .fos-dept-body { display: flex; }
        .fos-dept--wide .fos-dept-progs { margin-bottom: 18px; }
        .fos-dept--wide .fos-dept-progs ul { grid-template-columns: 1fr; }
        .fos-level--undergraduate { grid-row: auto; }
        .fos-level--undergraduate .fos-progs { grid-template-columns: 1fr; }
        .fos-links { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .fos-sec { padding: 64px 0; }
        .fos-title { font-size: 27px; }
        .fos-facts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .fos-fact:nth-child(3) { border-left: 0; }
        .fos-fact:nth-child(n+3) { border-top: 1px solid #eef2f7; }
        .fos-photo img { height: 300px; }
        .fos-mv-grid { grid-template-columns: 1fr; }
        .fos-mv-item { padding: 8px 8px; }
        .fos-mv-item + .fos-mv-item { border-left: 0; border-top: 1px solid rgba(255,255,255,.14); margin-top: 28px; padding-top: 32px; }
        .fos-research { padding: 26px 20px; }
        .fos-rstats { grid-template-columns: 1fr 1fr 1fr; gap: 8px; }
        .fos-rstat b { font-size: 22px; }
        .fos-links { grid-template-columns: 1fr; }
    }
    @media (prefers-reduced-motion: reduce) {
        .fos-leader, .fos-dept, .fos-link { transition: none; }
        .fos-leader:hover, .fos-dept:hover, .fos-link:hover { transform: none; }
    }
</style>

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero (text and image: Admin › Academic Pages) -->
    <?php fp_hero($fp); ?>

    <!-- About the Faculty -->
    <?php $s = fp_s($fp, 'intro'); if (fp_on($fp, 'intro')): ?>
    <section class="fos-sec bg-white dark:bg-gray-900">
        <div class="fos-wrap">
            <div class="fos-intro">
                <div>
                    <?php fp_head($s, true); ?>
                    <div class="fos-facts">
                        <div class="fos-fact"><span class="fos-fact-num"><?php echo count($fos_departments); ?></span><span class="fos-fact-lbl">Departments</span></div>
                        <?php if ($fos_prog_total): ?>
                        <div class="fos-fact"><span class="fos-fact-num"><?php echo $fos_prog_total; ?></span><span class="fos-fact-lbl">Programmes</span></div>
                        <?php endif; ?>
                        <?php if ($fos_staff_total): ?>
                        <div class="fos-fact"><span class="fos-fact-num"><?php echo $fos_staff_total; ?></span><span class="fos-fact-lbl">Academic Staff</span></div>
                        <?php endif; ?>
                        <?php if (!empty($fos_research['publications'])): ?>
                        <div class="fos-fact"><span class="fos-fact-num"><?php echo number_format((int) $fos_research['publications']); ?></span><span class="fos-fact-lbl">Publications</span></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($s['image'] !== ''): ?>
                <div class="fos-photo">
                    <img src="<?php echo fp_e($s['image']); ?>" alt="<?php echo fp_e($s['title']); ?>">
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Leadership (people: Admin › Directory) -->
    <?php if ($fos_leaders && fp_on($fp, 'leadership')): ?>
    <section class="fos-sec fos-sec--grey">
        <div class="fos-wrap">
            <?php fp_head(fp_s($fp, 'leadership')); ?>
            <div class="fos-leaders">
                <?php foreach ($fos_leaders as $l): ?>
                <a class="fos-leader<?php echo $l['rank'] === 1 ? ' fos-leader--dean' : ''; ?>" href="profile.php?id=<?php echo (int) $l['id']; ?>">
                    <span class="fos-mono" aria-hidden="true"><?php echo fos_e(fos_initials($l['name'])); ?></span>
                    <span>
                        <span class="fos-leader-name"><?php echo fos_e($l['name']); ?></span>
                        <span class="fos-leader-role"><?php echo fos_e(str_replace('/', ' · ', $l['job_title'])); ?></span>
                    </span>
                </a>
                <?php endforeach; ?>
            </div>
            <div class="fos-center">
                <a class="fos-more" href="faculty_encyclopedia.php?faculty_group=<?php echo rawurlencode('Faculty of Science (FOS)'); ?>">Meet all <?php echo $fos_staff_total ?: ''; ?> faculty members <span aria-hidden="true">&rarr;</span></a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Mission & Vision -->
    <?php $mv = fp_s($fp, 'mission_vision')['items']; if ($mv && fp_on($fp, 'mission_vision')): ?>
    <section class="fos-mv">
        <div class="fos-wrap">
            <div class="fos-mv-grid">
                <?php foreach ($mv as $it): ?>
                <div class="fos-mv-item">
                    <span class="fos-mv-kicker"><?php echo fp_e($it['title']); ?></span>
                    <?php if ($it['subtitle'] !== ''): ?><div class="fos-mv-title" role="heading" aria-level="2"><?php echo fp_e($it['subtitle']); ?></div><?php endif; ?>
                    <p class="fos-mv-text"><?php echo fp_e($it['description']); ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Departments (programmes: Admin › Programs; heads: Admin › Directory) -->
    <?php if (fp_on($fp, 'departments')): ?>
    <section class="fos-sec bg-white dark:bg-gray-900">
        <div class="fos-wrap">
            <?php fp_head(fp_s($fp, 'departments')); ?>
            <div class="fos-depts">
                <?php foreach ($fos_departments as $k => $d): $wide = count($d['list']) > 5; ?>
                <article class="fos-dept<?php echo $wide ? ' fos-dept--wide' : ''; ?>">
                    <div class="fos-dept-top">
                        <span class="fos-dept-tag">Department</span>
                        <div class="fos-dept-name" role="heading" aria-level="3"><?php echo fos_e($d['name']); ?></div>
                    </div>
                    <div class="fos-dept-body">
                        <p class="fos-dept-text"><?php echo fos_e($d['summary']); ?></p>
                        <?php if (count($d['units']) > 1): ?>
                        <div class="fos-dept-units">
                            <?php foreach ($d['units'] as $u): ?><span class="fos-chip"><?php echo fos_e($u); ?></span><?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                        <div class="fos-dept-progs">
                            <?php if ($d['list']): ?>
                            <span class="fos-dept-progs-lbl">Programmes</span>
                            <ul>
                                <?php foreach ($d['list'] as $p): ?>
                                <li><a href="course_details.php?id=<?php echo (int) $p['id']; ?>"><?php echo fos_e($p['title']); ?><span aria-hidden="true">&rarr;</span></a></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </div>
                        <?php if ($d['head']): ?>
                        <div class="fos-dept-head">Head of Department: <b><?php echo fos_e($d['head']['name']); ?></b></div>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Programmes (list: Admin › Programs) -->
    <section id="programs" class="fos-sec fos-sec--grey">
        <div class="fos-wrap">
            <?php fp_head(fp_s($fp, 'programmes')); ?>
            <div class="fos-levels">
                <?php foreach ($fos_levels as $key => [$label, $note]): if (empty($fos_programmes[$key])) continue; ?>
                <div class="fos-level fos-level--<?php echo $key; ?>">
                    <div class="fos-level-head">
                        <div class="fos-level-title" role="heading" aria-level="3"><?php echo $label; ?></div>
                        <span class="fos-level-count"><?php echo count($fos_programmes[$key]); ?> <?php echo count($fos_programmes[$key]) === 1 ? 'programme' : 'programmes'; ?></span>
                    </div>
                    <div class="fos-level-note"><?php echo $note; ?></div>
                    <ul class="fos-progs">
                        <?php foreach ($fos_programmes[$key] as $p): ?>
                        <li class="fos-prog">
                            <a href="course_details.php?id=<?php echo (int) $p['id']; ?>">
                                <span>
                                    <span class="fos-prog-name"><?php echo fos_e($p['title']); ?></span>
                                    <span class="fos-prog-meta"><?php echo fos_e($fos_dept_short[$p['dept']]); ?><?php if (!empty($p['duration'])): ?> · <?php echo fos_e(preg_replace('/\s*\(.*\)$/', '', $p['duration'])); ?><?php endif; ?></span>
                                </span>
                                <span class="fos-prog-arrow" aria-hidden="true">&rarr;</span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Research (figures: VVU Scholar) -->
    <?php if ($fos_research && (int) $fos_research['publications'] > 0 && fp_on($fp, 'research')): ?>
    <section class="fos-sec bg-white dark:bg-gray-900">
        <div class="fos-wrap">
            <div class="fos-research">
                <div>
                    <?php fp_head(fp_s($fp, 'research'), false, false); ?>
                    <a class="fos-btn" href="research/units.php#faculty-of-science">Explore on VVU Scholar <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div>
                    <div class="fos-rstats">
                        <div class="fos-rstat"><b><?php echo number_format((int) $fos_research['publications']); ?></b><span>Publications</span></div>
                        <div class="fos-rstat"><b><?php echo number_format((int) $fos_research['citations']); ?></b><span>Citations</span></div>
                        <div class="fos-rstat"><b><?php echo number_format((int) $fos_research['scholars']); ?></b><span>Researchers</span></div>
                    </div>
                    <p class="fos-source">Figures from VVU Scholar, updated as new work is added.</p>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Plan your studies -->
    <?php if (fp_on($fp, 'plan')): ?>
    <section class="fos-sec fos-sec--grey">
        <div class="fos-wrap">
            <?php fp_head(fp_s($fp, 'plan')); fp_links(fp_s($fp, 'plan')); ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- CTA -->
    <?php fp_cta($fp); ?>
</main>

<?php include 'includes/footer.php'; ?>
