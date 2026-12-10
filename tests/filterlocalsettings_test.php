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
 * Unit tests for the Panopto filter local settings form.
 *
 * @package    filter_panopto
 * @copyright  2026 Panopto
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace filter_panopto;

/**
 * Unit tests for the Panopto filter local settings form.
 *
 * @package    filter_panopto
 * @category   test
 * @copyright  2026 Panopto
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \panopto_filter_local_settings_form
 */
final class filterlocalsettings_test extends \advanced_testcase {
    /**
     * Load filterlib and the local settings form class.
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;

        parent::setUp();
        $this->resetAfterTest();

        require_once($CFG->libdir . '/filterlib.php');
        require_once($CFG->dirroot . '/filter/panopto/filterlocalsettings.php');
    }

    /**
     * Instantiate the local settings form for a context.
     *
     * @param \core\context $context context being configured
     * @return \panopto_filter_local_settings_form
     */
    private function create_form(\core\context $context): \panopto_filter_local_settings_form {
        global $CFG;

        return new \panopto_filter_local_settings_form(
            $CFG->wwwroot . '/filter/manage.php',
            'panopto',
            $context
        );
    }

    /**
     * Course and assignment contexts show the embedonsubmissionspage select with the inherited default.
     */
    public function test_course_and_assignment_contexts_show_setting_with_inherited_default(): void {
        $course = $this->getDataGenerator()->create_course();
        $assign = $this->getDataGenerator()->create_module('assign', ['course' => $course->id]);
        $coursecontext = \context_course::instance($course->id);
        $assigncontext = \context_module::instance($assign->cmid);

        // Site default off: course form shows Default (No).
        $coursehtml = $this->create_form($coursecontext)->render();
        $this->assertStringContainsString('name="embedonsubmissionspage"', $coursehtml);
        $this->assertStringContainsString(get_string('defaultx', 'filters', get_string('no')), $coursehtml);

        // Course override on: assignment form shows Default (Yes) inherited from the course.
        filter_set_local_config('panopto', $coursecontext->id, 'embedonsubmissionspage', '1');
        $assignhtml = $this->create_form($assigncontext)->render();
        $this->assertStringContainsString('name="embedonsubmissionspage"', $assignhtml);
        $this->assertStringContainsString(get_string('defaultx', 'filters', get_string('yes')), $assignhtml);
    }

    /**
     * Saving writes only embedonsubmissionspage and unsets it when reset to the default.
     */
    public function test_save_changes_stores_only_supported_setting_and_unsets_default(): void {
        $course = $this->getDataGenerator()->create_course();
        $coursecontext = \context_course::instance($course->id);
        $form = $this->create_form($coursecontext);

        $form->save_changes((object) [
            'embedonsubmissionspage' => '1',
            'submitbutton' => 'Save changes',
        ]);
        $this->assertSame(['embedonsubmissionspage' => '1'], filter_get_local_config('panopto', $coursecontext->id));

        $form->save_changes((object) [
            'embedonsubmissionspage' => '0',
            'submitbutton' => 'Save changes',
        ]);
        $this->assertSame(['embedonsubmissionspage' => '0'], filter_get_local_config('panopto', $coursecontext->id));

        $form->save_changes((object) [
            'embedonsubmissionspage' => '',
            'submitbutton' => 'Save changes',
        ]);
        $this->assertSame([], filter_get_local_config('panopto', $coursecontext->id));
    }

    /**
     * Non-assignment activities show an informational notice and ignore save attempts.
     */
    public function test_non_assignment_activity_shows_notice_and_ignores_saves(): void {
        $course = $this->getDataGenerator()->create_course();
        $forum = $this->getDataGenerator()->create_module('forum', ['course' => $course->id]);
        $forumcontext = \context_module::instance($forum->cmid);

        $form = $this->create_form($forumcontext);
        $html = $form->render();

        $this->assertStringContainsString(get_string('noactivitylocalsettings', 'filter_panopto'), $html);
        $this->assertStringNotContainsString('name="embedonsubmissionspage"', $html);
        $this->assertStringNotContainsString('name="submitbutton"', $html);

        $form->save_changes((object) ['embedonsubmissionspage' => '1']);
        $this->assertSame([], filter_get_local_config('panopto', $forumcontext->id));
    }
}
