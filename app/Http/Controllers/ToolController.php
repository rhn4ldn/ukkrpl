<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Tool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ToolController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $category = $request->query('category');

        $tools = Tool::with('category')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%");
                });
            })
            ->when($category, fn ($query) => $query->where('category_id', $category))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('tools.index', [
            'tools' => $tools,
            'categories' => Category::orderBy('name')->get(),
            'q' => $q,
            'category' => $category,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $photo = $this->uploadPhoto($request);
        unset($data['photo']);

        $tool = Tool::create($data + [
            'available_stock' => $data['total_stock'],
            'photo' => $photo,
        ]);
        ActivityLog::record('CREATE', 'Alat', "Menambah alat {$tool->name} ({$tool->code})");

        return back()->with('success', 'Alat berhasil ditambahkan.');
    }

    public function update(Request $request, Tool $tool)
    {
        $data = $request->validate($this->rules($tool));

        // Stok yang sedang dipinjam tidak boleh dikurangi.
        $borrowed = $tool->borrowedCount();
        if ($data['total_stock'] < $borrowed) {
            return back()->withInput()->withErrors([
                'total_stock' => "Total stok tidak boleh kurang dari jumlah yang sedang dipinjam ({$borrowed}).",
            ]);
        }

        $photo = $this->uploadPhoto($request, $tool);
        unset($data['photo']);

        $tool->update($data + [
            'available_stock' => $data['total_stock'] - $borrowed,
        ] + ($photo ? ['photo' => $photo] : []));
        ActivityLog::record('UPDATE', 'Alat', "Mengubah alat {$tool->name} ({$tool->code})");

        return back()->with('success', 'Alat berhasil diperbarui.');
    }

    /** Ubah foto alat (admin & petugas). */
    public function updatePhoto(Request $request, Tool $tool)
    {
        $request->validate(['photo' => $this->photoRules(true)]);

        $tool->update(['photo' => $this->uploadPhoto($request, $tool)]);
        ActivityLog::record('UPDATE', 'Alat', "Mengubah foto alat {$tool->name} ({$tool->code})");

        return back()->with('success', 'Foto alat berhasil diperbarui.');
    }

    /** Hapus foto alat (admin & petugas). */
    public function deletePhoto(Tool $tool)
    {
        if ($tool->photo) {
            Storage::disk('public')->delete($tool->photo);
            $tool->update(['photo' => null]);
            ActivityLog::record('UPDATE', 'Alat', "Menghapus foto alat {$tool->name} ({$tool->code})");
        }

        return back()->with('success', 'Foto alat berhasil dihapus.');
    }

    public function destroy(Tool $tool)
    {
        if ($tool->loans()->exists()) {
            return back()->with('error', 'Alat memiliki riwayat peminjaman dan tidak dapat dihapus.');
        }

        if ($tool->photo) {
            Storage::disk('public')->delete($tool->photo);
        }

        $tool->delete();
        ActivityLog::record('DELETE', 'Alat', "Menghapus alat {$tool->name} ({$tool->code})");

        return back()->with('success', 'Alat berhasil dihapus.');
    }

    private function rules(?Tool $tool = null): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('tools', 'code')->ignore($tool?->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'total_stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'condition' => ['required', Rule::in(array_keys(Tool::CONDITIONS))],
            'photo' => $this->photoRules(),
        ];
    }

    private function photoRules(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
    }

    /**
     * Simpan foto alat baru ke disk public dan hapus foto lama bila ada.
     * Satu-satunya tempat kode upload foto alat.
     */
    private function uploadPhoto(Request $request, ?Tool $tool = null): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $path = $request->file('photo')->store('tools', 'public');

        if ($tool?->photo) {
            Storage::disk('public')->delete($tool->photo);
        }

        return $path;
    }
}
