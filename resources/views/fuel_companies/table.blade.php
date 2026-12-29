@php
    $vf = static fn (string $f): bool => field_visible('fuel', $f);
    $colCount = 2;
    if ($vf('name')) $colCount++;
    if ($vf('company_contact')) $colCount++;
    if ($vf('email')) $colCount++;
    if ($vf('address')) $colCount++;
    if ($vf('status')) $colCount++;
@endphp
<table class="table" id="dataTableBuilder">
    <thead class="text-center">
        <tr id="rlHead" role="row">
            @if($vf('name'))<th>Name</th>@endif
            @if($vf('company_contact'))<th>Contact</th>@endif
            @if($vf('email'))<th>Email</th>@endif
            @if($vf('address'))<th>Address</th>@endif
            <th>Chart account</th>
            @if($vf('status'))<th>Status</th>@endif
            <th width="120px" class="nosort">Actions</th>
        </tr>
    </thead>
    <tbody id="rlBody">
        @forelse($data as $row)
      <tr class="text-center" data-id="{{ $row->id }}">
            @if($vf('name'))<td class="name text-start">
                <a href="{{ route('fuelCompanies.show', $row->id) }}">{{ $row->name }}</a>
            </td>@endif
            @if($vf('company_contact'))<td>{{ $row->company_contact }}</td>@endif
            @if($vf('email'))<td>{{ $row->email }}</td>@endif
            @if($vf('address'))<td class="text-start small">{{ \Illuminate\Support\Str::limit($row->address, 40) }}</td>@endif
            <td class="text-start small">
                @if($row->account)
                    {{ $row->account->account_code }} — {{ $row->account->name }}
                @else
                    —
                @endif
            </td>
            @if($vf('status'))<td>
                @if($row->status == 1)
                <span class="badge bg-success">Active</span>
                @else
                <span class="badge bg-danger">Inactive</span>
                @endif
            </td>@endif
            <td>
                <div class="btn-group">
                    @can('fuel_cards_companies_edit')
                    <a href="javascript:void(0);" data-action="{{ route('fuelCompanies.edit', $row->id) }}" class="btn btn-info btn-sm show-modal" data-size="lg" data-title="Update fuel company">
                        <i class="fa fa-edit"></i>
                    </a>
                    @endcan
                    @can('fuel_cards_companies_delete')
                    <a href="javascript:void(0);" onclick='confirmDelete("{{ route('fuelCompanies.delete', $row->id) }}")' class="btn btn-danger btn-sm confirm-modal" data-size="lg" data-title="Delete Item">
                        <i class="fa fa-trash"></i>
                    </a>
                    @endcan
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="{{ $colCount }}" class="rl-empty text-muted py-4"><span class="rl-empty-msg">No fuel companies found.</span></td>
        </tr>
        @endforelse
    </tbody>
</table>
@include('delete_requests._pending_table_script', ['items' => $data])
