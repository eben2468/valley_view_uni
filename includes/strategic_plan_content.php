<?php
/**
 * Strategic Plan 2026–2030 (Public Edition) for strategic_plan.php.
 *
 * vvu_strategic_install() runs from the admin page Strategy & History. The first
 * time, it adds the table for the extra sections and replaces the earlier plan's
 * wording with the 2026–2030 text. It never runs twice, so later edits are safe.
 * The earlier wording is kept as JSON in the row with section_key '_previous'.
 */

/** Names of the extra sections, in page order (used by the admin page). */
function vvu_strategic_sections(): array
{
    return [
        'foundation'     => 'Our Foundation (identity cards)',
        'accountability' => 'Implementation and Accountability',
        'commitments'    => 'Performance Commitments',
        'picture2030'    => 'Valley View University in 2030',
        'shared'         => 'A Shared Commitment',
    ];
}

/** The active items of the extra sections, grouped by section. Empty before the install. */
function vvu_strategic_items(PDO $pdo): array
{
    $out = [];
    try {
        foreach ($pdo->query("SELECT * FROM strategic_plan_items WHERE is_active = 1 AND section_key <> '_previous' ORDER BY display_order, id", PDO::FETCH_ASSOC) as $row) {
            $out[$row['section_key']][] = $row;
        }
    } catch (PDOException $e) {
        // The table is added when the admin page is first opened.
    }
    return $out;
}

