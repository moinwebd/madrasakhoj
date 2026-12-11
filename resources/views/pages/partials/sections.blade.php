{{-- Shared section loop for the static pages (Privacy Policy, About):
     each section is a heading followed by plain paragraphs. --}}
@foreach($sections as $section)
    <section class="mt-8 border-t border-line pt-6">
        <h2 class="text-xl font-semibold text-emerald-950">{{ $section['heading'] }}</h2>
        @foreach($section['paragraphs'] as $paragraph)
            <p class="mt-3 leading-relaxed text-stone-600">{{ $paragraph }}</p>
        @endforeach
    </section>
@endforeach
