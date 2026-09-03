"""Generate modal/overlay state pages by injecting an overlay into a real page background."""
import pathlib
SRC = pathlib.Path(__file__).parent / "src"

def make(base, out, overlay, title=None):
    html = (SRC / base).read_text(encoding="utf-8")
    # fix relative asset paths (states/ sits at the same depth as employer/ admin/)
    if title:
        import re
        html = re.sub(r"<title>.*?</title>", "<title>%s</title>" % title, html, count=1, flags=re.S)
    html = html.replace("</body>", overlay + "\n</body>")
    (SRC / out).write_text(html, encoding="utf-8")
    print("wrote", out)


WHY_MATCH = """
<div class="scrim">
  <div class="modal wide">
    <div class="modal-head">
      <div>
        <h3>Why is Neema M. a 92% match?</h3>
        <div class="ms">Warehouse Assistant &middot; SR-2026-0392 &middot; calculated 10 June 2026, 10:25</div>
      </div>
      <span class="btn-icon"><i data-ic="x"></i></span>
    </div>
    <div class="modal-body">
      <div class="f ac g16 mb18" style="padding-bottom:18px;border-bottom:1px solid var(--line-2)">
        <div id="whyring"></div>
        <div class="fl1">
          <div class="fs14 fw65">Total score 92 out of 100</div>
          <div class="fs12-5 c-3 mt3">Scored against the six approved matching factors. The same breakdown is shown to the worker.</div>
        </div>
      </div>

      <div class="match-break mb18">
        <div class="mb-row"><span class="ml">Skills</span><span class="meter"><i style="width:100%"></i></span><span class="mv">30 / 30</span></div>
        <div class="mb-row"><span class="ml">Experience</span><span class="meter"><i style="width:83%"></i></span><span class="mv">15 / 18</span></div>
        <div class="mb-row"><span class="ml">Availability</span><span class="meter"><i style="width:100%"></i></span><span class="mv">18 / 18</span></div>
        <div class="mb-row"><span class="ml">Location</span><span class="meter"><i style="width:86%"></i></span><span class="mv">12 / 14</span></div>
        <div class="mb-row"><span class="ml">Documents</span><span class="meter"><i style="width:100%"></i></span><span class="mv">10 / 10</span></div>
        <div class="mb-row"><span class="ml">Rating</span><span class="meter"><i style="width:70%"></i></span><span class="mv">7 / 10</span></div>
        <div class="mb-total"><span>Total</span><span></span><span class="mv">92 / 100</span></div>
      </div>

      <div class="fs12-5 fw7 c-3 mb8 mt20" style="letter-spacing:.05em">WHY EACH FACTOR SCORED THIS WAY</div>
      <div class="why"><i data-ic="checkc"></i><span><b>Skills 30/30</b> &mdash; all four required skills matched: manual handling, pallet scanning, stock handling, teamwork.</span></div>
      <div class="why"><i data-ic="checkc"></i><span><b>Experience 15/18</b> &mdash; 10 months as a Warehouse Assistant; the request asks for 6 months or more.</span></div>
      <div class="why"><i data-ic="checkc"></i><span><b>Availability 18/18</b> &mdash; Thursday 08:00&ndash;17:00 falls fully inside the worker's open availability.</span></div>
      <div class="why"><i data-ic="checkc"></i><span><b>Location 12/14</b> &mdash; 2.4 km from Ubungo DC, inside the worker's 10 km travel preference.</span></div>
      <div class="why"><i data-ic="checkc"></i><span><b>Documents 10/10</b> &mdash; identity document verified; no additional documents required for this role.</span></div>
      <div class="why"><i data-ic="checkc"></i><span><b>Rating 7/10</b> &mdash; average rating 4.9 from 18 completed shifts across four employers.</span></div>
    </div>
    <div class="modal-foot">
      <a class="btn btn-outline" href="#">Close</a>
      <a class="btn btn-outline" href="#"><i data-ic="user"></i>View full profile</a>
      <a class="btn btn-primary" href="#"><i data-ic="check"></i>Shortlist Neema M.</a>
    </div>
  </div>
</div>
<script>document.addEventListener('DOMContentLoaded',function(){document.getElementById('whyring').innerHTML=ring(92,66,6);});</script>
"""

