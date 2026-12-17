<?php

declare(strict_types=1);

return [
    'title' => 'My shopping list',
    'empty' => 'Your list is empty. Search for a product to add it.',
    'search' => 'Search products',
    'no_match' => 'No product matches ":term".',
    'actions' => [
        'search' => 'Search',
        'add' => 'Add',
        'remove' => 'Remove',
        'clear' => 'Clear the list',
    ],
    'status' => [
        'added' => 'The product was added to your list.',
        'removed' => 'The product was taken off your list.',
        'cleared' => 'Your list is empty now.',
    ],
    'reading' => [
        'label' => 'Type your list',
        'hint' => 'One product per line or separated by commas, by its English name. Quantities are not kept.',
        'read' => 'Find the products',
        'title' => 'Confirm the products',
        'intro' => 'Tick the products to add. Nothing is added until you confirm.',
        'not_found' => 'Not found in the catalogue.',
        'offered_elsewhere' => 'Its products are offered under another line of your list.',
        'on_list' => 'on your list already',
        'confirm' => 'Add the chosen products',
        'back' => 'Back to the list',
        'unreadable' => 'Could not read the list. Add the products one by one.',
        'added' => 'Added: :added. On your list already: :present. Not in the catalogue: :unknown.',
    ],
    'errors' => [
        'unknown' => 'That product does not exist.',
        'duplicate' => 'That product is on your list already.',
    ],
];
