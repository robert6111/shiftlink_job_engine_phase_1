<?php

namespace Database\Seeders;

use App\Enums\NotificationEventKey;
use App\Models\Location;
use App\Models\NotificationEvent;
use App\Models\Skill;
use App\Models\SystemSetting;
use App\Models\WorkCategory;
use App\Models\WorkType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Platform reference data. This is configuration, not demo content: it is
 * required for the application to function and is safe to run in production.
 */
class ReferenceDataSeeder extends Seeder
{
    /** Longer public-facing descriptions used by the Industries page. */
    private const BLURBS = [
        'hospitality' => 'Hotels, restaurants, lodges and catering teams that need extra service staff for busy periods, functions and weekend cover.',
        'retail' => 'Supermarkets, shops and brand activations needing till cover, promotional staff and help restocking during peak trading.',
        'events' => 'Conferences, exhibitions, weddings and corporate functions requiring crews for setup, guest handling and breakdown.',
        'warehousing-logistics' => 'Distribution centres and depots covering deliveries, stock counts, dispatch peaks and container offloading.',
        'cleaning' => 'Venue, office and site cleaning teams, including post-event crews and deep-clean cover outside normal hours.',
        'office-support' => 'Offices needing short-term administrative cover for reception, filing, data capture and clerical backlogs.',
        'seasonal' => 'Businesses staffing up for a peak trading period, a holiday season or a fixed campaign, then scaling back down.',
        'internship-attachment' => 'Organisations offering supervised short-term placements and attachments to students and early-career workers.',
    ];

    public function run(): void
    {
        $this->workTypes();
        $this->categoriesAndSkills();
        $this->locations();
        $this->notificationEvents();
        $this->settings();
    }

    /**
     * The six approved flexible work types. Permanent employment is out of
     * scope: no permanent work type exists and none may be added.
     */
    private function workTypes(): void
    {
        $types = [
            ['Temporary', 'temporary', 'Short-term cover for a defined period.'],
            ['Part-time', 'part-time', 'Reduced hours on an ongoing flexible basis.'],
            ['Casual / Daily', 'casual-daily', 'Day-by-day work with no ongoing commitment.'],
            ['Shift-based', 'shift-based', 'Individual shifts booked as they are needed.'],
            ['Seasonal', 'seasonal', 'Peak-period and holiday-season staffing.'],
            ['Internship / Attachment', 'internship-attachment', 'Supervised short-term placements and attachments.'],
        ];

        foreach ($types as $i => [$name, $slug, $description]) {
            WorkType::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'description' => $description,
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }
    }

    private function categoriesAndSkills(): void
    {
        $categories = [
            ['Hospitality', 'hospitality', 'cup', 'Waiters, hosts, kitchen assistants, housekeeping', [
                'Waiter / Waitress', 'Bartender', 'Host / Hostess', 'Kitchen Assistant',
                'Barista', 'Housekeeping', 'Food Safety', 'Customer Service',
            ]],
            ['Retail', 'retail', 'cart', 'Cashiers, promoters, stock and shelf assistants', [
                'Cashier', 'Sales Assistant', 'Brand Promoter', 'Stock Control',
                'Merchandising', 'Point of Sale',
            ]],
            ['Events', 'events', 'ticket', 'Ushers, registration desk, setup and event crew', [
                'Usher', 'Event Setup', 'Registration Desk', 'Crowd Marshal',
                'Stage Crew', 'Ticketing',
            ]],
            ['Warehousing & Logistics', 'warehousing-logistics', 'truck', 'Packers, loaders, inventory and dispatch assistants', [
                'Picking & Packing', 'Loading', 'Forklift Operation', 'Inventory Count',
                'Dispatch', 'Stock Receiving',
            ]],
            ['Cleaning', 'cleaning', 'broom', 'Venue cleaning, office cleaning, post-event crews', [
                'Office Cleaning', 'Venue Cleaning', 'Deep Cleaning', 'Waste Handling',
            ]],
            ['Office Support', 'office-support', 'desk', 'Data entry, reception, clerical and admin help', [
                'Data Entry', 'Reception', 'Filing & Records', 'Microsoft Office',
                'Switchboard', 'Basic Bookkeeping',
            ]],
            ['Seasonal', 'seasonal', 'sun', 'Peak-period and holiday-season staffing', [
                'Seasonal Retail', 'Harvest Support', 'Holiday Operations',
            ]],
            ['Internship / Attachment', 'internship-attachment', 'grad', 'Supervised short-term placements and attachments', [
                'Administration Attachment', 'Marketing Attachment', 'IT Support Attachment',
            ]],
        ];

        foreach ($categories as $i => [$name, $slug, $icon, $description, $skills]) {
            $category = WorkCategory::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'icon' => $icon,
                'description' => $description,
                'blurb' => self::BLURBS[$slug] ?? $description,
                'sort_order' => $i,
                'is_active' => true,
            ]);

