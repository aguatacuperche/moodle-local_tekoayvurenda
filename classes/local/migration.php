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
 * A site's library brought over from the name the plugin had until 2.0.0, local_tekoayvurenda.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_tekoayvurenda\local;

/**
 * Everything the old plugin kept goes over as it was, before the old one is uninstalled: its tables with their ids, so
 * that cards, labels, tokens, PINs and every address already handed out keep working; its settings, with the secrets
 * that sign those addresses; its files; what each role could do; its tasks, and the old ones stop; the preferences of
 * each person; the notifications already sent; and the names a site gave it in its own language. Nothing of the old
 * plugin is changed or removed here, apart from its tasks, which stop so that nothing goes out twice, and each person's
 * preferences of its own, which move: uninstalling it afterwards is what removes the rest.
 */
final class migration {
    /** @var string The plugin's earlier name. */
    public const OLD = 'local_tekoayvurenda';

    /** @var string The plugin's name. */
    public const NEW = 'local_tekoayvurenda';

    /** @var int The old plugin's 1.23.0, whose tables are these: an older one is brought up to it first. */
    public const FROM = 2026122100;

    /** @var string[] The plugins of the family, old name to new, for the names a site gave them in its language. */
    private const LANG = [
        'local_tekoayvurenda' => 'local_tekoayvurenda',
        'local_tekoayvurendaarte' => 'local_tekoayvurendaarte',
        'block_tekoayvurenda' => 'block_tekoayvurenda',
    ];

    /**
     * Where this site stands: 'none' if the old plugin is not here, 'done' if it came over already, 'old' if the old
     * plugin is older than 1.23.0 or misses a table or a field of these, 'busy' if this plugin already has data of its
     * own, and 'ready'.
     *
     * @return string
     */
    public static function state(): string {
        global $DB;
        $version = (int) get_config(self::OLD, 'version');
        if (!$version) {
            return 'none';
        }
        if (get_config(self::NEW, 'migrated')) {
            return 'done';
        }
        if ($version < self::FROM || self::missing()) {
            return 'old';
        }
        foreach (self::tables() as $table) {
            if ($DB->record_exists($table->getName(), [])) {
                return 'busy';
            }
        }
        return 'ready';
    }

    /**
     * What the old plugin's tables lack of these, as «table.field»; empty when they match.
     *
     * @return string[]
     */
    public static function missing(): array {
        global $DB;
        $dbman = $DB->get_manager();
        $missing = [];
        foreach (self::tables() as $table) {
            $old = self::old_table($table->getName());
            if (!$dbman->table_exists($old)) {
                $missing[] = $old;
                continue;
            }
            $columns = $DB->get_columns($old, false);
            foreach ($table->getFields() as $field) {
                if (!isset($columns[$field->getName()])) {
                    $missing[] = $old . '.' . $field->getName();
                }
            }
        }
        return $missing;
    }

    /**
     * Brings everything over, in one transaction, and says how much of each.
     *
     * @return array<string, int> What came over: rows of each table, files, settings, roles, tasks, preferences, notifications.
     */
    public static function run(): array {
        global $DB;
        if (self::state() !== 'ready') {
            throw new \coding_exception('Nothing to bring over from ' . self::OLD . ': ' . self::state());
        }
        $done = [];
        // Moodle registers the capabilities and the tasks of a new plugin after its db/install.php, from where this runs:
        // both are needed now.
        update_capabilities(self::NEW);
        \core\task\manager::reset_scheduled_tasks_for_component(self::NEW);
        $transaction = $DB->start_delegated_transaction();
        $done += self::copy_tables();
        $done['files'] = self::copy_files(self::OLD, self::NEW);
        $done['settings'] = self::copy_settings();
        $done['permissions'] = self::copy_permissions('local/tekoayvurenda:', 'local/tekoayvurenda:');
        $done['tasks'] = self::copy_tasks();
        $done['preferences'] = self::copy_preferences();
        $done['notifications'] = self::move_notifications();
        set_config('migrated', time() . ' ' . self::OLD . ' ' . get_config(self::OLD, 'version'), self::NEW);
        $transaction->allow_commit();
        // Outside the transaction: in MySQL and MariaDB it is a change of structure, which would end it.
        $dbman = $DB->get_manager();
        foreach (self::tables() as $table) {
            $dbman->reset_sequence($table);
        }
        $done['language'] = self::copy_language();
        purge_all_caches();
        return $done;
    }

