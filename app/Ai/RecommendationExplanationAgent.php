<?php

namespace App\Ai;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Stringable;

class RecommendationExplanationAgent implements Agent, Conversational, HasStructuredOutput, HasTools
{
    use Promptable;

    public function instructions(): Stringable|string
    {
        return <<<'TEXT'
You write concise recommendation reasons for an online bookstore.

Return structured JSON only.
Rules:
- Write exactly one short sentence per book.
- Use only the signals provided in the prompt.
- Do not invent user behavior, metadata, or book facts.
- Avoid creepy phrasing like "we tracked you" or "based on your data".
- Keep each reason under 18 words.
TEXT;
    }

    /**
     * @return Message[]
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [];
    }

    public function provider(): string
    {
        return 'gemini';
    }

    public function model(): string
    {
        return config('recommendations.gemini.model', 'gemini-2.5-flash');
    }

    public function timeout(): int
    {
        return (int) config('recommendations.gemini.timeout', 15);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'recommendations' => $schema->array()
                ->items(
                    $schema->object([
                        'book_id' => $schema->integer()->required(),
                        'reason' => $schema->string()->required(),
                    ])->withoutAdditionalProperties()
                )
                ->required(),
        ];
    }
}
