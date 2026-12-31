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
 * Tests for the course generator.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_abcld\course_generator
 */
final class course_generator_test extends \advanced_testcase {
    /**
     * Every learning type produces a hidden activity, and a second run creates nothing.
     */
    public function test_generate(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        foreach (['weeks', 'topics'] as $format) {
            $course = $this->getDataGenerator()->create_course(['format' => $format, 'numsections' => 1]);
            $design = manager::get_design($course);
            foreach (types::ALL as $index => $type) {
                manager::save_card($design->id, (object) [
                    'title' => 'Card ' . $type, 'type' => $type, 'duration' => 10, 'week' => 1 + $index % 3,
                    'description' => 'Do <this> & that', 'objective' => 'Know it']);
            }
            $DB->set_field('local_abcld_design', 'unitnames', json_encode([2 => 'Practise']), ['id' => $design->id]);
            $design = manager::get_design($course);

            $this->new_page();
            $result = course_generator::generate($course, $design);
            $this->assertSame([], $result['errors']);
            $this->assertEquals(6, $result['created']);

            $modinfo = get_fast_modinfo($course);
            $this->assertCount(6, $modinfo->get_cms());
            foreach ($modinfo->get_cms() as $cm) {
                $this->assertEquals(0, $cm->visible);
            }
            $this->assertCount(2, $modinfo->get_instances_of('page'));
            $this->assertCount(2, $modinfo->get_instances_of('forum'));
            $this->assertCount(2, $modinfo->get_instances_of('assign'));
            $this->assertSame('Practise', $modinfo->get_section_info(2)->name);

            $this->new_page();
            $again = course_generator::generate($course, $design);
            $this->assertEquals(0, $again['created']);
            $this->assertEquals(6, $again['skipped']);
        }
    }

    /**
     * The HTML used for the PDF export escapes card content.
     */
    public function test_pdf_html(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $design = manager::get_design($course);
        manager::save_card($design->id, (object) [
            'title' => 'A <b>bold</b> one', 'type' => 'practice', 'duration' => 10, 'week' => 1]);
        $html = pdf_export::html($course, $design, manager::get_cards($design->id));
        $this->assertStringContainsString('CC BY-NC-SA 4.0', $html);
        $this->assertStringContainsString('&lt;b&gt;bold', $html);
    }

