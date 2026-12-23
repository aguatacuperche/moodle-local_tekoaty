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
 * Administration: the design each site shows in the Aty app (and in the official Moodle app).
 *
 * These settings feed the per-site home tab and the remote CSS. Nothing here is tied to a single client: each hosted
 * Moodle keeps its own values, and the one app dresses itself with them.
 *
 * @package    local_tekoaty
 * @copyright  2026 Eraorahan
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/tekoaty/lib.php');

// Send people their way into the app: for whoever the centre allows, who is not usually an administrator. Where the site
// does not offer the app (offerapp), the page stays but out of the menu.
$hidden = get_config('local_tekoaty', 'offerapp') === '0';
$ADMIN->add('localplugins', new admin_externalpage(
    'local_tekoaty_sendapp',
    new lang_string('sendapp:menu', 'local_tekoaty'),
    new moodle_url('/local/tekoaty/sendapp.php'),
    'local/tekoaty:issuelink',
    $hidden
));

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_tekoaty',
        new lang_string('pluginname', 'local_tekoaty')
    );
    $ADMIN->add('localplugins', $settings);

    // The site's QR code in its brand, to print or download for posters and letters.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_tekoaty_centreqr',
        new lang_string('centreqr:menu', 'local_tekoaty'),
        new moodle_url('/local/tekoaty/centreqr.php'),
        'moodle/site:config',
        $hidden
    ));

    if ($ADMIN->fulltree) {
        // Above everything, when the app would hide the login form the web shows (also in the site status report).
        $loginform = (new \local_tekoaty\check\loginform())->get_result();
        if ($loginform->get_status() !== \core\check\result::OK) {
            $settings->add(new admin_setting_description(
                'local_tekoaty/loginformcheck',
                '',
                $OUTPUT->notification($loginform->get_summary(), \core\output\notification::NOTIFY_WARNING, false)
            ));
        }

        $settings->add(new admin_setting_heading(
            'local_tekoaty/designintro',
            new lang_string('settings:design', 'local_tekoaty'),
            new lang_string('settings:design_desc', 'local_tekoaty')
        ));

        // The brand colour of the site, used for bars, buttons and accents in the app.
        // When it changes, the app's remote CSS (mobilecssurl) is regenerated with a fresh version.
        $brandcolour = new admin_setting_configcolourpicker(
            'local_tekoaty/brandcolour',
            new lang_string('settings:brandcolour', 'local_tekoaty'),
            new lang_string('settings:brandcolour_desc', 'local_tekoaty'),
            '#0a66c2'
        );
        $brandcolour->set_updatedcallback('local_tekoaty_refresh_appcss');
        $settings->add($brandcolour);

        // The home's own heading and welcome are gone since 0.5.60: the band greets the person and says their day, and the
        // site's name is already in the header.

        // A white logo shown over the brand hero on the home tab.
        $settings->add(new admin_setting_configtext(
            'local_tekoaty/homelogourl',
            new lang_string('settings:homelogourl', 'local_tekoaty'),
            new lang_string('settings:homelogourl_desc', 'local_tekoaty'),
            '',
            PARAM_URL
        ));

        // The home shortcuts, one "Label | https://url | fas-icon" per line.
        $settings->add(new admin_setting_configtextarea(
            'local_tekoaty/homeshortcuts',
            new lang_string('settings:homeshortcuts', 'local_tekoaty'),
            new lang_string('settings:homeshortcuts_desc', 'local_tekoaty'),
            '',
            PARAM_RAW
        ));

        // Extra CSS for the app, served after the brand skin. On a Boost Union site its "Additional CSS for Mobile app"
        // box is used instead and this is ignored; it is here for sites without Boost Union. Regenerates the app CSS.
        $extracss = new admin_setting_configtextarea(
            'local_tekoaty/extracss',
            new lang_string('settings:extracss', 'local_tekoaty'),
            new lang_string('settings:extracss_desc', 'local_tekoaty'),
            '',
            PARAM_RAW
        );
        $extracss->set_updatedcallback('local_tekoaty_refresh_appcss');
        $settings->add($extracss);

        // What the app can play on the phone itself.
        $settings->add(new admin_setting_heading(
            'local_tekoaty/content',
            new lang_string('settings:content', 'local_tekoaty'),
            new lang_string('settings:content_desc', 'local_tekoaty')
        ));
        $h5pinapp = new admin_setting_configcheckbox(
            'local_tekoaty/h5pinapp',
            new lang_string('settings:h5pinapp', 'local_tekoaty'),
            new lang_string('settings:h5pinapp_desc', 'local_tekoaty'),
            1
        );
        $h5pinapp->set_updatedcallback('local_tekoaty_h5pinapp_changed');
        $settings->add($h5pinapp);

        // What the families' page shows, for sites with Family.
        $settings->add(new admin_setting_heading(
            'local_tekoaty/family',
            new lang_string('settings:family', 'local_tekoaty'),
            new lang_string('settings:family_desc', 'local_tekoaty')
        ));
        $familyapp = new admin_setting_configcheckbox(
            'local_tekoaty/familyapp',
            new lang_string('settings:familyapp', 'local_tekoaty'),
            new lang_string('settings:familyapp_desc', 'local_tekoaty'),
            0
        );
        $familyapp->set_updatedcallback('local_tekoaty_familyapp_changed');
        $settings->add($familyapp);
        $settings->add(new admin_setting_configcheckbox(
            'local_tekoaty/familyagenda',
            new lang_string('settings:familyagenda', 'local_tekoaty'),
            new lang_string('settings:familyagenda_desc', 'local_tekoaty'),
            1
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_tekoaty/familygrades',
            new lang_string('settings:familygrades', 'local_tekoaty'),
            new lang_string('settings:familygrades_desc', 'local_tekoaty'),
            0
        ));

        // App sign-in: store links shown on the bridge page when the app is not installed.
        $settings->add(new admin_setting_heading(
            'local_tekoaty/signin',
            new lang_string('settings:signin', 'local_tekoaty'),
            new lang_string('settings:signin_desc', 'local_tekoaty')
        ));

        $settings->add(new admin_setting_configtext(
            'local_tekoaty/androidstoreurl',
            new lang_string('settings:androidstoreurl', 'local_tekoaty'),
            new lang_string('settings:androidstoreurl_desc', 'local_tekoaty'),
            'https://play.google.com/store/apps/details?id=com.oksigenia.aty',
            PARAM_URL
        ));

        // Whether the site invites to the app whoever does not have it; whoever has it goes on getting in, either way.
        $settings->add(new admin_setting_configcheckbox(
            'local_tekoaty/offerapp',
            new lang_string('settings:offerapp', 'local_tekoaty'),
            new lang_string('settings:offerapp_desc', 'local_tekoaty'),
            1
        ));

        // On Android phones, a bar on every page offers to open that page in the app. Off until the app is announced.
        $settings->add(new admin_setting_configcheckbox(
            'local_tekoaty/openinappbar',
            new lang_string('settings:openinappbar', 'local_tekoaty'),
            new lang_string('settings:openinappbar_desc', 'local_tekoaty'),
            0
        ));

        $settings->add(new admin_setting_configtext(
            'local_tekoaty/iosstoreurl',
            new lang_string('settings:iosstoreurl', 'local_tekoaty'),
            new lang_string('settings:iosstoreurl_desc', 'local_tekoaty'),
            'https://apps.apple.com/app/id6833200207',
            PARAM_URL
        ));

        // The list of the sites the app opens, for the status check «Aty app» to see that this one is on it.
        $settings->add(new admin_setting_configtext(
            'local_tekoaty/sitelisturl',
            new lang_string('settings:sitelisturl', 'local_tekoaty'),
            new lang_string('settings:sitelisturl_desc', 'local_tekoaty'),
            '',
            PARAM_URL
        ));

        // With multi-factor authentication, the app's password form does not let in whoever the site asks for a second
        // factor: the app finishes the sign-in on the site (launch.php).
        $settings->add(new admin_setting_configcheckbox(
            'local_tekoaty/mfagate',
            new lang_string('settings:mfagate', 'local_tekoaty'),
            new lang_string('settings:mfagate_desc', 'local_tekoaty'),
            1
        ));

        // Which cohorts may use passwordless self-service sign-in. Nothing selected means everyone.
        $cohorts = $DB->get_records_menu('cohort', null, 'name ASC', 'id, name');
        $settings->add(new admin_setting_configmultiselect(
            'local_tekoaty/selfservicecohorts',
            new lang_string('settings:selfservicecohorts', 'local_tekoaty'),
            new lang_string('settings:selfservicecohorts_desc', 'local_tekoaty'),
            [],
            $cohorts
        ));
    }
}
