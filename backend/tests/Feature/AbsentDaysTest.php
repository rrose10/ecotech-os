<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsentDaysTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function member(): Employee
    {
        $dept = Department::first() ?? Department::create(['name' => 'Design', 'code' => 'DSN']);

        return Employee::create([
            'department_id' => $dept->id,
            'employee_id' => 'EMP700',
            'name' => 'Abs Tester',
            'email' => 'abs@example.com',
            'designation' => 'Designer',
            'joining_date' => '2026-01-01',
            'gender' => 'Male',
            'status' => true,
        ]);
    }

    private function present(Employee $e, string $date, string $status = 'Present'): void
    {
        Attendance::create([
            'employee_id' => $e->id,
            'attendance_date' => $date,
            'status' => $status,
            'shift' => 'Night',
        ]);
    }

    private function december(): array
    {
        return [Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31')];
    }

    public function test_missing_days_are_absent_but_friday_is_the_weekly_off_day(): void
    {
        // Thursday 10 Dec, 10:00 AM: shifts up to 9 Dec are finished.
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $e = $this->member();

        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-06', '2026-12-07', '2026-12-08'] as $d) {
            $this->present($e, $d);
        }
        // Missing: Sat 5 Dec and Wed 9 Dec. Friday 4 Dec is off and must not count.

        [$from, $to] = $this->december();
        $this->assertSame(2, Attendance::absentDays($e, $from, $to));
    }

    public function test_approved_leave_is_not_absent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $e = $this->member();
        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-06', '2026-12-07', '2026-12-08'] as $d) {
            $this->present($e, $d);
        }
        $type = LeaveType::create(['name' => 'Casual', 'days_per_year' => 10, 'is_paid' => true, 'status' => true]);
        Leave::create([
            'employee_id' => $e->id, 'leave_type_id' => $type->id,
            'from_date' => '2026-12-09', 'to_date' => '2026-12-09',
            'total_days' => 1, 'status' => 'Approved',
        ]);

        [$from, $to] = $this->december();
        $this->assertSame(1, Attendance::absentDays($e, $from, $to));
    }

    public function test_the_shift_that_is_still_running_is_not_absent_yet(): void
    {
        // Wed 9 Dec 11:00 PM: the 9 Dec night shift is running, nothing missing before it.
        Carbon::setTestNow(Carbon::parse('2026-12-09 23:00:00'));
        $e = $this->member();
        foreach (['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-05', '2026-12-06', '2026-12-07', '2026-12-08'] as $d) {
            $this->present($e, $d);
        }

        [$from, $to] = $this->december();
        $this->assertSame(0, Attendance::absentDays($e, $from, $to));
    }

    public function test_days_before_the_first_record_are_not_counted(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $e = $this->member();
        foreach (['2026-12-07', '2026-12-08', '2026-12-09'] as $d) {
            $this->present($e, $d);
        }

        [$from, $to] = $this->december();
        $this->assertSame(0, Attendance::absentDays($e, $from, $to));
    }
}
