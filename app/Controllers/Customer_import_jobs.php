<?php

namespace App\Controllers;

use App\Models\CustomerImportJob;
use CodeIgniter\HTTP\ResponseInterface;

class Customer_import_jobs extends Secure_Controller
{
    public function __construct()
    {
        parent::__construct('customers');
    }

    public function getIndex(): string
    {
        return view('customers/import_jobs', [
            'jobs' => model(CustomerImportJob::class)->listVisible($this->visibleEmployeeId()),
            'notice' => session()->getFlashdata('importJobNotice')
        ]);
    }

    public function postPause(int $jobId): ResponseInterface
    {
        $changed = model(CustomerImportJob::class)->pause($jobId, $this->visibleEmployeeId());
        return $this->jobResponse($changed);
    }

    public function postResume(int $jobId): ResponseInterface
    {
        $changed = model(CustomerImportJob::class)->resume($jobId, $this->visibleEmployeeId());
        return $this->jobResponse($changed);
    }

    private function visibleEmployeeId(): ?int
    {
        $employeeId = (int) session()->get('person_id');
        return $this->employee->isAdmin($employeeId) ? null : $employeeId;
    }

    private function jobResponse(bool $changed): ResponseInterface
    {
        return redirect()->to(site_url('customer_import_jobs'))
            ->with('importJobNotice', lang($changed ? 'CustomerImportJobs.changed' : 'CustomerImportJobs.not_changed'));
    }
}
