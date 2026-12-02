<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnforceSubscriptionLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $subscription = $user?->activeSubscription()->with('plan')->first();

        // Demo / internal API keys listed in SUBSCRIPTION_EXEMPT_API_KEYS are not limited by
        // subscription expiry or SMS count. Revocation, account suspension and rate limits
        // still apply (other middleware). Usage is still counted when a subscription exists.
        if ($this->isExempt($request)) {
            if ($subscription) {
                $request->attributes->set('subscription', $subscription);
            }

            return $next($request);
        }

        if (! $subscription) {
            return response()->json(['message' => 'No active subscription'], 402);
        }

        if ($subscription->expires_at->isPast() && $subscription->status === 'active') {
            $subscription->update([
                'status' => 'grace',
                'grace_ends_at' => $subscription->expires_at->copy()->addDays(3),
            ]);
            $subscription->refresh();
        }

        if (! $subscription->allowsSend()) {
            return response()->json([
                'message' => 'SMS limit reached or subscription expired',
                'sms_used' => $subscription->sms_used,
                'sms_limit' => $subscription->plan->sms_limit,
            ], 402);
        }

        $request->attributes->set('subscription', $subscription);

        return $next($request);
    }

    /**
     * True when the authenticated API key's public id (X-API-Key) is in the exempt list.
     */
    protected function isExempt(Request $request): bool
    {
        $exempt = (array) config('services.subscription_exempt_api_keys', []);
        if ($exempt === []) {
            return false;
        }

        $apiKey = $request->attributes->get('api_key');
        $key = $apiKey?->key;

        if ($key && in_array($key, $exempt, true)) {
            Log::debug('Subscription limit skipped for exempt API key', ['api_key_id' => $apiKey->id]);

            return true;
        }

        return false;
    }
}
