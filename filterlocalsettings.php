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
 * Local settings form for the Panopto filter.
 *
 * @package    filter_panopto
 * @copyright  2026 Panopto
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use filter_panopto\text_filter;

/**
 * Per-context settings form for the Panopto filter.
 *
 * Allows overriding the embedonsubmissionspage setting at category, course, or assignment level.
 * Non-assignment activity contexts show an informational notice instead of the setting.
 *
 * @package    filter_panopto
 * @copyright  2026 Panopto
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class panopto_filter_local_settings_form extends filter_local_settings_form {
    /**
     * Define the form, showing only an informational notice on non-assignment activities.
     *
     * @return void
     */
    public function definition() {
        if ($this->applies_to_context()) {
            parent::definition();
            return;
        }

        $mform = $this->_form;
        $mform->addElement(
            'html',
            html_writer::div(
                get_string('noactivitylocalsettings', 'filter_panopto'),
                'alert alert-info',
                ['role' => 'status']
            )
        );

        $mform->addElement('hidden', 'contextid');
        $mform->setType('contextid', PARAM_INT);
        $mform->setDefault('contextid', $this->context->id);

        $mform->addElement('hidden', 'filter');
        $mform->setType('filter', PARAM_SAFEPATH);
        $mform->setDefault('filter', $this->filter);

        $mform->addElement('cancel', 'cancel', get_string('back'));
    }

    /**
     * Add the local settings controls for applicable contexts.
     *
     * @param MoodleQuickForm $mform the form being built
     * @return void
     */
    protected function definition_inner($mform) {
        $inherited = text_filter::get_inherited_embed_on_submissions_page($this->context);
        $defaultlabel = get_string('defaultx', 'filters', get_string($inherited ? 'yes' : 'no'));

        $options = [
            '' => $defaultlabel,
            '1' => get_string('yes'),
            '0' => get_string('no'),
        ];

        $mform->addElement(
            'select',
            'embedonsubmissionspage',
            get_string('embedonsubmissionspage', 'filter_panopto'),
            $options
        );
        $mform->setDefault('embedonsubmissionspage', '');
        $mform->addHelpButton('embedonsubmissionspage', 'embedonsubmissionspage', 'filter_panopto');
    }

    /**
     * Save or unset the embedonsubmissionspage local setting for applicable contexts.
     *
     * Overridden so only the supported setting is written and submitbutton is not stored in
     * filter_config.
     *
     * @param stdClass $data the submitted form data
     * @return void
     */
    public function save_changes($data) {
        if (!$this->applies_to_context()) {
            return;
        }

        $value = $data->embedonsubmissionspage ?? '';
        if ($value === '0' || $value === '1') {
            filter_set_local_config($this->filter, $this->context->id, 'embedonsubmissionspage', $value);
        } else {
            filter_unset_local_config($this->filter, $this->context->id, 'embedonsubmissionspage');
        }
    }

    /**
     * Whether this filter's local setting applies to the current context.
     *
     * Category, course, and assignment module contexts can override embedonsubmissionspage;
     * other activity modules cannot.
     *
     * @return bool
     */
    private function applies_to_context(): bool {
        if ($this->context->contextlevel != CONTEXT_MODULE) {
            return true;
        }

        $cm = get_coursemodule_from_id('', $this->context->instanceid);

        return $cm && $cm->modname === 'assign';
    }
}
