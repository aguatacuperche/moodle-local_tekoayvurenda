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
 * The library one visits: its hall and its rooms, painted, with its own corners, books and characters in them.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tekoayvurenda\local\access;
use local_tekoayvurenda\local\catalogue;
use local_tekoayvurenda\local\shell;
use local_tekoayvurenda\local\visit;
use local_tekoayvurenda\local\window;

require(__DIR__ . '/../../config.php');

$ref = \local_tekoayvurenda\local\shell::library_ref();
$room = optional_param('room', '', PARAM_ALPHANUMEXT);
$library = catalogue::library($ref);
// Without a room, the hall of the centre's skin.
$room = $room !== '' || !$library ? $room : visit::hall((int) $library->entityid);
// Whoever is not of the library visits it only where its window shows the catalogue, as with the shelves.
$public = $library && window::catalogue_open($library)
    && (!isloggedin() || isguestuser() || !access::can('local/tekoayvurenda:view', $library));
if (!$public) {
    require_login(null, false);
    $context = access::context($library);
    shell::require('local/tekoayvurenda:view', $library);
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/tekoayvurenda/visit.php', ['library' => $ref]));
$str = fn(string $key, $a = null) => get_string($key, 'local_tekoayvurenda', $a);
if (!$library) {
    shell::missing($str('visitnone'));
}
// A turn of the game of the hall (placing the new books) or of a room (the hidden book).
$turn = max(0, optional_param($room === visit::hall((int) $library->entityid) ? 'sort' : 'hunt', 0, PARAM_INT));
$data = visit::page($library, $room, $public, null, $turn);
if (!$data) {
    shell::missing($str('visitnone'), $library);
}
foreach (
    ['visitplaces', 'visitsound', 'visitvolume', 'visitpanleft', 'visitpanright', 'visitclose', 'searchlabel', 'searchplaceholder',
        'searchbutton', 'huntplay', 'huntshelf', 'huntrecord', 'huntagain', 'huntlens', 'sortplay', 'sortwhich', 'sortdone',
        'sortdonehint', 'sortagain', 'visitloading', 'visitloadingnight'] as $key
) {
    $data[$key] = $str($key);
}
shell::output($data['title'], $OUTPUT->render_from_template('local_tekoayvurenda/visit', $data), $library, '', [
    'search' => false,
    'scripts' => array_merge(['visit'], $data['hunt'] ? ['hunt'] : [], $data['sort'] ? ['shelve'] : []),
]);
