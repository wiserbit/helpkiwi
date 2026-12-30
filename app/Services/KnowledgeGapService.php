<?php

namespace App\Services;

use App\Models\Message;
use App\Models\Site;

class KnowledgeGapService
{
    /**
     * Cluster repeated unanswered and thumbs-down visitor questions for a site.
     *
     * @return list<array{
     *     question: string,
     *     occurrences: int,
     *     unanswered_count: int,
     *     thumbs_down_count: int,
     *     sample_conversation_id: int,
     *     last_seen_at: string
     * }>
     */
    public function topGapsForSite(Site $site, int $limit = 10): array
    {
        $flaggedAssistantMessages = Message::query()
            ->select([
                'messages.id',
                'messages.conversation_id',
                'messages.unanswered',
                'messages.rating',
                'messages.created_at',
            ])
            ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->where('conversations.site_id', $site->id)
            ->where('messages.role', 'assistant')
            ->where(function ($query): void {
                $query->where('messages.unanswered', true)
                    ->orWhere('messages.rating', -1);
            })
            ->orderByDesc('messages.id')
            ->limit(500)
            ->get();

        if ($flaggedAssistantMessages->isEmpty()) {
            return [];
        }

        $conversationIds = $flaggedAssistantMessages
            ->pluck('conversation_id')
            ->unique()
            ->values()
            ->all();

        $userMessagesByConv = Message::query()
            ->select(['id', 'conversation_id', 'content', 'created_at'])
            ->whereIn('conversation_id', $conversationIds)
            ->where('role', 'user')
            ->orderBy('id')
            ->get()
            ->groupBy('conversation_id');

        $clusters = [];

        foreach ($flaggedAssistantMessages as $assistantMsg) {
            $convUserMsgs = $userMessagesByConv->get($assistantMsg->conversation_id);
            if (! $convUserMsgs || $convUserMsgs->isEmpty()) {
                continue;
            }

            // Find the closest preceding user message in the same conversation
            $precedingUserMsg = null;
            foreach ($convUserMsgs as $uMsg) {
                if ($uMsg->id < $assistantMsg->id) {
                    $precedingUserMsg = $uMsg;
                } else {
                    break;
                }
            }

            if ($precedingUserMsg === null) {
                continue;
            }

            $rawQuestion = trim((string) $precedingUserMsg->content);
            $normalizedKey = $this->normalizeQuestion($rawQuestion);
            if ($normalizedKey === '') {
                continue;
            }

            $timestamp = $assistantMsg->created_at?->toIso8601String() ?? now()->toIso8601String();

            if (! isset($clusters[$normalizedKey])) {
                $clusters[$normalizedKey] = [
                    'question' => $rawQuestion,
                    'occurrences' => 0,
                    'unanswered_count' => 0,
                    'thumbs_down_count' => 0,
                    'sample_conversation_id' => (int) $assistantMsg->conversation_id,
                    'last_seen_at' => $timestamp,
                ];
            }

            $clusters[$normalizedKey]['occurrences']++;

            if ($assistantMsg->unanswered) {
                $clusters[$normalizedKey]['unanswered_count']++;
            }
            if ((int) $assistantMsg->rating === -1) {
                $clusters[$normalizedKey]['thumbs_down_count']++;
            }

            if ($timestamp > $clusters[$normalizedKey]['last_seen_at']) {
                $clusters[$normalizedKey]['last_seen_at'] = $timestamp;
                $clusters[$normalizedKey]['sample_conversation_id'] = (int) $assistantMsg->conversation_id;
                $clusters[$normalizedKey]['question'] = $rawQuestion;
            }
        }

        $results = array_values($clusters);

        usort($results, static function (array $a, array $b): int {
            if ($b['occurrences'] !== $a['occurrences']) {
                return $b['occurrences'] <=> $a['occurrences'];
            }

            return strcmp($b['last_seen_at'], $a['last_seen_at']);
        });

        return array_slice($results, 0, max(1, $limit));
    }

    public function normalizeQuestion(string $text): string
    {
        $lower = mb_strtolower(trim($text), 'UTF-8');
        $stripped = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? $lower;
        $collapsed = preg_replace('/\s+/u', ' ', $stripped) ?? $stripped;

        return trim($collapsed);
    }
}
