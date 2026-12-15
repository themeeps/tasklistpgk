<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoryCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Category codes for new projects (NET = Networking, ...). Routes are behind "can:manage-users" (superadmins only). */
class CategoryCodeController extends Controller
{
    public function index(): View
    {
        $categories = CategoryCode::withCount('projects')->orderByDesc('id')->get();

        return view('admin.category-codes.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $category = CategoryCode::create($this->validated($request));

        return back()->with('success', "Kode {$category->code} ditambahkan.");
    }

    public function update(Request $request, CategoryCode $categoryCode): RedirectResponse
    {
        $categoryCode->update($this->validated($request, $categoryCode));

        return back()->with('success', "Kode {$categoryCode->code} disimpan.");
    }

    public function destroy(CategoryCode $categoryCode): RedirectResponse
    {
        if ($categoryCode->projects()->exists()) {
            return back()->with('error', "Kode {$categoryCode->code} masih dipakai project, tidak bisa dihapus.");
        }

        $categoryCode->delete();

        return back()->with('success', "Kode {$categoryCode->code} dihapus.");
    }

    private function validated(Request $request, ?CategoryCode $current = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        return $request->validateWithBag($current ? 'edit'.$current->id : 'default', [
            // Letters only: the project number is appended (NET1), so a trailing digit would be ambiguous.
            'code' => ['required', 'regex:/^[A-Z]{2,6}$/', Rule::unique('category_code', 'code')->ignore($current)],
            'full_code' => ['required', 'string', 'max:100'],
        ], [
            'code.regex' => 'Kode harus 2–6 huruf, tanpa angka (contoh: NET).',
            'code.unique' => 'Kode ini sudah ada.',
            'full_code.required' => 'Nama lengkap wajib diisi.',
        ]);
    }
}
