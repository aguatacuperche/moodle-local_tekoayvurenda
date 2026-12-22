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
 * The other plugins of the family that the library calls, under either of their names while they change them.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_tekoayvurenda\local;

/**
 * The family's plugins, under their technical names with «teko».
 */
final class peers {
    /**
     * The class of one of the family's plugins, or '' if it is not on this site.
     *
     * @param string $plugin The plugin's name after its prefix, as in «local_tekofamily»: 'family', 'marandu', 'aty'.
     * @param string $class The class inside the plugin.
     * @param string $type The plugin's type.
     * @return string
     */
    public static function find(string $plugin, string $class = 'api', string $type = 'local'): string {
        foreach (['teko'] as $prefix) {
            $name = '\\' . $type . '_' . $prefix . $plugin . '\\' . $class;
            if (class_exists($name)) {
                return $name;
            }
        }
        return '';
    }

    /**
     * The families' record, or ''.
     *
     * @return string
     */
    public static function family(): string {
        return self::find('family');
    }

    /**
     * The messaging channel, or ''.
     *
     * @return string
     */
    public static function marandu(): string {
        return self::find('marandu');
    }

    /**
     * The app, or ''.
     *
     * @return string
     */
    public static function aty(): string {
        return self::find('aty');
    }
}
