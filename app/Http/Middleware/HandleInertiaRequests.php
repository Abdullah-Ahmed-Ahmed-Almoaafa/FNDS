<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Illuminate\Support\Facades\Auth;
use App\Services\ChatService;
use App\Http\Resources\ChatResource;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $shared = [
            ...parent::share($request),
        ];

        if (Auth::check() && $request->inertia()) {
            $chats = app(ChatService::class)->getUserChats(Auth::id());
            $shared['sidebarChats'] = ChatResource::collection($chats);
        }

        return $shared;
    }
}