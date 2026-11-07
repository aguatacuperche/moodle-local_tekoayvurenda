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
 * The school year: what its beginning asks, its end, last year in numbers and the day it starts.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tekoayvurenda\local\access;
use local_tekoayvurenda\local\catalogue;
use local_tekoayvurenda\local\plans;
use local_tekoayvurenda\local\shell;
use local_tekoayvurenda\local\sources\cohorts;
use local_tekoayvurenda\local\year_change;
use local_tekoayvurenda\local\zones;

require(__DIR__ . '/../../config.php');

$ref = required_param('library', PARAM_ALPHANUMEXT);
require_login(null, false);
$library = catalogue::library($ref);
$context = access::context($library);
shell::require('local/tekoayvurenda:manage', $library);
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/tekoayvurenda/year.php', ['library' => $ref]));

if (!$library) {
    throw new moodle_exception('nolibrary', 'local_tekoayvurenda');
}
$entityid = (int) $library->entityid;
$str = \local_tekoayvurenda\local\skins::speaker($library ?? null);
$notice = '';
if (data_submitted() && confirm_sesskey()) {
    $action = optional_param('do', '', PARAM_ALPHA);
    if ($action === 'sync') {
        $stats = cohorts::sync($entityid, null, true);
        $notice = $str('yearsynced', (object) $stats) . plans::left_out($stats);
    } else if ($action === 'closedadd') {
        $ok = \local_tekoayvurenda\local\closures::add(
            $entityid,
            optional_param('from', '', PARAM_RAW_TRIMMED),
            optional_param('to', '', PARAM_RAW_TRIMMED),
            optional_param('label', '', PARAM_TEXT)
        );
        $notice = $str($ok ? 'closuresadded' : 'closuresbad', \local_tekoayvurenda\local\closures::LONGEST);
    } else if ($action === 'closedremove') {
        \local_tekoayvurenda\local\closures::remove(
            $entityid,
            optional_param('from', '', PARAM_RAW_TRIMMED),
            optional_param('to', '', PARAM_RAW_TRIMMED)
        );
        $notice = $str('closuresremoved');
    } else if ($action === 'lastday') {
        $day = optional_param('clear', 0, PARAM_BOOL) ? '' : optional_param('lastday', '', PARAM_RAW_TRIMMED);
        $ok = \local_tekoayvurenda\local\closures::set_last_day($entityid, $day);
        $notice = $str(!$ok ? 'yearbadday' : ($day === '' ? 'lastdaygone' : 'lastdaysaved'));
    } else if ($action === 'remindall') {
        // The end of the course: everyone with a book of a reading library out is told, and each class's tutor.
        $classes = !\local_tekoayvurenda\local\skins::no_classes($entityid);
        foreach (catalogue::libraries() as $one) {
            if (
                (int) $one->entityid !== $entityid || \local_tekoayvurenda\local\bank::is($one)
                    || !\local_tekoayvurenda\local\bankround::holders($one)
            ) {
                continue;
            }
            \local_tekoayvurenda\local\bankround::queue_reminder($one, 'readers', time());
            if ($classes) {
                \local_tekoayvurenda\local\bankround::queue_reminder($one, 'tutors', time());
            }
        }
        $notice = $str('bankroundremindqueued');
    } else if ($action === 'start') {
        $ok = year_change::set_start($entityid, optional_param('month', 0, PARAM_INT), optional_param('day', 0, PARAM_INT));
        $notice = $str($ok ? 'sourcessaved' : 'yearbadday');
    }
}
$status = year_change::status($entityid);
$year = $status['year'];
$url = fn(string $page, array $params = []) => (new moodle_url(
    '/local/tekoayvurenda/' . $page,
    ['library' => $library->slug] + $params
))->out(false);
$date = fn(int $time) => zones::date($time, 'strftimedate', $library);

