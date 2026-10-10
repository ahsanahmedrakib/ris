@extends('layouts.website')

@section('content')

    {{-- Hero --}}
    <section class="relative bg-cover bg-center overflow-hidden py-16 sm:py-20"
        style="background-image: url('{{ asset('assets/banner.png') }}')">
        <div class="absolute inset-0 bg-linear-to-r from-ris-dark via-ris-accent to-ris-light opacity-90"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center reveal">
            <h1 class="font-heading font-bold text-3xl sm:text-4xl text-white">স্কুলের সুবিধা</h1>
            <p class="mt-3 text-white/70 text-lg">আমাদের আধুনিক সুবিধাসমূহ</p>
        </div>
    </section>

    <section class="py-16 sm:py-20 bg-white section-pattern-grid relative overflow-hidden">
        <div class="absolute top-10 right-10 w-40 h-40 bg-ris-primary/5 rounded-full pointer-events-none"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="text-center max-w-2xl mx-auto mb-12 reveal">
                <h2 class="font-heading font-bold text-2xl sm:text-3xl text-ris-dark">আমাদের সুবিধাসমূহ</h2>
                <p class="mt-3 text-gray-500">শিক্ষার্থীদের সর্বোত্তম অভিজ্ঞতা নিশ্চিত করার জন্য আমরা বিভিন্ন আধুনিক সুবিধা প্রদান করি।</p>
            </div>

            @if ($facilities->isEmpty())
                <div class="text-center py-12">
                    <p class="text-gray-400">শীঘ্রই সুবিধাসমূহ যোগ করা হবে।</p>
                </div>
            @else
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 reveal-stagger">
                    @foreach ($facilities as $facility)
                        <div class="bg-white rounded-2xl overflow-hidden shadow-card hover:shadow-card-hover transition-all duration-300 hover:-translate-y-1 group reveal">
                            <div class="relative h-44 bg-gray-100 overflow-hidden">
                                @if ($facility->image)
                                    <img src="{{ \App\Support\Media::images()->url($facility->image) }}"
                                        alt="{{ $facility->title }}"
                                        class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-300">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-gray-300">
                                        <svg class="w-14 h-14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                @endif
                            </div>
                            <div class="p-5">
                                <h3 class="font-heading font-bold text-base text-ris-dark group-hover:text-ris-primary transition-colors">{{ $facility->title }}</h3>
                                <p class="mt-2 text-sm text-gray-500 leading-relaxed">{{ $facility->description }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

@endsection