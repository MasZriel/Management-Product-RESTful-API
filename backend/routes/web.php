<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Exports\ProductsExport;
use App\Imports\ProductsImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\Product; // <-- TAMBAHKAN BARIS INI
use Barryvdh\DomPDF\Facade\Pdf;

Route::post('/products/import/excel', function (Request $request) {
    $request->validate([
        'file' => 'required|mimes:xlsx,xls',
    ]);

    Excel::import(new ProductsImport, $request->file('file'));

    return redirect()->route('products.index')->with('success', 'Products imported successfully!');
})->name('products.import.excel');

Route::get('/products/export/excel', function(){
    // <-- PERUBAHAN DI SINI
    return Excel::download(new ProductsExport(Product::all()), 'products.xlsx');
})->name('products.export.excel');

Route::get('/products/export/pdf', function () {
    $products = Product::all();
    $pdf = PDF::loadView('products.pdf', compact('products'));
    return $pdf->download('products.pdf');
})->name('products.export.pdf');

Route::resource('/products', ProductController::class);

Route::get('/', function () {
    return view('welcome');
});
