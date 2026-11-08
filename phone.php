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
 * The phone as a reader: what its camera reads goes to the desk or the adding screen open on a computer.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tekoayvurenda\local\access;
use local_tekoayvurenda\local\catalogue;
use local_tekoayvurenda\local\shell;

require(__DIR__ . '/../../config.php');

$ref = \local_tekoayvurenda\local\shell::library_ref();
require_login(null, false);
$library = catalogue::library($ref);
if (!access::can('local/tekoayvurenda:desk', $library)) {
    shell::require('local/tekoayvurenda:catalogue', $library);
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/tekoayvurenda/phone.php', ['library' => $ref]));

if (!$library) {
    throw new moodle_exception('nolibrary', 'local_tekoayvurenda');
}
$str = fn(string $key, $a = null) => get_string($key, 'local_tekoayvurenda', $a);
$main = '<section class="ayv-phone">
<h1 class="ayv-results-title">' . s($str('phonetitle')) . '</h1>
<p>' . s($str('phoneintro')) . '</p>
<p><button type="button" id="ayv-phone-open" class="ayv-button ayv-phone-open">' . s($str('camerabutton')) . '</button></p>
<ol id="ayv-phone-log" class="ayv-log" aria-live="polite"></ol>
</section>';
$strings = [];
foreach (
    ['cameratitle', 'camerahint', 'cameraclose', 'cameranone', 'camerastarting', 'cameraread', 'phonesent',
        'phonefailed', 'cameranotsecure'] as $key
) {
    $strings[$key] = $str($key);
}
shell::output($str('phonetitle'), $main, $library, '', [
    'search' => false,
    'scripts' => ['camera', 'phone'],
    'config' => [
        'relayurl' => (new moodle_url('/local/tekoayvurenda/relay_ajax.php'))->out(false),
        'zxing' => (new moodle_url('/local/tekoayvurenda/app/zxing/zxing.min.js'))->out(false),
        'sesskey' => sesskey(),
        'strings' => $strings,
    ],
]);
