<?php

namespace Jeffreyvr\WPJobScheduler\Tests\Fixtures\PluginB;

use Jeffreyvr\WPJobScheduler\WPJobScheduler;

function root(): string
{
    return __DIR__;
}

function boot(array $jobs = ['sync'], ?string $group = null): WPJobScheduler
{
    $scheduler = WPJobScheduler::instance()->projectRootPath(root());

    if ($group !== null) {
        $scheduler = $scheduler->group($group);
    }

    return $scheduler->scheduler(function () use ($jobs) {
        if (in_array('sync', $jobs, true)) {
            SyncJob::schedule('hourly');
        }
    })->boot();
}

function boot_dispatch_only(?string $group = null): WPJobScheduler
{
    $scheduler = WPJobScheduler::instance()->projectRootPath(root());

    if ($group !== null) {
        $scheduler = $scheduler->group($group);
    }

    return $scheduler->boot();
}

function dispatch_sync(): void
{
    SyncJob::dispatch();
}
