<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Settings: opening the website, how long requests are kept, the video server.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_nika', get_string('pluginname', 'local_nika'));
    $ADMIN->add('localplugins', $settings);
    $settings->add(new admin_setting_configcheckbox(
        'local_nika/open',
        get_string('open', 'local_nika'),
        get_string('open_desc', 'local_nika'),
        0,
    ));
    // The course on offer. Visitors see the date and the price only after the last box is ticked.
    $settings->add(new admin_setting_heading('local_nika/offer', get_string('offer', 'local_nika'), get_string('offer_desc', 'local_nika')));
    foreach (['offerprice' => PARAM_INT, 'offerstart' => '/^(\d{4}-\d{2}-\d{2})?$/', 'offerschedule' => PARAM_TEXT] as $name => $type) {
        $settings->add(new admin_setting_configtext(
            "local_nika/$name",
            get_string($name, 'local_nika'),
            get_string("{$name}_desc", 'local_nika'),
            '',
            $type,
        ));
    }
    foreach (['offerapproved', 'teacherphoto', 'realmoney', 'requirepayment', 'renewalopen'] as $name) {
        $settings->add(new admin_setting_configcheckbox(
            "local_nika/$name",
            get_string($name, 'local_nika'),
            get_string("{$name}_desc", 'local_nika'),
            0,
        ));
    }
    $settings->add(new admin_setting_configtext(
        'local_nika/keepdays',
        get_string('keepdays', 'local_nika'),
        get_string('keepdays_desc', 'local_nika'),
        180,
        PARAM_INT,
    ));
    $settings->add(new admin_setting_configtext(
        'local_nika/videourl',
        get_string('videourl', 'local_nika'),
        get_string('videourl_desc', 'local_nika'),
        '',
        '/^(wss?:\/\/\S+)?$/',
    ));
    $settings->add(new admin_setting_configtext('local_nika/videokey', get_string('videokey', 'local_nika'), '', '', PARAM_ALPHANUMEXT));
    $settings->add(new admin_setting_configpasswordunmask('local_nika/videosecret', get_string('videosecret', 'local_nika'), '', ''));
}
