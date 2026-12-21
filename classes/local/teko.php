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
 * The move of the plugins from tipo_oksigenia… to tipo_teko… (21 December 2026), while a site may have some plugins with
 * each name: the other plugins are called by their new class first and, if the site still has the old one, by the old;
 * a component stored with either name is the same owner; and a callback is looked for with both suffixes.
 *
 * Remove when no site keeps a plugin with the old name and no app is left without the update.
 *
 * @package    local_tekoaty
 * @copyright  2026 Oksigenia SL <dev@oksigenia.cc>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class teko {
    /**
     * The old name of a component, class or callback suffix: local_tekomeals is local_oksigeniameals, and teko_work
     * (Tembiapo's) is oksigenia_work.
     *
     * @param string $name A name with teko.
     * @return string The same name with oksigenia.
     */
    public static function old(string $name): string {
        return (string) preg_replace('/(?<![a-z])((?:local|message|block|factor)_)?teko(?=[a-z_])/', '$1oksigenia', $name);
    }

    /**
     * The new name of a component, class or callback suffix: local_oksigeniameals is local_tekomeals.
     *
     * @param string $name A name with oksigenia or teko.
     * @return string The same name with teko.
     */
    public static function new(string $name): string {
        return (string) preg_replace('/(?<![a-z])((?:local|message|block|factor)_)?oksigenia(?=[a-z_])/', '$1teko', $name);
    }

    /**
     * The class to call: the new one if the site has it, otherwise the old one, otherwise null.
     *
     * @param string $class The class with its new name, such as \local_tekomarandu\api.
     * @return string|null The class that exists.
     */
    public static function cls(string $class): ?string {
        if (class_exists($class)) {
            return $class;
        }
        $old = self::old($class);

        return $old !== $class && class_exists($old) ? $old : null;
    }

    /**
     * Whether two components are the same plugin, with either name.
     *
     * @param string $a A component.
     * @param string $b Another.
     * @return bool Whether they are the same one.
     */
    public static function same(string $a, string $b): bool {
        return self::new($a) === self::new($b);
    }

    /**
     * The plugins with a callback, by both suffixes, each plugin once: its new function if it has both.
     *
     * @param string $suffix The suffix with its new name, such as tekofamily_links.
     * @return array As get_plugins_with_function(): [type => [name => function]].
     */
    public static function plugins_with_function(string $suffix): array {
        $found = get_plugins_with_function($suffix);
        $old = self::old($suffix);
        if ($old === $suffix) {
            return $found;
        }
        foreach (get_plugins_with_function($old) as $type => $plugins) {
            foreach ($plugins as $name => $function) {
                // A plugin with both names on one site cannot be (the migration uninstalls the old), but the same plugin
                // answering to both suffixes is called once.
                $found[$type][$name] ??= $function;
            }
        }

        return $found;
    }

    /**
     * Trigger one of Family's events, and the same event with its old name (\local_oksigeniafamily\event\…) for the
     * plugins that still observe that one. A plugin that observes both should skip the old one when Family has the new
     * name (class_exists('\local_tekofamily\api')), or it will do its work twice.
     *
     * @param \core\event\base $event One of Family's events, created.
     * @return void
     */
    public static function trigger(\core\event\base $event): void {
        $event->trigger();
        $short = substr(strrchr(get_class($event), '\\'), 1);
        $old = '\\local_oksigeniafamily\\event\\' . $short;
        // With the old plugin still on disk (during the migration) its own class is there; afterwards, the copies.
        if (!class_exists($old)) {
            require_once(__DIR__ . '/../../legacy/events.php');
        }
        if (!class_exists($old)) {
            return;
        }
        $data = $event->get_data();
        $params = ['context' => \context::instance_by_id((int) $data['contextid'])];
        foreach (['objectid', 'relateduserid', 'courseid', 'other', 'anonymous'] as $key) {
            if (isset($data[$key])) {
                $params[$key] = $data[$key];
            }
        }
        $params['userid'] = $data['userid'];
        try {
            $old::create($params)->trigger();
        } catch (\Throwable $e) {
            // Whatever an old observer does, the new event already went out.
            debugging('Family: the event with its old name: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * The name a plugin has on this site: the new one if it is installed with it, the old one if only that is, or the
     * same name.
     *
     * @param string $component A component with either name.
     * @return string The component as the site has it.
     */
    public static function installed(string $component): string {
        foreach ([self::new($component), self::old($component)] as $name) {
            if (\core_component::get_component_directory($name)) {
                return $name;
            }
        }

        return $component;
    }

    /**
     * Both names of a component that moves to teko, the new one first; any other component alone.
     *
     * @param string $component A component with either name.
     * @return string[] Its names.
     */
    public static function names(string $component): array {
        $new = self::new($component);
        if (!in_array(self::old($new), from_oksigenia::TEKO, true)) {
            return [$component];
        }

        return array_values(array_unique([$new, self::old($new)]));
    }
}