$cards = [
    ['number' => $status['groups'], 'label' => $str('yeargroups', $status['members']), 'url' => $url('readers.php')],
    ['number' => $status['tutors'] . ' / ' . $status['groups'], 'label' => $str('yeartutors'), 'url' => $url('tutors.php'),
        'late' => $status['notutor'] > 0],
    ['number' => $status['out'], 'label' => $str('yearout'), 'url' => $url('late.php', ['all' => 1])],
];
if (\local_tekoayvurenda\local\skins::no_classes((int) $library->entityid)) {
    $cards = array_slice($cards, 2);
}
if ($status['left']) {
    $cards[] = ['number' => count($status['left']), 'label' => $str('yearleft'), 'url' => '#ayv-left', 'late' => true];
}
$last = null;
if ($status['last']) {
    $l = $status['last'];
    $last = [
        'heading' => $str('yearlast', $l['name']),
        'total' => $str('yearlasttotal', (object) ['loans' => $l['loans'], 'borrowers' => $l['borrowers'],
            'members' => $l['members']]),
        'groups' => array_map(fn($g) => ['group' => $g['group'], 'line' => $str('yearlastgroup', (object) $g),
            'share' => $g['members'] ? round(100 * $g['borrowers'] / $g['members']) : 0], $l['groups']),
    ];
}
[$month, $day] = array_map('intval', explode('-', (string) ($DB->get_field(
    'local_tekoayvurenda_entity',
    'yearstart',
    ['id' => $entityid]
) ?: '09-01')));
$days = [];
for ($d = 1; $d <= 31; $d++) {
    $days[] = ['value' => $d, 'label' => $d, 'selected' => $d === $day];
}
$months = [];
for ($m = 1; $m <= 12; $m++) {
    $months[] = ['value' => $m, 'label' => userdate(make_timestamp(2001, $m, 15, 12), '%B'), 'selected' => $m === $month];
}
// The days the centre is closed: what is to come first, and what passed, faded.
$today = zones::date(time(), '%Y-%m-%d', $library);
$closures = array_map(function ($range) use ($library, $str, $today) {
    $day = fn(string $d) => zones::date(
        (new DateTimeImmutable($d . ' 12:00', zones::of($library)))->getTimestamp(),
        'strftimedate',
        $library
    );
    return $range + [
        'name' => $range['label'] !== '' ? $range['label'] : $str('closuresnoname'),
        'when' => $range['from'] === $range['to'] ? $day($range['from'])
            : $str('closuresrange', (object) ['from' => $day($range['from']), 'to' => $day($range['to'])]),
        'past' => $range['to'] < $today,
    ];
}, \local_tekoayvurenda\local\closures::of($entityid));
$data = [
    'heading' => $str('yearheading', $year->name),
    'closures' => $closures,
    'hasclosures' => (bool) $closures,
    'closuresheading' => $str('closuresheading'),
    'closuresintro' => $str('closuresintro'),
    'closuresnone' => $str('closuresnone'),
    'closuresadd' => $str('closuresadd'),
    'closuresremove' => $str('closuresremove'),
    'closuresname' => $str('closuresname'),
    'closuresnamehint' => $str('closuresnamehint'),
    'closuresfrom' => $str('closuresfrom'),
    'closuresto' => $str('closuresto'),
    'closuressave' => $str('closuressave'),
    'closuresclose' => $str('offsiteclose'),
    'closurestoday' => $today,
    'dates' => $str('yeardates', (object) ['start' => $date((int) $year->timestart),
        'end' => $date((int) $year->timeend - DAYSECS)]),
    'notice' => $notice,
    'ending' => $status['moment'] === 'end' && $status['out'] ? ['text' => $str('yearending', $status['out']),
        'url' => $url('late.php', ['all' => 1]), 'label' => $str('lateall'), 'remind' => $str('yearremindall'),
        'remindsure' => $str('yearremindsure')] : null,
    // Where there are classes, the last day of class: nothing lent falls due after it.
    'lastday' => \local_tekoayvurenda\local\skins::no_classes($entityid) ? null : [
        'heading' => $str('lastdayheading'),
        'intro' => $str('lastdayintro'),
        'text' => $status['lastday'] ? $date((int) $status['lastday']) : $str('lastdaynone'),
        'value' => $status['lastday'] ? zones::date((int) $status['lastday'], '%Y-%m-%d', $library) : '',
        'has' => (bool) $status['lastday'],
        'label' => $str('lastdaylabel'),
        'save' => $str('lastdaysave'),
        'clear' => $str('lastdayclear'),
    ],
    'cards' => $cards,
    'startintro' => $str('yearstartintro'),
    'action' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'sync' => $str('yearsync'),
    'left' => $status['left'],
    'hasleft' => (bool) $status['left'],
    'leftheading' => $str('yearleftheading'),
    'leftintro' => $str('yearleftintro'),
    'last' => $last,
    'startheading' => $str('yearstartheading'),
    'startnote' => $str('yearstartnote'),
    'days' => $days,
    'months' => $months,
    'daylabel' => $str('yearday'),
    'monthlabel' => $str('yearmonth'),
    'save' => $str('sourcessave'),
];
foreach ($data['left'] as &$row) {
    $row['bookslabel'] = $str($row['books'] === 1 ? 'yearleftone' : 'yearleftmany', $row['books']);
}
unset($row);
shell::output(
    $data['heading'],
    $OUTPUT->render_from_template('local_tekoayvurenda/year', $data),
    $library,
    '',
    ['search' => false, 'nav' => [['url' => $url('readers.php'), 'label' => $str('readers')],
    ['url' => $url('desk.php'), 'label' => $str('desktitle')]]]
);
