<?php

namespace Jeffreyvr\WPJobScheduler;

use ReflectionClass;

class Schedule
{
    public array $previous = [];

    public array $current = [];

    public ?string $name = null;

    public ?string $consumerKey = null;

    public ?string $root = null;

    /** @var array<string, bool> */
    private array $retainedByOthers = [];

    public function name($name)
    {
        $this->name = sanitize_key($name);

        return $this;
    }

    public function getName()
    {
        return sanitize_key((string) $this->name);
    }

    public function forConsumer(string $key, ?string $root): self
    {
        $this->consumerKey = $key;
        $this->root = is_string($root) && $root !== '' ? Path::normalize($root) : null;

        return $this;
    }

    public function add($job)
    {
        $this->current[md5(serialize($job))] = $job;
    }

    public function current()
    {
        ksort($this->current);

        return $this->current;
    }

    public function previous()
    {
        ksort($this->previous);

        return $this->previous;
    }

    public function removeJobsThatNoLongerExist()
    {
        foreach ($this->previous() as $key => $job) {
            if (array_key_exists($key, $this->current()) || isset($this->retainedByOthers[$key])) {
                continue;
            }

            as_unschedule_action('wp_job_scheduler_handler', $job, $this->getName());
        }
    }

    public function finish()
    {
        $stored = $this->normalize(get_option($this->getName(), []));
        $before = $stored;
        $key = $this->consumerKey ?? 'default';

        $this->retainedByOthers = $this->jobsRetainedByOthers($stored, $key);
        $this->previous = $this->previousJobs($stored, $key);
        $this->removeJobsThatNoLongerExist();

        $current = $this->current();

        if ($current === [] && ! array_key_exists($key, $before['consumers']) && $stored['legacy'] === $before['legacy']) {
            return $this;
        }

        $stored['consumers'][$key] = $current;

        if ($stored !== $before) {
            update_option($this->getName(), $stored);
        }

        return $this;
    }

    private function previousJobs(array &$stored, string $key): array
    {
        $saved = $stored['consumers'][$key] ?? [];
        $saved = is_array($saved) ? $saved : [];
        $claimed = [];

        foreach ($stored['legacy'] as $jobKey => $job) {
            if (! is_string($jobKey) || ! is_array($job) || ! $this->ownsJob($job)) {
                continue;
            }

            $claimed[$jobKey] = $job;
            unset($stored['legacy'][$jobKey]);
        }

        $previous = $saved + $claimed;
        ksort($previous);

        return $previous;
    }

    private function jobsRetainedByOthers(array $stored, string $key): array
    {
        $retained = [];

        foreach ($stored['consumers'] as $consumerKey => $jobs) {
            if ($consumerKey === $key || ! is_array($jobs)) {
                continue;
            }

            foreach (array_keys($jobs) as $jobKey) {
                $retained[$jobKey] = true;
            }
        }

        return $retained;
    }

    private function ownsJob(array $job): bool
    {
        $class = $job['dispatch']['job'] ?? null;

        if (! is_string($class) || $this->root === null || ! class_exists($class)) {
            return false;
        }

        $file = (new ReflectionClass($class))->getFileName();

        return is_string($file) && Path::isInside($file, $this->root);
    }

    private function normalize($stored): array
    {
        if (! is_array($stored)) {
            $stored = [];
        }

        if (($stored['version'] ?? null) === 2 && is_array($stored['consumers'] ?? null)) {
            return [
                'version' => 2,
                'consumers' => $stored['consumers'],
                'legacy' => is_array($stored['legacy'] ?? null) ? $stored['legacy'] : [],
            ];
        }

        return [
            'version' => 2,
            'consumers' => [],
            'legacy' => $this->legacyJobs($stored),
        ];
    }

    private function legacyJobs(array $stored): array
    {
        $jobs = [];

        foreach ($stored as $key => $job) {
            if (! is_string($key) || ! is_array($job) || ! is_array($job['dispatch'] ?? null)) {
                continue;
            }

            $jobs[$key] = $job;
        }

        return $jobs;
    }
}
