<?php

namespace Jeffreyvr\WPJobScheduler\Tests;

use Jeffreyvr\WPJobScheduler\Tests\Fixtures\PluginA;
use Jeffreyvr\WPJobScheduler\Tests\Fixtures\PluginB;
use Jeffreyvr\WPJobScheduler\WPJobScheduler;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

class CoexistenceTest extends TestCase
{
    protected function setUp(): void
    {
        $this->resetRuntime();
    }

    public function test_empty_scheduler_does_not_cancel_jobs_scheduled_earlier_in_the_request(): void
    {
        PluginA\boot();
        PluginB\boot([]);

        $this->assertSame([], $this->unscheduledClasses());
        $this->assertSame(
            [PluginA\CleanupJob::class, PluginA\ReportJob::class],
            $this->storedJobClasses()
        );
        $this->assertSame(
            [PluginA\CleanupJob::class, PluginA\ReportJob::class],
            $this->pendingClasses()
        );
    }

    public function test_empty_scheduler_does_not_claim_another_plugins_legacy_jobs(): void
    {
        PluginA\boot();
        $this->flattenScheduleToLegacy();
        $this->resetLibrary();
        $GLOBALS['wpjs_unscheduled'] = [];

        PluginB\boot([]);

        $this->assertSame([], $this->unscheduledClasses());
        $this->assertTrue($this->optionContains(PluginA\ReportJob::class));
        $this->assertTrue($this->optionContains(PluginA\CleanupJob::class));

        PluginA\boot();

        $this->assertSame([], $this->unscheduledClasses());
        $this->assertSame(
            [PluginA\CleanupJob::class, PluginA\ReportJob::class],
            $this->storedJobClasses()
        );
        $this->assertSame(
            [PluginA\CleanupJob::class, PluginA\ReportJob::class],
            $this->pendingClasses()
        );
    }

    public function test_empty_scheduler_drops_only_its_own_legacy_jobs(): void
    {
        PluginA\boot();
        PluginB\boot();
        $this->flattenScheduleToLegacy();
        $this->resetLibrary();
        $GLOBALS['wpjs_unscheduled'] = [];

        PluginB\boot([]);

        $this->assertSame([PluginB\SyncJob::class], $this->unscheduledClasses());
        $this->assertTrue($this->optionContains(PluginA\ReportJob::class));
        $this->assertTrue($this->optionContains(PluginA\CleanupJob::class));
        $this->assertSame(
            [PluginA\CleanupJob::class, PluginA\ReportJob::class],
            $this->pendingClasses()
        );

        PluginA\boot();

        $this->assertSame([PluginB\SyncJob::class], $this->unscheduledClasses());
        $this->assertSame(
            [PluginA\CleanupJob::class, PluginA\ReportJob::class],
            $this->storedJobClasses()
        );
    }

    public function test_single_plugin_unschedules_a_job_removed_from_its_scheduler(): void
    {
        PluginA\boot();
        $this->resetLibrary();
        $GLOBALS['wpjs_unscheduled'] = [];

        PluginA\boot(['report']);

        $this->assertSame([PluginA\CleanupJob::class], $this->unscheduledClasses());
        $this->assertSame([PluginA\ReportJob::class], $this->pendingClasses());
        $this->assertSame([PluginA\ReportJob::class], $this->storedJobClasses());
    }

    public function test_two_plugins_keep_their_own_recurring_jobs(): void
    {
        PluginB\boot();
        PluginA\boot();

        $this->assertSame([], $this->unscheduledClasses());
        $this->assertSame(
            [PluginA\CleanupJob::class, PluginA\ReportJob::class, PluginB\SyncJob::class],
            $this->storedJobClasses()
        );
        $this->assertCount(3, $GLOBALS['wpjs_recurring']);
    }

    public function test_removing_a_job_unschedules_only_that_job(): void
    {
        PluginA\boot();
        PluginB\boot();
        $this->resetLibrary();
        $GLOBALS['wpjs_unscheduled'] = [];

        PluginA\boot(['report']);
        PluginB\boot();

        $this->assertSame([PluginA\CleanupJob::class], $this->unscheduledClasses());
        $this->assertSame(
            [PluginA\ReportJob::class, PluginB\SyncJob::class],
            $this->pendingClasses()
        );
        $this->assertSame('wp_job_scheduler', $GLOBALS['wpjs_unscheduled'][0]['group']);
    }

    public function test_repeated_boots_do_not_cancel_or_duplicate_jobs(): void
    {
        PluginA\boot();
        PluginB\boot([]);

        PluginA\boot();
        PluginB\boot([]);

        PluginA\boot();
        PluginB\boot([]);

        $this->assertSame([], $this->unscheduledClasses());
        $this->assertCount(2, $GLOBALS['wpjs_recurring']);
        $this->assertCount(2, $GLOBALS['wpjs_pending']);
    }

