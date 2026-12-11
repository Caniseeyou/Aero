@extends('layouts.app')

@section('title', 'Aero')
@section('page_title', 'Profile')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 items-start">
    <!-- Kolom Kiri: Informasi Profil & Ubah Kata Sandi -->
    <div class="lg:col-span-2 space-y-4 sm:space-y-6">
        <div class="p-4 sm:p-6 bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 shadow-sm rounded-2xl">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="p-4 sm:p-6 bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 shadow-sm rounded-2xl">
            @include('profile.partials.update-password-form')
        </div>
    </div>

    <!-- Kolom Kanan (Desktop) / Tetap di Bawah (Android/Mobile) -->
    <div class="p-4 sm:p-6 bg-white dark:bg-slate-900 border border-gray-100 dark:border-slate-800 shadow-sm rounded-2xl">
        @include('profile.partials.delete-user-form')
    </div>
</div>
@endsection