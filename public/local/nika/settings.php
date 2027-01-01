<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Settings: tests with volunteers, payment, how long requests are kept, the video server.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_nika', get_string('pluginname', 'local_nika'));
    $ADMIN->add('localplugins', $settings);
    $setting = new admin_setting_configcheckbox('local_nika/preview', get_string('preview', 'local_nika'), get_string('preview_desc', 'local_nika'), 0);
    $setting->set_updatedcallback(local_nika\material::apply_preview(...));
    $settings->add($setting);
    // Price, date and opening are steps of the first set-up, see launch.php. There they need confirmations and gates.
    foreach (['requirepayment', 'renewalopen'] as $name) {
        $settings->add(new admin_setting_configcheckbox("local_nika/$name", get_string($name, 'local_nika'), get_string("{$name}_desc", 'local_nika'), 0));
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
    $settings->add(new admin_setting_configtext(
        'local_nika/pronunciationurl',
        get_string('pronunciationurl', 'local_nika'),
        get_string('pronunciationurl_desc', 'local_nika'),
        '',
        '/^(https?:\/\/\S+)?$/',
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_nika/pronunciationopen',
        get_string('pronunciationopen', 'local_nika'),
        get_string('pronunciationopen_desc', 'local_nika'),
        0,
    ));
    $settings->add(new admin_setting_configcheckbox('local_nika/talkopen', get_string('talkopen', 'local_nika'), get_string('talkopen_desc', 'local_nika'), 0));
    $settings->add(new admin_setting_configcheckbox('local_nika/talkfree', get_string('talkfree', 'local_nika'), get_string('talkfree_desc', 'local_nika'), 0));
    foreach (['talkminutes' => 10, 'talkweekly' => 60, 'talkbudget' => 5] as $name => $default) {
        $settings->add(new admin_setting_configtext("local_nika/$name", get_string($name, 'local_nika'), get_string("{$name}_desc", 'local_nika'), $default, PARAM_INT));
    }
}
