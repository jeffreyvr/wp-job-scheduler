<?php

namespace Jeffreyvr\WPJobScheduler\Tests\Fixtures\PluginA;

use Jeffreyvr\WPJobScheduler\WPJobScheduler;

function root(): string
{
    return __DIR__;
}

function boot(array $jobs = ['report', 'cleanup'], ?string $group = null): WPJobScheduler
{
    $scheduler = WPJobScheduler::instance()->projectRootPath(root());

    if ($group !== null) {
        $scheduler = $scheduler->group($group);
    }

    return $scheduler->scheduler(function () use ($jobs) {
        if (in_array('report', $jobs, true)) {
            ReportJob::schedule('daily');
        }

        if (in_array('cleanup', $jobs, true)) {
            CleanupJob::schedule('hourly');
        }
    })->boot();
}

function boot_group_first(): WPJobScheduler
{
    return WPJobScheduler::instance()
        ->group('alpha')
        ->projectRootPath(root())
        ->scheduler(function () {
            ReportJob::schedule('daily');
        })
        ->boot();
}

function dispatch_report(): void
{
    ReportJob::dispatch();
}
