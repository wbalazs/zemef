@extends('layouts.app', [
    'activePage' => 'customercard',
    'activeButton' => 'customercard',
    'title' => 'Zemef ERP',
    'navName' => 'Kedvezményidőszak'
])

@section('content')
<div class="content">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header"><h3>{{ $period->exists ? 'Kedvezmény szerkesztése' : 'Új kedvezmény' }}: {{ $customercard->name }}</h3></div>
            <form method="post" action="{{ $period->exists ? route('customercard.discounts.update', [$customercard, $period]) : route('customercard.discounts.store', $customercard) }}">
                @csrf
                @if($period->exists) @method('patch') @endif
                <div class="card-body">
                    @include('alerts.errors')
                    <div class="row">
                        <div class="col-md-3 form-group"><label for="period-start">Kezdő dátum *</label><input id="period-start" name="start_date" type="date" class="form-control" required value="{{ old('start_date', $period->start_date?->format('Y-m-d')) }}"></div>
                        <div class="col-md-3 form-group"><label for="period-end">Vég dátum</label><input id="period-end" name="end_date" type="date" class="form-control" value="{{ old('end_date', $period->end_date?->format('Y-m-d')) }}"></div>
                        <div class="col-md-3 form-group"><label for="period-type">Típus *</label><select id="period-type" name="type" class="form-control" required><option value="percent" @selected(old('type', $period->type) === 'percent')>Százalékos</option><option value="price" @selected(old('type', $period->type) === 'price')>Fix összeg</option><option value="product_item" @selected(old('type', $period->type) === 'product_item')>Termék alapú</option></select></div>
                        <div class="col-md-3 form-group" id="period-value-field"><label for="period-value">Érték</label><input id="period-value" name="value" type="number" min="0" step="0.01" class="form-control" value="{{ old('value', $period->value) }}"></div>
                    </div>
                    <div class="form-group" id="period-products-field"><label for="period-products">Termékek</label><select id="period-products" multiple name="products[]" class="form-control select2">@foreach($products as $product)<option value="{{ $product->inventory_id }}" @selected(in_array($product->inventory_id, old('products', $period->products ?? [])))>{{ $product->name }}</option>@endforeach</select></div>
                    @include('customercard.settings', ['settings' => $period->rules ?? [], 'discountOnly' => true])
                    <div class="text-center"><button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Mentés</button> <a href="{{ route('customercard.edit', $customercard) }}" class="btn btn-warning">Mégse</a></div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(function () {
    $('.select2').select2({theme: 'bootstrap4'});
    function updateType() {
        const type = $('#period-type').val();
        $('#period-products-field').toggle(type === 'product_item');
        $('#period-value-field').toggle(type !== 'product_item');
        $('#period-value').prop('required', type !== 'product_item');
        if (type === 'percent') $('#period-value').attr('max', 100); else $('#period-value').removeAttr('max');
    }
    $('#period-type').on('change', updateType);
    updateType();
});
</script>
@endpush