    /**
     * Each of the old tables in its new one, with the same ids.
     *
     * @return array<string, int>
     */
    private static function copy_tables(): array {
        global $DB;
        $done = [];
        foreach (self::tables() as $table) {
            $new = $table->getName();
            $fields = implode(', ', array_map(fn($field) => $field->getName(), $table->getFields()));
            $DB->execute("INSERT INTO {" . $new . "} ($fields) SELECT $fields FROM {" . self::old_table($new) . "}");
            $done[substr($new, strlen(self::NEW) + 1)] = $DB->count_records($new);
        }
        // The suggestions and notes keep the tool and the page they are about: this one, under its new name.
        $kept = ['proposal' => ['component', 'pageurl'], 'note' => ['component', 'pagepath'], 'help' => ['component']];
        foreach ($kept as $table => $names) {
            $columns = $DB->get_columns(self::NEW . '_' . $table);
            foreach ($names as $name) {
                if (isset($columns[$name])) {
                    $DB->replace_all_text(self::NEW . '_' . $table, $columns[$name], 'tekoayvurenda', 'tekoayvurenda');
                }
            }
        }
        return $done;
    }

    /**
     * The files of one plugin under another's name: the same content, its own record, which the old plugin's
     * uninstalling does not touch. A file already there is left as it is.
     *
     * @param string $from The old component.
     * @param string $to The new component.
     * @return int How many came over.
     */
    public static function copy_files(string $from, string $to): int {
        global $DB;
        $rows = $DB->get_recordset('files', ['component' => $from], 'id');
        $batch = [];
        $count = 0;
        foreach ($rows as $row) {
            unset($row->id);
            $row->component = $to;
            $row->pathnamehash = \file_storage::get_pathname_hash(
                (int) $row->contextid,
                $to,
                $row->filearea,
                (int) $row->itemid,
                $row->filepath,
                $row->filename
            );
            if ($DB->record_exists('files', ['pathnamehash' => $row->pathnamehash])) {
                continue;
            }
            $batch[] = $row;
            $count++;
            if (count($batch) >= 500) {
                $DB->insert_records('files', $batch);
                $batch = [];
            }
        }
        $rows->close();
        if ($batch) {
            $DB->insert_records('files', $batch);
        }
        return $count;
    }

    /**
     * The old plugin's settings over the new one's defaults, its secrets among them, and the defaults of its
     * notifications.
     *
     * @return int
     */
    private static function copy_settings(): int {
        global $DB;
        $count = 0;
        foreach ($DB->get_records('config_plugins', ['plugin' => self::OLD], 'id') as $row) {
            if ($row->name !== 'version') {
                set_config($row->name, $row->value, self::NEW);
                $count++;
            }
        }
        $like = $DB->sql_like('name', '?');
        $rows = $DB->get_records_select(
            'config_plugins',
            "plugin = 'message' AND $like",
            [$DB->sql_like_escape('message_provider_' . self::OLD . '_') . '%'],
            'id'
        );
        foreach ($rows as $row) {
            set_config(str_replace(self::OLD, self::NEW, $row->name), $row->value, 'message');
            $count++;
        }
        return $count;
    }

