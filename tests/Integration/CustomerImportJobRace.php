<?php

declare(strict_types=1);

use App\Models\CustomerImportJob;

chdir(dirname(__DIR__, 2));
require 'vendor/codeigniter4/framework/system/Test/bootstrap.php';

function requireCondition(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function awaitCondition(callable $check, string $description): mixed
{
    $deadline = hrtime(true) + 10_000_000_000;
    do {
        $value = $check();
        if ($value !== false && $value !== null) {
            return $value;
        }
        usleep(10000);
    } while (hrtime(true) < $deadline);

    throw new RuntimeException('Timed out waiting for ' . $description);
}

function writeSignal(string $path, array $message): void
{
    file_put_contents($path . '.tmp', json_encode($message, JSON_THROW_ON_ERROR));
    rename($path . '.tmp', $path);
}

function readSignal(string $path): array
{
    return awaitCondition(
        static fn () => is_file($path) ? json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR) : null,
        basename($path)
    );
}

$db = db_connect('tests');
requireCondition(str_contains(strtolower((string) $db->getDatabase()), 'test'), 'Expected a dedicated test schema.');
$queue = model(CustomerImportJob::class);
$connectionId = (int) $db->query('SELECT CONNECTION_ID() AS connection_id')->getRow()->connection_id;

if (($argv[1] ?? '') === 'worker') {
    [, , $action, $jobId, $directory] = $argv;
    $db->query('SET SESSION innodb_lock_wait_timeout = 10');
    writeSignal($directory . '/ready', ['pid' => getmypid(), 'connection' => $connectionId]);
    readSignal($directory . '/go');
    $value = match ($action) {
        'claim' => $queue->claim(),
        'manual' => $queue->claim((int) $jobId),
        'pause' => $queue->pause((int) $jobId, 1)
    };
    writeSignal($directory . '/result', ['claimed' => $value !== null && $value !== false]);
    exit(0);
}

service('migrations')->setNamespace('App')->latest('tests');
$engine = $db->query(
    'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
    [$db->prefixTable('customer_import_jobs')]
)->getRow()->ENGINE;
requireCondition(strcasecmp($engine, 'InnoDB') === 0, 'The race test requires InnoDB.');
printf("Database %s, engine %s, parent PID %d, connection %d\n", $db->getVersion(), $engine, getmypid(), $connectionId);

helper('importfile');
$repetitions = max(1, min(30, (int) ($argv[1] ?? 3)));
$held = false;
$activeChildren = [];
$paths = [];
$jobs = [];
$emails = [];

$spawn = static function (string $action, int $jobId) use (&$activeChildren, &$paths, $connectionId): array {
    $directory = sys_get_temp_dir() . '/ospos-job-race-' . bin2hex(random_bytes(8));
    requireCondition(mkdir($directory, 0700), 'Could not create a test barrier directory.');
    $paths[] = $directory;
    $out = $directory . '/stdout';
    $err = $directory . '/stderr';
    $process = proc_open([PHP_BINARY, __FILE__, 'worker', $action, (string) $jobId, $directory], [
        0 => ['pipe', 'r'],
        1 => ['file', $out, 'w'],
        2 => ['file', $err, 'w']
    ], $pipes, ROOTPATH);
    requireCondition(is_resource($process), 'Could not start a test worker.');
    fclose($pipes[0]);
    $activeChildren[$directory] = $process;
    $ready = readSignal($directory . '/ready');
    requireCondition($ready['pid'] !== getmypid() && $ready['connection'] !== $connectionId, 'Worker must use another process and connection.');
    writeSignal($directory . '/go', ['go' => true]);
    return [$directory, $ready];
};

$finish = static function (array $child) use (&$activeChildren): array {
    [$directory] = $child;
    $result = readSignal($directory . '/result');
    awaitCondition(
        static fn () => proc_get_status($activeChildren[$directory])['running'] ? null : true,
        'worker exit'
    );
    proc_close($activeChildren[$directory]);
    unset($activeChildren[$directory]);
    return $result;
};

$createJob = static function () use ($queue, &$jobs, &$emails): array {
    $email = 'race-' . bin2hex(random_bytes(9)) . '@example.invalid';
    $row = array_replace(array_fill_keys(customerImportHeaders(), ''), [
        'First Name' => 'Queue', 'Last Name' => 'Race Fixture', 'Consent' => 'y', 'Email' => $email
    ]);
    $id = $queue->enqueue(1, [$row]);
    $jobs[] = $id;
    $emails[] = $email;
    return [$id, $email];
};

