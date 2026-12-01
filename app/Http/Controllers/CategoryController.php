<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index', [
            'categories' => Category::withCount('tools')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:categories,name']]);

        $category = Category::create($data);
        ActivityLog::record('CREATE', 'Kategori', "Menambah kategori {$category->name}");

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
        ]);

        $category->update($data);
        ActivityLog::record('UPDATE', 'Kategori', "Mengubah kategori {$category->name}");

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->tools()->exists()) {
            return back()->with('error', 'Kategori masih dipakai oleh alat dan tidak dapat dihapus.');
        }

        $category->delete();
        ActivityLog::record('DELETE', 'Kategori', "Menghapus kategori {$category->name}");

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
