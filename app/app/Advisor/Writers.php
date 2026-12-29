<?php

namespace App\Advisor;

use App\Enums\AdvisorProvider;

final readonly class Writers
{
    public function __construct(private ClientFactory $clients) {}

    public function for(Connection $connection): Writer
    {
        return $connection->provider === AdvisorProvider::Claude
            ? new ClaudeWriter($this->clients, $connection)
            : new OpenAiWriter($connection);
    }
}
