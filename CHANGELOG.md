# Changelog

All notable changes to `wp-job-scheduler` will be documented in this file

## Unreleased

- Store jobs per `projectRootPath()`. `boot()` unschedules a job only when that root saved it and the current callback leaves it out.
- An empty `scheduler()` callback does not clear another plugin's jobs. `dispatch()` uses the Action Scheduler group of the plugin that owns the job.
- On boot, convert a flat schedule option into separate lists. A plugin keeps a saved job only when its class file is inside that plugin's project root.

## 0.1.3 - 01-03-2024

- fix error when job doesn't have a constructor

## 0.1.2 - 01-03-2024

- fix passing reflection constructor args instead of array

## 0.1.1 - 01-03-2024

- added `projectRootPath` to make sure action scheduler is loaded from the project

## 0.1.0 - 29-02-2024

- initial release
