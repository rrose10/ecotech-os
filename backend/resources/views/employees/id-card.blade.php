<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ID Card{{ $employees->count() === 1 ? ' - '.$employees->first()->name : 's' }}</title>
    <style>
        :root { --teal: #0b7a78; --teal-2: #12957f; --jade: #34d3a3; --ink: #0d2b2c; --muted: #5a7274; }
        * { box-sizing: border-box; margin: 0; }
        body { font-family: "Inter", "Segoe UI", system-ui, sans-serif; background: #e9eef0; color: var(--ink);
               -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        .bar { position: sticky; top: 0; z-index: 5; display: flex; gap: 12px; align-items: center; justify-content: space-between;
               padding: 12px 20px; background: #fff; border-bottom: 1px solid #d8e1e3; }
        .bar h1 { font-size: 16px; }
        .bar small { color: var(--muted); }
        .btn { border: 0; border-radius: 8px; padding: 9px 16px; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-primary { background: var(--teal-2); color: #fff; }
        .btn-light { background: #eef3f4; color: var(--ink); }

        .sheet { display: flex; flex-wrap: wrap; gap: 18px 28px; padding: 24px; justify-content: center; }
        .pair { display: flex; gap: 10px; break-inside: avoid; page-break-inside: avoid; }

        /* CR80 size (54 x 85.6 mm), portrait */
        .card { width: 54mm; height: 85.6mm; border-radius: 3.5mm; overflow: hidden; position: relative; background: #fff;
                box-shadow: 0 6px 18px -8px rgba(13, 43, 44, .45); border: .2mm solid #cfdadc; }

        /* front */
        .top { height: 30mm; padding: 4mm 4mm 0; color: #fff; position: relative;
               background: linear-gradient(135deg, var(--teal) 0%, var(--teal-2) 70%, var(--jade) 130%); }
        .brand { display: flex; align-items: center; gap: 2mm; }
        .brand img { height: 7mm; width: 7mm; object-fit: contain; background: #fff; border-radius: 1.6mm; padding: .6mm; }
        .brand b { font-size: 3.3mm; letter-spacing: .01em; line-height: 1.1; }
        .brand span { display: block; font-size: 2.1mm; opacity: .8; font-weight: 500; }
        .photo { position: absolute; left: 50%; top: 15mm; transform: translateX(-50%); width: 24mm; height: 24mm; border-radius: 50%;
                 border: 1.2mm solid #fff; background: #dbe8e8; overflow: hidden; display: flex; align-items: center; justify-content: center;
                 font-size: 9mm; font-weight: 800; color: var(--teal); box-shadow: 0 2px 8px rgba(0,0,0,.18); }
        .photo img { width: 100%; height: 100%; object-fit: cover; }
        .who { padding: 14mm 3mm 0; text-align: center; }
        .who h2 { font-size: 4.2mm; line-height: 1.15; font-weight: 800; letter-spacing: -.01em; }
        .who .role { margin-top: 1mm; font-size: 2.9mm; color: var(--muted); font-weight: 600; }
        .who .dept { display: inline-block; margin-top: 1.6mm; padding: .7mm 2.4mm; border-radius: 99px; font-size: 2.5mm; font-weight: 700;
                     background: rgba(18, 149, 127, .13); color: var(--teal); }
        .idno { position: absolute; left: 0; right: 0; bottom: 0; padding: 2.4mm 3mm; text-align: center; background: var(--ink); color: #fff; }
        .idno small { display: block; font-size: 2mm; opacity: .7; letter-spacing: .08em; }
        .idno b { font-size: 4mm; letter-spacing: .06em; font-variant-numeric: tabular-nums; }
        .idno::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: .9mm; background: var(--jade); }

        /* back */
        .back { padding: 5mm 4.5mm; display: flex; flex-direction: column; }
        .back h3 { font-size: 3.2mm; margin-bottom: 3mm; padding-bottom: 1.6mm; border-bottom: .3mm solid var(--jade); }
        .row { margin-bottom: 2.4mm; }
        .row small { display: block; font-size: 2.1mm; color: var(--muted); font-weight: 600; }
        .row b { font-size: 3mm; font-weight: 700; word-break: break-word; font-variant-numeric: tabular-nums; }
        .blood { display: inline-block; min-width: 8mm; text-align: center; padding: .4mm 1.8mm; border-radius: 1.4mm; background: #c62828; color: #fff; }
        .grow { flex: 1; }
        .sign { border-top: .25mm solid var(--ink); padding-top: 1mm; font-size: 2.2mm; text-align: center; color: var(--muted); margin: 0 4mm 3mm; }
        .return { font-size: 2.1mm; color: var(--muted); text-align: center; line-height: 1.35; }
        .return b { color: var(--ink); }

        @media print {
            @page { size: A4; margin: 10mm; }
            body { background: #fff; }
            .bar { display: none; }
            .sheet { padding: 0; gap: 8mm 6mm; justify-content: flex-start; }
            .card { box-shadow: none; border: .2mm solid #b9c7c9; }
        }
    </style>
</head>
<body>

<div class="bar">
    <div>
        <h1>ID Card{{ $employees->count() === 1 ? '' : 's' }}
            <small>&middot; {{ $employees->count() }} {{ \Illuminate\Support\Str::plural('card', $employees->count()) }}, made from each profile</small></h1>
    </div>
    <div style="display:flex; gap:8px">
        <a class="btn btn-light" href="{{ $employees->count() === 1 ? route('employees.show', $employees->first()) : route('employees.index') }}">Back</a>
        <button class="btn btn-primary" onclick="window.print()">Print</button>
    </div>
</div>

<div class="sheet">
@forelse($employees as $employee)
    <div class="pair">

        {{-- Front --}}
        <div class="card">
            <div class="top">
                <div class="brand">
                    <img src="{{ asset('images/ecotech-mark.png') }}" alt="">
                    <div><b>{{ $company['name'] }}</b><span>Team member</span></div>
                </div>
            </div>
            <div class="photo">
                @if($employee->photo)
                    <img src="{{ asset('storage/'.$employee->photo) }}" alt="{{ $employee->name }}">
                @else
                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($employee->name, 0, 1)) }}
                @endif
            </div>
            <div class="who">
                <h2>{{ $employee->name }}</h2>
                <p class="role">{{ $employee->designation }}</p>
                @if($employee->department)
                    <span class="dept">{{ $employee->department->name }}</span>
                @endif
            </div>
            <div class="idno"><small>MEMBER ID</small><b>{{ $employee->employee_id }}</b></div>
        </div>

        {{-- Back --}}
        <div class="card back">
            <h3>{{ $employee->name }}</h3>

            @if($employee->phone)
                <div class="row"><small>Phone</small><b>{{ $employee->phone }}</b></div>
            @endif
            @if($employee->blood_group)
                <div class="row"><small>Blood group</small><b class="blood">{{ $employee->blood_group }}</b></div>
            @endif
            @if($employee->emergency_contact)
                <div class="row"><small>Emergency contact</small><b>{{ $employee->emergency_contact }}</b></div>
            @endif
            @if($employee->joining_date)
                <div class="row"><small>Joined</small><b>{{ $employee->joining_date->format('d M Y') }}</b></div>
            @endif

            <div class="grow"></div>
            <div class="sign">Authorized signature</div>
            <p class="return">If found, please return to<br><b>{{ $company['name'] }}</b>
                @if($company['phone'])<br>{{ $company['phone'] }}@endif
                @if($company['email'])<br>{{ $company['email'] }}@endif
            </p>
        </div>

    </div>
@empty
    <p style="padding:40px; color:#5a7274">No team members to print.</p>
@endforelse
</div>

</body>
</html>
