<?php

/**
 * Development smoke check: sign in as a demo account and request every screen
 * in a group, reporting the status code, the response size and the first error
 * line when a page fails.
 *
 * Usage: php tools/smoke.php [group] [baseUrl]
 *   groups: public | worker | employer | employer-finance | admin | all
 */
$group = $argv[1] ?? 'public';
$base = rtrim($argv[2] ?? 'http://127.0.0.1:8765', '/');

$jar = tempnam(sys_get_temp_dir(), 'slsmoke');

function request(string $url, string $jar, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
    ]);

    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }

    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $final = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $error = curl_error($ch);
    curl_close($ch);

    return [$code, (string) $body, $error, $final];
}

function token(string $html): ?string
{
    if (preg_match('~name="_token" value="([^"]+)"~', $html, $m)) {
        return $m[1];
    }
    if (preg_match('~name="csrf-token" content="([^"]+)"~', $html, $m)) {
        return $m[1];
    }

    return null;
}

function signIn(string $base, string $jar, string $identifier, string $password): bool
{
    [, $html] = request($base.'/login', $jar);
    $token = token($html);

    if (! $token) {
        return false;
    }

    [$code, $body, , $final] = request($base.'/login', $jar, [
        '_token' => $token,
        'identifier' => $identifier,
        'password' => $password,
    ]);

    return $code === 200 && ! str_contains($final, '/login');
}

$demo = [
    'worker' => ['+255713000201', 'password'],
    'employer' => ['amina.juma@zanfast.co.tz', 'password'],
    'employer-finance' => ['peter.massawe@zanfast.co.tz', 'password'],
    'admin' => ['admin@shiftlinktz.co.tz', 'password'],
];

/**
 * Paths may contain {token} placeholders resolved from the database before the
 * run, so the checks follow real records rather than guessed ids.
 */
$refs = json_decode(shell_exec('php '.escapeshellarg(__DIR__.'/refs.php')) ?: '{}', true) ?: [];

