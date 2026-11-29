<section class="gallery">
    @if($car->images->isNotEmpty())
        @php($main = $car->images->first())
        <div class="gallery-main">
            <img id="gallery-main" src="{{ asset('storage/'.$main->path) }}" alt="{{ $main->alt_text ?: $car->brand.' '.$car->model }}">
        </div>
        <div class="gallery-thumbs">
            @foreach($car->images as $image)
                <button type="button" data-gallery="{{ asset('storage/'.$image->path) }}" data-alt="{{ $image->alt_text ?: $car->brand.' '.$car->model }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                    <img src="{{ asset('storage/'.$image->path) }}" alt="{{ $image->alt_text ?: $car->brand.' '.$car->model }}" loading="lazy">
                    <span class="sr-only">{{ $loop->iteration }}</span>
                </button>
            @endforeach
        </div>
    @else
        <p class="muted" data-text-ar="لا توجد صور لهذه السيارة" data-text-en="No vehicle images available">لا توجد صور لهذه السيارة</p>
    @endif
</section>
