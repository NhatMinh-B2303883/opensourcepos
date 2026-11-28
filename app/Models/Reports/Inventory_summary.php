<?php

namespace App\Models\Reports;

use App\Models\Item;

/**
 *
 *
 * @property item item
 *
 */
class Inventory_summary extends Report
{
    /**
     * @return array[]
     */
    public function getDataColumns(bool $historical = false): array
    {
        $columns = [
            ['item_name'         => lang('Reports.item_name')],
            ['item_number'       => lang('Reports.item_number')],
            ['category'          => lang('Reports.category')],
            ['quantity'          => lang($historical ? 'Reports.inventory_closing_quantity' : 'Reports.quantity')],
            ['low_sell_quantity' => lang('Reports.low_sell_quantity')],
            ['reorder_level'     => lang('Reports.reorder_level')],
            ['location_name'     => lang('Reports.stock_location')],
            ['cost_price'        => lang('Reports.cost_price'), 'sorter' => 'number_sorter'],
            ['unit_price'        => lang('Reports.unit_price'), 'sorter' => 'number_sorter'],
            ['subtotal'          => lang('Reports.sub_total_value'), 'sorter' => 'number_sorter']
        ];
        if ($historical) {
            $columns[] = ['opening_quantity' => lang('Reports.inventory_opening_quantity')];
            $columns[] = ['movement_quantity' => lang('Reports.inventory_movement_quantity')];
        }

        return $columns;
    }

    /**
     * @param array $inputs
     * @return array
     */
    public function getData(array $inputs): array
    {
        $item = model(Item::class);

        $quantity = 'item_quantities.quantity';
        if (isset($inputs['from_date'], $inputs['to_exclusive'])) {
            $end = $this->db->escape($inputs['to_exclusive']);
            $changes = $this->db->table('inventory')
                ->select('trans_items, trans_location, SUM(trans_inventory) AS since_start', false)
                ->select("SUM(CASE WHEN trans_date >= $end THEN trans_inventory ELSE 0 END) AS after_end", false)
                ->where('trans_date >=', $inputs['from_date'])
                ->groupBy(['trans_items', 'trans_location']);
            $this->applyLocationScope($changes, 'trans_location', $inputs);
            $changesSql = $changes->getCompiledSelect();
            $quantity = '(item_quantities.quantity - COALESCE(period.after_end, 0))';
        }

        $builder = $this->db->table('items AS items');
        $builder->select(
            $item->get_item_name('name') . ',
            items.item_number,
            items.category,
            ' . $quantity . ' AS quantity,
            (' . $quantity . ' * items.qty_per_pack) as low_sell_quantity,
            items.reorder_level,
            stock_locations.location_name,
            items.cost_price,
            items.unit_price,
            (items.cost_price * ' . $quantity . ') AS sub_total_value'
        );
        $builder->join('item_quantities AS item_quantities', 'items.item_id = item_quantities.item_id');
        $builder->join('stock_locations AS stock_locations', 'item_quantities.location_id = stock_locations.location_id');
        if (isset($changesSql)) {
            $builder->join("($changesSql) AS period", 'period.trans_items = items.item_id AND period.trans_location = item_quantities.location_id', 'left', false);
            $builder->select('item_quantities.quantity - COALESCE(period.since_start, 0) AS opening_quantity', false);
            $builder->select('COALESCE(period.since_start, 0) - COALESCE(period.after_end, 0) AS movement_quantity', false);
        }
        $builder->where('items.deleted', 0);
        $builder->where('items.stock_type', 0);
        $builder->where('stock_locations.deleted', 0);

        // Should be corresponding to the values Inventory_summary::getItemCountDropdownArray() returns
        if ($inputs['item_count'] === 'zero_and_less') {
            $builder->where("$quantity <= 0", null, false);
        } elseif ($inputs['item_count'] === 'more_than_zero') {
            $builder->where("$quantity > 0", null, false);
        }

        $this->applyLocationScope($builder, 'stock_locations.location_id', $inputs);

        $builder->orderBy('items.name');
        $builder->orderBy('items.qty_per_pack');

        return $builder->get()->getResultArray();
    }

    /**
     * calculates the total value of the given inventory summary by summing all sub_total_values (see Inventory_summary::getData())
     *
     * @param array $inputs expects the reports-data-array which Inventory_summary::getData() returns
     *
     * @return array
     */
    public function getSummaryData(array $inputs, bool $historical = false): array
    {
        $return = [    // TODO: This variable name should be refactored to reflect what it is... perhaps summary_data
            'total_inventory_value'   => 0,
            'total_quantity'          => 0,
            'total_low_sell_quantity' => 0,
            'total_retail'            => 0
        ];
        if ($historical) {
            $return['inventory_opening_quantity'] = 0;
            $return['inventory_movement_quantity'] = 0;
        }

        foreach ($inputs as $input) {
            $return['total_inventory_value'] += $input['sub_total_value'];
            $return['total_quantity'] += $input['quantity'];
            $return['total_low_sell_quantity'] += $input['low_sell_quantity'];
            $return['total_retail'] += $input['unit_price'] * $input['quantity'];
            if ($historical) {
                $return['inventory_opening_quantity'] += $input['opening_quantity'];
                $return['inventory_movement_quantity'] += $input['movement_quantity'];
            }
        }

        return $return;
    }

    /**
     * returns the array for the dropdown-element item-count in the form for the inventory summary-report
     *
     * @return array
     */
    public function getItemCountDropdownArray(): array
    {
        return [
            'all'            => lang('Reports.all'),
            'zero_and_less'  => lang('Reports.zero_and_less'),
            'more_than_zero' => lang('Reports.more_than_zero')
        ];
    }
}
