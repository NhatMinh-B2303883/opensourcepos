<?php

namespace App\Libraries;

use App\Models\Customer;
use RuntimeException;
use Throwable;

class CustomerCsvImport
{
    public function import(array $rows, int $employeeId): array
    {
        $db = db_connect();
        $customer = model(Customer::class);
        $contacts = [];
        $db->transBegin();

        try {
            foreach ($rows as $index => $row) {
                $line = $index + 1;
                $email = filter_var(strtolower($row['Email']), FILTER_SANITIZE_EMAIL);
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new RuntimeException(lang('CsvImport.invalid_email', [$line]));
                }

                $account = trim($row['Account Number']);
                $consent = in_array(strtolower(trim($row['Consent'])), ['1', 'y', 'yes', 'true', 'x'], true);
                if (!$consent || trim($row['First Name']) === '' || trim($row['Last Name']) === ''
                    || ($email !== '' && $customer->check_email_exists($email))
                    || ($account !== '' && $customer->check_account_number_exists($account))) {
                    throw new RuntimeException(lang('CsvImport.invalid_customers', [$line]));
                }

                $person = [
                    'first_name' => $row['First Name'],
                    'last_name' => $row['Last Name'],
                    'gender' => $row['Gender'] === '' ? null : $row['Gender'],
                    'email' => $email,
                    'phone_number' => $row['Phone Number'],
                    'address_1' => $row['Address 1'],
                    'address_2' => $row['Address 2'],
                    'city' => $row['City'],
                    'state' => $row['State'],
                    'zip' => $row['Zip'],
                    'country' => $row['Country'],
                    'comments' => $row['Comments']
                ];
                $details = [
                    'consent' => 1,
                    'company_name' => $row['Company'],
                    'discount' => $row['Discount'] === '' ? '0' : $row['Discount'],
                    'discount_type' => $row['Discount Type'] === '' ? PERCENT : $row['Discount Type'],
                    'taxable' => $row['Taxable'] === '' ? 0 : 1,
                    'date' => date('Y-m-d H:i:s'),
                    'employee_id' => $employeeId
                ];
                if ($account !== '') {
                    $details['account_number'] = $account;
                }
                if (!$customer->saveCustomer($person, $details)) {
                    throw new RuntimeException(lang('CsvImport.invalid_customers', [$line]));
                }
                $contacts[] = [$email, $person['first_name'], $person['last_name']];
            }

            if (!$db->transStatus() || !$db->transCommit()) {
                throw new RuntimeException(lang('Customers.csv_import_failed'));
            }
        } catch (Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $contacts;
    }
}
