<?php

namespace Jeffreyvr\WPJobScheduler\Tests\Fixtures\PluginA;

use Jeffreyvr\WPJobScheduler\Interfaces\Jobable;
use Jeffreyvr\WPJobScheduler\Traits\Dispatchable;
use Jeffreyvr\WPJobScheduler\Traits\IsJob;
use Jeffreyvr\WPJobScheduler\Traits\Schedulable;

class ReportJob implements Jobable
{
    use Dispatchable, IsJob, Schedulable;

    public function handle()
    {
    }
}

class CleanupJob implements Jobable
{
    use Dispatchable, IsJob, Schedulable;

    public function handle()
    {
    }
}
