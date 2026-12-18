@extends('admin.master_layout')
@section('title')
    <title>{{ $title }}</title>
@endsection

@section('body-header')
    <h3 class="crancy-header__title m-0">{{ $title }}</h3>
    <p class="crancy-header__text">{{ __('translate.Manage Car') }} >> {{ $title }}</p>
@endsection

@section('body-content')
    @php
        $tabs = [
            'new' => 'New',
            'removed' => 'Trash',
            'dismissed' => 'Dismissed',
            'restored' => 'Restored',
            'deleted' => 'Deleted',
            'all' => 'All',
        ];
        $stateLabels = [
            'live' => ['Live on site', 'rpt-state--live'],
            'removed' => ['Off the website', 'rpt-state--removed'],
            'deleted' => ['Deleted', 'rpt-state--deleted'],
        ];
    @endphp
    <section class="crancy-adashboard crancy-show">
        <div class="container container__bscreen">
            <div class="row">
                <div class="col-12">
                    <div class="crancy-body">
                        <div class="crancy-dsinner">

                            <div class="crancy-table crancy-table--v3 mg-top-30">
                                <div class="crancy-customer-filter">
                                    <div class="crancy-customer-filter__single crancy-customer-filter__single--csearch d-flex items-center justify-between create_new_btn_box">
                                        <div class="crancy-header__form crancy-header__form--customer create_new_btn_inline_box">
                                            <h4 class="crancy-product-card__title">{{ $title }}</h4>
                                        </div>
                                    </div>
                                    <p class="rpt-help">Members report car ads, car part ads, Part Help posts and replies. Nothing is hidden until you decide: <strong>Move to trash</strong> takes the content off the website (nothing is deleted), <strong>Dismiss</strong> keeps it live. From the <strong>Trash</strong> tab you can <strong>Restore</strong> it or <strong>Delete forever</strong>.</p>
                                    <div class="rpt-tabs">
                                        @foreach ($tabs as $key => $label)
                                            @php $tabCount = $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0); @endphp
                                            <a href="{{ route('admin.ad-reports.index', ['status' => $key]) }}" class="rpt-tab {{ $status === $key ? 'is-active' : '' }}">{{ $label }} <span>{{ $tabCount }}</span></a>
                                        @endforeach
                                    </div>
                                </div>

                                <div id="crancy-table__main_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                                    <table class="crancy-table__main crancy-table__main-v3 dataTable no-footer rpt-table">
                                        <thead class="crancy-table__head">
                                            <tr>
                                                <th class="crancy-table__column-2 crancy-table__h2">#</th>
                                                <th class="crancy-table__column-2 crancy-table__h2">Reported content</th>
                                                <th class="crancy-table__column-2 crancy-table__h2">Reason</th>
                                                <th class="crancy-table__column-2 crancy-table__h2">Reported by</th>
                                                <th class="crancy-table__column-2 crancy-table__h2">Status</th>
                                                <th class="crancy-table__column-3 crancy-table__h3">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="crancy-table__body">
                                            @forelse ($reports as $index => $report)
                                                @php [$stateText, $stateClass] = $stateLabels[$report->item_state] ?? ['-', '']; @endphp
                                                <tr>
                                                    <td class="crancy-table__column-2 crancy-table__data-2">
                                                        {{ ($reports->currentPage() - 1) * $reports->perPage() + $index + 1 }}
                                                    </td>
                                                    <td class="crancy-table__column-2 crancy-table__data-2 rpt-item">
                                                        <span class="rpt-type">{{ $report->type_label }}</span>
                                                        @if ($report->ad_url)
                                                            <a href="{{ $report->ad_url }}" target="_blank" rel="noopener" class="rpt-title">{{ $report->item_title }}</a>
                                                        @else
                                                            <span class="rpt-title">{{ $report->item_title }}</span>
                                                        @endif
                                                        <span class="rpt-state {{ $stateClass }}">{{ $stateText }}</span>
                                                        @if ($report->owner_name || $report->owner_email)
                                                            <small class="rpt-person">Posted by <strong>{{ html_decode($report->owner_name ?: '-') }}</strong>@if($report->owner_email) &middot; <a href="mailto:{{ $report->owner_email }}">{{ $report->owner_email }}</a>@endif</small>
                                                        @endif
                                                        @if ($report->same_item_reports > 1)
                                                            <span class="rpt-many">Reported {{ $report->same_item_reports }} times</span>
                                                        @endif
                                                    </td>
                                                    <td class="crancy-table__column-2 crancy-table__data-2 rpt-reason">
                                                        <strong>{{ html_decode($report->reason) }}</strong>
                                                        @if ($report->details)
                                                            <p>{{ \Illuminate\Support\Str::limit($report->details, 220) }}</p>
                                                        @endif
                                                    </td>
                                                    <td class="crancy-table__column-2 crancy-table__data-2">
                                                        <strong>{{ $report->user ? html_decode($report->user->name) : '-' }}</strong>
                                                        @if ($report->user?->email)
                                                            <small class="d-block"><a href="mailto:{{ $report->user->email }}">{{ $report->user->email }}</a></small>
                                                        @endif
                                                        <small class="d-block text-muted">{{ $report->created_at?->format('d M Y, H:i') }}</small>
                                                    </td>
                                                    <td class="crancy-table__column-2 crancy-table__data-2">
                                                        <span class="rpt-status rpt-status--{{ $report->status }}">{{ $report->status === 'removed' ? 'In trash' : ucfirst($report->status) }}</span>
                                                    </td>
                                                    <td class="crancy-table__column-2 crancy-table__data-2">
                                                        <div class="rpt-actions">
                                                            @if ($report->ad_url)
                                                                <a target="_blank" rel="noopener" href="{{ $report->ad_url }}" class="rpt-btn">View</a>
                                                            @endif
                                                            @if ($report->item_state === 'live' && $report->status !== 'deleted')
                                                                <form method="POST" action="{{ route('admin.ad-reports.remove', $report->id) }}" onsubmit="return confirm('Move this {{ strtolower($report->type_label) }} to trash? It goes off the website but is not deleted.')">
                                                                    @csrf
                                                                    <button type="submit" class="rpt-btn rpt-btn--danger">Move to trash</button>
                                                                </form>
                                                            @elseif ($report->item_state === 'removed' && $report->status === 'removed')
                                                                <form method="POST" action="{{ route('admin.ad-reports.restore', $report->id) }}" onsubmit="return confirm('Put this back on the website?')">
                                                                    @csrf
                                                                    <button type="submit" class="rpt-btn">Restore</button>
                                                                </form>
                                                                @if ($report->status === 'removed')
                                                                    <form method="POST" action="{{ route('admin.ad-reports.delete', $report->id) }}" onsubmit="return confirm('Delete this {{ strtolower($report->type_label) }} permanently? This cannot be undone.')">
                                                                        @csrf
                                                                        <button type="submit" class="rpt-btn rpt-btn--danger">Delete forever</button>
                                                                    </form>
                                                                @endif
                                                            @endif
                                                            @if (in_array($report->status, ['new', 'restored'], true))
                                                                <form method="POST" action="{{ route('admin.ad-reports.dismiss', $report->id) }}">
                                                                    @csrf
                                                                    <button type="submit" class="rpt-btn rpt-btn--ghost">Dismiss</button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center py-4">No reports here.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-3">
                                    {{ $reports->links() }}
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
@endsection

