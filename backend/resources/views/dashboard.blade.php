@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')

<div class="space-y-8">

    @include('partials.celebrations')

    @include('partials.payment-alerts')

    <!-- Finance Summary -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">

        <x-kpi label="Today's Expense" icon="down" tone="red">
            <p class="eco-kpi-value">৳{{ number_format($todayExpense, 2) }}</p>
        </x-kpi>

        <x-kpi label="This Month Expense" icon="down" tone="orange">
            <p class="eco-kpi-value">৳{{ number_format($thisMonthExpense, 2) }}</p>
        </x-kpi>

        <x-kpi label="Today's Income" icon="up" tone="green">
            <p class="eco-kpi-value">৳{{ number_format($todayIncomeBDT, 2) }}</p>
            <p class="eco-kpi-sub">${{ number_format($todayIncomeUSD, 2) }}</p>
        </x-kpi>

        <x-kpi label="This Month Income" icon="up" tone="blue">
            <p class="eco-kpi-value">৳{{ number_format($thisMonthIncomeBDT, 2) }}</p>
            <p class="eco-kpi-sub">${{ number_format($thisMonthIncomeUSD, 2) }}</p>
        </x-kpi>

    </div>

    <!-- Team numbers -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6">

        <x-kpi solid label="Team" icon="users" tone="blue">
            <p class="eco-kpi-big">{{ $employees }}</p>
        </x-kpi>

        <x-kpi solid label="Departments" icon="building" tone="green">
            <p class="eco-kpi-big">{{ $departments }}</p>
        </x-kpi>

        <x-kpi solid label="Present Today" icon="check" tone="emerald">
            <p class="eco-kpi-big">{{ $presentToday }}</p>
        </x-kpi>

        <x-kpi solid label="Absent Today" icon="cross" tone="red">
            <p class="eco-kpi-big">{{ $absentToday }}</p>
        </x-kpi>

        <x-kpi solid label="Pending Leaves" icon="calendar" tone="amber">
            <p class="eco-kpi-big">{{ $pendingLeaves }}</p>
        </x-kpi>

    </div>

    <!-- Row 1 -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        <!-- Recent Team Members -->
        <div class="rounded-xl bg-white shadow-lg">

            <div class="border-b px-6 py-4">
                <h2 class="eco-card-title text-xl font-bold">
                    <x-icon name="users" />
                    <span>Recent Team Members</span>
                </h2>
            </div>

            <div class="divide-y">

                @forelse($recentEmployees as $employee)

                    <div class="flex items-center justify-between px-6 py-4">

                        <div>

                            <p class="font-semibold text-gray-800">
                                {{ $employee->name }}
                            </p>

                            <p class="text-sm text-gray-500">
                                {{ $employee->department->name ?? 'No Department' }}
                            </p>

                        </div>

                        <div class="text-sm text-gray-500">
                            {{ $employee->joining_date?->format('d M Y') }}
                        </div>

                    </div>

                @empty

                    <div class="p-6 text-center text-gray-500">
                        No team members found.
                    </div>

                @endforelse

            </div>

        </div>

        <!-- Pending Leave -->
        <div class="rounded-xl bg-white shadow-lg">

            <div class="border-b px-6 py-4">
                <h2 class="eco-card-title text-xl font-bold">
                    <x-icon name="note" />
                    <span>Pending Leave Requests</span>
                </h2>
            </div>

            <div class="divide-y">

                @forelse($recentLeaves as $leave)

                    <div class="flex items-center justify-between px-6 py-4">

                        <div>

                            <p class="font-semibold">
                                {{ $leave->employee->name }}
                            </p>

                            <p class="text-sm text-gray-500">
                                {{ $leave->leaveType->name }}
                            </p>

                        </div>

                        <span class="rounded-full bg-yellow-100 px-3 py-1 text-sm text-yellow-700">
                            Pending
                        </span>

                    </div>

                @empty

                    <div class="p-6 text-center text-gray-500">
                        No pending leave requests.
                    </div>

                @endforelse

            </div>

        </div>

    </div>    @include('partials.finance-chart')

    <!-- Row 2 -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        <!-- Upcoming Birthdays -->
        <div class="rounded-xl bg-white shadow-lg">

            <div class="border-b px-6 py-4">
                <h2 class="eco-card-title text-xl font-bold">
                    <x-icon name="gift" />
                    <span>Upcoming Birthdays</span>
                </h2>
            </div>

            <div class="divide-y">

                @forelse($upcomingBirthdays as $employee)

                    <div class="flex items-center justify-between px-6 py-4">

                        <div>

                            <p class="font-semibold text-gray-800">
                                {{ $employee->name }}
                            </p>

                            <p class="text-sm text-gray-500">
                                {{ $employee->department->name ?? 'No Department' }}
                            </p>

                        </div>

                        <span class="text-sm text-gray-500">
                            {{ \Carbon\Carbon::parse($employee->date_of_birth)->format('d M') }}
                        </span>

                    </div>

                @empty

                    <div class="p-6 text-center text-gray-500">
                        No upcoming birthdays.
                    </div>

                @endforelse

            </div>

        </div>

        <!-- Quick Actions -->
        <div class="rounded-xl bg-white shadow-lg">

            <div class="border-b px-6 py-4">
                <h2 class="eco-card-title text-xl font-bold">
                    <x-icon name="bolt" />
                    <span>Quick Actions</span>
                </h2>
            </div>

            <div class="grid grid-cols-2 gap-4 p-6">

                <a href="{{ route('employees.create') }}"
                    class="rounded-lg bg-blue-600 p-4 text-center font-semibold text-white hover:bg-blue-700 transition">
                    <x-icon name="users" class="mx-auto mb-1 h-6 w-6" /><br>
                    Add Team Member
                </a>

                <a href="{{ route('departments.create') }}"
                    class="rounded-lg bg-green-600 p-4 text-center font-semibold text-white hover:bg-green-700 transition">
                    <x-icon name="building" class="mx-auto mb-1 h-6 w-6" /><br>
                    Add Department
                </a>

                <a href="{{ route('attendances.create') }}"
                    class="rounded-lg bg-purple-600 p-4 text-center font-semibold text-white hover:bg-purple-700 transition">
                    <x-icon name="clock" class="mx-auto mb-1 h-6 w-6" /><br>
                    Attendance
                </a>

                <a href="{{ route('leaves.create') }}"
                    class="rounded-lg bg-amber-500 p-4 text-center font-semibold text-white hover:bg-amber-600 transition">
                    <x-icon name="note" class="mx-auto mb-1 h-6 w-6" /><br>
                    Apply Leave
                </a>

            </div>

        </div>

    </div>

    <!-- Welcome -->
    <div class="rounded-xl bg-gradient-to-r from-blue-600 to-indigo-700 text-white shadow-lg p-8">

        <h2 class="text-3xl font-bold">
            Welcome to EcoTech OS 👋
        </h2>

        <p class="mt-3 text-blue-100 max-w-3xl">
            Manage your team, departments, attendance and leave requests
            from one centralized dashboard. More powerful modules like Payroll,
            Expenses, Income, Assets, Inventory and Reports will be integrated
            soon.
        </p>

    </div>

</div>

@endsection