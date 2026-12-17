<?php

declare(strict_types=1);

use App\Application\ShoppingList\ItemPhrase;
use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\UnreadableReason;
use App\Infrastructure\ListParsing\BedrockNovaListParser;
use Aws\BedrockRuntime\BedrockRuntimeClient;
use Aws\BedrockRuntime\Exception\BedrockRuntimeException;
use Aws\Exception\CredentialsException;
use Aws\MockHandler;
use Aws\Result;

/**
 * A parser whose client answers from the queue of `$mock`, with no network and no credentials.
 */
function bedrockParser(MockHandler $mock): BedrockNovaListParser
{
    return new BedrockNovaListParser(new BedrockRuntimeClient([
        'version' => 'latest',
        'region' => 'us-east-1',
        'credentials' => false,
        'retries' => 0,
        'handler' => $mock,
    ]), 'amazon.nova-micro-v1:0', 1024);
}

/**
 * The data of a Converse answer that stopped for `$stopReason` with these content blocks.
 *
 * @param  list<array<string, mixed>>  $content  The content blocks of the message.
 * @return array<string, mixed>
 */
function converseAnswer(array $content, string $stopReason = 'tool_use'): array
{
    return [
        'output' => ['message' => ['role' => 'assistant', 'content' => $content]],
        'stopReason' => $stopReason,
        'usage' => ['inputTokens' => 400, 'outputTokens' => 60, 'totalTokens' => 460],
    ];
}

/**
 * The data of a Converse answer whose only block calls `record_items` with this input.
 *
 * @return array<string, mixed>
 */
function toolAnswer(mixed $input, string $tool = BedrockNovaListParser::TOOL): array
{
    return converseAnswer([['toolUse' => ['toolUseId' => 'tooluse_1', 'name' => $tool, 'input' => $input]]]);
}

/**
 * The reason the parser gives for failing on this answer or error.
 *
 * @param  array<mixed>|Throwable  $answer  The data of the answer, or the error the client raises.
 */
function unreadableReason(array|Throwable $answer): UnreadableReason
{
    $mock = new MockHandler;
    $mock->append(is_array($answer) ? new Result($answer) : $answer);

    try {
        bedrockParser($mock)->parse('2 kg arroz, feijão');
    } catch (ListTextUnreadable $error) {
        expect($error->getMessage())->not->toContain('arroz');

        return $error->reason;
    }

    throw new LogicException('The parser read the list.');
}

/**
 * A service error of Bedrock with this code, as the SDK raises it.
 *
 * @param  array<string, mixed>  $context  More context of the error, such as `connection_error`.
 */
function bedrockError(string $code, array $context = []): BedrockRuntimeException
{
    $command = new BedrockRuntimeClient(['version' => 'latest', 'region' => 'us-east-1', 'credentials' => false])
        ->getCommand('Converse', ['modelId' => 'amazon.nova-micro-v1:0', 'messages' => []]);

    return new BedrockRuntimeException('Bedrock failed.', $command, ['code' => $code, ...$context]);
}

it('turns the items of the tool call into phrases, in order', function (): void {
    $mock = new MockHandler;
    $mock->append(new Result(toolAnswer(['items' => [
        ['name' => 'Rice', 'fragment' => '2 kg arroz'],
        ['name' => 'black  beans', 'fragment' => ' feijão preto '],
    ]])));

    $phrases = bedrockParser($mock)->parse('2 kg arroz, feijão preto');

    expect(array_map(static fn (ItemPhrase $phrase): array => [$phrase->name, $phrase->fragment], $phrases))->toBe([
        ['rice', '2 kg arroz'],
        ['black beans', 'feijão preto'],
    ]);
});