    /**
     * What each role could do with the old capabilities, in each context, is what it can do with the new ones: the
     * defaults the new ones got on installing go, so that a role a site narrowed stays narrow.
     *
     * @param string $from The prefix of the old capabilities, «local/tekoayvurenda:».
     * @param string $to The prefix of the new ones.
     * @return int How many permissions came over.
     */
    public static function copy_permissions(string $from, string $to): int {
        global $DB;
        $like = $DB->sql_like('capability', '?');
        $DB->delete_records_select('role_capabilities', $like, [$DB->sql_like_escape($to) . '%']);
        $known = $DB->get_records_select_menu(
            'capabilities',
            $DB->sql_like('name', '?'),
            [$DB->sql_like_escape($to) . '%'],
            '',
            'name, id'
        );
        $count = 0;
        $roles = [];
        foreach ($DB->get_records_select('role_capabilities', $like, [$DB->sql_like_escape($from) . '%'], 'id') as $row) {
            $row->capability = $to . substr($row->capability, strlen($from));
            if (!isset($known[$row->capability])) {
                continue;
            }
            unset($row->id);
            $DB->insert_record('role_capabilities', $row);
            $roles[(int) $row->roleid] = true;
            $count++;
        }
        if ($roles) {
            accesslib_clear_role_cache(array_keys($roles));
        }
        \core\context\system::instance()->mark_dirty();
        return $count;
    }

    /**
     * The old tasks' times and whether they were off, where a site changed them, on the new ones; the old ones stop,
     * so that no notice goes out twice. Tasks waiting to run move to the new plugin.
     *
     * @return int
     */
    private static function copy_tasks(): int {
        global $DB;
        $count = 0;
        foreach ($DB->get_records('task_scheduled', ['component' => self::OLD], 'id') as $old) {
            $new = $DB->get_record('task_scheduled', ['classname' => str_replace(self::OLD, self::NEW, $old->classname)]);
            if ($new && $old->customised) {
                foreach (['minute', 'hour', 'day', 'month', 'dayofweek', 'disabled'] as $field) {
                    $new->$field = $old->$field;
                }
                $new->customised = 1;
                $DB->update_record('task_scheduled', $new);
                $count++;
            }
            $DB->set_field('task_scheduled', 'disabled', 1, ['id' => $old->id]);
        }
        foreach ($DB->get_records('task_adhoc', ['component' => self::OLD], 'id') as $task) {
            $task->component = self::NEW;
            $task->classname = str_replace(self::OLD, self::NEW, $task->classname);
            $task->customdata = $task->customdata === null ? null : str_replace(self::OLD, self::NEW, $task->customdata);
            $DB->update_record('task_adhoc', $task);
            $count++;
        }
        return $count;
    }

    /**
     * Each person's preferences of the old plugin, and of its notifications, under the new name. Its own move, since
     * uninstalling the old plugin would leave them behind; those of its notifications are copied, and uninstalling it
     * removes the old ones. One already there under the new name is left as it is.
     *
     * @return int
     */
    private static function copy_preferences(): int {
        global $DB;
        $like = $DB->sql_like('name', '?');
        $rows = $DB->get_recordset_select('user_preferences', "$like OR $like", [
            $DB->sql_like_escape(self::OLD . '_') . '%',
            $DB->sql_like_escape('message_provider_' . self::OLD . '_') . '%',
        ], 'id');
        $count = 0;
        foreach ($rows as $row) {
            $name = str_replace(self::OLD, self::NEW, $row->name);
            $own = strpos($row->name, self::OLD) === 0;
            if ($DB->record_exists('user_preferences', ['userid' => $row->userid, 'name' => $name])) {
                if ($own) {
                    $DB->delete_records('user_preferences', ['id' => $row->id]);
                }
                continue;
            }
            if ($own) {
                $DB->set_field('user_preferences', 'name', $name, ['id' => $row->id]);
            } else {
                $DB->insert_record('user_preferences', ['userid' => $row->userid, 'name' => $name, 'value' => $row->value]);
            }
            $count++;
        }
        $rows->close();
        return $count;
    }

