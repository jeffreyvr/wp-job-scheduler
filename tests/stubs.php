<?php

function wpjs_reset_wordpress_state(): void
{
    $GLOBALS['wpjs_options'] = [];
    $GLOBALS['wpjs_hooks'] = [];
    $GLOBALS['wpjs_pending'] = [];
    $GLOBALS['wpjs_recurring'] = [];
    $GLOBALS['wpjs_single'] = [];
    $GLOBALS['wpjs_unscheduled'] = [];
    $GLOBALS['wpjs_next_id'] = 0;
}

function get_option($option, $default = false)
{
    return $GLOBALS['wpjs_options'][$option] ?? $default;
}

function update_option($option, $value, $autoload = null)
{
    $GLOBALS['wpjs_options'][$option] = $value;

    return true;
}

function sanitize_key($key)
{
    $key = strtolower((string) $key);

    return preg_replace('/[^a-z0-9_\-]/', '', $key);
}

function add_action($hook, $callback, $priority = 10, $accepted_args = 1)
{
    $GLOBALS['wpjs_hooks'][$hook][] = $callback;
}

function has_action($hook, $callback = false)
{
    $registered = $GLOBALS['wpjs_hooks'][$hook] ?? [];

    if ($registered === []) {
        return false;
    }

    if ($callback === false) {
        return 10;
    }

    foreach ($registered as $candidate) {
        if ($candidate === $callback) {
            return 10;
        }
    }

    return false;
}

function wp_get_schedules()
{
    return [
        'hourly' => ['interval' => 3600, 'display' => 'Once Hourly'],
        'daily' => ['interval' => 86400, 'display' => 'Once Daily'],
    ];
}

function as_next_scheduled_action($hook, $args = null, $group = '')
{
    foreach ($GLOBALS['wpjs_pending'] as $action) {
        if ($action['hook'] !== $hook || $action['group'] !== $group) {
            continue;
        }

        if ($args === null || $action['args'] == $args) {
            return $action['id'];
        }
    }

    return false;
}

function as_schedule_recurring_action($timestamp, $interval_in_seconds, $hook, $args = [], $group = '')
{
    $action = [
        'id' => ++$GLOBALS['wpjs_next_id'],
        'hook' => $hook,
        'args' => $args,
        'group' => $group,
        'interval' => $interval_in_seconds,
    ];

    $GLOBALS['wpjs_pending'][] = $action;
    $GLOBALS['wpjs_recurring'][] = $action;

    return $action['id'];
}

function as_schedule_single_action($timestamp, $hook, $args = [], $group = '')
{
    $action = [
        'id' => ++$GLOBALS['wpjs_next_id'],
        'hook' => $hook,
        'args' => $args,
        'group' => $group,
        'timestamp' => $timestamp,
    ];

    $GLOBALS['wpjs_single'][] = $action;

    return $action['id'];
}

function as_unschedule_action($hook, $args = [], $group = '')
{
    $GLOBALS['wpjs_unscheduled'][] = [
        'hook' => $hook,
        'args' => $args,
        'group' => $group,
    ];

    foreach ($GLOBALS['wpjs_pending'] as $index => $action) {
        if ($action['hook'] === $hook && $action['group'] === $group && $action['args'] == $args) {
            unset($GLOBALS['wpjs_pending'][$index]);
            $GLOBALS['wpjs_pending'] = array_values($GLOBALS['wpjs_pending']);

            return 1;
        }
    }

    return 0;
}