CONFIRM_TEAM = """
<div class="scrim">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Confirm this team?</h3>
        <div class="ms">Warehouse Assistant &middot; Ubungo DC &middot; Thu 11 June 2026, 08:00&ndash;17:00</div>
      </div>
      <span class="btn-icon"><i data-ic="x"></i></span>
    </div>
    <div class="modal-body">
      <div class="alert a-warn mb16"><i data-ic="alert"></i>
        <div>Confirming creates a booking for each worker and sends them the shift instructions immediately. Cancelling a confirmed booking afterwards is recorded against your company.</div>
      </div>
      <div class="fs12-5 fw7 c-3 mb10" style="letter-spacing:.05em">WORKERS BEING CONFIRMED</div>
      <div class="bdr mb16">
        <div class="list-item"><span class="av av-sm av-2">NM</span>
          <div class="li-main"><div class="li-t">Neema M.</div><div class="li-s">92% match &middot; Verified &middot; 9 scheduled hours &times; TZS 10,000 / hour</div></div>
          <div class="li-r"><div class="fs13 fw65 tzs">TZS 90,000</div><div class="fs11 c-3">indicative cost</div></div></div>
        <div class="list-item"><span class="av av-sm av-1">JK</span>
          <div class="li-main"><div class="li-t">Juma K.</div><div class="li-s">87% match &middot; Verified &middot; 9 scheduled hours &times; TZS 10,000 / hour</div></div>
          <div class="li-r"><div class="fs13 fw65 tzs">TZS 90,000</div><div class="fs11 c-3">indicative cost</div></div></div>
        <div class="list-item"><span class="av av-sm av-6">GJ</span>
          <div class="li-main"><div class="li-t">Grace J.</div><div class="li-s">81% match &middot; Verified &middot; 9 scheduled hours &times; TZS 10,000 / hour</div></div>
          <div class="li-r"><div class="fs13 fw65 tzs">TZS 90,000</div><div class="fs11 c-3">indicative cost</div></div></div>
      </div>
      <div class="bdr p14 bg-l">
        <div class="f ac jb mb8"><span class="fs13 c-2">Pay basis</span><span class="fs13 fw65 tzs">TZS 10,000 / hour</span></div>
        <div class="f ac jb mb8"><span class="fs13 c-2">Team after confirming</span><span class="fs13 fw65">14 of 15 workers</span></div>
        <div class="f ac jb" style="padding-top:10px;border-top:1px solid var(--line)">
          <span class="fs13 fw65">Indicative cost, these 3</span><span class="fs16 fw75 tzs">TZS 270,000</span></div>
        <div class="fs11-5 c-3 mt4" style="font-size:11.5px">3 workers &times; 9 hours &times; TZS 10,000 / hour. Final cost follows approved attendance.</div>
      </div>
      <div class="check mt16"><span class="box on"><i data-ic="check"></i></span>Send the shift instructions with the booking confirmation</div>
    </div>
    <div class="modal-foot">
      <a class="btn btn-outline" href="#">Cancel</a>
      <a class="btn btn-primary" href="#"><i data-ic="check"></i>Confirm 3 Workers</a>
    </div>
  </div>
</div>
"""

