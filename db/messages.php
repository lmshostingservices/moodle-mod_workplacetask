<?php
defined('MOODLE_INTERNAL') || die();

$messageproviders = [
    'submission_notification' => [
        'capability' => 'mod/workplacetask:grade',
        'defaults' => [
            'popup' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
            'email' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
        ],
    ],
    'grading_notification' => [
        'capability' => 'mod/workplacetask:submit',
        'defaults' => [
            'popup' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
            'email' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
        ],
    ],
];
