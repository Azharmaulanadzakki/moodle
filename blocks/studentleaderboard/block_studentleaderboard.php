<?php

defined('MOODLE_INTERNAL') || die();

class block_studentleaderboard extends block_base {

    public function init() {
        $this->title = get_string('pluginname', 'block_studentleaderboard');
    }

    public function applicable_formats() {
        return [
            'my' => true,
            'site-index' => true,
            'course-view' => true
        ];
    }

    public function get_content() {
        global $DB;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();

        if (!$DB->get_manager()->table_exists('local_studentpoints')) {
            $this->content->text = '<div style="padding:12px; background:#fff3cd; border:1px solid #ffeeba; border-radius:12px; color:#856404;">Tabel poin belum tersedia. Pastikan plugin <b>local_studentpoints</b> sudah terinstall.</div>';
            return $this->content;
        }

        $leaders = $DB->get_records_sql(
            "SELECT u.id, u.firstname, u.lastname, u.email, s.totalpoints
             FROM {local_studentpoints} s
             JOIN {user} u ON u.id = s.userid
             WHERE u.deleted = 0
             ORDER BY s.totalpoints DESC, u.firstname ASC",
            null,
            0,
            10
        );

        $totalstudents = $DB->count_records('local_studentpoints');

        $totalpoints = $DB->get_field_sql(
            "SELECT COALESCE(SUM(totalpoints), 0) FROM {local_studentpoints}"
        );

        $topscore = 0;
        if (!empty($leaders)) {
            $first = reset($leaders);
            $topscore = $first->totalpoints;
        }

        $html = '';

        $html .= '<div style="font-family: Arial, sans-serif;">';

        $html .= '<div style="background:linear-gradient(135deg,#1d4ed8,#2563eb); color:white; padding:18px; border-radius:18px; margin-bottom:14px; box-shadow:0 8px 18px rgba(0,0,0,0.12);">';
        $html .= '<div style="font-size:13px; opacity:.9; margin-bottom:4px;">Realtime Learning Points</div>';
        $html .= '<div style="font-size:24px; font-weight:800; line-height:1.2;">Leaderboard Siswa</div>';
        $html .= '<div style="font-size:13px; opacity:.95; margin-top:6px;">Pantau keaktifan siswa berdasarkan penyelesaian tugas dan kuis.</div>';
        $html .= '</div>';

        $html .= '<div style="display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin-bottom:14px;">';

        $html .= '<div style="background:#ffffff; border:1px solid #e5e7eb; border-radius:14px; padding:12px; text-align:center;">';
        $html .= '<div style="font-size:20px; font-weight:800; color:#111827;">' . $totalstudents . '</div>';
        $html .= '<div style="font-size:11px; color:#6b7280;">Siswa Aktif</div>';
        $html .= '</div>';

        $html .= '<div style="background:#ffffff; border:1px solid #e5e7eb; border-radius:14px; padding:12px; text-align:center;">';
        $html .= '<div style="font-size:20px; font-weight:800; color:#111827;">' . $totalpoints . '</div>';
        $html .= '<div style="font-size:11px; color:#6b7280;">Total Poin</div>';
        $html .= '</div>';

        $html .= '<div style="background:#ffffff; border:1px solid #e5e7eb; border-radius:14px; padding:12px; text-align:center;">';
        $html .= '<div style="font-size:20px; font-weight:800; color:#111827;">' . $topscore . '</div>';
        $html .= '<div style="font-size:11px; color:#6b7280;">Poin Tertinggi</div>';
        $html .= '</div>';

        $html .= '</div>';

        if (empty($leaders)) {
            $html .= '<div style="padding:16px; border:1px dashed #cbd5e1; border-radius:16px; text-align:center; background:#f8fafc; color:#64748b;">';
            $html .= '<div style="font-size:28px; margin-bottom:6px;">📊</div>';
            $html .= '<b>Belum ada data poin</b><br>';
            $html .= '<span style="font-size:13px;">Data akan muncul setelah siswa menyelesaikan tugas atau kuis.</span>';
            $html .= '</div>';
        } else {

            $html .= '<div style="background:white; border:1px solid #e5e7eb; border-radius:16px; overflow:hidden;">';
            $html .= '<div style="padding:12px 14px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center;">';
            $html .= '<b style="font-size:15px; color:#111827;">Top 10 Ranking</b>';
            $html .= '<span style="font-size:11px; color:#6b7280;">Live dari database</span>';
            $html .= '</div>';

            $rank = 1;

            foreach ($leaders as $leader) {
                $name = fullname($leader);
                $points = (int)$leader->totalpoints;

                $medal = '#';
                $rankbg = '#f3f4f6';
                $rankcolor = '#374151';

                if ($rank == 1) {
                    $medal = '🥇';
                    $rankbg = '#fef3c7';
                    $rankcolor = '#92400e';
                } else if ($rank == 2) {
                    $medal = '🥈';
                    $rankbg = '#e5e7eb';
                    $rankcolor = '#374151';
                } else if ($rank == 3) {
                    $medal = '🥉';
                    $rankbg = '#ffedd5';
                    $rankcolor = '#9a3412';
                }

                $percentage = 0;
                if ($topscore > 0) {
                    $percentage = min(100, round(($points / $topscore) * 100));
                }

                $html .= '<div style="padding:12px 14px; border-bottom:1px solid #f1f5f9;">';
                $html .= '<div style="display:flex; align-items:center; gap:10px;">';

                $html .= '<div style="width:34px; height:34px; border-radius:12px; background:' . $rankbg . '; color:' . $rankcolor . '; display:flex; align-items:center; justify-content:center; font-weight:800;">';
                $html .= ($rank <= 3) ? $medal : $rank;
                $html .= '</div>';

                $html .= '<div style="flex:1; min-width:0;">';
                $html .= '<div style="font-weight:700; color:#111827; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' . s($name) . '</div>';
                $html .= '<div style="height:7px; background:#e5e7eb; border-radius:999px; margin-top:6px; overflow:hidden;">';
                $html .= '<div style="width:' . $percentage . '%; height:7px; background:#2563eb; border-radius:999px;"></div>';
                $html .= '</div>';
                $html .= '</div>';

                $html .= '<div style="text-align:right;">';
                $html .= '<div style="font-weight:800; color:#111827;">' . $points . '</div>';
                $html .= '<div style="font-size:11px; color:#6b7280;">poin</div>';
                $html .= '</div>';

                $html .= '</div>';
                $html .= '</div>';

                $rank++;
            }

            $html .= '</div>';
        }

        $url = new moodle_url('/local/studentpoints/index.php');

        $html .= '<a href="' . $url . '" style="display:block; text-align:center; margin-top:14px; background:#111827; color:white; padding:11px 14px; border-radius:14px; text-decoration:none; font-weight:700;">';
        $html .= 'Lihat Detail Leaderboard';
        $html .= '</a>';

        $html .= '</div>';

        $this->content->text = $html;
        $this->content->footer = '';

        return $this->content;
    }
}