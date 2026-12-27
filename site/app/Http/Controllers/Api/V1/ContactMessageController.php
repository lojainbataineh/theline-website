<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Messages from the site's contact form (the web admin's "Contact messages"): newest first, unread count, mark as
 * read, delete. Owner only (route middleware and ContactMessagePolicy).
 */
class ContactMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['unread' => ['nullable', 'boolean']]);

        $messages = ContactMessage::query()
            ->when($request->boolean('unread') && array_key_exists('unread', $data), fn ($query) => $query->whereNull('read_at'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return response()->json([
            'unread' => ContactMessage::whereNull('read_at')->count(),
            'data' => $messages->getCollection()->map(fn (ContactMessage $message): array => $this->row($message))->values(),
            'meta' => ['current_page' => $messages->currentPage(), 'last_page' => $messages->lastPage(), 'total' => $messages->total()],
        ]);
    }

    public function read(ContactMessage $contactMessage): JsonResponse
    {
        Gate::authorize('update', $contactMessage);
        $contactMessage->read_at ??= now();
        $contactMessage->save();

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
            'read' => $message->read_at !== null,
            'created_at' => $message->created_at->toIso8601String(),
        ];
    }
}
