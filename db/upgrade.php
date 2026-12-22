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
 * Upgrade steps.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the plugin from an older version of itself.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_tekoayvurenda_upgrade($oldversion) {
    if ($oldversion < 2026122200) {
        // Settings no longer used: where the signature led, the switch of a site without its maker, and the stamp of the
        // move from the plugin's former name.
        foreach (['planmadewithurl', 'unsigned', 'migrated'] as $name) {
            unset_config($name, 'local_tekoayvurenda');
        }
        upgrade_plugin_savepoint(true, 2026122200, 'local', 'tekoayvurenda');
    }
    return true;
}
