<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ProductSpreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Products in Excel: download, upload, check the preview, apply.
 */
class ProductSpreadsheetController extends Controller
{
    private const SESSION = 'product_import.file';

    public function index()
    {
        return view('admin.products.excel.index');
    }

    public function export()
    {
        return response()->download(ProductSpreadsheet::export(), 'rukn-products-' . now()->toDateString() . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function upload(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:xlsx']]);

        $this->forgetFile();
        $path = $request->file('file')->storeAs('imports', Str::uuid() . '.xlsx', 'local');
        session([self::SESSION => $path]);

        return redirect()->route('admin.products-excel.preview');
    }

    public function preview()
    {
        $path = session(self::SESSION);
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return redirect()->route('admin.products-excel.index');
        }

        return view('admin.products.excel.preview', ['plan' => ProductSpreadsheet::plan(Storage::disk('local')->path($path))]);
    }

    public function apply()
    {
        $path = session(self::SESSION);
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return redirect()->route('admin.products-excel.index');
        }

        // Planned again: the products may have changed since the preview.
        $plan = ProductSpreadsheet::plan(Storage::disk('local')->path($path));
        if ($plan['errors']) {
            return redirect()->route('admin.products-excel.preview');
        }

        $result = ProductSpreadsheet::apply($plan);
        $this->forgetFile();

        return redirect()->route('admin.products.index')->with('success', __('product_import.applied', $result));
    }

    public function cancel()
    {
        $this->forgetFile();

        return redirect()->route('admin.products-excel.index');
    }

    private function forgetFile(): void
    {
        if ($path = session(self::SESSION)) {
            Storage::disk('local')->delete($path);
        }
        session()->forget(self::SESSION);
    }
}
