<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdReport;
use App\Models\CarPart;
use App\Models\CarPartRequest;
use App\Models\CarPartRequestReply;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Car\Entities\Car;

/**
 * Reports from members (car ads, car part ads, Part Help posts and replies).
 * Nothing is hidden when a member reports; the admin decides here:
 *  - Dismiss:        keep the content, close the report(s).
 *  - Move to trash:  take it off the website without deleting it
 *                    (ad disabled, post / reply hidden).
 *  - Restore:        put trashed content back on the website.
 *  - Delete forever: permanently delete trashed content.
 * Report statuses: new, removed (= in trash), dismissed, restored, deleted.
 */
class AdReportController extends Controller
{
    private const TABS = ['new', 'removed', 'dismissed', 'restored', 'deleted'];

    public function __construct()
    {
        $this->middleware('auth:admin');
    }

    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'new');
        if ($status !== 'all' && !in_array($status, self::TABS, true)) {
            $status = 'new';
        }

        $reports = AdReport::with('user:id,name,email')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $reports->getCollection()->transform(function (AdReport $report) {
            $item = $this->findItem($report);
            $owner = $this->itemOwner($item);
            $report->item_title = $this->itemTitle($report, $item);
            $report->ad_url = $item ? $this->itemUrl($item) : null;
            $report->item_state = $this->itemState($item);
            $report->owner_name = $owner?->name;
            $report->owner_email = $owner?->email;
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
        $this->setStatusForItem($report, ['new', 'restored'], 'dismissed');

        return back()->with(['messege' => 'Report dismissed. The content stays live.', 'alert-type' => 'success']);
    }

    /** Move to trash: off the website, but nothing is deleted. */
    public function removeContent($id)
    {
        $report = AdReport::findOrFail($id);
        $item = $this->findItem($report);

        if ($item instanceof Car || $item instanceof CarPart) {
            $item->status = 'disable';
            $item->save();
        } elseif ($item instanceof CarPartRequest) {
            $item->status = 'hidden';
            $item->save();
        } elseif ($item instanceof CarPartRequestReply) {
            $item->hidden_at = now();
            $item->save();
        } else {
            $this->setStatusForItem($report, ['new', 'restored', 'removed'], 'deleted');

            return back()->with(['messege' => 'The reported content no longer exists.', 'alert-type' => 'info']);
        }

        $this->setStatusForItem($report, ['new', 'restored'], 'removed');

        return back()->with(['messege' => $report->type_label . ' moved to trash. It is off the website and can be restored from the Trash tab.', 'alert-type' => 'success']);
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
        } elseif ($item instanceof CarPartRequestReply) {
            $item->hidden_at = null;
            $item->save();
        } else {
            return back()->with(['messege' => 'This content no longer exists, so it cannot be restored.', 'alert-type' => 'error']);
        }

        $this->setStatusForItem($report, ['removed'], 'restored');

        return back()->with(['messege' => $report->type_label . ' restored on the website.', 'alert-type' => 'success']);
    }

    /** Permanently delete content that is already in the trash. */
    public function deletePermanently($id)
    {
        $report = AdReport::findOrFail($id);

        if ($report->status !== 'removed') {
            return back()->with(['messege' => 'Move the content to trash first, then delete it from the Trash tab.', 'alert-type' => 'error']);
        }

        $item = $this->findItem($report);

        if ($item instanceof Car) {
            // Same clean-up as deleting a car from the admin car list.
            app(\Modules\Car\Http\Controllers\CarController::class)->destroy($item->id);
        } elseif ($item instanceof CarPart) {
            app(\Modules\Car\Http\Controllers\CarPartController::class)->destroy($item->id);
        } elseif ($item instanceof CarPartRequest) {
            DB::transaction(function () use ($item) {
                foreach ($item->replies()->get() as $reply) {
                    $reply->votes()->delete();
                    $reply->delete();
                }
                $item->votes()->delete();
                $item->saves()->delete();
                $item->delete();
            });
        } elseif ($item instanceof CarPartRequestReply) {
            $item->votes()->delete();
            $item->delete();
        }

        $this->setStatusForItem($report, ['new', 'restored', 'removed', 'dismissed'], 'deleted');

        return back()->with(['messege' => $report->type_label . ' permanently deleted.', 'alert-type' => 'success']);
    }

    /** Update this report and every other report about the same item that is in one of $from. */
    private function setStatusForItem(AdReport $report, array $from, string $to): void
    {
        AdReport::where('reportable_type', $report->reportable_type)
            ->where('reportable_id', $report->reportable_id)
            ->whereIn('status', $from)
            ->update(['status' => $to]);

        $report->status = $to;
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

    /** The member who posted the reported content. */
    private function itemOwner($item): ?User
    {
        if (!$item) {
            return null;
        }

        $ownerId = ($item instanceof Car || $item instanceof CarPart) ? $item->agent_id : $item->user_id;

        return $ownerId ? User::select('id', 'name', 'email')->find($ownerId) : null;
    }

    private function itemTitle(AdReport $report, $item): string
    {
        if (!$item) {
            return '#' . $report->reportable_id . ' (deleted)';
        }

        if ($item instanceof CarPartRequestReply) {
            return Str::limit(trim((string) $item->message), 90);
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

    private function itemUrl($item): ?string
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

    /** live | removed (in trash / disabled) | deleted */
    private function itemState($item): string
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

        if ($item instanceof CarPartRequestReply && $item->hidden_at) {
            return 'removed';
        }

        return 'live';
    }
}
