<?php

return [
    'title' => 'Customer import jobs',
    'background' => 'Run this import in the background',
    'enqueued' => 'Customer import job #{0} was queued. Track it in Customer import jobs.',
    'enqueue_failed' => 'The customer import job could not be queued.',
    'too_large' => 'Use a CSV file no larger than 2 MiB with at most 5,000 records.',
    'mailchimp_required' => 'Run this import in the foreground when a mailing list is configured.',
    'permission_changed' => 'The submitting employee no longer has permission to import customers.',
    'failed_detail' => 'The import failed. Check the CSV and upload it again.',
    'status' => 'Status',
    'rows' => 'CSV records',
    'attempts' => 'Attempts',
    'created' => 'Queued (UTC)',
    'action' => 'Action',
    'pause' => 'Pause',
    'resume' => 'Resume',
    'changed' => 'Job status updated.',
    'not_changed' => 'The job could not be changed in its current state.',
    'empty' => 'No visible jobs.',
    'status_pending' => 'Pending',
    'status_processing' => 'Processing',
    'status_paused' => 'Paused',
    'status_failed' => 'Failed',
    'status_completed' => 'Completed'
];
