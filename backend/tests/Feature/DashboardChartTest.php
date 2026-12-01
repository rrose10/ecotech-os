<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardChartTest extends TestCase
{
    use RefreshDatabase;

    public function test_income_vs_expense_card_has_three_views_with_this_months_figures(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $bank = BankAccount::create(['account_name' => 'Main', 'type' => 'Bank', 'opening_balance' => 0, 'current_balance' => 0, 'is_active' => true]);
        $ic = IncomeCategory::create(['name' => 'Sales', 'status' => true]);
        $ec = ExpenseCategory::create(['name' => 'Rent', 'status' => true]);

        Income::create([
            'income_category_id' => $ic->id, 'bank_account_id' => $bank->id, 'title' => 'Order', 'amount_bdt' => 50000,
            'amount_usd' => 0, 'income_date' => today()->toDateString(), 'payment_method' => 'Bank', 'created_by' => $admin->id,
        ]);
        Expense::create([
            'expense_category_id' => $ec->id, 'bank_account_id' => $bank->id, 'title' => 'Rent', 'amount' => 7720,
            'expense_date' => today()->toDateString(), 'payment_method' => 'Bank', 'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Monthly')
            ->assertSee('6 months')
            ->assertSee('Yearly')
            ->assertSee('50,000.00')
            ->assertSee('7,720.00')
            ->assertDontSee('No income or expense recorded in this period');
    }

    public function test_empty_months_show_the_empty_message(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('No income or expense recorded in this period');
    }
}
