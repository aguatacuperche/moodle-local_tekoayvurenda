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

/**
 * The daily copy of every library.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_tekoayvurenda\task;

/**
 * Every night, a copy of everything each entity holds, in open formats, for the library staff to download.
 */
class make_copies extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('taskmakecopies', 'local_tekoayvurenda');
    }

    /**
     * Runs it.
     */
    public function execute(): void {
        global $DB;
        \local_tekoayvurenda\local\covers::forget_drafts();
        \local_tekoayvurenda\local\relay::forget();
        \local_tekoayvurenda\local\practice::sweep();
        foreach ($DB->get_fieldset_select('local_tekoayvurenda_entity', 'id', '1 = 1') as $entityid) {
            if (\local_tekoayvurenda\local\practice::is((int) $entityid)) {
                continue;
            }
            // What goes wrong with one centre does not leave the others without their copy.
            try {
                $file = \local_tekoayvurenda\local\copies::make((int) $entityid);
                mtrace('Ayvurenda: copy of entity ' . $entityid . ': ' . $file->get_filename() . ' (' .
                    $file->get_filesize() . ' bytes)');
                // And out of the server, encrypted, where the centre chose.
                $out = \local_tekoayvurenda\local\offsite::send((int) $entityid, $file);
                \local_tekoayvurenda\local\filecopy::night((int) $entityid);
                if ($out['sent'] || $out['failed']) {
                    mtrace('Ayvurenda: sent to ' . $out['sent'] . ' places' . ($out['failed'] ? ', failed: ' .
                        implode(', ', $out['failed']) : ''));
                }
            } catch (\Throwable $e) {
                mtrace('Ayvurenda: entity ' . $entityid . ': ' . get_class($e));
            }
        }
        \local_tekoayvurenda\local\filecopy::sweep_temp();
        \local_tekoayvurenda\local\cardprint::sweep();
    }
}
