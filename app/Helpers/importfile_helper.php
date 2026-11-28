<?php

function generateImportItemsCsv(array $stockLocations, array $attributes): string
{
    $csvHeaders = pack('CCC', 0xef, 0xbb, 0xbf);    // Encode the Byte-Order Mark (BOM) so that UTF-8 File headers display properly in Microsoft Excel
    $csvHeaders .= 'Id,Barcode,"Item Name",Category,"Supplier ID","Cost Price","Unit Price","Tax 1 Name","Tax 1 Percent","Tax 2 Name","Tax 2 Percent","Reorder Level",Description,"Allow Alt Description","Item has Serial Number",Image,HSN';
    $csvHeaders .= generateStockLocationHeaders($stockLocations);
    $csvHeaders .= generateAttributeHeaders($attributes);

    return $csvHeaders;
}

function generateStockLocationHeaders(array $locations): string
{
    $locationHeaders = '';

    foreach ($locations as $locationName) {
        $locationHeaders .= ',"location_' . str_replace('"', '""', $locationName) . '"';
    }

    return $locationHeaders;
}

function generateAttributeHeaders(array $attributeNames): string
{
    $attributeHeaders = '';
    unset($attributeNames[-1]);

    foreach ($attributeNames as $attributeName) {
        $attributeHeaders .= ',"attribute_' . str_replace('"', '""', $attributeName) . '"';
    }

    return $attributeHeaders;
}

/**
 * Processes a CSV file and returns it.
 * @param string $file_name
 * @return array A multidimensional array of rows found within the file and their associative key/value pairs.
 */
function get_csv_file(string $file_name, array $aliases = []): array
{
    $csvFile = is_readable($file_name) ? fopen($file_name, 'rb') : false;
    if ($csvFile === false) {
        throw new InvalidArgumentException(lang('CsvImport.unreadable'));
    }

    try {
        if (bomExists($csvFile)) {
            fseek($csvFile, 3);
        }
        $headers = fgetcsv($csvFile, escape: '');
        if ($headers === false || $headers === [null]) {
            throw new InvalidArgumentException(lang('CsvImport.unreadable'));
        }

        $seen = [];
        foreach ($headers as &$header) {
            $header = trim((string) $header);
            $header = $aliases[$header] ?? $header;
            if ($header === '' || !mb_check_encoding($header, 'UTF-8')) {
                throw new InvalidArgumentException(lang('CsvImport.invalid_header'));
            }
            if (isset($seen[$header])) {
                throw new InvalidArgumentException(lang('CsvImport.duplicate_header', [$header]));
            }
            $seen[$header] = true;
        }
        unset($header);

        $csvRows = [];
        $rowNumber = 1;
        while (($row = fgetcsv($csvFile, escape: '')) !== false) {
            ++$rowNumber;
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count($headers) || !mb_check_encoding($row, 'UTF-8')) {
                throw new InvalidArgumentException(lang('CsvImport.invalid_row', [$rowNumber]));
            }
            $csvRows[] = array_combine($headers, $row);
        }

        return $csvRows;
    } finally {
        fclose($csvFile);
    }
}

function bomExists(mixed &$fileHandle): bool
{
    $candidate = fread($fileHandle, 3);

    rewind($fileHandle);

    $bom = pack('CCC', 0xef, 0xbb, 0xbf);

    return 0 === strncmp($candidate, $bom, 3);
}

/**
 * Checks that the parsed item import rows expose the columns the current
 * template requires. A file whose header row does not match the template
 * (for example when the "Id" column is missing, an attribute column was
 * renamed, or a stock location was added since the file was last downloaded)
 * would otherwise trigger "Undefined array key" errors while building each
 * item. The required columns are derived from generateImportItemsCsv(),
 * the same function that builds the downloadable template, so location and
 * attribute columns stay in sync automatically.
 *
 * @param array $csvRows Rows returned by get_csv_file().
 * @param array $stockLocations Stock locations, as returned by Stock_location::get_allowed_locations().
 * @param array $attributeNames Attribute definition names, as returned by Attribute::get_definition_names().
 * @return bool True when the required columns are present.
 */
function csvImportHasRequiredItemHeaders(array $csvRows, array $stockLocations, array $attributeNames): bool
{
    if (empty($csvRows)) {
        return false;
    }

    $templateHeaderLine = substr(generateImportItemsCsv($stockLocations, $attributeNames), 3);

    $requiredHeaders = str_getcsv($templateHeaderLine, ',', '"', '');
    $presentHeaders = array_keys(reset($csvRows));

    return empty(array_diff($requiredHeaders, $presentHeaders))
        && empty(array_diff($presentHeaders, $requiredHeaders));
}

function customerImportHeaders(): array
{
    return [
        'First Name', 'Last Name', 'Gender', 'Consent', 'Email', 'Phone Number', 'Address 1', 'Address 2',
        'City', 'State', 'Zip', 'Country', 'Comments', 'Company', 'Account Number', 'Discount',
        'Discount Type', 'Taxable'
    ];
}

function readCustomerImportCsv(string $file): array
{
    $rows = get_csv_file($file, ['Phone' => 'Phone Number', 'Address2' => 'Address 2', 'Discount_Type' => 'Discount Type']);
    $headers = customerImportHeaders();
    $present = $rows === [] ? [] : array_keys($rows[0]);
    if ($rows === [] || array_diff(['First Name', 'Last Name', 'Consent'], $present) !== []) {
        throw new InvalidArgumentException(lang('CsvImport.required_customers'));
    }
    $unsupported = array_diff($present, $headers);
    if ($unsupported !== []) {
        throw new InvalidArgumentException(lang('CsvImport.unsupported_header', [implode(', ', $unsupported)]));
    }

    $defaults = array_fill_keys($headers, '');
    return array_map(static fn (array $row): array => $row + $defaults, $rows);
}
