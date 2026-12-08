@extends('layouts.app')

@section('title', auth()->user()->hasRole('admin') ? 'Data Alat' : 'Daftar Alat')

@section('content')
    @php
        $isAdmin = auth()->user()->hasRole('admin');
        $isPetugas = auth()->user()->hasRole('petugas');
        $isPeminjam = auth()->user()->hasRole('peminjam');

        $conditionClasses = [
            'baik' => 'condition-bagus',
            'rusak_ringan' => 'condition-rusak-ringan',
            'rusak_berat' => 'condition-rusak-berat',
        ];
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                @if ($isAdmin)
                    <div class="page-title-right">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#toolModal"
                            data-reset data-title="Tambah Alat" data-method="POST"
                            data-action="{{ route('tools.store') }}">
                            <span class="material-icons-outlined" aria-hidden="true">add</span> Tambah Alat
                        </button>
                    </div>
                @endif
                <h4 class="page-title">{{ $isAdmin ? 'Data Alat' : ($isPetugas ? 'Status Alat' : 'Daftar Alat') }}</h4>
            </div>
        </div>
    </div>

    {{-- PENCARIAN & FILTER (server-side, tetap bekerja bersama pagination) --}}
    <form method="GET" action="{{ route('tools.index') }}" class="rentify-tool-toolbar mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-6 col-lg-4">
                <label for="tool-search" class="form-label">Cari Alat</label>
                <div class="mui-search-field">
                    <span class="material-icons-outlined mui-search-icon" aria-hidden="true">search</span>
                    <input type="search" class="form-control mui-text-field" id="tool-search" name="q"
                        value="{{ $q }}" placeholder="Nama atau kode alat">
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                <label for="tool-category-filter" class="form-label">Kategori</label>
                <select class="form-select" id="tool-category-filter" name="category">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $categoryOption)
                        <option value="{{ $categoryOption->id }}" @selected((string) $category === (string) $categoryOption->id)>
                            {{ $categoryOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-3 col-lg-2 d-grid">
                <button type="submit" class="btn btn-primary">
                    <span class="material-icons-outlined" aria-hidden="true">search</span> Cari
                </button>
            </div>

            @if ($q !== '' || $category)
                <div class="col-12 col-lg-auto d-grid">
                    <a href="{{ route('tools.index') }}" class="btn btn-light">Reset</a>
                </div>
            @endif
        </div>
    </form>

    {{-- GRID KARTU ALAT --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-3">
        @forelse ($tools as $tool)
            <div class="col">
                <div class="card rentify-tool-card h-100">
                    <div class="rentify-tool-card-photo">
                        <img src="{{ $tool->photo_url }}" alt="Foto {{ $tool->name }}" loading="lazy"
                            width="800" height="600">
                    </div>

                    <div class="card-body d-flex flex-column">
                        <h5 class="rentify-tool-card-title">{{ $tool->name }}</h5>
                        <div class="rentify-tool-card-code">
                            <span class="material-icons-outlined" aria-hidden="true">qr_code</span> {{ $tool->code }}
                        </div>

                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <span class="badge bg-primary-subtle text-primary">{{ $tool->category->name }}</span>
                            <span class="badge condition-badge {{ $conditionClasses[$tool->condition] ?? '' }}">
                                {{ $tool->conditionLabel() }}
                            </span>
                            <x-status-badge :status="$tool->available_stock > 0 ? 'available' : 'unavailable'" />
                        </div>

                        <div class="rentify-tool-card-stock mb-3">
                            <span class="material-icons-outlined" aria-hidden="true">inventory_2</span>
                            Tersedia {{ $tool->available_stock }} dari {{ $tool->total_stock }}
                        </div>

                        <div class="rentify-tool-card-actions mt-auto">
                            @if ($isPeminjam)
                                @if ($tool->available_stock > 0)
                                    <button type="button" class="btn btn-primary rentify-tool-action" data-bs-toggle="modal"
                                        data-bs-target="#loanRequestModal"
                                        data-fill="{{ json_encode(['tool_id' => $tool->id]) }}">
                                        <span class="material-icons-outlined" aria-hidden="true">assignment_return</span> Ajukan Pinjam
                                    </button>
                                @else
                                    <button type="button" class="btn btn-primary rentify-tool-action" disabled>
                                        <span class="material-icons-outlined" aria-hidden="true">assignment_return</span> Ajukan Pinjam
                                    </button>
                                @endif
                            @else
                                <button type="button" class="btn btn-outline-primary rentify-tool-action" data-bs-toggle="modal"
                                    data-bs-target="#photoModal" data-action="{{ route('tools.photo.update', $tool) }}"
                                    data-title="Ubah Foto: {{ $tool->name }}"
                                    data-photo-url="{{ $tool->photo_url }}">
                                    <span class="material-icons-outlined" aria-hidden="true">photo_camera</span> Ubah Foto
                                </button>

                                @if ($tool->photo)
                                    <button type="button" class="btn btn-outline-danger rentify-tool-action"
                                        data-bs-toggle="modal" data-bs-target="#deleteModal"
                                        data-action="{{ route('tools.photo.delete', $tool) }}"
                                        data-fill="{{ json_encode(['name' => 'foto alat ' . $tool->name]) }}">
                                        <span class="material-icons-outlined" aria-hidden="true">image_not_supported</span> Hapus Foto
                                    </button>
                                @endif

                                @if ($isAdmin)
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-warning rentify-tool-action flex-fill"
                                            data-bs-toggle="modal" data-bs-target="#toolModal" data-title="Ubah Alat"
                                            data-method="PUT" data-action="{{ route('tools.update', $tool) }}"
                                            data-fill="{{ json_encode([
                                                'code' => $tool->code,
                                                'name' => $tool->name,
                                                'category_id' => $tool->category_id,
                                                'description' => $tool->description,
                                                'total_stock' => $tool->total_stock,
                                                'condition' => $tool->condition,
                                            ]) }}">
                                            <span class="material-icons-outlined" aria-hidden="true">edit</span> Ubah Data
                                        </button>
                                        <button type="button" class="btn btn-danger rentify-tool-action flex-fill"
                                            data-bs-toggle="modal" data-bs-target="#deleteModal"
                                            data-action="{{ route('tools.destroy', $tool) }}"
                                            data-fill="{{ json_encode(['name' => $tool->name]) }}">
                                            <span class="material-icons-outlined" aria-hidden="true">delete_outline</span> Hapus
                                        </button>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5 text-muted">
                        <span class="material-icons-outlined fs-1 d-block mb-2" aria-hidden="true">inventory_2</span>
                        <p class="mb-0">Alat tidak ditemukan.</p>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($tools->hasPages())
        <div class="rentify-tool-pagination mui-pagination-wrap mt-4">
            {{ $tools->links('pagination::mui') }}
        </div>
    @endif

    @if ($isAdmin)
        {{-- MODAL TAMBAH / UBAH ALAT --}}
        <div class="modal fade" id="toolModal" tabindex="-1" aria-labelledby="toolModalLabel" aria-hidden="true"
            x-data="modalForm">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="toolModalLabel">Tambah Alat</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <form method="POST" action="{{ route('tools.store') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="_method" value="PUT" data-toggle-method disabled>

                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="tool-code" class="form-label">Kode <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="tool-code" name="code" maxlength="30" required>
                                </div>
                                <div class="col-md-8 mb-3">
                                    <label for="tool-name" class="form-label">Nama Alat <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="tool-name" name="name" maxlength="150" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="tool-category" class="form-label">Kategori <span class="text-danger">*</span></label>
                                <select class="form-select" id="tool-category" name="category_id" required>
                                    <option value="">Pilih Kategori</option>
                                    @foreach ($categories as $categoryOption)
                                        <option value="{{ $categoryOption->id }}">{{ $categoryOption->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="tool-stock" class="form-label">Total Stok <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="tool-stock" name="total_stock" min="0" value="1" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="tool-condition" class="form-label">Kondisi <span class="text-danger">*</span></label>
                                    <select class="form-select" id="tool-condition" name="condition" required>
                                        @foreach (\App\Models\Tool::CONDITIONS as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="tool-description" class="form-label">Deskripsi</label>
                                <textarea class="form-control" id="tool-description" name="description" rows="2" maxlength="1000"></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="tool-photo-admin" class="form-label">Foto Alat <span class="text-muted">(opsional)</span></label>
                                <input type="file" class="form-control" id="tool-photo-admin" name="photo"
                                    accept=".jpg,.jpeg,.png,.webp">
                                <div class="form-text">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB. Kosongkan bila tidak
                                    ingin mengganti foto.</div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if (! $isPeminjam)
        {{-- MODAL UBAH FOTO ALAT (admin & petugas) --}}
        <div class="modal fade" id="photoModal" tabindex="-1" aria-labelledby="photoModalLabel" aria-hidden="true"
            x-data="modalForm({ photo: true })">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="photoModalLabel">Ubah Foto Alat</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <form method="POST" action="{{ $tools->first() ? route('tools.photo.update', $tools->first()) : '#' }}"
                        enctype="multipart/form-data">
                        @csrf

                        <div class="modal-body">
                            <img src="{{ asset(\App\Models\Tool::PLACEHOLDER_PHOTO) }}" alt="Pratinjau foto alat"
                                class="rentify-photo-preview mb-3" data-photo-preview
                                data-default-src="{{ asset(\App\Models\Tool::PLACEHOLDER_PHOTO) }}">

                            <div class="mb-3">
                                <label for="tool-photo" class="form-label">Pilih Foto</label>
                                <input type="file" class="form-control" id="tool-photo" name="photo"
                                    accept=".jpg,.jpeg,.png,.webp" required data-photo-input
                                    x-on:change="onFileChange($event)">
                                <div class="form-text">Format JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 2 MB.</div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Foto</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($isPeminjam)
        @include('partials.loan-request-modal', ['requestTools' => $tools->where('available_stock', '>', 0)])
    @endif
@endsection