APPROVE_ATT = """
<div class="scrim">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Approve attendance for Neema M.?</h3>
        <div class="ms">Warehouse Assistant &middot; BK-2026-1142 &middot; Tue 9 June 2026</div>
      </div>
      <span class="btn-icon"><i data-ic="x"></i></span>
    </div>
    <div class="modal-body">
      <div class="grid-2 mb16">
        <div class="bdr p14"><div class="fs11 fw7 c-3" style="letter-spacing:.05em">SCHEDULED</div>
          <div class="fs18 fw75 mt6 tnum">08:00&ndash;17:00</div><div class="fs12 c-3 mt3">9 hours scheduled</div></div>
        <div class="bdr p14"><div class="fs11 fw7 c-3" style="letter-spacing:.05em">RECORDED</div>
          <div class="fs18 fw75 mt6 tnum c-ok">07:56&ndash;17:08</div><div class="fs12 c-3 mt3">Captured on the worker app</div></div>
      </div>
      <div class="bdr p14 bg-l mb16">
        <div class="f ac jb mb8"><span class="fs13 c-2">Recorded duration</span><span class="fs13 fw65 tnum">9h 12m</span></div>
        <div class="f ac jb mb8"><span class="fs13 c-2">Unpaid break</span><span class="fs13 fw65 tnum">30 minutes</span></div>
        <div class="f ac jb mb8"><span class="fs13 c-2">Rounding applied</span><span class="fs13 fw65">None</span></div>
        <div class="f ac jb" style="padding-top:10px;border-top:1px solid var(--line)">
          <span class="fs13 fw65">Approved payable hours</span><span class="fs15 fw75 tnum">8h 12m</span></div>
      </div>
      <div class="field mb16">
        <span class="label">Adjust payable hours if needed</span>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <div class="input">8 hours</div><div class="input">12 minutes</div>
        </div>
        <span class="hint">Any change from the recorded time is stored with your name and the reason.</span>
      </div>
      <div class="bdr p14" style="border-color:var(--teal-100);background:var(--teal-050)">
        <div class="f ac jb"><span class="fs13 fw65 c-teal">Amount to approve</span>
          <span class="fs18 fw75 tzs c-teal">TZS 82,000</span></div>
        <div class="fs12 c-teal mt4" style="opacity:.85">8h 12m &times; TZS 10,000 / hour</div>
      </div>
    </div>
    <div class="modal-foot">
      <a class="btn btn-outline" href="#">Cancel</a>
      <a class="btn btn-primary" href="#"><i data-ic="check"></i>Approve TZS 82,000</a>
    </div>
  </div>
</div>
"""

CORRECTION = """
<div class="scrim">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Request an attendance correction</h3>
        <div class="ms">Juma K. &middot; Warehouse Assistant &middot; BK-2026-1143 &middot; Tue 9 June 2026</div>
      </div>
      <span class="btn-icon"><i data-ic="x"></i></span>
    </div>
    <div class="modal-body">
      <div class="alert a-warn mb16"><i data-ic="alert"></i>
        <div>The worker is notified and can respond. The booking stays in <b>Awaiting attendance approval</b> until the issue is settled, and nothing is paid or recorded as approved in the meantime.</div>
      </div>
      <div class="bdr p14 mb16">
        <div class="f ac jb mb8"><span class="fs13 c-2">Scheduled</span><span class="fs13 fw65 tnum">08:00 &ndash; 17:00</span></div>
        <div class="f ac jb mb8"><span class="fs13 c-2">Recorded check-in</span><span class="fs13 fw65 tnum c-warn">08:34 &middot; 34 minutes late</span></div>
        <div class="f ac jb"><span class="fs13 c-2">Recorded check-out</span><span class="fs13 fw65 tnum c-warn">16:52 &middot; 8 minutes early</span></div>
      </div>
      <div class="field mb16">
        <span class="label">Reason for the correction <span class="req">*</span></span>
        <div class="select">Recorded times do not match the site record</div>
      </div>
      <div class="field mb16">
        <span class="label">What should be corrected? <span class="req">*</span></span>
        <div class="textarea" style="min-height:76px">Gate log shows arrival at 08:05, not 08:34. Please confirm the actual arrival time so we can approve the correct payable hours.</div>
        <span class="hint">This message is sent to the worker and stored on the booking.</span>
      </div>
      <div class="check"><span class="box on"><i data-ic="check"></i></span>Notify the worker by SMS as well as in the app</div>
    </div>
    <div class="modal-foot">
      <a class="btn btn-outline" href="#">Cancel</a>
      <a class="btn btn-navy" href="#"><i data-ic="send"></i>Send Correction Request</a>
    </div>
  </div>
</div>
"""

