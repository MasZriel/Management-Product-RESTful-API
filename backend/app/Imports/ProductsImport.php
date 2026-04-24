<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\Category;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\Validator;

/**
 * Class ProductsImport
 *
 * This class handles the data conversion from an Excel row to an Eloquent model (Product).
 * `WithHeadingRow` allows us to access columns by their header names in the Excel file.
 */
class ProductsImport implements ToModel, WithHeadingRow
{
    private $importedCount = 0;
    private $failedCount = 0;
    private $failedRows = [];

    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        // Validate each row. If it fails, this row will be skipped.
        $validator = Validator::make($row, [
            'title'         => 'required|string|max:255',
            'deskripsi'     => 'required|string',
            'price'         => 'required|numeric',
            'stock'         => 'required|integer',
            'category_name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            $this->failedCount++;
            $this->failedRows[] = ['row' => $row, 'errors' => $validator->errors()];
            return null;
        }

        // Find or create a new category based on 'category_name' from Excel
        $category = Category::firstOrCreate(['name' => $row['category_name']]);

        $this->importedCount++;
        // Create and return a new Product model
        return new Product([
            'title'       => $row['title'],
            'deskripsi'   => $row['deskripsi'],
            'price'       => $row['price'],
            'stock'       => $row['stock'],
            'category_id' => $category->id,
        ]);
    }

    public function getStatus()
    {
        return [
            'imported' => $this->importedCount,
            'failed' => $this->failedCount,
            'failed_rows' => $this->failedRows,
        ];
    }
}
