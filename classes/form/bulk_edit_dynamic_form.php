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

namespace local_delegateaccount\form;

use context;
use context_system;
use core_form\dynamic_form;
use local_delegateaccount\manager;
use local_delegateaccount\permission;
use moodle_url;

/**
 * Dynamic form for applying one lifecycle period to selected delegations.
 *
 * @package    local_delegateaccount
 * @author     Hector Arrechea <hectorlazaroarrechea@gmail.com>
 * @copyright  2026 Didactika.org
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class bulk_edit_dynamic_form extends dynamic_form {
    use lifecycle_fields;

    /**
     * Defines the lifecycle fields and the hidden selection: the authorised user (zero for any) and the delegation ids.
     */
    protected function definition() {
        $mform = $this->_form;
        $this->add_lifecycle_fields($mform);

        $mform->addElement('hidden', 'realuserid');
        $mform->setType('realuserid', PARAM_INT);
        $mform->addElement('hidden', 'delegationids');
        $mform->setType('delegationids', PARAM_SEQUENCE);
    }

    /**
     * Validates the common period selected for all records.
     *
     * @param array $data Submitted values.
     * @param array $files Submitted files.
     * @return array Validation errors.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files) + $this->get_lifecycle_errors($data);
        if (empty($data['delegationids'])) {
            $errors['delegationids'] = get_string('noselected', 'core');
        } else {
            $ids = explode(',', $data['delegationids']);
            if ($bulkerror = manager::get_bulk_operation_error(count($ids))) {
                $errors['timeend'] = $bulkerror;
            }
        }
        return $errors;
    }

    /**
     * Returns the system context.
     *
     * @return context System context.
     */
    protected function get_context_for_dynamic_submission(): context {
        return context_system::instance();
    }

    /**
     * Requires the update action, as {@see permission::has()} resolves it.
     *
     * @throws \required_capability_exception When the current user may not update delegations.
     */
    protected function check_access_for_dynamic_submission(): void {
        permission::require_action(permission::UPDATE);
    }

    /**
     * Applies the common lifecycle settings atomically.
     *
     * @return array Submission result consumed by the screen that opened the form.
     */
    public function process_dynamic_submission(): array {
        $data = $this->get_data();
        $notificationmode = $this->get_notification_mode($data);
        $ids = array_map('intval', explode(',', $data->delegationids));
        try {
            $updatedcount = manager::update_delegations(
                $ids,
                (int)$data->realuserid,
                (int)$data->timestart,
                (int)$data->timeend,
                $notificationmode
            );

            $message = $updatedcount === 1
                ? get_string('delegation_updated_success', 'local_delegateaccount')
                : get_string('delegations_updated_success', 'local_delegateaccount', $updatedcount);

            // The screen that opened the form shows the result and refreshes its list.
            return ['updatedcount' => $updatedcount, 'type' => 'success', 'message' => $message];
        } catch (\moodle_exception $e) {
            return ['updatedcount' => 0, 'type' => 'danger', 'message' => $e->getMessage()];
        }
    }

    /**
     * Loads defaults from the first selected active delegation.
     */
    public function set_data_for_dynamic_submission(): void {
        global $DB;

        $delegationids = $this->optional_param('delegationids', '', PARAM_SEQUENCE);
        $realuserid = $this->optional_param('realuserid', 0, PARAM_INT);
        $ids = array_filter(array_map('intval', explode(',', $delegationids)));
        $firstid = reset($ids) ?: 0;
        // Zero is a selection from the list of every delegation, which can belong to several people.
        $conditions = ['id' => $firstid, 'activekey' => 0] + ($realuserid > 0 ? ['realuserid' => $realuserid] : []);
        $record = $DB->get_record('local_delegateaccount', $conditions, '*', MUST_EXIST);
        $record->realuserid = $realuserid;
        $record->delegationids = implode(',', $ids);
        $this->set_data($record);
    }

    /**
     * Returns the selected user's delegation page.
     *
     * @return moodle_url Delegation page URL.
     */
    protected function get_page_url_for_dynamic_submission(): moodle_url {
        $realuserid = $this->optional_param('realuserid', 0, PARAM_INT);
        if ($realuserid === 0) {
            return new moodle_url('/local/delegateaccount/pages/manage.php', ['tab' => 'delegations']);
        }

        return new moodle_url('/local/delegateaccount/pages/delegations.php', ['realuserid' => $realuserid]);
    }
}
