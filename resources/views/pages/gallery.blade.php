@extends('layouts.app')

@section('title', 'Gallery — Nova Hospitality')

@section('content')
    <section class="gallery-page" aria-labelledby="gallery-page-title">
        <div class="gallery-page__heading">
            <p class="eyebrow"><span></span> Spaces and surroundings</p>
            <h1 id="gallery-page-title">{{ $gallery['title_first'] }} <em>{{ $gallery['title_second'] }}</em></h1>
            <p>{{ $gallery['intro'] }}</p>
        </div>

        <div class="gallery-grid gallery-page__grid">
            @foreach ($gallery['images'] as $image)
                <button class="gallery-item reveal" type="button" data-gallery-image="{{ asset($image['image']) }}" data-gallery-alt="{{ $image['alt'] }}">
                    <img src="{{ asset($image['image']) }}" alt="{{ $image['alt'] }}" width="1200" height="800" loading="lazy">
                </button>
            @endforeach
        </div>

        <p class="image-disclaimer">These illustrative photographs do not depict Nova Hospitality properties.</p>
    </section>

    <dialog class="image-preview" aria-label="Gallery image preview" data-image-preview>
        <button class="image-preview__close" type="button" aria-label="Close image preview" data-image-close>Close <span aria-hidden="true">×</span></button>
        <img alt="" data-preview-img>
    </dialog>
@endsection