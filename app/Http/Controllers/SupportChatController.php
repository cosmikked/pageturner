<?php

namespace App\Http\Controllers;

use App\Ai\CustomerSupportAgent;
use App\Ai\Tools\GetBookDetailsTool;
use App\Ai\Tools\GetStorePoliciesTool;
use App\Ai\Tools\LookupOrderByReferenceTool;
use App\Ai\Tools\LookupRecentOrdersTool;
use App\Ai\Tools\SearchBooksTool;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\UserMessage;
use Throwable;

class SupportChatController extends Controller
{
    private const SESSION_KEY = 'support_chat_history';
    private const MAX_HISTORY_MESSAGES = 10;

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $history = $this->historyFromSession();
        $message = trim($validated['message']);

        if (! $this->enabled()) {
            return response()->json($this->fallbackResponse(
                'Support chat is currently unavailable. You can still browse books, view orders, or check your profile pages directly.'
            ));
        }

        try {
            $agent = new CustomerSupportAgent(
                messages: $history,
                tools: $this->toolsFor($request->user())
            );

            $response = $agent->prompt($message);
            $payload = $this->extractPayload($response);
            $reply = $this->normalizeReplyFormatting((string) ($payload['reply'] ?? ''));
            $suggestions = collect($payload['suggestions'] ?? [])
                ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                ->map(fn ($value) => trim($value))
                ->take(3)
                ->values()
                ->all();

            if ($reply === '') {
                return response()->json($this->fallbackResponse(
                    'I could not generate a support answer right now. Please try again or check your Orders and Books pages.'
                ));
            }

            $this->storeHistory($history, $message, $reply);

            return response()->json([
                'reply' => $reply,
                'suggestions' => count($suggestions) >= 2 ? $suggestions : $this->defaultSuggestions($request->user()),
            ]);
        } catch (RateLimitedException $e) {
            Log::warning('Customer support chat failed.', [
                'message' => $e->getMessage(),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json($this->fallbackResponse(
                'Support chat is temporarily busy right now. Please wait a moment and try again.'
            ));
        } catch (Throwable $e) {
            Log::warning('Customer support chat failed.', [
                'message' => $e->getMessage(),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json($this->fallbackResponse(
                'I am having trouble connecting right now. Please try again in a moment or use the Orders and Books pages directly.'
            ));
        }
    }

    public function reset(): JsonResponse
    {
        session()->forget(self::SESSION_KEY);

        return response()->json([
            'message' => 'Support chat history cleared.',
            'suggestions' => $this->defaultSuggestions(request()->user()),
        ]);
    }

    /**
     * @return array<int, \Laravel\Ai\Messages\Message>
     */
    private function historyFromSession(): array
    {
        return collect(session(self::SESSION_KEY, []))
            ->map(function (array $item) {
                return ($item['role'] ?? 'user') === 'assistant'
                    ? new AssistantMessage((string) ($item['content'] ?? ''))
                    : new UserMessage((string) ($item['content'] ?? ''));
            })
            ->all();
    }

    /**
     * @param  array<int, \Laravel\Ai\Messages\Message>  $history
     */
    private function storeHistory(array $history, string $message, string $reply): void
    {
        $serialized = collect([
            ...collect($history)->map(fn ($item) => [
                'role' => $item->role->value,
                'content' => (string) $item->content,
            ])->all(),
            ['role' => 'user', 'content' => $message],
            ['role' => 'assistant', 'content' => $reply],
        ])->take(-self::MAX_HISTORY_MESSAGES)->values()->all();

        session([self::SESSION_KEY => $serialized]);
    }

    /**
     * @return array<int, object>
     */
    private function toolsFor(?User $user): array
    {
        return [
            new LookupRecentOrdersTool($user),
            new LookupOrderByReferenceTool($user),
            new SearchBooksTool,
            new GetBookDetailsTool,
            new GetStorePoliciesTool,
        ];
    }

    private function enabled(): bool
    {
        return (bool) config('support-chat.enabled', true)
            && filled(config('ai.providers.gemini.key'));
    }

    private function extractPayload(object $response): array
    {
        $structured = property_exists($response, 'structured') ? $response->structured : null;

        if (is_array($structured)) {
            return $structured;
        }

        $text = trim((string) ($response->text ?? ''));
        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            $decoded = $this->extractJsonObjectFromText($text);
        }

        return is_array($decoded) ? $decoded : [
            'reply' => $text,
            'suggestions' => [],
        ];
    }

    private function extractJsonObjectFromText(string $text): ?array
    {
        $start = strrpos($text, '{');
        $end = strrpos($text, '}');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $candidate = substr($text, $start, $end - $start + 1);
        $decoded = json_decode($candidate, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function fallbackResponse(string $reply): array
    {
        return [
            'reply' => $this->normalizeReplyFormatting($reply),
            'suggestions' => $this->defaultSuggestions(request()->user()),
        ];
    }

    private function normalizeReplyFormatting(string $reply): string
    {
        $reply = trim($reply);

        if ($reply === '') {
            return $reply;
        }

        $lines = preg_split("/\r\n|\n|\r/", $reply) ?: [];
        $normalized = [];
        $counter = 1;

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($trimmed === '') {
                $normalized[] = '';
                continue;
            }

            if (preg_match('/^\*\s+(.+)$/', $trimmed, $matches)) {
                $normalized[] = $counter.'. '.$matches[1];
                $counter++;
                continue;
            }

            if (preg_match('/^\-\s+(.+)$/', $trimmed, $matches)) {
                $normalized[] = $counter.'. '.$matches[1];
                $counter++;
                continue;
            }

            $normalized[] = $trimmed;
        }

        return implode("\n", $normalized);
    }

    private function defaultSuggestions(?User $user): array
    {
        if ($user) {
            return [
                'Where is my latest order?',
                'Show me fantasy books',
                'How do I cancel an order?',
            ];
        }

        return [
            'Show me mystery books',
            'How do I create an account?',
            'How does checkout work?',
        ];
    }
}