it('sends one Converse request with the model, the prompt, the forced tool and the limits', function (): void {
    $mock = new MockHandler;
    $mock->append(new Result(toolAnswer(['items' => [['name' => 'rice', 'fragment' => 'rice']]])));
    $mock->append(new Result(toolAnswer(['items' => [['name' => 'beans', 'fragment' => 'beans']]])));

    bedrockParser($mock)->parse('rice');

    $command = $mock->getLastCommand();
    $item = static fn (string $description): array => ['type' => 'string', 'description' => $description];
    expect($mock->count())->toBe(1)
        ->and($command->getName())->toBe('Converse')
        ->and($command['modelId'])->toBe('amazon.nova-micro-v1:0')
        ->and($command['system'])->toBe([['text' => BedrockNovaListParser::SYSTEM_PROMPT]])
        ->and($command['messages'])->toBe([['role' => 'user', 'content' => [['text' => 'rice']]]])
        ->and($command['inferenceConfig'])->toBe(['maxTokens' => 1024, 'temperature' => 0.0])
        ->and($command['toolConfig'])->toBe([
            'tools' => [[
                'toolSpec' => [
                    'name' => 'record_items',
                    'description' => 'Records the products named in the shopping list.',
                    'inputSchema' => ['json' => [
                        'type' => 'object',
                        'properties' => [
                            'items' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'name' => $item('A short English product name, in lower case.'),
                                        'fragment' => $item('The part of the list it was read from, as typed.'),
                                    ],
                                    'required' => ['name', 'fragment'],
                                ],
                            ],
                        ],
                        'required' => ['items'],
                    ]],
                ],
            ]],
            'toolChoice' => ['tool' => ['name' => 'record_items']],
        ]);
});

it('asks for English product names and the original fragment, ignoring quantities', function (): void {
    expect(BedrockNovaListParser::SYSTEM_PROMPT)
        ->toContain('English product name')
        ->toContain('fragment')
        ->toContain('Ignore quantities');
});

it('maps each failure of Bedrock to its reason', function (array|Throwable $answer, UnreadableReason $reason): void {
    expect(unreadableReason($answer))->toBe($reason);
})->with([
    'a timeout or connection error' => [
        bedrockError('', ['connection_error' => true]),
        UnreadableReason::Timeout,
    ],
    'the model timing out' => [bedrockError('ModelTimeoutException'), UnreadableReason::Timeout],
    'throttling' => [bedrockError('ThrottlingException'), UnreadableReason::Throttled],
    'a quota exceeded' => [bedrockError('ServiceQuotaExceededException'), UnreadableReason::Throttled],
    'no access to the model' => [bedrockError('AccessDeniedException'), UnreadableReason::NotConfigured],
    'an unknown model' => [bedrockError('ResourceNotFoundException'), UnreadableReason::NotConfigured],
    'no credentials' => [new CredentialsException('No credentials.'), UnreadableReason::NotConfigured],
    'any other service error' => [bedrockError('ValidationException'), UnreadableReason::Refused],
    'content filtered' => [
        converseAnswer([['text' => 'I cannot help with that.']], 'content_filtered'),
        UnreadableReason::Refused,
    ],
    'a plain text answer' => [
        converseAnswer([['text' => 'rice, beans']], 'end_turn'),
        UnreadableReason::Refused,
    ],
    'the token cap reached' => [
        converseAnswer([], 'max_tokens'),
        UnreadableReason::Refused,
    ],
    'no tool call' => [converseAnswer([['text' => 'rice']]), UnreadableReason::InvalidAnswer],
    'no content' => [['stopReason' => 'tool_use'], UnreadableReason::InvalidAnswer],
    'another tool' => [
        toolAnswer(['items' => [['name' => 'rice', 'fragment' => 'rice']]], 'other_tool'),
        UnreadableReason::InvalidAnswer,
    ],
    'an input that is not an object' => [toolAnswer('rice'), UnreadableReason::InvalidAnswer],
    'no items' => [toolAnswer(['products' => []]), UnreadableReason::InvalidAnswer],
    'an empty list' => [toolAnswer(['items' => []]), UnreadableReason::InvalidAnswer],
    'items that are not a list' => [
        toolAnswer(['items' => ['first' => ['name' => 'rice', 'fragment' => 'rice']]]),
        UnreadableReason::InvalidAnswer,
    ],
    'an item that is not an object' => [toolAnswer(['items' => ['rice']]), UnreadableReason::InvalidAnswer],
    'an item without a fragment' => [
        toolAnswer(['items' => [['name' => 'rice']]]),
        UnreadableReason::InvalidAnswer,
    ],
    'an item whose name is not a string' => [
        toolAnswer(['items' => [['name' => 3, 'fragment' => 'rice']]]),
        UnreadableReason::InvalidAnswer,
    ],
    'a blank name' => [
        toolAnswer(['items' => [['name' => '  ', 'fragment' => 'rice']]]),
        UnreadableReason::InvalidAnswer,
    ],
]);