function vvu_strategic_install(PDO $pdo): bool
{
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS strategic_plan_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            section_key VARCHAR(50) NOT NULL,
            title VARCHAR(255) NOT NULL,
            body MEDIUMTEXT,
            display_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY section_key (section_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if ($pdo->query("SELECT COUNT(*) FROM strategic_plan_items WHERE section_key = '_previous'")->fetchColumn()) {
            return true;
        }

        $pdo->beginTransaction();
        $old = [];
        foreach (['hero', 'president_message', 'pillars', 'timeline', 'stats', 'cta', 'section_headings'] as $t) {
            $old[$t] = $pdo->query("SELECT * FROM strategic_plan_$t")->fetchAll(PDO::FETCH_ASSOC);
        }
        $item = $pdo->prepare('INSERT INTO strategic_plan_items (section_key, title, body, display_order, is_active) VALUES (?, ?, ?, ?, ?)');
        $item->execute(['_previous', 'Wording before the 2026–2030 plan', json_encode($old, JSON_UNESCAPED_UNICODE), 0, 0]);

        $pdf = 'uploads/VVU-Strategic-Plan-2026-2030.pdf';
        $pdo->prepare('UPDATE strategic_plan_hero SET page_subtitle=?, hero_title_1=?, hero_title_2=?, hero_description=?, download_button_text=?, download_pdf_url=? WHERE is_active=1')->execute([
            '2026 – 2030', 'Strategic Plan', 'One VVU, One Mission',
            'Stabilise first, then pursue selective expansion. Mission-centred, academically strong, student-centred, sustainable and digitally enabled.',
            'Download the Strategic Plan (PDF)', $pdf]);
        $pdo->prepare("UPDATE strategic_plan_president_message SET section_title=?, message_quote=?, message_author=?, author_title=?, message_paragraph_1=?, message_paragraph_2=?, message_paragraph_3=?, message_paragraph_4='', message_paragraph_5='' WHERE is_active=1")->execute([
            'A Stronger University, United in Mission',
            'This is not a retreating plan. It is a strengthening plan.',
            'Prof. Daniel Ganu', 'Vice-Chancellor',
            'With gratitude to God and confidence in our shared mission, I present the Valley View University Strategic Plan for 2026 to 2030. It responds to our present challenges with a clear sense of purpose and a determination to build a stronger University.',
            'Our direction is clear: stabilise first, then pursue selective expansion. We will strengthen our academic programmes, support our students and staff, improve our systems and manage our resources responsibly. We are equally committed to institutional sustainability, responsible stewardship and measurable environmental, social and governance (ESG) accountability across all campuses. Our ten strategic pillars will guide this work, with measurable targets and transparent reporting.',
            "At the heart of this journey is our Seventh-day Adventist identity and our commitment to education that develops the whole person. I invite our Council, staff, students, alumni, Church and partners to work together in faith, integrity, excellence and service. With God's guidance, we can make our shared vision a reality."]);
        $pdo->prepare('UPDATE strategic_plan_cta SET cta_title_1=?, cta_title_2=?, cta_description=?, button_1_text=?, button_1_url=? WHERE is_active=1')->execute([
            'One VVU,', 'One Mission',
            'Together, Valley View University will advance faith, excellence, sustainability, responsible stewardship and meaningful service to God and humanity.',
            'Download the Strategic Plan (PDF)', $pdf]);

        $pdo->exec('DELETE FROM strategic_plan_pillars');
        $q = $pdo->prepare("INSERT INTO strategic_plan_pillars (icon, title, description, feature_1, feature_2, border_color, display_order, is_active) VALUES (?, ?, ?, ?, '', 'blue-600', ?, 1)");
        foreach ([
            ['account_balance', 'Governance and Management Commitment', 'Strengthen ethical leadership, clear decisions, accountability, risk oversight and transparent communication.', 'Clear, responsive and accountable governance and management systems.'],
            ['church', 'Church Mission Refocus', 'Deepen Adventist identity through worship, spiritual nurture, faith and learning, and Church and community service.', 'Adventist mission visible in teaching, leadership, student life and service.'],
            ['school', 'Academic Excellence', 'Improve programme relevance, teaching, research, accreditation, graduate education and digital learning resources.', 'Relevant, accredited and research-informed programmes delivered to consistent standards.'],
            ['groups', 'Student Recruitment, Success and Welfare', 'Grow enrolment and strengthen admissions, first-year support, advising, retention, wellbeing and employability.', 'More students enrol, progress, succeed and receive effective support across campuses.'],
            ['payments', 'Financial Stability and Resource Management', 'Improve financial planning, liquidity, revenue diversification, budget discipline, procurement and internal controls.', 'A more stable, disciplined, diversified and transparent financial base.'],
            ['domain', 'Sustainable Infrastructure and Digital Transformation', 'Improve learning facilities, campus services, safety, connectivity, integrated digital systems and cybersecurity.', 'Safer, accessible, better equipped, digitally connected and environmentally responsible campuses.'],
            ['handshake', 'Fundraising, Global Partnerships and Capital Development', 'Build donor and alumni giving, grants, scholarships, partnerships, endowment and support for capital projects.', 'Partnerships and resource mobilisation visibly support institutional development.'],
            ['campaign', 'Branding, Reputation and Visibility', 'Strengthen branding, communication, public and research visibility, alumni engagement and stakeholder trust.', 'VVU is better known and trusted for mission, quality, service and impact.'],
            ['badge', 'Operational Excellence and Staff Welfare', 'Improve staff wellbeing, professional development, workforce planning, performance and service across campuses.', 'Staff are supported and equipped to deliver efficient, professional and student-centred services.'],
            ['eco', 'Institutional Sustainability, Stewardship and ESG Accountability', 'Measure, report and improve environmental stewardship, social responsibility and governance performance.', 'Credible evidence of responsible stewardship, social impact and good governance is reported.'],
        ] as $i => $row) {
            $q->execute([...$row, $i + 1]);
        }

        $pdo->exec('DELETE FROM strategic_plan_timeline');
        $q = $pdo->prepare("INSERT INTO strategic_plan_timeline (phase_number, phase_badge, phase_title, phase_description, border_color, dot_color, display_order, is_active) VALUES (?, ?, ?, ?, 'blue-600', 'blue-600', ?, 1)");
        foreach ([
            ['Phase I: Jan – Jun 2026', 'Stabilisation', 'Protect minimum standards, correct urgent weaknesses, strengthen controls and restore reliability.'],
            ['Phase II: Jul 2026 – Dec 2027', 'Recovery & Systems Strengthening', 'Improve institutional systems, staff capacity, infrastructure, digital services and student support.'],
            ['Phase III: Jan 2028 – Dec 2030', 'Selective Expansion & Positioning', 'Pursue carefully selected growth, wider partnerships, stronger visibility and sustainable positioning.'],
        ] as $i => $row) {
            $q->execute([$i + 1, ...$row, $i + 1]);
        }

        $pdo->exec('DELETE FROM strategic_plan_stats');
        $q = $pdo->prepare('INSERT INTO strategic_plan_stats (stat_value, stat_label, display_order, is_active) VALUES (?, ?, ?, 1)');
        foreach ([
            ['1979', 'Founded at Bekwai-Ashanti'], ['1983', 'Relocated to Adentan'], ['1989', 'Established at Oyibi'],
            ['1997', 'First accredited private tertiary institution in Ghana'], ['2004', 'Kumasi Campus established'],
            ['2006', 'Granted a charter as an autonomous university'], ['2009', 'Techiman Campus established'],
        ] as $i => $row) {
            $q->execute([...$row, $i + 1]);
        }

        $pdo->exec('DELETE FROM strategic_plan_section_headings');
        $q = $pdo->prepare('INSERT INTO strategic_plan_section_headings (section_key, heading, subheading, display_order, is_active) VALUES (?, ?, ?, ?, 1)');
        foreach ([
            ['foundation', 'Our Foundation', 'A coherent multi-campus university that draws strength from its heritage while preparing students for contemporary service, leadership and work.'],
            ['goal', 'Our 2030 Goal', 'To reposition Valley View University as a mission-centred, academically strong, research-informed, globally engaged, operationally disciplined, financially sustainable, student-centred and digitally enabled Christian university by 2030.'],
            ['stats', 'Our Heritage', ''],
            ['pillars', 'Ten Strategic Pillars', 'The ten areas that will guide our work, each with a clear result to reach by 2030.'],
            ['timeline', 'From Renewal to Responsible Growth', 'The University will strengthen core systems, protect quality, improve confidence and build a reliable foundation before undertaking wider growth.'],
            ['accountability', 'Implementation and Accountability', 'Progress will be shared through official reports, University communication channels and public engagement.'],
            ['commitments', 'Selected Performance Commitments', ''],
            ['picture2030', 'Valley View University in 2030', ''],
            ['shared', 'A Shared Commitment', ''],
            ['document', 'Read the Full Document', 'The Strategic Plan 2026–2030, Public Edition.'],
        ] as $i => $row) {
            $q->execute([...$row, $i + 1]);
        }

        foreach ([
            'foundation' => [
                ['Vision', 'A preferred value-based Christian institution of higher education.'],
                ['Core Values', 'Excellence, Integrity and Service.'],
                ['One VVU', 'One University across Oyibi, Kumasi and Techiman, united in mission and purpose.'],
                ['Mission', 'Fostering a harmonious development of the spiritual, intellectual, physical, and social faculties of the learner through innovative teaching, learning, and research in a supportive environment that nurtures meaningful service to God and humanity.'],
                ['Adventist Educational Identity', 'Whole-person, redemptive education develops academic competence, Christian character, health, social responsibility and service.'],
                ['I Will Go', "We align with the Church's I Will Go priorities: Communion with God, Identity in Christ, Unity Through the Holy Spirit and Mission for All."],
            ],
            'accountability' => [
                ['Council oversight', 'Review performance and hold leadership accountable.'],
                ['Management coordination', 'Align plans, budgets and resources; manage risks and corrective action.'],
                ['Pillar ownership', 'Assign responsible leaders, measurable targets and verified evidence.'],
                ['Quarterly review', 'Track delivery, address delays and escalate risks.'],
                ['Annual reporting', 'Report achievements, challenges and next priorities.'],
                ['Midterm & final review', 'Review progress in 2028; evaluate results in 2030.'],
            ],
            'commitments' => [
                ['70%', 'Annual stakeholder satisfaction with communication and feedback.'],
                ['80%', 'Leadership performance targets achieved and verified annually.'],
                ['June', "Annual Vice-Chancellor's accountability report."],
                ['1 per semester', 'Faith-integration seminar or workshop.'],
                ['100% of campuses', 'Minimum student-support coverage standards by December 2027.'],
                ['2027–2030', 'Annual sustainability and ESG accountability report.'],
            ],
            'picture2030' => [
                ['Mission-centred', 'Adventist identity and Christian formation are visible throughout University life.'],
                ['Academically strong', 'Teaching, research, programmes and graduate education meet clear quality standards.'],
                ['Student-centred', 'Students receive effective support from recruitment to graduation and employment.'],
                ['Financially responsible', 'Resources are managed transparently, responsibly and sustainably.'],
                ['Digitally enabled', 'Reliable digital systems support learning, administration and decisions.'],
                ['Well supported by infrastructure', 'Learning spaces, residences, utilities, safety and campus services improve.'],
                ['Globally engaged', 'Partnerships, grants, alumni and donors contribute to institutional impact.'],
                ['Visible and trusted', 'VVU is recognised for its mission, quality, service and graduate outcomes.'],
                ['Supportive of staff', 'Staff welfare, development, performance and service culture improve.'],
                ['Accountable for sustainability and ESG', 'Environmental, social and governance performance is measured and reported.'],
            ],
            'shared' => [
                ['Council & Management', 'Lead faithfully and provide resources and oversight.'],
                ['Faculty & Staff', 'Deliver quality teaching, research and service.'],
                ['Students & Parents', 'Participate actively in the learning community.'],
                ['Church, Alumni & Partners', 'Pray, advocate, collaborate and give.'],
            ],
        ] as $key => $rows) {
            foreach ($rows as $i => [$title, $body]) {
                $item->execute([$key, $title, $body, $i + 1, 1]);
            }
        }
        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('VVU: strategic plan content: ' . $e->getMessage());
        return false;
    }
}
