<?php

namespace Tests;

use App\Models\Category;
use App\Models\Loan;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function makeUser(string $role = 'peminjam'): User
    {
        return User::factory()->role($role)->create();
    }

    protected function makeTool(int $stock = 5): Tool
    {
        $category = Category::firstOrCreate(['name' => 'Elektronik']);

        return Tool::create([
            'category_id' => $category->id,
            'code' => 'T-' . (Tool::count() + 1),
            'name' => 'Alat ' . (Tool::count() + 1),
            'total_stock' => $stock,
            'available_stock' => $stock,
            'condition' => 'baik',
        ]);
    }

    protected function makeLoan(User $user, Tool $tool, string $status = 'pending', int $qty = 1, array $extra = []): Loan
    {
        return Loan::create($extra + [
            'user_id' => $user->id,
            'tool_id' => $tool->id,
            'quantity' => $qty,
            'loan_date' => today(),
            'due_date' => today()->addDays(3),
            'status' => $status,
        ]);
    }
}
