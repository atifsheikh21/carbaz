<?php

namespace App\Http\Controllers;

use App\Helpers\MailHelper;
use App\Models\AdReport;
use App\Models\Admin;
use App\Models\CarPart;
use App\Models\CarPartRequest;
use App\Models\CarPartRequestReply;
use App\Notifications\AdReported;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Car\Entities\Car;

/**
 * Members report car ads, car part ads, Part Help posts and Part Help replies.
 * A report only goes to the admin panel (Reports page) for review; nothing is
 * hidden automatically. The admin decides whether to remove the content.
 */
class AdReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:web');
    }

    public function storeCar(Request $request, Car $car)
    {
        return $this->store($request, $car, route('listing', $car->slug));
    }

    public function storeCarPart(Request $request, CarPart $carPart)
    {
        return $this->store($request, $carPart, route('car-part', $carPart->slug));
    }

    public function storeForumPost(Request $request, $id)
    {
        $post = CarPartRequest::findOrFail($id);

        return $this->store($request, $post, route('car-part-requests.show', $post->id));
    }

    public function storeForumReply(Request $request, $id)
    {
        $reply = CarPartRequestReply::findOrFail($id);

        return $this->store($request, $reply, route('car-part-requests.show', $reply->car_part_request_id) . '#reply-' . $reply->id);
    }

    private function store(Request $request, Model $item, string $url)
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:5000'],
        ]);

        $user = Auth::guard('web')->user();

        // One open report per member per item is enough for the admin.
        $alreadyReported = AdReport::query()
            ->where('user_id', $user->id)
            ->where('reportable_type', get_class($item))
            ->where('reportable_id', $item->getKey())
            ->where('status', 'new')
            ->exists();

        if (!$alreadyReported) {
            $report = AdReport::create([
                'user_id' => $user->id,
                'reportable_type' => get_class($item),
                'reportable_id' => $item->getKey(),
                'reason' => $request->reason,
                'details' => $request->details,
                'reporter_ip' => (string) $request->ip(),
                'status' => 'new',
            ]);

            $this->notifyAdmins($report, $url);
        }

        $message = $alreadyReported
            ? 'You have already reported this. Our team is reviewing it.'
            : 'Thanks. Your report has been sent to our team for review.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->back()->with(['messege' => $message, 'alert-type' => 'success']);
    }

    private function notifyAdmins(AdReport $report, string $url): void
    {
        try {
            MailHelper::setMailConfig();
        } catch (\Throwable $e) {
            // Mail settings missing: the admin still gets the in-panel notification.
        }

        try {
            foreach (Admin::query()->where('status', 'active')->get() as $admin) {
                try {
                    $admin->notify(new AdReported($report, $url));
                } catch (\Throwable $e) {
                }
            }
        } catch (\Throwable $e) {
        }
    }
}
