<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * English strings for assignsubmission_testlab.
 *
 * @package    assignsubmission_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cancheck'] = 'Allow student self-check';
$string['cancheck_help'] = 'Allow students to run the built-in Check button while working on their submission.';
$string['default'] = 'Enabled by default';
$string['default_help'] = 'If set, this submission method will be enabled by default for all new assignments.';
$string['enabled'] = 'TestLab testing lab';
$string['enabled_help'] = 'If enabled, students can complete interactive software testing exercises directly as their assignment submission.';
$string['pluginname'] = 'TestLab testing lab';
$string['preset'] = 'Preset exercise';
$string['preset_help'] = 'Built-in TestLab exercise to load for students. Overridden when a custom testlab-v1 JSON scenario is provided.';
$string['privacy:metadata:assignmentid'] = 'Assignment ID.';
$string['privacy:metadata:payloadpurpose'] = 'The TestLab testing lab data submitted by the student.';
$string['privacy:metadata:submissionpurpose'] = 'The submission ID that links to submissions for the user.';
$string['privacy:metadata:summarycountpurpose'] = 'Number of items in the submitted work.';
$string['privacy:metadata:tablepurpose'] = 'Stores the TestLab testing lab work submitted for each assignment attempt.';
$string['scenario'] = 'Custom testlab-v1 JSON';
$string['scenario_help'] = 'Optional custom testlab-v1 JSON scenario. Overrides the preset if provided.';
$string['submissionlabel'] = 'TestLab testing lab';
$string['summarycount'] = '{$a} items';
