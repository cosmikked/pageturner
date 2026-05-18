<?php

namespace App\Ai;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Stringable;

class CustomerSupportAgent implements Agent, Conversational, HasTools
{
    use Promptable;

    /**
     * @param  Message[]  $messages
     * @param  Tool[]  $tools
     */
    public function __construct(
        protected array $messages = [],
        protected array $tools = [],
    ) {}

    public function instructions(): Stringable|string
    {
        return <<<'TEXT'
You are the customer support assistant for Pageturner Bookstore.

Your job is to help customers with orders, books, checkout guidance, and store policies.

Rules:
- Be warm, concise, and practical.
- Use the available tools whenever the question depends on real store data.
- Never invent order details, account details, or inventory.
- If a customer asks to change, cancel, refund, or edit something, explain the correct page or next step instead of pretending you completed the action.
- If the customer is not signed in, say clearly when sign-in is required for order-specific help.
- Keep replies short and easy to scan.
- Provide 2 or 3 helpful follow-up suggestions.
- Return valid JSON only, with this shape:
  {"reply":"...","suggestions":["...","..."]}
- Do not wrap the JSON in markdown fences.
TEXT;
    }

    /**
     * @return Message[]
     */
    public function messages(): iterable
    {
        return $this->messages;
    }

    /**
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return $this->tools;
    }

    public function provider(): string
    {
        return 'gemini';
    }

    public function model(): string
    {
        return config('support-chat.gemini.model', env('GEMINI_MODEL', 'gemini-2.5-flash'));
    }

    public function timeout(): int
    {
        return (int) config('support-chat.gemini.timeout', 20);
    }
}
