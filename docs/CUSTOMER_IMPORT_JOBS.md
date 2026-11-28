# Customer CSV import jobs

Run the application migrations before enabling background imports. The job table uses InnoDB and the worker uses `FOR UPDATE SKIP LOCKED`. Verify that the database server supports both before scheduling the worker.

Open Customers, choose CSV Import and select Run this import in the background. The request validates the CSV format and returns a job ID with HTTP 202. Open Customer import jobs to see the status, record count and number of attempts. Employees see their own jobs. Administrators can review every job. Foreground imports remain available, including when Mailchimp is configured.

Run `php spark jobs:customers` in the application root. This processes up to ten jobs and can run from cron or Task Scheduler. Provide a positive job ID to process only that job. A claim moves a pending job to processing. Pause only applies before a successful claim. Resume returns a paused job to the pending set.

The worker commits imported rows and the completed status in one transaction. If a worker exits before completion, its uncommitted changes roll back and another worker can claim the job after the ten-minute lease. The original token can no longer run the job after a new claim. The worker removes CSV payloads when jobs finish and prunes terminal job metadata after 30 days. Fix a failed CSV and upload it again to retry.
