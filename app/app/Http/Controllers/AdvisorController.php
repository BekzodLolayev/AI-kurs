<?php

namespace App\Http\Controllers;

use App\Advisor\Advisor;
use App\Advisor\Unavailable;
use App\Advisor\Visitor;
use App\Models\AdvisorSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdvisorController extends Controller
{
    /** Cookie'ni o'chirib, yangi mehmon bo'lib kelaveradigan qurilma uchun: kunlik chegaraning shuncha barobari. */
    private const GUESTS_PER_ADDRESS = 20;

    public function __invoke(Request $request, Advisor $advisor): StreamedResponse|JsonResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'max:'.Advisor::MAX_QUESTION],
            'conversation' => ['required', 'uuid'],
        ]);
        $settings = AdvisorSettings::current();
        $visitor = Visitor::current($request);

        try {
            if (! $visitor->user()) {
                $this->limitAddress($request, $settings);
            }
            $row = $advisor->accept($settings, $visitor, $data['conversation'], trim($data['question']));
        } catch (Unavailable $e) {
            return response()->json(['message' => $e->getMessage()], 429);
        }

        return response()->stream(function () use ($advisor, $settings, $visitor, $row) {
            // Odam sahifani yopsa ham javob oxirigacha olinadi: sarflangan pul hisobda qoladi.
            ignore_user_abort(true);
            set_time_limit(300);

            foreach ($advisor->answer($settings, $visitor, $row) as $event) {
                yield json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
            }
        }, 200, [
            'Content-Type' => 'application/x-ndjson; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function limitAddress(Request $request, AdvisorSettings $settings): void
    {
        $limit = $settings->guest_daily_limit * self::GUESTS_PER_ADDRESS;

        if (! RateLimiter::attempt('advisor-address:'.$request->ip(), $limit, fn () => true, 86400)) {
            throw new Unavailable(__('site.advisor.guest_limit', ['count' => $settings->guest_daily_limit]));
        }
    }
}
