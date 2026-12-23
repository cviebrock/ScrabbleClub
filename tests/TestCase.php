<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\PendingCommand;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Start an Artisan command expectation. Laravel types `artisan()` as `PendingCommand|int`, but without
     * mocked output it only ever returns the pending command.
     *
     * @param  array<string, mixed>  $parameters
     */
    protected function artisanCommand(string $command, array $parameters = []): PendingCommand
    {
        $pending = $this->artisan($command, $parameters);

        if (! $pending instanceof PendingCommand) {
            throw new RuntimeException("The {$command} command ran immediately instead of returning a pending command.");
        }

        return $pending;
    }
}
