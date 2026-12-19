<form method="GET" class="bg-white p-3 rounded shadow mb-4 flex flex-wrap gap-3 items-end text-sm">
    <div>
        <label for="report_from" class="block text-xs text-gray-500">Dari</label>
        <input id="report_from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="border-gray-300 rounded px-2 py-1">
    </div>
    <div>
        <label for="report_to" class="block text-xs text-gray-500">Sampai</label>
        <input id="report_to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="border-gray-300 rounded px-2 py-1">
    </div>
    @if($isOwner && $branches->isNotEmpty())
        <div>
            <label for="report_branch_id" class="block text-xs text-gray-500">Cabang</label>
            <select id="report_branch_id" name="branch_id" class="border-gray-300 rounded px-2 py-1">
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <button class="bg-slate-700 text-white px-3 py-1 rounded">Terapkan</button>
    <a href="{{ url()->current() }}" class="text-xs text-gray-500 underline self-center">Reset</a>
</form>
@if($branchName)
    <p class="text-xs text-gray-500 -mt-2 mb-4">Cabang: {{ $branchName }}</p>
@endif
