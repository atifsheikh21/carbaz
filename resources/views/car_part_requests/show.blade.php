@extends('layout')
@section('title')
    <title>{{ $request->title }}</title>
@endsection

@section('body-content')
@php
    $relatedQuestions = $relatedQuestions ?? collect();
    $myRequestVote    = $myRequestVote ?? null;
    $myReplyVotes     = $myReplyVotes ?? collect();
    $authUserId       = auth('web')->id();
    $upvotes          = $request->votes->where('type','up')->count();
    $downvotes        = $request->votes->where('type','down')->count();
@endphp
<main>
    <section class="forum-shell">
        <div class="container">
            <div class="forum-topbar" id="top">
                <a href="{{ route('car-part-requests.index') }}" class="forum-logo">Part Help Community</a>
                <form action="{{ route('car-part-requests.index') }}" method="GET" class="forum-search"><input type="text" name="q" placeholder="Search related questions..."></form>
                <a href="{{ route('car-part-requests.create') }}" class="forum-ask">Ask a Question</a>
                <div class="forum-avatar">@if(auth('web')->user()?->image)<img src="{{ getImageOrPlaceholder(auth('web')->user()->image,'40x40') }}" alt="" style="width:40px;height:40px;border-radius:50%;object-fit:cover;">@else{{ strtoupper(substr(auth('web')->user()?->name ?? 'G', 0, 1)) }}@endif</div>
            </div>
            <div class="forum-detail-grid">
                <section>
                    <article class="forum-question-card">
                        <div class="forum-card-tag">{{ trim(($request->car_make ?: 'Part Help') . ' · ' . ($request->car_model ?: 'General'), ' ·') }}</div>
                        @if($request->category)
                            <div class="forum-card-category">{{ $request->category }}</div>
                        @endif
                        <h1 class="forum-question-title">{{ $request->title }}</h1>
                        @if($request->image || $request->image_two)
                            <div class="forum-request-image-grid">
                                @foreach(array_filter([$request->image, $request->image_two]) as $requestImage)
                                    <a class="forum-request-image" href="{{ getImageOrPlaceholder($requestImage, '1200x900') }}" target="_blank" rel="noopener">
                                        <img src="{{ getImageOrPlaceholder($requestImage, '960x540') }}" alt="{{ $request->title }}">
                                    </a>
                                @endforeach
                            </div>
                        @endif
                        <div class="forum-author forum-detail-author">
                            <span>@if($request->user?->image)<img src="{{ getImageOrPlaceholder($request->user->image,'40x40') }}" alt="" style="width:40px;height:40px;border-radius:50%;object-fit:cover;">@else{{ strtoupper(substr($request->user?->name ?? 'U', 0, 1)) }}@endif</span>
                            <strong>{{ $request->user?->name ?? 'Community member' }}</strong>
                            <em>{{ $request->created_at?->format('d M, Y') }}</em>
                        </div>
                        <div class="forum-question-body">
                            <div class="forum-body-label">Request details</div>
                            <p>{{ $request->part_description }}</p>
                        </div>
                        @if ($request->additional_notes)
                            <div class="forum-question-body forum-question-body--notes">
                                <div class="forum-body-label">Additional notes</div>
                                <p>{{ $request->additional_notes }}</p>
                            </div>
                        @endif
                        <div class="forum-spec-grid">
                            <div><small>Car Make</small><strong>{{ $request->car_make ?? '-' }}</strong></div>
                            <div><small>Car Model</small><strong>{{ $request->car_model ?? '-' }}</strong></div>
                            <div><small>Car Year</small><strong>{{ $request->car_year ?? '-' }}</strong></div>
                        </div>
                        <div class="forum-detail-actions">
                            @auth('web')
                                <form method="POST" action="{{ route('car-part-requests.vote', $request->id) }}" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="type" value="up">
                                    <button type="submit" class="forum-vote-btn {{ $myRequestVote === 'up' ? 'forum-vote-active' : '' }}">▲ Upvote <span class="forum-vote-count">{{ $upvotes }}</span></button>
                                </form>
                                <form method="POST" action="{{ route('car-part-requests.vote', $request->id) }}" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="type" value="down">
                                    <button type="submit" class="forum-vote-btn {{ $myRequestVote === 'down' ? 'forum-vote-active' : '' }}">▼ Downvote <span class="forum-vote-count">{{ $downvotes }}</span></button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="forum-vote-btn">▲ Upvote <span class="forum-vote-count">{{ $upvotes }}</span></a>
                                <a href="{{ route('login') }}" class="forum-vote-btn">▼ Downvote <span class="forum-vote-count">{{ $downvotes }}</span></a>
                            @endauth
                            <button type="button" onclick="forumShare(this)">Share</button>
                            @auth('web')
                                <button type="button" data-reply-open>↩ Reply</button>
                                @if($authUserId !== (int)$request->user_id)
                                    <button type="button" data-report-url="{{ route('report.forum-post', $request->id) }}" data-report-what="post">⚑ Report</button>
                                @endif
                            @else
                                <a href="{{ route('login') }}">↩ Reply</a>
                                <a href="{{ route('login') }}">⚑ Report</a>
                            @endauth
                            @if($authUserId && $authUserId === (int)$request->user_id)
                                <a href="{{ route('car-part-requests.edit', $request->id) }}" class="forum-action-btn forum-action-edit">✏ Edit</a>
                                <form method="POST" action="{{ route('car-part-requests.delete', $request->id) }}" style="display:inline;" onsubmit="return confirm('Delete this post and all its replies?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="forum-action-btn forum-action-delete">🗑 Delete</button>
                                </form>
                            @endif
                        </div>
                    </article>

                    <div class="forum-answer-header" id="answers">
                        <h2>{{ $request->replies->count() }} {{ \Illuminate\Support\Str::plural('Answer', $request->replies->count()) }}</h2>
                        <span>Best Answer → Most Upvoted → Chronological</span>
                    </div>

                    @forelse ($request->replies->sortByDesc(fn($r) => $r->votes->where('type','up')->count()) as $reply)
                        @php
                            $replyUpvotes   = $reply->votes->where('type','up')->count();
                            $replyDownvotes = $reply->votes->where('type','down')->count();
                            $myReplyVote    = $myReplyVotes[$reply->id] ?? null;
                            $replyAuthor    = $reply->user?->name ?? 'Community member';
                        @endphp
                        <article class="fr-reply {{ $loop->first ? 'fr-reply--best' : '' }}" id="reply-{{ $reply->id }}">
                            <header class="fr-reply__head">
                                <span class="fr-reply__avatar">@if($reply->user?->image)<img src="{{ getImageOrPlaceholder($reply->user->image,'40x40') }}" alt="">@else{{ strtoupper(substr($replyAuthor, 0, 1)) }}@endif</span>
                                <strong class="fr-reply__name">{{ $replyAuthor }}</strong>
                                <span class="fr-reply__time">{{ $reply->created_at?->diffForHumans() }}</span>
                                @if ($loop->first)<span class="fr-reply__best">✓ Best answer</span>@endif
                            </header>
                            @if($authUserId && $authUserId === (int)$reply->user_id)
                                <div id="reply-edit-form-{{ $reply->id }}" class="fr-reply__edit" style="display:none;">
                                    <form method="POST" action="{{ route('car-part-requests.reply.update', $reply->id) }}">
                                        @csrf
                                        @method('PUT')
                                        <textarea name="message" class="fr-input" rows="3">{{ $reply->message }}</textarea>
                                        <input type="number" step="0.01" name="offer_price" class="fr-input fr-input--price" value="{{ $reply->offer_price }}" placeholder="Offer price (optional)">
                                        <div class="fr-composer__buttons">
                                            <button type="button" class="fr-btn fr-btn--ghost" onclick="toggleReplyEdit({{ $reply->id }})">Cancel</button>
                                            <button type="submit" class="fr-btn fr-btn--primary">Save</button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                            <div id="reply-body-{{ $reply->id }}" class="fr-reply__body">
                                <p>{{ $reply->message }}</p>
                                @if (!is_null($reply->offer_price))<div class="forum-price">{{ __('translate.Offer Price') }}: {{ currency($reply->offer_price) }}</div>@endif
                            </div>
                            <div class="fr-actions">
                                @auth('web')
                                    <form method="POST" action="{{ route('car-part-requests.reply.vote', $reply->id) }}">
                                        @csrf
                                        <input type="hidden" name="type" value="up">
                                        <button type="submit" class="fr-act fr-act--vote {{ $myReplyVote === 'up' ? 'is-on' : '' }}" aria-label="Upvote">▲ {{ $replyUpvotes }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('car-part-requests.reply.vote', $reply->id) }}">
                                        @csrf
                                        <input type="hidden" name="type" value="down">
                                        <button type="submit" class="fr-act fr-act--vote {{ $myReplyVote === 'down' ? 'is-on' : '' }}" aria-label="Downvote">▼ {{ $replyDownvotes }}</button>
                                    </form>
                                    <button type="button" class="fr-act" data-reply-open data-reply-to="{{ $replyAuthor }}">↩ Reply</button>
                                    @if($authUserId !== (int)$reply->user_id)
                                        <button type="button" class="fr-act" data-report-url="{{ route('report.forum-reply', $reply->id) }}" data-report-what="reply">⚑ Report</button>
                                    @endif
                                @else
                                    <a href="{{ route('login') }}" class="fr-act fr-act--vote" aria-label="Upvote">▲ {{ $replyUpvotes }}</a>
                                    <a href="{{ route('login') }}" class="fr-act fr-act--vote" aria-label="Downvote">▼ {{ $replyDownvotes }}</a>
                                    <a href="{{ route('login') }}" class="fr-act">↩ Reply</a>
                                    <a href="{{ route('login') }}" class="fr-act">⚑ Report</a>
                                @endauth
                                @if($authUserId && $authUserId === (int)$reply->user_id)
                                    <button type="button" class="fr-act" onclick="toggleReplyEdit({{ $reply->id }})">✏ Edit</button>
                                    <form method="POST" action="{{ route('car-part-requests.reply.delete', $reply->id) }}" onsubmit="return confirm('Delete this reply?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="fr-act fr-act--danger">🗑 Delete</button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @empty
                        <article class="fr-reply fr-reply--empty"><p>{{ __('translate.No replies yet') }}</p></article>
                    @endforelse

                    @auth('web')
                        <button type="button" class="fr-answer-btn" data-reply-open id="fr-answer-btn">+ Write an answer</button>
                        <div class="fr-composer" id="fr-composer" @if(!$errors->has('message') && !$errors->has('offer_price') && !old('message')) hidden @endif>
                            <form method="POST" action="{{ route('car-part-requests.reply', $request->id) }}">
                                @csrf
                                <textarea name="message" class="fr-input" rows="3" placeholder="Write a helpful answer..." required>{{ old('message') }}</textarea>
                                @error('message')<div class="fr-error">{{ $message }}</div>@enderror
                                <div class="fr-composer__row">
                                    <input type="number" step="0.01" min="0" name="offer_price" class="fr-input fr-input--price" value="{{ old('offer_price') }}" placeholder="{{ __('translate.Offer Price') }} ({{ __('translate.Optional') }})">
                                    <div class="fr-composer__buttons">
                                        <button type="button" class="fr-btn fr-btn--ghost" data-reply-close>Cancel</button>
                                        <button type="submit" class="fr-btn fr-btn--primary">{{ __('translate.Submit Reply') }}</button>
                                    </div>
                                </div>
                                @error('offer_price')<div class="fr-error">{{ $message }}</div>@enderror
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="fr-answer-btn">Log in to write an answer</a>
                    @endauth
                </section>
                <aside class="forum-right"><div class="forum-widget"><h3>Related Questions</h3>@forelse ($relatedQuestions as $related)<a href="{{ route('car-part-requests.show', $related->id) }}">{{ $related->title }}</a>@empty<p>No related questions yet.</p>@endforelse</div></aside>
            </div>
            <nav class="forum-mobile-tabs"><a href="#top" data-forum-search-jump>Search</a><a href="{{ route('car-part-requests.create') }}">Ask</a></nav>
        </div>
    </section>
