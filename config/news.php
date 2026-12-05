<?php

return [
    'refresh_on_visit' => env('NEWS_REFRESH_ON_VISIT', true),
    'refresh_minutes' => 5,
    // Fixed publisher feeds; visitors cannot make the server fetch arbitrary URLs.
    'sources' => [
        'antara' => ['name' => 'ANTARA News', 'url' => 'https://www.antaranews.com', 'feed' => 'https://www.antaranews.com/rss/ekonomi-bisnis.xml', 'hosts' => ['www.antaranews.com', 'antaranews.com'], 'image_hosts' => ['img.antaranews.com', 'cdn.antaranews.com'], 'focused' => false],
        'antara-bali' => ['name' => 'ANTARA Bali', 'url' => 'https://bali.antaranews.com', 'feed' => 'https://bali.antaranews.com/rss/ekonomi.xml', 'hosts' => ['bali.antaranews.com'], 'image_hosts' => ['img.antaranews.com', 'cdn.antaranews.com', 'bali.antaranews.com'], 'focused' => false],
        'ditjenbun' => ['name' => 'Ditjen Perkebunan Kementan', 'url' => 'https://ditjenbun.pertanian.go.id', 'feed' => 'https://ditjenbun.pertanian.go.id/feed/', 'hosts' => ['ditjenbun.pertanian.go.id'], 'image_hosts' => ['ditjenbun.pertanian.go.id'], 'focused' => true],
        'detik' => ['name' => 'detikFinance', 'url' => 'https://finance.detik.com', 'feed' => 'https://finance.detik.com/rss', 'hosts' => ['finance.detik.com'], 'image_hosts' => ['akcdn.detik.net.id', 'awsimages.detik.net.id', 'akcdn.detik.com'], 'focused' => false],
    ],
];
