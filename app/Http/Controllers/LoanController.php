<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Loan;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    /** Admin & petugas melihat semua data, peminjam hanya miliknya. */
    public function index(Request $request)
    {
        $user = auth()->user();

        $loans = Loan::with(['user', 'tool.category', 'loanReturn'])
            ->when($user->hasRole('peminjam'), fn ($q) => $q->where('user_id', $user->id))
            ->when(array_key_exists($request->status, Loan::STATUSES), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->get();

        return view('loans.index', [
            'loans' => $loans,
            'tools' => Tool::where('available_stock', '>', 0)->orderBy('name')->get(),
        ]);
    }

    // ---------- Peminjam mengajukan / admin menambah ----------

    public function store(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole('admin');

        $rules = [
            'tool_id' => ['required', 'exists:tools,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'loan_date' => array_filter(['required', 'date', $isAdmin ? null : 'after_or_equal:today']),
            'due_date' => ['required', 'date', 'after_or_equal:loan_date'],
            'note' => ['nullable', 'string', 'max:500'],
        ];

        if ($isAdmin) {
            $rules['user_id'] = ['required', Rule::exists('users', 'id')->where('role', User::ROLE_PEMINJAM)];
            $rules['status'] = ['required', Rule::in([Loan::PENDING, Loan::APPROVED, Loan::BORROWED])];
        }

        $data = $request->validate($rules);

        $loan = DB::transaction(function () use ($data, $user, $isAdmin) {
            $tool = Tool::lockForUpdate()->findOrFail($data['tool_id']);

            if ($data['quantity'] > $tool->available_stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Jumlah melebihi stok tersedia ({$tool->available_stock}).",
                ]);
            }

            $loan = Loan::create([
                'user_id' => $isAdmin ? $data['user_id'] : $user->id,
                'tool_id' => $tool->id,
                'quantity' => $data['quantity'],
                'loan_date' => $data['loan_date'],
                'due_date' => $data['due_date'],
                'status' => $isAdmin ? $data['status'] : Loan::PENDING,
                'note' => $data['note'] ?? null,
            ]);

            // Admin boleh langsung membuat peminjaman yang sudah disetujui.
            if ($loan->holdsStock()) {
                $tool->reserve($loan->quantity);
                $loan->update(['approved_by' => $user->id]);
            }

            return $loan;
        });

        ActivityLog::record('CREATE', 'Peminjaman', 'Mengajukan peminjaman ' . $this->describe($loan));

        return redirect()->route('loans.index')->with('success', 'Pengajuan peminjaman berhasil disimpan.');
    }

    // ---------- Admin: tambah / ubah / hapus ----------

    public function create()
    {
        return view('loans.form', [
            'loan' => null,
            'users' => User::where('role', User::ROLE_PEMINJAM)->orderBy('name')->get(),
            'tools' => Tool::where('available_stock', '>', 0)->orderBy('name')->get(),
        ]);
    }

    public function edit(Loan $loan)
    {
        return view('loans.form', [
            'loan' => $loan->load(['user', 'tool']),
            'users' => User::where('role', User::ROLE_PEMINJAM)->orderBy('name')->get(),
            'tools' => Tool::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Loan $loan)
    {
        $rules = [
            'loan_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:loan_date'],
            'note' => ['nullable', 'string', 'max:500'],
        ];

        // Alat, jumlah, dan peminjam hanya bisa diubah selama masih pending
        // (supaya stok yang sudah berkurang tidak menjadi tidak konsisten).
        if ($loan->status === Loan::PENDING) {
            $rules += [
                'user_id' => ['required', Rule::exists('users', 'id')->where('role', User::ROLE_PEMINJAM)],
                'tool_id' => ['required', 'exists:tools,id'],
                'quantity' => ['required', 'integer', 'min:1'],
            ];
        }

        $loan->update($request->validate($rules));
        ActivityLog::record('UPDATE', 'Peminjaman', 'Mengubah peminjaman ' . $this->describe($loan));

        return redirect()->route('loans.index')->with('success', 'Data peminjaman berhasil diperbarui.');
    }

    public function destroy(Loan $loan)
    {
        $description = $this->describe($loan);

        DB::transaction(function () use ($loan) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);

            // Peminjaman yang masih memegang stok: stok dikembalikan dulu.
            if ($loan->holdsStock()) {
                Tool::lockForUpdate()->findOrFail($loan->tool_id)->release($loan->quantity);
            }

            $loan->delete();
        });

        ActivityLog::record('DELETE', 'Peminjaman', "Menghapus peminjaman {$description}");

        return back()->with('success', 'Data peminjaman berhasil dihapus.');
    }

    // ---------- Admin / petugas: proses pengajuan ----------

    public function approve(Loan $loan)
    {
        DB::transaction(function () use ($loan) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $this->mustBe($loan, Loan::PENDING);

            // Stok dikunci & diperiksa lagi saat disetujui agar tidak melebihi ketersediaan.
            Tool::lockForUpdate()->findOrFail($loan->tool_id)->reserve($loan->quantity);

            $loan->update(['status' => Loan::APPROVED, 'approved_by' => auth()->id()]);
        });

        ActivityLog::record('APPROVE', 'Peminjaman', 'Menyetujui peminjaman ' . $this->describe($loan));

        return back()->with('success', 'Peminjaman disetujui, stok alat diperbarui.');
    }

    public function reject(Request $request, Loan $loan)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        DB::transaction(function () use ($loan, $data) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $this->mustBe($loan, Loan::PENDING);

            $loan->update([
                'status' => Loan::REJECTED,
                'approved_by' => auth()->id(),
                'note' => $data['note'] ?? $loan->note,
            ]);
        });

        ActivityLog::record('REJECT', 'Peminjaman', 'Menolak peminjaman ' . $this->describe($loan));

        return back()->with('success', 'Peminjaman ditolak.');
    }

    /** Alat yang sudah disetujui diserahkan ke peminjam -> status borrowed. */
    public function handover(Loan $loan)
    {
        DB::transaction(function () use ($loan) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $this->mustBe($loan, Loan::APPROVED);
            $loan->update(['status' => Loan::BORROWED]);
        });

        ActivityLog::record('BORROW', 'Peminjaman', 'Menyerahkan alat untuk peminjaman ' . $this->describe($loan));

        return back()->with('success', 'Alat diserahkan, status peminjaman menjadi dipinjam.');
    }

    private function mustBe(Loan $loan, string $status): void
    {
        if ($loan->status !== $status) {
            throw ValidationException::withMessages(['status' => 'Status peminjaman sudah berubah, muat ulang halaman.']);
        }
    }

    private function describe(Loan $loan): string
    {
        $loan->loadMissing(['user', 'tool']);

        return "#{$loan->id} ({$loan->tool->name} x{$loan->quantity}, {$loan->user->name})";
    }
}