$executeOnce = static function (array $claim, string $email) use ($queue, $db): void {
    $id = $claim['job_id'];
    requireCondition($queue->runClaim($id, $claim['token']), 'A valid claim must execute.');
    requireCondition(!$queue->runClaim($id, $claim['token']), 'An old token must not execute twice.');
    $records = $db->table('people')->where('email', $email)->countAllResults();
    requireCondition($records === 1, "Expected one imported customer for job {$id}.");
    $job = $db->table('customer_import_jobs')->where('job_id', $id)->get()->getRowArray();
    requireCondition($job['status'] === 'completed' && $job['payload'] === null, 'Completed jobs must clear the CSV payload.');
};

try {
    for ($iteration = 1; $iteration <= $repetitions; ++$iteration) {
        foreach (['claim', 'manual'] as $action) {
            [$jobId, $email] = $createJob();
            $db->transBegin();
            $held = true;
            requireCondition($queue->pause($jobId, 1), 'Pause must reserve the pending row.');
            $child = $spawn($action, $jobId);
            requireCondition(!$finish($child)['claimed'], 'A competing claim must skip the locked row.');
            $db->transCommit();
            $held = false;
            requireCondition($queue->claim($jobId) === null, 'A committed paused job must remain unavailable.');
            requireCondition($queue->resume($jobId, 1), 'Resume must return the job to pending.');
            $executeOnce($queue->claim($jobId), $email);
            printf("%d pause before %s, child PID %d, connection %d, one execution\n", $iteration, $action, $child[1]['pid'], $child[1]['connection']);

            [$jobId, $email] = $createJob();
            $db->transBegin();
            $held = true;
            $claim = $action === 'manual' ? $queue->claim($jobId) : $queue->claim();
            requireCondition($claim !== null && $claim['job_id'] === $jobId, 'The first worker must reserve the job.');
            $child = $spawn('pause', $jobId);
            awaitCondition(static function () use ($db, $child): bool {
                foreach ($db->query('SHOW FULL PROCESSLIST')->getResultArray() as $session) {
                    if ((int) $session['Id'] === $child[1]['connection']
                        && str_contains(strtoupper((string) $session['Info']), 'UPDATE')
                        && str_contains((string) $session['Info'], 'customer_import_jobs')) {
                        return true;
                    }
                }
                return false;
            }, 'blocked pause query in another database session');
            $db->transCommit();
            $held = false;
            requireCondition(!$finish($child)['claimed'], 'Pause must lose after the claim commits.');
            $executeOnce($claim, $email);
            printf("%d %s before pause, child PID %d, connection %d, blocked UPDATE observed, one execution\n", $iteration, $action, $child[1]['pid'], $child[1]['connection']);
        }

        [$jobId, $email] = $createJob();
        $db->transBegin();
        $held = true;
        $claim = $queue->claim();
        requireCondition($claim !== null && $claim['job_id'] === $jobId, 'First worker must claim the test job.');
        $child = $spawn('claim', $jobId);
        requireCondition(!$finish($child)['claimed'], 'The second worker must not claim the locked job.');
        $db->transCommit();
        $held = false;
        $executeOnce($claim, $email);
        printf("%d two workers, child PID %d, connection %d, one execution\n", $iteration, $child[1]['pid'], $child[1]['connection']);
    }
} catch (Throwable $failure) {
    fwrite(STDERR, 'FAIL: ' . $failure->getMessage() . PHP_EOL);
    $failed = true;
} finally {
    if ($held) {
        $db->transRollback();
    }
    foreach ($activeChildren as $child) {
        proc_terminate($child);
        proc_close($child);
    }
    foreach ($paths as $path) {
        foreach (['ready', 'ready.tmp', 'go', 'go.tmp', 'result', 'result.tmp', 'stdout', 'stderr'] as $file) {
            if (is_file($path . '/' . $file)) {
                unlink($path . '/' . $file);
            }
        }
        rmdir($path);
    }
    if ($jobs !== []) {
        $db->table('customer_import_jobs')->whereIn('job_id', $jobs)->delete();
    }
    if ($emails !== []) {
        $people = $db->table('people')->select('person_id')->whereIn('email', $emails)->get()->getResultArray();
        if ($people !== []) {
            $ids = array_column($people, 'person_id');
            $db->table('customers')->whereIn('person_id', $ids)->delete();
            $db->table('people')->whereIn('person_id', $ids)->delete();
        }
    }
}

if ($failed ?? false) {
    exit(1);
}
printf("PASS: %d overlapping scenarios and fixture cleanup.\n", $repetitions * 5);
