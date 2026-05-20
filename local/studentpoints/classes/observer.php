<?php

namespace local_studentpoints;

defined('MOODLE_INTERNAL') || die();

class observer {

    public static function user_loggedin($event) {
        global $DB;

        $userid = $event->userid;
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $loginpoints = 5;

        $record = $DB->get_record('local_studentpoints_login', ['userid' => $userid]);

        if ($record) {
            if ($record->lastlogindate == $today) {
                return;
            }

            if ($record->lastlogindate == $yesterday) {
                $record->currentstreak += 1;
            } else {
                $record->currentstreak = 1;
            }

            $record->lastlogindate = $today;
            $record->timemodified = time();
            $DB->update_record('local_studentpoints_login', $record);

        } else {
            $record = new \stdClass();
            $record->userid = $userid;
            $record->currentstreak = 1;
            $record->lastlogindate = $today;
            $record->timecreated = time();
            $record->timemodified = time();

            $DB->insert_record('local_studentpoints_login', $record);
        }

        self::add_points($userid, $loginpoints, 'Daily Login');
    }

    public static function assignment_completed($event) {
        $userid = $event->userid;
        self::add_points($userid, 20, 'Assignment Completed');
    }

    public static function quiz_completed($event) {
        $userid = $event->userid;
        self::add_points($userid, 30, 'Quiz Completed');
    }

    public static function forum_post_created($event) {
        global $DB;

        $userid = $event->userid;
        $points = 10;

        $forumid = 0;
        $discussionid = 0;
        $postid = $event->objectid;

        if (!empty($event->other['forumid'])) {
            $forumid = (int)$event->other['forumid'];
        }

        if (!empty($event->other['discussionid'])) {
            $discussionid = (int)$event->other['discussionid'];
        }

        if ($forumid == 0) {
            return;
        }

        $alreadygotpoint = $DB->record_exists('local_studentpoints_forum', [
            'userid' => $userid,
            'forumid' => $forumid
        ]);

        if ($alreadygotpoint) {
            return;
        }

        $record = new \stdClass();
        $record->userid = $userid;
        $record->forumid = $forumid;
        $record->discussionid = $discussionid;
        $record->postid = $postid;
        $record->timecreated = time();

        $DB->insert_record('local_studentpoints_forum', $record);

        self::add_points($userid, $points, 'Forum Discussion');
    }

    private static function add_points($userid, $points, $activity) {
        global $DB;

        $record = $DB->get_record('local_studentpoints', ['userid' => $userid]);

        if ($record) {
            $record->totalpoints += $points;
            $DB->update_record('local_studentpoints', $record);
        } else {
            $record = new \stdClass();
            $record->userid = $userid;
            $record->totalpoints = $points;

            $DB->insert_record('local_studentpoints', $record);
        }

        $history = new \stdClass();
        $history->userid = $userid;
        $history->activity = $activity;
        $history->points = $points;
        $history->timecreated = time();

        $DB->insert_record('local_studentpoints_history', $history);
    }
}