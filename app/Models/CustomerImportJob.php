<?php

namespace App\Models;

use App\Libraries\CustomerCsvImport;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use RuntimeException;
use Throwable;

class CustomerImportJob extends Model
{
    protected $table = 'customer_import_jobs';
    protected $primaryKey = 'job_id';

    public function enqueue(int $employeeId, array $rows): int
    {
        $payload = json_encode($rows, JSON_THROW_ON_ERROR);
        if (!$this->builder()->insert([
            'employee_id' => $employeeId,
            'payload' => $payload,
            'row_count' => count($rows),
            'created_at' => gmdate('Y-m-d H:i:s')
        ])) {
            throw new RuntimeException(lang('CustomerImportJobs.enqueue_failed'));
        }

        return (int) $this->db->insertID();
    }

    public function listVisible(?int $employeeId): array
    {
        return $this->visibleJobs($employeeId)
            ->select('job_id, status, row_count, attempts, created_at, finished_at, error')
            ->orderBy('job_id', 'DESC')->limit(100)->get()->getResultArray();
    }

    public function pause(int $jobId, ?int $employeeId): bool
    {
        $this->visibleJobs($employeeId)->where('job_id', $jobId)->where('status', 'pending')
            ->update(['status' => 'paused']);
        return $this->db->affectedRows() === 1;
    }

    public function resume(int $jobId, ?int $employeeId): bool
    {
        $this->visibleJobs($employeeId)->where('job_id', $jobId)->where('status', 'paused')
            ->update(['status' => 'pending']);
        return $this->db->affectedRows() === 1;
    }

    public function claim(?int $jobId = null): ?array
    {
        $this->db->transBegin();
        try {
            $candidate = $this->builder()->select('job_id')
                ->groupStart()->where('status', 'pending')
                ->orGroupStart()->where('status', 'processing')->where('lease_until <=', gmdate('Y-m-d H:i:s'))
                ->groupEnd()->groupEnd()->orderBy('job_id')->limit(1);
            if ($jobId !== null) {
                $candidate->where('job_id', $jobId);
            }

            $row = $this->db->query($candidate->getCompiledSelect() . ' FOR UPDATE SKIP LOCKED')->getRowArray();
            if ($row === null) {
                $this->db->transCommit();
                return null;
            }

            $id = (int) $row['job_id'];
            $token = bin2hex(random_bytes(16));
            $saved = $this->builder()->where('job_id', $id)
                ->set('attempts', 'attempts + 1', false)->update([
                    'status' => 'processing',
                    'claim_token' => $token,
                    'lease_until' => gmdate('Y-m-d H:i:s', time() + 600)
                ]);
            if (!$saved || !$this->db->transCommit()) {
                throw new RuntimeException('Could not claim the customer import job.');
            }

            return ['job_id' => $id, 'token' => $token];
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function runClaim(int $jobId, string $token): bool
    {
        $this->db->transBegin();
        try {
            $sql = $this->claimedJob($jobId, $token)->getCompiledSelect();
            $job = $this->db->query($sql . ' FOR UPDATE')->getRowArray();
            if ($job === null) {
                $this->db->transCommit();
                return false;
            }

            $employeeId = (int) $job['employee_id'];
            $activeGrant = $this->db->table('employees')
                ->join('grants', 'grants.person_id = employees.person_id')
                ->where('employees.person_id', $employeeId)->where('employees.deleted', 0)
                ->where('grants.permission_id', 'customers')->countAllResults();
            if ($activeGrant !== 1) {
                throw new RuntimeException(lang('CustomerImportJobs.permission_changed'));
            }

            $rows = json_decode($job['payload'], true, flags: JSON_THROW_ON_ERROR);
            (new CustomerCsvImport())->import($rows, $employeeId);
            if (!$this->finish($jobId, $token, 'completed') || !$this->db->transStatus() || !$this->db->transCommit()) {
                throw new RuntimeException('Could not complete the customer import job.');
            }

            return true;
        } catch (Throwable $e) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            log_message('error', 'Customer import job {job} failed ({type} in {failure_file}:{failure_line}).', [
                'job' => $jobId,
                'type' => $e::class,
                'failure_file' => basename($e->getFile()),
                'failure_line' => $e->getLine()
            ]);
            $this->finish($jobId, $token, 'failed', lang('CustomerImportJobs.failed_detail'));
            return false;
        }
    }

    public function prune(): int
    {
        $this->builder()->whereIn('status', ['completed', 'failed'])
            ->where('finished_at <', gmdate('Y-m-d H:i:s', time() - 30 * 86400))->delete();
        return $this->db->affectedRows();
    }

    private function visibleJobs(?int $employeeId): BaseBuilder
    {
        $builder = $this->db->table($this->table);
        return $employeeId === null ? $builder : $builder->where('employee_id', $employeeId);
    }

    private function claimedJob(int $jobId, string $token): BaseBuilder
    {
        return $this->db->table($this->table)->where('job_id', $jobId)
            ->where('status', 'processing')->where('claim_token', $token);
    }

    private function finish(int $jobId, string $token, string $status, ?string $error = null): bool
    {
        return $this->claimedJob($jobId, $token)->update([
            'status' => $status,
            'payload' => null,
            'claim_token' => null,
            'lease_until' => null,
            'finished_at' => gmdate('Y-m-d H:i:s'),
            'error' => $error
        ]) && $this->db->affectedRows() === 1;
    }
}
