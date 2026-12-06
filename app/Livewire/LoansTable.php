<?php

namespace App\Livewire;

use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class LoansTable extends Component
{
    use WithPagination;

    public string $search = '';

    public string $status = '';

    public ?string $feedback = null;

    public string $feedbackType = 'success';

    public ?int $rejectingId = null;

    public string $rejectNote = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => ''],
    ];

    public function mount(): void
    {
        $requested = request('status');

        if (is_string($requested) && array_key_exists($requested, Loan::STATUSES)) {
            $this->status = $requested;
        }
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
            $this->feedback = null;
        }
    }

    public function approve(int $loanId, LoanService $loans): void
    {
        $this->ensureCanProcess();

        try {
            $loans->approve(Loan::findOrFail($loanId), auth()->user());
            $this->notify('Peminjaman disetujui, stok alat diperbarui.');
        } catch (ValidationException $e) {
            $this->notifyError($e);
        }
    }

    public function handover(int $loanId, LoanService $loans): void
    {
        $this->ensureCanProcess();

        try {
            $loans->handover(Loan::findOrFail($loanId), auth()->user());
            $this->notify('Alat diserahkan, status peminjaman menjadi dipinjam.');
        } catch (ValidationException $e) {
            $this->notifyError($e);
        }
    }

    public function startReject(int $loanId): void
    {
        $this->ensureCanProcess();

        $this->rejectingId = $loanId;
        $this->rejectNote = '';
        $this->dispatch('reject-opened');
    }

    public function reject(LoanService $loans): void
    {
        $this->ensureCanProcess();

        $this->validate(['rejectNote' => ['nullable', 'string', 'max:500']]);

        try {
            $loans->reject(
                Loan::findOrFail($this->rejectingId),
                $this->rejectNote !== '' ? $this->rejectNote : null,
                auth()->user()
            );

            $this->reset('rejectingId', 'rejectNote');
            $this->notify('Peminjaman ditolak.');
            $this->dispatch('loan-action');
        } catch (ValidationException $e) {
            $this->notifyError($e);
        }
    }

    public function render()
    {
        $user = auth()->user();
        $isPeminjam = $user->hasRole('peminjam');
        $isAdmin = $user->hasRole('admin');
        $canProcess = $user->hasRole('admin') || $user->hasRole('petugas');

        $loans = Loan::with(['user', 'tool.category', 'loanReturn'])
            ->when($isPeminjam, fn ($q) => $q->where('user_id', $user->id))
            ->when(
                $this->status !== '' && array_key_exists($this->status, Loan::STATUSES),
                fn ($q) => $q->where('status', $this->status)
            )
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';

                $q->where(function ($q) use ($term) {
                    $q->whereHas('user', fn ($q) => $q->where('name', 'like', $term))
                        ->orWhereHas('tool', function ($q) use ($term) {
                            $q->where('name', 'like', $term)->orWhere('code', 'like', $term);
                        });
                });
            })
            ->latest('id')
            ->paginate(10);

        return view('livewire.loans-table', [
            'loans' => $loans,
            'isAdmin' => $isAdmin,
            'isPeminjam' => $isPeminjam,
            'canProcess' => $canProcess,
            'rejectingLoan' => $this->rejectingId
                ? Loan::with(['tool', 'user'])->find($this->rejectingId)
                : null,
        ]);
    }

    private function ensureCanProcess(): void
    {
        $user = auth()->user();

        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('petugas')), 403);
    }

    private function notify(string $message): void
    {
        $this->feedback = $message;
        $this->feedbackType = 'success';
    }

    private function notifyError(ValidationException $e): void
    {
        $this->feedback = collect($e->errors())->flatten()->first();
        $this->feedbackType = 'danger';
    }
}