            foreach ($skills as $skill) {
                Skill::updateOrCreate(['slug' => Str::slug($skill)], [
                    'name' => $skill,
                    'work_category_id' => $category->id,
                    'is_active' => true,
                ]);
            }
        }
    }

    private function locations(): void
    {
        $locations = [
            ['Dar es Salaam', 'Dar es Salaam', -6.7924, 39.2083],
            ['Mwanza', 'Mwanza', -2.5164, 32.9175],
            ['Arusha', 'Arusha', -3.3869, 36.6830],
            ['Dodoma', 'Dodoma', -6.1630, 35.7516],
            ['Zanzibar City', 'Zanzibar', -6.1659, 39.2026],
            ['Mbeya', 'Mbeya', -8.9094, 33.4608],
            ['Morogoro', 'Morogoro', -6.8278, 37.6591],
            ['Tanga', 'Tanga', -5.0689, 39.0988],
        ];

        foreach ($locations as [$name, $region, $lat, $lng]) {
            Location::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'region' => $region,
                'latitude' => $lat,
                'longitude' => $lng,
                'is_active' => true,
            ]);
        }
    }

    private function notificationEvents(): void
    {
        foreach (NotificationEventKey::cases() as $key) {
            NotificationEvent::updateOrCreate(['key' => $key->value], [
                'name' => $key->label(),
                'audience' => $key->audience()->value,
                'channels' => $key->defaultChannels(),
                'is_enabled' => true,
            ]);
        }
    }

    private function settings(): void
    {
        $settings = [
            ['platform.name', 'ShiftLink TZ', 'string', 'platform', 'Platform name', null, false],
            ['platform.support_email', 'support@shiftlinktz.co.tz', 'string', 'platform', 'Support email', 'Shown in the public footer and help pages.', true],
            ['platform.support_phone', '+255 22 000 0000', 'string', 'platform', 'Support phone', null, true],
            ['work.block_permanent_listings', '1', 'boolean', 'work', 'Block permanent employment listings', 'Permanent work is out of scope. Staffing requests using permanent-employment wording are rejected.', false],
            ['work.require_moderation', '1', 'boolean', 'work', 'Moderate staffing requests before publishing', 'Every staffing request is reviewed by an administrator before it becomes publicly visible.', true],
            ['work.require_employer_approval', '1', 'boolean', 'work', 'Require employer approval before posting', 'An unapproved company cannot publish staffing requests or book workers.', true],
            ['pay.allowed_bases', 'per_hour,per_shift,per_day', 'string', 'pay', 'Approved pay bases', 'A pay amount is never stored or displayed without one of these.', false],
            ['matching.recommendation_threshold', '40', 'integer', 'matching', 'Recommended shift threshold', 'Minimum match score before a shift appears in a personalised worker feed.', true],
            ['security.session_lifetime_minutes', '120', 'integer', 'security', 'Session lifetime (minutes)', null, true],
            ['security.max_login_attempts', '5', 'integer', 'security', 'Login attempts before throttling', null, true],
        ];

        foreach ($settings as [$key, $value, $type, $group, $label, $description, $editable]) {
            SystemSetting::updateOrCreate(['key' => $key], [
                'value' => $value,
                'type' => $type,
                'group' => $group,
                'label' => $label,
                'description' => $description,
                'is_editable' => $editable,
            ]);
        }
    }
}