    /**
     * Columns follow the existing course sections, and the storyboard links to the generation.
     */
    public function test_existing_sections_are_columns(): void {
        global $CFG, $PAGE, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 3]);
        course_update_section(
            $course,
            $DB->get_record('course_sections', ['course' => $course->id, 'section' => 2]),
            ['name' => 'The risks']
        );
        $design = manager::get_design($course);
        manager::save_card($design->id, (object) ['title' => 'a', 'type' => 'practice', 'duration' => 5, 'week' => 2]);

        $output = new output\storyboard($course, manager::get_cards($design->id), true);
        $data = $output->export_for_template($PAGE->get_renderer('core'));
        $this->assertCount(3, $data['weeks']);
        $this->assertSame('The risks', $data['weeks'][1]['label']);
        $this->assertSame('The risks', $data['chart'][1]['label']);
        $this->assertStringContainsString('action=generate', $data['generateurl']);
        $this->assertSame([2 => 'The risks'], manager::get_sequence_names($course, $design));

        // An empty column before the first activity is not reported as a gap.
        $messages = implode(' ', array_column(checker::check(manager::get_cards($design->id), 60), 'message'));
        $this->assertStringNotContainsString('is empty', $messages);

        // The activity lands in the existing section; only the missing sections are added.
        manager::save_card($design->id, (object) ['title' => 'b', 'type' => 'practice', 'duration' => 5, 'week' => 5]);
        $this->new_page();
        $result = course_generator::generate($course, $design);
        $this->assertSame([], $result['errors']);
        $this->assertCount(5, manager::get_course_sections($course));
        $names = [];
        foreach (get_fast_modinfo($course)->get_cms() as $cm) {
            $names[$cm->name] = $cm->sectionnum;
        }
        $this->assertEquals(['a' => 2, 'b' => 5], $names);
    }

    /**
     * Cards follow their section when it moves, and are set aside when it is deleted.
     */
    public function test_cards_follow_sections(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 3]);
        $design = manager::get_design($course);
        $id = manager::save_card($design->id, (object) ['title' => 'a', 'type' => 'practice', 'duration' => 5, 'week' => 1]);
        $sectionid = $DB->get_field('local_abcld_card', 'sectionid', ['id' => $id]);
        $this->assertNotEmpty($sectionid);

        if (method_exists('core_courseformat\local\sectionactions', 'move_after')) {
            $modinfo = get_fast_modinfo($course);
            \core_courseformat\formatactions::section($course)->move_after(
                $modinfo->get_section_info(1),
                $modinfo->get_section_info(3)
            );
        } else {
            move_section_to($course, 1, 3);
        }
        rebuild_course_cache($course->id, true);
        $card = manager::get_course_cards($course, $design)[0];
        $this->assertEquals(3, $card->week);
        $this->assertEquals($sectionid, $card->sectionid);

        course_delete_section($course, $DB->get_record('course_sections', ['id' => $sectionid]), true);
        rebuild_course_cache($course->id, true);
        $card = manager::get_course_cards($course, $design)[0];
        $this->assertEquals(3, $card->week);
        $this->assertEquals(0, $card->sectionid);
    }

    /**
     * Every available module is either created from its form defaults or reported with a link,
     * and a failure leaves nothing behind.
     */
    public function test_generate_any_available_module(): void {
        global $DB;
        $this->resetAfterTest();
        // A failed module is rolled back: PHPUnit must not wrap the test in its own transaction.
        $this->preventResetByRollback();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 1]);
        $design = manager::get_design($course);
        $options = activities::options($course);
        $this->assertArrayHasKey('quiz', $options);
        $this->assertArrayNotHasKey('subsection', $options);
        foreach (array_keys($options) as $module) {
            manager::save_card($design->id, (object) [
                'title' => 'Card ' . $module, 'type' => 'practice', 'duration' => 5, 'week' => 1,
                'activity' => $module, 'description' => 'Text']);
        }

        $this->new_page();
        $result = course_generator::generate($course, $design);
        $this->assertSame(0, $DB->count_records('course_modules', ['instance' => 0]));
        $created = [];
        foreach (get_fast_modinfo($course)->get_cms() as $cm) {
            $created[] = $cm->modname;
        }
        $failed = array_diff(array_keys($options), $created);
        fwrite(STDERR, "\nCREATED: " . implode(' ', $created) . "\nMANUAL: " . implode(' ', $failed) . "\n");
        $this->assertEquals(count($options), $result['created'] + $result['failed']);
        $this->assertEquals(count($created), $result['created']);
        $this->assertEquals(count($created), $DB->count_records('course_modules', ['course' => $course->id]));
        foreach (['page', 'forum', 'assign', 'quiz'] as $module) {
            $this->assertContains($module, $created);
        }
        foreach (['h5pactivity', 'scorm', 'url'] as $module) {
            if (isset($options[$module])) {
                $this->assertContains($module, $failed);
            }
        }
    }

    /**
     * With outcomes enabled, objectives become course outcomes linked to the generated activities.
     *
     * @covers \local_abcld\outcomes
     */
    public function test_objectives_become_outcomes(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->enableoutcomes = 1;
        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 1]);
        $design = manager::get_design($course);
        $data = ['title' => 'a', 'type' => 'production', 'duration' => 5, 'week' => 1, 'objective' => 'Spot a risk'];
        $id = manager::save_card($design->id, (object) $data);
        // Same objective on a second card: one outcome only.
        manager::save_card($design->id, (object) (['title' => 'b', 'objective' => 'spot a  risk'] + $data));
        $this->assertEquals(1, $DB->count_records('grade_outcomes', ['courseid' => $course->id]));

        // A reworded objective shared with another card creates a new outcome.
        manager::save_card($design->id, (object) (['id' => $id, 'objective' => 'Rank the risks'] + $data));
        $this->assertEquals(2, $DB->count_records('grade_outcomes', ['courseid' => $course->id]));
        // Rewording it again renames that outcome: nothing else uses it.
        manager::save_card($design->id, (object) (['id' => $id, 'objective' => 'Rank risks'] + $data));
        $this->assertEquals(2, $DB->count_records('grade_outcomes', ['courseid' => $course->id]));
        $outcomeid = $DB->get_field('local_abcld_card', 'outcomeid', ['id' => $id]);
        $this->assertSame('Rank risks', $DB->get_field('grade_outcomes', 'fullname', ['id' => $outcomeid]));

        $this->new_page();
        $result = course_generator::generate($course, $design);
        $this->assertSame([], $result['errors']);
        $linked = $DB->count_records_select('grade_items', 'courseid = ? AND outcomeid IS NOT NULL', [$course->id]);
        if ($DB->get_manager()->table_exists('grade_outcomes_modules')) {
            $linked += $DB->count_records('grade_outcomes_modules');
        }
        $this->assertEquals(2, $linked);
    }

    /**
     * Without outcomes on the site, nothing is created.
     *
     * @covers \local_abcld\outcomes
     */
    public function test_no_outcomes_when_disabled(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->enableoutcomes = 0;
        $design = manager::get_design($this->getDataGenerator()->create_course());
        manager::save_card($design->id, (object) [
            'title' => 'a', 'type' => 'practice', 'duration' => 5, 'week' => 1, 'objective' => 'x']);
        $this->assertEquals(0, $DB->count_records('grade_outcomes'));
    }

    /**
     * Changes made to the course outcomes come back into the cards.
     *
     * @covers \local_abcld\outcomes
     */
    public function test_outcomes_sync_back(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->enableoutcomes = 1;
        require_once($CFG->libdir . '/gradelib.php');
        $course = $this->getDataGenerator()->create_course();
        $design = manager::get_design($course);
        $data = (object) ['title' => 'a', 'type' => 'practice', 'duration' => 5, 'week' => 1, 'objective' => 'Old text'];
        $id = manager::save_card($design->id, $data);
        $outcomeid = $DB->get_field('local_abcld_card', 'outcomeid', ['id' => $id]);

        $outcome = \grade_outcome::fetch(['id' => $outcomeid]);
        $outcome->fullname = 'New text from Moodle';
        $outcome->update();
        $this->assertSame('New text from Moodle', manager::get_course_cards($course, $design)[0]->objective);
        $this->assertSame([], outcomes::uncovered($course, manager::get_cards($design->id)));

        // Deleting the outcome keeps the text and does not create it again.
        \grade_outcome::fetch(['id' => $outcomeid])->delete();
        $card = manager::get_course_cards($course, $design)[0];
        $this->assertSame('New text from Moodle', $card->objective);
        $this->assertEquals(0, $card->outcomeid);
        $this->assertSame(0, outcomes::sync_card($course, $id));
        $this->assertEquals(0, $DB->count_records('grade_outcomes', ['courseid' => $course->id]));
    }

    /**
     * Each learning type proposes its activities, as set on the site.
     *
     * @covers \local_abcld\activities
     */
    public function test_activities_by_type(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $options = activities::options($this->getDataGenerator()->create_course());
        unset_config('activities_practice', 'local_abcld');
        $practice = activities::suited('practice', $options);
        $this->assertContains('quiz', $practice);
        $this->assertNotContains('wiki', $practice);

        // The site setting wins, for the menu and for the automatic choice.
        set_config('activities_practice', 'wiki,nothere', 'local_abcld');
        unset_config('knownmodules', 'local_abcld');
        $this->assertSame(['wiki'], activities::suited('practice', $options));
        $card = (object) ['type' => 'practice', 'activity' => ''];
        $this->assertSame('wiki', activities::for_card($card, $options));
        set_config('activities_practice', '', 'local_abcld');
        $this->assertSame([], activities::suited('practice', $options));
        $this->assertSame('assign', activities::for_card($card, $options));

        // A module installed after the setting was saved is still proposed.
        set_config('knownmodules', implode(',', array_diff(array_keys($options), ['quiz'])), 'local_abcld');
        $this->assertSame(['quiz'], activities::suited('practice', $options));
    }

    /**
     * Each learning type puts forward its verbs, as set on the site.
     *
     * @covers \local_abcld\bloom
     */
    public function test_verbs_by_type(): void {
        $this->resetAfterTest();
        set_config('verbs_production', '', 'local_abcld');
        $all = array_merge(...array_values(array_map('array_values', array_values(bloom::options()))));
        foreach (types::ALL as $type) {
            // Every default verb belongs to a Bloom level.
            $this->assertNotEmpty(bloom::suited($type));
            $this->assertSame([], array_diff(bloom::suited($type), $all));
        }
        set_config('verbs_production', "Film, Write\nWrite,, Record", 'local_abcld');
        $this->assertSame(['Film', 'Write', 'Record'], bloom::suited('production'));
    }

    /**
     * Subsections are columns of their own, after their section, and receive their activities.
     *
     * @covers \local_abcld\manager
     * @covers \local_abcld\course_generator
     */
    public function test_subsections(): void {
        global $DB;
        if (!\core_component::get_component_directory('mod_subsection')) {
            $this->markTestSkipped('No subsections before Moodle 4.5.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        \core\plugininfo\mod::enable_plugin('subsection', 1);
        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 2]);
        $design = manager::get_design($course);
        $later = manager::save_card($design->id, (object) ['title' => 'in 2', 'type' => 'practice', 'duration' => 5,
            'week' => 2]);
        $this->getDataGenerator()->create_module('subsection', ['course' => $course->id, 'section' => 1, 'name' => 'Part A']);

        // Section 1, its subsection, then section 2: the card of section 2 moved to the third column.
        $columns = manager::get_course_sections($course);
        $this->assertCount(3, $columns);
        $this->assertSame('mod_subsection', $columns[2]->component);
        $this->assertStringContainsString('› Part A', manager::column_title($course, 2));
        $cards = manager::get_course_cards($course, $design);
        $this->assertEquals(3, $cards[0]->week);
        $this->assertEquals($later, $cards[0]->id);
        $this->assertSame([1], manager::get_divided_columns($course));

        $insub = manager::save_card($design->id, (object) ['title' => 'in A', 'type' => 'practice', 'duration' => 5,
            'week' => 2]);
        $new = manager::save_card($design->id, (object) ['title' => 'new', 'type' => 'practice', 'duration' => 5,
            'week' => 4]);
        $this->new_page();
        $result = course_generator::generate($course, $design);
        $this->assertSame([], $result['errors']);

        $columns = manager::get_course_sections($course);
        $this->assertCount(4, $columns);
        $this->assertEmpty($columns[4]->component);
        foreach ([$insub => 2, $later => 3, $new => 4] as $cardid => $column) {
            $card = manager::get_card($cardid, $design->id);
            $this->assertEquals($column, $card->week);
            $this->assertEquals($columns[$column]->id, $DB->get_field('course_modules', 'section', ['id' => $card->cmid]));
        }
    }

    /**
     * The activities already in the course become cards, once, and are not created again.
     *
     * @covers \local_abcld\course_importer
     */
    public function test_import_existing_activities(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 2]);
        $generator = $this->getDataGenerator();
        // The general section and text blocks are left alone.
        $generator->create_module('forum', ['course' => $course->id, 'section' => 0]);
        $generator->create_module('label', ['course' => $course->id, 'section' => 1]);
        $page = $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'Read me']);
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'section' => 2, 'name' => 'Check']);
        $design = manager::get_design($course);

        $this->assertSame(2, course_importer::import($course, $design));
        $cards = manager::get_course_cards($course, $design);
        $this->assertSame(['Read me', 'Check'], array_column($cards, 'title'));
        $this->assertSame(['acquisition', 'practice'], array_column($cards, 'type'));
        $this->assertEquals([1, 2], array_column($cards, 'week'));
        $this->assertEquals([$page->cmid, $quiz->cmid], array_column($cards, 'cmid'));

        // Again: nothing new, and generating does not duplicate the activities.
        $this->assertSame(0, course_importer::import($course, $design));
        $before = $DB->count_records('course_modules', ['course' => $course->id]);
        $this->new_page();
        $result = course_generator::generate($course, $design);
        $this->assertSame(2, $result['skipped']);
        $this->assertEquals($before, $DB->count_records('course_modules', ['course' => $course->id]));
    }

    /**
     * A generated assignment has the submission and feedback types of a manual one.
     *
     * @covers \local_abcld\course_generator
     */
    public function test_assignment_defaults(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 1]);
        $design = manager::get_design($course);
        manager::save_card($design->id, (object) ['title' => 'Essay', 'type' => 'production', 'activity' => 'assign',
            'duration' => 10, 'week' => 1]);
        $this->assertSame([], course_generator::generate($course, $design)['errors']);

        $assign = $DB->get_field('assign', 'id', ['course' => $course->id], MUST_EXIST);
        foreach (['assignsubmission' => 'file', 'assignfeedback' => 'comments'] as $subtype => $plugin) {
            $this->assertEquals(1, $DB->get_field(
                'assign_plugin_config',
                'value',
                ['assignment' => $assign, 'subtype' => $subtype, 'plugin' => $plugin, 'name' => 'enabled']
            ), $plugin);
        }
    }

    /**
     * Start a new page, as each web request does: activity forms set its course once.
     */
    protected function new_page(): void {
        global $PAGE;
        $PAGE = new \moodle_page();
    }
}
