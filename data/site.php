<?php
declare(strict_types=1);

/* Content only. Templates loop over this so copy edits never touch markup. */

return [
    'gallery' => [
        ['src' => 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=900&q=80', 'alt' => 'Cottage porch looking out over the countryside', 'caption' => 'Porch & countryside', 'tall' => false],
        ['src' => 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=900&q=80', 'alt' => 'Vintage-decorated cottage interior', 'caption' => 'Vintage interiors', 'tall' => true],
        ['src' => 'https://images.unsplash.com/photo-1473081556163-2a17de81fc97?auto=format&fit=crop&w=900&q=80', 'alt' => 'Honeybees at work in the apiary', 'caption' => 'Working apiary', 'tall' => false],
        ['src' => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=900&q=80', 'alt' => 'Quiet pasture and farm ground', 'caption' => 'Quiet farm ground', 'tall' => false],
    ],

    'amenities' => [
        ['Kitchenette', 'Fridge, microwave, toaster'],
        ['Coffee', 'Maker in every unit'],
        ['Television', 'In every cottage'],
        ['Wi-Fi', 'Across all units'],
        ['Linens', 'Fresh, on request'],
        ['Parking', 'Directly in front'],
    ],

    'rules' => [
        ['Smoking', 'Porches only, no butts'],
        ['Trailers', 'Cargo & vendor trailers ok'],
        ['Trash', 'Bags on the porch, or cans by the gate'],
        ['Linens', 'Soiled set in the porch basket'],
        ['Deposit', '$50 on pre-approval, refundable'],
        ['Quiet', 'Farm hours, please'],
    ],

    'guide' => [
        'pours' => [
            'kicker'  => '01 — Pours',
            'heading' => 'Wineries, whiskey & taprooms',
            'items'   => [
                ['Blue Mule Winery', 'Fayetteville · FM 1291', 'Country winery with tastings, outdoor farm seating, and resident animals that will absolutely come say hello.'],
                ['Busted Oak Cellars', 'Round Top', 'Boutique vineyard pouring Texas wines on a patio with a view and live music on weekends.'],
                ['Kooper Family Whiskey Co.', 'Ledbetter / Round Top', 'Handcrafted Texas whiskey, bourbon flights, and proper cocktails in a low-ceilinged room.'],
                ['Round Top Brewing', 'Round Top', 'Taproom microbrews, artisan bratwurst, and a rotating seasonal board.'],
                ['Prost on Block 29', 'Round Top', 'Historic stone cottage turned wine bar — curated international bottles and cheese boards.'],
            ],
        ],
        'finds' => [
            'kicker'  => '02 — Finds',
            'heading' => 'Shows, sights & supper',
            'items'   => [
                ['Round Top Antiques Fair', 'Highway 237', 'Miles of dealers along the corridor, twice a year, drawing shoppers from across the globe. Bring a truck and a plan.'],
                ['Historic Fayetteville Square', 'Fayetteville', 'Walkable 19th-century courthouse square with old architecture, galleries, and coffee.'],
                ['Royers Round Top Café', 'Round Top', 'Gourmet comfort food, grilled steaks, and scratch-made pies worth the wait for a table.'],
                ['Festival Hill', 'Round Top', 'Two hundred acres of music institute and botanical gardens with an international reputation.'],
                ['Lake Fayette / Oak Thicket Park', 'Minutes away', 'Trophy bass, boat ramps, and shoreline walks when you need water instead of gravel.'],
            ],
        ],
    ],
];