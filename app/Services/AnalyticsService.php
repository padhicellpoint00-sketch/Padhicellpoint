<?php

namespace App\Services;

use App\Models\AnalyticsEvent;
use Illuminate\Http\Request;

class AnalyticsService
{
    public function track(
        int $tenantId,
        string $eventName,
        ?Request $request = null,
        array $meta = []
    ): void {
        try {
            $req = $request ?? request();
            $ua = strtolower((string) ($req?->userAgent() ?? ''));

            if ($this->isBot($ua)) {
                return;
            }

            $deviceType = 'desktop';
            if (str_contains($ua, 'ipad') || str_contains($ua, 'tablet')) {
                $deviceType = 'tablet';
            } elseif (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
                $deviceType = 'mobile';
            }

            $sessionKey = $req?->hasSession() ? $req->session()->getId() : ($req?->ip() ?? 'cli');
            $sessionHash = hash('sha256', $sessionKey . '|' . date('Y-m-d'));

            AnalyticsEvent::create([
                'tenant_id' => $tenantId,
                'event_name' => substr($eventName, 0, 50),
                'path' => $req ? '/' . ltrim((string) $req->path(), '/') : null,
                'referrer' => $req?->headers->get('referer') ? substr((string) $req->headers->get('referer'), 0, 250) : null,
                'device_type' => $deviceType,
                'session_hash' => $sessionHash,
                'meta' => !empty($meta) ? $meta : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never fail user requests if telemetry write hits a transient error
        }
    }

    public function summary(int $tenantId): array
    {
        $since7d = now()->subDays(6)->startOfDay();
        $todayStart = now()->startOfDay();

        $events = AnalyticsEvent::where('tenant_id', $tenantId)
            ->where('created_at', '>=', $since7d)
            ->get(['event_name', 'path', 'device_type', 'session_hash', 'created_at']);

        $todayEvents = $events->filter(fn ($e) => $e->created_at >= $todayStart);

        $todayViews = $todayEvents->where('event_name', 'page_view')->count();
        $weekViews = $events->where('event_name', 'page_view')->count();
        $uniqueVisitorsToday = $todayEvents->pluck('session_hash')->filter()->unique()->count();
        $uniqueVisitorsWeek = $events->pluck('session_hash')->filter()->unique()->count();

        $addToCart = $events->where('event_name', 'add_to_cart')->count();
        $purchases = $events->where('event_name', 'purchase')->count();
        $repairLeads = $events->where('event_name', 'generate_lead_repair')->count();
        $sellLeads = $events->where('event_name', 'generate_lead_sell')->count();
        $signups = $events->where('event_name', 'sign_up')->count();

        $totalConversions = $purchases + $repairLeads + $sellLeads;
        $conversionRate = $uniqueVisitorsWeek > 0
            ? round(($totalConversions / $uniqueVisitorsWeek) * 100, 1)
            : 0.0;

        $topPages = $events->where('event_name', 'page_view')
            ->groupBy('path')
            ->map->count()
            ->sortDesc()
            ->take(4);

        return [
            'today_views' => $todayViews,
            'week_views' => $weekViews,
            'unique_today' => $uniqueVisitorsToday,
            'unique_week' => $uniqueVisitorsWeek,
            'add_to_cart' => $addToCart,
            'purchases' => $purchases,
            'repair_leads' => $repairLeads,
            'sell_leads' => $sellLeads,
            'signups' => $signups,
            'conversion_rate' => $conversionRate,
            'top_pages' => $topPages,
        ];
    }

    private function isBot(string $ua): bool
    {
        if ($ua === '') {
            return false;
        }

        foreach (['bot', 'crawler', 'spider', 'slurp', 'curl', 'wget', 'uptime'] as $sig) {
            if (str_contains($ua, $sig)) {
                return true;
            }
        }

        return false;
    }
}
