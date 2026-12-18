{{-- Shown only to the seller when their ad is deactivated, expired or not yet approved. --}}
@if (!empty($adInactive))
    <div class="ad-inactive-notice" role="status">
        <div class="ad-inactive-notice__inner">
            <span class="ad-inactive-notice__icon" aria-hidden="true">!</span>
            <div>
                <strong>This ad is deactivated.</strong>
                <span>Only you can see this page. Buyers can't find or open it on CarNPart.</span>
            </div>
            <a href="{{ route('user.dashboard') }}" class="ad-inactive-notice__btn">My Ads</a>
        </div>
    </div>
    <style>
        .ad-inactive-notice{padding:14px 12px 0}
        .ad-inactive-notice__inner{max-width:1200px;margin:0 auto;display:flex;align-items:center;gap:12px;background:#fff7ed;border:1px solid #fdba74;border-radius:12px;padding:12px 16px;color:#7c2d12;font-size:14px;line-height:1.45}
        .ad-inactive-notice__inner strong{display:block;font-size:15px;color:#9a3412}
        .ad-inactive-notice__icon{flex:0 0 28px;height:28px;border-radius:50%;background:#ea580c;color:#fff;font-weight:800;display:inline-flex;align-items:center;justify-content:center}
        .ad-inactive-notice__btn{margin-left:auto;flex:0 0 auto;padding:7px 14px;border-radius:999px;background:#9a3412;color:#fff!important;font-weight:700;font-size:13px;text-decoration:none}
    </style>
@endif
