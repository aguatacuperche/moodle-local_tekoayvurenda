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
 * The library brought over from local_tekoayvurenda, the plugin's name until 2.0.0: where the site stands, the rows
 * of each table on both sides before uninstalling the old one, and the bringing over itself for a site whose old plugin
 * was older than 1.23.0 when this one was installed.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_tekoayvurenda\local\migration;

[$options] = cli_get_params(['run' => false, 'help' => false], ['h' => 'help']);
if ($options['help']) {
    cli_writeln("The library brought over from local_tekoayvurenda.

Without options it says where the site stands and, while the old plugin is here, the rows of each table and the files
on both sides: the same numbers mean the old one can be uninstalled.

Options:
  --run         Bring it over now (a site whose old plugin was older than 1.23.0 when this one was installed).
  -h, --help    This help.");
    exit(0);
}
$state = migration::state();
cli_writeln('state: ' . $state . ($state === 'done' ? ' (' . get_config(migration::NEW, 'migrated') . ')' : ''));
if ($state === 'old') {
    foreach (migration::missing() as $missing) {
        cli_writeln('  missing: ' . $missing);
    }
}
if ($options['run']) {
    if ($state !== 'ready') {
        cli_error('Nothing to bring over: ' . $state);
    }
    cli_writeln(json_encode(migration::run()));
    $state = migration::state();
}
if ($state === 'done' && get_config(migration::OLD, 'version')) {
    $differ = 0;
    foreach (migration::compare() as $what => [$old, $new]) {
        if ($old !== $new) {
            $differ++;
        }
        cli_writeln(str_pad($what, 24) . str_pad((string) $old, 9, ' ', STR_PAD_LEFT) . str_pad((string) $new, 9, ' ', STR_PAD_LEFT)
            . ($old === $new ? '' : '  differs'));
    }
    cli_writeln($differ ? "$differ differ" : 'all the same: the old plugin can be uninstalled');
    exit($differ ? 1 : 0);
}
