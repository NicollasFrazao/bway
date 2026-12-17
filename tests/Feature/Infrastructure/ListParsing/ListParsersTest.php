<?php

declare(strict_types=1);

use App\Application\ShoppingList\ItemPhrase;
use App\Application\ShoppingList\ListTextUnreadable;
use App\Application\ShoppingList\UnreadableReason;
use App\Infrastructure\ListParsing\NoListParser;
use App\Infrastructure\ListParsing\SplittingListParser;

it('splits a typed list on lines, commas and semicolons, dropping bullets and quantities', function (): void {
    $phrases = new SplittingListParser()->parse("- 2 kg of Rice\n* beans, 3x Bananas;\r\n\n  xylitol  \n12\n");

    expect(array_map(static fn (ItemPhrase $phrase): array => [$phrase->name, $phrase->fragment], $phrases))->toBe([
        ['rice', '- 2 kg of Rice'],
        ['beans', '* beans'],
        ['bananas', '3x Bananas'],
        ['xylitol', 'xylitol'],
    ]);
});

it('reads nothing from a text that names nothing', function (): void {
    expect(new SplittingListParser()->parse(" ,\n; - "))->toBe([]);
});

it('refuses every text when no parser is configured', function (): void {
    try {
        new NoListParser()->parse('rice');
    } catch (ListTextUnreadable $error) {
        expect($error->reason)->toBe(UnreadableReason::NotConfigured);

        return;
    }

    throw new LogicException('The parser read a text.');
});

it('refuses a text that is not valid UTF-8 as an invalid answer', function (): void {
    expect(static fn (): array => new SplittingListParser()->parse("rice\xff"))
        ->toThrow(ListTextUnreadable::class, 'invalid_answer');
});
