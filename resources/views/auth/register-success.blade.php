@extends('layouts.guest2')
@section('title', 'Registration Successful')

@section('content')
@php
    $email = session('registered_email') ?: (Auth::check() ? Auth::user()->email : null);
    $needsVerify = (bool) session('needs_email_verification', true);
@endphp
<main class="w-full min-h-screen bg-surface flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-lg bg-white border border-surface-container-highest shadow-xl overflow-hidden">
        <div class="bg-inverse-surface px-6 py-8 text-center">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-primary/20 mb-4">
                <span class="material-symbols-outlined text-primary text-3xl">mark_email_read</span>
            </div>
            <h1 class="font-headline-lg text-on-primary text-2xl">Account created</h1>
            <p class="font-body-md text-on-primary/70 mt-2">Your registration was successful.</p>
        </div>

        <div class="p-6 sm:p-8 flex flex-col gap-5">
            @if (Session::has('message'))
                <div class="p-4 bg-error-container border border-error text-on-error-container font-body-sm">{{ Session::get('message') }}</div>
            @endif
            @if (Session::has('success'))
                <div class="p-4 bg-primary/10 border border-primary text-primary font-body-sm">{{ Session::get('success') }}</div>
            @endif

            @if ($needsVerify)
                <p class="font-body-md text-on-surface">
                    We sent a verification link
                    @if ($email)
                        to <strong class="break-all">{{ $email }}</strong>
                    @else
                        to your email address
                    @endif.
                    Open that email and click the link to activate your account before signing in.
                </p>
                <ul class="font-body-sm text-on-surface-variant list-disc pl-5 space-y-1">
                    <li>Check your spam or junk folder if you do not see it</li>
                    <li>The link may take a minute to arrive</li>
                </ul>

                @auth
                    @if (!Auth::user()->hasVerifiedEmail())
                        <form method="POST" action="{{ route('verification.send') }}" class="flex flex-col gap-3">
                            @csrf
                            <button type="submit" class="w-full bg-primary hover:bg-primary-container text-on-primary py-3.5 font-label-bold uppercase tracking-widest">
                                Resend verification email
                            </button>
                        </form>
                    @endif
                @endauth

                <a href="{{ route('login') }}" class="w-full border border-on-surface text-on-surface py-3.5 font-label-bold uppercase tracking-widest text-center hover:bg-surface-container-low">
                    Continue to login
                </a>
            @else
                <p class="font-body-md text-on-surface">
                    Your account is ready. You can sign in and start using {{ $settings->site_name ?? 'your account' }}.
                </p>
                <a href="{{ route('login') }}" class="w-full bg-primary hover:bg-primary-container text-on-primary py-3.5 font-label-bold uppercase tracking-widest text-center">
                    Go to login
                </a>
                @auth
                    <a href="{{ route('dashboard') }}" class="w-full border border-on-surface text-on-surface py-3.5 font-label-bold uppercase tracking-widest text-center hover:bg-surface-container-low">
                        Go to dashboard
                    </a>
                @endauth
            @endif
        </div>
    </div>
</main>
@endsection
