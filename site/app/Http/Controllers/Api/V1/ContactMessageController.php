<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Messages from the site's contact form (the web admin's "Contact messages"): unread first, then the read ones, the
 * replied ones last (newest first in each); unread count, mark as read, mark as replied (the owner answered in
 * WhatsApp or by email: the links are in each row, the site sends nothing), delete. Owner only (route middleware and
 * ContactMessagePolicy).
 */
class ContactMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['unread' => ['nullable', 'boolean'], 'replied' => ['nullable', 'boolean']]);

        $messages = ContactMessage::query()
            ->when($request->boolean('unread') && array_key_exists('unread', $data), fn ($query) => $query->whereNull('read_at'))
            ->when($request->boolean('replied'), fn ($query) => $query->whereNotNull('replied_at'))
            ->inboxOrder()
            ->paginate(30)
            ->withQueryString();

        return response()->json([
            'unread' => ContactMessage::unreadCount(),
            'replied' => ContactMessage::whereNotNull('replied_at')->count(),
            'data' => $messages->getCollection()->map(fn (ContactMessage $message): array => $this->row($message))->values(),
            'meta' => ['current_page' => $messages->currentPage(), 'last_page' => $messages->lastPage(), 'total' => $messages->total()],
        ]);
    }

    public function read(ContactMessage $contactMessage): JsonResponse
    {
        Gate::authorize('update', $contactMessage);
        $contactMessage->markRead();

        return response()->json(['data' => $this->row($contactMessage)]);
    }

    /** The owner answered in WhatsApp or the mail app and says so: the message moves to «تم الرد». */
    public function replied(Request $request, ContactMessage $contactMessage): JsonResponse
    {
        Gate::authorize('update', $contactMessage);
        $data = $request->validate(['via' => ['required', Rule::in(ContactMessage::REPLY_WAYS)]]);

        $contactMessage->markReplied($data['via']);

        return response()->json(['data' => $this->row($contactMessage)]);
    }

    public function destroy(ContactMessage $contactMessage): Response
    {
        Gate::authorize('delete', $contactMessage);
        $contactMessage->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(ContactMessage $message): array
    {
        return [
            'id' => $message->id,
            'name' => trim($message->first_name.' '.$message->last_name),
            'email' => $message->email,
            'phone' => $message->phone,
            'message' => $message->message,
            'first_name' => $message->first_name,
            'read' => $message->read_at !== null,
            'replied' => $message->replied_at !== null,
            'replied_at' => $message->replied_at?->toIso8601String(),
            'replied_via' => $message->replied_via,
            'whatsapp_url' => $message->whatsappUrl(),
            'mailto_url' => $message->mailtoUrl(),
            'created_at' => $message->created_at->toIso8601String(),
        ];
    }
}
