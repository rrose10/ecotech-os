<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Income;
use App\Models\IncomeCategory;
use App\Models\User;
use App\Support\AccountsReport;
use App\Support\SimplePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AccountsPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function tearDown(): void
    {
        File::deleteDirectory(AccountsReport::directory());
        parent::tearDown();
    }

    private function seedMonth(): void
    {
        $this->owner = User::factory()->create(['role' => 'super_admin']);
        $bank = BankAccount::create([
            'account_name' => 'Main', 'type' => 'Bank', 'opening_balance' => 1000,
            'current_balance' => 1000, 'is_active' => true,
        ]);
        $ic = IncomeCategory::create(['name' => 'Sales', 'status' => true]);
        $ec = ExpenseCategory::create(['name' => 'Rent', 'status' => true]);

        Income::create([
            'income_category_id' => $ic->id, 'bank_account_id' => $bank->id, 'title' => 'Order batch',
            'amount_bdt' => 50000, 'amount_usd' => 0, 'income_date' => '2026-10-10', 'payment_method' => 'Bank',
            'created_by' => $this->owner->id,
        ]);
        Expense::create([
            'expense_category_id' => $ec->id, 'bank_account_id' => $bank->id, 'title' => 'Office rent',
            'amount' => 12000, 'expense_date' => '2026-10-05', 'payment_method' => 'Bank',
            'created_by' => $this->owner->id,
        ]);
    }

    public function test_simple_pdf_is_a_valid_pdf_with_page_numbers(): void
    {
        $pdf = new SimplePdf('Test');
        $pdf->text(40, 60, 'Hello (world)');
        $pdf->addPage();
        $pdf->setFooter('Page {p} of {n}');
        $out = $pdf->output();

        $this->assertStringStartsWith('%PDF-1.4', $out);
        $this->assertStringContainsString('%%EOF', $out);
        $this->assertStringContainsString('/Count 2', $out);
        $this->assertStringContainsString('Page 2 of 2', $out);
    }

    public function test_admin_downloads_a_pdf_with_the_months_figures(): void
    {
        $this->seedMonth();
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        $response = $this->get('/reports/accounts-pdf?month=10&year=2026');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $body = $response->getContent();
        $this->assertStringStartsWith('%PDF', $body);
        $this->assertStringContainsString('50,000.00', $body);
        $this->assertStringContainsString('12,000.00', $body);
        $this->assertStringContainsString('38,000.00', $body);   // net result
        $this->assertStringContainsString('Office rent', $body);
    }

    public function test_command_saves_a_file_and_the_page_lists_and_serves_it(): void
    {
        $this->seedMonth();
        $this->artisan('reports:monthly', ['--month' => 10, '--year' => 2026])->assertExitCode(0);

        $this->assertFileExists(AccountsReport::directory() . '/accounts-2026-10.pdf');

        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $this->get('/reports')->assertOk()->assertSee('October 2026');
        $this->get('/reports/accounts-pdf/saved/accounts-2026-10.pdf')->assertOk();
    }

    public function test_save_all_starts_from_the_first_entry(): void
    {
        $this->seedMonth();
        $this->artisan('reports:monthly', ['--all' => true])->assertExitCode(0);

        $this->assertFileExists(AccountsReport::directory() . '/accounts-2026-10.pdf');
    }

    public function test_saved_download_rejects_bad_file_names_and_team_members(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $this->get('/reports/accounts-pdf/saved/..%2F.env')->assertNotFound();
        $this->get('/reports/accounts-pdf/saved/secret.pdf')->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'employee']));
        $this->assertNotSame(200, $this->get('/reports/accounts-pdf?month=10&year=2026')->getStatusCode());
    }

    public function test_all_time_pdf_adds_up_every_month(): void
    {
        $this->seedMonth();
        $bank = BankAccount::first();
        Income::create([
            'income_category_id' => IncomeCategory::first()->id, 'bank_account_id' => $bank->id, 'title' => 'Later order',
            'amount_bdt' => 20000, 'amount_usd' => 0, 'income_date' => '2026-09-02', 'payment_method' => 'Bank',
            'created_by' => $this->owner->id,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        $response = $this->get('/reports/accounts-pdf?all=1');

        $response->assertOk();
        $body = $response->getContent();
        $this->assertStringContainsString('70,000.00', $body);   // 50,000 + 20,000 income
        $this->assertStringContainsString('58,000.00', $body);   // net after 12,000 expense
        $this->assertStringContainsString('September 2026', $body);
        $this->assertStringContainsString('October 2026', $body);
    }

    public function test_saved_all_time_file_is_listed_and_served(): void
    {
        $this->seedMonth();
        $this->artisan('reports:monthly', ['--all' => true])->assertExitCode(0);

        $this->assertFileExists(AccountsReport::directory() . '/accounts-all-time.pdf');

        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        $this->get('/reports')->assertOk()->assertSee('All time');
        $this->get('/reports/accounts-pdf/saved/accounts-all-time.pdf')->assertOk();
    }

    public function test_monthly_command_saves_month_year_and_all_time_and_keeps_old_files(): void
    {
        $this->seedMonth();
        $this->artisan('reports:monthly')->assertExitCode(0);

        $dir = AccountsReport::directory();
        $this->assertFileExists($dir . '/accounts-2026-10.pdf');
        $this->assertFileExists($dir . '/accounts-year-2026.pdf');
        $this->assertFileExists($dir . '/accounts-all-time.pdf');

        file_put_contents($dir . '/accounts-2026-10.pdf', 'MARKER');
        AccountsReport::saveAll(false);
        $this->assertSame('MARKER', file_get_contents($dir . '/accounts-2026-10.pdf'));   // not overwritten
    }

    public function test_yearly_pdf_covers_only_that_year(): void
    {
        $this->seedMonth();
        $bank = BankAccount::first();
        Income::create([
            'income_category_id' => IncomeCategory::first()->id, 'bank_account_id' => $bank->id, 'title' => 'Old year order',
            'amount_bdt' => 99000, 'amount_usd' => 0, 'income_date' => '2025-06-01', 'payment_method' => 'Bank',
            'created_by' => $this->owner->id,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        $body = $this->get('/reports/accounts-pdf?yearly=1&year=2026')->assertOk()->getContent();

        $this->assertStringContainsString('Yearly Accounts', $body);
        $this->assertStringContainsString('50,000.00', $body);
        $this->assertStringNotContainsString('99,000.00', $body);

        $this->artisan('reports:monthly')->assertExitCode(0);
        $this->get('/reports')->assertOk()->assertSee('Year 2026');
        $this->get('/reports/accounts-pdf/saved/accounts-year-2026.pdf')->assertOk();
    }

    public function test_monthly_save_tells_super_admins_privately_not_the_group(): void
    {
        \Illuminate\Support\Facades\Http::fake(['api.telegram.org/*' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => []])]);
        \App\Models\Setting::flush();
        \App\Models\Setting::put(\App\Support\Telegram::TOKEN, 'TOKEN123');
        \App\Models\Setting::put(\App\Support\Telegram::GROUP, '-100999');

        $this->seedMonth();
        $this->owner->forceFill(['telegram_chat_id' => '777'])->save();
        User::factory()->create(['role' => 'super_admin']);                       // not connected: gets nothing
        User::factory()->create(['role' => 'employee', 'telegram_chat_id' => '888']);   // team member: gets nothing

        $this->artisan('reports:monthly --month=10 --year=2026')->assertExitCode(0);

        // one text message + the PDFs, all to the connected Super Admin only
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), '/sendMessage')
            && $r['chat_id'] == '777' && str_contains($r['text'], 'October 2026'));
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), '/sendDocument'));
        \Illuminate\Support\Facades\Http::assertNotSent(fn ($r) => in_array((string) ($r['chat_id'] ?? ''), ['888', '-100999'], true));
    }

    public function test_report_messages_go_to_the_people_picked_in_settings(): void
    {
        \Illuminate\Support\Facades\Http::fake(['api.telegram.org/*' => \Illuminate\Support\Facades\Http::response(['ok' => true, 'result' => []])]);
        \App\Models\Setting::flush();
        \App\Models\Setting::put(\App\Support\Telegram::TOKEN, 'TOKEN123');

        $this->seedMonth();
        $this->owner->forceFill(['telegram_chat_id' => '777'])->save();
        $picked = User::factory()->create(['role' => 'employee', 'telegram_chat_id' => '888']);

        $this->actingAs($this->owner)->put('/settings', [
            'company_name' => 'EcoTech', 'report_users_shown' => 1, 'report_users' => [$picked->id],
        ])->assertSessionHasNoErrors();

        $this->artisan('reports:monthly --month=10 --year=2026')->assertExitCode(0);

        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => str_contains($r->url(), '/sendMessage') && $r['chat_id'] == '888');
        \Illuminate\Support\Facades\Http::assertNotSent(fn ($r) => (string) ($r['chat_id'] ?? '') === '777');
    }
}
