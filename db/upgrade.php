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
 * Upgrades of the plugin's tables.
 *
 * local_tekoaty starts on 21 December 2026 with the tables of local_oksigeniaaty as they were in its last version
 * (0.6.19-dev), renamed by db/install.php; their earlier upgrades are in the history of local_oksigeniaaty.
 *
 * @package    local_tekoaty
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion The version installed.
 * @return bool
 */
function xmldb_local_tekoaty_upgrade(int $oldversion): bool {
    if ($oldversion < 2026122202) {
        // The App Store address without the app's old name in it; a site that set another one keeps it.
        if (get_config('local_tekoaty', 'iosstoreurl') === 'https://apps.apple.com/app/oksigenia-aty/id6833200207') {
            set_config('iosstoreurl', 'https://apps.apple.com/app/id6833200207', 'local_tekoaty');
        }
        upgrade_plugin_savepoint(true, 2026122202, 'local', 'tekoaty');
    }

    return true;
}
