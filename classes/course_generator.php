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

namespace local_abcld;

/**
 * Turns a storyboard into course sections and hidden activities.
 *
 * Each storyboard column becomes a course section (named by the course format); each card becomes one hidden activity whose
 * module is the one chosen on the card, or suggested by its learning type. Cards already generated are skipped.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_generator {
    /** @var array[] Values some modules read although their form does not export them. */
    const FALLBACKS = [
        'bigbluebuttonbn' => ['type' => 0],
        'folder' => ['files' => 0],
        'resource' => ['files' => 0],
        'lesson' => ['mediafile' => 0],
        'workshop' => ['gradecategory' => 0, 'gradinggradecategory' => 0],
    ];

    /**
     * Generate the course structure.
     *
     * @param \stdClass $course
     * @param \stdClass $design
     * @return array ['created' => int, 'skipped' => int, 'failed' => int, 'errors' => string[]]
     */
    public static function generate(\stdClass $course, \stdClass $design): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');

        if (!manager::uses_sections($course)) {
            throw new \moodle_exception('formatnosections', 'local_abcld');
        }
        $result = ['created' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []];
        $cards = manager::get_course_cards($course, $design);
        if (!$cards) {
            return $result;
        }

        $weeks = array_unique(array_map(function ($card) {
            return (int) $card->week;
        }, $cards));
        // Append the missing sections after the last one.
        for ($number = count(manager::get_course_sections($course)) + 1; $number <= max($weeks); $number++) {
            course_create_section($course, 0);
        }

        $names = manager::get_unit_names($design);
        $sections = manager::get_course_sections($course);
        foreach ($weeks as $week) {
            // Only name sections that the teacher has not named: otherwise the course format decides.
            if (isset($sections[$week]) && !empty($names[$week]) && trim((string) $sections[$week]->name) === '') {
                $section = $DB->get_record('course_sections', ['id' => $sections[$week]->id]);
                course_update_section($course, $section, ['name' => $names[$week]]);
            }
        }

        // Cards in new columns now have a section to belong to.
        manager::sync_sections($course, $design->id);
        $options = activities::options($course);
        // A column is not a section number once subsections are involved.
        $sections = manager::get_course_sections($course);

        foreach ($cards as $card) {
            $card->sectionnum = isset($sections[$card->week]) ? (int) $sections[$card->week]->section : (int) $card->week;
            // Also covers objectives written before outcomes were enabled.
            outcomes::sync_card($course, (int) $card->id);
            if ($card->cmid && $DB->record_exists('course_modules', ['id' => $card->cmid, 'deletioninprogress' => 0])) {
                $result['skipped']++;
                continue;
            }
            $modulename = activities::for_card($card, $options);
            if ($modulename === '') {
                $result['failed']++;
                $result['errors'][] = get_string('generateunavailable', 'local_abcld', format_string($card->title));
                continue;
            }
            try {
                $transaction = $DB->start_delegated_transaction();
                $cmid = self::create_activity($course, $card, $modulename);
                $DB->set_field('local_abcld_card', 'cmid', $cmid, ['id' => $card->id]);
                $transaction->allow_commit();
                $result['created']++;
            } catch (\Throwable $e) {
                // Also closes the transactions the module left open, so the next card can be created.
                if ($DB->is_transaction_started()) {
                    $DB->force_transaction_rollback();
                }
                // The activity needs something only the teacher can provide: offer the form.
                $url = new \moodle_url(
                    '/course/modedit.php',
                    ['add' => $modulename, 'course' => $course->id, 'section' => $card->sectionnum, 'return' => 0, 'sr' => 0]
                );
                $result['failed']++;
                $result['errors'][] = get_string('generatemanual', 'local_abcld', (object) [
                    'title' => format_string($card->title),
                    'module' => $options[$modulename],
                    'url' => $url->out(true),
                ]);
            }
        }
        rebuild_course_cache($course->id, true);
        return $result;
    }

    /**
     * Create one hidden activity from a card.
     *
     * @param \stdClass $course
     * @param \stdClass $card
     * @param string $modulename
     * @return int Course module id.
     */
    protected static function create_activity(\stdClass $course, \stdClass $card, string $modulename): int {
        global $CFG;
        require_once($CFG->libdir . '/resourcelib.php');
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        $intro = trim((string) $card->description) === '' ? '' : nl2br(s($card->description));
        if (trim((string) $card->objective) !== '') {
            $label = get_string('cardobjective', 'local_abcld') . get_string('labelsep', 'langconfig');
            $intro = '<p><strong>' . $label . '</strong>' . s($card->objective) . '</p>' . $intro;
        }

        $info = (object) [
            'modulename' => $modulename,
            'course' => $course->id,
            'section' => $card->sectionnum,
            'visible' => 0,
            'cmidnumber' => '',
            'name' => $card->title,
            'introeditor' => ['text' => $intro, 'format' => FORMAT_HTML, 'itemid' => 0],
        ];

        if (!in_array($modulename, ['page', 'forum', 'assign'])) {
            $info = self::from_form_defaults($course, $modulename, $info);
        }

        switch ($modulename) {
            case 'page':
                $info->content = $intro;
                $info->contentformat = FORMAT_HTML;
                $info->display = RESOURCELIB_DISPLAY_AUTO;
                $info->printintro = 0;
                $info->printlastmodified = 1;
                break;
            case 'forum':
                $info->type = 'general';
                $info->assessed = 0;
                $info->scale = 0;
                $info->forcesubscribe = FORUM_CHOOSESUBSCRIBE;
                $info->grade_forum = 0;
                break;
            case 'assign':
                foreach (
                    [
                    'alwaysshowdescription' => 1, 'submissiondrafts' => 1, 'requiresubmissionstatement' => 0,
                    'sendnotifications' => 0, 'sendstudentnotifications' => 1, 'sendlatenotifications' => 0,
                    'duedate' => 0, 'allowsubmissionsfromdate' => 0, 'grade' => 100, 'cutoffdate' => 0,
                    'gradingduedate' => 0, 'teamsubmission' => 0, 'requireallteammemberssubmit' => 0,
                    'teamsubmissiongroupingid' => 0, 'blindmarking' => 0, 'attemptreopenmethod' => 'none',
                    'maxattempts' => -1, 'markingworkflow' => 0, 'markingallocation' => 0,
                    'activityformat' => 0, 'timelimit' => 0, 'submissionattachments' => 0,
                    ] as $field => $value
                ) {
                    $info->$field = $value;
                }
                break;
        }

        // Link the activity to the course outcome made from the learning objective.
        $outcomeid = outcomes::sync_card($course, (int) $card->id);
        if ($outcomeid && plugin_supports('mod', $modulename, FEATURE_GRADE_OUTCOMES, true)) {
            $info->{'outcome_' . $outcomeid} = 1;
        }

        $created = create_module($info);
        return (int) $created->coursemodule;
    }

    /**
     * Complete the data of any other module with the defaults of its own settings form.
     *
     * @param \stdClass $course
     * @param string $modulename
     * @param \stdClass $info Name, description and position of the activity.
     * @return \stdClass
     * @throws \moodle_exception when the module requires something with no default (file, URL...).
     */
    protected static function from_form_defaults(\stdClass $course, string $modulename, \stdClass $info): \stdClass {
        global $CFG, $COURSE, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');

        // Activity forms read the current course from the globals.
        if ($COURSE->id != $course->id) {
            $PAGE->set_course($course);
        }

        [, , $section, $cm, $data] = prepare_new_moduleinfo_data($course, $modulename, $info->section);
        require_once(\core_component::get_component_directory('mod_' . $modulename) . '/mod_form.php');
        $classname = 'mod_' . $modulename . '_mod_form';
        // A submitted form sends these as integers, not as empty strings.
        $data->instance = 0;
        $data->coursemodule = 0;
        $data->id = 0;
        $form = new $classname($data, $section->section, $cm, $course);
        $form->set_data($data);

        $property = new \ReflectionProperty(\moodleform::class, '_form');
        $property->setAccessible(true);
        $quickform = $property->getValue($form);
        $form->definition_after_data();

        $values = array_merge((array) $data, $quickform->exportValues());
        foreach ((array) $info as $key => $value) {
            $values[$key] = $value;
        }
        if (isset($data->introeditor['itemid'])) {
            $values['introeditor']['itemid'] = $data->introeditor['itemid'];
        }

        $values = self::complete_editors($values);
        $values += self::FALLBACKS[$modulename] ?? [];
        // The resource form reads this while validating.
        $values += ['files' => 0];

        // Wiki requires a first page title: use the activity name.
        if (in_array('firstpagetitle', $quickform->_required) && empty($values['firstpagetitle'])) {
            $values['firstpagetitle'] = $info->name;
        }
        foreach ($quickform->_required as $required) {
            $value = $values[$required] ?? null;
            if ($value === null && preg_match('/^(\w+)\[(\w+)\]$/', $required, $matches)) {
                $value = $values[$matches[1]][$matches[2]] ?? null;
            }
            if (is_array($value)) {
                $value = $value['text'] ?? $value;
            }
            if ($value === null || $value === '' || $value === []) {
                throw new \moodle_exception('invaliddata', 'error', '', null, 'required: ' . $required);
            }
        }
        unset($values['id']);
        // No access restriction, in the form the validation expects.
        if (empty($values['availabilityconditionsjson'])) {
            $values['availabilityconditionsjson'] = json_encode(\core_availability\tree::get_root_json([]));
        }
        $errors = $form->validation($values + ['instance' => 0, 'coursemodule' => 0], []);
        if ($errors) {
            throw new \moodle_exception('invaliddata', 'error', '', null, implode(' ', $errors));
        }
        return (object) $values;
    }

    /**
     * Give rich text fields the format and draft id a submitted editor would have, and
     * copy "xxx_editor" fields to "xxx" for modules that only do so when a form is submitted.
     *
     * @param array $values
     * @return array
     */
    protected static function complete_editors(array $values): array {
        foreach ($values as $key => $value) {
            if (!is_array($value)) {
                continue;
            }
            if (array_key_exists('text', $value)) {
                $value['format'] = $value['format'] ?? FORMAT_HTML;
                $value['itemid'] = $value['itemid'] ?? 0;
                $values[$key] = $value;
                if (is_string($key) && substr($key, -7) === '_editor') {
                    $base = substr($key, 0, -7);
                    $values += [$base => (string) $value['text'], $base . 'format' => $values[$key]['format']];
                }
            } else {
                $values[$key] = self::complete_editors($value);
            }
        }
        return $values;
    }
}
