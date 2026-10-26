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
 * The readers of a library: the groups of this school year and who is in each.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tekoayvurenda\local\access;
use local_tekoayvurenda\local\catalogue;
use local_tekoayvurenda\local\readers;
use local_tekoayvurenda\local\shell;

require(__DIR__ . '/../../config.php');

$ref = required_param('library', PARAM_ALPHANUMEXT);
$group = optional_param('group', null, PARAM_TEXT);
require_login(null, false);
$library = catalogue::library($ref);
$context = access::context($library);
shell::require('local/tekoayvurenda:desk', $library);
$PAGE->set_context(context_system::instance());
$params = ['library' => $ref] + ($group !== null ? ['group' => $group] : []);
$PAGE->set_url(new moodle_url('/local/tekoayvurenda/readers.php', $params));

if (!$library) {
    throw new moodle_exception('nolibrary', 'local_tekoayvurenda');
}
$str = fn(string $key, $a = null) => get_string($key, 'local_tekoayvurenda', $a);
$url = fn(array $params) => (new moodle_url('/local/tekoayvurenda/readers.php', ['library' => $library->slug] + $params))
    ->out(false);
if ($group === null) {
    $groups = [];
    foreach (readers::groups($library) as $row) {
        $groups[] = $row + ['url' => $url(['group' => $row['name']]),
            'countlabel' => $str($row['count'] === 1 ? 'onereader' : 'readerscount', $row['count'])];
    }
    $data = [
        'heading' => $str('readers'),
        'groups' => $groups,
        'hasgroups' => (bool) $groups,
        'nogroup' => ['url' => $url(['group' => '']), 'label' => $str('readersnogroup')],
        'empty' => $groups ? '' : $str('readersempty'),
        'manage' => has_capability('local/tekoayvurenda:manage', $context) ? [
            'url' => (new moodle_url('/local/tekoayvurenda/sources.php', ['library' => $library->slug]))->out(false),
            'label' => $str('readerssources'),
        ] : null,
        'match' => null,
        'twins' => has_capability('local/tekoayvurenda:manage', $context) ? [
            'url' => (new moodle_url('/local/tekoayvurenda/twins.php', ['library' => $library->slug]))->out(false),
            'label' => $str('twinsnav'),
        ] : null,
        'tutors' => has_capability('local/tekoayvurenda:manage', $context) ? [
            'url' => (new moodle_url('/local/tekoayvurenda/tutors.php', ['library' => $library->slug]))->out(false),
            'label' => $str('tutorsnav'),
        ] : null,
        'list' => has_capability('local/tekoayvurenda:manage', $context) ? [
            'url' => (new moodle_url('/local/tekoayvurenda/readerslist.php', ['library' => $library->slug]))->out(false),
            'label' => $str('readerslistnav'),
        ] : null,
        'oneroster' => has_capability('local/tekoayvurenda:manage', $context) ? [
            'url' => (new moodle_url('/local/tekoayvurenda/oneroster.php', ['library' => $library->slug]))->out(false),
            'label' => $str('onerosternav'),
        ] : null,
        'characters' => has_capability('local/tekoayvurenda:manage', $context) ? [
            'url' => (new moodle_url('/local/tekoayvurenda/characters.php', ['library' => $library->slug]))->out(false),
            'label' => $str('charactersnav'),
        ] : null,
        'rules' => has_capability('local/tekoayvurenda:manage', $context) ? [
            'url' => (new moodle_url('/local/tekoayvurenda/rules.php', ['library' => $library->slug]))->out(false),
            'label' => $str('rulesnav'),
        ] : null,
        'year' => has_capability('local/tekoayvurenda:manage', $context) ? [
            'url' => (new moodle_url('/local/tekoayvurenda/year.php', ['library' => $library->slug]))->out(false),
            'label' => $str('yearnav'),
        ] : null,
    ];
    $unlinked = $DB->count_records_select(
        'local_tekoayvurenda_reader',
        "entityid = :entityid AND userid IS NULL AND status = 'active'",
        ['entityid' => $library->entityid]
    );
    if ($unlinked && has_capability('local/tekoayvurenda:manage', $context)) {
        $data['match'] = ['url' => (new moodle_url('/local/tekoayvurenda/match.php', ['library' => $library->slug]))
            ->out(false), 'label' => $str('matchlink', $unlinked)];
    }
    $html = $OUTPUT->render_from_template('local_tekoayvurenda/readers', $data);
} else {
    // The challenge of the class this term: the staff choose it, or none.
    $notice = '';
    if ($group !== '' && data_submitted() && confirm_sesskey()) {
        $kind = optional_param('challenge', '', PARAM_ALPHA);
        if ($kind === 'off' || isset(\local_tekoayvurenda\local\challenges::KINDS[$kind])) {
            \local_tekoayvurenda\local\challenges::choose((int) $library->entityid, $group, $kind);
            $notice = $str('challengesaved');
        }
    }
    $challengeview = null;
    if ($group !== '') {
        $challenge = \local_tekoayvurenda\local\challenges::of((int) $library->entityid, $group);
        $kinds = [];
        foreach (array_merge(array_keys(\local_tekoayvurenda\local\challenges::KINDS), ['off']) as $kind) {
            $kinds[] = ['value' => $kind, 'label' => $str('challengekind' . $kind),
                'checked' => $challenge ? $challenge->kind === $kind : $kind === 'off'];
        }
        $garden = array_map(
            fn($p) => ['label' => $str('challengeplanted', $p['term']) . ' · ' . $str('challengekind' . $p['kind'])],
            \local_tekoayvurenda\local\challenges::garden((int) $library->entityid, $group)
        );
        $off = \local_tekoayvurenda\local\challenges::stage_off(
            (int) $library->entityid,
            (int) \local_tekoayvurenda\local\years::around((int) $library->entityid, time())->id,
            $group
        );
        $challengeview = [
            'offstage' => $off !== null ? $str('classoff', $off) : '',
            'current' => $challenge ? \local_tekoayvurenda\local\challenges::view($challenge, (int) $library->entityid, true)
                : null,
            'locked' => ($challenge && $challenge->complete) || $off !== null,
            'kinds' => $kinds,
            'choose' => $str('challengechoose'),
            'choosehint' => $str('challengechoosehint'),
            'save' => $str('challengesave'),
            'action' => $PAGE->url->out(false),
            'sesskey' => sesskey(),
            'garden' => $garden,
            'hasgarden' => (bool) $garden,
            'gardenheading' => $str('challengegarden'),
            'gardenempty' => $str('challengegardenempty'),
            'notice' => $notice,
        ];
    }
    $list = readers::in_group($library, $group);
    $data = [
        'heading' => $group !== '' ? $group : $str('readersnogroup'),
        'readers' => $list,
        'hasreaders' => (bool) $list,
        'cardlabel' => $str('cardcode'),
        'loanslabel' => $str('deskloans'),
        'back' => ['url' => $url([]), 'label' => $str('readersback')],
        'empty' => $list ? '' : $str('readersnone'),
        'print' => $list ? ['url' => (new moodle_url('/local/tekoayvurenda/print.php', ['library' => $library->slug,
            'group' => $group]))->out(false), 'label' => $str('printcards')] : null,
        'challenge' => $challengeview,
    ];
    $html = $OUTPUT->render_from_template('local_tekoayvurenda/group', $data);
}
$deskurl = (new moodle_url('/local/tekoayvurenda/desk.php', ['library' => $library->slug]))->out(false);
shell::output($data['heading'], $html, $library, '', ['search' => false,
    'nav' => [['url' => $deskurl, 'label' => $str('desktitle')]]]);
