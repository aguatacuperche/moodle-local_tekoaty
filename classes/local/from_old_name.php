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

namespace local_tekoaty\local;

/**
 * The move of a site's data from the plugin's old name (tipo_oksigenia…) to its new one (tipo_teko…), on the install
 * of the new plugin, with the old one still on disk.
 *
 * Moodle has just made the new plugin's tables, empty, and calls db/install.php before it registers the plugin's
 * capabilities, web service functions, tasks and message providers. So here:
 *
 * - the rows of each old table are copied into its new one, with the same ids. The old tables stay as they were, so the
 *   old plugin's code, if it is still on disk, does not break before it is uninstalled (that drops them);
 * - the settings, the site's message defaults, the files, the user preferences, the tasks (with a schedule of their
 *   own, or waiting to run), the user keys of the plugin's links, the notifications already received and the plugin's
 *   web service functions and services (with their tokens) pass to the new name;
 * - the addresses of the old plugin kept in the site's settings point to the new one.
 *
 * The capabilities are copied by Moodle itself (clonepermissionsfrom in db/access.php), in every context. Afterwards the
 * old plugin is uninstalled: what it still owns is empty or was already copied. The same class, with each plugin's
 * namespace, in local_tekoaty, local_tekofamily and factor_tekoaty.
 *
 * @package    local_tekoaty
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class from_old_name {
    /** @var string[] The plugins that move to teko (hq, docs/decisiones.md, 21-12-2026), as their components store them. */
    public const TEKO = [
        'local_oksigeniameals', 'local_oksigeniaeguahe', 'local_oksigeniaeguahearte', 'local_oksigeniamarandu',
        'message_oksigeniamarandu', 'local_oksigeniahechauka', 'local_oksigeniamitamichi', 'local_oksigeniafamily',
        'local_oksigeniaayvurenda', 'local_oksigeniaayvurendaarte', 'block_oksigeniaayvurenda', 'local_oksigeniaaty',
        'factor_oksigeniaaty', 'block_oksigeniatembiapo', 'local_oksigeniaclasstools',
    ];

    /** @var string[] Tables of Moodle with a component column whose rows are the plugin's own and keep working. */
    private const COMPONENT_TABLES = ['notifications', 'event', 'favourite', 'tag_instance', 'comments', 'rating'];

    /**
     * Move everything of the old plugin to the new one, if the site had the old one.
     *
     * @param string $old The old component, such as local_oksigeniafamily.
     * @param string $new The new component, such as local_tekofamily.
     * @param string $installxml The new plugin's db/install.xml.
     * @param string[] $paths The old plugin's web path => the new one, such as /local/oksigeniafamily/.
     * @param string[] $keyscripts The scripts of the plugin's user keys (user_private_key) => their new names.
     * @return array What was moved, by kind, for the upgrade's output and the tests.
     */
    public static function run(string $old, string $new, string $installxml, array $paths, array $keyscripts = []): array {
        global $DB;

        $moved = [];
        if (!$DB->record_exists('config_plugins', ['plugin' => $old, 'name' => 'version'])) {
            return $moved;
        }
        $moved['tables'] = self::tables($old, $new, $installxml);
        $moved['settings'] = self::settings($old, $new, $paths);
        $moved['paths'] = self::paths($paths);
        $moved['app'] = self::app_settings($old, $new);
        $moved['files'] = self::files($old, $new);
        $moved['preferences'] = self::preferences($old, $new);
        $moved['tasks'] = self::tasks($old, $new);
        $moved['functions'] = self::functions($old, $new);
        $moved['keys'] = self::keys($keyscripts);
        $moved['rows'] = self::component_rows($old, $new);
        // Whatever the caches keep of the old plugin's tables or settings.
        purge_all_caches();

        return $moved;
    }

    /**
     * The rows of each old table, into its new one (just made, empty), with the same ids; then the new table's sequence
     * goes on from the last id. Only the columns both tables have: the new table is the old one's last version.
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @param string $installxml The new plugin's db/install.xml.
     * @return int How many tables.
     */
    private static function tables(string $old, string $new, string $installxml): int {
        global $DB;
        $dbman = $DB->get_manager();
        $file = new \xmldb_file($installxml);
        if (!$file->loadXMLStructure()) {
            throw new \coding_exception('Cannot read ' . $installxml);
        }
        $count = 0;
        foreach ($file->getStructure()->getTables() as $table) {
            $newname = $table->getName();
            $oldname = $old . substr($newname, strlen($new));
            if (strpos($newname, $new) !== 0 || !$dbman->table_exists($oldname) || !$dbman->table_exists($newname)) {
                continue;
            }
            // Never over data: the new table must be the one Moodle has just made.
            if ($DB->count_records($newname) > 0) {
                throw new \moodle_exception('generalexceptionmessage', 'error', '', "$newname is not empty");
            }
            $columns = array_intersect(array_keys($DB->get_columns($newname)), array_keys($DB->get_columns($oldname)));
            $list = implode(', ', $columns);
            $DB->execute("INSERT INTO {{$newname}} ($list) SELECT $list FROM {{$oldname}}");
            $dbman->reset_sequence(new \xmldb_table($newname));
            $count++;
        }

        return $count;
    }

    /**
     * The old plugin's settings, and the site's defaults for its notifications (plugin «message»), with the new name.
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @param string[] $paths Old web path => new.
     * @return int How many settings.
     */
    private static function settings(string $old, string $new, array $paths): int {
        global $DB;
        $count = 0;
        foreach ($DB->get_records('config_plugins', ['plugin' => $old]) as $row) {
            if ($row->name === 'version') {
                continue;
            }
            $value = $row->value === $old ? $new : strtr((string) $row->value, $paths);
            set_config($row->name, $value, $new);
            $count++;
        }
        $like = $DB->sql_like('name', ':name');
        $rows = $DB->get_records_select(
            'config_plugins',
            "plugin = 'message' AND $like",
            ['name' => '%' . $DB->sql_like_escape('_provider_' . $old . '_') . '%']
        );
        foreach ($rows as $row) {
            set_config(str_replace('_provider_' . $old . '_', '_provider_' . $new . '_', $row->name), $row->value, 'message');
            $count++;
        }

        return $count;
    }

    /**
     * The old plugin's addresses kept in the site's settings (the app's CSS, a menu entry), to the new plugin's.
     *
     * @param string[] $paths Old web path => new.
     * @return int How many settings changed.
     */
    private static function paths(array $paths): int {
        global $DB;
        $count = 0;
        foreach ($paths as $from => $to) {
            $like = $DB->sql_like('value', ':value');
            $params = ['value' => '%' . $DB->sql_like_escape($from) . '%'];
            foreach ($DB->get_records_select('config', $like, $params) as $row) {
                set_config($row->name, str_replace($from, $to, $row->value));
                $count++;
            }
            foreach ($DB->get_records_select('config_plugins', $like, $params) as $row) {
                set_config($row->name, str_replace($from, $to, $row->value), $row->plugin);
                $count++;
            }
        }

        return $count;
    }

    /**
     * The app's settings that name the plugin, with its new name: the features turned off for the app
     * (CoreUserDelegate_local_oksigeniaaty_calendar) and the app's own strings. The URL scheme, oksigeniaaty, is not a
     * component, and stays.
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @return int How many settings changed.
     */
    private static function app_settings(string $old, string $new): int {
        global $DB;
        $count = 0;
        $like = $DB->sql_like('value', ':value');
        $rows = $DB->get_records_select(
            'config_plugins',
            "plugin = 'tool_mobile' AND $like",
            ['value' => '%' . $DB->sql_like_escape($old) . '%']
        );
        foreach ($rows as $row) {
            set_config($row->name, str_replace($old, $new, $row->value), 'tool_mobile');
            $count++;
        }

        return $count;
    }

    /**
     * The old plugin's files, to the new component, with the hash of their new path.
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @return int How many files.
     */
    private static function files(string $old, string $new): int {
        global $DB;
        $count = 0;
        $rs = $DB->get_recordset('files', ['component' => $old], 'id', 'id, contextid, filearea, itemid, filepath, filename');
        foreach ($rs as $file) {
            $DB->update_record('files', (object) [
                'id' => $file->id,
                'component' => $new,
                'pathnamehash' => \file_storage::get_pathname_hash(
                    (int) $file->contextid,
                    $new,
                    $file->filearea,
                    (int) $file->itemid,
                    $file->filepath,
                    $file->filename
                ),
            ]);
            $count++;
        }
        $rs->close();

        return $count;
    }

    /**
     * The user preferences with the old name inside (the plugin's own, and its notifications'), renamed.
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @return int How many preferences.
     */
    private static function preferences(string $old, string $new): int {
        global $DB;
        $count = 0;
        $like = $DB->sql_like('name', ':name');
        $rs = $DB->get_recordset_select(
            'user_preferences',
            $like,
            ['name' => '%' . $DB->sql_like_escape($old) . '%'],
            'id',
            'id, userid, name'
        );
        foreach ($rs as $pref) {
            $name = str_replace($old, $new, $pref->name);
            if ($DB->record_exists('user_preferences', ['userid' => $pref->userid, 'name' => $name])) {
                continue;
            }
            $DB->set_field('user_preferences', 'name', $name, ['id' => $pref->id]);
            $count++;
        }
        $rs->close();

        return $count;
    }

    /**
     * The scheduled tasks (with their schedule, if the site changed it) and the ad hoc tasks still waiting, to the new
     * plugin's classes. Moodle then sets the defaults of the scheduled ones that kept the plugin's own.
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @return int How many tasks.
     */
    private static function tasks(string $old, string $new): int {
        global $DB;
        $count = 0;
        foreach (['task_scheduled', 'task_adhoc'] as $table) {
            foreach ($DB->get_records($table, ['component' => $old], 'id', 'id, classname') as $task) {
                $DB->update_record($table, (object) [
                    'id' => $task->id,
                    'component' => $new,
                    'classname' => self::new_class($old, $new, $task->classname),
                ]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * The old plugin's web service functions and services, to the new plugin: the new one declares the old names too
     * (db/services.php), for the apps that still call them, and a function's name is unique. A service keeps its
     * tokens.
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @return int How many functions and services.
     */
    private static function functions(string $old, string $new): int {
        global $DB;
        $count = 0;
        foreach ($DB->get_records('external_functions', ['component' => $old]) as $function) {
            $DB->update_record('external_functions', (object) [
                'id' => $function->id,
                'component' => $new,
                'classname' => self::new_class($old, $new, $function->classname),
            ]);
            $count++;
        }
        foreach ($DB->get_records('external_services', ['component' => $old], 'id', 'id') as $service) {
            $DB->set_field('external_services', 'component', $new, ['id' => $service->id]);
            $count++;
        }

        return $count;
    }

    /**
     * The user keys of the plugin's links (a sign-in link, a letter's QR), for the new plugin's pages.
     *
     * @param string[] $scripts Old script => new.
     * @return int How many keys.
     */
    private static function keys(array $scripts): int {
        global $DB;
        $count = 0;
        foreach ($scripts as $from => $to) {
            $count += $DB->count_records('user_private_key', ['script' => $from]);
            $DB->set_field('user_private_key', 'script', $to, ['script' => $from]);
        }

        return $count;
    }

    /**
     * Rows of Moodle that name the plugin (its notifications, its calendar events, favourites, tags, comments,
     * ratings), and, in the plugin's own tables, the components of the plugins that move to teko (shared/nombres-teko.md
     * in hq, point 3).
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @return int How many rows.
     */
    private static function component_rows(string $old, string $new): int {
        global $DB;
        $dbman = $DB->get_manager();
        $count = 0;
        foreach (self::COMPONENT_TABLES as $table) {
            if (!$dbman->field_exists($table, 'component')) {
                continue;
            }
            $count += $DB->count_records($table, ['component' => $old]);
            $DB->set_field($table, 'component', $new, ['component' => $old]);
        }
        foreach ($DB->get_tables(false) as $table) {
            if (strpos($table, $new . '_') !== 0) {
                continue;
            }
            foreach (['component', 'plugin', 'tool'] as $column) {
                if (!$dbman->field_exists($table, $column)) {
                    continue;
                }
                foreach (self::TEKO as $component) {
                    $count += $DB->count_records($table, [$column => $component]);
                    $DB->set_field($table, $column, teko::new($component), [$column => $component]);
                }
            }
        }

        return $count;
    }

    /**
     * A class of the old plugin with the new plugin's name.
     *
     * @param string $old The old component.
     * @param string $new The new component.
     * @param string $class The class, with or without the first backslash.
     * @return string The new class.
     */
    private static function new_class(string $old, string $new, string $class): string {
        return (string) preg_replace('/^(\\\\?)' . preg_quote($old, '/') . '\\\\/', '$1' . $new . '\\\\', $class);
    }
}
