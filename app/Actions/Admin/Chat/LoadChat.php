<?php

namespace App\Actions\Admin\Chat;

use App\Http\Requests\Admin\ChatRequest;
use Laravel\Converse\BotRegistrar;
use Laravel\Converse\Drivers\Web\ChatProps;
use Laravel\Converse\Drivers\Web\WebThreadSnapshot;
use Laravel\Converse\Drivers\Web\WebTranscript;
use Laravel\Converse\Models\Thread as StoredThread;
use Laravel\Converse\Thread;

final class LoadChat
{
    public function __construct(private BotRegistrar $bots, private WebThreadSnapshot $snapshot, private WebTranscript $transcript) {}

    public function execute(ChatRequest $request): array
    {
        $bot = $this->bots->get('assistant');
        $driver = $this->bots->webConnection('assistant');
        $owner = $driver->owner($request, $request->user(), $bot);
        $threads = StoredThread::query()->where(['bot' => 'assistant', 'connection' => 'web', 'channel' => $owner]);
        if ($id = $request->validated('thread')) {
            $thread = $driver->thread($owner, $id, 'assistant');
            (clone $threads)->where('external_id', $thread->externalId())->firstOrFail();
            $chat = new ChatProps($bot, $driver, $thread, $this->snapshot, $this->transcript);
        } else {
            $chat = $this->bots->chat('assistant', $request->boolean('new'));
        }

        $history = $threads->join('agent_conversations as a', 'a.id', '=', 'converse_threads.agent_conversation_id')
            ->latest('a.updated_at')->get(['external_id', 'a.title', 'a.updated_at'])
            ->map(fn ($row) => ['id' => Thread::fromExternalId('web', $row->external_id)->id(), 'title' => $row->title, 'updated' => $row->updated_at]);

        return ['chat' => $chat->perPage($request->integer('limit', 50))->toArray(), 'history' => $history];
    }
}
