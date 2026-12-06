{{-- Modal pengajuan peminjaman (peminjam). Butuh variabel $requestTools. --}}
@php
    $stockMap = $requestTools->mapWithKeys(fn ($tool) => [$tool->id => $tool->available_stock]);
@endphp

<div class="modal fade" id="loanRequestModal" tabindex="-1" aria-labelledby="loanRequestModalLabel" aria-hidden="true"
    x-data="modalForm">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="loanRequestModalLabel">Ajukan Peminjaman</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST" action="{{ route('loans.store') }}"
                x-data="loanRequestForm({ stocks: @js($stockMap), quantity: 1, loanDate: @js(today()->toDateString()), dueDate: @js(today()->addDays(7)->toDateString()) })">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="req-tool" class="form-label">Alat <span class="text-danger">*</span></label>
                        <select class="form-select" id="req-tool" name="tool_id" x-model="toolId" required>
                            <option value="">Pilih Alat</option>
                            @foreach ($requestTools as $tool)
                                <option value="{{ $tool->id }}">{{ $tool->name }} (tersedia {{ $tool->available_stock }})</option>
                            @endforeach
                        </select>
                        <div class="form-text">Hanya alat yang stoknya tersedia yang dapat dipilih.</div>
                        <div class="form-text text-success" x-show="hasTool" x-cloak>
                            Stok tersedia saat ini: <strong x-text="maxStock"></strong> unit.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="req-quantity" class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="req-quantity" name="quantity" min="1"
                            x-model.number="quantity" :max="hasTool ? maxStock : null" required>
                        <div class="form-text text-danger" x-show="overStock" x-cloak>
                            Jumlah melebihi stok tersedia (<span x-text="maxStock"></span> unit).
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="req-loan-date" class="form-label">Tanggal Peminjaman <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="req-loan-date" name="loan_date"
                                x-model="loanDate" min="{{ today()->toDateString() }}"
                                value="{{ today()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="req-due-date" class="form-label">Rencana Pengembalian <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="req-due-date" name="due_date"
                                x-model="dueDate" :min="loanDate || null"
                                value="{{ today()->addDays(7)->toDateString() }}" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="req-note" class="form-label">Keperluan / Catatan</label>
                        <textarea class="form-control" id="req-note" name="note" rows="2" maxlength="500"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="overStock">Ajukan</button>
                </div>
            </form>
        </div>
    </div>
</div>
