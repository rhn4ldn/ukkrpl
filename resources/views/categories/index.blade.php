@extends('layouts.app')

@section('title', 'Kategori Alat')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal"
                        data-reset data-title="Tambah Kategori" data-method="POST"
                        data-action="{{ route('categories.store') }}">
                        <span class="material-icons-outlined" aria-hidden="true">add</span> Tambah Kategori
                    </button>
                </div>
                <h4 class="page-title">Kategori Alat</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="header-title">Data Kategori</h4>

                    <div class="table-responsive">
                        <table class="table table-borderless table-centered align-middle table-nowrap mb-0 datatable">
                            <thead class="text-muted table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kategori</th>
                                    <th>Jumlah Alat</th>
                                    <th class="text-center no-sort">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $category)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $category->name }}</td>
                                        <td>{{ $category->tools_count }}</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                                                data-bs-target="#categoryModal" data-title="Ubah Kategori" data-method="PUT"
                                                data-action="{{ route('categories.update', $category) }}"
                                                data-fill="{{ json_encode(['name' => $category->name]) }}">
                                                <span class="material-icons-outlined" aria-hidden="true">edit</span>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                                data-bs-target="#deleteModal"
                                                data-action="{{ route('categories.destroy', $category) }}"
                                                data-fill="{{ json_encode(['name' => $category->name]) }}">
                                                <span class="material-icons-outlined" aria-hidden="true">delete_outline</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH / UBAH --}}
    <div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true"
        x-data="modalForm">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="categoryModalLabel">Tambah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form method="POST" action="{{ route('categories.store') }}">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" data-toggle-method disabled>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="category-name" class="form-label">Nama Kategori <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="category-name" name="name" maxlength="100"
                                placeholder="Contoh: Elektronik, Perkakas" autocomplete="off" required>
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
@endsection