@push('style_section')
<style>
    .rpt-help{margin:12px 0 14px;color:#555;font-size:14px}
    .rpt-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
    .rpt-tab{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border:1px solid #e5e7eb;border-radius:999px;color:#374151;font-weight:600;font-size:14px;text-decoration:none;background:#fff}
    .rpt-tab span{background:#f3f4f6;border-radius:999px;padding:0 8px;font-size:12px}
    .rpt-tab.is-active{background:#b60304;border-color:#b60304;color:#fff}
    .rpt-tab.is-active span{background:rgba(255,255,255,.25);color:#fff}
    .rpt-table td{vertical-align:top}
    .rpt-item{max-width:320px}
    .rpt-type{display:inline-block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#6b7280;margin-bottom:4px}
    .rpt-title{display:block;font-weight:700;color:#111827;word-break:break-word;margin-bottom:6px}
    a.rpt-title:hover{color:#b60304}
    .rpt-state,.rpt-many,.rpt-status{display:inline-block;font-size:12px;font-weight:700;border-radius:999px;padding:2px 10px;margin-right:4px}
    .rpt-state--live{background:#dcfce7;color:#166534}
    .rpt-state--removed{background:#fee2e2;color:#991b1b}
    .rpt-state--deleted{background:#f3f4f6;color:#6b7280}
    .rpt-many{background:#fef3c7;color:#92400e}
    .rpt-reason{max-width:280px}
    .rpt-reason p{margin:4px 0 0;color:#6b7280;font-size:13px;white-space:pre-line}
    .rpt-status--new{background:#dbeafe;color:#1e40af}
    .rpt-status--removed{background:#fee2e2;color:#991b1b}
    .rpt-status--dismissed{background:#f3f4f6;color:#4b5563}
    .rpt-status--restored{background:#dcfce7;color:#166534}
    .rpt-status--deleted{background:#111827;color:#fff}
    .rpt-person{display:block;margin-top:6px;color:#4b5563;font-size:12px}
    .rpt-person a,.rpt-table td small a{color:#2563eb;word-break:break-all}
    .rpt-actions{display:flex;flex-wrap:wrap;gap:6px}
    .rpt-actions form{margin:0}
    .rpt-btn{display:inline-flex;align-items:center;min-height:32px;padding:0 12px;border:1px solid #d1d5db;border-radius:8px;background:#fff;color:#111827;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none}
    .rpt-btn:hover{border-color:#111827}
    .rpt-btn--danger{background:#b60304;border-color:#b60304;color:#fff}
    .rpt-btn--danger:hover{background:#8f0203;border-color:#8f0203;color:#fff}
    .rpt-btn--ghost{color:#6b7280}
</style>
@endpush