</main>
@auth('web')
<div class="fr-modal" id="fr-report-modal" hidden>
    <div class="fr-modal__backdrop" data-report-close></div>
    <form class="fr-modal__card" id="fr-report-form" role="dialog" aria-modal="true" aria-labelledby="fr-report-title">
        <button type="button" class="fr-modal__x" data-report-close aria-label="Close">×</button>
        <h3 id="fr-report-title">Report this <span data-report-what-label>post</span></h3>
        <p class="fr-modal__sub">Our team will review it. Nothing is removed until an admin checks it.</p>
        <div class="fr-reasons">
            @foreach (['Spam or advertising', 'Scam or fraud', 'Offensive or abusive', 'Wrong or misleading information', 'Other'] as $reportReason)
                <label class="fr-reason"><input type="radio" name="reason" value="{{ $reportReason }}" {{ $loop->first ? 'checked' : '' }}><span>{{ $reportReason }}</span></label>
            @endforeach
        </div>
        <textarea name="details" class="fr-input" rows="3" maxlength="5000" placeholder="Anything else the admin should know? (optional)"></textarea>
        <div class="fr-composer__buttons">
            <button type="button" class="fr-btn fr-btn--ghost" data-report-close>Cancel</button>
            <button type="submit" class="fr-btn fr-btn--primary">Send report</button>
        </div>
    </form>
