<?php

require('../../config.php');
require_login();

global $DB, $PAGE, $OUTPUT, $USER;

$PAGE->set_url('/local/studentpoints/dashboard.php');
$PAGE->set_title('Student Dashboard');
$PAGE->set_heading('Student Dashboard');

echo $OUTPUT->header();

$userid = $USER->id;
$firstname = $USER->firstname;
$initial = strtoupper(substr($firstname, 0, 1));

// Total point.
$totalpoints = 0;
if ($DB->get_manager()->table_exists('local_studentpoints')) {
    $pointrecord = $DB->get_record('local_studentpoints', ['userid' => $userid]);
    if ($pointrecord) {
        $totalpoints = (int)$pointrecord->totalpoints;
    }
}

// Rank.
$rank = '-';
if ($DB->get_manager()->table_exists('local_studentpoints') && $totalpoints > 0) {
    $rank = $DB->get_field_sql(
        "SELECT COUNT(*) + 1
         FROM {local_studentpoints}
         WHERE totalpoints > ?",
        [$totalpoints]
    );
}

// Login streak.
$loginstreak = 0;
if ($DB->get_manager()->table_exists('local_studentpoints_login')) {
    $loginrecord = $DB->get_record('local_studentpoints_login', ['userid' => $userid]);
    if ($loginrecord) {
        $loginstreak = (int)$loginrecord->currentstreak;
    }
}

// Tugas selesai.
$completedtasks = 0;
if ($DB->get_manager()->table_exists('local_studentpoints_history')) {
    $completedtasks = $DB->count_records('local_studentpoints_history', [
        'userid' => $userid,
        'activity' => 'Assignment Completed'
    ]);
}

$dashboardurl = new moodle_url('/local/studentpoints/dashboard.php');
$mycourseurl = new moodle_url('/my/courses.php');
$leaderboardurl = new moodle_url('/local/studentpoints/index.php');

echo '
<style>
.alertchamp-page {
    max-width: 100%;
    margin: 0 auto;
    padding: clamp(16px, 3vw, 32px);
    font-family: inherit;
}

.alertchamp-shell {
    min-height: 100vh;
    display: grid;
    grid-template-columns: minmax(220px, 260px) minmax(0, 1fr);
    gap: 24px;
    align-items: start;
    width: 100%;
}

