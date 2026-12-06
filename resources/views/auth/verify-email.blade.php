@extends('layouts.app')

@section('title', 'Verify your account | Graphic Zone')

@section('content')
@php
    $user = auth()->user();
    $isStaff = $user->isStaff() && ! $user->isPreviewingStorefront();
@endphp

    <section class="mx-auto max-w-xl">
        <p class="gz-eyebrow">Account security</p>
        <h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Verify your account</h1>
        <p class="mt-3 text-gray-500">
            Enter the six-digit code we emailed to your inbox.
            Codes expire in {{ config('verification.code_ttl_minutes') }} minutes.
        </p>

        @if (session('status'))
            <p class="gz-panel mt-5 border-l-4 border-cyan-500 px-4 py-3 text-sm" role="status">
                {{ session('status') }}
            </p>
        @endif

        @if ($errors->any())
            <div class="gz-panel mt-5 border-l-4 border-red-600 px-4 py-3 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="gz-panel mt-7 p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black">Email address</h2>
                    <p class="mt-1 text-sm font-semibold text-gray-700">{{ $user->email }}</p>
                </div>

                @if ($user->hasVerifiedEmail())
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-black uppercase tracking-wider text-emerald-900">
                        Verified
                    </span>
                @endif
            </div>

            @if ($user->hasVerifiedEmail())
                <p class="mt-5 text-sm text-gray-500">This email is verified. No further action is needed.</p>
            @else
                <p class="mt-4 text-sm text-gray-500">We send a six-digit code to your inbox.</p>

                <form class="mt-5" method="POST" action="{{ route('verification.verify') }}">
                    @csrf

                    <label class="block text-sm font-semibold" for="code">Verification code</label>

                    <input
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-center text-lg font-black tracking-[.4em]"
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        pattern="[0-9]{6}"
                        placeholder="000000"
                        required
                    >

                    <button class="gz-btn gz-btn-primary mt-4 w-full" type="submit">Verify email</button>
                </form>

                <form class="mt-3" method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="text-sm font-bold underline" type="submit">Send a new code</button>
                </form>
            @endif
        </section>
    </section>
@endsection
