<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Version details.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version = 2027010260;
$plugin->requires = 2026100200;
$plugin->component = 'local_nika';
$plugin->maturity = MATURITY_RC;
$plugin->release = '1.0.0-rc1';
$plugin->dependencies = ['block_spacedeck' => 2027010101];