REJECT_VERIF = """
<div class="scrim">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Reject this verification?</h3>
        <div class="ms">Rehema Juma &middot; WRK-2026-4188 &middot; NIDA card submitted 6 June 2026</div>
      </div>
      <span class="btn-icon"><i data-ic="x"></i></span>
    </div>
    <div class="modal-body">
      <div class="alert a-err mb16"><i data-ic="alert"></i>
        <div>The worker will not be able to apply for shifts until an acceptable document is submitted and approved. They receive the reason you select below.</div>
      </div>
      <div class="field mb16">
        <span class="label">Rejection reason <span class="req">*</span></span>
        <div class="select">Document image is not readable</div>
        <span class="hint">Shown to the worker in the app and in their notification.</span>
      </div>
      <div class="field mb16">
        <span class="label">Message to the worker</span>
        <div class="textarea" style="min-height:76px">The photograph of your NIDA card is blurred and the number cannot be read. Please upload a clear, well-lit photograph showing the whole card without any part cut off.</div>
      </div>
      <div class="field mb16">
        <span class="label">Internal note <span class="c-3 fw5">(administrators only)</span></span>
        <div class="textarea ph" style="min-height:52px">Not shown to the worker&hellip;</div>
      </div>
      <div class="check mb10"><span class="box on"><i data-ic="check"></i></span>Allow the worker to submit a replacement document</div>
      <div class="check"><span class="box"></span>Flag this account for supervisor review</div>
    </div>
    <div class="modal-foot">
      <a class="btn btn-outline" href="#">Cancel</a>
      <a class="btn btn-danger-solid" href="#"><i data-ic="x"></i>Reject Verification</a>
    </div>
  </div>
</div>
"""

SUSPEND = """
<div class="scrim">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Suspend this account?</h3>
        <div class="ms">Salim Omary &middot; WRK-2026-4021 &middot; Worker &middot; Mbeya</div>
      </div>
      <span class="btn-icon"><i data-ic="x"></i></span>
    </div>
    <div class="modal-body">
      <div class="alert a-err mb16"><i data-ic="alert"></i>
        <div><span class="at">This action restricts a live account</span>
          The worker will be signed out and cannot apply for shifts or be matched while suspended. Existing confirmed bookings are cancelled and the affected employers are notified.</div>
      </div>
      <div class="bdr p14 mb16">
        <div class="f ac jb mb8"><span class="fs13 c-2">Confirmed bookings to be cancelled</span><span class="fs13 fw65">2 bookings</span></div>
        <div class="f ac jb mb8"><span class="fs13 c-2">Employers notified</span><span class="fs13 fw65">2 companies</span></div>
        <div class="f ac jb"><span class="fs13 c-2">Completed history</span><span class="fs13 fw65">Retained &mdash; nothing is deleted</span></div>
      </div>
      <div class="field mb16">
        <span class="label">Reason for suspension <span class="req">*</span></span>
        <div class="select">Repeated no-shows for confirmed shifts</div>
      </div>
      <div class="field mb16">
        <span class="label">Suspension period <span class="req">*</span></span>
        <div class="select">30 days &middot; until 10 July 2026</div>
      </div>
      <div class="field mb16">
        <span class="label">Message to the user</span>
        <div class="textarea" style="min-height:64px">Your account has been suspended for 30 days following three no-shows for confirmed shifts. You may contact support if you believe this is an error.</div>
      </div>
      <div class="field">
        <span class="label">Type <b>SUSPEND</b> to confirm <span class="req">*</span></span>
        <div class="input is-focus" style="max-width:200px">SUSPEND</div>
      </div>
    </div>
    <div class="modal-foot">
      <a class="btn btn-outline" href="#">Cancel</a>
      <a class="btn btn-danger-solid" href="#"><i data-ic="pause"></i>Suspend Account</a>
    </div>
  </div>
</div>
"""

