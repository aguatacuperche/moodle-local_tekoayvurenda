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
 * Tests for the library brought over from the plugin's earlier name.
 *
 * @package    local_tekoayvurenda
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_tekoayvurenda\local;

/**
 * A site with the old plugin, made here: its tables with what this test puts in the new ones, which are left empty.
 *
 * @covers \local_tekoayvurenda\local\migration
 */
#[\PHPUnit\Framework\Attributes\CoversClass(migration::class)]
final class migration_test extends \advanced_testcase {
    /** @var string The old plugin. */
    private const OLD = 'local_tekoayvurenda';

    /** @var string Prefix of the plugin tables. */
    private const T = 'local_tekoayvurenda_';

    /** @var string[] The old tables made for a test. */
    private array $made = [];

    /** @var string|null The language folder of a test. */
    private ?string $langroot = null;

    protected function tearDown(): void {
        global $DB;
        $dbman = $DB->get_manager();
        foreach ($this->made as $name) {
            if ($dbman->table_exists($name)) {
                $dbman->drop_table(new \xmldb_table($name));
            }
        }
        $this->made = [];
        if ($this->langroot) {
            remove_dir($this->langroot);
        }
        parent::tearDown();
    }

    /**
     * The old plugin's tables, with the rows the new ones have now, and the new ones emptied; and the old plugin's
     * version.
     *
     * @param int $version
     */
    private function make_old(int $version = migration::FROM): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/ddllib.php');
        $dbman = $DB->get_manager();
        $file = new \xmldb_file($CFG->dirroot . '/local/tekoayvurenda/db/install.xml');
        $file->loadXMLStructure();
        foreach ($file->getStructure()->getTables() as $table) {
            $new = $table->getName();
            $old = self::OLD . substr($new, strlen('local_tekoayvurenda'));
            $table->setName($old);
            $dbman->create_table($table);
            $this->made[] = $old;
            $DB->execute('INSERT INTO {' . $old . '} SELECT * FROM {' . $new . '}');
            $DB->delete_records($new);
        }
        set_config('version', $version, self::OLD);
    }

    /**
     * Everything comes over as it was, the old plugin stays as it was apart from its tasks and each person's preferences
     * of its own, and what the new one makes afterwards takes the next ids.
     */
    public function test_run(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->assertSame('none', migration::state());

        /** @var \local_tekoayvurenda_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('local_tekoayvurenda');
        $library = $gen->create_library(['slug' => 'central', 'name' => 'Sala del faro']);
        $item = $gen->create_item(['libraryid' => $library->id]);
        $reader = $gen->create_reader(['entityid' => $library->entityid]);
        $loan = $gen->create_loan(['itemid' => $item->id, 'readerid' => $reader->id, 'libraryid' => $library->id]);
        $libraries = $DB->count_records(self::T . 'library');
        $this->make_old();
        $this->assertSame('ready', migration::state());

        // Its settings, with a secret; a default of its notifications; its files; a role narrowed; a task the site moved;
        // a person's preference; a notification already sent; and a name given in the site's language.
        set_config('mailsecret', 'secreto-de-prueba', self::OLD);
        set_config('message_provider_' . self::OLD . '_overdue_enabled', 'email', 'message');
        $context = \context_system::instance();
        $fs = get_file_storage();
        $fs->create_file_from_string(['contextid' => $context->id, 'component' => self::OLD, 'filearea' => 'cover',
            'itemid' => (int) $item->recordid, 'filepath' => '/', 'filename' => 'portada.jpg'], 'portada');
        $manager = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $DB->delete_records_select('role_capabilities', $DB->sql_like('capability', '?'), ['local/tekoayvurenda:%']);
        $DB->insert_record('role_capabilities', ['contextid' => $context->id, 'roleid' => $manager,
            'capability' => 'local/tekoayvurenda:view', 'permission' => CAP_ALLOW, 'timemodified' => time(),
            'modifierid' => 0]);
        $DB->insert_record('task_scheduled', ['component' => self::OLD,
            'classname' => '\\' . self::OLD . '\\task\\send_notices', 'minute' => '7', 'hour' => '6', 'day' => '*',
            'month' => '*', 'dayofweek' => '*', 'customised' => 1, 'disabled' => 0, 'lastruntime' => 0, 'nextruntime' => 0]);
        $user = $this->getDataGenerator()->create_user();
        set_user_preference(self::OLD . '_cardlook', 'sea', $user);
        $DB->insert_record('notifications', ['useridfrom' => $user->id, 'useridto' => $user->id, 'subject' => 'Vence',
            'fullmessage' => 'x', 'fullmessageformat' => FORMAT_PLAIN, 'fullmessagehtml' => '', 'smallmessage' => '',
            'component' => self::OLD, 'eventtype' => 'overdue', 'timecreated' => time(),
            'contexturl' => $CFG->wwwroot . '/local/tekoayvurenda/mine.php']);
        $this->langroot = make_request_directory() . '/lang';
        $CFG->langlocalroot = $this->langroot;
        check_dir_exists($this->langroot . '/es_local');
        file_put_contents(
            $this->langroot . '/es_local/' . self::OLD . '.php',
            "<?php\n\$string['pluginname'] = 'Biblioteca';\n"
        );

        $done = migration::run();
        $this->assertSame('done', migration::state());
        $this->assertSame($libraries, $done['library']);
        // The file and the folder Moodle records for it.
        $this->assertSame($DB->count_records('files', ['component' => self::OLD]), $done['files']);
        // The old plugin's rows are still there, the same: what a site compares before uninstalling it.
        foreach (migration::compare() as $what => [$old, $now]) {
            $this->assertSame($old, $now, $what);
        }

        // The same ids and codes.
        $this->assertSame('Sala del faro', $DB->get_field(self::T . 'library', 'name', ['id' => $library->id]));
        $this->assertSame($reader->cardcode, $DB->get_field(self::T . 'reader', 'cardcode', ['id' => $reader->id]));
        $this->assertTrue($DB->record_exists(self::T . 'loan', ['id' => $loan->id, 'itemid' => $item->id]));
        // What is made afterwards takes the next id.
        $this->assertGreaterThan((int) $library->id, (int) $gen->create_library()->id);

        $this->assertSame('secreto-de-prueba', get_config('local_tekoayvurenda', 'mailsecret'));
        $this->assertNotEquals(migration::FROM, (int) get_config('local_tekoayvurenda', 'version'));
        $this->assertSame('email', get_config('message', 'message_provider_local_tekoayvurenda_overdue_enabled'));
        $this->assertTrue($fs->file_exists(
            $context->id,
            'local_tekoayvurenda',
            'cover',
            (int) $item->recordid,
            '/',
            'portada.jpg'
        ));
        $this->assertTrue($fs->file_exists($context->id, self::OLD, 'cover', (int) $item->recordid, '/', 'portada.jpg'));

        // The manager can see the library, and nothing else: as the site had left it.
        $rows = $DB->get_records_select(
            'role_capabilities',
            'roleid = ? AND ' . $DB->sql_like('capability', '?'),
            [$manager, 'local/tekoayvurenda:%']
        );
        $this->assertSame(['local/tekoayvurenda:view'], array_values(array_map(fn($r) => $r->capability, $rows)));

        $new = $DB->get_record('task_scheduled', ['classname' => '\\local_tekoayvurenda\\task\\send_notices']);
        $this->assertSame(['7', '6', '1'], [$new->minute, $new->hour, (string) $new->customised]);
        $this->assertSame('1', (string) $DB->get_field(
            'task_scheduled',
            'disabled',
            ['classname' => '\\' . self::OLD . '\\task\\send_notices']
        ));

        $pref = fn(string $name) => $DB->get_field('user_preferences', 'value', ['userid' => $user->id, 'name' => $name]);
        $this->assertSame('sea', $pref('local_tekoayvurenda_cardlook'));
        $this->assertFalse($pref(self::OLD . '_cardlook'));
        $note = $DB->get_record('notifications', ['useridto' => $user->id]);
        $this->assertSame('local_tekoayvurenda', $note->component);
        $this->assertStringEndsWith('/local/tekoayvurenda/mine.php', $note->contexturl);
        $this->assertSame(
            "<?php\n\$string['pluginname'] = 'Biblioteca';\n",
            file_get_contents($this->langroot . '/es_local/local_tekoayvurenda.php')
        );
    }

    /**
     * An old plugin older than 1.23.0, or a new one with data of its own, is left alone.
     */
    public function test_not_ready(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        /** @var \local_tekoayvurenda_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('local_tekoayvurenda');
        $gen->create_library();
        $this->make_old(migration::FROM - 1);
        $this->assertSame('old', migration::state());
        set_config('version', migration::FROM, self::OLD);
        $gen->create_library();
        $this->assertSame('busy', migration::state());
        $this->expectException(\coding_exception::class);
        migration::run();
    }
}
