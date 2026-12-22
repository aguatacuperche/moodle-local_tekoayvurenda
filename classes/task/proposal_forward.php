<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

// Copied from Marandu by kit/proponer: do not edit it here.

namespace local_tekoayvurenda\task;

use local_tekoayvurenda\local\proposals;

/**
 * A suggestion passed to the developers goes to the receiver, a few seconds after it was passed: the time to undo. If the
 * receiver does not take it now, the hourly round tries again.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class proposal_forward extends \core\task\adhoc_task {
    /**
     * Does it.
     */
    public function execute() {
        $id = (int)($this->get_custom_data()->id ?? 0);
        mtrace('Suggestion ' . $id . ' to the receiver: ' . (proposals::push($id) ?: 'not waiting'));
    }
}
