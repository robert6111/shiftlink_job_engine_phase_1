<?php

/*
|--------------------------------------------------------------------------
| ShiftLink TZ - Phase 1 platform configuration
|--------------------------------------------------------------------------
|
| Approved Phase 1 values only. The matching weights below are the approved
| weights from the Master Build Prompt (section 9) and must total 100.
| They are not user-editable: the admin Matching Rules screen is
| inspection-only, as specified.
|
*/

return [

    'currency' => 'TZS',

    /*
     | Approved deterministic matching weights. Total = 100.
     */
    'matching' => [
        'weights' => [
            'skills' => 30,
            'experience' => 18,
            'availability' => 18,
            'location' => 14,
            'documents' => 10,
            'rating' => 10,
        ],

        // Weights are locked in Phase 1. The admin screen inspects only.
        'weights_editable' => false,

        // A worker must reach this score before a staffing request is shown
        // in the personalised Recommended Shifts feed.
        'recommendation_threshold' => 40,

        // Distance (km) beyond a worker's travel radius at which the
        // location factor reaches zero.
        'location_falloff_km' => 25,

        // Experience (years) that earns the full experience weight when a
        // staffing request states no explicit requirement.
        'experience_target_years' => 3,
    ],

    /*
     | Profile completeness required before personalised matching begins.
     | Public/anonymous visitors never receive match scores at all.
     */
    'profile' => [
        'min_skills' => 1,
        'min_availability_blocks' => 1,
    ],

    /*
     | One-time password delivery. No production SMS provider is integrated
     | in Phase 1; "log" writes the code to the application log so the flow
     | is testable without pretending an integration exists.
     */
    'otp' => [
        'channel' => env('SHIFTLINK_OTP_CHANNEL', 'log'),
        'ttl_minutes' => (int) env('SHIFTLINK_OTP_TTL_MINUTES', 10),
        'length' => 6,
        'max_attempts' => 5,
    ],

    /*
     | Optional outbound channels. Empty means "not integrated" - the system
     | status screen reports them as not configured rather than operational.
     */
    'channels' => [
        'sms' => env('SMS_DRIVER') ?: null,
        'whatsapp' => env('WHATSAPP_DRIVER') ?: null,
    ],

    'payments' => [
        // Phase 1 tracks costs and earnings. No gateway is integrated.
        'gateway' => env('PAYMENT_GATEWAY_DRIVER') ?: null,
    ],

    'uploads' => [
        'documents' => [
            'max_kb' => 5120,
            'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
            'mime_types' => ['application/pdf', 'image/jpeg', 'image/png'],
        ],
        'evidence' => [
            'max_kb' => 5120,
            'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
            'mime_types' => ['application/pdf', 'image/jpeg', 'image/png'],
        ],
    ],

    /*
     | How long rows that grow without bound are kept. Only technical
     | records appear here. Audit logs, earnings, employer cost records and
     | attendance are deliberately absent: they are the platform's record of
     | what happened to real people's work and pay, and deleting them is a
     | business decision, not a housekeeping one.
     */
    'retention' => [
        // Every matching calculation is appended to the score history. One
        // recalculation writes a row per worker, so the table is the fastest
        // growing in the schema. The window covers the explainability the
        // admin Matching History screen needs.
        'matching_history_days' => 90,

        // Spent and expired one-time codes, kept briefly for support.
        'verification_code_days' => 30,
    ],

    'pagination' => [
        'default' => 15,
        'tables' => 20,
        'public' => 12,
        // Messages in one screen of a thread. A thread is never loaded whole.
        'messages' => 50,
    ],
];
