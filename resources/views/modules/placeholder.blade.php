@extends('layouts.app')

@section('title', $title)

@section('content')
    <section class="page-heading dashboard-hero">
        <div>
            <div class="eyebrow">DALAM PERSIAPAN</div>
            <h1>{{ $title }}</h1>
            <p class="muted">{{ $description }}</p>
        </div>
    </section>

    <section aria-labelledby="planned-features">
        <h2 class="section-title" id="planned-features">Fitur yang direncanakan</h2>
        <div class="module-grid">
            @foreach ($features as $name => $detail)
                <article class="panel module-card">
                    <h3>{{ $name }}</h3>
                    <p class="muted">{{ $detail }}</p>
                </article>
            @endforeach
        </div>
    </section>
@endsection
