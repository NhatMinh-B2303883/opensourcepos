<?php

namespace App\Commands;

use App\Models\CustomerImportJob;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ProcessCustomerImports extends BaseCommand
{
    protected $group = 'Jobs';
    protected $name = 'jobs:customers';
    protected $description = 'Process queued customer CSV imports and prune history.';
    protected $usage = 'jobs:customers [job-id]';

    public function run(array $params): int
    {
        $jobId = $params[0] ?? null;
        if ($jobId !== null && (!ctype_digit($jobId) || (int) $jobId < 1)) {
            CLI::error('Expected a positive job ID.');
            return EXIT_ERROR;
        }

        $queue = model(CustomerImportJob::class);
        $failed = 0;
        $processed = 0;
        $limit = $jobId === null ? 10 : 1;
        for ($i = 0; $i < $limit; $i++) {
            $claim = $queue->claim($jobId === null ? null : (int) $jobId);
            if ($claim === null) {
                break;
            }
            $success = $queue->runClaim($claim['job_id'], $claim['token']);
            CLI::write('Job #' . $claim['job_id'] . ($success ? ' completed' : ' failed'));
            ++$processed;
            $failed += $success ? 0 : 1;
        }

        CLI::write('Processed ' . $processed . ', failed ' . $failed . ', pruned ' . $queue->prune());
        return $failed === 0 ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
