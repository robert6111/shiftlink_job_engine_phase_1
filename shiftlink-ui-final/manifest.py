"""Single source of truth for every ShiftLink TZ mockup screenshot."""
import json, pathlib

PUBLIC = [
    ("01_home", "01_public_home", "Public Landing Page", "Platform discovery and two-sided value proposition"),
    ("02_find_work", "02_public_find_work", "Find Work (Discovery)", "Filters, categories and locations before any results"),
    ("03_search_results", "03_public_search_results", "Public Search Results", "Available shifts after a visitor searches"),
    ("04_shift_details", "04_public_shift_details", "Public Shift Details", "General shift information for anonymous visitors"),
    ("05_hire_workers", "05_public_hire_workers", "Hire Workers (B2B)", "Employer marketing and staffing request preview"),
    ("06_how_it_works", "06_public_how_it_works", "How It Works", "Two-sided worker and employer journeys"),
    ("07_industries", "07_public_industries", "Industries", "Approved flexible workforce categories"),
    ("08_pricing", "08_public_pricing", "Pricing / Business Model", "Starter, Business and Managed Staffing tiers"),
    ("09_help", "09_public_help", "Help &amp; Support", "Help topics, FAQ and support contacts"),
]
PUBLIC_NOFULL = [
    ("10_role_entry", "10_public_role_entry", "Role Entry / Get Started", "Worker or employer path selection"),
    ("11_login", "11_public_login", "Log In", "Role-aware authentication entry"),
]

WORKER = [
    ("01_dashboard", "worker_01_dashboard", "Worker Dashboard", "Personalised overview and quick access"),
    ("02_login", "worker_02_login", "Registration / Login", "Phone-first Tanzanian authentication"),
    ("02b_otp", "worker_02b_verification_code", "Verification Code (OTP)", "OTP-ready verification step"),
    ("03_profile", "worker_03_profile_setup", "Profile Setup", "Personal details, location and travel distance"),
    ("04_skills", "worker_04_skills_experience", "Skills &amp; Experience", "Skills, preferred roles, preferences, experience"),
    ("05_documents", "worker_05_documents", "Identity / Documents", "Secure document workflow and statuses"),
    ("06_availability", "worker_06_availability", "Availability Calendar", "Dates, days and time blocks"),
    ("07_recommended", "worker_07_recommended_shifts", "Recommended Shifts", "Personalised matching feed with match %"),
    ("08_shift_details", "worker_08_shift_details", "Shift Details &amp; Apply", "Full shift detail with match explanation"),
    ("09_applications", "worker_09_applications", "Applications", "Application statuses across the workflow"),
    ("10_schedule", "worker_10_schedule", "Schedule / Confirmed Shifts", "Upcoming, current and completed shifts"),
    ("11_checkin", "worker_11_check_in_out", "Check-In / Check-Out", "Attendance capture on the shift"),
    ("12_earnings", "worker_12_earnings", "Earnings", "Phase 1 earnings tracking with pay basis"),
    ("13_messages", "worker_13_messages", "Messages", "Employer-worker conversation list"),
    ("13b_conversation", "worker_13b_conversation", "Message Conversation", "Single employer conversation thread"),
    ("14_notifications", "worker_14_notifications", "Notifications", "Worker notification events"),
    ("15_ratings", "worker_15_ratings", "Ratings &amp; Feedback", "Ratings received and employer rating prompt"),
    ("16_account", "worker_16_account", "Account / Settings / Support", "Profile, security, documents, support, logout"),
]

