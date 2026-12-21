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
 * Self-service page: shows the current user their own one-time link to open and sign in to the Aty app.
 *
 * @package    local_tekoaty
 * @copyright  2026 Oksigenia SL <dev@oksigenia.cc>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/tekoaty/lib.php');

require_login();

// Do not hand out a sign-in key to the guest, nor to someone who is logged in as another user (that would mint the
// impersonated user's token).
if (isguestuser() || \core\session\manager::is_loggedinas()) {
    throw new moodle_exception('signinfailed', 'local_tekoaty');
}

// Administrators sign in to the app with their password; token.php would refuse a key for them anyway.
if (local_tekoaty_is_admin_account((int) $USER->id)) {
    throw new moodle_exception('selfservicenotforadmins', 'local_tekoaty');
}

// Self-service may be limited to certain cohorts (e.g. staff and older students).
if (!local_tekoaty_user_can_selfservice($USER->id)) {
    throw new moodle_exception('selfservicenotallowed', 'local_tekoaty');
}

$context = context_system::instance();

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/tekoaty/mylink.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('mylink:heading', 'local_tekoaty'));
$PAGE->set_heading(get_string('mylink:heading', 'local_tekoaty'));

// An address saved or shared: no app to open on this phone, so no key to hand out.
if (local_tekoaty_is_ios_without_app()) {
    echo $OUTPUT->header();
    echo html_writer::tag('p', get_string('noios', 'local_tekoaty'));
    echo html_writer::link(new moodle_url('/'), get_string('continue'), ['class' => 'btn btn-primary']);
    echo $OUTPUT->footer();
    exit;
}

// A fresh one-time key for this user on every visit.
$key = \local_tekoaty\local\loginkey::create($USER->id);
$openurl = new moodle_url('/local/tekoaty/open.php', ['key' => $key]);

header('Referrer-Policy: no-referrer');

// A QR of the same one-time link: scan it with the Aty app (or any camera) to sign in on a phone. It is drawn in the
// site's brand; should that fail, Moodle's plain QR is shown instead.
$mode = local_tekoaty_link_mode();
$qrsrc = '';
if ($mode !== 'button') {
    try {
        $qrsvg = \local_tekoaty\local\qrdesign::svg(
            $openurl->out(false),
            (string) get_config('local_tekoaty', 'brandcolour'),
            \local_tekoaty\local\qrdesign::sitelogo()
        );
        $qrsrc = 'data:image/svg+xml;base64,' . base64_encode($qrsvg);
    } catch (\Throwable $e) {
        $qrcode = new core_qrcode($openurl->out(false));
        $qrsrc = 'data:image/png;base64,' . base64_encode($qrcode->getBarcodePngData(10, 10));
    }
}

echo $OUTPUT->header();
// On a computer the QR comes first, to scan with the phone's camera; the button would look for the app on the computer.
echo html_writer::tag('p', get_string($mode === 'qr' ? 'mylink:introqr' : 'mylink:intro', 'local_tekoaty'));
if ($mode !== 'qr') {
    echo html_writer::link(
        $openurl,
        get_string('open:openbtn', 'local_tekoaty'),
        ['class' => 'btn btn-primary']
    );
}
if ($qrsrc !== '') {
    echo html_writer::div(
        html_writer::empty_tag('img', [
            'src' => $qrsrc,
            'alt' => get_string('mylink:qralt', 'local_tekoaty'),
            'width' => 280,
            'height' => 280,
        ]),
        'tekoaty-qr mt-3'
    );
    if ($mode === 'both') {
        echo html_writer::tag('p', get_string('mylink:qrhint', 'local_tekoaty'), ['class' => 'text-muted']);
    }
}
echo html_writer::tag('p', get_string('mylink:expires', 'local_tekoaty'), ['class' => 'text-muted mt-3']);
echo $OUTPUT->footer();
