<?php

declare(strict_types=1);

$first = ['Ada', 'Alan', 'Grace', 'Linus', 'Margaret', 'Dennis', 'Barbara', 'Ken', 'Frances', 'Tim'];
$last = [
    'Lovelace', 'Turing', 'Hopper', 'Torvalds', 'Hamilton', 'Ritchie', 'Liskov', 'Thompson', 'Allen', 'Berners-Lee',
];
// Weighted, so the charts have something to show: Paris 4 in 13, London 3, Berlin 3,
// Montreal 2, Dakar 1.
$cities = ['Paris', 'London', 'Paris', 'Berlin', 'Montreal', 'Paris', 'London', 'Dakar', 'Berlin', 'Paris',
    'London', 'Montreal', 'Berlin'];

$people = [];
for ($i = 1; $i <= 250; $i++) {
    $name = $first[$i % 10] . ' ' . $last[intdiv($i, 10) % 10];
    $people[] = [
        'id' => $i,
        'name' => $name,
        'email' => strtolower(str_replace(' ', '.', $name)) . $i . '@example.com',
        'city' => $cities[$i % count($cities)],
    ];
}

return $people;