    public function test_dispatch_uses_the_group_owned_by_the_job_plugin(): void
    {
        $first = PluginA\boot(['report'], 'alpha');
        $second = PluginB\boot(['sync'], 'beta');

        $this->assertSame([], $this->unscheduledClasses());
        $this->assertSame([PluginA\ReportJob::class], $this->storedJobClasses('alpha'));
        $this->assertSame([PluginB\SyncJob::class], $this->storedJobClasses('beta'));
        $this->assertSame('alpha', $first->group);
        $this->assertSame(PluginA\root(), $first->projectRootPath);
        $this->assertSame('beta', $second->group);
        $this->assertSame(PluginB\root(), $second->projectRootPath);

        PluginA\dispatch_report();
        PluginB\SyncJob::dispatch();

        $this->assertSame('alpha', $GLOBALS['wpjs_single'][0]['group']);
        $this->assertSame(PluginA\ReportJob::class, $GLOBALS['wpjs_single'][0]['args']['dispatch']['job']);
        $this->assertSame('beta', $GLOBALS['wpjs_single'][1]['group']);
        $this->assertSame(PluginB\SyncJob::class, $GLOBALS['wpjs_single'][1]['args']['dispatch']['job']);
        $this->assertSame('alpha', $first->group);
        $this->assertSame('beta', $second->group);
    }

    public function test_dispatch_only_plugin_can_boot_without_a_scheduler_callback(): void
    {
        PluginA\boot();
        PluginB\boot_dispatch_only();
        PluginB\dispatch_sync();

        $this->assertSame([], $this->unscheduledClasses());
        $this->assertSame(
            [PluginA\CleanupJob::class, PluginA\ReportJob::class],
            $this->storedJobClasses()
        );
        $this->assertCount(1, $GLOBALS['wpjs_single']);
        $this->assertSame('wp_job_scheduler', $GLOBALS['wpjs_single'][0]['group']);
        $this->assertSame(PluginB\SyncJob::class, $GLOBALS['wpjs_single'][0]['args']['dispatch']['job']);
    }

    public function test_handler_is_registered_once_per_request(): void
    {
        PluginA\boot();
        PluginB\boot([]);
        PluginA\boot();

        $this->assertCount(1, $GLOBALS['wpjs_hooks']['wp_job_scheduler_handler']);
    }

    public function test_group_can_be_set_before_the_project_root(): void
    {
        $scheduler = PluginA\boot_group_first();
        PluginB\boot([], 'beta');

        $this->assertSame('alpha', $scheduler->group);
        $this->assertSame(PluginA\root(), $scheduler->projectRootPath);
        $this->assertSame([PluginA\ReportJob::class], $this->storedJobClasses('alpha'));
        $this->assertSame([], $this->unscheduledClasses());
        $this->assertSame('beta', PluginB\boot([], 'beta')->group);
    }

    public function test_same_plugin_instance_is_reused_for_its_own_root(): void
    {
        $first = PluginA\boot();
        PluginB\boot();
        $again = PluginA\boot(['report']);

        $this->assertSame($first, $again);
        $this->assertSame(PluginA\root(), $again->projectRootPath);
        $this->assertNotSame(PluginB\root(), $again->projectRootPath);
    }

    private function resetRuntime(): void
    {
        wpjs_reset_wordpress_state();
        $this->resetLibrary();
    }

    private function resetLibrary(): void
    {
        foreach ([
            'consumers' => [],
            'configuring' => null,
            'handlerRegistered' => false,
        ] as $name => $value) {
            $property = new ReflectionProperty(WPJobScheduler::class, $name);
            $property->setValue(null, $value);
        }
    }

    private function flattenScheduleToLegacy(string $group = 'wp_job_scheduler'): void
    {
        $stored = get_option($group, []);
        $jobs = [];

        foreach ($stored['consumers'] ?? [] as $consumerJobs) {
            if (! is_array($consumerJobs)) {
                continue;
            }

            foreach ($consumerJobs as $key => $job) {
                $jobs[$key] = $job;
            }
        }

        $GLOBALS['wpjs_options'][$group] = $jobs;
    }

    private function storedJobClasses(string $group = 'wp_job_scheduler'): array
    {
        $stored = get_option($group, []);
        $classes = [];

        foreach ($stored['consumers'] ?? [] as $jobs) {
            if (! is_array($jobs)) {
                continue;
            }

            foreach ($jobs as $job) {
                $class = $job['dispatch']['job'] ?? null;

                if (is_string($class)) {
                    $classes[] = $class;
                }
            }
        }

        sort($classes);

        return $classes;
    }

    private function pendingClasses(): array
    {
        $classes = array_map(function ($action) {
            return $action['args']['dispatch']['job'] ?? null;
        }, $GLOBALS['wpjs_pending']);

        sort($classes);

        return $classes;
    }

    private function unscheduledClasses(): array
    {
        return array_map(function ($call) {
            return $call['args']['dispatch']['job'] ?? null;
        }, $GLOBALS['wpjs_unscheduled']);
    }

    private function optionContains(string $class, string $group = 'wp_job_scheduler'): bool
    {
        return $this->valueContainsClass(get_option($group, []), $class);
    }

    private function valueContainsClass($value, string $class): bool
    {
        if ($value === $class) {
            return true;
        }

        if (! is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if ($this->valueContainsClass($item, $class)) {
                return true;
            }
        }

        return false;
    }
}
