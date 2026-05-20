<?php

require('../../config.php');
require_login();

global $DB, $PAGE, $OUTPUT;

$PAGE->set_url('/local/studentpoints/index.php');
$PAGE->set_title('Leaderboard Siswa');
$PAGE->set_heading('Leaderboard Siswa');

echo $OUTPUT->header();

$leaders = $DB->get_records_sql(
    "SELECT 
        u.id,
        u.firstname,
        u.lastname,
        s.totalpoints,
        COALESCE(SUM(CASE WHEN h.activity = 'Daily Login' THEN h.points ELSE 0 END), 0) AS loginpoints,
        COALESCE(SUM(CASE WHEN h.activity = 'Assignment Completed' THEN h.points ELSE 0 END), 0) AS assignmentpoints,
        COALESCE(SUM(CASE WHEN h.activity = 'Quiz Completed' THEN h.points ELSE 0 END), 0) AS quizpoints,
        COALESCE(SUM(CASE WHEN h.activity = 'Forum Discussion' THEN h.points ELSE 0 END), 0) AS forumpoints,
        COALESCE(COUNT(CASE WHEN h.activity = 'Daily Login' THEN 1 END), 0) AS logincount,
        COALESCE(COUNT(CASE WHEN h.activity = 'Assignment Completed' THEN 1 END), 0) AS assignmentcount,
        COALESCE(COUNT(CASE WHEN h.activity = 'Quiz Completed' THEN 1 END), 0) AS quizcount,
        COALESCE(COUNT(CASE WHEN h.activity = 'Forum Discussion' THEN 1 END), 0) AS forumcount
     FROM {local_studentpoints} s
     JOIN {user} u ON u.id = s.userid
     LEFT JOIN {local_studentpoints_history} h ON h.userid = s.userid
     WHERE u.deleted = 0
     GROUP BY u.id, u.firstname, u.lastname, s.totalpoints
     ORDER BY s.totalpoints DESC, u.firstname ASC",
    null,
    0,
    10
);

echo '
<style>
.leaderboard-wrap {
    max-width: 1050px;
    margin: 30px auto;
    font-family: Arial, sans-serif;
}

.leaderboard-hero {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: white;
    padding: 30px;
    border-radius: 24px;
    margin-bottom: 22px;
    box-shadow: 0 10px 25px rgba(37, 99, 235, 0.25);
}

.leaderboard-hero h1 {
    margin: 0;
    font-size: 38px;
    font-weight: 900;
}

.leaderboard-hero p {
    margin: 8px 0 0;
    opacity: 0.9;
}

.leaderboard-card {
    background: white;
    border-radius: 22px;
    border: 1px solid #e5e7eb;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(0,0,0,0.08);
}

.leaderboard-header {
    display: grid;
    grid-template-columns: 90px 1fr 140px;
    padding: 16px 24px;
    background: #f8fafc;
    font-weight: 900;
    color: #334155;
    border-bottom: 1px solid #e5e7eb;
}

.leaderboard-row {
    display: grid;
    grid-template-columns: 90px 1fr 140px;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid #f1f5f9;
}

.leaderboard-row:hover {
    background: #f8fafc;
}

.rank-badge {
    width: 46px;
    height: 46px;
    border-radius: 16px;
    background: #e5e7eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
}

.rank-1 {
    background: #fef3c7;
    color: #92400e;
}

.rank-2 {
    background: #e5e7eb;
    color: #374151;
}

.rank-3 {
    background: #ffedd5;
    color: #9a3412;
}

.student-box {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}

.avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #dbeafe;
    color: #1d4ed8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 900;
    flex-shrink: 0;
}

.student-name {
    font-weight: 900;
    color: #111827;
    font-size: 17px;
}

.student-sub {
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
}

.point-detail {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
}

.point-pill {
    padding: 6px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 900;
}

.pill-login {
    background: #dcfce7;
    color: #15803d;
}

