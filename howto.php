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
 * How do I…? The staff's tasks, searched by what someone would ask, each with its steps, its screen and its guided help.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_tekoayvurenda\local\access;
use local_tekoayvurenda\local\catalogue;
use local_tekoayvurenda\local\howto;
use local_tekoayvurenda\local\plans;
use local_tekoayvurenda\local\shell;

require(__DIR__ . '/../../config.php');

$ref = \local_tekoayvurenda\local\shell::library_ref();
$query = trim(optional_param('q', '', PARAM_TEXT));
require_login(null, false);
$library = catalogue::library($ref);
$context = access::context($library);
shell::require('local/tekoayvurenda:view', $library);
// The printed guides are the staff's: a reader who asks how to reserve is not sent to the desk's guide.
// They live on the maker's website: a site without a maker goes without them.
$staffguides = (access::can('local/tekoayvurenda:desk', $library)
    || access::can('local/tekoayvurenda:catalogue', $library)) && !plans::unsigned();
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/tekoayvurenda/howto.php', ['library' => $ref] + ($query !== '' ? ['q' => $query] : [])));

if (!$library) {
    throw new moodle_exception('invalidparameter', 'debug');
}
$str = fn(string $key, $a = null) => get_string($key, 'local_tekoayvurenda', $a);
// In words, when the site has its own AI: first its policy, accepted once; then each question is answered as it is asked,
// from the guide only. The links to a task are plain pages: they ask nothing of the AI.
$ai = howto::may_ask($library) && howto::ai_ready();
$answer = null;
$failed = false;
if ($ai && data_submitted() && confirm_sesskey()) {
    if (optional_param('policy', 0, PARAM_BOOL)) {
        \core_ai\manager::user_policy_accepted((int) $USER->id, $context->id);
    }
    if ($query !== '' && optional_param('ask', 0, PARAM_BOOL) && \core_ai\manager::get_user_policy_status((int) $USER->id)) {
        $answer = howto::ask($query, $library, (int) $USER->id);
        $failed = $answer === null;
    }
}
$accepted = $ai && \core_ai\manager::get_user_policy_status((int) $USER->id);
$found = howto::find($query, $library, (int) $USER->id);
// What it answered with, with its screen and its guided help.
$named = $answer ? howto::named($answer['tasks'], $library, (int) $USER->id) : [];
$found = $named ?: $found;
// A question sent that found nothing is kept, without anybody's data, to tune the finder by its use.
if ($query !== '' && !$found) {
    howto::missed($query, $library, time());
}
$all = $query !== '' ? howto::find('', $library, (int) $USER->id) : [];
$card = fn(array $task) => ['title' => $task['title'], 'steps' => array_map(fn($s) => ['step' => $s], $task['steps']),
    'url' => $task['url'], 'help' => $task['help']];

shell::output($str('howtotitle'), $OUTPUT->render_from_template('local_tekoayvurenda/howto', [
    'heading' => $str('howtotitle'),
    'intro' => $str($accepted ? 'howtointroai' : 'howtointro'),
    'method' => $accepted ? 'post' : 'get',
    'asks' => $accepted,
    'sesskey' => sesskey(),
    'busy' => $accepted ? $str('howtoaibusy') : '',
    'busyhint' => $accepted ? $str('howtoaibusyhint') : '',
    'hint' => $accepted ? $str('howtoaihint') : '',
    'action' => (new moodle_url('/local/tekoayvurenda/howto.php'))->out(false),
    'library' => $library->slug,
    'query' => $query,
    'label' => $str($accepted ? 'howtoailabel' : 'howtolabel'),
    'placeholder' => \local_tekoayvurenda\local\skins::say(
        (int) $library->entityid,
        $accepted ? 'howtoaiplaceholder' : 'howtoplaceholder'
    ),
    'search' => $str($accepted ? 'howtoaigo' : 'howtosearch'),
    'searched' => $query !== '',
    'found' => array_map($card, $found),
    'hasfound' => (bool) $found,
    'none' => $str('howtonone'),
    'allheading' => $str('howtoall'),
    'all' => array_map(fn($t) => ['title' => $t['title'], 'url' => (new moodle_url(
        '/local/tekoayvurenda/howto.php',
        ['library' => $library->slug, 'q' => $t['title']]
    ))->out(false)], $all),
    'hasall' => (bool) $all,
    'hasguides' => $staffguides,
    // The printed guides live on Ayvurenda's website, in the language of whoever reads them (Spanish, or else English).
    'guidesheading' => $str('howtoguides'),
    'guidesintro' => $str('howtoguidesintro'),
    'guides' => !$staffguides ? [] : array_map(fn($g) => ['title' => $str('howtoguide' . $g),
        'what' => $str('howtoguide' . $g . 'what'),
        'isstart' => $g === 'empezar', 'isdesk' => $g === 'mostrador', 'isreaders' => $g === 'lectores',
        'url' => 'https://ayvurenda.com/guias/guia-' . $g . '-' . (str_starts_with(current_language(), 'es') ? 'es' : 'en')
            . '.pdf'], ['empezar', 'mostrador', 'lectores']),
    'go' => $str('howtogo'),
    'helplabel' => $str('howtohelp'),
    'ai' => $ai ? [
        'action' => $PAGE->url->out(false),
        'sesskey' => sesskey(),
        'accepted' => $accepted,
        // Nothing to show once it was accepted and no question was asked.
        'visible' => !$accepted || $answer !== null || $failed,
        'policy' => $accepted ? '' : get_string('userpolicy', 'ai'),
        'policyhint' => $str('howtoaipolicy'),
        'policyread' => $str('howtoaipolicyread'),
        'accept' => $str($query !== '' ? 'howtoaiaccept' : 'howtoaiacceptonly'),
        'ask' => $str('howtoai'),
        // As Markdown, which an AI writes even when asked not to; Moodle turns it into clean HTML (ia-bibliotecarios 2).
        'answer' => $answer !== null ? format_text($answer['text'], FORMAT_MARKDOWN, ['context' => $context]) : '',
        'answerlabel' => $str('howtoaianswer'),
        'failed' => $failed ? $str('howtoaifailed') : '',
    ] : null,
]), $library, '', ['search' => false]);
