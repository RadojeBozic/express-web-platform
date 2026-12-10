<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscribeNewsletterRequest;
use App\Models\NewsletterSubscriber;
use App\Services\NewsletterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NewsletterController extends Controller
{
    public function subscribe(SubscribeNewsletterRequest $request, NewsletterService $service): JsonResponse
    {
        $service->subscribe($request->validated('email'), $request->validated('locale'));

        // Identical body/status for new, pending, active, opted-out and delivery-failed addresses.
        return response()->json(['message' => 'newsletter.request_received'], 202);
    }

    public function manage(Request $request, string $subscriber, NewsletterService $service): Response
    {
        $locale = in_array($request->query('lang'), ['sr', 'en', 'de'], true) ? $request->query('lang') : 'sr';
        app()->setLocale($locale);
        $action = $request->routeIs('newsletter.confirm') ? 'confirm' : 'unsubscribe';
        $cycle = $request->query('cycle');
        $record = null;
        if (is_string($cycle) && $request->hasValidSignature(false)) {
            $record = $service->inspect((int) $subscriber, $cycle);
        }
        $outcome = 'invalid';
        $button = null;
        if ($record) {
            if ($request->isMethod('post')) {
                $outcome = $service->act($record->id, $cycle, $action);
            } elseif ($action === 'confirm' && $record->status !== NewsletterSubscriber::PENDING) {
                $outcome = $record->status === NewsletterSubscriber::SUBSCRIBED ? 'already_confirmed' : 'inactive';
            } elseif ($action === 'unsubscribe' && $record->status === NewsletterSubscriber::UNSUBSCRIBED) {
                $outcome = 'already_unsubscribed';
            } else {
                $outcome = $action.'_preview';
                $button = $action;
            }
        }

        return response()->view('newsletter.manage', [
            'outcome' => $outcome, 'button' => $button, 'actionUrl' => $request->fullUrl(),
            'blogUrl' => rtrim(config('newsletter.frontend_url'), '/').'/blog',
        ], $outcome === 'invalid' ? 403 : 200)->withHeaders([
            'Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
        ]);
    }
}
