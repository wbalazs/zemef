@php
    $selectedIds = session()->hasOldInput() ? old('customers', []) : $customers->pluck('customer_id')->all();
    $selectedCustomers = \App\Models\Customer::whereIn('customer_id', $selectedIds)->orderBy('name')->get();
@endphp
<h6>Hozzárendelt ügyfelek</h6>
<div class="table-responsive" style="max-height:360px; overflow:auto">
    <table class="table table-striped table-bordered" id="assigned-customers">
        <thead><tr><th>Név</th><th>E-mail</th><th></th></tr></thead>
        <tbody>
        @foreach($selectedCustomers as $customer)
            <tr data-id="{{ $customer->customer_id }}"><td><input type="hidden" name="customers[]" value="{{ $customer->customer_id }}">{{ $customer->name }}</td><td>{{ $customer->email }}</td><td><button type="button" class="btn btn-link btn-danger remove-customer" title="Ügyfél eltávolítása" aria-label="Ügyfél eltávolítása"><i class="fa fa-trash"></i></button></td></tr>
        @endforeach
        </tbody>
    </table>
</div>
<label for="customer-lookup">Ügyfél keresése</label>
<div class="input-group mb-2"><input id="customer-lookup" class="form-control" type="search" maxlength="255"><div class="input-group-append"><button id="find-customers" type="button" class="btn btn-primary" title="Keresés" aria-label="Keresés"><i class="fa fa-search"></i></button></div></div>
<div class="table-responsive"><table class="table table-sm" id="customer-results"><tbody></tbody></table></div>
<div class="d-flex align-items-center justify-content-between mb-3"><button id="customers-prev" type="button" class="btn btn-sm btn-link" disabled title="Előző oldal" aria-label="Előző oldal"><i class="fa fa-chevron-left"></i></button><span id="customer-result-status" role="status"></span><button id="customers-next" type="button" class="btn btn-sm btn-link" disabled title="Következő oldal" aria-label="Következő oldal"><i class="fa fa-chevron-right"></i></button></div>
@push('js')
<script>
$(function () {
    let page = 1;
    let pending = null;
    const selected = new Set($('#assigned-customers tbody tr').map(function () { return String($(this).data('id')); }).get());
    function searchCustomers() {
        if (pending) pending.abort();
        $('#customer-result-status').text('Betöltés...');
        pending = $.get(@json(route('customercard.customer-search')), { search: $('#customer-lookup').val(), page: page })
            .done(function (data) {
                const body = $('#customer-results tbody').empty();
                data.data.forEach(function (customer) {
                    const button = $('<button>', { type: 'button', class: 'btn btn-link btn-success', title: 'Ügyfél hozzáadása', 'aria-label': 'Ügyfél hozzáadása', disabled: selected.has(String(customer.customer_id)) }).append($('<i>', {class: 'fa fa-plus'}));
                    button.on('click', function () {
                        const id = String(customer.customer_id);
                        if (selected.has(id)) return;
                        selected.add(id);
                        const row = $('<tr>').attr('data-id', id);
                        row.append($('<td>').text(customer.name).append($('<input>', { type: 'hidden', name: 'customers[]', value: id })));
                        row.append($('<td>').text(customer.email || ''));
                        row.append($('<td>').append($('<button>', {type: 'button', class: 'btn btn-link btn-danger remove-customer', title: 'Ügyfél eltávolítása', 'aria-label': 'Ügyfél eltávolítása'}).append($('<i>', {class: 'fa fa-trash'}))));
                        $('#assigned-customers tbody').append(row);
                        button.prop('disabled', true);
                    });
                    body.append($('<tr>').append($('<td>').text(customer.name), $('<td>').text(customer.email || ''), $('<td>').append(button)));
                });
                $('#customers-prev').prop('disabled', !data.prev_page_url);
                $('#customers-next').prop('disabled', !data.next_page_url);
                $('#customer-result-status').text(data.total ? data.current_page + ' / ' + data.last_page + ' (' + data.total + ' ügyfél)' : 'Nincs találat.');
            }).fail(function (xhr, status) { if (status !== 'abort') $('#customer-result-status').text('A keresés nem sikerült.'); });
    }
    $('#find-customers').on('click', function () { page = 1; searchCustomers(); });
    $('#customer-lookup').on('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); page = 1; searchCustomers(); } });
    $('#customers-prev').on('click', function () { page--; searchCustomers(); });
    $('#customers-next').on('click', function () { page++; searchCustomers(); });
    $('#assigned-customers').on('click', '.remove-customer', function () {
        const row = $(this).closest('tr');
        selected.delete(String(row.attr('data-id')));
        row.remove();
        if ($('#customer-results tbody tr').length) searchCustomers();
    });
});
</script>
@endpush