@extends('layouts.app')

@section('title', 'Marketplace Templates & Creative Digital Assets - Noksha')

@section('content')
<div class="min-h-screen bg-[#ffffff] text-slate-800" 
     x-data="{ 
         density: localStorage.getItem('noksha_grid_density') || 'compact', 
         openDropdown: null 
     }">

    <!-- ========================================================================= -->
    <!-- 1. STICKY HORIZONTAL PILL FILTER & DISCOVERY STRIP (DIRECTLY BELOW NAVBAR) -->
    <!-- ========================================================================= -->
    <section class="sticky top-16 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/80 py-3 shadow-xs">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            
            <!-- Left & Center: Horizontal Scrollable Filter Strip -->
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-0.5 flex-1 min-w-0">
                
                <!-- Category Pills -->
                @php
                    $pillCategories = [
                        'all' => 'All Templates',
                        'ui-kits' => 'UI Kits',
                        'graphics' => 'Graphics & Vectors',
                        'mockups' => 'Mockups',
                        'social-media' => 'Social Media',
                        'illustrations' => 'Illustrations',
                        'icons' => 'Icons',
                    ];
                @endphp

                @foreach($pillCategories as $slug => $label)
                    @php
                        $isActive = ($categoryParam === $slug) || ($slug === 'all' && (empty($categoryParam) || $categoryParam === 'all'));
                    @endphp
                    <a href="{{ route('templates.index', array_merge(request()->except(['category', 'page']), $slug === 'all' ? [] : ['category' => $slug])) }}"
                       class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all shrink-0 {{ $isActive ? 'bg-[#20165c] text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-700 hover:text-[#20165c] border border-slate-200/60' }}">
                        {{ $label }}
                    </a>
                @endforeach

                <!-- Subtle Vertical Divider -->
                <div class="h-4 w-px bg-slate-200 shrink-0 mx-1"></div>

                <!-- License Filter Pill Dropdown -->
                <div class="relative shrink-0" @click.away="if(openDropdown === 'license') openDropdown = null">
                    @php
                        $isLicenseActive = in_array($license, ['free', 'premium', 'paid']);
                        $licenseLabel = match($license) {
                            'free' => 'Free',
                            'premium', 'paid' => 'Premium',
                            default => 'All Licenses'
                        };
                    @endphp
                    <button type="button" 
                            @click="openDropdown = openDropdown === 'license' ? null : 'license'"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all flex items-center gap-1.5 {{ $isLicenseActive ? 'bg-[#20165c] text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/60' }}">
                        <span>License: {{ $licenseLabel }}</span>
                        <svg class="w-3.5 h-3.5 transition-transform" :class="openDropdown === 'license' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="openDropdown === 'license'" x-cloak x-transition.origin.top.left
                         class="absolute left-0 mt-2 w-36 bg-white rounded-2xl shadow-xl border border-slate-200 py-1.5 z-40">
                        <a href="{{ route('templates.index', array_merge(request()->except(['license', 'price', 'page']))) }}"
                           class="block px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 {{ $license === 'all' || empty($license) ? 'text-[#20165c] bg-purple-50/50' : 'text-slate-700' }}">
                            All Licenses
                        </a>
                        <a href="{{ route('templates.index', array_merge(request()->except(['price', 'page']), ['license' => 'free'])) }}"
                           class="block px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 {{ $license === 'free' ? 'text-[#10b981] bg-emerald-50/50' : 'text-slate-700' }}">
                            Free Only
                        </a>
                        <a href="{{ route('templates.index', array_merge(request()->except(['price', 'page']), ['license' => 'premium'])) }}"
                           class="block px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 {{ in_array($license, ['premium', 'paid']) ? 'text-[#f47402] bg-orange-50/50' : 'text-slate-700' }}">
                            Premium Only
                        </a>
                    </div>
                </div>

                <!-- File Type Filter Pill Dropdown -->
                @php
                    $fileTypes = [
                        'all' => 'All Formats',
                        'fig' => '.FIG',
                        'psd' => '.PSD',
                        'ai' => '.AI',
                        'svg' => '.SVG',
                        'eps' => '.EPS',
                        'zip' => '.ZIP'
                    ];
                    $isFormatActive = !empty($fileType) && $fileType !== 'all';
                    $activeFileLabel = $fileTypes[$fileType] ?? 'All Formats';
                @endphp
                <div class="relative shrink-0" @click.away="if(openDropdown === 'format') openDropdown = null">
                    <button type="button" 
                            @click="openDropdown = openDropdown === 'format' ? null : 'format'"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all flex items-center gap-1.5 {{ $isFormatActive ? 'bg-[#20165c] text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/60' }}">
                        <span>Format: {{ $activeFileLabel }}</span>
                        <svg class="w-3.5 h-3.5 transition-transform" :class="openDropdown === 'format' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="openDropdown === 'format'" x-cloak x-transition.origin.top.left
                         class="absolute left-0 mt-2 w-44 bg-white rounded-2xl shadow-xl border border-slate-200 py-1.5 z-40">
                        @foreach($fileTypes as $fKey => $fLabel)
                            <a href="{{ route('templates.index', array_merge(request()->except(['file_type', 'page']), $fKey === 'all' ? [] : ['file_type' => $fKey])) }}"
                               class="block px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 {{ ($fileType === $fKey) || ($fKey === 'all' && empty($fileType)) ? 'text-[#20165c] bg-purple-50/50' : 'text-slate-700' }}">
                                {{ $fLabel }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Color Swatch Pill Filter -->
                @php
                    $colorSwatches = [
                        'purple' => ['bg' => 'bg-[#20165c]', 'name' => 'Royal Purple', 'code' => '#20165c'],
                        'tangerine' => ['bg' => 'bg-[#f47402]', 'name' => 'Tangerine', 'code' => '#f47402'],
                        'emerald' => ['bg' => 'bg-[#10b981]', 'name' => 'Emerald Green', 'code' => '#10b981'],
                        'dark' => ['bg' => 'bg-[#0f172a]', 'name' => 'Dark Slate', 'code' => '#0f172a'],
                        'white' => ['bg' => 'bg-[#ffffff] border border-slate-300', 'name' => 'Clean White', 'code' => '#ffffff'],
                    ];
                @endphp
                <div class="relative shrink-0 flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 rounded-full border border-slate-200/60" title="Filter by dominant palette">
                    <span class="text-[11px] font-semibold text-slate-500 mr-0.5 hidden sm:inline">Color:</span>
                    @foreach($colorSwatches as $cKey => $cData)
                        @php $isColorActive = ($color === $cKey); @endphp
                        <a href="{{ route('templates.index', array_merge(request()->except(['color', 'page']), $isColorActive ? [] : ['color' => $cKey])) }}"
                           class="w-4 h-4 rounded-full {{ $cData['bg'] }} transition-transform hover:scale-125 {{ $isColorActive ? 'ring-2 ring-offset-1 ring-[#20165c] scale-110' : '' }}"
                           title="{{ $cData['name'] }}">
                        </a>
                    @endforeach
                </div>

                <!-- Sort By Filter Pill Dropdown -->
                @php
                    $sortOptions = [
                        'newest' => 'Newest',
                        'popular' => 'Most Downloaded',
                        'price_low' => 'Price: Low to High',
                        'price_high' => 'Price: High to Low',
                    ];
                    $isSortActive = in_array($sort, ['popular', 'price_low', 'price_high']);
                    $activeSortLabel = $sortOptions[$sort] ?? 'Newest';
                @endphp
                <div class="relative shrink-0" @click.away="if(openDropdown === 'sort') openDropdown = null">
                    <button type="button" 
                            @click="openDropdown = openDropdown === 'sort' ? null : 'sort'"
                            class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition-all flex items-center gap-1.5 {{ $isSortActive ? 'bg-[#20165c] text-white shadow-sm' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200/60' }}">
                        <svg class="w-3.5 h-3.5 text-slate-400" :class="{ '!text-white': {{ $isSortActive ? 'true' : 'false' }} }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/></svg>
                        <span>Sort: {{ $activeSortLabel }}</span>
                        <svg class="w-3.5 h-3.5 transition-transform" :class="openDropdown === 'sort' ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="openDropdown === 'sort'" x-cloak x-transition.origin.top.left
                         class="absolute left-0 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-slate-200 py-1.5 z-40">
                        @foreach($sortOptions as $sKey => $sLabel)
                            <a href="{{ route('templates.index', array_merge(request()->except(['sort', 'page']), ['sort' => $sKey])) }}"
                               class="block px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 {{ $sort === $sKey || ($sKey === 'newest' && empty($sort)) ? 'text-[#20165c] bg-purple-50/50' : 'text-slate-700' }}">
                                {{ $sLabel }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Reset Link (Clear All) -->
                @if(request()->hasAny(['category', 'license', 'price', 'file_type', 'color', 'sort', 'q']))
                    <a href="{{ route('templates.index') }}"
                       class="px-2.5 py-1 text-xs font-semibold text-rose-600 hover:text-rose-700 hover:bg-rose-50 rounded-full transition-all inline-flex items-center gap-1 border border-rose-200 shrink-0"
                       title="Reset all active filters">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Clear all</span>
                    </a>
                @endif

            </div>

            <!-- Right: View Controls (Count & Grid Density Toggle) -->
            <div class="flex items-center gap-3 shrink-0">
                <!-- Total Results Counter -->
                <span class="text-xs font-medium text-slate-500 hidden md:inline-block whitespace-nowrap">
                    Showing <strong class="text-slate-800 font-semibold">{{ number_format($templates->total()) }}</strong> templates
                </span>

                <!-- Grid Density Toggle Buttons -->
                <div class="flex items-center p-0.5 bg-slate-100 rounded-xl border border-slate-200/80">
                    <!-- 3-Column Spacious Grid Button -->
                    <button type="button"
                            @click="density = 'spacious'; localStorage.setItem('noksha_grid_density', 'spacious')"
                            :class="density === 'spacious' ? 'bg-white text-[#20165c] shadow-xs' : 'text-slate-500 hover:text-slate-700'"
                            class="p-1.5 rounded-lg transition-all cursor-pointer"
                            title="3-Column Spacious Grid">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 4a1 1 0 011-1h3a1 1 0 011 1v12a1 1 0 01-1 1H3a1 1 0 01-1-1V4zm6 0a1 1 0 011-1h3a1 1 0 011 1v12a1 1 0 01-1 1H9a1 1 0 01-1-1V4zm6 0a1 1 0 011-1h3a1 1 0 011 1v12a1 1 0 01-1 1h-3a1 1 0 01-1-1V4z"/>
                        </svg>
                    </button>
                    <!-- 4-Column Compact Grid Button -->
                    <button type="button"
                            @click="density = 'compact'; localStorage.setItem('noksha_grid_density', 'compact')"
                            :class="density === 'compact' ? 'bg-white text-[#20165c] shadow-xs' : 'text-slate-500 hover:text-slate-700'"
                            class="p-1.5 rounded-lg transition-all cursor-pointer"
                            title="4-Column Compact Grid">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1H3a1 1 0 01-1-1V4zm5 0a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1H8a1 1 0 01-1-1V4zm5 0a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4zm5 0a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
                        </svg>
                    </button>
                </div>
            </div>

        </div>
    </section>

    <!-- ========================================================================= -->
    <!-- 2. FULL-WIDTH ASSET SHOWCASE GRID (NO SIDEBAR, FREEEPIK / MAGNIFIC STYLE)   -->
    <!-- ========================================================================= -->
    <main class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Active Search Banner (if keyword search is active) -->
        @if(!empty($queryStr))
            <div class="mb-6 p-4 rounded-2xl bg-purple-50/60 border border-purple-200/80 flex items-center justify-between gap-4 flex-wrap">
                <div class="flex items-center gap-2 text-sm text-slate-700">
                    <svg class="w-4 h-4 text-[#20165c]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Showing matching assets for <strong class="text-[#20165c]">"{{ $queryStr }}"</strong> ({{ number_format($templates->total()) }} found)</span>
                </div>
                <a href="{{ route('templates.index', request()->except(['q', 'page'])) }}" 
                   class="inline-flex items-center gap-1.5 text-xs text-rose-600 hover:text-rose-700 font-semibold hover:underline">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Clear search</span>
                </a>
            </div>
        @endif

        <!-- Responsive Pinterest-Style Masonry Grid with Density Switcher -->
        <div :class="density === 'spacious' ? 'columns-2 sm:columns-3 lg:columns-4 gap-5' : 'columns-2 sm:columns-3 lg:columns-4 xl:columns-5 gap-5'">
            @forelse($templates as $template)
                @php
                    $catName = $template->category ? $template->category->name : 'General';
                    $creator = $template->user ?? $template->owner;
                @endphp
                <div class="break-inside-avoid mb-5 inline-block w-full bg-white rounded-2xl border border-slate-200/80 overflow-hidden hover:shadow-xl hover:shadow-[#20165c]/8 transition-all duration-300 group">
                    
                    <!-- Thumbnail Container (Natural Aspect Ratio, No Cropping) -->
                    <div class="relative w-full overflow-hidden bg-slate-50 block">
                        <a href="{{ route('templates.show', $template->id) }}" class="block w-full">
                            <img src="{{ $template->thumbnail_url }}" 
                                 alt="{{ $template->title }}" 
                                 class="w-full h-auto block object-contain group-hover:scale-[1.03] transition-transform duration-500"
                                 loading="lazy"
                                 onerror="this.src='{{ asset('images/logo.png') }}'">
                        </a>

                        <!-- Top-Left Badge: Category Pill in Dark Translucent Glass -->
                        <span class="absolute top-3 left-3 z-10 bg-[#20165c]/85 backdrop-blur-sm text-white text-[11px] font-semibold px-2.5 py-1 rounded-full shadow-sm pointer-events-none">
                            {{ $catName }}
                        </span>

                        <!-- Top-Right Badge: Tier Indicator (Crisp & High-Contrast) -->
                        <div class="absolute top-3 right-3 z-10 pointer-events-none">
                            @if($template->price > 0 && ($template->is_paid ?? true))
                                <span class="bg-gradient-to-r from-[#f47402] to-amber-500 text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full shadow-sm">
                                    PREMIUM
                                </span>
                            @else
                                <span class="bg-[#10b981] text-white text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full shadow-sm">
                                    FREE
                                </span>
                            @endif
                        </div>

                        <!-- Top-Right Hover Action: Circular Floating Wishlist Button (Below Tier Badge, No Overlap) -->
                        <div class="absolute top-11 right-3 z-10 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                            @auth
                                <form action="{{ route('wishlist.store', $template->id) }}" method="POST" class="m-0 p-0">
                                    @csrf
                                    <button type="submit" 
                                            class="w-8 h-8 rounded-full bg-white/95 backdrop-blur shadow-md flex items-center justify-center text-[#20165c] hover:text-[#f47402] hover:scale-110 transition cursor-pointer" 
                                            title="Save to Wishlist">
                                        <i class="bi bi-heart-fill text-xs"></i>
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" 
                                   class="w-8 h-8 rounded-full bg-white/95 backdrop-blur shadow-md flex items-center justify-center text-[#20165c] hover:text-[#f47402] hover:scale-110 transition" 
                                   title="Save to Wishlist">
                                    <i class="bi bi-heart-fill text-xs"></i>
                                </a>
                            @endauth
                        </div>

                        <!-- Bottom Hover Bar: Quick View & Download -->
                        <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-black/75 via-black/35 to-transparent opacity-0 group-hover:opacity-100 transition-all duration-300 flex items-center justify-center pointer-events-none">
                            <a href="{{ route('templates.show', $template->id) }}" 
                               class="pointer-events-auto px-4 py-1.5 rounded-xl text-xs font-bold text-white bg-[#20165c]/95 hover:bg-[#20165c] backdrop-blur shadow-md flex items-center gap-1.5 transform translate-y-2 group-hover:translate-y-0 transition-all duration-300">
                                <span>View & Download</span>
                                <i class="bi bi-arrow-right text-xs"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Clean Pinterest-Inspired Card Footer Metadata -->
                    <div class="p-3.5 bg-white space-y-2">
                        <!-- Row 1: Title & Price -->
                        <div class="flex items-center justify-between gap-2.5">
                            <a href="{{ route('templates.show', $template->id) }}" 
                               class="font-semibold text-[#20165c] text-sm truncate hover:text-[#f47402] transition-colors" 
                               title="{{ $template->title }}">
                                {{ $template->title }}
                            </a>
                            <div class="shrink-0 text-right">
                                @if($template->price == 0 || !$template->is_paid)
                                    <span class="text-[#10b981] font-bold text-sm">Free</span>
                                @else
                                    <span class="text-[#f47402] font-bold text-sm">৳{{ number_format($template->price) }}</span>
                                @endif
                            </div>
                        </div>

                        <!-- Row 2: Creator, KYC Verified, Rating & File Format -->
                        <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100 text-xs">
                            <div class="flex items-center gap-1.5 min-w-0 text-slate-500 truncate">
                                <span class="truncate">
                                    @if($creator)
                                        <a href="{{ route('user.profile', $creator->username ?: $creator->id) }}" class="text-slate-700 hover:text-[#20165c] font-medium truncate">
                                            {{ $creator->name }}
                                        </a>
                                    @else
                                        <span class="text-slate-700 font-medium">Noksha Creator</span>
                                    @endif
                                </span>
                                @if($creator && $creator->isKycVerified())
                                    <i class="bi bi-patch-check-fill text-emerald-500 text-[11px] shrink-0" title="Verified Creator"></i>
                                @endif
                                <span class="text-slate-300">•</span>
                                <span class="inline-flex items-center text-amber-500 font-semibold shrink-0">
                                    <i class="bi bi-star-fill text-amber-400 text-[10px] mr-1"></i>{{ $template->average_rating ?? '5.0' }}
                                </span>
                            </div>
                            <span class="text-[11px] font-semibold uppercase text-slate-500 bg-slate-100 px-2 py-0.5 rounded shrink-0 font-mono">
                                {{ strtoupper($template->file_type ?: 'FIG') }}
                            </span>
                        </div>
                    </div>

                </div>
            @empty
                <!-- Polished Empty State -->
                <div class="col-span-full bg-slate-50 border border-slate-200/80 rounded-3xl p-12 sm:p-16 text-center my-6">
                    <div class="w-16 h-16 rounded-2xl bg-[#20165c]/10 border border-[#20165c]/20 text-[#20165c] mx-auto flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <h3 class="text-lg sm:text-xl font-bold text-[#121826]">No templates found matching your criteria</h3>
                    <p class="text-xs sm:text-sm text-slate-500 mt-2 max-w-md mx-auto">Try adjusting or clearing your category, license, format, color, or search filters to explore the rest of the marketplace.</p>
                    <div class="mt-6 flex items-center justify-center gap-3">
                        <a href="{{ route('templates.index') }}" 
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-[#20165c] hover:bg-[#181045] shadow-md transition-all">
                            <i class="bi bi-arrow-clockwise"></i>
                            <span>Reset Filters</span>
                        </a>
                    </div>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        @if($templates->hasPages())
            <div class="pt-8 pb-12 flex justify-center">
                {{ $templates->links() }}
            </div>
        @endif

    </main>
</div>
@endsection
