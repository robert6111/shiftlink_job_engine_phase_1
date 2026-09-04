@php
    /*
     * Help topics anchor to the answers on this page. Phase 1 has no knowledge
     * base module, so no article counts are shown and no article links are
     * invented - each topic scrolls to the answers that exist.
     */
    $faqs = [
        ['id' => 'applications', 'icon' => 'inbox', 'q' => 'How do I apply for a shift?', 'a' => 'You apply from your ShiftLink TZ worker account, not from the public website. Register, complete your profile, upload your identity document and set your availability. The app then shows you recommended shifts. Open a shift to see the full details — times, requirements, instructions and the rate with its pay basis — and tap <b>Apply for Shift</b>. Your application moves through Applied, Under Review, Shortlisted and Confirmed as the employer reviews it.'],
        ['id' => 'employers', 'icon' => 'building', 'q' => 'How does employer verification work?', 'a' => 'A company registers with its business identity, contact person and location. A ShiftLink TZ administrator reviews the submission and records an approval decision with the reason. Until the company is approved it cannot publish a staffing request, book workers or approve attendance. Approved companies show a Verified company badge on their shifts.'],
        ['id' => 'attendance', 'icon' => 'clock', 'q' => 'When are attendance hours approved?', 'a' => 'You check in when your shift starts and check out when it ends, from the worker app. The employer then sees the scheduled time next to your recorded time and either approves the payable hours or requests a correction with a reason. Once approved, the shift is recorded in your earnings and the record can no longer be changed by either side without raising a dispute.'],
        ['id' => 'pay', 'icon' => 'money', 'q' => 'What does the pay basis mean?', 'a' => 'Every rate on ShiftLink TZ states whether it is <b>per hour</b>, <b>per shift</b> or <b>per day</b>, so an amount is never ambiguous. A per-hour rate is multiplied by the hours the employer approves. A per-shift or per-day amount is the agreed amount for completing that shift or day. The platform never converts one basis into another.'],
        ['id' => 'matching', 'icon' => 'target', 'q' => 'How is my match score calculated?', 'a' => 'The score is a transparent rules-based calculation, not an opaque prediction. Six factors are added together: skills '.($weights['skills'] ?? 30).', experience '.($weights['experience'] ?? 18).', availability '.($weights['availability'] ?? 18).', location '.($weights['location'] ?? 14).', documents '.($weights['documents'] ?? 10).' and rating '.($weights['rating'] ?? 10).' — '.array_sum($weights).' in total. In the app you can open <b>Why this match?</b> on any shift to see exactly how many points each factor contributed. Match scores are shown to logged-in workers and to the employer reviewing their own staffing request. They are never shown to anonymous visitors on this website.'],
        ['id' => 'ratings', 'icon' => 'star', 'q' => 'How are workers and employers rated?', 'a' => 'Ratings are mutual and only ever attached to a booking that was actually completed. After the employer approves your attendance, you can rate the employer and the employer can rate you — one rating each, and neither side can rate anyone they did not work with. Worker ratings feed the rating factor in matching.'],
        ['id' => 'complaints', 'icon' => 'scale', 'q' => 'How do I raise a complaint or dispute?', 'a' => 'Open a case from your account and describe the issue, attaching evidence if you have it. The case records the parties, the related shift or booking, a priority and a status. A ShiftLink TZ administrator is assigned, adds notes as the case progresses, and records a resolution outcome. Both parties can see the case and its updates.'],
        ['id' => 'permanent', 'icon' => 'ban', 'q' => 'Does ShiftLink TZ list permanent jobs?', 'a' => 'No. ShiftLink TZ supports flexible work only: temporary, part-time, casual or daily, shift-based, seasonal and internship or attachment work. Permanent employment is out of scope. Staffing requests that describe permanent employment are rejected in moderation and never reach the public website.'],
        ['id' => 'account', 'icon' => 'lock', 'q' => 'How do I change my phone number or password?', 'a' => 'Open Account in the worker app or Company in the employer portal. Changing a phone number requires confirming a verification code sent to the new number. Passwords are changed by entering your current password first.'],
        ['id' => 'verification', 'icon' => 'shieldcheck', 'q' => 'What happens to the documents I upload?', 'a' => 'Documents are stored privately and can only be opened by you and by the ShiftLink TZ administrator reviewing them. Employers never see the file or an identity number — they see only whether your documents are verified. Every review decision is written to an audit log with the reviewer and the reason.'],
        ['id' => 'shifts', 'icon' => 'cal', 'q' => 'What happens after an employer confirms me?', 'a' => 'A booking is created and appears immediately in your Schedule with the venue, the time, the instructions and the rate with its pay basis. You are notified. On the day of the shift you check in and out from the same booking.'],
        ['id' => 'safety', 'icon' => 'shield', 'q' => 'What should I do if I feel unsafe on a shift?', 'a' => 'Leave the site and contact ShiftLink TZ support immediately using the details below. Safety cases are escalated ahead of the normal complaints queue.'],
    ];

    $topics = [
        ['icon' => 'user', 'h' => 'For workers', 'p' => 'Registering, profile, skills and availability', 'to' => 'applications'],
        ['icon' => 'building', 'h' => 'For employers', 'p' => 'Company setup, staffing requests, branches', 'to' => 'employers'],
        ['icon' => 'lock', 'h' => 'Account &amp; security', 'p' => 'Login, phone number, password, devices', 'to' => 'account'],
        ['icon' => 'shieldcheck', 'h' => 'Verification', 'p' => 'Identity, documents, review outcomes', 'to' => 'verification'],
        ['icon' => 'inbox', 'h' => 'Applications', 'p' => 'Applying, statuses, withdrawing', 'to' => 'applications'],
        ['icon' => 'cal', 'h' => 'Shifts &amp; bookings', 'p' => 'Confirmed shifts, instructions, cancellations', 'to' => 'shifts'],
        ['icon' => 'clock', 'h' => 'Attendance', 'p' => 'Check-in, check-out, approval, corrections', 'to' => 'attendance'],
        ['icon' => 'wallet', 'h' => 'Pay &amp; earnings', 'p' => 'Pay basis, approved hours, earnings records', 'to' => 'pay'],
        ['icon' => 'star', 'h' => 'Ratings', 'p' => 'Rating workers and employers after a shift', 'to' => 'ratings'],
        ['icon' => 'shield', 'h' => 'Safety', 'p' => 'Working safely and reporting concerns', 'to' => 'safety'],
        ['icon' => 'scale', 'h' => 'Complaints &amp; disputes', 'p' => 'Raising a case and how it is handled', 'to' => 'complaints'],
        ['icon' => 'life', 'h' => 'Contact support', 'p' => 'Reaching the ShiftLink TZ support team', 'to' => 'contact'],
    ];

    $query = trim((string) request('q'));
    if ($query !== '') {
        $faqs = array_values(array_filter($faqs, fn ($f) => str_contains(
            strtolower($f['q'].' '.strip_tags($f['a'])), strtolower($query)
        )));
    }

    $supportEmail = \App\Models\SystemSetting::get('platform.support_email', 'support@shiftlinktz.co.tz');
    $supportPhone = \App\Models\SystemSetting::get('platform.support_phone', '+255 22 000 0000');
