{{-- resources/views/customercard/create.blade.php --}}
@extends('layouts.app', [
    'activePage' => 'customercard', 
    'activeButton' => 'customercard', 
    'title' => 'Zemef ERP', 
    'navName' => 'Ügyfél Kártya létrehozása'
])

@section('content')
    <div class="content">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <h3 class="mb-0">Ügyfél Kártya létrehozása</h3>
                        </div>
                        <div class="col-4 text-right">
                            <button type="button" class="btn btn-success save_customer_card">
                                <i class="fa fa-save"></i> Mentés
                            </button>
                            <a href="{{ route('customercard.index') }}" class="btn btn-sm btn-warning">
                                <i class="fa fa-arrow-left"></i> Vissza
                            </a>
                        </div>
                    </div>
                </div>
                
                <form id="customer_card_form" method="post" action="{{ route('customercard.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="card-body">
                        @include('alerts.errors')
                        <div class="row">
                            <div class="col-lg-6">
                                <h6 class="heading-small text-muted mb-4">Kártya alap adatai</h6>
                                
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label class="form-control-label{{ $errors->has('name') ? ' has-danger' : '' }}">
                                                Ügyfélkártya megnevezése *
                                            </label>
                                            <input type="text" class="form-control{{ $errors->has('name') ? ' is-invalid' : '' }}" 
                                                   name="name" maxlength="255" value="{{ old('name') }}" 
                                                   placeholder="Kártya neve" required autofocus>
                                            @include('alerts.feedback', ['field' => 'name'])
                                        </div>
                                    </div>
                                </div>

                                <input type="hidden" name="type" value="percent">
                                <input type="hidden" name="value" value="0">

                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label class="form-control-label{{ $errors->has('start_date') ? ' has-danger' : '' }}">
                                                Kezdő dátum *
                                            </label>
                                            <input type="date" class="form-control{{ $errors->has('start_date') ? ' is-invalid' : '' }}" 
                                                   name="start_date" value="{{ old('start_date') }}" required>
                                            @include('alerts.feedback', ['field' => 'start_date'])
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="form-group">
                                            <label class="form-control-label{{ $errors->has('end_date') ? ' has-danger' : '' }}">
                                                Vég dátum
                                            </label>
                                            <input type="date" class="form-control{{ $errors->has('end_date') ? ' is-invalid' : '' }}" 
                                                   name="end_date" value="{{ old('end_date') }}">
                                            @include('alerts.feedback', ['field' => 'end_date'])
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="form-check">
                                            <label class="form-check-label">
                                                <input type="hidden" name="is_active" value="0">
                                                <input class="form-check-input" type="checkbox" value="1" 
                                                       name="is_active" {{ old('is_active', true) ? 'checked' : '' }}>
                                                <span class="form-check-sign"></span>
                                                Aktív
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <h6 class="heading-small text-muted mb-4">Szabályok és korlátozások</h6>
                                
                                <div class="row">
                                    <div class="col-lg-12">
                                        <div class="form-group">
                                            <label class="form-control-label">Üzletek</label>
                                            <select multiple name="businesses[]" class="form-control select2" 
                                                    data-placeholder="- válasszon üzleteket -">
                                                @foreach($businesses as $business)
                                                    <option value="{{ $business->business_id }}" 
                                                        {{ in_array($business->business_id, old('businesses', [])) ? 'selected' : '' }}>
                                                        {{ $business->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @include('customercard.settings', ['cardOnly' => true])
                        <div class="row mt-4">
                            <div class="col-lg-12 text-center">
                                <button type="button" class="btn btn-success save_customer_card">
                                    <i class="fa fa-save"></i> Kártya létrehozása
                                </button>
                                <a href="{{ route('customercard.index') }}" class="btn btn-warning">
                                    <i class="fa fa-arrow-left"></i> Mégse
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            // Initialize select2
            $('.select2').select2({
                theme: 'bootstrap4'
            });

            // Form submission
            $('.save_customer_card').click(function(){
                $('#customer_card_form').submit();
            });

            // Type selector change
            $('#type_selector').change(function(){
                var type = $(this).val();
                toggleFields(type);
            });

            function toggleFields(type) {
                var valueField = $('#value_field');
                var productsField = $('#products_field');
                var productRulesFields = $('#product_rules_fields');
                var valueInput = $('#value_input');

                switch(type) {
                    case 'percent':
                        valueField.show();
                        productsField.hide();
                        productRulesFields.show();
                        valueInput.attr('placeholder', 'Százalék érték (pl. 15)');
                        break;
                    case 'price':
                        valueField.show();
                        productsField.hide();
                        productRulesFields.hide();
                        valueInput.attr('placeholder', 'Fix összeg HUF-ban (pl. 1000)');
                        break;
                    case 'product_item':
                        valueField.hide();
                        productsField.show();
                        productRulesFields.hide();
                        break;
                    default:
                        valueField.hide();
                        productsField.hide();
                        productRulesFields.hide();
                }
            }

            // Initialize fields on page load
            var initialType = $('#type_selector').val();
            toggleFields(initialType);

            // Date validation
            $('input[name="start_date"], input[name="end_date"]').change(function(){
                var startDate = new Date($('input[name="start_date"]').val());
                var endDate = new Date($('input[name="end_date"]').val());
                
                if (startDate && endDate && startDate > endDate) {
                    alert('A kezdő dátum nem lehet későbbi, mint a vég dátum!');
                    $('input[name="end_date"]').val('');
                }
            });
        });
    </script>
@endpush