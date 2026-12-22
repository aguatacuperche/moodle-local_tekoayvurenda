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
 * After installing.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Creates the librarian's and the manager's roles, and gives the site's settings their values, so that Moodle does not
 * stop on them on «New settings»: none is needed to start.
 *
 * @return bool
 */
function xmldb_local_tekoayvurenda_install() {
    \local_tekoayvurenda\local\roles::ensure_librarian();
    \local_tekoayvurenda\local\roles::ensure_manager();
    \local_tekoayvurenda\local\sitesettings::settle();
    return true;
}