// Without references every record path is skipped rather than checked, and
// the run would report a clean pass over far fewer screens than it claims.
if ($refs === []) {
    fwrite(STDERR, "No record references available. Run 'php tools/refs.php' to see why, "
        .'and check the database has been seeded.
');
    exit(1);
}

$groups = [
    'public' => [
        '/', '/find-work', '/find-work/results',
        '/find-work/results?category=events&location=dar-es-salaam',
        '/find-work/results?category=cleaning&location=mbeya&work_type=seasonal',
        '/shifts/{request}',
        '/hire-workers', '/how-it-works', '/industries', '/pricing',
        '/help', '/help?q=pay', '/get-started', '/login',
        '/login?mode=email&role=employer', '/register/worker',
        '/register/worker?tab=create', '/register/employer', '/forgot-password',
        '/worker/manifest.webmanifest', '/service-worker.js',
    ],
    'worker' => [
        '/worker', '/worker/profile', '/worker/skills', '/worker/documents',
        '/worker/availability', '/worker/recommended',
        '/worker/recommended?sort=soonest', '/worker/recommended?sort=pay',
        '/worker/shifts/{workerShift}', '/worker/applications',
        '/worker/applications?tab=confirmed', '/worker/applications?tab=closed',
        '/worker/schedule', '/worker/schedule?tab=current', '/worker/schedule?tab=completed',
        '/worker/bookings/{workerBooking}', '/worker/earnings', '/worker/earnings?period=all',
        '/worker/messages', '/worker/notifications', '/worker/ratings', '/worker/account',
        '/complaints/new', '/complaints/{workerComplaint}',
    ],
    'employer' => [
        '/employer', '/employer/search?q=event', '/employer/requests',
        '/employer/requests?status=requested', '/employer/requests/create',
        '/employer/requests/{employerRequest}', '/employer/requests/{employerEditableRequest}/edit',
        '/employer/matches', '/employer/requests/{employerRequest}/matches',
        '/employer/requests/{employerRequest}/matches?verified=1&min_score=50',
        '/employer/requests/{employerRequest}/candidates/{employerWorker}',
        '/employer/applications', '/employer/requests/{employerRequest}/applications',
        '/employer/requests/{employerRequest}/applications?tab=shortlisted',
        '/employer/requests/{employerEditableRequest}/confirm', '/employer/requests/{employerRequest}/booked',
        '/employer/bookings', '/employer/bookings/{employerBooking}',
        '/employer/attendance', '/employer/attendance?tab=approved',
        '/employer/messages', '/employer/talent', '/employer/reports',
        '/employer/reports?period=all', '/employer/costs', '/employer/company',
        '/employer/branches', '/employer/team', '/employer/ratings',
        '/employer/notifications', '/complaints/new',
    ],
    'employer-finance' => [
        '/employer', '/employer/costs', '/employer/reports', '/employer/company',
        '/employer/requests',
    ],
    'admin' => [
        '/admin', '/admin/search?q=a', '/admin/notifications',
        '/admin/verifications', '/admin/verifications?status=all',
        '/admin/verifications/{workerProfile}',
        '/admin/employers', '/admin/employers?status=all', '/admin/employers/{employer}',
        '/admin/moderation', '/admin/moderation?status=all', '/admin/moderation/{pendingRequest}',
        '/admin/matching/rules', '/admin/matching/history',
        '/admin/matching/history/{history}',
        '/admin/users', '/admin/users?role=worker', '/admin/users/{user}',
        '/admin/complaints', '/admin/complaints?status=open', '/admin/complaints/{complaint}',
        '/admin/reports', '/admin/reports?period=all',
        '/admin/notification-events', '/admin/audit', '/admin/settings',
        '/admin/admin-users', '/admin/status',
        '/admin/moderation/{request}', '/admin/matching/history?min_score=40',
    ],
];

$run = $group === 'all' ? array_keys($groups) : [$group];
$totalFailures = 0;
$totalChecked = 0;

foreach ($run as $name) {
    $paths = $groups[$name] ?? [];

    if ($paths === []) {
        echo "Unknown group: {$name}\n";

        continue;
    }

    echo "\n=== ".strtoupper($name)." ===\n";

    @unlink($jar);

    if (isset($demo[$name])) {
        [$identifier, $password] = $demo[$name];

        if (! signIn($base, $jar, $identifier, $password)) {
            echo "FAIL sign-in as {$identifier}\n";
            $totalFailures++;

            continue;
        }

        echo " OK  signed in as {$identifier}\n";
    }

    foreach ($paths as $path) {
        $resolved = preg_replace_callback('~\{(\w+)\}~', fn ($m) => $refs[$m[1]] ?? $m[0], $path);

        if (str_contains($resolved, '{')) {
            printf("SKIP %-58s (no demo record for this placeholder)\n", $path);

            continue;
        }

        [$code, $body, $error] = request($base.$resolved, $jar);
        $ok = $code >= 200 && $code < 400;
        $totalChecked++;

        printf("%-4s %-58s %8s bytes%s\n",
            $ok ? ' OK ' : 'FAIL', $resolved, number_format(strlen($body)),
            $error ? '  ('.$error.')' : ''
        );

        if (! $ok) {
            $totalFailures++;

            if (preg_match('~<title>(.*?)</title>~s', $body, $m)) {
                echo '     '.trim(html_entity_decode(strip_tags($m[1])))."\n";
            }
            if (preg_match('~"exception_message"[^>]*>(.*?)</~s', $body, $m)) {
                echo '     '.trim(html_entity_decode(strip_tags($m[1])))."\n";
            }
        }
    }
}

@unlink($jar);

echo "\n{$totalChecked} checked, {$totalFailures} failed\n";
exit($totalFailures > 0 ? 1 : 0);
