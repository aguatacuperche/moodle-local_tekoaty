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
 * The classes of local_oksigeniaaty, the old name of this plugin until 21 December 2026, as aliases of the new ones: the
 * app on people's phones opens \local_oksigeniaaty\output\mobile (a child's page) until it is updated, and the plugins
 * that call \local_oksigeniaaty\api keep working while they move to their teko names (shared/nombres-teko.md in hq).
 *
 * Remove with the rest of the double names.
 *
 * @package    local_tekoaty
 * @copyright  2026 Oksigenia SL <dev@oksigenia.cc>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$renamedclasses = [
    'local_oksigeniaaty\\api' => 'local_tekoaty\\api',
    'local_oksigeniaaty\\check\\appready' => 'local_tekoaty\\check\\appready',
    'local_oksigeniaaty\\check\\loginform' => 'local_tekoaty\\check\\loginform',
    'local_oksigeniaaty\\event\\app_signin_needs_factor' => 'local_tekoaty\\event\\app_signin_needs_factor',
    'local_oksigeniaaty\\event\\link_issued' => 'local_tekoaty\\event\\link_issued',
    'local_oksigeniaaty\\event\\pin_cleared' => 'local_tekoaty\\event\\pin_cleared',
    'local_oksigeniaaty\\event\\pin_failed' => 'local_tekoaty\\event\\pin_failed',
    'local_oksigeniaaty\\event\\pin_locked' => 'local_tekoaty\\event\\pin_locked',
    'local_oksigeniaaty\\external\\family_claim' => 'local_tekoaty\\external\\family_claim',
    'local_oksigeniaaty\\external\\get_notices' => 'local_tekoaty\\external\\get_notices',
    'local_oksigeniaaty\\external\\get_user_style' => 'local_tekoaty\\external\\get_user_style',
    'local_oksigeniaaty\\external\\mark_notice_unread' => 'local_tekoaty\\external\\mark_notice_unread',
    'local_oksigeniaaty\\external\\notes' => 'local_tekoaty\\external\\notes',
    'local_oksigeniaaty\\external\\post_to_class' => 'local_tekoaty\\external\\post_to_class',
    'local_oksigeniaaty\\external\\proposal_send' => 'local_tekoaty\\external\\proposal_send',
    'local_oksigeniaaty\\external\\renew' => 'local_tekoaty\\external\\renew',
    'local_oksigeniaaty\\external\\set_pin' => 'local_tekoaty\\external\\set_pin',
    'local_oksigeniaaty\\hook_callbacks' => 'local_tekoaty\\hook_callbacks',
    'local_oksigeniaaty\\local\\appcss' => 'local_tekoaty\\local\\appcss',
    'local_oksigeniaaty\\local\\bell' => 'local_tekoaty\\local\\bell',
    'local_oksigeniaaty\\local\\brand' => 'local_tekoaty\\local\\brand',
    'local_oksigeniaaty\\local\\bridgepage' => 'local_tekoaty\\local\\bridgepage',
    'local_oksigeniaaty\\local\\browserpages' => 'local_tekoaty\\local\\browserpages',
    'local_oksigeniaaty\\local\\channels' => 'local_tekoaty\\local\\channels',
    'local_oksigeniaaty\\local\\commonmail' => 'local_tekoaty\\local\\commonmail',
    'local_oksigeniaaty\\local\\familyaccount' => 'local_tekoaty\\local\\familyaccount',
    'local_oksigeniaaty\\local\\freshness' => 'local_tekoaty\\local\\freshness',
    'local_oksigeniaaty\\local\\from_oksigenia' => 'local_tekoaty\\local\\from_oksigenia',
    'local_oksigeniaaty\\local\\h5pinapp' => 'local_tekoaty\\local\\h5pinapp',
    'local_oksigeniaaty\\local\\homecards' => 'local_tekoaty\\local\\homecards',
    'local_oksigeniaaty\\local\\linkmail' => 'local_tekoaty\\local\\linkmail',
    'local_oksigeniaaty\\local\\linkroster' => 'local_tekoaty\\local\\linkroster',
    'local_oksigeniaaty\\local\\linksender' => 'local_tekoaty\\local\\linksender',
    'local_oksigeniaaty\\local\\loginkey' => 'local_tekoaty\\local\\loginkey',
    'local_oksigeniaaty\\local\\mfagate' => 'local_tekoaty\\local\\mfagate',
    'local_oksigeniaaty\\local\\notes' => 'local_tekoaty\\local\\notes',
    'local_oksigeniaaty\\local\\notices' => 'local_tekoaty\\local\\notices',
    'local_oksigeniaaty\\local\\pin' => 'local_tekoaty\\local\\pin',
    'local_oksigeniaaty\\local\\pinreset' => 'local_tekoaty\\local\\pinreset',
    'local_oksigeniaaty\\local\\proposal' => 'local_tekoaty\\local\\proposal',
    'local_oksigeniaaty\\local\\proposal_receiver' => 'local_tekoaty\\local\\proposal_receiver',
    'local_oksigeniaaty\\local\\proposals' => 'local_tekoaty\\local\\proposals',
    'local_oksigeniaaty\\local\\qrdesign' => 'local_tekoaty\\local\\qrdesign',
    'local_oksigeniaaty\\local\\sendapp' => 'local_tekoaty\\local\\sendapp',
    'local_oksigeniaaty\\local\\teko' => 'local_tekoaty\\local\\teko',
    'local_oksigeniaaty\\local\\template' => 'local_tekoaty\\local\\template',
    'local_oksigeniaaty\\local\\tokenexchange' => 'local_tekoaty\\local\\tokenexchange',
    'local_oksigeniaaty\\local\\work' => 'local_tekoaty\\local\\work',
    'local_oksigeniaaty\\local\\yourwork' => 'local_tekoaty\\local\\yourwork',
    'local_oksigeniaaty\\observer' => 'local_tekoaty\\observer',
    'local_oksigeniaaty\\output\\mobile' => 'local_tekoaty\\output\\mobile',
    'local_oksigeniaaty\\output\\sendapp' => 'local_tekoaty\\output\\sendapp',
    'local_oksigeniaaty\\privacy\\provider' => 'local_tekoaty\\privacy\\provider',
    'local_oksigeniaaty\\task\\h5p_in_app' => 'local_tekoaty\\task\\h5p_in_app',
    'local_oksigeniaaty\\task\\proposal_forward' => 'local_tekoaty\\task\\proposal_forward',
    'local_oksigeniaaty\\task\\proposal_received' => 'local_tekoaty\\task\\proposal_received',
    'local_oksigeniaaty\\task\\proposal_round' => 'local_tekoaty\\task\\proposal_round',
    'local_oksigeniaaty\\task\\proposal_tell' => 'local_tekoaty\\task\\proposal_tell',
    'local_oksigeniaaty\\task\\send_links' => 'local_tekoaty\\task\\send_links',
    'local_oksigeniaaty\\task\\settle_notices' => 'local_tekoaty\\task\\settle_notices',
];
