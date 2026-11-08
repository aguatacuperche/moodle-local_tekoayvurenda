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
 * The tutor of each group this school year.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tekoayvurenda\local\access;
use local_tekoayvurenda\local\catalogue;
use local_tekoayvurenda\local\shell;
use local_tekoayvurenda\local\tutors;
use local_tekoayvurenda\local\years;

require(__DIR__ . '/../../config.php');

$ref = \local_tekoayvurenda\local\shell::library_ref();
require_login(null, false);
$library = catalogue::library($ref);
$context = access::context($library);
shell::require('local/tekoayvurenda:manage', $library);
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/tekoayvurenda/tutors.php', ['library' => $ref] +
    (optional_param('help', 0, PARAM_BOOL) ? ['help' => 1] : [])));

if (!$library) {
    throw new moodle_exception('nolibrary', 'local_tekoayvurenda');
}
$str = fn(string $key, $a = null) => get_string($key, 'local_tekoayvurenda', $a);
$year = years::around((int) $library->entityid, time());
$notice = '';
if (data_submitted() && confirm_sesskey()) {
    $picked = optional_param_array('tutor', [], PARAM_INT);
    $names = optional_param_array('group', [], PARAM_TEXT);
    $candidates = tutors::candidates((int) $library->entityid);
    $saved = $DB->get_records_menu('local_tekoayvurenda_tutor', ['yearid' => $year->id], '', 'groupname, userid');
    foreach ($names as $index => $group) {
        $userid = (int) ($picked[$index] ?? 0);
        // What did not change is not touched: a tutor who is no longer a reader stays until someone chooses another.
        if ($userid === (int) ($saved[$group] ?? 0)) {
            continue;
        }
        if ($userid === 0 || isset($candidates[$userid])) {
            tutors::set((int) $year->id, $group, $userid);
        }
    }
    $notice = $str('sourcessaved');
}
$candidates = tutors::candidates((int) $library->entityid);
$stages = [];
$with = 0;
$all = 0;
foreach (tutors::groups((int) $library->entityid, (int) $year->id) as $index => $row) {
    $options = [['value' => 0, 'label' => $str('tutornone'), 'selected' => !$row['userid']]];
    foreach ($candidates as $userid => $name) {
        $options[] = ['value' => $userid, 'label' => $name, 'selected' => $userid === $row['userid']];
    }
    // The tutor it has, even if they are no longer among the readers who can be chosen: said, and kept.
    if ($row['userid'] && !isset($candidates[$row['userid']])) {
        $user = core_user::get_user((int) $row['userid']);
        $options[] = ['value' => (int) $row['userid'], 'selected' => true,
            'label' => $str('tutorgone', $user ? fullname($user) : '')];
    }
    $all++;
    $with += $row['userid'] ? 1 : 0;
    $stage = (string) ($row['stage'] ?? '');
    $stages[$stage] = $stages[$stage] ?? ['stage' => $stage, 'rows' => []];
    $stages[$stage]['rows'][] = ['index' => $index, 'group' => $row['group'], 'options' => $options, 'proposed' => $row['proposed'],
        'hastutor' => (bool) $row['userid']];
}
$data = [
    'heading' => $str('tutorsheading', $year->name),
    'intro' => $str('tutorsintro'),
    'notice' => $notice,
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'stages' => array_values($stages),
    'hasrows' => (bool) $stages,
    'summary' => $all ? $str('tutorssummary', (object) ['with' => $with, 'all' => $all]) : '',
    'empty' => $str('readersempty'),
    'proposedlabel' => $str('tutorproposed'),
    'save' => $str('sourcessave'),
    'nocandidates' => $candidates ? '' : $str('tutornocandidates'),
];
$readersurl = (new moodle_url('/local/tekoayvurenda/readers.php', ['library' => $library->slug]))->out(false);
shell::output(
    $data['heading'],
    $OUTPUT->render_from_template('local_tekoayvurenda/tutors', $data),
    $library,
    '',
    ['search' => false, 'nav' => optional_param('help', 0, PARAM_BOOL) ? [] : [['url' => $readersurl, 'label' => $str('readers')],
        ['url' => (new moodle_url('/local/tekoayvurenda/help.php', ['library' => $library->slug, 'piece' => 'tutors']))
            ->out(false), 'label' => $str('helpnav')]]]
);
