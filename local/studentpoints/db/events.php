<?php

defined('MOODLE_INTERNAL') || die();

$observers = [

    [
        'eventname' => '\core\event\user_loggedin',
        'callback'  => 'local_studentpoints\observer::user_loggedin',
    ], // This event is triggered when a user logs in to Moodle.

    [
        'eventname' => '\mod_assign\event\assessable_submitted',
        'callback'  => 'local_studentpoints\observer::assignment_completed',
    ], // This event is triggered when a student submits an assignment in Moodle.

    [
        'eventname' => '\mod_quiz\event\attempt_submitted',
        'callback'  => 'local_studentpoints\observer::quiz_completed',
    ], // This event is triggered when a student submits a quiz attempt in Moodle.

    [
        'eventname' => '\mod_forum\event\post_created',
        'callback'  => 'local_studentpoints\observer::forum_post_created',
    ], // This event is triggered when a student creates a forum post in Moodle.

];