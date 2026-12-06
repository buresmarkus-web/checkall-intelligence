<?php

namespace App\Modules\FreshRadar\Ai;

use Anthropic\Client;
use Anthropic\Messages\Message;
use App\Modules\FreshRadar\Services\Credentials;
use Psr\Http\Client\ClientInterface;
use RuntimeException;

/** Dünne Hülle um die offizielle Anthropic-Bibliothek. Der Key kommt nur aus dem Admin (verschlüsselt), nie aus dem Code. */
class AiGateway
{
    public function __construct(private ?ClientInterface $transporter = null)
    {
    }

    /**
     * @param  list<array<string,mixed>>  $messages
     * @param  list<array<string,mixed>>  $tools
     */
    public function create(string $model, string $system, array $messages, array $tools, string $effort, int $maxTokens): Message
    {
        $key = Credentials::get('anthropic') ?? throw new RuntimeException('Kein Anthropic-Zugang hinterlegt (Datenquellen → Zugang eintragen)');
        $options = ['maxRetries' => 2];
        if ($this->transporter !== null) {
            $options['transporter'] = $this->transporter;
        }
        $client = new Client(apiKey: $key, requestOptions: $options);

        // Kein erzwungener tool_choice (wird von den aktuellen Modellen abgelehnt): auto + ausdrückliche Anweisung im Prompt.
        return $client->messages->create(
            model: $model,
            maxTokens: $maxTokens,
            system: $system,
            messages: $messages,
            tools: $tools,
            outputConfig: ['effort' => $effort],
        );
    }
}