EMPLOYER = [
    ("01_registration", "employer_01_registration", "Company Registration", "Company identity, location and contact person"),
    ("02_dashboard", "employer_02_dashboard", "Employer Dashboard", "Operational overview of what needs attention"),
    ("03_post_request", "employer_03_post_staffing_request", "Post Staffing Request", "Role, time, headcount, pay amount and pay basis"),
    ("04_candidate_matches", "employer_04_candidate_matches", "Candidate Matches", "Ranked candidates with explainable scores"),
    ("05_candidate_profile", "employer_05_candidate_profile", "Candidate Profile", "Authorised employer view of a worker"),
    ("06_shortlist", "employer_06_application_shortlist", "Application Shortlist", "Review, shortlist, remove and confirm applicants"),
    ("07_confirm_team", "employer_07_confirm_team", "Confirm Team / Booking", "Final selection and shift instructions"),
    ("08_bookings", "employer_08_bookings_shifts", "Bookings &amp; Shifts", "Operations table across booking statuses"),
    ("09_attendance", "employer_09_attendance_approval", "Attendance / Timesheet Approval", "Scheduled vs recorded times and approval"),
    ("10_messages", "employer_10_messages", "Messages", "Employer-worker communication"),
    ("11_talent_pool", "employer_11_talent_pool", "Talent Pool", "Repeat temporary workers and re-invites"),
    ("12_reports", "employer_12_reports", "Reports &amp; Insights", "Requests, attendance, costs and performance"),
    ("13_costs", "employer_13_cost_invoices", "Cost &amp; Invoice Tracking", "Approved cost records and invoice status"),
    ("14_company", "employer_14_company_profile", "Company Profile", "Company identity, contacts and preferences"),
    ("15_branches", "employer_15_branches", "Branches", "Branch list, managers and activity"),
    ("16_team", "employer_16_team_permissions", "Team &amp; Permissions", "Team members and the role permission matrix"),
    ("17_rate_worker", "employer_17_rate_worker", "Rate Worker", "Employer rating linked to a completed booking"),
    ("18_notifications", "employer_18_notifications", "Notifications", "Employer notification centre"),
]

ADMIN = [
    ("01_overview", "admin_01_platform_overview", "Platform Overview", "Operational items requiring attention"),
    ("02_worker_verifications", "admin_02_worker_verification_queue", "Worker Verification Queue", "Documents awaiting review"),
    ("03_verification_detail", "admin_03_verification_detail", "Verification Detail", "Document review, decision and audit trail"),
    ("04_employer_approvals", "admin_04_employer_approval_queue", "Employer Approval Queue", "Companies awaiting approval"),
    ("05_employer_detail", "admin_05_employer_approval_detail", "Employer Approval Detail", "Company review, checklist and decision"),
    ("06_moderation", "admin_06_staffing_request_moderation", "Staffing Request Moderation", "Blocks permanent and invalid listings"),
    ("07_matching_rules", "admin_07_matching_rules", "Matching Rules", "Approved Phase 1 weights totalling 100%"),
    ("08_matching_history", "admin_08_matching_history", "Matching History", "Stored calculations and factor scores"),
    ("09_users", "admin_09_user_management", "User Management", "Workers, employers and administrators"),
    ("10_complaints", "admin_10_complaints_disputes", "Complaints &amp; Disputes", "Case queue with priority and assignment"),
    ("11_complaint_detail", "admin_11_dispute_detail", "Dispute Detail", "Parties, evidence, notes and resolution"),
    ("12_reports", "admin_12_reports_analytics", "Reports &amp; Analytics", "Platform activity, verification and matching"),
    ("13_notification_events", "admin_13_notification_events", "Notification Events", "Worker, employer and admin events"),
    ("14_audit_logs", "admin_14_audit_logs", "Audit Logs", "Append-only record of platform actions"),
    ("15_settings", "admin_15_system_settings", "System Settings", "Platform, work type, pay and security config"),
    ("16_admin_users", "admin_16_admin_users", "Admin Users", "Administrator accounts and role permissions"),
    ("17_system_status", "admin_17_system_status", "System Status", "Service health and background jobs"),
]

