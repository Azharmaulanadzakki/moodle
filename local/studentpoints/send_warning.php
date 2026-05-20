<?php

require('../../config.php');
require_login();

global $DB, $PAGE, $OUTPUT, $USER, $CFG;

$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url('/local/studentpoints/send_warning.php');
$PAGE->set_title('Kirim Email Warning');
$PAGE->set_heading('Kirim Email Warning');

echo $OUTPUT->header();

$studentrole = $DB->get_record('role', ['shortname' => 'student']);
$courses = $DB->get_records_select('course', 'id <> 1 AND visible = 1', null, 'fullname ASC');

$warnings = [];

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

                $meetingname = $section->name ?: 'Pertemuan ' . $section->section;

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
                        $warnings[$student->id]['user'] = $student;
                        $warnings[$student->id]['items'][] =
                            "- Course: {$course->fullname}\n  Pertemuan: {$meetingname}\n  Masalah: Tugas belum dikumpulkan ({$assign->name})";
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
                        $warnings[$student->id]['user'] = $student;
                        $warnings[$student->id]['items'][] =
                            "- Course: {$course->fullname}\n  Pertemuan: {$meetingname}\n  Masalah: Forum belum dijawab ({$forum->name})";
                    }
                }
            }
        }
    }
}

$sent = 0;
$failed = 0;

foreach ($warnings as $warning) {
    $student = $warning['user'];
    $items = implode("\n\n", $warning['items']);

    $subject = 'Peringatan Aktivitas Belajar';

    $message = "Halo {$student->firstname},\n\n";
    $message .= "Sistem Alertchamp mendeteksi terdapat aktivitas pembelajaran yang belum kamu selesaikan.\n\n";
    $message .= "Detail aktivitas:\n\n";
    $message .= $items;
    $message .= "\n\nSegera selesaikan aktivitas tersebut agar progres belajar, poin, dan rankingmu tetap meningkat.\n\n";
    $message .= "Tetap semangat belajar 🚀\n\n";
    $message .= "Alertchamp LMS";

    $success = email_to_user($student, $USER, $subject, $message);

    if ($success) {
        $sent++;
    } else {
        $failed++;
    }
}

echo '<div style="max-width:800px;margin:30px auto;font-family:Arial,sans-serif;">';
echo '<div style="background:white;border:1px solid #e5e7eb;border-radius:20px;padding:28px;box-shadow:0 8px 24px rgba(0,0,0,.08);">';
echo '<h2 style="margin-top:0;">📧 Hasil Pengiriman Email Warning</h2>';
echo '<p>Email berhasil dikirim: <b>' . $sent . '</b></p>';
echo '<p>Email gagal dikirim: <b>' . $failed . '</b></p>';
echo '<a href="' . new moodle_url('/local/studentpoints/warning_preview.php') . '" style="display:inline-block;margin-top:16px;background:#2563eb;color:white;padding:12px 16px;border-radius:12px;text-decoration:none;font-weight:900;">Kembali ke Preview</a>';
echo '</div>';
echo '</div>';

echo $OUTPUT->footer();