@endphp

<x-layouts.public title="Help &amp; Support" active="help">
    @push('head')
        <style>
            .hp-hero{background:linear-gradient(160deg,#071D36,#0A2342 55%,#123256);color:#fff;padding:44px 0 52px;position:relative;overflow:hidden;text-align:center}
            .hp-hero::after{content:"";position:absolute;right:-160px;top:-190px;width:600px;height:600px;border-radius:50%;background:radial-gradient(circle,rgba(16,156,149,.18),rgba(16,156,149,0) 68%)}
            .hp-hero h1{font-size:34px;color:#fff;letter-spacing:-.03em}
            .hp-search{max-width:600px;margin:20px auto 0;position:relative;z-index:2}
            .topic-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}
            .topic{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:18px}
            .topic .ti{width:36px;height:36px;border-radius:var(--r);background:var(--navy-050);color:var(--navy-700);display:flex;align-items:center;justify-content:center;margin-bottom:12px}
            .topic .ti svg{width:17px;height:17px}
            .topic h4{font-size:13.5px;font-weight:650}
            .topic p{font-size:12.5px;color:var(--ink-3);margin-top:5px;line-height:1.5}
            .topic .cnt{font-size:11.5px;color:var(--teal-700);font-weight:650;margin-top:10px}
            .faq{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);overflow:hidden}
            .faq-item{border-bottom:1px solid var(--line-2)}
            .faq-item:last-child{border-bottom:0}
            .faq-q{display:flex;align-items:center;gap:14px;padding:15px 18px;font-size:14px;font-weight:600;color:var(--ink);width:100%;background:none;border:0;text-align:left;cursor:pointer;font-family:inherit}
            .faq-q .pm{margin-left:auto;width:24px;height:24px;border-radius:5px;background:#F2F5F9;color:var(--ink-2);display:flex;align-items:center;justify-content:center;flex:none}
            .faq-q .pm svg{width:14px;height:14px}
            .faq-a{padding:0 18px 17px 46px;font-size:13.5px;color:var(--ink-2);line-height:1.7}
            .faq-item[open]{background:#FBFCFE}
            .faq-item[open] .pm{background:var(--teal-050);color:var(--teal-700)}
            .faq-item[open] .pm .plus,.faq-item:not([open]) .pm .close{display:none}
            .faq-q::-webkit-details-marker{display:none}
            .cts{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
            .ct{background:#fff;border:1px solid var(--line);border-radius:var(--r-lg);padding:20px;text-align:center}
            .ct .ci2{width:42px;height:42px;border-radius:50%;background:var(--teal-050);color:var(--teal-700);display:flex;align-items:center;justify-content:center;margin:0 auto 12px}
            .ct .ci2 svg{width:19px;height:19px}
            .ct h4{font-size:14.5px;font-weight:650}
            .ct p{font-size:12.5px;color:var(--ink-2);margin-top:6px;line-height:1.6}
            @media (max-width:1000px){.topic-grid{grid-template-columns:repeat(2,1fr)}.cts{grid-template-columns:1fr}}
            @media (max-width:560px){.topic-grid{grid-template-columns:1fr}}
        </style>
    @endpush

    <div class="hp-hero">
        <div class="wrap" style="position:relative;z-index:2;padding-top:30px">
            <h1>How can we help?</h1>
            <p style="font-size:14.5px;color:rgba(255,255,255,.72);margin-top:10px">Answers for workers and employers using ShiftLink TZ.</p>
            <form class="hp-search" method="GET" action="{{ route('public.help') }}" role="search">
                <div class="input-icon">
                    <x-ic name="search" />
                    <input class="input" type="search" name="q" value="{{ $query }}"
                           style="height:48px;font-size:14.5px;padding-left:42px"
                           placeholder="Search help — verification, shifts, attendance, pay…"
                           aria-label="Search help">
                </div>
            </form>
        </div>
    </div>

    <section class="sec" style="padding:48px 0 44px">
        <div class="wrap">
            <div class="sec-head" style="margin-bottom:22px">
                <div class="kicker">Help topics</div>
                <h2 style="font-size:24px">Browse by topic</h2>
            </div>
            <div class="topic-grid">
                @foreach($topics as $topic)
                    <a class="topic" href="#{{ $topic['to'] }}">
                        <div class="ti"><x-ic :name="$topic['icon']" /></div>
                        <h4>{!! $topic['h'] !!}</h4>
                        <p>{!! $topic['p'] !!}</p>
                        <div class="cnt">Read the answer</div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="sec alt" style="padding:48px 0" id="faq">
        <div class="wrap">
            <div class="sec-head" style="margin-bottom:22px">
                <div class="kicker">Frequently asked questions</div>
                <h2 style="font-size:24px">{{ $query !== '' ? 'Answers matching “'.$query.'”' : 'The questions we are asked most' }}</h2>
                @if($query !== '')
                    <p>{{ count($faqs) }} {{ Str::plural('answer', count($faqs)) }} found. <a class="c-teal fw6" href="{{ route('public.help') }}">Show all answers</a></p>
                @endif
            </div>

            @if($faqs)
                <div class="faq">
                    @foreach($faqs as $i => $faq)
                        <details class="faq-item" id="{{ $faq['id'] }}" @if($i === 0) open @endif>
                            <summary class="faq-q">
                                <span style="color:var(--teal-700);display:flex"><x-ic :name="$faq['icon']" w="17" /></span>
                                {{ $faq['q'] }}
                                <span class="pm"><span class="plus" style="display:flex"><x-ic name="plus" /></span><span class="close" style="display:flex"><x-ic name="x" /></span></span>
                            </summary>
                            <div class="faq-a">{!! $faq['a'] !!}</div>
                        </details>
                    @endforeach
                </div>
            @else
                <div class="card">
                    <div class="empty" style="padding:48px 24px">
                        <span class="ei"><x-ic name="search" /></span>
                        <h4>No answers match that search</h4>
                        <p>Try a different word, or contact the support team below and we will help directly.</p>
                        <a class="btn btn-primary mt16" href="{{ route('public.help') }}"><x-ic name="refresh" />Show all answers</a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <section class="sec" style="padding:48px 0 60px" id="contact">
        <div class="wrap">
            <div class="sec-head ctr" style="margin-bottom:22px">
                <div class="kicker">Still need help?</div>
                <h2 style="font-size:24px">Contact the ShiftLink TZ support team</h2>
                <p>Support is available in English and Kiswahili, Monday to Saturday, 08:00–18:00 East Africa Time.</p>
            </div>
            <div class="cts">
                <div class="ct">
                    <div class="ci2"><x-ic name="msg" /></div>
                    <h4>In-app support</h4>
                    <p>Open a support conversation from your worker app or employer portal. Fastest for anything about a specific shift or booking.</p>
                    <a class="btn btn-sm btn-outline mt12" href="{{ auth()->check() ? route('complaints.create') : route('auth.login') }}">Open support</a>
                </div>
                <div class="ct">
                    <div class="ci2"><x-ic name="mail" /></div>
                    <h4>Email us</h4>
                    <p>Write to {{ $supportEmail }}. Include your account phone number and the shift or request reference if you have one.</p>
                    <a class="btn btn-sm btn-outline mt12" href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
                </div>
                <div class="ct">
                    <div class="ci2"><x-ic name="phone" /></div>
                    <h4>Call us</h4>
                    <p>Speak to the team on {{ $supportPhone }} during support hours for urgent issues on the day of a shift.</p>
                    <a class="btn btn-sm btn-outline mt12" href="tel:{{ preg_replace('/\s+/', '', $supportPhone) }}">{{ $supportPhone }}</a>
                </div>
            </div>
            <div class="alert a-info mt20" style="max-width:840px;margin-left:auto;margin-right:auto"><x-ic name="shield" />
                <div><span class="at">Safety concerns are treated as a priority</span>
                    If you feel unsafe at a workplace, leave the site and contact ShiftLink TZ support immediately. Safety cases are escalated ahead of the normal complaints queue.</div>
            </div>
        </div>
    </section>
</x-layouts.public>
