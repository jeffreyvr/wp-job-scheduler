<?php

namespace Jeffreyvr\WPJobScheduler\Tests\Fixtures\PluginB;

use Jeffreyvr\WPJobScheduler\Interfaces\Jobable;
use Jeffreyvr\WPJobScheduler\Traits\Dispatchable;
use Jeffreyvr\WPJobScheduler\Traits\IsJob;
use Jeffreyvr\WPJobScheduler\Traits\Schedulable;

class SyncJob implements Jobable
{
    use Dispatchable, IsJob, Schedulable;

    public function handle()
    {
    }
}
