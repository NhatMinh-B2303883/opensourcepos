<?php

namespace App\Models\Reports;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\Response;
use CodeIgniter\Model;

/**
 *
 *
 * @property response response
 *
 */
abstract class Report extends Model
{
    public function __construct()
    {
        parent::__construct();
    }

    protected function applyLocationScope(BaseBuilder $builder, string $column, array $inputs): void
    {
        if (isset($inputs['location_scope'])) {
            if ($inputs['location_scope'] === []) {
                $builder->where('1 = 0', null, false);
                return;
            }

            $builder->whereIn($column, $inputs['location_scope']);
        } elseif (($inputs['location_id'] ?? 'all') !== 'all') {
            $builder->where($column, $inputs['location_id']);
        }
    }

    /**
     * Returns the column names used for the report
     */
    public abstract function getDataColumns(): array;

    /**
     * Returns all the data to be populated into the report
     */
    public abstract function getData(array $inputs): array;

    /**
     * Returns key=>value pairing of summary data for the report
     */
    public abstract function getSummaryData(array $inputs): array;
}
