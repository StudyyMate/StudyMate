<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Hitung jumlah pesan chat baru (belum dibaca) yang masuk ke user.
     */
    public static function getUnreadCountForUser(int $userId): int
    {
        $incomingBySender = Chat::query()
            ->where('id_penerima', $userId)
            ->get(['id_chat', 'id_pengirim'])
            ->groupBy('id_pengirim');

        $unreadCount = 0;

        foreach ($incomingBySender as $senderId => $messages) {
            $lastSeenId = (int) Cache::get("chat_last_seen:{$userId}:{$senderId}", 0);
            $unreadCount += $messages->where('id_chat', '>', $lastSeenId)->count();
        }

        return $unreadCount;
    }

    /**
     * Tandai seluruh pesan masuk dari partner tertentu sudah dilihat oleh user.
     */
    public static function markThreadAsRead(int $userId, int $partnerId): void
    {
        $maxChatId = Chat::query()
            ->where('id_pengirim', $partnerId)
            ->where('id_penerima', $userId)
            ->max('id_chat');

        if ($maxChatId) {
            Cache::forever("chat_last_seen:{$userId}:{$partnerId}", (int) $maxChatId);
        }
    }
    public function index(): View
    {
        $userId = Auth::id();

        $partnerIds = Chat::query()
            ->where('id_pengirim', $userId)
            ->orWhere('id_penerima', $userId)
            ->orderByDesc('waktu_kirim')
            ->get()
            ->map(fn ($chat) => $chat->id_pengirim === $userId
                ? $chat->id_penerima
                : $chat->id_pengirim)
            ->unique()
            ->values();

        $threads = User::query()
            ->whereIn('id_user', $partnerIds)
            ->get()
            ->map(function ($partner) use ($userId) {
                $lastMessage = Chat::query()
                    ->where(function ($query) use ($userId, $partner) {
                        $query->where('id_pengirim', $userId)->where('id_penerima', $partner->id_user);
                    })
                    ->orWhere(function ($query) use ($userId, $partner) {
                        $query->where('id_pengirim', $partner->id_user)->where('id_penerima', $userId);
                    })
                    ->latest('waktu_kirim')
                    ->first();

                $partner->last_message = $lastMessage;
                return $partner;
            })
            ->sortByDesc(fn ($partner) => $partner->last_message?->waktu_kirim)
            ->values();

        return view('chat', compact('threads'));
    }

    public function room(User $partner): View
    {
        abort_if($partner->id_user === Auth::id(), 404);

        self::markThreadAsRead((int) Auth::id(), (int) $partner->id_user);

        return view('chat-room', compact('partner'));
    }

    public function messages(User $partner): JsonResponse
    {
        abort_if($partner->id_user === Auth::id(), 404);

        self::markThreadAsRead((int) Auth::id(), (int) $partner->id_user);

        $messages = Chat::query()
            ->where(function ($query) use ($partner) {
                $query->where('id_pengirim', Auth::id())
                    ->where('id_penerima', $partner->id_user);
            })
            ->orWhere(function ($query) use ($partner) {
                $query->where('id_pengirim', $partner->id_user)
                    ->where('id_penerima', Auth::id());
            })
            ->orderBy('waktu_kirim')
            ->get()
            ->map(fn ($chat) => [
                'id' => $chat->id_chat,
                'message' => $chat->pesan,
                'outgoing' => $chat->id_pengirim === Auth::id(),
                'time' => $chat->waktu_kirim?->format('H.i'),
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request, User $partner): JsonResponse
    {
        abort_if($partner->id_user === Auth::id(), 404);

        $data = $request->validate([
            'pesan' => ['required', 'string', 'max:2000'],
        ]);

        $chat = Chat::create([
            'id_pengirim' => Auth::id(),
            'id_penerima' => $partner->id_user,
            'pesan' => trim($data['pesan']),
        ]);

        return response()->json([
            'message' => [
                'id' => $chat->id_chat,
                'message' => $chat->pesan,
                'outgoing' => true,
                'time' => $chat->waktu_kirim?->format('H.i'),
            ],
        ], 201);
    }
}
