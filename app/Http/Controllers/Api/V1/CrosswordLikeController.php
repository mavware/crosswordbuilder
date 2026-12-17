<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\WebhookEvent;
use App\Http\Controllers\Controller;
use App\Jobs\DispatchWebhooks;
use App\Models\Crossword;
use App\Notifications\CrosswordLiked;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @tags Crossword Likes
 */
class CrosswordLikeController extends Controller
{
    public function store(Request $request, Crossword $crossword): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $wasCreated = $user->crosswordLikes()->firstOrCreate([
            'user_id' => $user->id,
            'crossword_id' => $crossword->id,
        ])->wasRecentlyCreated;

        if ($wasCreated) {
            $crosswordOwner = $crossword->user;

            if ($crosswordOwner->id !== $user->id) {
                $crosswordOwner->notify(new CrosswordLiked($crossword, $user));
            }

            DispatchWebhooks::dispatch(WebhookEvent::PuzzleLiked, $crossword->user_id, [
                'puzzle_id' => $crossword->id,
                'puzzle_title' => $crossword->title,
                'liker_id' => $user->id,
                'liker_name' => $user->name,
            ]);
        }

        return response()->json(null, 201);
    }

    public function destroy(Request $request, Crossword $crossword): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $user->crosswordLikes()
            ->where('crossword_id', $crossword->id)
            ->delete();

        return response()->json(null, 204);
    }
}
