@extends('autorizacao::layouts.master')
@section('header')
    <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
        {{ __('Dashboard') }}
    </h2>
@endsection
@section('content')
    <div class="sm:ml-14">
        <div class="m-4 shadow-sm">
            <div class="w-full px-12">
                <div class="overflow-hidden shadow-sm sm:rounded-lg">
                    <div>
                        @livewire('autorizacao::dashboard.exams-dashboard')
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
