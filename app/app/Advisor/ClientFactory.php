<?php

namespace App\Advisor;

use Anthropic\Client;

class ClientFactory
{
    public function make(#[\SensitiveParameter] string $key): Client
    {
        return new Client(apiKey: $key, requestOptions: ['timeout' => 40.0, 'streamIdleTimeout' => 40.0, 'maxRetries' => 1]);
    }
}
