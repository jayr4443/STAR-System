<?php

// namespace App\Http\Livewire\AI;

// use App\Models\AiConversation;
// use App\Models\AiMessage;
// use App\Services\AIService;
// use Illuminate\Support\Facades\Auth;
// use Illuminate\Support\Facades\Log;
// use Livewire\Component;

// class ChatPage extends Component
// {
//     public ?int $conversationId = null;
//     public array $messages       = []; // [['id'=>, 'role'=>, 'content'=>, 'created_at'=>], ...]
//     public string $input         = '';
//     public bool $loading         = false;
//     public string $error         = '';

//     protected $listeners = ['echo-refresh' => '$refresh'];

//     /**
//      * Optional {conversation} route param lets people deep-link a chat.
//      * Silently falls back to a fresh/empty state if it doesn't belong to them.
//      */
//     public function mount($conversation = null): void
//     {
//         if ($conversation) {
//             $this->loadConversation((int) $conversation);
//         }
//     }

//     // ── Sidebar list (auto-refreshes after every send/delete) ──────────────

//     public function getConversationsProperty()
//     {
//         return AiConversation::query()
//             ->where('user_id', Auth::id())
//             ->orderByDesc('updated_at')
//             ->limit(100)
//             ->get(['id', 'title', 'updated_at']);
//     }

//     // ── Conversation lifecycle ──────────────────────────────────────────────

//     public function newConversation(): void
//     {
//         $this->conversationId = null;
//         $this->messages       = [];
//         $this->input          = '';
//         $this->error          = '';
//     }

//     public function selectConversation(int $id): void
//     {
//         $this->error = '';
//         $this->loadConversation($id);
//     }

//     protected function loadConversation(int $id): void
//     {
//         $conversation = AiConversation::where('user_id', Auth::id())->find($id);

//         if (! $conversation) {
//             $this->newConversation();
//             return;
//         }

//         $this->conversationId = $conversation->id;
//         $this->messages = $conversation->messages()
//             ->get(['id', 'role', 'content', 'created_at'])
//             ->map(fn ($m) => [
//                 'id'         => $m->id,
//                 'role'       => $m->role,
//                 'content'    => $m->content,
//                 'created_at' => $m->created_at->format('h:i A'),
//             ])->toArray();
//     }

//     public function deleteConversation(int $id): void
//     {
//         $conversation = AiConversation::where('user_id', Auth::id())->find($id);
//         if (! $conversation) return;

//         $conversation->delete();

//         if ($this->conversationId === $id) {
//             $this->newConversation();
//         }
//     }

//     // ── Sending a message ────────────────────────────────────────────────────

//     public function sendMessage(): void
//     {
//         $text = trim($this->input);
//         if ($text === '' || $this->loading) return;

//         $this->error   = '';
//         $this->loading = true;
//         $this->input   = '';

//         try {
//             // First message in a fresh chat → create the conversation + title
//             if (! $this->conversationId) {
//                 $conversation = AiConversation::create([
//                     'user_id' => Auth::id(),
//                     'title'   => AiConversation::titleFrom($text),
//                 ]);
//                 $this->conversationId = $conversation->id;
//             } else {
//                 $conversation = AiConversation::where('user_id', Auth::id())->find($this->conversationId);
//                 if (! $conversation) {
//                     $this->error = 'This conversation no longer exists.';
//                     $this->loading = false;
//                     $this->newConversation();
//                     return;
//                 }
//             }

//             $userMsg = AiMessage::create([
//                 'conversation_id' => $conversation->id,
//                 'role'            => 'user',
//                 'content'         => $text,
//             ]);

//             $this->messages[] = [
//                 'id'         => $userMsg->id,
//                 'role'       => 'user',
//                 'content'    => $text,
//                 'created_at' => $userMsg->created_at->format('h:i A'),
//             ];

//             // Build history for the API call (last 20 turns is plenty of context)
//             $apiMessages = collect($this->messages)
//                 ->take(-20)
//                 ->map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']])
//                 ->values()->toArray();

//             $reply = AIService::assistantChat($apiMessages);

//             if ($reply) {
//                 $assistantMsg = AiMessage::create([
//                     'conversation_id' => $conversation->id,
//                     'role'            => 'assistant',
//                     'content'         => $reply,
//                 ]);

//                 $this->messages[] = [
//                     'id'         => $assistantMsg->id,
//                     'role'       => 'assistant',
//                     'content'    => $reply,
//                     'created_at' => $assistantMsg->created_at->format('h:i A'),
//                 ];

//                 $conversation->touch(); // bumps updated_at so it sorts to top of sidebar
//             } else {
//                 $this->error = 'STAR AI is unavailable right now. Check AI_API_KEY in your .env file.';
//             }
//         } catch (\Throwable $e) {
//             Log::error('ChatPage error: ' . $e->getMessage());
//             $this->error = 'Something went wrong. Please try again.';
//         }

//         $this->loading = false;
//         $this->dispatchBrowserEvent('chat-scroll-bottom');
//     }

//     public function render()
//     {
//         return view('livewire.ai.chat-page');
//     }
// }
