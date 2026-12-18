@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
        <p class="text-lg font-semibold">{{ $title }}</p>
        <p class="mt-1 text-sm text-slate-500">Halaman ini sedang dibangun ({{ $stage }}).</p>
    </div>
@endsection