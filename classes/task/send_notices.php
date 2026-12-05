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
 * Tells readers and tutors about late books.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_tekoayvurenda\task;

/**
 * Every morning: readers with a book late hear about it (on the first day, then once a week), tutors get, once a
 * week, who in their group has books late, and whoever signed up gets the library's news, once a week at most. Every
 * afternoon: the family of a young reader hears what they took home that day. Every hour: whoever has a loan by hours an
 * hour past its hour hears it, once.
 */
class send_notices extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('tasksendnotices', 'local_tekoayvurenda');
    }

    /**
     * Runs it.
     */
    public function execute(): void {
        global $DB;
        // It runs every hour; each centre is told in its own morning (8 in its zone), once a day: not at dawn in America
        // because the server is in Europe. The late books and what waits for the staff, on weekdays; what expires, every
        // day (a library open on Saturday does not keep a book set aside until Monday).
        $now = time();
        $week = \local_tekoayvurenda\local\zones::mornings($now);
        $every = \local_tekoayvurenda\local\zones::mornings($now, false);
        mtrace('Ayvurenda: centres whose morning it is: ' . json_encode(['weekdays' => $week, 'every day' => $every]));
        // Each step apart: one that fails does not stop the others, nor the other centres' notices.
        $steps = [
            'reservations back from «Not yet»' => fn() => \local_tekoayvurenda\local\holds::wake_due($now),
            'first passwords nobody used' => fn() => \local_tekoayvurenda\local\entry::lapse($now),
            'voices past the days the centre keeps them' => fn() => \local_tekoayvurenda\local\voices::expire(),
            'voices of reviews past those days' => fn() => \local_tekoayvurenda\local\reviews::expire_voices(),
            // A laptop lent for two hours is late at its hour, not tomorrow morning.
            'loans by hours past their hour' => fn() => \local_tekoayvurenda\local\notices::hourly($now),
        ];
        if ($week) {
            $steps += [
                'notices of late books' => fn() => \local_tekoayvurenda\local\notices::run($now, $week),
                'what waits for the staff' => fn() => \local_tekoayvurenda\local\staffnotices::run($now, $week),
            ];
        }
        if ($every) {
            $steps += [
                'reservations no longer set aside' => fn() => \local_tekoayvurenda\local\holds::expire($now, $every),
                'reservations set aside nobody was told of' => fn() => \local_tekoayvurenda\local\holds::pending(
                    $now,
                    $every
                ),
                'readers told what a late book left' => fn() => \local_tekoayvurenda\local\sanctions::notify($now, $every),
                'the first book of the young, to their families' => fn() => \local_tekoayvurenda\local\firstbook::run(
                    $now,
                    $every
                ),
                'the diplomas of the full bingo cards' => fn() => \local_tekoayvurenda\local\diploma::run($now, $every),
                'what was read for the little ones, to the families' => fn() => \local_tekoayvurenda\local\forlittle::run(
                    $now,
                    $every
                ),
                'the readers\' booklets, to their families' => fn() => \local_tekoayvurenda\local\booklet::run(
                    $now,
                    $every
                ),
                'the library\'s news to whoever signed up' => fn() => \local_tekoayvurenda\local\newsletter::run(
                    $now,
                    $every
                ),
                'the big numbers of the year to the channel' => fn() => \local_tekoayvurenda\local\channel::numbers(
                    $now,
                    $every
                ),
            ];
        }
        // The books the young took home, to their families in their centre's afternoon, every day there were some.
        $afternoon = \local_tekoayvurenda\local\zones::afternoons($now, \local_tekoayvurenda\local\loanday::HOUR);
        if ($afternoon) {
            mtrace('Ayvurenda: centres whose afternoon it is: ' . json_encode($afternoon));
            $steps['the books the young took home, to their families'] = fn() => \local_tekoayvurenda\local\loanday::run(
                $now,
                $afternoon
            );
        }
        foreach ($steps as $what => $step) {
            try {
                mtrace('Ayvurenda: ' . $what . ': ' . json_encode($step()));
            } catch (\Throwable $e) {
                if ($DB->is_transaction_started()) {
                    $DB->force_transaction_rollback();
                }
                mtrace('Ayvurenda: ' . $what . ' failed: ' . $e->getMessage());
            }
        }
        \local_tekoayvurenda\local\zones::mornings_done($week, $now);
        \local_tekoayvurenda\local\zones::mornings_done($every, $now, false);
        \local_tekoayvurenda\local\zones::afternoons_done($afternoon, $now);
    }
}
