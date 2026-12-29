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
 * Unit tests for assignsubmission_testlab.
 *
 * @package    assignsubmission_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace assignsubmission_testlab;

use assign_submission_testlab;
use assignsubmission_testlab\privacy\provider;
use core_privacy\local\metadata\collection;
use mod_assign_test_generator;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/tests/generator.php');

/**
 * Unit tests for the TestLab assignment submission plugin.
 *
 * @package    assignsubmission_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \assign_submission_testlab
 */
final class locallib_test extends \advanced_testcase {
    use mod_assign_test_generator;

    /**
     * Saving, viewing, copying, removing, deleting and empty/oversized payload handling work as expected.
     */
    public function test_save_copy_remove_and_limits(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $assign = $this->create_instance($course, ['assignsubmission_testlab_enabled' => 1]);
        $plugin = $assign->get_submission_plugin_by_type('testlab');

        $this->setUser($student);
        $submission = $assign->get_user_submission($student->id, true);
        $this->assertTrue($plugin->is_empty($submission));

        // Oversized payload is stored as empty (0 items).
        $padding = str_repeat('a', assign_submission_testlab::MAX_BYTES + 100);
        $toobig = (object) [
            assign_submission_testlab::FIELD => json_encode(['tests/cart.test.js' => $padding]),
        ];
        $this->assertTrue($plugin->save($submission, $toobig));
        $this->assertTrue($plugin->is_empty($submission));

        // Valid design payload with 2 test cases is saved and summarised.
        $payload = json_encode([
            'tests' => [
                ['in' => [1000, 20], 'expect' => 850],
                ['in' => [500, 15], 'expect' => 450],
            ],
        ]);
        $this->assertTrue($plugin->save($submission, (object) [assign_submission_testlab::FIELD => $payload]));
        $this->assertFalse($plugin->is_empty($submission));

        $showlink = false;
        $summary = $plugin->view_summary($submission, $showlink);
        $this->assertTrue($showlink);
        $this->assertStringContainsString('2', $summary);

        // Copy submission to a new attempt.
        $dest = $assign->get_user_submission($student->id, true, 1);
        $this->assertTrue($plugin->copy_submission($submission, $dest));
        $this->assertFalse($plugin->is_empty($dest));

        // Remove single submission.
        $this->assertTrue($plugin->remove($dest));
        $this->assertTrue($plugin->is_empty($dest));

        // Delete instance removes remaining records.
        $this->assertTrue($plugin->delete_instance());
        $this->assertTrue($plugin->is_empty($submission));
    }

    /**
     * Localized preset options cover all 39 built-in TestLab presets.
     */
    public function test_preset_options(): void {
        $options = assign_submission_testlab::preset_options();
        $this->assertCount(39, $options);
        $this->assertArrayHasKey('design-discount', $options);
        $this->assertArrayHasKey('jest-doubles', $options);
        $this->assertArrayHasKey('doc-strategy', $options);
        $this->assertStringContainsString('design-discount', $options['design-discount']);
    }

    /**
     * Privacy provider describes the assignsubmission_testlab table.
     */
    public function test_privacy_metadata(): void {
        $collection = new collection('assignsubmission_testlab');
        $collection = provider::get_metadata($collection);
        $this->assertNotEmpty($collection->get_collection());
    }
}
