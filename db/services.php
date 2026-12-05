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
 * The library's external functions: what the Moodle app (and apps made from it) asks for, and what its own screens ask
 * without loading again.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_tekoayvurenda_ask_hold' => [
        'classname' => \local_tekoayvurenda\external\ask_hold::class,
        'description' => 'A reader asks for a book that is out, to be told when it is back for them.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
    'local_tekoayvurenda_cancel_hold' => [
        'classname' => \local_tekoayvurenda\external\cancel_hold::class,
        'description' => 'A reader lets go of a book they asked for.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
    'local_tekoayvurenda_renew_loan' => [
        'classname' => \local_tekoayvurenda\external\renew_loan::class,
        'description' => 'A reader gives one of their loans more time, where the library lets them.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
        'services' => [MOODLE_OFFICIAL_MOBILE_SERVICE],
    ],
    'local_tekoayvurenda_stocktake_read' => [
        'classname' => \local_tekoayvurenda\external\stocktake_read::class,
        'description' => 'Notes the codes read in a stocktake.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:catalogue',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_stocktake_return' => [
        'classname' => \local_tekoayvurenda\external\stocktake_return::class,
        'description' => 'Returns a copy found in a stocktake that was thought lent.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:catalogue, local/tekoayvurenda:desk',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_lot_suggest' => [
        'classname' => \local_tekoayvurenda\external\lot_suggest::class,
        'description' => 'The free copies whose book has the words typed, for a box being filled.',
        'type' => 'read',
        'capabilities' => 'local/tekoayvurenda:desk',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_digital_place' => [
        'classname' => \local_tekoayvurenda\external\digital_place::class,
        'description' => 'Keeps where someone is in a digital book or recording, and their bookmarks.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:view',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_voice_heard' => [
        'classname' => \local_tekoayvurenda\external\voice_heard::class,
        'description' => 'Counts one more listen of a voice heard for a while, never who heard it.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:view',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_howto_ask' => [
        'classname' => \local_tekoayvurenda\external\howto_ask::class,
        'description' => 'The tasks and settings that answer what the staff ask.',
        'type' => 'read',
        'capabilities' => 'local/tekoayvurenda:desk, local/tekoayvurenda:catalogue, local/tekoayvurenda:manage',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_hunt_found' => [
        'classname' => \local_tekoayvurenda\external\hunt_found::class,
        'description' => 'Keeps the hidden book a reader found in the visit.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:view',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_relay_push' => [
        'classname' => \local_tekoayvurenda\external\relay_push::class,
        'description' => 'Leaves a code read with a phone for its user\'s other screen.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:desk, local/tekoayvurenda:catalogue',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_relay_pull' => [
        'classname' => \local_tekoayvurenda\external\relay_pull::class,
        'description' => 'Takes the codes a phone left for this person\'s screen.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:desk, local/tekoayvurenda:catalogue',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_proposal_send' => [
        'classname' => \local_tekoayvurenda\external\proposal_send::class,
        'description' => 'A proposal of improvement of a tool, with the picture of its screen.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:propose',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_notes' => [
        'classname' => \local_tekoayvurenda\external\notes::class,
        'description' => '«No entiendo algo»: the notes on the pieces of a page, the help of a piece, and pinning notes.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:propose',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_desk_action' => [
        'classname' => \local_tekoayvurenda\external\desk_action::class,
        'description' => 'What the desk asks: lend, give back, renew, a reader\'s panel, the day\'s list, the class that '
            . 'comes (a tutor with their class may lend to it and bring back).',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:desk',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'local_tekoayvurenda_add_action' => [
        'classname' => \local_tekoayvurenda\external\add_action::class,
        'description' => 'What the screen that adds books asks: a book by its ISBN or some words, save, undo; and the '
            . 'classes and subjects offered while they are typed.',
        'type' => 'write',
        'capabilities' => 'local/tekoayvurenda:catalogue',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
