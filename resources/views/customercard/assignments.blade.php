@extends('layouts.app', ['activePage' => 'card-assignments', 'activeButton' => 'card-assignments', 'title' => 'Zemef ERP', 'navName' => 'Ügyfelekhez rendelt kártyák'])
@section('content')
<div class="content">
    <h4>Ügyfelekhez rendelt kártyák</h4>
    @include('alerts.success')
    @include('alerts.errors')
    <form method="get" action="{{ route('customercard.assignments') }}" class="mb-3">
        <div class="row">
            <div class="col-md-2 form-group"><label for="assignment-search">Ügyfél neve, e-mail, telefon</label><input id="assignment-search" class="form-control" type="search" name="search" value="{{ request('search') }}" maxlength="255"></div>
            <div class="col-md-2 form-group"><label for="assignment-customer-status">Ügyfél státusza</label><select id="assignment-customer-status" class="form-control" name="customer_status"><option value="">Mindkettő</option><option value="active" @selected(request('customer_status') === 'active')>Aktív</option><option value="inactive" @selected(request('customer_status') === 'inactive')>Inaktív</option></select></div>
            <div class="col-md-2 form-group"><label for="assignment-card-number">Kártyaszám</label><input id="assignment-card-number" class="form-control" type="search" name="card_number" value="{{ request('card_number') }}" maxlength="13"></div>
            <div class="col-md-2 form-group"><label for="assignment-status">Kártya-hozzárendelés</label><select id="assignment-status" class="form-control" name="card"><option value="">Összes ügyfél</option><option value="none" @selected(request('card') === 'none')>Nincs kártyája</option><option value="any" @selected(request('card') === 'any')>Van kártyája</option><option value="specific" @selected(request('card') === 'specific')>Kiválasztott kártyák</option></select></div>
            <div class="col-md-2 form-group"><label for="assignment-filter-cards">Ügyfélkártyák</label><select id="assignment-filter-cards" name="card_ids[]" class="form-control" multiple>@foreach($cards as $card)<option value="{{ $card->id }}" @selected(in_array($card->id, (array)request('card_ids', [])))>{{ $card->name }}</option>@endforeach</select></div>
        </div>
        <button class="btn btn-sm btn-primary" type="submit"><i class="fa fa-search"></i> Szűrés</button>
        <a class="btn btn-sm btn-secondary" href="{{ route('customercard.assignments') }}"><i class="fa fa-times"></i> Szűrők törlése</a>
    </form>
    <form method="post" action="{{ route('customercard.assign') }}" id="bulk-card-form">
        @csrf
        @if(App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'edit'))
        <div class="row align-items-end mb-3">
            <div class="col-md-2 form-group"><label for="bulk-cards">Hozzárendelendő kártyatípus</label><select id="bulk-cards" class="form-control" name="cards[]" required><option value="">Válasszon...</option>@foreach($cards as $card)<option value="{{ $card->id }}" @selected(in_array($card->id, old('cards', [])))>{{ $card->name }}</option>@endforeach</select></div>
            <div class="col-md-6 form-group"><button class="btn btn-success" name="operation" value="attach"><i class="fa fa-plus"></i> Hozzárendelés</button><button class="btn btn-danger" name="operation" value="detach" onclick="return confirm('Eltávolítja a kiválasztott kártyákat a kijelölt ügyfelektől?')"><i class="fa fa-unlink"></i> Hozzárendelés törlése</button><button type="button" id="clear-customer-selection" class="btn btn-link" title="Kijelölés törlése" aria-label="Kijelölés törlése"><i class="fa fa-times"></i></button><span id="selected-customer-count" role="status">0 kijelölve</span></div>
        </div>
        @endif
        <div class="table-responsive">
            <table class="table table-striped table-bordered" id="card-assignment-table">
                <thead><tr><th style="width:40px"><input type="checkbox" id="select-page-customers" aria-label="Az aktuális oldal ügyfeleinek kijelölése"></th><th>Ügyfél</th><th>E-mail</th><th>Telefon</th><th>Aktuális pontszám</th><th>Következő szintig szükséges</th><th>Hozzárendelt ügyfélkártyák</th></tr></thead>
                <tbody>
                @forelse($customers as $customer)
                    <tr><td><input type="checkbox" name="customers[]" class="select-customer" value="{{ $customer->customer_id }}" aria-label="{{ $customer->name }} kijelölése" @checked(in_array($customer->customer_id, old('customers', [])))></td><td><a href="{{ route('customer.edit', $customer->customer_id) }}">{{ $customer->name }}</a></td><td>{{ $customer->email }}</td><td>{{ $customer->phone }}</td><td>{{ number_format($customer->points_balance, 0, ',', ' ') }}</td><td>{{ $customer->points_to_next_tier === null ? '-' : number_format($customer->points_to_next_tier, 0, ',', ' ') }}</td><td>@forelse($customer->customerCards->unique('id') as $card)<a href="{{ route('customercard.show', $card) }}" class="badge badge-info">{{ $card->name }}</a> @empty Nincs kártyája @endforelse</td></tr>
                @empty
                    <tr><td colspan="7">Nincs a szűrésnek megfelelő ügyfél.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </form>
    <div class="mt-3">{{ $customers->links('pagination::bootstrap-4') }}</div>
</div>
@endsection
@push('js')
<script>
$(function () {
    $('#assignment-filter-cards, #bulk-cards').select2({theme: 'bootstrap4', width: '100%'});
    $('#assignment-filter-cards').on('change', function () { if ($(this).val().length) $('#assignment-status').val('specific'); });
    const key = 'customer-card-assignment-selection-' + @json(Auth::id());
    let selection = new Set();
    try { selection = new Set(JSON.parse(sessionStorage.getItem(key) || '[]').map(String)); } catch (error) {}
    $('.select-customer').each(function () { if (this.checked) selection.add(this.value); this.checked = selection.has(this.value); });
    function updateSelection() {
        const boxes = $('.select-customer');
        const checked = boxes.filter(':checked').length;
        $('#select-page-customers').prop('checked', boxes.length > 0 && checked === boxes.length).prop('indeterminate', checked > 0 && checked < boxes.length);
        $('#selected-customer-count').text(selection.size + ' kijelölve');
        try { sessionStorage.setItem(key, JSON.stringify(Array.from(selection))); } catch (error) {}
    }
    $('#select-page-customers').on('change', function () { $('.select-customer').prop('checked', this.checked).trigger('change'); });
    $('.select-customer').on('change', function () { if (this.checked) selection.add(this.value); else selection.delete(this.value); updateSelection(); });
    $('#clear-customer-selection').on('click', function () { selection.clear(); $('.select-customer').prop('checked', false); updateSelection(); });
    $('#bulk-card-form').on('submit', function (event) {
        if (!selection.size) { event.preventDefault(); alert('Jelöljön ki legalább egy ügyfelet.'); return; }
        $(this).find('.off-page-selection').remove();
        const visible = new Set($('.select-customer').map(function () { return this.value; }).get());
        selection.forEach(function (id) { if (!visible.has(id)) $('<input>', {type: 'hidden', class: 'off-page-selection', name: 'customers[]', value: id}).appendTo('#bulk-card-form'); });
        try { sessionStorage.removeItem(key); } catch (error) {}
    });
    updateSelection();
});
</script>
@endpush