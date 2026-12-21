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
 * Install hook for local_tekoaty: on a site with local_oksigeniaaty, its data passes to the new name.
 *
 * @package    local_tekoaty
 * @copyright  2026 Oksigenia SL <dev@oksigenia.cc>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Take the data of local_oksigeniaaty, the old name of this plugin until 21 December 2026, if the site has it (the old
 * plugin is uninstalled afterwards); then point the app's remote CSS at this plugin, unless the site set its own.
 *
 * @return bool
 */
function xmldb_local_tekoaty_install(): bool {
    global $CFG;
    \local_tekoaty\local\from_oksigenia::run(
        'local_oksigeniaaty',
        'local_tekoaty',
        __DIR__ . '/install.xml',
        ['/local/oksigeniaaty/' => '/local/tekoaty/'],
        [
            'local_oksigeniaaty/login' => 'local_tekoaty/login',
            'local_oksigeniaaty/resetpin' => 'local_tekoaty/resetpin',
            'local_oksigeniaaty/issued' => 'local_tekoaty/issued',
            'local_oksigeniaaty/mfalaunch' => 'local_tekoaty/mfalaunch',
        ]
    );
    require_once($CFG->dirroot . '/local/tekoaty/lib.php');
    local_tekoaty_refresh_appcss();
    return true;
}