</div>
@endauth
<div id="forum-toast"style="display:none;position:fixed;bottom:28px;left:50%;transform:translateX(-50%);background:#222;color:#fff;padding:10px 22px;border-radius:8px;font-size:14px;z-index:9999;pointer-events:none;"></div>
@endsection

@push('style_section')
<style>
    .forum-shell{background:#F9FAFB;padding:24px 0 80px;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-size:15px;color:#111827}
    .forum-topbar{position:sticky;top:0;z-index:20;display:flex;align-items:center;gap:14px;background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:12px;box-shadow:0 1px 3px rgba(0,0,0,.08);margin-bottom:24px}
    .forum-logo{font-weight:800;color:#111827;text-decoration:none;white-space:nowrap}
    .forum-search{flex:1}
    .forum-search input,.forum-rich-editor,.forum-offer-input{width:100%;min-height:44px;border:1px solid #E5E7EB;border-radius:8px;padding:12px 14px;background:#fff;box-sizing:border-box;font-family:inherit;font-size:15px;}
    .forum-search input{border-radius:999px;background:#F9FAFB}
    .forum-ask{min-height:44px;display:inline-flex;align-items:center;justify-content:center;padding:0 18px;border:0;border-radius:8px;background:#b60304;color:#fff;font-weight:700;text-decoration:none;cursor:pointer;}
    .forum-avatar,.forum-author span{width:40px;height:40px;border-radius:50%;background:#fde8e8;color:#b60304;display:inline-flex;align-items:center;justify-content:center;font-weight:800;flex:0 0 auto}
    .forum-detail-grid{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:22px;align-items:start}
    .forum-right{position:sticky;top:92px}
    .forum-widget,.forum-question-card,.forum-answer-card{background:#fff;border:1px solid #E5E7EB;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.08)}
    .forum-widget{padding:18px}
    .forum-widget h3{font-size:16px;font-weight:800;margin:0 0 14px}
    .forum-widget a{min-height:44px;display:flex;align-items:center;color:#374151;text-decoration:none;border-radius:8px;padding:0 10px}
    .forum-card-tag{display:inline-flex;color:#b60304;background:#fff1f1;border-radius:999px;padding:6px 10px;font-size:12px;font-weight:800;margin-bottom:10px}
    .forum-card-category{display:inline-flex;align-items:center;min-height:24px;padding:0 10px;border-radius:999px;background:#eef2ff;color:#3730a3;font-size:12px;font-weight:800;margin:0 0 10px}
    .forum-question-title{font-size:28px!important;line-height:1.25!important;font-weight:850!important;color:#111827!important;margin:4px 0 12px!important}
    .forum-request-image-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:12px 0 18px;max-width:760px}
    .forum-request-image{display:flex;align-items:center;justify-content:center;border-radius:8px;overflow:hidden;background:#F3F4F6;border:1px solid #E5E7EB;text-decoration:none}
    .forum-request-image img{display:block;width:100%;height:260px;object-fit:contain;background:#fff}
    .forum-question-body{border-left:4px solid #b60304;background:#FAFAFA;border-radius:8px;padding:14px 16px;margin:14px 0;color:#374151}
    .forum-question-body--notes{border-left-color:#6B7280;background:#F9FAFB}
    .forum-body-label{font-size:11px;font-weight:850;text-transform:uppercase;color:#9CA3AF;letter-spacing:.06em;margin-bottom:6px}
    .forum-question-body p{margin:0!important;color:#374151!important;font-size:16px;line-height:1.75!important;white-space:pre-line}
    .forum-question-card,.forum-answer-card{padding:24px;margin-bottom:16px}
    .forum-question-card h1{font-size:24px;line-height:1.35;margin:0 0 14px}
    .forum-question-card p,.forum-answer-card p{color:#4B5563;line-height:1.7}
    .forum-author{display:flex;align-items:center;gap:10px;margin-bottom:14px;font-size:14px}
    .forum-author strong{color:#111827}
    .forum-author em{color:#9CA3AF;font-style:normal}
    .forum-spec-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;background:#F9FAFB;border-radius:8px;padding:14px;margin:18px 0}
    .forum-spec-grid small{display:block;color:#9CA3AF;font-size:11px;font-weight:600;text-transform:uppercase;margin-bottom:4px}
    .forum-spec-grid strong{font-size:15px;color:#111827}
    .forum-detail-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px}
    .forum-detail-actions button,.forum-detail-actions a{min-height:36px;padding:0 14px;border:1px solid #E5E7EB;border-radius:999px;background:#fff;font-size:13px;font-weight:600;color:#374151;cursor:pointer;display:inline-flex;align-items:center;text-decoration:none;gap:4px}
    .forum-vote-btn{transition:background .15s,color .15s,border-color .15s}
    .forum-vote-btn:hover{border-color:#b60304;color:#b60304}
    .forum-vote-active{background:#b60304 !important;color:#fff !important;border-color:#b60304 !important}
    .forum-vote-count{font-weight:800}
    .forum-action-btn{min-height:34px;padding:0 12px;border:1px solid #E5E7EB;border-radius:999px;background:#fff;font-size:12px;font-weight:600;color:#374151;cursor:pointer;display:inline-flex;align-items:center;text-decoration:none;gap:4px}
    .forum-action-edit:hover{border-color:#4B5563;color:#111}
    .forum-action-delete{border-color:#fca5a5;color:#dc2626}
    .forum-action-delete:hover{background:#fef2f2}
    .forum-answer-header{display:flex;align-items:center;justify-content:space-between;margin:24px 0 14px}
    .forum-answer-header h2{font-size:18px;font-weight:800;margin:0}
    .forum-answer-header span{font-size:13px;color:#9CA3AF}
    .forum-best-badge{display:inline-flex;align-items:center;background:#d1fae5;color:#065f46;font-size:12px;font-weight:800;border-radius:999px;padding:5px 12px;margin-bottom:12px}
    .forum-price{background:#fff1f1;border:1px solid #fca5a5;color:#b60304;border-radius:8px;padding:8px 14px;font-weight:700;font-size:14px;margin:10px 0}
    .forum-offer-input{margin-top:10px}
    .forum-rich-editor{margin-bottom:0;resize:vertical}
    .forum-mobile-tabs{display:none}
    /* Compact reply cards */
    .fr-reply{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:12px 14px;margin-bottom:10px;box-shadow:0 1px 2px rgba(0,0,0,.04);scroll-margin-top:150px}
    .fr-reply--best{border-color:#a7f3d0;box-shadow:0 0 0 1px #d1fae5}
    .fr-reply--empty p{margin:0;color:#6B7280}
    .fr-reply__head{display:flex;align-items:center;flex-wrap:wrap;gap:6px 8px;font-size:13px;margin-bottom:6px}
    .fr-reply__avatar{width:28px;height:28px;border-radius:50%;overflow:hidden;background:#fde8e8;color:#b60304;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;flex:0 0 auto}
    .fr-reply__avatar img{width:100%;height:100%;object-fit:cover}
    .fr-reply__name{color:#111827;font-weight:700}
    .fr-reply__time{color:#9CA3AF}
    .fr-reply__best{display:inline-flex;align-items:center;background:#d1fae5;color:#065f46;font-size:11px;font-weight:800;border-radius:999px;padding:2px 8px}
    .fr-reply__body p{margin:0;color:#374151;font-size:14px;line-height:1.55;white-space:pre-line;word-break:break-word}
    .fr-reply__body .forum-price{display:inline-flex;margin:8px 0 0;padding:5px 10px;font-size:13px;border-radius:8px}
    .fr-reply__edit{margin-bottom:6px}
    .fr-actions{display:flex;flex-wrap:wrap;align-items:center;gap:4px;margin-top:8px}
    .fr-actions form{display:inline-flex;margin:0}
    .fr-act{display:inline-flex;align-items:center;gap:4px;height:28px;padding:0 10px;border:1px solid transparent;border-radius:999px;background:transparent;color:#6B7280;font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;line-height:1}
    .fr-act:hover{background:#F3F4F6;color:#111827}
    .fr-act--vote{border-color:#E5E7EB;background:#fff;color:#374151}
    .fr-act--vote:hover{border-color:#b60304;color:#b60304;background:#fff}
    .fr-act--vote.is-on{background:#b60304;border-color:#b60304;color:#fff}
    .fr-act--danger{color:#dc2626}
    .fr-act--danger:hover{background:#fef2f2;color:#dc2626}
    .fr-answer-btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:44px;margin:4px 0 10px;border:1px dashed #d1d5db;border-radius:12px;background:#fff;color:#b60304;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none}
    .fr-answer-btn:hover{border-color:#b60304;background:#fff7f7;color:#b60304}
    .fr-composer{background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:12px;margin:0 0 10px;box-shadow:0 4px 14px rgba(17,24,39,.06)}
    .fr-reply .fr-composer,.forum-question-card + .fr-composer{margin-top:10px}
    .fr-composer[hidden],.fr-modal[hidden],.fr-answer-btn[hidden]{display:none!important}
    .fr-input{width:100%;border:1px solid #E5E7EB;border-radius:10px;padding:10px 12px;background:#F9FAFB;font-family:inherit;font-size:14px;box-sizing:border-box;resize:vertical}
    .fr-input:focus{outline:none;border-color:#b60304;background:#fff;box-shadow:0 0 0 3px rgba(182,3,4,.08)}
    .fr-input--price{height:38px;padding:0 12px;resize:none}
    .fr-composer__row{display:flex;align-items:center;gap:8px;margin-top:8px}
    .fr-composer__row .fr-input--price{flex:1 1 180px;max-width:240px}
    .fr-composer__buttons{display:flex;justify-content:flex-end;gap:6px;margin-left:auto}
    .fr-reply__edit .fr-input--price{margin-top:8px}
    .fr-reply__edit .fr-composer__buttons{margin-top:8px}
    .fr-btn{height:36px;padding:0 16px;border-radius:999px;border:1px solid transparent;font-size:13px;font-weight:700;cursor:pointer}
    .fr-btn--primary{background:#b60304;color:#fff}
    .fr-btn--primary:hover{background:#930203}
    .fr-btn--primary:disabled{opacity:.6;cursor:default}
    .fr-btn--ghost{background:#fff;border-color:#E5E7EB;color:#374151}
    .fr-error{color:#dc2626;font-size:12px;margin-top:4px}
    /* Report dialog */
    .fr-modal{position:fixed;inset:0;z-index:10000;display:flex;align-items:center;justify-content:center;padding:16px;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#111827}
    .fr-modal__backdrop{position:absolute;inset:0;background:rgba(17,24,39,.45)}
    .fr-modal__card{position:relative;width:100%;max-width:420px;background:#fff;border-radius:16px;padding:20px;box-shadow:0 20px 50px rgba(0,0,0,.25)}
    .fr-modal__card h3{font-size:18px;font-weight:800;margin:0 0 4px;color:#111827}
    .fr-modal__sub{font-size:13px;color:#6B7280;margin:0 0 14px}
    .fr-modal__x{position:absolute;top:10px;right:12px;width:32px;height:32px;border:0;border-radius:50%;background:#F3F4F6;font-size:20px;line-height:1;cursor:pointer;color:#374151}
    .fr-reasons{display:grid;gap:6px;margin-bottom:10px}
    .fr-reason{display:flex;align-items:center;gap:10px;padding:9px 12px;border:1px solid #E5E7EB;border-radius:10px;font-size:14px;cursor:pointer;margin:0}
    .fr-reason:has(input:checked){border-color:#b60304;background:#fff7f7}
    .fr-reason input{accent-color:#b60304;margin:0}
    .fr-modal .fr-composer__buttons{margin-top:12px}
    @media(max-width:575px){
        .fr-composer__row{flex-wrap:wrap}
        .fr-composer__row .fr-input--price{max-width:none;flex-basis:100%}
        .fr-composer__buttons{width:100%}
        .fr-composer__buttons .fr-btn{flex:1}
    }
    .forum-answer-header{scroll-margin-top:150px}
    /* Mobile/tablet header: logo + Ask on the first line, search full width below
       (it was being squeezed to a few pixels between them). */
    @media(max-width:991px){
        .forum-topbar{flex-wrap:wrap;gap:10px}
        .forum-topbar .forum-logo{flex:1 1 auto}
        .forum-topbar .forum-search{order:5;flex:0 0 100%}
        .forum-topbar .forum-ask{min-height:40px;padding:0 14px}
    }
    @media(max-width:767px){
        .forum-detail-grid{grid-template-columns:1fr}
        .forum-right{display:none}
        .forum-mobile-tabs{display:flex;position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid #E5E7EB;z-index:30}
        .forum-mobile-tabs a{flex:1;display:flex;align-items:center;justify-content:center;min-height:52px;color:#374151;text-decoration:none;font-size:13px;font-weight:700}
        .forum-spec-grid{grid-template-columns:1fr 1fr}
        .forum-request-image-grid{grid-template-columns:1fr}
        .forum-request-image img{height:220px}
    }
</style>
@endpush

@push('js_section')
<script>
function forumShare(btn) {
    var url = window.location.href;
    if (navigator.share) {
        navigator.share({ title: document.title, url: url }).catch(function(){});
    } else if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(function() {
            forumToast('Link copied to clipboard!');
        }).catch(function() { forumFallbackCopy(url); });
    } else {
        forumFallbackCopy(url);
    }
}
function forumFallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.cssText = 'position:fixed;top:-999px;left:-999px';
    document.body.appendChild(ta);
    ta.focus(); ta.select();
    try { document.execCommand('copy'); forumToast('Link copied!'); }
    catch(e) { forumToast('Copy: ' + text); }
    document.body.removeChild(ta);
}
function forumToast(msg) {
    var t = document.getElementById('forum-toast');
    if (!t) return;
    t.textContent = msg;
    t.style.display = 'block';
    clearTimeout(t._timer);
    t._timer = setTimeout(function(){ t.style.display = 'none'; }, 2800);
}
// Reply box: hidden until "Reply" / "Write an answer" is clicked; it opens
// right under the card that was clicked (replies are flat, so it always posts
// an answer to this question; replying to a reply starts with "@Name ").
(function () {
    var composer = document.getElementById('fr-composer');
    var answerBtn = document.getElementById('fr-answer-btn');
    if (!composer) return;
    var home = composer.parentNode;
    var homeNext = composer.nextSibling;
    var textarea = composer.querySelector('textarea[name="message"]');

    function open(trigger) {
        var card = trigger.closest('.fr-reply, .forum-question-card');
        if (card && card.classList.contains('fr-reply')) {
            card.appendChild(composer);
        } else if (card) {
            card.parentNode.insertBefore(composer, card.nextSibling);
        } else {
            home.insertBefore(composer, homeNext);
        }
        composer.hidden = false;
        if (answerBtn) answerBtn.hidden = true;
        var to = trigger.getAttribute('data-reply-to');
        if (to && textarea && textarea.value.trim() === '') {
            textarea.value = '@' + to + ' ';
        }
        composer.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(function () {
            if (!textarea) return;
            textarea.focus({ preventScroll: true });
            textarea.setSelectionRange(textarea.value.length, textarea.value.length);
        }, 250);
    }

    function close() {
        composer.hidden = true;
        home.insertBefore(composer, homeNext);
        if (answerBtn) answerBtn.hidden = false;
    }

    document.querySelectorAll('[data-reply-open]').forEach(function (btn) {
        btn.addEventListener('click', function () { open(btn); });
    });
    composer.querySelectorAll('[data-reply-close]').forEach(function (btn) {
        btn.addEventListener('click', close);
    });
    if (!composer.hidden && answerBtn) answerBtn.hidden = true;
})();

// Report: send to the admin panel for review (nothing is hidden automatically).
(function () {
    var modal = document.getElementById('fr-report-modal');
    var form = document.getElementById('fr-report-form');
    if (!modal || !form) return;
    var whatLabel = modal.querySelector('[data-report-what-label]');
    var submit = form.querySelector('button[type="submit"]');
    var csrf = @json(csrf_token());
    var currentUrl = null;

    function close() { modal.hidden = true; currentUrl = null; }

    document.querySelectorAll('[data-report-url]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            currentUrl = btn.getAttribute('data-report-url');
            if (whatLabel) whatLabel.textContent = btn.getAttribute('data-report-what') || 'post';
            form.reset();
            submit.disabled = false;
            modal.hidden = false;
        });
    });
    modal.querySelectorAll('[data-report-close]').forEach(function (el) {
        el.addEventListener('click', close);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) close();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!currentUrl) return;
        submit.disabled = true;
        var data = new FormData(form);
        data.append('_token', csrf);
        fetch(currentUrl, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            body: data
        }).then(function (res) {
            if (res.status === 401 || res.status === 419) {
                window.location.href = @json(route('login'));
                return null;
            }
            return res.json().then(function (json) { return { ok: res.ok, json: json }; });
        }).then(function (result) {
            if (!result) return;
            if (result.ok) {
                close();
                forumToast(result.json.message || 'Thanks. Your report has been sent for review.');
            } else {
                submit.disabled = false;
                forumToast((result.json && result.json.message) || 'Could not send the report. Please try again.');
            }
        }).catch(function () {
            submit.disabled = false;
            forumToast('Could not send the report. Please try again.');
        });
    });
})();
// Bottom bar "Search": go to the top and put the cursor in the search box.
document.querySelectorAll('[data-forum-search-jump]').forEach(function (link) {
    link.addEventListener('click', function (e) {
        var input = document.querySelector('.forum-search input[name="q"]');
        if (!input) return;
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
        setTimeout(function () { input.focus({ preventScroll: true }); }, 350);
    });
});
function toggleReplyEdit(id) {
    var form = document.getElementById('reply-edit-form-' + id);
    var body = document.getElementById('reply-body-' + id);
    if (!form || !body) return;
    var isHidden = form.style.display === 'none';
    form.style.display = isHidden ? 'block' : 'none';
    body.style.display = isHidden ? 'none' : 'block';
}
</script>
@endpush