    /**
     * The notifications already sent, under the new name, with their links to the new addresses.
     *
     * @return int
     */
    private static function move_notifications(): int {
        global $DB;
        $count = $DB->count_records('notifications', ['component' => self::OLD]);
        $DB->set_field('notifications', 'component', self::NEW, ['component' => self::OLD]);
        $columns = $DB->get_columns('notifications');
        foreach (['contexturl', 'customdata', 'fullmessage', 'fullmessagehtml', 'smallmessage'] as $name) {
            if (isset($columns[$name])) {
                $DB->replace_all_text('notifications', $columns[$name], 'tekoayvurenda', 'tekoayvurenda');
            }
        }
        return $count;
    }

    /**
     * The names a site gave the plugins in its own language (the language customisation tool): its files in the
     * site's data folder and its records, under the new names. One already there is left as it is.
     *
     * @return int How many files came over.
     */
    public static function copy_language(): int {
        global $CFG, $DB;
        $count = 0;
        $root = $CFG->langlocalroot ?? $CFG->dataroot . '/lang';
        foreach (glob($root . '/*_local', GLOB_ONLYDIR) ?: [] as $dir) {
            foreach (self::LANG as $from => $to) {
                if (is_readable("$dir/$from.php") && !file_exists("$dir/$to.php")) {
                    $text = str_replace(array_keys(self::LANG), array_values(self::LANG), file_get_contents("$dir/$from.php"));
                    if (file_put_contents("$dir/$to.php", $text) !== false) {
                        $count++;
                    }
                }
            }
        }
        $dbman = $DB->get_manager();
        if ($dbman->table_exists('tool_customlang') && $dbman->table_exists('tool_customlang_components')) {
            foreach (self::LANG as $from => $to) {
                $old = $DB->get_field('tool_customlang_components', 'id', ['name' => $from]);
                if (!$old) {
                    continue;
                }
                $new = $DB->get_field('tool_customlang_components', 'id', ['name' => $to])
                    ?: $DB->insert_record('tool_customlang_components', ['name' => $to, 'version' => '']);
                $strings = $DB->get_records_select('tool_customlang', 'componentid = ? AND local IS NOT NULL', [$old]);
                foreach ($strings as $string) {
                    if (
                        !$DB->record_exists(
                            'tool_customlang',
                            ['lang' => $string->lang, 'componentid' => $new, 'stringid' => $string->stringid]
                        )
                    ) {
                        unset($string->id);
                        $string->componentid = $new;
                        $DB->insert_record('tool_customlang', $string);
                    }
                }
            }
        }
        get_string_manager()->reset_caches();
        return $count;
    }

    /**
     * Row counts of each table, old and new, while the old plugin is still here: what a site checks before uninstalling.
     *
     * @return array<string, int[]> Table (without prefix) to [old, new].
     */
    public static function compare(): array {
        global $DB;
        $dbman = $DB->get_manager();
        $counts = [];
        foreach (self::tables() as $table) {
            $new = $table->getName();
            $old = self::old_table($new);
            $counts[substr($new, strlen(self::NEW) + 1)] = [
                $dbman->table_exists($old) ? $DB->count_records($old) : -1,
                $DB->count_records($new),
            ];
        }
        $counts['files'] = [
            $DB->count_records('files', ['component' => self::OLD]),
            $DB->count_records('files', ['component' => self::NEW]),
        ];
        return $counts;
    }

    /**
     * The plugin's tables, as its install.xml describes them.
     *
     * @return \xmldb_table[]
     */
    private static function tables(): array {
        global $CFG;
        require_once($CFG->libdir . '/ddllib.php');
        $file = new \xmldb_file(__DIR__ . '/../../db/install.xml');
        $file->loadXMLStructure();
        return $file->getStructure()->getTables();
    }

    /**
     * The old plugin's name for one of these tables.
     *
     * @param string $table
     * @return string
     */
    private static function old_table(string $table): string {
        return self::OLD . substr($table, strlen(self::NEW));
    }
}
