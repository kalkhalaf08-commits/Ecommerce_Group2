<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Http\Requests\ListNotificationsRequest;
use App\Modules\Notifications\Http\Resources\NotificationResource;
use App\Modules\Notifications\Services\NotificationService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

final class NotificationController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /** The authenticated user's own notification history. */
    public function index(ListNotificationsRequest $request): JsonResponse
    {
        return $this->paginated(
            $this->notifications->listForUser($request->user()->id, $request->perPage()),
            NotificationResource::class,
        );
    }
}
