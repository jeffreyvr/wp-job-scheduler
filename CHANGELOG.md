# Changelog

All notable changes to `wp-job-scheduler` will be documented in this file

## Unreleased

- Multiple plugins on one site can use the scheduler without canceling each other's recurring actions. Schedules are reconciled per project root, an empty scheduler callback no longer clears saved jobs, and `dispatch()` keeps the Action Scheduler group of the plugin that owns the job.
- Existing flat schedule options are migrated the first time a plugin boots. Each plugin claims only the jobs whose classes live in its project root.

## 0.1.3 - 01-03-2024

- fix error when job doesn't have a constructor

## 0.1.2 - 01-03-2024

- fix passing reflection constructor args instead of array

## 0.1.1 - 01-03-2024

- added `projectRootPath` to make sure action scheduler is loaded from the project

## 0.1.0 - 29-02-2024

- initial release
