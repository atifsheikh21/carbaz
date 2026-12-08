<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdReport;
use App\Models\CarPart;
use App\Models\CarPartRequest;
use App\Models\CarPartRequestReply;
use Illuminate\Http\Request;
use Modules\Car\Entities\Car;

/**
 * Reports from members (car ads, car part ads, Part Help posts and replies).
 * Nothing is hidden when a member reports; the admin decides here:
 *  - Dismiss: keep the content, close the report(s).
 *  - Remove: car / part ad is disabled, Part Help post is hidden,
 *            Part Help reply is deleted.
 *  - Restore: re-enable a removed ad or post.
 */
class AdReportController extends Controller
{
    private const STATUSES = ['new', 'removed', 'dismissed', 'restored'];

    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'new');
        if ($status !== 'all' && !in_array($status, self::STATUSES, true)) {
            $status = 'new';
        }

        $reports = AdReport::with('user')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $reports->getCollection()->transform(function (AdReport $report) {
            $item = $this->findItem($report);
            $report->item_title = $this->itemTitle($report, $item);
            $report->ad_url = $item ? $this->itemUrl($report, $item) : null;
            $report->item_state = $this->itemState($report, $item);
            $report->same_item_reports = AdReport::where('reportable_type', $report->reportable_type)
                ->where('reportable_id', $report->reportable_id)
                ->count();

            return $report;
        });

        $counts = AdReport::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $title = 'Reports';

        return view('admin.ad_reports.index', compact('reports', 'title', 'status', 'counts'));
    }

    public function dismiss($id)
    {
        $report = AdReport::findOrFail($id);
        $this->closeReports($report, 'dismissed');

        return back()->with(['messege' => 'Report dismissed. The content stays live.', 'alert-type' => 'success']);
    }

    public function removeContent($id)
    {
        $report = AdReport::findOrFail($id);
        $item = $this->findItem($report);

        if ($item instanceof Car || $item instanceof CarPart) {
            $item->status = 'disable';
            $item->save();
            $message = $report->type_label . ' disabled. It no longer shows on the website.';
        } elseif ($item instanceof CarPartRequest) {
            $item->status = 'hidden';
            $item->save();
            $message = 'Part Help post hidden from the website.';
        } elseif ($item instanceof CarPartRequestReply) {
            $item->votes()->delete();
            $item->delete();
            $message = 'Part Help reply deleted.';
        } else {
            $message = 'The reported content no longer exists.';
        }

        $this->closeReports($report, 'removed');

        return back()->with(['messege' => $message, 'alert-type' => 'success']);
    }

    public function restoreContent($id)
    {
        $report = AdReport::findOrFail($id);
        $item = $this->findItem($report);

        if ($item instanceof Car || $item instanceof CarPart) {
            $item->status = 'enable';
            $item->save();
        } elseif ($item instanceof CarPartRequest) {
            $item->status = 'open';
            $item->save();
        } else {
            return back()->with(['messege' => 'This content cannot be restored.', 'alert-type' => 'error']);
        }

        AdReport::where('reportable_type', $report->reportable_type)
            ->where('reportable_id', $report->reportable_id)
            ->where('status', 'removed')
            ->update(['status' => 'restored']);

        return back()->with(['messege' => $report->type_label . ' restored on the website.', 'alert-type' => 'success']);
    }

    /** Close this report and every other open report about the same item. */
    private function closeReports(AdReport $report, string $status): void
    {
        AdReport::where('reportable_type', $report->reportable_type)
            ->where('reportable_id', $report->reportable_id)
            ->whereIn('status', ['new', 'restored'])
            ->update(['status' => $status]);

        $report->status = $status;
        $report->save();
    }

    private function findItem(AdReport $report)
    {
        try {
            return match ($report->reportable_type) {
                Car::class => Car::find($report->reportable_id),
                CarPart::class => CarPart::find($report->reportable_id),
                CarPartRequest::class => CarPartRequest::find($report->reportable_id),
                CarPartRequestReply::class => CarPartRequestReply::find($report->reportable_id),
                default => null,
            };
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function itemTitle(AdReport $report, $item): string
    {
        if (!$item) {
            return '#' . $report->reportable_id . ' (deleted)';
        }

        if ($item instanceof CarPartRequestReply) {
            return \Illuminate\Support\Str::limit(trim((string) $item->message), 90);
        }

        try {
            $title = $item instanceof CarPart
                ? ($item->frontTranslate?->title ?? $item->translations()->value('title'))
                : ($item->title ?? null);
        } catch (\Throwable $e) {
            $title = null;
        }

        return $title ? html_decode($title) : '#' . $report->reportable_id;
    }

    private function itemUrl(AdReport $report, $item): ?string
    {
        try {
            return match (true) {
                $item instanceof Car => !empty($item->slug) ? route('listing', $item->slug) : null,
                $item instanceof CarPart => !empty($item->slug) ? route('car-part', $item->slug) : null,
                $item instanceof CarPartRequest => route('car-part-requests.show', $item->id),
                $item instanceof CarPartRequestReply => route('car-part-requests.show', $item->car_part_request_id) . '#reply-' . $item->id,
                default => null,
            };
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** live | removed | deleted — whether the content is currently on the website. */
    private function itemState(AdReport $report, $item): string
    {
        if (!$item) {
            return 'deleted';
        }

        if (($item instanceof Car || $item instanceof CarPart) && $item->status !== 'enable') {
            return 'removed';
        }

        if ($item instanceof CarPartRequest && $item->status === 'hidden') {
            return 'removed';
        }

        return 'live';
    }
}
