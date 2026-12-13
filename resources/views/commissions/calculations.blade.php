@extends('layouts.app', [
    'activePage' => 'commission-calculations',
    'activeButton' => 'commissions',
    'title' => 'Jutalékszámítás',
    'navName' => 'Jutalékszámítás'
])

@section('content')
<div class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Jutalékok kiszámítása</h4>
                <p class="card-category">
                    Válaszd ki az együtt elszámolandó jutalékokat. A rendszer az eredményeket alkalmazottanként összesíti.
                </p>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('commissions.calculate') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Kezdő dátum</label>
                                <input type="text" class="form-control datepicker" name="start_date"
                                       value="{{ request('start_date', now()->startOfMonth()->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Vég dátum</label>
                                <input type="text" class="form-control datepicker" name="end_date"
                                       value="{{ request('end_date', now()->endOfMonth()->format('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Bolt</label>
                                <select class="form-control" name="business_id">
                                    <option value="">Összes bolt</option>
                                    @foreach($businesses as $business)
                                        <option value="{{ $business->business_id }}"
                                                {{ (string) request('business_id') === (string) $business->business_id ? 'selected' : '' }}>
                                            {{ $business->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-calculator"></i> Számítás és összesítés
                            </button>
                        </div>
                    </div>

                    <h5 class="mt-3">Elszámolandó jutalékok</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">
                                        <input type="checkbox" id="select-all-commissions">
                                    </th>
                                    <th>Jutalék neve</th>
                                    <th>Típus</th>
                                    <th>Időtartam</th>
                                    <th>Szabályok</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($campaigns as $campaign)
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="commission-checkbox"
                                                   name="campaign_ids[]" value="{{ $campaign->id }}"
                                                   {{ in_array($campaign->id, old('campaign_ids', [])) ? 'checked' : '' }}>
                                        </td>
                                        <td>{{ $campaign->name }}</td>
                                        <td>
                                            @switch($campaign->campaign_type)
                                                @case('sales') Eladás @break
                                                @case('gold_purchase') Törtarany felvásárlás @break
                                                @case('expired_ticket') Lejárt jegy @break
                                                @case('pawn') Zálog @break
                                                @default Egyéb
                                            @endswitch
                                        </td>
                                        <td>{{ $campaign->duration_type === 'permanent' ? 'Állandó' : 'Időszakos' }}</td>
                                        <td>{{ $campaign->commissionRules->count() }} db</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">Nincs aktív jutalék.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>

                @if($results->isNotEmpty())
                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <h5>Alkalmazottankénti összesítés</h5>
                        <a class="btn btn-success" href="{{ route('commissions.payouts') }}">
                            Kifizetéshez
                        </a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Alkalmazott</th>
                                    <th>Bolt</th>
                                    <th>Tételek</th>
                                    <th class="text-right">Kifizetendő összeg</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($results as $result)
                                    <tr>
                                        <td>{{ $result['employee']->lastname }} {{ $result['employee']->firstname }}</td>
                                        <td>{{ $result['business']->name }}</td>
                                        <td>
                                            @foreach($result['items'] as $item)
                                                <span class="badge badge-info">
                                                    {{ $item->campaign->name }}:
                                                    {{ number_format($item->amount, 0, ',', ' ') }} Ft
                                                    @if($item->is_manual)
                                                        <span>(kézi)</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </td>
                                        <td class="text-right font-weight-bold">
                                            {{ number_format($result['amount'], 0, ',', ' ') }} Ft
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <hr>
                <h5>Kézi jutalékkorrekció</h5>
                <p class="text-muted">
                    Például GLS-után járó jutalék, amelyet a tényleges kifizetés előtt egyénileg kell elszámolni.
                </p>
                <form method="POST" action="{{ route('commissions.manual') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Jutalék</label>
                                <select class="form-control" name="commission_campaign_id" required>
                                    @foreach($campaigns as $campaign)
                                        <option value="{{ $campaign->id }}">{{ $campaign->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Alkalmazott</label>
                                <select class="form-control" name="employee_id" required>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->employee_id }}">
                                            {{ $employee->lastname }} {{ $employee->firstname }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Bolt</label>
                                <select class="form-control" name="business_id" required>
                                    @foreach($businesses as $business)
                                        <option value="{{ $business->business_id }}">{{ $business->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Hónap</label>
                                <input type="text" class="form-control monthpicker" name="commission_month"
                                       value="{{ now()->format('Y-m') }}" required>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Összeg (Ft)</label>
                                <input type="number" step="0.01" class="form-control" name="amount" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-10">
                            <div class="form-group">
                                <label>Megjegyzés</label>
                                <input type="text" class="form-control" name="note"
                                       placeholder="Például: GLS havonta, kézi jóváhagyás alapján" required>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-secondary w-100">Hozzáadás</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
    $(function () {
        $('.datepicker').datetimepicker({
            format: 'YYYY-MM-DD',
            useCurrent: false
        });
        $('.monthpicker').datetimepicker({
            format: 'YYYY-MM',
            viewMode: 'months',
            useCurrent: false
        });

        $('#select-all-commissions').on('change', function () {
            $('.commission-checkbox').prop('checked', $(this).prop('checked'));
        });
    });
</script>
@endpush
