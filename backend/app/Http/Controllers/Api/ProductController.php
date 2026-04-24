<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Facades\Validator;
use App\Imports\ProductsImport;
use App\Exports\ProductsExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Helpers\ApiResponseHelper; // <-- Tambahkan ini

class ProductController extends Controller
{

    private function applyFilters(Request $request)
    {
        $query = Product::query();

        // Generic search term
        if ($request->has('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($subquery) use ($searchTerm) {
                $subquery->where('title', 'like', "%{$searchTerm}%")
                  ->orWhere('deskripsi', 'like', "%{$searchTerm}%");
            });
        }

        $filterableColumns = ['stock', 'price'];
        foreach ($filterableColumns as $column) {
            if ($request->has($column)) {
                $query->where($column, $request->input($column));
            }
        }

        // Filter by title with "like"
        if ($request->has('title')) {
            $query->where('title', 'like', '%' . $request->input('title') . '%');
        }

        // Filter by category name
        if ($request->has('category_name')) {
            //sebagai pengecheckan dengan table relasi dari category dan juga sebagai function closure
            $query->whereHas('category', function ($subquery) use ($request) {
                $subquery->where('name', 'like', '%' . $request->input('category_name') . '%');
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->applyFilters($request);

        $products = $query->with('category')->latest()->paginate(10)->appends($request->query());

        return ApiResponseHelper::success($products, 'Products retrieved successfully.');
    }


        public function store(Request $request)
        {
            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'deskripsi' => 'required|string',
                'price' => 'required|numeric',
                'stock' => 'required|integer',
                'category_name' => 'required|string|max:255', // Expect category_name instead of category_id
            ]);

            if ($validator->fails()) {
                return ApiResponseHelper::validationError($validator->errors(), 'Validation errors');
            }

            // Find or create the category
            $category = Category::firstOrCreate(['name' => $request->category_name]);

            // Create the product
            $product = Product::create([
                'title' => $request->title,
                'deskripsi' => $request->deskripsi,
                'price' => $request->price,
                'stock' => $request->stock,
                'category_id' => $category->id, // Assign the category id
            ]);

            // Return a success response with the created product
            return ApiResponseHelper::created($product->load('category'), 'Product created successfully.');
        }

        /**
         * Display the specified resource.
         */
        public function show(string $id)
        {
            $product = Product::with('category')->find($id);

            if (!$product) {
                return ApiResponseHelper::notFound('Product not found.');
            }

            return ApiResponseHelper::success($product, 'Product retrieved successfully.');
        }

        /**
         * Update the specified resource in storage.
         */
        public function update(Request $request, string $id)
        {
            $product = Product::find($id);

            if (!$product) {
                return ApiResponseHelper::notFound('Product not found.');
            }

            $validator = Validator::make($request->all(), [
                'title' => 'sometimes|required|string|max:255',
                'deskripsi' => 'sometimes|required|string',
                'price' => 'sometimes|required|numeric',
                'stock' => 'sometimes|required|integer',
                'category_name' => 'sometimes|required|string|max:255',
            ]);

            if ($validator->fails()) {
                return ApiResponseHelper::validationError($validator->errors(), 'Validation errors');
            }

            $validatedData = $validator->validated();

            if (isset($validatedData['category_name'])) {
                $category = Category::firstOrCreate(['name' => $validatedData['category_name']]);
                $validatedData['category_id'] = $category->id;
                unset($validatedData['category_name']);
            }

            $product->update($validatedData);

            return ApiResponseHelper::success($product->load('category'), 'Product updated successfully.');
        }

        public function destroy(string $id)
        {
            $product = Product::find($id);

            if (!$product) {
                return ApiResponseHelper::notFound('Product not found.');
            }

            $product->delete();

            return ApiResponseHelper::success([], 'Product deleted successfully.');
        }

        /**
         * Export products to a given format (excel or pdf).
         */
            public function export(Request $request, $format)
            {
                $query = $this->applyFilters($request);
                $products = $query->with('category')->latest()->get();

                if ($format == 'excel') {
                    $data = $products->map(function ($product) {
                        return [
                            'ID' => $product->id,
                            'Title' => $product->title,
                            'Deskripsi' => $product->deskripsi,
                            'Price' => $product->price,
                            'Stock' => $product->stock,
                            'Image' => $product->image ?? 'default.png',
                            'Category ID' => $product->category_id,
                            'Category Name' => $product->category ? $product->category->name : 'N/A',
                            'Created At' => $product->created_at->toDateTimeString(),
                            'Updated At' => $product->updated_at->toDateTimeString(),
                        ];
                    });
                    return Excel::download(new ProductsExport($data), 'products.xlsx');

                } else if ($format == 'pdf') {
                    $pdf = Pdf::loadView('products.export_pdf', ['products' => $products]);
                    return $pdf->download('products.pdf');
                }

                return ApiResponseHelper::error('Invalid export format specified. Use "excel" or "pdf".', 400);
            }
        /**
         * Import products from a file.
         */
        public function import(Request $request)
        {
            $validator = Validator::make($request->all(), [
                'file' => 'required|mimes:xlsx,xls,csv'
            ]);

            if ($validator->fails()) {
                return ApiResponseHelper::validationError($validator->errors(), 'Validation errors');
            }

            try {
                $import = new ProductsImport;
                Excel::import($import, $request->file('file'));

                $status = $import->getStatus();

                return ApiResponseHelper::success($status, 'Import process completed.');

            } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
                $failures = $e->failures();

                return ApiResponseHelper::validationError($failures, 'Import validation errors');
            } catch (\Exception $e) {
                return ApiResponseHelper::error('An error occurred during the import process.', 500);
            }
        }
}
