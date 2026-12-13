{{-- resources/views/customercard/index.blade.php --}}
@extends('layouts.app', [
    'activePage' => 'customercard', 
    'activeButton' => 'customercard', 
    'title' => 'Zemef ERP', 
    'navName' => 'Ügyfél Kártyák'
])

@section('content')
    <div class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="card data-tables">

                        <div class="card-header">
                            <div class="row align-items-center">
                                <div class="col-8">
                                    <h3 class="mb-0">Ügyfél Kártyák</h3>
                                    <p class="text-sm mb-0">
                                        Kedvezmény kártyák kezelése
                                    </p>
                                </div>
                                @if(App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'create'))
                                    <div class="col-4 text-right">
                                        <a href="{{ route('customercard.create') }}" class="btn btn-sm btn-primary">Új kártya</a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="col-12 mt-2">
                            @include('alerts.success')
                            @include('alerts.errors')
                        </div>

                        <div class="col-12 mt-3" id="customer-card-filters">
                            <div class="row">
                                <div class="col-md-4 col-lg-2 form-group">
                                    <label for="card-business-filter">Üzlet neve</label>
                                    <input type="search" id="card-business-filter" class="form-control">
                                </div>
                                <div class="col-md-4 col-lg-2 form-group">
                                    <form method="GET" action="{{ route('customercard.index') }}">
                                        <label for="card-customer-filter">Ügyfél neve</label>
                                        <div class="input-group">
                                            <input type="search" id="card-customer-filter" name="customer" value="{{ request('customer') }}" class="form-control" maxlength="255">
                                            <input type="hidden" name="points_expire_in" value="{{ request('points_expire_in') }}">
                                            <div class="input-group-append"><button type="submit" class="btn btn-primary" title="Keresés" aria-label="Keresés"><i class="fa fa-search"></i></button></div>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-md-4 col-lg-3 form-group">
                                    <form method="GET" action="{{ route('customercard.index') }}">
                                        <input type="hidden" name="customer" value="{{ request('customer') }}">
                                        <label for="points-expire-filter">Pontok lejárata (hónap múlva)</label>
                                        <div class="input-group">
                                            <input type="number" id="points-expire-filter" name="points_expire_in" value="{{ request('points_expire_in') }}" class="form-control" min="1" max="1200" step="1" placeholder="pl. 4">
                                            <div class="input-group-append"><button type="submit" class="btn btn-primary" title="Szűrés" aria-label="Szűrés"><i class="fa fa-search"></i></button></div>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-md-4 col-lg-2 form-group">
                                    <label for="card-start-filter">Kezdő dátum (ettől)</label>
                                    <input type="date" id="card-start-filter" class="form-control">
                                </div>
                                <div class="col-md-4 col-lg-2 form-group">
                                    <label for="card-end-filter">Vég dátum (eddig)</label>
                                    <input type="date" id="card-end-filter" class="form-control">
                                </div>
                                <div class="col-md-4 col-lg-2 form-group">
                                    <label for="card-status-filter">Státusz</label>
                                    <select id="card-status-filter" class="form-control">
                                        <option value="">Összes</option>
                                        <option value="active">Aktív</option>
                                        <option value="upcoming">Előjegyzett</option>
                                        <option value="expired">Lejárt</option>
                                        <option value="inactive">Inaktív</option>
                                    </select>
                                </div>
                                <div class="col-md-4 col-lg-2 form-group">
                                    <label for="card-type-filter">Típus</label>
                                    <select id="card-type-filter" class="form-control">
                                        <option value="">Összes</option>
                                        <option value="percent">Százalék</option>
                                        <option value="price">Fix összeg</option>
                                        <option value="product_item">Termék alapú</option>
                                    </select>
                                </div>
                            </div>
                            <button type="button" id="card-clear-filters" class="btn btn-sm btn-secondary">
                                <i class="fa fa-times"></i> Szűrők törlése
                            </button>
                        </div>

                        @if(request()->filled('points_expire_in'))
                            <div class="col-12 mb-4">
                                <h5>{{ request('points_expire_in') }} hónap múlva lejáró pontok</h5>
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead><tr><th>Kártyabirtokos</th><th>Ügyfélkártya</th><th>Lejáró pont</th><th>Pontok lejárata</th></tr></thead>
                                        <tbody>
                                        @forelse($expiringCustomers as $expiringCustomer)
                                            <tr>
                                                <td>{{ $expiringCustomer->customer_name }}</td>
                                                <td>{{ $expiringCustomer->card_name }}</td>
                                                <td>{{ number_format($expiringCustomer->points_expiring, 2, ',', ' ') }}</td>
                                                <td>{{ \Carbon\Carbon::parse($expiringCustomer->points_expire_at)->format('Y.m.d') }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4">Nincs ilyen kártyabirtokos.</td></tr>
                                        @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <div class="table-responsive py-4" id="items-table">
                            <table id="datatables" data-name="customer_cards_table" class="table table-striped table-bordered table-hover" cellspacing="0" width="100%" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>Ügyfélkártya megnevezése</th>
                                        <th>Kód</th>
                                        <th>Típus</th>
                                        <th>Érték</th>
                                        <th>Kezdő dátum</th>
                                        <th>Vég dátum</th>
                                        <th>Státusz</th>
                                        <th>Üzletek</th>
                                        <th>Ügyfelek száma</th>
                                        <th class="disabled-sorting text-right">Műveletek</th>
                                    </tr>
                                </thead>
                                <tfoot>
                                    <tr>
                                        <th>Ügyfélkártya megnevezése</th>
                                        <th>Kód</th>
                                        <th>Típus</th>
                                        <th>Érték</th>
                                        <th>Kezdő dátum</th>
                                        <th>Vég dátum</th>
                                        <th>Státusz</th>
                                        <th>Üzletek</th>
                                        <th>Ügyfelek száma</th>
                                        <th class="text-right">Műveletek</th>
                                    </tr>
                                </tfoot>
                                <tbody>
                                    @foreach ($customerCards as $card)
                                        @php($activePeriod = $card->isValidFor() ? $card->activeDiscountPeriod() : null)
                                        <tr data-type="{{ $activePeriod?->type }}"
                                            data-status="{{ !$card->is_active ? 'inactive' : ($card->isCurrentlyActive ? 'active' : ($card->isUpcoming ? 'upcoming' : 'expired')) }}"
                                            data-start-date="{{ $card->start_date?->format('Y-m-d') }}"
                                            data-end-date="{{ $card->end_date?->format('Y-m-d') }}">
                                            <td>{{ $card->name }}</td>
                                            <td><span class="badge badge-info">{{ $card->code }}</span></td>
                                            <td>
                                                @switch($activePeriod?->type)
                                                    @case('percent')
                                                        <span class="badge badge-success">Százalék</span>
                                                        @break
                                                    @case('price')
                                                        <span class="badge badge-warning">Fix összeg</span>
                                                        @break
                                                    @case('product_item')
                                                        <span class="badge badge-primary">Termék alapú</span>
                                                        @break
                                                    @default
                                                        <span class="text-muted">-</span>
                                                @endswitch
                                            </td>
                                            <td>{{ $card->getDiscountTypeLabel() }}</td>
                                            <td>{{ $card->start_date->format('Y.m.d') }}</td>
                                            <td>{{ $card->end_date?->format('Y.m.d') ?? 'Korlátlan' }}</td>
                                            <td>
                                                @if($card->is_active)
                                                    @if($card->isCurrentlyActive)
                                                        <span class="badge badge-success">Aktív</span>
                                                    @elseif($card->isUpcoming)
                                                        <span class="badge badge-info">Előjegyzett</span>
                                                    @else
                                                        <span class="badge badge-danger">Lejárt</span>
                                                    @endif
                                                @else
                                                    <span class="badge badge-secondary">Inaktív</span>
                                                @endif
                                            </td>
                                            <td>{{ $card->businesses->pluck('name')->implode(', ') ?: 'Nincs korlátozás' }}</td>
                                            <td>{{ $card->customers_count }}</td>
                                            <td class="text-right">
                                                <div class="btn-group" role="group">
                                                    @if(App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'edit'))
                                                        <a href="{{ route('customercard.show', $card->id) }}" 
                                                           class="btn btn-link btn-info btn-sm" 
                                                           title="Megtekintés"
                                                           data-toggle="tooltip">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                    @endif
                                                    @if(App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'edit'))
                                                        <a href="{{ route('customercard.edit', $card->id) }}" 
                                                           class="btn btn-link btn-warning btn-sm" 
                                                           title="Szerkesztés"
                                                           data-toggle="tooltip">
                                                            <i class="fa fa-edit"></i>
                                                        </a>
                                                    @endif
                                                    @if(App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'delete'))
                                                        <form class="d-inline-block" 
                                                              action="{{ route('customercard.destroy', $card->id) }}" 
                                                              method="POST"
                                                              onsubmit="return confirm('Biztosan törli ezt a kártyát?');">
                                                           @method('DELETE')
                                                            @csrf
                                                            <button type="submit" 
                                                                    class="btn btn-link btn-danger btn-sm remove" 
                                                                    title="Törlés"
                                                                    data-toggle="tooltip">
                                                                <i class="fa fa-times"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script>
    $(function () {
        var table = $('#datatables').DataTable();
        var filters = $('#customer-card-filters').find('input, select').not('#card-customer-filter');

        $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
            if (settings.nTable !== table.table().node()) {
                return true;
            }

            var row = table.row(dataIndex).node();
            var business = $('#card-business-filter').val().trim().toLocaleLowerCase('hu');
            var startDate = $('#card-start-filter').val();
            var endDate = $('#card-end-filter').val();
            var status = $('#card-status-filter').val();
            var type = $('#card-type-filter').val();

            return data[7].toLocaleLowerCase('hu').includes(business)
                && (!startDate || (row.dataset.startDate && row.dataset.startDate >= startDate))
                && (!endDate || (row.dataset.endDate && row.dataset.endDate <= endDate))
                && (!status || row.dataset.status === status)
                && (!type || row.dataset.type === type);
        });

        filters.on('input change', function () {
            table.draw();
        });

        $('#card-clear-filters').on('click', function () {
            if (new URLSearchParams(window.location.search).has('customer') || new URLSearchParams(window.location.search).has('points_expire_in')) {
                window.location.href = @json(route('customercard.index'));
                return;
            }
            $('#card-customer-filter').val('');
            filters.val('');
            table.search('').columns().search('').draw();
        });
    });
</script>
@endpush

