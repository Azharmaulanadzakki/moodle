<?php

require('../../config.php');
require_login();

global $DB, $PAGE, $OUTPUT;

$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url('/local/studentpoints/warning_preview.php');
$PAGE->set_title('Early Warning Preview');
$PAGE->set_heading('Early Warning Preview');

echo $OUTPUT->header();

echo '
<style>
.ews-wrap{max-width:1150px;margin:30px auto;font-family:Arial,sans-serif}
.ews-hero{background:linear-gradient(135deg,#dc2626,#f97316);color:white;padding:30px;border-radius:24px;margin-bottom:22px;box-shadow:0 10px 26px rgba(249,115,22,.25)}
.ews-hero h1{margin:0;font-size:34px;font-weight:900}
.ews-hero p{margin:8px 0 0;opacity:.92}
.ews-card{background:white;border:1px solid #e5e7eb;border-radius:20px;overflow:hidden;box-shadow:0 8px 24px rgba(0,0,0,.08)}
.ews-table{width:100%;border-collapse:collapse}
.ews-table thead{background:#f8fafc}
.ews-table th{text-align:left;padding:16px 18px;font-size:13px;color:#475569;font-weight:900;border-bottom:1px solid #e5e7eb}
.ews-table td{padding:18px;border-bottom:1px solid #f1f5f9;vertical-align:top}
.ews-table tr:hover{background:#f8fafc}
.student-cell{display:flex;align-items:center;gap:14px}
.student-avatar{width:46px;height:46px;border-radius:50%;background:#dbeafe;color:#1d4ed8;display:flex;align-items:center;justify-content:center;font-weight:900;flex-shrink:0}
.student-name{font-weight:900;color:#111827;font-size:15px}
.student-course{font-size:12px;color:#64748b;margin-top:3px}
.meeting-name{font-weight:900;color:#111827}
.problem-list{display:flex;flex-wrap:wrap;gap:8px}
.problem-pill{display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border-radius:999px;font-size:12px;font-weight:800}
.problem-task{background:#fee2e2;color:#b91c1c}
.problem-forum{background:#ffedd5;color:#c2410c}
.empty{padding:35px;text-align:center;color:#64748b}
@media(max-width:700px){
    .ews-table thead{display:none}
    .ews-table,.ews-table tbody,.ews-table tr,.ews-table td{display:block;width:100%}
    .ews-table tr{border-bottom:1px solid #e5e7eb}
}
</style>
';

echo '<div class="ews-wrap">';
echo '<div class="ews-hero">';
echo '<h1>⚠ Early Warning System</h1>';
echo '<p>Preview siswa yang belum mengumpulkan tugas atau belum menjawab forum diskusi.</p>';
echo '</div>';

echo '<div style="margin-bottom:18px;text-align:right;">';
echo '<a href="' . new moodle_url('/local/studentpoints/send_warning.php') . '" 
        style="display:inline-block;background:#dc2626;color:white;padding:12px 18px;border-radius:14px;text-decoration:none;font-weight:900;">
        📧 Kirim Email Warning
      </a>';
echo '</div>';

echo '<div class="ews-card">';
echo '<table class="ews-table">';
echo '<thead>';
echo '<tr>';
echo '<th width="35%">Siswa</th>';
echo '<th width="25%">Pertemuan</th>';
echo '<th width="40%">Masalah Aktivitas</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

$courses = $DB->get_records_select('course', 'id <> 1 AND visible = 1', null, 'fullname ASC');

$found = false;
$studentrole = $DB->get_record('role', ['shortname' => 'student']);

foreach ($courses as $course) {

    $coursecontext = context_course::instance($course->id);

    $students = get_role_users(
        $studentrole->id,
        $coursecontext,
        false,
        'u.id, u.firstname, u.lastname, u.email'
    );

    $sections = $DB->get_records('course_sections', ['course' => $course->id], 'section ASC');

    foreach ($sections as $section) {

        if (empty($section->sequence)) {
            continue;
        }

        $cmids = explode(',', $section->sequence);

        foreach ($students as $student) {

            foreach ($cmids as $cmid) {

                $cm = $DB->get_record('course_modules', ['id' => $cmid, 'visible' => 1]);

                if (!$cm) {
                    continue;
                }

                $module = $DB->get_record('modules', ['id' => $cm->module]);

                if (!$module) {
                    continue;
                }

                if ($module->name === 'assign') {

                    $assign = $DB->get_record('assign', ['id' => $cm->instance]);

                    if (!$assign) {
                        continue;
                    }

                    $submitted = $DB->record_exists_select(
                        'assign_submission',
                        'assignment = ? AND userid = ? AND status = ?',
                        [$assign->id, $student->id, 'submitted']
                    );

                    if (!$submitted) {
                        $found = true;
                        $initial = strtoupper(substr($student->firstname, 0, 1));

                        echo '<tr>';

                        echo '<td>';
                        echo '<div class="student-cell">';
                        echo '<div class="student-avatar">' . s($initial) . '</div>';
                        echo '<div>';
                        echo '<div class="student-name">' . fullname($student) . '</div>';
                        echo '<div class="student-course">' . s($course->fullname) . '</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '</td>';

                        echo '<td>';
                        echo '<div class="meeting-name">' . s($section->name ?: 'Pertemuan ' . $section->section) . '</div>';
                        echo '</td>';

                        echo '<td>';
                        echo '<div class="problem-list">';
                        echo '<span class="problem-pill problem-task">❌ Tugas belum dikumpulkan: ' . s($assign->name) . '</span>';
                        echo '</div>';
                        echo '</td>';

                        echo '</tr>';
                    }
                }

                if ($module->name === 'forum') {

                    $forum = $DB->get_record('forum', ['id' => $cm->instance]);

                    if (!$forum) {
                        continue;
                    }

                    $haspost = $DB->record_exists_sql(
                        "SELECT fp.id
                         FROM {forum_posts} fp
                         JOIN {forum_discussions} fd ON fd.id = fp.discussion
                         WHERE fd.forum = ?
                         AND fp.userid = ?",
                        [$forum->id, $student->id]
                    );

                    if (!$haspost) {
                        $found = true;
                        $initial = strtoupper(substr($student->firstname, 0, 1));

                        echo '<tr>';

                        echo '<td>';
                        echo '<div class="student-cell">';
                        echo '<div class="student-avatar">' . s($initial) . '</div>';
                        echo '<div>';
                        echo '<div class="student-name">' . fullname($student) . '</div>';
                        echo '<div class="student-course">' . s($course->fullname) . '</div>';
                        echo '</div>';
                        echo '</div>';
                        echo '</td>';

                        echo '<td>';
                        echo '<div class="meeting-name">' . s($section->name ?: 'Pertemuan ' . $section->section) . '</div>';
                        echo '</td>';

                        echo '<td>';
                        echo '<div class="problem-list">';
                        echo '<span class="problem-pill problem-forum">💬 Forum belum dijawab: ' . s($forum->name) . '</span>';
                        echo '</div>';
                        echo '</td>';

                        echo '</tr>';
                    }
                }
            }
        }
    }
}

echo '</tbody>';
echo '</table>';

if (!$found) {
    echo '<div class="empty">✅ Semua siswa sudah menyelesaikan tugas dan forum yang dicek.</div>';
}

echo '</div>';
echo '</div>';

echo $OUTPUT->footer();
