<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Settings of the server: tests with volunteers, addresses and keys of the services.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_nika', get_string('pluginname', 'local_nika'));
    $ADMIN->add('localplugins', $settings);
    // Only what belongs to the server. The school changes its modules on a page of its own, prices and the opening are steps of launch.php.
    $link = html_writer::link(new core\url('/local/nika/configure.php'), get_string('configure', 'local_nika'));
    $settings->add(new admin_setting_heading('local_nika/configure', '', $link));
    $setting = new admin_setting_configcheckbox('local_nika/preview', get_string('preview', 'local_nika'), get_string('preview_desc', 'local_nika'), 0);
    $setting->set_updatedcallback(local_nika\material::apply_preview(...));
    $settings->add($setting);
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
}