RESOLVE = """
<div class="scrim">
  <div class="modal">
    <div class="modal-head">
      <div>
        <h3>Resolve case CMP-00123?</h3>
        <div class="ms">Payment issue &middot; Neema M. against Coastal Events TZ &middot; opened 8 June 2026</div>
      </div>
      <span class="btn-icon"><i data-ic="x"></i></span>
    </div>
    <div class="modal-body">
      <div class="field mb16">
        <span class="label">Outcome <span class="req">*</span></span>
        <div class="select">Resolved &mdash; employer to pay by the agreed date</div>
      </div>
      <div class="field mb16">
        <span class="label">Resolution summary <span class="c-3 fw5">(sent to both parties)</span> <span class="req">*</span></span>
        <div class="textarea" style="min-height:88px">Coastal Events TZ confirmed the approved amount of TZS 45,000 / shift for booking BK-2026-1096 will be paid on 11 June 2026. The worker accepted this date. ShiftLink TZ will follow up on 11 June and reopen the case if payment is not made.</div>
      </div>
      <div class="bdr p14 bg-l mb16">
        <div class="fs12-5 fw7 c-3 mb8" style="letter-spacing:.05em">ACTIONS TAKEN WITH THIS RESOLUTION</div>
        <div class="check mb8"><span class="box on"><i data-ic="check"></i></span>Notify both parties with the resolution summary</div>
        <div class="check mb8"><span class="box on"><i data-ic="check"></i></span>Set a follow-up reminder for 11 June 2026</div>
        <div class="check mb8"><span class="box"></span>Record a warning against the employer account</div>
        <div class="check"><span class="box"></span>Restrict the employer from publishing new requests</div>
      </div>
      <div class="alert a-info"><i data-ic="logs"></i>
        <div class="fs12-5">The resolution, your admin ID and the timestamp are written to the audit log. A resolved case can be reopened if the follow-up fails.</div>
      </div>
    </div>
    <div class="modal-foot">
      <a class="btn btn-outline" href="#">Cancel</a>
      <a class="btn btn-primary" href="#"><i data-ic="checkc"></i>Resolve Case</a>
    </div>
  </div>
</div>
"""

BOOKING_OK = """
<div class="scrim">
  <div class="modal">
    <div class="modal-body t-c" style="padding:36px 32px 28px">
      <span style="width:60px;height:60px;border-radius:50%;background:var(--ok-bg);color:var(--ok-fg);display:flex;align-items:center;justify-content:center;margin:0 auto 18px">
        <i data-ic="checkc" data-w="30"></i></span>
      <h3 style="font-size:19px">Team confirmed</h3>
      <p class="fs13-5 c-2 mt8 lh16" style="max-width:400px;margin:8px auto 0">
        3 workers have been booked for Warehouse Assistant at Ubungo DC on Thursday 11 June, 08:00&ndash;17:00. Shift instructions have been sent to each of them.</p>
      <div class="bdr p14 mt20 t-l" style="text-align:left">
        <div class="f ac jb mb8"><span class="fs13 c-2">Booking references</span><span class="fs13 fw65">BK-2026-1156 to 1158</span></div>
        <div class="f ac jb mb8"><span class="fs13 c-2">Team status</span><span class="badge b-ok">14 of 15 confirmed</span></div>
        <div class="f ac jb mb8"><span class="fs13 c-2">Pay basis</span><span class="fs13 fw65 tzs">TZS 10,000 / hour</span></div>
        <div class="f ac jb"><span class="fs13 c-2">Indicative cost</span><span class="fs13 fw65 tzs">TZS 270,000</span></div>
      </div>
      <div class="alert a-info mt16 t-l" style="text-align:left"><i data-ic="clock"></i>
        <div class="fs12-5">Workers check in and out on the day of the shift. Their attendance will appear in your approval queue once they check out.</div></div>
    </div>
    <div class="modal-foot" style="justify-content:center">
      <a class="btn btn-outline" href="#">Back to matches</a>
      <a class="btn btn-primary" href="#"><i data-ic="cal"></i>View Booking</a>
    </div>
  </div>
</div>
"""

make("employer/04_candidate_matches.html", "states/s01_why_match.html", WHY_MATCH,
     "Why 92% Match — ShiftLink TZ")
make("employer/07_confirm_team.html", "states/s02_confirm_team.html", CONFIRM_TEAM,
     "Confirm Team — ShiftLink TZ")
make("employer/09_attendance.html", "states/s03_approve_attendance.html", APPROVE_ATT,
     "Approve Attendance — ShiftLink TZ")
make("employer/09_attendance.html", "states/s04_request_correction.html", CORRECTION,
     "Request Attendance Correction — ShiftLink TZ")
make("employer/04_candidate_matches.html", "states/s05_booking_confirmed.html", BOOKING_OK,
     "Booking Confirmed — ShiftLink TZ")
make("admin/03_verification_detail.html", "states/s06_reject_verification.html", REJECT_VERIF,
     "Reject Verification — ShiftLink TZ")
make("admin/09_users.html", "states/s07_suspend_user.html", SUSPEND,
     "Suspend User — ShiftLink TZ")
make("admin/11_complaint_detail.html", "states/s08_resolve_dispute.html", RESOLVE,
     "Resolve Dispute — ShiftLink TZ")
