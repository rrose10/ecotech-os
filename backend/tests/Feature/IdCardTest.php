<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdCardTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $name, string $code, bool $active = true): Employee
    {
        $dept = Department::first() ?? Department::create(['name' => 'Design', 'code' => 'DSN']);

        return Employee::create([
            'department_id' => $dept->id,
            'employee_id' => $code,
            'name' => $name,
            'email' => strtolower($code) . '@example.com',
            'phone' => '01700000000',
            'designation' => 'Designer',
            'salary' => 1000,
            'joining_date' => '2025-01-15',
            'blood_group' => 'A+',
            'gender' => 'Male',
            'status' => $active,
        ]);
    }

    public function test_admin_sees_one_id_card_made_from_the_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $emp = $this->member('Rafi Ahmed', 'EMP900');

        $this->actingAs($admin)
            ->get(route('employees.id-card', $emp))
            ->assertOk()
            ->assertSee('Rafi Ahmed')
            ->assertSee('EMP900')
            ->assertSee('Designer')
            ->assertSee('A+')
            ->assertSee('the.ecotech.designers@gmail.com');
    }

    public function test_sheet_has_every_active_member_and_skips_inactive(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->member('Active One', 'EMP901');
        $this->member('Gone Person', 'EMP902', false);

        $this->actingAs($admin)
            ->get(route('employees.id-cards'))
            ->assertOk()
            ->assertSee('Active One')
            ->assertDontSee('Gone Person');
    }

    public function test_team_members_cannot_open_id_cards(): void
    {
        $user = User::factory()->create(['role' => 'employee']);
        $emp = $this->member('Someone', 'EMP903');

        $this->assertNotSame(200, $this->actingAs($user)->get(route('employees.id-card', $emp))->getStatusCode());
        $this->assertNotSame(200, $this->actingAs($user)->get(route('employees.id-cards'))->getStatusCode());
    }
}
