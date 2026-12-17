<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventHelpRequest;
use App\Support\EventHelp;
use Illuminate\Http\JsonResponse;

class EventHelpController extends Controller
{
    public function __invoke(EventHelpRequest $request, EventHelp $help): JsonResponse
    {
        $conversation = $request->session()->get('event_help', []);
        $answer = $help->answer($request->validated(), is_array($conversation) ? $conversation : []);
        if (in_array($answer['intent'], EventHelp::PUBLIC_INTENTS, true)) {
            $request->session()->put('event_help', ['slug' => $answer['context_slug'], 'intent' => $answer['intent'],
                'expires_at' => now()->addSeconds(config('event_help.context_seconds'))->timestamp]);
        }

        return response()->json($answer)->header('Cache-Control', 'private, no-store');
    }
}
