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
 * The reviews readers sent, waiting for the library: each published or not with a touch.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tekoayvurenda\local\access;
use local_tekoayvurenda\local\catalogue;
use local_tekoayvurenda\local\reviews;
use local_tekoayvurenda\local\shell;
use local_tekoayvurenda\local\zones;

require(__DIR__ . '/../../config.php');

$ref = \local_tekoayvurenda\local\shell::library_ref();
require_login(null, false);
$library = catalogue::library($ref);
$context = access::context($library);
shell::require('local/tekoayvurenda:desk', $library);
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/tekoayvurenda/reviews.php', ['library' => $ref] +
    (optional_param('help', 0, PARAM_BOOL) ? ['help' => 1] : [])));

if (!$library) {
    throw new moodle_exception('invalidparameter', 'debug');
}
$str = fn(string $key, $a = null) => get_string($key, 'local_tekoayvurenda', $a);

if (data_submitted() && confirm_sesskey()) {
    $publish = required_param('do', PARAM_ALPHA) === 'publish';
    reviews::decide(required_param('review', PARAM_INT), (int) $library->entityid, $publish, (int) $USER->id);
    redirect(new moodle_url($PAGE->url, ['done' => $publish ? 'published' : 'declined']));
}
$done = optional_param('done', '', PARAM_ALPHA);

$items = array_map(fn($r) => [
    'id' => (int) $r->id,
    'title' => format_string($r->title, true, ['escape' => false]),
    'url' => (new moodle_url('/local/tekoayvurenda/record.php', ['library' => $library->slug, 'id' => $r->recordid]))
        ->out(false),
    'text' => $r->text,
    'who' => $r->who,
    'forlittle' => $r->forlittle ? $str('reviewforlittleflag') : '',
    'drawing' => $r->drawing,
    'voice' => $r->voice,
    'voicelabel' => $str('reviewvoiceof', $r->who),
    'drawingalt' => $str('reviewdrawingof', $r->who),
    'when' => zones::date((int) $r->timemodified, 'strftimedateshort', $library),
], reviews::pending((int) $library->entityid));

shell::output($str('reviewstitle'), $OUTPUT->render_from_template('local_tekoayvurenda/reviews', [
    'heading' => $str('reviewstitle'),
    'intro' => $str('reviewsintro'),
    'notice' => in_array($done, ['published', 'declined'], true) ? $str('reviews' . $done) : '',
    'items' => $items,
    'hasitems' => (bool) $items,
    'empty' => $str('reviewsempty'),
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'publish' => $str('reviewspublish'),
    'decline' => $str('reviewsdecline'),
]), $library, '', [
    'search' => false,
    'nav' => optional_param('help', 0, PARAM_BOOL) ? [] : [['url' => (new moodle_url(
        '/local/tekoayvurenda/help.php',
        ['library' => $library->slug, 'piece' => 'reviews']
    ))->out(false), 'label' => $str('helpnav')]],
]);
