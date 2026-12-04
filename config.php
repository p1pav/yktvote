<?php
// Конфигурация портала «Голос горожанина»
$siteConfig = [
    'mod_access_key' => 'ykt_mod_2026',
    'mod_max_attempts' => 5,
    'mod_lockout_sec' => 900,
    'moderators' => [
        'testuser1' => [
            'name' => 'Администратор ОА г. Якутска',
            'pass_hash' => '$2y$12$hWSF7uTJ.is4.hph9KW8KuAWJdRg7LgWLmMr9hnT2vp4z.6y/79TS',
        ],
    ],
    'ai' => [
        'enabled' => true,
        'base_url' => 'https://codex-relay.codes/v1',
        'api_key' => 'sk-962EAvm09USXb0mJEbtrXyH3EiJMh5mkLHYYcCaIotU7esvp',
        'wire_api' => 'responses',
        'model' => 'gpt-6.1-terra',
        'reasoning_effort' => 'high',
        'timeout_sec' => 45,
        'max_tokens' => 2400,
    ],
];
