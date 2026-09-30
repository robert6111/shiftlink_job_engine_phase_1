<?php

namespace App\Services\System;

use App\Services\Notifications\ChannelRegistry;
use App\Services\Payments\GatewayRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Real service checks for the admin System Status screen.
 *
 * Anything that is not actually integrated is reported as "Not configured",
 * never as "Operational". The screen must describe reality.
 */
class SystemHealth
{
    public const OPERATIONAL = 'operational';

    public const DEGRADED = 'degraded';

    public const DOWN = 'down';

    public const NOT_CONFIGURED = 'not_configured';

    public function __construct(private readonly ChannelRegistry $channels) {}

    /** @return array<int,array<string,mixed>> */
    public function checks(): array
    {
        return [
            $this->application(),
            $this->database(),
            $this->cache(),
            $this->queue(),
            $this->storage(),
            $this->mail(),
            $this->sms(),
            $this->whatsapp(),
            $this->payments(),
        ];
    }

    private function application(): array
    {
        return $this->result('Core application', 'server', self::OPERATIONAL,
            'Laravel '.app()->version().' on PHP '.PHP_VERSION,
            ['Environment' => app()->environment(), 'Debug mode' => config('app.debug') ? 'On' : 'Off']);
    }

    private function database(): array
    {
        $started = microtime(true);

        try {
            DB::connection()->getPdo();
            DB::select('select 1');
            $ms = (int) round((microtime(true) - $started) * 1000);

            return $this->result('Database', 'db', self::OPERATIONAL,
                'Responding in '.$ms.' ms',
                ['Driver' => DB::connection()->getDriverName(), 'Connection' => config('database.default')]);
        } catch (Throwable $e) {
            return $this->result('Database', 'db', self::DOWN, 'Connection failed',
                ['Connection' => config('database.default')]);
        }
    }

    private function cache(): array
    {
        try {
            $key = 'shiftlink.health.'.uniqid();
            Cache::put($key, 'ok', 5);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);

            return $this->result('Cache', 'layers', $ok ? self::OPERATIONAL : self::DEGRADED,
                $ok ? 'Read and write succeeded' : 'Write succeeded but read failed',
                ['Store' => config('cache.default')]);
        } catch (Throwable $e) {
            return $this->result('Cache', 'layers', self::DOWN, 'Cache store unavailable',
                ['Store' => config('cache.default')]);
        }
    }

    private function queue(): array
    {
        $connection = config('queue.default');

        if ($connection === 'sync') {
            return $this->result('Background queue', 'refresh', self::DEGRADED,
                'Running synchronously. Jobs execute inside the web request; no worker is needed but long jobs slow requests down.',
                ['Connection' => 'sync']);
        }

        try {
            $pending = $connection === 'database'
                ? DB::table(config('queue.connections.database.table', 'jobs'))->count()
                : null;

            $failed = DB::table('failed_jobs')->count();

            return $this->result('Background queue', 'refresh',
                $failed > 0 ? self::DEGRADED : self::OPERATIONAL,
                $pending === null
                    ? 'Queue connection configured'
                    : $pending.' pending, '.$failed.' failed',
                ['Connection' => $connection]);
        } catch (Throwable $e) {
            return $this->result('Background queue', 'refresh', self::DEGRADED,
                'Queue tables not reachable', ['Connection' => $connection]);
        }
    }

    private function storage(): array
    {
        try {
            $disk = Storage::disk('local');
            $key = 'health/'.uniqid().'.txt';
            $disk->put($key, 'ok');
            $ok = $disk->get($key) === 'ok';
            $disk->delete($key);

            return $this->result('Private file storage', 'file',
                $ok ? self::OPERATIONAL : self::DEGRADED,
                $ok ? 'Private disk readable and writable' : 'Private disk write failed',
                ['Disk' => 'local (storage/app/private)']);
        } catch (Throwable $e) {
            return $this->result('Private file storage', 'file', self::DOWN,
                'Private disk unavailable', ['Disk' => 'local']);
        }
    }

    private function mail(): array
    {
        $mailer = config('mail.default');
        $available = $this->channels->isAvailable('mail');

        return $this->result('Email notifications', 'mail',
            $available ? self::OPERATIONAL : self::NOT_CONFIGURED,
            $available
                ? 'Sending through the "'.$mailer.'" transport'
                : 'No mail transport configured. Email notifications are not sent.',
            ['Transport' => $mailer]);
    }

    private function sms(): array
    {
        $driver = config('shiftlink.channels.sms');

        return $this->result('SMS gateway', 'phone',
            $driver ? self::OPERATIONAL : self::NOT_CONFIGURED,
            $driver
                ? 'Sending through '.$driver
                : 'No SMS provider is integrated in Phase 1. One-time codes are written to the application log instead.',
            ['Driver' => $driver ?: 'None']);
    }

    private function whatsapp(): array
    {
        $driver = config('shiftlink.channels.whatsapp');

        return $this->result('WhatsApp gateway', 'msg',
            $driver ? self::OPERATIONAL : self::NOT_CONFIGURED,
            $driver
                ? 'Sending through '.$driver
                : 'No WhatsApp provider is integrated in Phase 1.',
            ['Driver' => $driver ?: 'None']);
    }

    private function payments(): array
    {
        // Reported from a driver that actually resolves, not from the mere
        // presence of a name in the environment: a gateway nobody can build
        // is a fault, not an integration.
        $registry = app(GatewayRegistry::class);
        $status = $registry->status();

        $state = match (true) {
            $status['fault'] => self::DOWN,
            $status['available'] => self::OPERATIONAL,
            default => self::NOT_CONFIGURED,
        };

        return $this->result('Payment gateway', 'wallet', $state, $status['note'],
            ['Gateway' => $registry->configuredName() ?: 'None']);
    }

    /** @return array<string,mixed> */
    private function result(string $name, string $icon, string $status, string $detail, array $meta = []): array
    {
        return [
            'name' => $name,
            'icon' => $icon,
            'status' => $status,
            'label' => self::label($status),
            'badge' => self::badge($status),
            'detail' => $detail,
            'meta' => $meta,
        ];
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::OPERATIONAL => 'Operational',
            self::DEGRADED => 'Degraded',
            self::DOWN => 'Unavailable',
            default => 'Not configured',
        };
    }

    public static function badge(string $status): string
    {
        return match ($status) {
            self::OPERATIONAL => 'b-ok',
            self::DEGRADED => 'b-warn',
            self::DOWN => 'b-err',
            default => 'b-neutral',
        };
    }
}
