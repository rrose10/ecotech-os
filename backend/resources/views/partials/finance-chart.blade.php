@php
    $charts = $financeCharts ?? [];
    $first = array_key_first($charts);
@endphp

<div class="rounded-xl bg-white shadow-lg" id="finance-chart">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b px-6 py-4">
        <h2 class="text-xl font-bold">Income vs expense</h2>
        <div class="flex flex-wrap items-center gap-4 text-sm">
            <div class="inline-flex rounded-lg border border-slate-300 p-0.5" role="tablist">
                @foreach($charts as $key => $c)
                    <button type="button" data-chart-tab="{{ $key }}"
                            class="finance-tab rounded-md px-3 py-1 text-sm font-semibold {{ $key === $first ? 'bg-blue-600 text-white' : 'text-gray-600' }}">{{ $c['title'] }}</button>
                @endforeach
            </div>
            <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-sm bg-emerald-500"></span> Income (BDT)</span>
            <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-sm bg-rose-500"></span> Expense</span>
        </div>
    </div>

    @foreach($charts as $key => $c)
        @php
            $rows = $c['rows'];
            $max = max(1, collect($rows)->flatMap(fn ($m) => [$m['income'], $m['expense']])->max() ?? 1);
            $hasData = collect($rows)->contains(fn ($m) => $m['income'] > 0 || $m['expense'] > 0);
            $incomeTotal = collect($rows)->sum('income');
            $expenseTotal = collect($rows)->sum('expense');
            $dense = count($rows) > 12;
        @endphp
        <div data-chart-panel="{{ $key }}" class="{{ $key === $first ? '' : 'hidden' }}">
            <div class="flex flex-wrap items-center justify-between gap-2 px-6 pt-4 text-sm">
                <span class="font-semibold">{{ $c['sub'] }}</span>
                <span>
                    <span class="text-emerald-600">Income ৳{{ number_format($incomeTotal, 2) }}</span>
                    <span class="mx-1 text-gray-400">·</span>
                    <span class="text-rose-600">Expense ৳{{ number_format($expenseTotal, 2) }}</span>
                    <span class="mx-1 text-gray-400">·</span>
                    <span class="font-semibold {{ $incomeTotal - $expenseTotal < 0 ? 'text-rose-600' : 'text-emerald-600' }}">Net ৳{{ number_format($incomeTotal - $expenseTotal, 2) }}</span>
                </span>
            </div>

            @if($hasData)
                <div class="px-4 pb-5 pt-4 sm:px-6">
                    <div class="flex h-56 items-end {{ $dense ? 'gap-0.5' : 'gap-2 sm:gap-4' }}">
                        @foreach($rows as $m)
                            <div class="flex h-full min-w-0 flex-1 flex-col justify-end">
                                <div class="flex flex-1 items-end justify-center gap-px">
                                    <div class="w-1/2 {{ $dense ? '' : 'max-w-[2.5rem]' }} rounded-t bg-emerald-500" style="height: {{ round($m['income'] / $max * 100, 1) }}%" title="{{ $m['label'] }}: Income ৳{{ number_format($m['income'], 2) }}"></div>
                                    <div class="w-1/2 {{ $dense ? '' : 'max-w-[2.5rem]' }} rounded-t bg-rose-500" style="height: {{ round($m['expense'] / $max * 100, 1) }}%" title="{{ $m['label'] }}: Expense ৳{{ number_format($m['expense'], 2) }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex {{ $dense ? 'gap-0.5' : 'gap-2 sm:gap-4' }}">
                        @foreach($rows as $m)
                            <div class="min-w-0 flex-1 text-center">
                                <p class="{{ $dense ? 'text-[10px]' : 'text-xs' }} font-semibold">{{ $m['label'] }}</p>
                                @unless($dense)
                                    <p class="truncate text-[11px] text-emerald-600">{{ number_format($m['income']) }}</p>
                                    <p class="truncate text-[11px] text-rose-600">{{ number_format($m['expense']) }}</p>
                                @endunless
                            </div>
                        @endforeach
                    </div>
                    @if($dense)
                        <p class="mt-2 text-center text-xs text-gray-500">Hover a bar to see that day's amount.</p>
                    @endif
                </div>
            @else
                <p class="p-6 text-center text-gray-500">No income or expense recorded in this period.</p>
            @endif
        </div>
    @endforeach
</div>

<script>
    (function () {
        var box = document.getElementById('finance-chart');
        if (!box) return;
        box.querySelectorAll('[data-chart-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var key = btn.getAttribute('data-chart-tab');
                box.querySelectorAll('[data-chart-panel]').forEach(function (p) {
                    p.classList.toggle('hidden', p.getAttribute('data-chart-panel') !== key);
                });
                box.querySelectorAll('[data-chart-tab]').forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('bg-blue-600', on);
                    b.classList.toggle('text-white', on);
                    b.classList.toggle('text-gray-600', !on);
                });
            });
        });
    })();
</script>
