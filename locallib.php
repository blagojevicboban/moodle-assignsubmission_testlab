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
 * TestLab submission plugin for Moodle Assignments.
 *
 * @package    assignsubmission_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


/**
 * Library class for the TestLab submission plugin.
 *
 * @package    assignsubmission_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_submission_testlab extends assign_submission_plugin {
    /** @var string Name of the form field holding the serialized submission payload. */
    const FIELD = 'assignsubmission_testlab_data';

    /** @var int Maximum serialized submission size in bytes. */
    const MAX_BYTES = 262144;

    /** @var string[] Built-in preset identifiers provided by filter_testlab. */
    const PRESETS = [
        'design-discount',
        'design-bva',
        'design-find',
        'design-table',
        'design-graph',
        'design-pairwise',
        'coverage-branches',
        'coverage-conditions',
        'coverage-paths',
        'coverage-defuse',
        'coverage-mcdc',
        'jest-cart',
        'jest-mock',
        'jest-spy',
        'jest-flawed',
        'jest-goal',
        'jest-tdd',
        'jest-param',
        'jest-doubles',
        'api-books',
        'api-auth',
        'api-contract',
        'api-openapi',
        'api-workflow',
        'api-mock',
        'web-login',
        'web-todo',
        'web-wait',
        'web-auth',
        'web-nav',
        'load-shop',
        'load-db',
        'load-lock',
        'load-db-bench',
        'doc-testcase',
        'doc-bugreport',
        'doc-pyramid',
        'doc-terms',
        'doc-strategy',
    ];

    /**
     * Localized select options for built-in TestLab presets.
     *
     * @return array<string, string>
     */
    public static function preset_options(): array {
        $sm = get_string_manager();
        $options = [];
        foreach (self::PRESETS as $id) {
            $key = 'preset_' . str_replace('-', '_', $id);
            $label = $sm->string_exists($key, 'filter_testlab')
                ? get_string($key, 'filter_testlab') . ' (' . $id . ')'
                : $id;
            $options[$id] = $label;
        }
        return $options;
    }

    /**
     * Get the name of the submission plugin.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', 'assignsubmission_testlab');
    }

    /**
     * Fetch the submission record from assignsubmission_testlab.
     *
     * @param int $submissionid
     * @return stdClass|false
     */
    private function get_record(int $submissionid) {
        global $DB;
        return $DB->get_record('assignsubmission_testlab', ['submission' => $submissionid]);
    }

    /**
     * Validate and count items in the submitted payload.
     *
     * @param string $raw
     * @return array [string $cleanpayload, int $count]
     */
    protected function parse_payload(string $raw): array {
        $trimmed = trim($raw);
        if ($trimmed === '' || strlen($trimmed) > self::MAX_BYTES) {
            return ['', 0];
        }
        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded) || empty($decoded)) {
            return ['', 0];
        }
        $count = 0;
        foreach (['tests', 'rows', 'rules', 'effects'] as $k) {
            if (is_array($decoded[$k] ?? null)) {
                $count += count($decoded[$k]);
            }
        }
        if ($count === 0) {
            foreach ($decoded as $v) {
                if (is_string($v) && trim($v) !== '') {
                    $count++;
                }
            }
        }
        return $count > 0 ? [$trimmed, $count] : ['', 0];
    }

    /**
     * Settings for this submission plugin in the assignment form.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public function get_settings(MoodleQuickForm $mform) {
        $options = self::preset_options();
        $current = (string) ($this->get_config('preset') ?: 'design-discount');
        if ($current !== '' && !isset($options[$current])) {
            $options[$current] = $current;
        }
        $mform->addElement(
            'select',
            'assignsubmission_testlab_preset',
            get_string('preset', 'assignsubmission_testlab'),
            $options
        );
        $mform->addHelpButton('assignsubmission_testlab_preset', 'preset', 'assignsubmission_testlab');
        $mform->setDefault('assignsubmission_testlab_preset', $current);
        $mform->hideIf('assignsubmission_testlab_preset', 'assignsubmission_testlab_enabled', 'notchecked');

        $mform->addElement(
            'textarea',
            'assignsubmission_testlab_scenario',
            get_string('scenario', 'assignsubmission_testlab'),
            ['rows' => 4, 'cols' => 60]
        );
        $mform->setType('assignsubmission_testlab_scenario', PARAM_RAW);
        $mform->addHelpButton('assignsubmission_testlab_scenario', 'scenario', 'assignsubmission_testlab');
        $mform->setDefault('assignsubmission_testlab_scenario', (string) $this->get_config('scenario'));
        $mform->hideIf('assignsubmission_testlab_scenario', 'assignsubmission_testlab_enabled', 'notchecked');

        $mform->addElement(
            'advcheckbox',
            'assignsubmission_testlab_cancheck',
            get_string('cancheck', 'assignsubmission_testlab')
        );
        $mform->addHelpButton('assignsubmission_testlab_cancheck', 'cancheck', 'assignsubmission_testlab');
        $val = $this->get_config('cancheck');
        $mform->setDefault('assignsubmission_testlab_cancheck', $val === false ? 1 : (int) $val);
        $mform->hideIf('assignsubmission_testlab_cancheck', 'assignsubmission_testlab_enabled', 'notchecked');
    }

    /**
     * Save the settings for the TestLab submission plugin.
     *
     * @param stdClass $data
     * @return bool
     */
    public function save_settings(stdClass $data) {
        $this->set_config('preset', trim((string) ($data->assignsubmission_testlab_preset ?? 'design-discount')));
        $this->set_config('scenario', trim((string) ($data->assignsubmission_testlab_scenario ?? '')));
        $this->set_config('cancheck', empty($data->assignsubmission_testlab_cancheck) ? 0 : 1);
        return true;
    }

    /**
     * Add form elements for the student submission editor.
     *
     * @param mixed $submission
     * @param MoodleQuickForm $mform
     * @param stdClass $data
     * @return bool
     */
    public function get_form_elements($submission, MoodleQuickForm $mform, stdClass $data) {
        global $PAGE;
        $stored = '';
        if ($submission) {
            $rec = $this->get_record((int) $submission->id);
            if ($rec && !empty($rec->payload)) {
                $stored = (string) $rec->payload;
            }
        }
        $mform->addElement('hidden', self::FIELD, $stored);
        $mform->setType(self::FIELD, PARAM_RAW);
        $hostid = 'assignsubmission_testlab_editor_' . ($submission ? (int) $submission->id : 0);
        $mform->addElement(
            'static',
            'assignsubmission_testlab_host',
            get_string('submissionlabel', 'assignsubmission_testlab'),
            html_writer::div('', 'assignsubmission_testlab_container', [
                'id' => $hostid,
                'data-scenario' => (string) $this->get_config('scenario'),
            ])
        );
        $can = $this->get_config('cancheck');
        $args = [
            $hostid,
            self::FIELD,
            (string) ($this->get_config('preset') ?: 'design-discount'),
            $can === false ? true : !empty($can),
        ];
        $PAGE->requires->js_call_amd('assignsubmission_testlab/editor', 'initEditor', $args);
        return true;
    }

    /**
     * Save the student's submission.
     *
     * @param stdClass $submission
     * @param stdClass $data
     * @return bool
     */
    public function save(stdClass $submission, stdClass $data) {
        global $DB;
        $raw = (string) ($data->{self::FIELD} ?? '');
        [$payload, $count] = $this->parse_payload($raw);
        $existing = $this->get_record((int) $submission->id);
        if ($existing) {
            $existing->payload = $payload;
            $existing->summarycount = $count;
            return $DB->update_record('assignsubmission_testlab', $existing);
        }
        $rec = (object) [
            'assignment' => (int) $this->assignment->get_instance()->id,
            'submission' => (int) $submission->id,
            'payload' => $payload,
            'summarycount' => $count,
        ];
        return $DB->insert_record('assignsubmission_testlab', $rec) > 0;
    }

    /**
     * Short summary in the grading table (links to the full interactive view).
     *
     * @param stdClass $submission
     * @param bool $showviewlink
     * @return string
     */
    public function view_summary(stdClass $submission, &$showviewlink) {
        $rec = $this->get_record((int) $submission->id);
        if (!$rec || empty($rec->payload) || (int) $rec->summarycount === 0) {
            return '';
        }
        $showviewlink = true;
        return get_string('summarycount', 'assignsubmission_testlab', (int) $rec->summarycount);
    }

    /**
     * Full interactive view for the teacher (in Grader) and the student.
     *
     * @param stdClass $submission
     * @return string
     */
    public function view(stdClass $submission) {
        global $PAGE;
        $rec = $this->get_record((int) $submission->id);
        if (!$rec || empty($rec->payload)) {
            return '';
        }
        $hostid = 'assignsubmission_testlab_view_' . (int) $submission->id;
        $args = [
            $hostid,
            (string) ($this->get_config('preset') ?: 'design-discount'),
        ];
        $PAGE->requires->js_call_amd('assignsubmission_testlab/editor', 'initViewer', $args);
        return html_writer::div('', 'assignsubmission_testlab_container', [
            'id' => $hostid,
            'data-payload' => (string) $rec->payload,
            'data-scenario' => (string) $this->get_config('scenario'),
        ]);
    }

    /**
     * Whether the submission is empty.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function is_empty(stdClass $submission) {
        $rec = $this->get_record((int) $submission->id);
        return !$rec || empty($rec->payload) || (int) $rec->summarycount === 0;
    }

    /**
     * Copy submission data to a new attempt.
     *
     * @param stdClass $sourcesubmission
     * @param stdClass $destsubmission
     * @return bool
     */
    public function copy_submission(stdClass $sourcesubmission, stdClass $destsubmission) {
        global $DB;
        $rec = $this->get_record((int) $sourcesubmission->id);
        if ($rec) {
            unset($rec->id);
            $rec->submission = (int) $destsubmission->id;
            $DB->insert_record('assignsubmission_testlab', $rec);
        }
        return true;
    }

    /**
     * Remove a single submission record.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function remove(stdClass $submission) {
        global $DB;
        $DB->delete_records('assignsubmission_testlab', ['submission' => (int) $submission->id]);
        return true;
    }

    /**
     * Delete all records when the assignment instance is deleted.
     *
     * @return bool
     */
    public function delete_instance() {
        global $DB;
        $DB->delete_records('assignsubmission_testlab', ['assignment' => (int) $this->assignment->get_instance()->id]);
        return true;
    }
}
