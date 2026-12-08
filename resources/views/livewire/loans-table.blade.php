<div>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                @if ($feedback)
                    <x-alert :type="$feedbackType">{{ $feedback }}</x-alert>
                @endif

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h4 class="header-title mb-0">
                        {{ $isPeminjam ? 'Status Pengajuan & Riwayat Peminjaman' : 'Pengajuan & Data Peminjaman' }}
                    </h4>

                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <div class="mui-search-field">
                            <span class="material-icons-outlined mui-search-icon" aria-hidden="true">search</span>
                            <input type="search" class="form-control mui-text-field" placeholder="Cari peminjam atau alat..."
                                aria-label="Cari data" wire:model.live.debounce.400ms="search">
                        </div>

                        <select name="status" class="form-select" aria-label="Filter status" wire:model.live="status">
                            <option value="">Semua Status</option>
                            @foreach (\App\Models\Loan::STATUSES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="table-responsive" wire:loading.class="opacity-50">
                    <table class="table table-borderless table-centered align-middle table-nowrap mb-0">
                        <thead class="text-muted table-light">
                            <tr>
                                <th>No</th>
                                @unless ($isPeminjam)
                                    <th>Peminjam</th>
                                @endunless
                                <th>Alat</th>
                                <th>Jumlah</th>
                                <th>Tanggal Pinjam</th>
                                <th>Rencana Kembali</th>
                                <th>Tanggal Kembali</th>
                                <th>Status</th>
                                <th class="text-center no-sort">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($loans as $loan)
                                @php $return = $loan->loanReturn; @endphp
                                <tr wire:key="loan-{{ $loan->id }}">
                                    <td>{{ $loans->firstItem() + $loop->index }}</td>
                                    @unless ($isPeminjam)
                                        <td>{{ $loan->user->name }}</td>
                                    @endunless
                                    <td>{{ $loan->tool->name }}</td>
                                    <td>{{ $loan->quantity }}</td>
                                    <td>{{ $loan->loan_date->format('d/m/Y') }}</td>
                                    <td>
                                        @if ($loan->isOverdue())
                                            <span class="badge bg-danger-subtle text-danger">{{ $loan->due_date->format('d/m/Y') }}</span>
                                        @else
                                            {{ $loan->due_date->format('d/m/Y') }}
                                        @endif
                                    </td>
                                    <td>{{ $return?->isConfirmed() ? $return->return_date->format('d/m/Y') : '-' }}</td>
                                    <td>
                                        <x-status-badge :status="$loan->status" />
                                        @if ($return && ! $return->isConfirmed())
                                            <br><small class="text-muted">Pengembalian diajukan</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="rentify-actions">
                                            {{-- Admin & petugas: memproses pengajuan tanpa reload --}}
                                            @if ($canProcess && $loan->status === 'pending')
                                                <button type="button" class="rentify-action rentify-action--primary"
                                                    wire:click="approve({{ $loan->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="approve({{ $loan->id }})">Setujui</button>
                                                <button type="button" class="rentify-action rentify-action--danger"
                                                    wire:click="startReject({{ $loan->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="startReject({{ $loan->id }})">Tolak</button>
                                            @endif

                                            @if ($canProcess && $loan->status === 'approved')
                                                <button type="button" class="rentify-action rentify-action--dark"
                                                    wire:click="handover({{ $loan->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="handover({{ $loan->id }})">Serahkan Alat</button>
                                            @endif

                                            {{-- Peminjam: mengajukan pengembalian --}}
                                            @if ($isPeminjam && $loan->status === 'borrowed' && ! $return)
                                                <button type="button" class="rentify-action rentify-action--primary" data-bs-toggle="modal"
                                                    data-bs-target="#returnRequestModal" data-reset
                                                    data-fill="{{ json_encode(['loan_id' => $loan->id, 'name' => $loan->tool->name]) }}">
                                                    Kembalikan
                                                </button>
                                            @endif

                                            {{-- Admin: ubah & hapus --}}
                                            @if ($isAdmin)
                                                <a href="{{ route('loans.edit', $loan) }}" class="rentify-action rentify-action--icon"
                                                    aria-label="Ubah peminjaman" title="Ubah">
                                                    <span class="material-icons-outlined" aria-hidden="true">edit</span>
                                                </a>
                                                <button type="button" class="rentify-action rentify-action--icon rentify-action--danger"
                                                    data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                    data-action="{{ route('loans.destroy', $loan) }}"
                                                    aria-label="Hapus peminjaman" title="Hapus"
                                                    data-fill="{{ json_encode(['name' => 'peminjaman ' . $loan->tool->name . ' oleh ' . $loan->user->name]) }}">
                                                    <span class="material-icons-outlined" aria-hidden="true">delete_outline</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $isPeminjam ? 8 : 9 }}" class="text-center text-muted py-4">
                                        Belum ada data peminjaman.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($loans->hasPages())
                    <div class="mt-3">
                        {{ $loans->links('pagination.livewire-mui') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- MODAL TOLAK (admin & petugas) --}}
@if ($canProcess)
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true"
        x-data
        x-on:reject-opened.window="bootstrap.Modal.getOrCreateInstance($el).show()"
        x-on:loan-action.window="bootstrap.Modal.getOrCreateInstance($el).hide()">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rejectModalLabel">Tolak Pengajuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form wire:submit="reject">
                    <div class="modal-body">
                        <p>Tolak pengajuan
                            <strong>{{ $rejectingLoan?->tool?->name }} - {{ $rejectingLoan?->user?->name }}</strong>?
                        </p>
                        <label for="reject-note" class="form-label">Alasan (opsional)</label>
                        <textarea class="form-control @error('rejectNote') is-invalid @enderror" id="reject-note"
                            wire:model="rejectNote" rows="2" maxlength="500"></textarea>
                        @error('rejectNote')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger" wire:loading.attr="disabled"
                            wire:target="reject">Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
</div>
