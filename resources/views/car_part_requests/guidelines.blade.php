@extends('layout')
@section('title')
    <title>{{ __('Part Help Network Member Guidelines') }}</title>
@endsection

@section('body-content')
<main>
    <section class="forum-shell">
        <div class="container">
            <article class="forum-guidelines">
                <a href="{{ route('car-part-requests.index') }}" class="forum-guidelines__back">&larr; {{ __('Back to Part Help Network Member') }}</a>
                <h1>{{ __('Part Help Network Member Guidelines') }}</h1>
                <p class="forum-guidelines__intro">
                    {{ __('Part Help Network Member lets members help each other find car parts and answer part questions. Please follow these simple guidelines so everyone gets quick, useful answers.') }}
                </p>

                <h2>{{ __('Before you post') }}</h2>
                <ul>
                    <li>{{ __('Search the community first – your question may already have an answer.') }}</li>
                    <li>{{ __('Choose the category that best matches the part (Engine, Electrical, Body, etc.).') }}</li>
                </ul>

                <h2>{{ __('Writing a good part request') }}</h2>
                <ul>
                    <li>{{ __('Use a short, clear title that names the part, e.g. "Front left headlight".') }}</li>
                    <li>{{ __('Add the car make, model and year so others can identify the exact part.') }}</li>
                    <li>{{ __('Include a part number if you have one.') }}</li>
                    <li>{{ __('Upload clear photos of the part or the area of the car – it really helps.') }}</li>
                    <li>{{ __('Post one part or question per request.') }}</li>
                </ul>

                <h2>{{ __('Replying to others') }}</h2>
                <ul>
                    <li>{{ __('Keep replies helpful and on topic.') }}</li>
                    <li>{{ __('If you can supply the part, you can add an offer price to your reply.') }}</li>
                    <li>{{ __('Upvote answers that help, so the best answers appear first.') }}</li>
                </ul>

                <h2>{{ __('Be respectful') }}</h2>
                <ul>
                    <li>{{ __('Be polite and friendly. No abusive, offensive or discriminatory language.') }}</li>
                    <li>{{ __('No spam, unrelated advertising or repeated posts.') }}</li>
                    <li>{{ __('Do not post stolen parts or anything illegal.') }}</li>
                </ul>

                <h2>{{ __('Stay safe') }}</h2>
                <ul>
                    <li>{{ __('Do not share personal details such as your home address, bank details or passwords in posts or replies.') }}</li>
                    <li>{{ __('Inspect parts before paying and use safe payment methods.') }}</li>
                    <li>{{ __('Use the Report button on any post that breaks these guidelines.') }}</li>
                </ul>

                <p class="forum-guidelines__note">
                    {{ __('CarNPart may edit or remove posts that do not follow these guidelines.') }}
                </p>

                <div class="forum-guidelines__actions">
                    <a href="{{ route('car-part-requests.create') }}" class="forum-ask">{{ __('Send Part Request / Question') }}</a>
                    <a href="{{ route('car-part-requests.index') }}" class="forum-guidelines__link">{{ __('Browse the forum') }}</a>
                </div>
            </article>
        </div>
    </section>
</main>
@endsection

@push('style_section')
<style>
    .forum-shell{background:#F9FAFB;padding:24px 0 60px;font-family:Inter,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-size:15px;color:#111827}
    .forum-guidelines{max-width:760px;margin:0 auto;background:#fff;border:1px solid #E5E7EB;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.08);padding:32px}
    .forum-guidelines__back{display:inline-block;color:#b60304;font-weight:700;text-decoration:none;margin-bottom:14px}
    .forum-guidelines__back:hover{text-decoration:underline}
    .forum-guidelines h1{font-size:26px;font-weight:850;margin:0 0 10px;color:#111827}
    .forum-guidelines__intro{color:#4B5563;line-height:1.7;margin:0 0 8px}
    .forum-guidelines h2{font-size:17px;font-weight:800;color:#b60304;margin:24px 0 8px}
    .forum-guidelines ul{margin:0;padding-left:20px}
    .forum-guidelines li{color:#374151;line-height:1.7;margin-bottom:6px;list-style:disc}
    .forum-guidelines__note{margin:24px 0 0;padding:12px 14px;border-radius:8px;background:#F9FAFB;border-left:4px solid #b60304;color:#4B5563}
    .forum-guidelines__actions{display:flex;flex-wrap:wrap;align-items:center;gap:16px;margin-top:24px}
    .forum-ask{min-height:44px;display:inline-flex;align-items:center;justify-content:center;padding:0 18px;border-radius:8px;background:#b60304;color:#fff;font-weight:700;text-decoration:none}
    .forum-ask:hover{color:#fff;background:#9a0203}
    .forum-guidelines__link{color:#374151;font-weight:700;text-decoration:underline}
    @media(max-width:600px){
        .forum-guidelines{padding:22px 18px}
        .forum-guidelines h1{font-size:22px}
    }
</style>
@endpush
