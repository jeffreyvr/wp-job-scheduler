<?php

namespace Jeffreyvr\WPJobScheduler;

use ReflectionClass;

class WPJobScheduler
{
    /** @var array<string, self> */
    private static array $consumers = [];

    private static ?self $configuring = null;

    private static bool $handlerRegistered = false;

    public ?Schedule $schedule = null;

    public ?string $projectRootPath = null;

    public string $group = 'wp_job_scheduler';

    private bool $groupWasSet = false;

    public static function instance(): self
    {
        $matched = self::consumerFor(self::callerFile());

        if ($matched instanceof self) {
            return $matched;
        }

        return new self();
    }

    public static function forClass(string $class): self
    {
        if (self::$configuring instanceof self) {
            return self::$configuring;
        }

        $matched = self::consumerFor(self::fileForClass($class)) ?? self::consumerFor(self::callerFile());

        if ($matched instanceof self) {
            return $matched;
        }

        $consumers = array_values(self::$consumers);

        if (count($consumers) === 1) {
            return $consumers[0];
        }

        return new self();
    }

    public function group($name): self
    {
        $this->group = (string) $name;
        $this->groupWasSet = true;

        return $this;
    }

    public function projectRootPath($path): self
    {
        $path = Path::normalize((string) $path);

        if (is_string($this->projectRootPath) && Path::normalize($this->projectRootPath) !== $path) {
            return (new self())->projectRootPath($path);
        }

        if (isset(self::$consumers[$path]) && self::$consumers[$path] !== $this) {
            $existing = self::$consumers[$path];

            if ($this->groupWasSet) {
                $existing->group = $this->group;
                $existing->groupWasSet = true;
            }

            return $existing;
        }

        $this->projectRootPath = $path;
        self::$consumers[$path] = $this;

        return $this;
    }

    public function loadActionScheduler(): void
    {
        if (function_exists('as_unschedule_action')) {
            return;
        }

        require_once $this->projectRootPath.'/vendor/woocommerce/action-scheduler/action-scheduler.php';
    }

    public function scheduler($callback): self
    {
        $this->loadActionScheduler();

        $this->schedule = new Schedule();
        $this->bindSchedule($this->schedule);

        $previous = self::$configuring;
        self::$configuring = $this;

        try {
            $callback($this->schedule);
        } finally {
            self::$configuring = $previous;
        }

        return $this;
    }

    public function boot(): self
    {
        $this->loadActionScheduler();

        if ($this->schedule instanceof Schedule) {
            $this->bindSchedule($this->schedule);
            $this->schedule->finish();
        }

        $this->registerHandler();

        return $this;
    }

    private function consumerKey(): string
    {
        if (! is_string($this->projectRootPath) || $this->projectRootPath === '') {
            return 'default';
        }

        return md5(Path::normalize($this->projectRootPath));
    }

    private function bindSchedule(Schedule $schedule): void
    {
        $schedule->name($this->group);
        $schedule->forConsumer($this->consumerKey(), $this->projectRootPath);
    }

    private function registerHandler(): void
    {
        if (self::$handlerRegistered) {
            return;
        }

        $callback = [Handler::class, 'handle'];

        if (function_exists('has_action') && has_action('wp_job_scheduler_handler', $callback)) {
            self::$handlerRegistered = true;

            return;
        }

        add_action('wp_job_scheduler_handler', $callback, 10, 1);
        self::$handlerRegistered = true;
    }

    private static function consumerFor(?string $file): ?self
    {
        if (! is_string($file) || $file === '') {
            return null;
        }

        $match = null;
        $length = -1;

        foreach (self::$consumers as $consumer) {
            $root = $consumer->projectRootPath;

            if (! is_string($root) || $root === '' || ! Path::isInside($file, $root)) {
                continue;
            }

            $rootLength = strlen(Path::normalize($root));

            if ($rootLength > $length) {
                $match = $consumer;
                $length = $rootLength;
            }
        }

        return $match;
    }

    private static function fileForClass(string $class): ?string
    {
        if (! class_exists($class)) {
            return null;
        }

        $file = (new ReflectionClass($class))->getFileName();

        return is_string($file) ? $file : null;
    }

    private static function callerFile(): ?string
    {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
            $file = $frame['file'] ?? null;

            if (! is_string($file) || Path::isInside($file, __DIR__)) {
                continue;
            }

            return $file;
        }

        return null;
    }
}
