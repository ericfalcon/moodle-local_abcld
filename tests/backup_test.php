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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests for the backup and restore of the storyboard.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_local_abcld_plugin
 * @covers     \restore_local_abcld_plugin
 */
final class backup_test extends \advanced_testcase {
    /**
     * Back up a course.
     *
     * @param int $courseid
     * @return string Backup id.
     */
    private function backup(int $courseid): string {
        global $USER;
        $controller = new \backup_controller(
            \backup::TYPE_1COURSE,
            $courseid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $controller->execute_plan();
        $backupid = $controller->get_backupid();
        $controller->destroy();
        return $backupid;
    }

    /**
     * Restore a backup into a course.
     *
     * @param string $backupid
     * @param int $courseid
     * @param int $target
     */
    private function restore(string $backupid, int $courseid, int $target): void {
        global $USER;
        $controller = new \restore_controller(
            $backupid,
            $courseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            $target
        );
        $this->assertTrue($controller->execute_precheck());
        $controller->execute_plan();
        $controller->destroy();
    }

    /**
     * Cards follow the course into a copy, with its sections, activities and outcomes.
     */
    public function test_backup_and_restore(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->enableoutcomes = 1;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;

        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 3]);
        $design = manager::get_design($course);
        manager::save_card($design->id, (object) [
            'title' => 'Quiz', 'type' => 'practice', 'duration' => 15, 'week' => 2, 'objective' => 'Spot risks']);
        manager::save_card($design->id, (object) [
            'title' => 'Later', 'type' => 'discussion', 'duration' => 5, 'week' => 5]);
        $this->new_page();
        course_generator::generate($course, $design);

        $backupid = $this->backup($course->id);
        $newid = \restore_dbops::create_new_course('Copy', 'copy', $course->category);
        $this->restore($backupid, $newid, \backup::TARGET_NEW_COURSE);

        $copy = get_course($newid);
        $newdesign = $DB->get_record('local_abcld_design', ['courseid' => $newid], '*', MUST_EXIST);
        $cards = manager::get_course_cards($copy, $newdesign);
        $this->assertSame(['Quiz', 'Later'], array_column($cards, 'title'));
        $sections = manager::get_course_sections($copy);
        $this->assertEquals($sections[2]->id, $cards[0]->sectionid);
        $this->assertEquals($sections[5]->id, $cards[1]->sectionid);
        foreach ($cards as $card) {
            $this->assertEquals($newid, $DB->get_field('course_modules', 'course', ['id' => $card->cmid]));
        }
        $this->assertEquals($newid, $DB->get_field('grade_outcomes', 'courseid', ['id' => $cards[0]->outcomeid]));
        $this->assertSame('Spot risks', $cards[0]->objective);

        // Restoring again into the same course does not duplicate cards.
        $this->restore($this->backup($course->id), $newid, \backup::TARGET_EXISTING_ADDING);
        $this->assertCount(2, manager::get_cards($newdesign->id));
    }

    /**
     * A card of a subsection follows it into the copy.
     */
    public function test_subsection_cards(): void {
        global $CFG, $DB;
        if (!\core_component::get_component_directory('mod_subsection')) {
            $this->markTestSkipped('No subsections before Moodle 4.5.');
        }
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        \core\plugininfo\mod::enable_plugin('subsection', 1);
        $course = $this->getDataGenerator()->create_course(['format' => 'topics', 'numsections' => 2]);
        $this->getDataGenerator()->create_module('subsection', ['course' => $course->id, 'section' => 1, 'name' => 'Part A']);
        $design = manager::get_design($course);
        manager::save_card($design->id, (object) ['title' => 'in A', 'type' => 'practice', 'duration' => 5, 'week' => 2]);

        $newid = \restore_dbops::create_new_course('Copy', 'copy', $course->category);
        $this->restore($this->backup($course->id), $newid, \backup::TARGET_NEW_COURSE);

        $copy = get_course($newid);
        $newdesign = $DB->get_record('local_abcld_design', ['courseid' => $newid], '*', MUST_EXIST);
        $card = manager::get_course_cards($copy, $newdesign)[0];
        $this->assertEquals(2, $card->week);
        $this->assertEquals(manager::get_course_sections($copy)[2]->id, $card->sectionid);
        $this->assertSame('mod_subsection', manager::get_course_sections($copy)[2]->component);
    }

    /**
     * Start a new page, as each web request does: activity forms set its course once.
     */
    protected function new_page(): void {
        global $PAGE;
        $PAGE = new \moodle_page();
    }
}
