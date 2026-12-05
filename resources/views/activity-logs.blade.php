@extends('layouts.app')

@section('title', 'Log Aktivitas')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <a href="{{ route('dashboard') }}" class="btn btn-light">
                        <span class="material-icons-outlined" aria-hidden="true">arrow_back</span> Kembali
                    </a>
                </div>
                <h4 class="page-title">Log Aktivitas</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h4 class="header-title mb-0">Semua Log Aktivitas</h4>

                        <form method="GET" action="{{ route('activity-logs') }}" class="mui-search-form">
                            <div class="mui-search-field">
                                <span class="material-icons-outlined mui-search-icon" aria-hidden="true">search</span>
                                <input type="search" name="q" value="{{ request('q') }}"
                                    class="form-control mui-text-field"
                                    placeholder="Cari log aktivitas"> 
                            </div>
                            <button type="submit" class="btn btn-primary">Cari</button>
                        </form>
                    </div>

                    @include('partials.log-table', ['logs' => $logs])

                    <div class="mui-pagination-wrap mt-3">{{ $logs->links('pagination::mui') }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
