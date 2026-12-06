{{-- Modal konfirmasi hapus. Tombol hapus cukup memakai:
     data-bs-toggle="modal" data-bs-target="#deleteModal" data-action="{url}" data-fill='{"name":"..."}' --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true"
    x-data="modalForm">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body">
                    Apakah kamu yakin ingin menghapus <strong data-fill-text="name"></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>
