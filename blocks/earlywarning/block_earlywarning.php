<?php

defined('MOODLE_INTERNAL') || die();

class block_earlywarning extends block_base
{

    public function init()
    {
        $this->title = get_string('pluginname', 'block_earlywarning');
    }

    public function applicable_formats()
    {
        return [
            'my' => true,
            'site-index' => true,
            'course-view' => true
        ];
    }

    public function get_content()
    {
        global $DB;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();

        global $DB, $USER;

        $context = context_system::instance();

        if (!has_capability('moodle/site:config', $context)) {
            $this->content->text = '';
            return $this->content;
        } // else { show content only for admin }

        $studentrole = $DB->get_record('role', ['shortname' => 'student']);

        if (!$studentrole) {
            $this->content->text = '<div style="padding:14px;border-radius:14px;background:#fee2e2;color:#991b1b;">Role student tidak ditemukan.</div>';
            return $this->content;
        }

        $courses = $DB->get_records_select('course', 'id <> 1 AND visible = 1', null, 'fullname ASC');

        $totalwarningstudents = [];
        $totalassignmentwarning = 0;
        $totalforumwarning = 0;
        $items = [];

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
                                $totalwarningstudents[$student->id] = true;
                                $totalassignmentwarning++;

                                if (count($items) < 3) {
                                    $items[] = [
                                        'student' => fullname($student),
                                        'initial' => strtoupper(substr($student->firstname, 0, 1)),
                                        'course' => $course->fullname,
                                        'meeting' => $meetingname,
                                        'problem' => 'Tugas belum dikumpulkan',
                                        'activity' => $assign->name,
                                        'type' => 'task'
                                    ];
                                }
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
                                $totalwarningstudents[$student->id] = true;
                                $totalforumwarning++;

                                if (count($items) < 3) {
                                    $items[] = [
                                        'student' => fullname($student),
                                        'initial' => strtoupper(substr($student->firstname, 0, 1)),
                                        'course' => $course->fullname,
                                        'meeting' => $meetingname,
                                        'problem' => 'Forum belum dijawab',
                                        'activity' => $forum->name,
                                        'type' => 'forum'
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }

        $warningstudentcount = count($totalwarningstudents);
        $detailurl = new moodle_url('/local/studentpoints/warning_preview.php');
        $sendurl = new moodle_url('/local/studentpoints/send_warning.php');

        $html = '';

        $html .= '
        <style>
            .ews-block-wrap {
                font-family: Arial, sans-serif;
            }

            .ews-block-hero {
                background: linear-gradient(135deg, #dc2626, #f97316);
                color: white;
                padding: 18px;
                border-radius: 20px;
                margin-bottom: 14px;
                box-shadow: 0 8px 18px rgba(249, 115, 22, .22);
            }

            .ews-block-label {
                font-size: 13px;
                opacity: .9;
                margin-bottom: 5px;
            }

            .ews-block-title {
                font-size: 24px;
                font-weight: 900;
                line-height: 1.2;
            }

            .ews-block-desc {
                font-size: 13px;
                opacity: .95;
                margin-top: 6px;
                line-height: 1.4;
            }

            .ews-stat-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
                margin-bottom: 14px;
            }

            .ews-stat-card {
                background: white;
                border: 1px solid #e5e7eb;
                border-radius: 16px;
                padding: 12px;
                text-align: center;
            }

            .ews-stat-number {
                font-size: 22px;
                font-weight: 900;
                color: #111827;
                line-height: 1;
            }

            .ews-stat-label {
                font-size: 11px;
                color: #64748b;
                margin-top: 6px;
                line-height: 1.2;
            }

            .ews-list {
                background: white;
                border: 1px solid #e5e7eb;
                border-radius: 18px;
                overflow: hidden;
                margin-bottom: 14px;
            }

            .ews-list-head {
                padding: 12px 14px;
                border-bottom: 1px solid #e5e7eb;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .ews-list-title {
                font-size: 15px;
                font-weight: 900;
                color: #111827;
            }

            .ews-live {
                font-size: 11px;
                color: #b91c1c;
                background: #fee2e2;
                padding: 5px 9px;
                border-radius: 999px;
                font-weight: 800;
            }

            .ews-item {
                padding: 12px 14px;
                border-bottom: 1px solid #f1f5f9;
            }

            .ews-item:last-child {
                border-bottom: none;
            }

            .ews-item-row {
                display: flex;
                align-items: flex-start;
                gap: 10px;
            }

            .ews-avatar {
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: #fee2e2;
                color: #dc2626;
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 900;
                flex-shrink: 0;
            }

            .ews-name {
                font-weight: 900;
                color: #111827;
                font-size: 14px;
            }

            .ews-meta {
                font-size: 12px;
                color: #64748b;
                margin-top: 2px;
                line-height: 1.35;
            }

            .ews-pill {
                display: inline-block;
                margin-top: 8px;
                padding: 6px 10px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 900;
            }

            .ews-task {
                background: #fee2e2;
                color: #b91c1c;
            }

            .ews-forum {
                background: #ffedd5;
                color: #c2410c;
            }

            .ews-empty {
                padding: 20px;
                text-align: center;
                color: #64748b;
                background: #f8fafc;
                border: 1px dashed #cbd5e1;
                border-radius: 16px;
                margin-bottom: 14px;
            }

            .ews-actions {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .ews-btn {
                display: block;
                text-align: center;
                padding: 11px 12px;
                border-radius: 14px;
                text-decoration: none;
                font-weight: 900;
                font-size: 13px;
            }

            .ews-btn-detail {
                background: #111827;
                color: white;
            }

            .ews-btn-email {
                background: #dc2626;
                color: white;
            }

            @media(max-width: 600px) {
                .ews-stat-grid {
                    grid-template-columns: 1fr;
                }

                .ews-actions {
                    grid-template-columns: 1fr;
                }
            }
        </style>
        ';

        $html .= '<div class="ews-block-wrap">';

        $html .= '<div class="ews-block-hero">';
        $html .= '<div class="ews-block-label">Learning Activity Monitoring</div>';
        $html .= '<div class="ews-block-title">⚠ Early Warning</div>';
        $html .= '<div class="ews-block-desc">Deteksi siswa yang belum mengumpulkan tugas atau belum menjawab forum diskusi.</div>';
        $html .= '</div>';

        $html .= '<div class="ews-stat-grid">';

        $html .= '<div class="ews-stat-card">';
        $html .= '<div class="ews-stat-number">' . $warningstudentcount . '</div>';
        $html .= '<div class="ews-stat-label">Siswa Warning</div>';
        $html .= '</div>';

        $html .= '<div class="ews-stat-card">';
        $html .= '<div class="ews-stat-number">' . $totalassignmentwarning . '</div>';
        $html .= '<div class="ews-stat-label">Tugas Belum</div>';
        $html .= '</div>';

        $html .= '<div class="ews-stat-card">';
        $html .= '<div class="ews-stat-number">' . $totalforumwarning . '</div>';
        $html .= '<div class="ews-stat-label">Forum Belum</div>';
        $html .= '</div>';

        $html .= '</div>';

        if (empty($items)) {
            $html .= '<div class="ews-empty">';
            $html .= '<div style="font-size:28px;margin-bottom:6px;">✅</div>';
            $html .= '<b>Semua aman</b><br>';
            $html .= '<span style="font-size:13px;">Tidak ada aktivitas bermasalah saat ini.</span>';
            $html .= '</div>';
        } else {
            $html .= '<div class="ews-list">';
            $html .= '<div class="ews-list-head">';
            $html .= '<div class="ews-list-title">Masalah Terbaru</div>';
            $html .= '<div class="ews-live">Live</div>';
            $html .= '</div>';

            foreach ($items as $item) {
                $pillclass = $item['type'] === 'task' ? 'ews-task' : 'ews-forum';
                $icon = $item['type'] === 'task' ? '❌' : '💬';

                $html .= '<div class="ews-item">';
                $html .= '<div class="ews-item-row">';
                $html .= '<div class="ews-avatar">' . s($item['initial']) . '</div>';
                $html .= '<div style="min-width:0;">';
                $html .= '<div class="ews-name">' . s($item['student']) . '</div>';
                $html .= '<div class="ews-meta">' . s($item['course']) . '</div>';
                $html .= '<div class="ews-meta">' . s($item['meeting']) . '</div>';
                $html .= '<span class="ews-pill ' . $pillclass . '">' . $icon . ' ' . s($item['problem']) . '</span>';
                $html .= '<div class="ews-meta" style="margin-top:6px;">' . s($item['activity']) . '</div>';
                $html .= '</div>';
                $html .= '</div>';
                $html .= '</div>';
            }

            $html .= '</div>';
        }

        $html .= '<div class="ews-actions">';
        $html .= '<a class="ews-btn ews-btn-detail" href="' . $detailurl . '">Lihat Detail</a>';
        $html .= '<a class="ews-btn ews-btn-email" href="' . $sendurl . '">Kirim Email</a>';
        $html .= '</div>';

        $html .= '</div>';

        $this->content->text = $html;
        $this->content->footer = '';

        return $this->content;
    }
}