.pill-assignment {
    background: #dbeafe;
    color: #1d4ed8;
}

.pill-quiz {
    background: #ede9fe;
    color: #7c3aed;
}

.pill-forum {
    background: #fef3c7;
    color: #b45309;
}

.point-box {
    text-align: right;
}

.point-number {
    font-size: 26px;
    font-weight: 900;
    color: #111827;
}

.point-label {
    font-size: 12px;
    color: #64748b;
}

.empty-box {
    padding: 35px;
    text-align: center;
    color: #64748b;
}

@media(max-width: 700px) {
    .leaderboard-header {
        display: none;
    }

    .leaderboard-row {
        grid-template-columns: 60px 1fr;
        gap: 10px;
    }

    .point-box {
        grid-column: 2;
        text-align: left;
    }
}
</style>
';

echo '<div class="leaderboard-wrap">';

echo '<div class="leaderboard-hero">';
echo '<h1>🏆 Leaderboard Siswa</h1>';
echo '<p>Ranking siswa berdasarkan poin aktivitas pembelajaran dan rincian sumber poin.</p>';
echo '</div>';

echo '<div class="leaderboard-card">';
echo '<div class="leaderboard-header">';
echo '<div>Rank</div>';
echo '<div>Nama Siswa & Rincian Poin</div>';
echo '<div style="text-align:right;">Total Poin</div>';
echo '</div>';

if (empty($leaders)) {
    echo '<div class="empty-box">Belum ada data poin siswa.</div>';
} else {
    $rank = 1;

    foreach ($leaders as $leader) {
        $name = fullname($leader);
        $points = (int)$leader->totalpoints;
        $initial = strtoupper(substr($leader->firstname, 0, 1));

        $loginpoints = (int)$leader->loginpoints;
        $assignmentpoints = (int)$leader->assignmentpoints;
        $quizpoints = (int)$leader->quizpoints;
        $forumpoints = (int)$leader->forumpoints;

        $logincount = (int)$leader->logincount;
        $assignmentcount = (int)$leader->assignmentcount;
        $quizcount = (int)$leader->quizcount;
        $forumcount = (int)$leader->forumcount;

        $rankclass = '';
        $ranklabel = $rank;

        if ($rank == 1) {
            $rankclass = 'rank-1';
            $ranklabel = '🥇';
        } else if ($rank == 2) {
            $rankclass = 'rank-2';
            $ranklabel = '🥈';
        } else if ($rank == 3) {
            $rankclass = 'rank-3';
            $ranklabel = '🥉';
        }

        echo '<div class="leaderboard-row">';

        echo '<div><div class="rank-badge ' . $rankclass . '">' . $ranklabel . '</div></div>';

        echo '<div class="student-box">';
        echo '<div class="avatar">' . s($initial) . '</div>';
        echo '<div>';
        echo '<div class="student-name">' . s($name) . '</div>';
        echo '<div class="student-sub">Peserta aktif</div>';

        echo '<div class="point-detail">';
        echo '<span class="point-pill pill-login">🔥 Login: ' . $loginpoints . ' XP (' . $logincount . 'x)</span>';
        echo '<span class="point-pill pill-assignment">✅ Tugas: ' . $assignmentpoints . ' XP (' . $assignmentcount . 'x)</span>';
        echo '<span class="point-pill pill-quiz">🧠 Quiz: ' . $quizpoints . ' XP (' . $quizcount . 'x)</span>';
        echo '<span class="point-pill pill-forum">💬 Forum: ' . $forumpoints . ' XP (' . $forumcount . 'x)</span>';
        echo '</div>';

        echo '</div>';
        echo '</div>';

        echo '<div class="point-box">';
        echo '<div class="point-number">' . $points . '</div>';
        echo '<div class="point-label">poin</div>';
        echo '</div>';

        echo '</div>';

        $rank++;
    }
}

echo '</div>';
echo '</div>';

echo $OUTPUT->footer();