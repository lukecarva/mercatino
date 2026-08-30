<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\MessageSent;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\BlockedMessage;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use App\Services\MessageFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConversationController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $conversations = Conversation::with(['buyer', 'seller', 'product', 'messages' => fn ($q) => $q->latest()->limit(1)])
            ->forUser(auth()->id())
            ->orderByDesc('last_message_at')
            ->paginate(20);

        return ConversationResource::collection($conversations);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'seller_id'  => ['required', 'integer', 'exists:users,id', 'different:' . auth()->id()],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'message'    => ['required', 'string', 'max:1000'],
        ]);

        // Bloquear antes de criar a conversa para evitar registros órfãos
        if (app(MessageFilterService::class)->hasContactInfo($request->message)) {
            abort(422, 'Mensagens com informações de contato externo são proibidas e podem resultar em banimento da conta.');
        }

        $conversation = Conversation::firstOrCreate([
            'buyer_id'   => auth()->id(),
            'seller_id'  => $request->seller_id,
            'product_id' => $request->product_id,
        ]);

        $message = $this->saveMessage($conversation, auth()->user(), $request->message);

        return ConversationResource::make($conversation->load(['buyer', 'seller', 'product']))
            ->additional(['first_message' => new MessageResource($message)])
            ->response()
            ->setStatusCode(201);
    }

    public function messages(int $id): AnonymousResourceCollection
    {
        $conversation = Conversation::forUser(auth()->id())->findOrFail($id);

        // Marcar como lidas
        Message::where('conversation_id', $id)
            ->where('sender_id', '!=', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = Message::with('sender')
            ->where('conversation_id', $id)
            ->oldest()
            ->paginate(50);

        return MessageResource::collection($messages);
    }

    public function sendMessageToConversation(Request $request, int $id): JsonResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $conversation = Conversation::forUser(auth()->id())->findOrFail($id);
        $message      = $this->saveMessage($conversation, auth()->user(), $request->body);

        return MessageResource::make($message->load('sender'))
            ->response()
            ->setStatusCode(201);
    }

    private function saveMessage(Conversation $conversation, $sender, string $body): Message
    {
        $filter = app(MessageFilterService::class);

        if ($filter->hasContactInfo($body)) {
            BlockedMessage::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => $sender->id,
                'original_body'   => $body,
            ]);

            abort(422, 'Mensagens com informações de contato externo são proibidas e podem resultar em banimento da conta.');
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $sender->id,
            'body'            => $body,
            'type'            => 'text',
        ]);

        $conversation->update(['last_message_at' => now()]);

        broadcast(new MessageSent($message))->toOthers();

        // Notifica o outro participante da conversa.
        $recipientId = $conversation->buyer_id === $sender->id
            ? $conversation->seller_id
            : $conversation->buyer_id;
        User::find($recipientId)?->notify(new NewMessageNotification($message->loadMissing('sender')));

        return $message;
    }
}