.alertchamp-sidebar {
    background: linear-gradient(180deg, #2563eb 0%, #1e40af 100%);
    color: #fff;
    border-radius: 28px;
    padding: 28px 22px;
    box-shadow: 0 20px 45px rgba(37, 99, 235, .24);
    min-height: 620px;
}

.alertchamp-avatar {
    width: 88px;
    height: 88px;
    border-radius: 999px;
    background: #fff;
    color: #2563eb;
    display: grid;
    place-items: center;
    font-size: 38px;
    font-weight: 900;
    margin: 0 auto 18px;
    box-shadow: 0 12px 24px rgba(15, 23, 42, .12);
}

.alertchamp-profile {
    text-align: center;
    margin-bottom: 30px;
}

.alertchamp-profile h2 {
    font-size: 21px;
    line-height: 1.25;
    font-weight: 900;
    margin: 0 0 8px;
    color: #fff;
}

.alertchamp-profile p {
    margin: 0;
    font-size: 14px;
    color: rgba(255,255,255,.82);
    line-height: 1.45;
}

.alertchamp-menu {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.alertchamp-menu a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 15px 17px;
    border-radius: 18px;
    color: #fff;
    text-decoration: none;
    font-weight: 800;
    background: rgba(255,255,255,.10);
    transition: all .2s ease;
}

.alertchamp-menu a:hover {
    background: rgba(255,255,255,.18);
    color: #fff;
    transform: translateY(-1px);
}

.alertchamp-menu a.active {
    background: #fff;
    color: #1d4ed8;
}

.alertchamp-main {
    min-width: 100vh;
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.alertchamp-hero {
    background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
    border: 1px solid #e5e7eb;
    border-radius: 30px;
    padding: 32px;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 130px;
    gap: 20px;
    align-items: center;
    overflow: hidden;
}

.alertchamp-hero h1 {
    margin: 0;
    font-size: clamp(28px, 3.2vw, 44px);
    line-height: 1.15;
    font-weight: 900;
    color: #0f172a;
    letter-spacing: -1px;
}

.alertchamp-hero p {
    margin: 16px 0 0;
    color: #64748b;
    font-size: clamp(15px, 1.4vw, 18px);
    line-height: 1.7;
    max-width: 620px;
}

.alertchamp-illustration {
    width: 120px;
    height: 120px;
    border-radius: 30px;
    background: #fff;
    display: grid;
    place-items: center;
    font-size: 58px;
    box-shadow: 0 18px 40px rgba(15, 23, 42, .09);
}

.alertchamp-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 18px;
}

.alertchamp-stat-card {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 24px;
    padding: 22px;
    box-shadow: 0 14px 32px rgba(15, 23, 42, .06);
    min-height: 170px;
}

.alertchamp-icon {
    width: 58px;
    height: 58px;
    border-radius: 20px;
    display: grid;
    place-items: center;
    font-size: 28px;
    margin-bottom: 18px;
}

.icon-blue { background: #dbeafe; color: #2563eb; }
.icon-purple { background: #ede9fe; color: #7c3aed; }
.icon-orange { background: #ffedd5; color: #ea580c; }
.icon-green { background: #dcfce7; color: #16a34a; }

.alertchamp-stat-label {
    color: #64748b;
    font-weight: 800;
    font-size: 15px;
    line-height: 1.4;
}

.alertchamp-stat-value {
    margin-top: 8px;
    font-size: 36px;
    font-weight: 900;
    color: #0f172a;
    line-height: 1.05;
}

.alertchamp-stat-desc {
    margin-top: 14px;
    color: #94a3b8;
    font-size: 14px;
    line-height: 1.5;
}

.alertchamp-note {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 26px;
    padding: 24px;
    box-shadow: 0 14px 32px rgba(15, 23, 42, .06);
}

.alertchamp-note h2 {
    margin: 0 0 8px;
    color: #0f172a;
    font-size: 22px;
    font-weight: 900;
}

.alertchamp-note p {
    margin: 0;
    color: #64748b;
    line-height: 1.7;
}

/* Responsive */
@media (max-width: 1100px) {
    .alertchamp-shell {
        grid-template-columns: 1fr;
    }

    .alertchamp-sidebar {
        min-height: auto;
    }

    .alertchamp-menu {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
    }

    .alertchamp-profile {
        margin-bottom: 22px;
    }

    .alertchamp-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 760px) {
    .alertchamp-page {
        padding: 14px;
    }

    .alertchamp-sidebar,
    .alertchamp-hero,
    .alertchamp-stat-card,
    .alertchamp-note {
        border-radius: 22px;
    }

    .alertchamp-menu {
        grid-template-columns: 1fr;
    }

    .alertchamp-hero {
        grid-template-columns: 1fr;
    }

    .alertchamp-illustration {
        width: 100%;
        height: 130px;
        font-size: 62px;
    }

    .alertchamp-stats {
        grid-template-columns: 1fr;
    }

    .alertchamp-stat-card {
        min-height: auto;
    }
}
</style>
';

echo '<div class="alertchamp-page">';
echo '<div class="alertchamp-shell">';

echo '<aside class="alertchamp-sidebar">';
echo '<div class="alertchamp-avatar">' . s($initial) . '</div>';
echo '<div class="alertchamp-profile">';
echo '<h2>Halo, ' . s($firstname) . ' 👋</h2>';
echo '<p>Selamat datang kembali di Alertchamp</p>';
echo '</div>';

echo '<nav class="alertchamp-menu">';
echo '<a class="active" href="' . $dashboardurl . '">🏠 Dashboard</a>';
echo '<a href="' . $mycourseurl . '">📚 My Course</a>';
echo '<a href="' . $leaderboardurl . '">🏆 Leaderboard</a>';
echo '</nav>';
echo '</aside>';

echo '<main class="alertchamp-main">';

echo '<section class="alertchamp-hero">';
echo '<div>';
echo '<h1>Semangat belajar hari ini, ' . s($firstname) . '! 🔥</h1>';
echo '<p>Terus tingkatkan poinmu dengan menyelesaikan tugas, login harian, dan aktivitas pembelajaran. Pantau progresmu langsung dari dashboard ini.</p>';
echo '</div>';
echo '<div class="alertchamp-illustration">👨‍💻</div>';
echo '</section>';

echo '<section class="alertchamp-stats">';

echo '<article class="alertchamp-stat-card">';
echo '<div>';
echo '<div class="alertchamp-icon icon-blue">⭐</div>';
echo '<div class="alertchamp-stat-label">Total Point</div>';
echo '<div class="alertchamp-stat-value">' . $totalpoints . '</div>';
echo '</div>';
// echo '<div class="alertchamp-stat-desc">XP yang sudah kamu kumpulkan.</div>';
echo '</article>';

echo '<article class="alertchamp-stat-card">';
echo '<div>';
echo '<div class="alertchamp-icon icon-purple">🏆</div>';
echo '<div class="alertchamp-stat-label">Rank Kamu</div>';
echo '<div class="alertchamp-stat-value">#' . $rank . '</div>';
echo '</div>';
// echo '<div class="alertchamp-stat-desc">Peringkat berdasarkan total point.</div>';
echo '</article>';

echo '<article class="alertchamp-stat-card">';
echo '<div>';
echo '<div class="alertchamp-icon icon-orange">🔥</div>';
echo '<div class="alertchamp-stat-label">Login Streak</div>';
echo '<div class="alertchamp-stat-value">' . $loginstreak . '</div>';
echo '</div>';
// echo '<div class="alertchamp-stat-desc">Hari login berturut-turut.</div>';
echo '</article>';

echo '<article class="alertchamp-stat-card">';
echo '<div>';
echo '<div class="alertchamp-icon icon-green">✅</div>';
echo '<div class="alertchamp-stat-label">Tugas Selesai</div>';
echo '<div class="alertchamp-stat-value">' . $completedtasks . '</div>';
echo '</div>';
// echo '<div class="alertchamp-stat-desc">Assignment yang sudah dikumpulkan.</div>';
echo '</article>';

echo '</section>';

echo '<section class="alertchamp-note">';
echo '<h2>Ringkasan Aktivitas</h2>';
echo '<p>Dashboard ini menampilkan total point, rank, login streak, dan jumlah tugas selesai secara dinamis berdasarkan aktivitas belajar siswa di Moodle.</p>';
echo '</section>';

echo '</main>';

echo '</div>';
echo '</div>';

echo $OUTPUT->footer();