STATES_DESKTOP = [
    ("s01_why_match", "state_01_why_92_match_modal", "Why 92% Match (modal)", "Employer", "Explainable match breakdown"),
    ("s02_confirm_team", "state_02_confirm_team_modal", "Confirm Team (modal)", "Employer", "Booking confirmation step"),
    ("s03_approve_attendance", "state_03_approve_attendance_modal", "Attendance Approval (modal)", "Employer", "Approve payable hours"),
    ("s04_request_correction", "state_04_request_correction_modal", "Request Attendance Correction (modal)", "Employer", "Flag an attendance issue"),
    ("s05_booking_confirmed", "state_05_booking_confirmed", "Booking Confirmed (success)", "Employer", "Team booked confirmation"),
    ("s06_reject_verification", "state_06_reject_verification_modal", "Reject Verification (modal)", "Admin", "Rejection with reason"),
    ("s07_suspend_user", "state_07_suspend_user_modal", "Suspend User (modal)", "Admin", "Protected destructive action"),
    ("s08_resolve_dispute", "state_08_resolve_dispute_modal", "Resolve Dispute (modal)", "Admin", "Case resolution and outcome"),
    ("s09_no_search_results", "state_09_public_no_search_results", "No Search Results", "Public", "Empty search with recovery options"),
    ("s10_validation_error", "state_10_validation_error", "Validation Error", "Employer", "Missing pay basis and permanent wording"),
    ("s11_employer_empty", "state_11_employer_empty_state", "Empty State — No Requests", "Employer", "First-run guidance after approval"),
]
STATES_MOBILE = [
    ("s12_application_submitted", "state_12_application_submitted", "Application Submitted", "Worker", "Success state and next steps"),
    ("s13_profile_incomplete", "state_13_no_recommendations_yet", "No Recommendations Yet", "Worker", "Empty matching feed, profile incomplete"),
    ("s14_verification_pending", "state_14_verification_pending", "Verification Pending", "Worker", "Documents under review"),
    ("s15_verification_rejected", "state_15_verification_rejected", "Verification Rejected", "Worker", "Rejection reason and re-upload"),
    ("s16_shift_completed", "state_16_shift_completed", "Completed Shift", "Worker", "Approved attendance and tracked earning"),
    ("s17_rate_employer", "state_17_rate_employer", "Rate Employer (sheet)", "Worker", "Worker rates the employer"),
]


def shots():
    s = []
    for f, o, _, _ in PUBLIC:
        s.append({"src": "public/%s.html" % f, "out": "public/%s.png" % o, "w": 1440, "h": 900, "scrollok": True})
        s.append({"src": "public/%s.html" % f, "out": "full-page/%s_full.png" % o, "w": 1440, "h": 900, "full": True})
    for f, o, _, _ in PUBLIC_NOFULL:
        s.append({"src": "public/%s.html" % f, "out": "public/%s.png" % o, "w": 1440, "h": 900, "scrollok": True})
    for f, o, _, _ in WORKER:
        s.append({"src": "worker/%s.html" % f, "out": "worker/%s.png" % o, "w": 390, "h": 844})
    for f, o, _, _ in EMPLOYER:
        s.append({"src": "employer/%s.html" % f, "out": "employer/%s.png" % o, "w": 1440, "h": 900, "scrollok": True})
        s.append({"src": "employer/%s.html" % f, "out": "full-page/%s_full.png" % o, "w": 1440, "h": 900, "full": True})
    for f, o, _, _ in ADMIN:
        s.append({"src": "admin/%s.html" % f, "out": "admin/%s.png" % o, "w": 1440, "h": 900, "scrollok": True})
        s.append({"src": "admin/%s.html" % f, "out": "full-page/%s_full.png" % o, "w": 1440, "h": 900, "full": True})
    for f, o, _, _, _ in STATES_DESKTOP:
        s.append({"src": "states/%s.html" % f, "out": "states/%s.png" % o, "w": 1440, "h": 900, "scrollok": True})
    for f, o, _, _, _ in STATES_MOBILE:
        s.append({"src": "states/%s.html" % f, "out": "states/%s.png" % o, "w": 390, "h": 844})
    return s


if __name__ == "__main__":
    out = shots()
    pathlib.Path(__file__).with_name("shots.json").write_text(json.dumps(out, indent=1), encoding="utf-8")
    print("%d screenshots in manifest" % len(out))
