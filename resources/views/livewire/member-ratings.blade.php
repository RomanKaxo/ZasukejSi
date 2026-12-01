<div class="member-ratings flex flex-col gap-3">
    {{-- Left Side - Region Filter + Selected Profile with Quick Actions --}}
    <div class="w-full mx-auto xl:mx-0" style="max-width:510px;">
        {{-- Region Filter --}}
        <div class="flex justify-center rating-filter">
            <div class="w-full min-w-0">
                <label for="kraj" class="block rating-label">
                    {{ __('front.account.member.select_region') }}
                </label>
                <div class="relative rating-region-select" style="width:100%;max-width:510px;">
                    <select id="kraj" name="kraj" wire:model.live="region" class="appearance-none member-select" style="width:100%;height:60px;border-radius:8px;border:2px solid #E6E6E6;padding:0 66px 0 18px;font-family:'Poppins',sans-serif;font-weight:600;font-size:14px;color:#505050;background:#FFFFFF;">
                        <option value="">{{ __('front.account.member.select_region') }}</option>
                        @foreach($regions as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="absolute pointer-events-none flex items-center justify-center" style="top:50%;right:5px;transform:translateY(-50%);width:50px;height:50px;background:#F2F2F2;border-radius:6px;">
                        <svg width="10" height="5" viewBox="0 0 10 5" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 1L5 4L9 1" stroke="#DD3888" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </div>
            </div>
        </div>

    @php
        // home-5 / phone 360 px-1: the next girl in the queue peeks 30 px out
        // from under the card, 2 px below it, so the list reads as a stack.
        $peekProfile = $selectedProfile ? $profiles->first(fn ($p) => $p->id !== $selectedProfile->id) : null;
        $peekImage = $peekProfile?->getAllImages()->first()?->getUrl();
    @endphp
    <div class="w-full bg-white overflow-hidden mx-auto lg:mx-0 rating-photo-card {{ $selectedProfile ? 'rating-photo-card--stacked' : 'rounded-2xl' }}" style="max-width:510px;">
        @if($selectedProfile)
            @php
                // Real photos only — no stock model image standing in for a
                // profile that has none, and no canned service list.
                $ratingImageUrls = $selectedProfile->getAllImages()->map(fn($i) => $i->getUrl())->values()->all();
                if (empty($ratingImageUrls) && $selectedProfile->getFirstImageUrl()) {
                    $ratingImageUrls = [$selectedProfile->getFirstImageUrl()];
                }
                $ratingServices = ($selectedProfile->services && $selectedProfile->services->count() > 0)
                    ? $selectedProfile->services->pluck('name')
                    : collect();
                $ratingVisibleServices = $ratingServices->take(10);
                $ratingMoreServicesCount = $ratingServices->count() - $ratingVisibleServices->count();
                $ratingSlideCount = count($ratingImageUrls) + 1;
            @endphp
            {{-- Profile Image Container with Overlays --}}
            <div class="relative h-full" wire:key="rating-card-{{ $selectedProfile->id }}" x-data="{ currentIndex: 0, images: @js($ratingImageUrls), slideCount: {{ $ratingSlideCount }}, slideHeight: 610, updateSlideHeight() { const slide = this.$refs.track ? this.$refs.track.querySelector('.rating-photo-slide') : null; if (slide) { this.slideHeight = slide.offsetHeight; } } }" x-init="updateSlideHeight(); window.addEventListener('resize', () => updateSlideHeight())">
                {{-- Profile Photo (vertical slide filmstrip) --}}
                <div class="absolute inset-0 rating-photo-clip" style="overflow:hidden;">
                    <div class="transition-transform duration-300 ease-in-out" x-ref="track" :style="`transform:translateY(-${currentIndex * slideHeight}px);`">
                        <template x-for="(url, index) in images" :key="index">
                            <img
                                :src="url"
                                alt="{{ $selectedProfile->display_name }}"
                                class="w-full object-cover rating-photo-slide"
                            >
                        </template>

                        {{-- Final slide: Services --}}
                        <div class="w-full rating-photo-slide rating-services-slide" style="background:linear-gradient(180deg, #A4A4A4 0%, #E8E8E8 100%);box-sizing:border-box;">
                            <h3 style="font-family:'Poppins',sans-serif;font-weight:700;font-size:18px;color:#505050;margin-bottom:16px;padding-top:23px;">
                                {{ __('front.profiles.detail_page.services') }}
                            </h3>
                            <div class="flex flex-wrap" style="gap:10px;">
                                @foreach($ratingVisibleServices as $serviceName)
                                    <span class="inline-flex items-center justify-center" style="height:35px;padding:0 16px;border:2px solid #F2F2F2;border-radius:999px;background:#FFFFFF;font-family:'Poppins',sans-serif;font-weight:500;font-size:11px;color:#505050;">
                                        {{ $serviceName }}
                                    </span>
                                @endforeach
                                @if($ratingMoreServicesCount > 0)
                                    <span class="inline-flex items-center justify-center" style="width:138px;height:35px;border:2px solid #F2F2F2;border-radius:999px;background:transparent;font-family:'Poppins',sans-serif;font-weight:500;font-size:11px;color:#505050;">
                                        + {{ __('front.profiles.detail_page.more_services', ['count' => $ratingMoreServicesCount]) }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Gradient Overlay --}}
                <div class="absolute inset-0 rating-photo-clip bg-gradient-to-t from-black/80 via-black/20 to-transparent" x-show="currentIndex < images.length"></div>

                {{-- Vertical photo pagination dots (side) --}}
                <div class="absolute flex flex-col z-10 rating-pagination-dots" x-show="slideCount > 1">
                    <template x-for="index in slideCount" :key="index">
                        <button
                            type="button"
                            @click="currentIndex = index - 1"
                            class="rounded-full transition-colors duration-200 rating-dot"
                            x-bind:class="currentIndex === (index - 1) ? 'is-active' : ''"
                            x-bind:aria-label="index"
                        ></button>
                    </template>
                </div>

                {{-- Mobile carousel nav arrows --}}
                <button
                    type="button"
                    @click="currentIndex = currentIndex > 0 ? currentIndex - 1 : slideCount - 1"
                    x-show="slideCount > 1"
                    class="rating-nav-arrow absolute top-1/2 -translate-y-1/2 items-center justify-center z-10"
                    style="left:-25px;"
                    aria-label="{{ __('front.a11y.previous') }}"
                >
                    <svg width="11" height="14" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M0 6L10 0V12L0 6Z" fill="#DD3888"/>
                    </svg>
                </button>
                <button
                    type="button"
                    @click="currentIndex = currentIndex < slideCount - 1 ? currentIndex + 1 : 0"
                    x-show="slideCount > 1"
                    class="rating-nav-arrow absolute top-1/2 -translate-y-1/2 items-center justify-center z-10"
                    style="right:-25px;"
                    aria-label="{{ __('front.a11y.next') }}"
                >
                    <svg width="11" height="14" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10 6L0 0V12L10 6Z" fill="#DD3888"/>
                    </svg>
                </button>

                {{-- Profile Info & Actions Overlay (Top) --}}
                <div class="absolute top-3 md:top-4 left-0 right-0 py-3 md:py-5 lg:py-6 z-10 rating-overlay-top">
                    {{-- Profile Name + Action Badges (name+badges left column, close button stretched right column) --}}
                    <div class="flex items-stretch gap-2 rating-name-row">
                        <div class="flex flex-col justify-between gap-2 min-w-0 rating-name-col">
                            <h2 class="truncate rating-profile-name" style="font-family:'Poppins',sans-serif;font-weight:700;color:#FFFFFF;filter:drop-shadow(0 0 8px rgba(0,0,0,0.4));">
                                {{ $selectedProfile->display_name }}
                                @if($selectedProfile->age)
                                    <span style="font-weight:700;color:#FFFFFF;">({{ $selectedProfile->age }})</span>
                                @endif
                            </h2>

                            <div class="hidden md:flex items-center gap-2">
                                <a href="{{ route('profiles.show', $selectedProfile) }}"
                                   class="flex items-center justify-center"
                                   style="width:120px;height:30px;border-radius:8px;background:#DD3888;font-family:'Poppins',sans-serif;font-weight:600;font-size:13px;color:#FFFFFF;">
                                    {{ __('front.profiles.list.detail_visit') }}
                                </a>
                                @if($messageRouteAvailable ?? \Illuminate\Support\Facades\Route::has('messages.show'))
                                    <a href="{{ route('messages.show', $selectedProfile->user) }}"
                                       class="flex items-center justify-center"
                                       style="width:76px;height:30px;border-radius:8px;background:#DD3888;font-family:'Poppins',sans-serif;font-weight:600;font-size:13px;color:#FFFFFF;">
                                        {{ __('front.member.ratings.message_short') }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        <button
                            wire:click="skipProfile"
                            wire:loading.attr="disabled"
                            class="flex items-center justify-center ml-auto flex-shrink-0 rating-close-btn"
                            style="border-radius:8px;background:#5C2D62;"
                            title="{{ __('front.member.ratings.skip') }}"
                        >
                            <svg width="24" height="24" fill="none" stroke="#FFFFFF" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                </div>

                {{-- Mobile-only Quick Actions overlay (Uložit / Profil / Zpráva) --}}
                <div class="absolute left-0 right-0 flex md:hidden items-center justify-start z-10" style="bottom:24px;padding-left:20px;">
                    <button
                        wire:click="toggleFavorite"
                        wire:loading.attr="disabled"
                        class="flex items-center justify-center flex-shrink-0
                            {{ $isFavorited ? 'ring-2 ring-white' : '' }}"
                        style="height:40px;padding:0 17px;border-radius:8px;background:#DD3888;margin-right:45px;"
                        title="{{ $isFavorited ? __('front.favorites.remove') : __('front.favorites.add') }}"
                    >
                        <span style="font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF;">{{ __('front.member.ratings.save') }}</span>
                    </button>

                    <a href="{{ route('profiles.show', $selectedProfile) }}"
                       class="flex items-center justify-center gap-1.5 flex-shrink-0"
                       style="height:40px;padding:0 13px;border-radius:8px;background:#FFFFFF;box-shadow:4px 4px 4px #00000040;margin-right:10px;">
                        <span style="font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#DD3888;">{{ __('front.member.ratings.profile_link') }}</span>
                        <x-icons name="User" class="w-6 h-6 text-[#DD3888]" :strokeWidth="3" />
                    </a>

                    @if($messageRouteAvailable ?? \Illuminate\Support\Facades\Route::has('messages.show'))
                        <a href="{{ route('messages.show', $selectedProfile->user) }}"
                           class="flex items-center justify-center flex-shrink-0"
                           style="width:40px;height:40px;border-radius:8px;background:#FFFFFF;box-shadow:4px 4px 4px #00000040;">
                            <x-icons name="MessageCircleMore" class="w-6 h-6 text-[#DD3888]" :strokeWidth="2" />
                        </a>
                    @endif
                </div>

                {{-- Rating refusal message (e.g. own profile / members only) --}}
                @if($ratingError)
                    <div class="absolute left-0 right-0 z-20 flex justify-center" style="bottom:110px;">
                        <p class="text-center px-4 py-2 rounded-lg" style="max-width:90%;background:#FFFFFFEE;font-family:'Poppins',sans-serif;font-weight:500;font-size:13px;color:#DD3888;">
                            {{ $ratingError }}
                        </p>
                    </div>
                @endif

                {{-- Rating & Favorite Buttons (Bottom, desktop only) --}}
                <div class="absolute left-0 right-0 hidden md:flex items-center justify-center z-10 rating-actions" style="bottom:47px;">
                    <p class="rating-actions__label">{{ __('front.member.ratings.your_rating') }}</p>
                    {{-- Favorite Button (Heart) --}}
                    <div class="relative" wire:key="rating-action-heart">
                        <button
                            wire:click="toggleFavorite"
                            wire:loading.attr="disabled"
                            class="flex items-center justify-center gap-1.5 shrink-0 text-white
                                {{ $isFavorited ? 'ring-2 ring-white' : '' }}"
                            style="width:100px;height:45px;border-radius:8px;background:#DD3888;box-shadow:4px 4px 4px #00000040;"
                            title="{{ $isFavorited ? __('front.favorites.remove') : __('front.favorites.add') }}"
                        >
                            <span wire:loading wire:target="toggleFavorite" class="text-xs text-white">...</span>
                            <span wire:loading.remove wire:target="toggleFavorite" style="font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF;">{{ __('front.member.ratings.save') }}</span>
                            <x-icons wire:loading.remove wire:target="toggleFavorite" name="heart" class="w-5 h-5 text-white" :strokeWidth="2" :fill="$isFavorited" />
                        </button>
                    </div>

                    {{-- 100% Rating --}}
                    <div class="relative" wire:key="rating-action-high">
                        <button
                            wire:click="rateProfile({{ $ratingOptions['high'] }})"
                            wire:loading.attr="disabled"
                            class="flex items-center justify-center gap-1.5 shrink-0 text-white
                                {{ $userPercentage === $ratingOptions['high'] ? 'ring-2 ring-white' : '' }}"
                            style="width:100px;height:45px;border-radius:8px;background:#00B80F;box-shadow:4px 4px 4px #00000040;"
                            title="{{ __('front.member.ratings.rate_100') }}"
                        >
                            <span style="font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF;">{{ $ratingOptions['high'] }} %</span>
                            <x-icons name="happy-smile" class="w-6 h-6 text-white" />
                        </button>
                    </div>

                    {{-- 70% Rating --}}
                    <div class="relative" wire:key="rating-action-mid">
                        <button
                            wire:click="rateProfile({{ $ratingOptions['mid'] }})"
                            wire:loading.attr="disabled"
                            class="flex items-center justify-center gap-1.5 shrink-0 text-white
                                {{ $userPercentage === $ratingOptions['mid'] ? 'ring-2 ring-white' : '' }}"
                            style="width:100px;height:45px;border-radius:8px;background:#FFB700;box-shadow:4px 4px 4px #00000040;"
                            title="{{ __('front.member.ratings.rate_70') }}"
                        >
                            <span style="font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF;">{{ $ratingOptions['mid'] }} %</span>
                            <x-icons name="smile" class="w-5 h-5 text-white" />
                        </button>
                    </div>

                    {{-- 30% Rating --}}
                    <div class="relative" wire:key="rating-action-low">
                        <button
                            wire:click="rateProfile({{ $ratingOptions['low'] }})"
                            wire:loading.attr="disabled"
                            class="flex items-center justify-center gap-1.5 shrink-0 text-white
                                {{ $userPercentage === $ratingOptions['low'] ? 'ring-2 ring-white' : '' }}"
                            style="width:100px;height:45px;border-radius:8px;background:#F47216;box-shadow:4px 4px 4px #00000040;"
                            title="{{ __('front.member.ratings.rate_30') }}"
                        >
                            <span style="font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF;">{{ $ratingOptions['low'] }} %</span>
                            <x-icons name="meh" class="w-5 h-5 text-white" />
                        </button>
                    </div>
                </div>
            </div>
        @else
            {{-- No Profile Selected State --}}
            <div class="flex-1 flex items-center justify-center">
                <div class="text-center p-6 md:p-8">
                    <svg class="mx-auto h-14 w-14 md:h-20 md:w-20 text-gray-300 mb-3 md:mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" 
                            d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                    </svg>
                    <h3 class="text-lg md:text-xl font-medium text-gray-700 mb-2">{{ __('front.member.ratings.select_profile') }}</h3>
                    <p class="text-sm md:text-base text-gray-500">{{ __('front.member.ratings.select_profile_desc') }}</p>
                </div>
            </div>
        @endif
    </div>
    @if($selectedProfile)
        <div class="rating-peek mx-auto lg:mx-0" aria-hidden="true"
             @if($peekImage) style="background-image:url('{{ $peekImage }}');" @endif></div>
    @endif

    @if($selectedProfile)
        {{-- Mobile-only Rating Buttons (100% / 70% / 30%) --}}
        <div class="flex md:hidden flex-col items-center rating-mobile-rate" wire:key="rating-mobile-rate-{{ $selectedProfile->id }}">
            <p style="font-family:'Poppins',sans-serif;font-weight:500;font-size:13px;line-height:20px;color:#A3A3A3;">
                {{ __('front.member.ratings.your_rating') }}
            </p>
            <div class="flex w-full items-center justify-center gap-[6px]" style="margin-top:10px;">
                <button
                    wire:click="rateProfile({{ $ratingOptions['high'] }})"
                    wire:loading.attr="disabled"
                    class="flex items-center justify-center gap-1 text-white flex-shrink-0
                        {{ $userPercentage === $ratingOptions['high'] ? 'ring-2 ring-[#00B80F]' : '' }}"
                    style="flex:1 1 0;height:50px;border-radius:8px;background:#00B80F;"
                    title="{{ __('front.member.ratings.rate_100') }}"
                >
                    <span style="font-family:'Poppins',sans-serif;font-weight:600;font-size:14px;color:#FFFFFF;">{{ $ratingOptions['high'] }} %</span>
                    <x-icons name="happy-smile" class="w-5 h-5 text-white" />
                </button>
                <button
                    wire:click="rateProfile({{ $ratingOptions['mid'] }})"
                    wire:loading.attr="disabled"
                    class="flex items-center justify-center gap-1 text-white flex-shrink-0
                        {{ $userPercentage === $ratingOptions['mid'] ? 'ring-2 ring-[#FFB700]' : '' }}"
                    style="flex:1 1 0;height:50px;border-radius:8px;background:#FFB700;"
                    title="{{ __('front.member.ratings.rate_70') }}"
                >
                    <span style="font-family:'Poppins',sans-serif;font-weight:600;font-size:14px;color:#FFFFFF;">{{ $ratingOptions['mid'] }} %</span>
                    <x-icons name="smile" class="w-5 h-5 text-white" />
                </button>
                <button
                    wire:click="rateProfile({{ $ratingOptions['low'] }})"
                    wire:loading.attr="disabled"
                    class="flex items-center justify-center gap-1 text-white flex-shrink-0
                        {{ $userPercentage === $ratingOptions['low'] ? 'ring-2 ring-[#F47216]' : '' }}"
                    style="flex:1 1 0;height:50px;border-radius:8px;background:#F47216;"
                    title="{{ __('front.member.ratings.rate_30') }}"
                >
                    <span style="font-family:'Poppins',sans-serif;font-weight:600;font-size:14px;color:#FFFFFF;">{{ $ratingOptions['low'] }} %</span>
                    <x-icons name="meh" class="w-5 h-5 text-white" />
                </button>
            </div>
        </div>
    @endif
    </div>

    {{-- Right Side - Profile List --}}
    <div class="w-full lg:flex-1 lg:min-w-0 flex flex-col rating-history-col">
        <p class="rating-label">{{ __('front.member.ratings.your_history') }}</p>
    <div class="w-full flex flex-col relative rating-history-panel">
        {{-- Scrollable Profile List --}}
        <div class="flex-1 overflow-y-auto min-h-0 ratings-history-scroll">
            @forelse($profiles as $profile)
                @php
                    // All three figures come from the eager-loaded query in
                    // MemberRatings::availableProfilesQuery(), so this loop
                    // issues no additional database queries.
                    // The percentage the member actually chose. Deriving it back
                    // from the star mirror drew a 70% rating as 80%.
                    $userRating = $profile->ratings->first();
                    // Neohodnocená dívka nemá „0 %“, ale žádné hodnocení (audit V5).
                    $hasUserRating = $userRating !== null && $userRating->percentage !== null;
                    $userRatingPercent = (int) ($userRating?->percentage ?? 0);
                    $avgRatingPercent = ($profile->others_count ?? 0) > 0 ? round((float) ($profile->others_avg_percentage ?? 0), 1) : 0;
                    $ratingBarColor = fn ($percent) => \App\Support\RatingScale::color((float) $percent);
                @endphp
                <button
                    wire:click="selectProfile({{ $profile->id }})"
                    wire:key="profile-{{ $profile->id }}"
                    class="rating-history-item flex items-center gap-3 transition-shadow duration-150
                        {{ $selectedProfileId === $profile->id ? 'is-selected' : '' }}"
                >
                    {{-- Thumbnail --}}
                    <div class="overflow-hidden flex-shrink-0 bg-gradient-to-br from-primary-100 to-secondary-100" style="width:64px;height:80px;border-radius:8px;">
                        @if($profile->getAllImages()->count() > 0)
                            <img
                                src="{{ $profile->getAllImages()->first()->getUrl() }}"
                                alt="{{ $profile->display_name }}"
                                class="w-full h-full object-cover"
                            >
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-primary-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                        @endif
                    </div>

                    {{-- Profile Info and Rating Bars --}}
                    <div class="flex-1 min-w-0 text-left rating-history-item__body">
                        {{-- Name and Profile Link --}}
                        <div class="flex items-start justify-between gap-2 rating-history-item__head">
                            <h4 class="truncate rating-history-item__name">{{ $profile->display_name }}</h4>
                            <a href="{{ route('profiles.show', $profile) }}"
                               onclick="event.stopPropagation()"
                               class="whitespace-nowrap rating-history-item__link">
                                {{ __('front.member.ratings.profile_link') }}
                            </a>
                        </div>

                        {{-- Rating Bars --}}
                        <div class="rating-history-item__bars">
                            {{-- Your Rating --}}
                            <div class="flex items-center gap-2">
                                <div class="rounded-full overflow-hidden bg-gray-200 flex-shrink-0" style="width:70px;height:10px;">
                                    <div class="h-full rounded-full" style="width: {{ $userRatingPercent }}%;background:{{ $ratingBarColor($userRatingPercent) }};"></div>
                                </div>
                                <span style="font-family:'Poppins',sans-serif;font-weight:400;font-size:14px;color:#505050;">
                                    {{ __('front.member.ratings.your_rating_label') }}: <span style="font-weight:700;">@if($hasUserRating){{ number_format($userRatingPercent, 0) }} %@else<span aria-label="{{ __('front.member.ratings.not_rated') }}">—</span>@endif</span>
                                </span>
                            </div>
                            {{-- Others Rating --}}
                            @can('view-ratings')
                            <div class="flex items-center gap-2">
                                <div class="rounded-full overflow-hidden bg-gray-200 flex-shrink-0" style="width:70px;height:10px;">
                                    <div class="h-full rounded-full" style="width: {{ $avgRatingPercent }}%;background:{{ $ratingBarColor($avgRatingPercent) }};"></div>
                                </div>
                                <span style="font-family:'Poppins',sans-serif;font-weight:400;font-size:14px;color:#505050;">
                                    {{ __('front.member.ratings.others_rating_label') }}: <span style="font-weight:700;">{{ number_format($avgRatingPercent, 0) }} %</span>
                                </span>
                            </div>
                            @else
                            <span class="block text-[10px] leading-tight text-primary-700">
                                {{ __('front.membership.locked_rating') }}
                            </span>
                            @endcan
                        </div>
                    </div>
                </button>
            @empty
                <div class="p-6 md:p-8 text-center">
                    <svg class="mx-auto h-10 w-10 md:h-12 md:w-12 text-gray-300 mb-2 md:mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                    <p class="text-sm text-gray-500">{{ __('front.member.ratings.no_profiles') }}</p>
                </div>
            @endforelse

            @if($profiles->hasPages())
                <div class="flex items-center justify-center gap-2" style="padding:12px 0 24px;">
                    <button
                        type="button"
                        wire:click="previousPage"
                        wire:loading.attr="disabled"
                        @disabled($profiles->onFirstPage())
                        class="flex items-center justify-center disabled:opacity-40 disabled:cursor-not-allowed"
                        style="width:36px;height:36px;border-radius:8px;background:#F2F2F2;">
                        <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M7 1L1 7L7 13" stroke="#5C2D62" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <span style="font-family:'Poppins',sans-serif;font-weight:500;font-size:13px;color:#505050;">
                        {{ $profiles->currentPage() }} / {{ $profiles->lastPage() }}
                    </span>

                    <button
                        type="button"
                        wire:click="nextPage"
                        wire:loading.attr="disabled"
                        @disabled(! $profiles->hasMorePages())
                        class="flex items-center justify-center disabled:opacity-40 disabled:cursor-not-allowed"
                        style="width:36px;height:36px;border-radius:8px;background:#F2F2F2;">
                        <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 1L7 7L1 13" stroke="#5C2D62" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            @endif
        </div>

        {{-- Bottom fade hinting more content below (home-5, phone 360 px-1) --}}
        <div class="rating-history-fade absolute left-0 right-0 bottom-0 pointer-events-none"></div>
    </div>

    <div class="flex rating-favorites-wrap">
        <a href="{{ route('account.member.favorites') }}"
           class="flex items-center justify-center w-[310px] md:w-[311px] max-w-full"
           style="height:60px;border-radius:8px;background:#5C2D62;font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF;">
            {{ __('front.member.ratings.open_favorites', ['count' => auth()->user()->favoriteProfiles()->count()]) }}
        </a>
    </div>
    </div>
    {{-- Figma home-5 (1920) / phone 360 px-1. Scoped to .member-ratings so it
         wins over the older rules in components.css without touching them. --}}
    <style>
        .member-ratings .rating-label { font-family: 'Poppins', sans-serif; font-weight: 400; font-size: 14px; line-height: 21px; color: #505050; padding: 0; margin-bottom: 7px; }
        .member-ratings .rating-filter { padding-bottom: 30px; }
        .member-ratings .rating-photo-card--stacked { border-radius: 16px 16px 0 0; }
        .member-ratings .rating-peek { width: 100%; max-width: 510px; height: 30px; margin-top: 2px; border-radius: 0 0 15px 15px; background: #E8E8E8 center 30% / cover no-repeat; }
        .member-ratings .rating-pagination-dots { right: 63px; top: 309px; gap: 9px; }
        .member-ratings .rating-dot { display: block; width: 14px; height: 14px; background: #FFFFFF; border: 1.5px solid #FFFFFF; }
        .member-ratings .rating-dot.is-active { background: #DD3888; }
        .member-ratings .rating-actions { gap: 5px; }
        .member-ratings .rating-actions__label { position: absolute; left: 0; right: 0; bottom: 100%; margin-bottom: 12px; text-align: center; font-family: 'Poppins', sans-serif; font-weight: 500; font-size: 13px; line-height: 20px; color: #FFFFFF; text-shadow: 0 1px 4px rgba(0, 0, 0, 0.35); }

        .member-ratings .rating-history-col .rating-label { margin-top: -1px; margin-bottom: 9px; }
        .member-ratings .rating-history-panel { height: 643px; background: transparent; padding: 0; }
        .member-ratings .ratings-history-scroll { margin-left: -4px; padding-left: 4px; scrollbar-width: auto; scrollbar-color: #5C2D62 #F4F4F4; }
        .member-ratings .ratings-history-scroll::-webkit-scrollbar { width: 12px; }
        .member-ratings .ratings-history-scroll::-webkit-scrollbar-track { background: #F4F4F4; border-radius: 99px; }
        .member-ratings .ratings-history-scroll::-webkit-scrollbar-thumb { background: #5C2D62; border: 2px solid #F4F4F4; border-radius: 99px; }
        .member-ratings .rating-history-item { width: 280px; max-width: calc(100% - 18px); height: 100px; margin-bottom: 10px; padding: 0 11px; background: #FFFFFF; border-radius: 10px; box-shadow: 0 4px 10px rgba(92, 45, 98, 0.1); }
        .member-ratings .rating-history-item:hover { box-shadow: 0 6px 14px rgba(92, 45, 98, 0.16); }
        .member-ratings .rating-history-item.is-selected { box-shadow: 0 0 0 2px #DD3888, 0 4px 10px rgba(92, 45, 98, 0.1); }
        .member-ratings .rating-history-item { gap: 16px; }
        .member-ratings .rating-history-item__head { margin-bottom: 0; }
        .member-ratings .rating-history-item__bars { margin-top: 2px; }
        .member-ratings .rating-history-item__bars > div { height: 21px; }
        .member-ratings .rating-history-item__bars span { line-height: 21px; }
        .member-ratings .rating-history-item__name { font-family: 'Poppins', sans-serif; font-weight: 700; font-size: 18px; line-height: 27px; color: #505050; }
        .member-ratings .rating-history-item__link { font-family: 'Poppins', sans-serif; font-weight: 500; font-size: 11px; line-height: 20px; color: #DD3888; text-decoration: underline; text-transform: lowercase; margin-top: 4px; }
        .member-ratings .rating-history-fade { display: block; left: 0; right: 18px; height: 90px; border-radius: 0; background: linear-gradient(to bottom, rgba(255, 255, 255, 0) 0%, rgba(255, 255, 255, 0.92) 85%, #FFFFFF 100%); backdrop-filter: none; -webkit-backdrop-filter: none; }
        .member-ratings .rating-favorites-wrap { margin-top: 30px; justify-content: flex-start; }

        @media (min-width: 768px) {
            .member-ratings .rating-overlay-top { padding-top: 39px; }
            .member-ratings .rating-name-col { gap: 6px; }
        }
        @media (max-width: 767px) {
            .member-ratings .rating-label { margin-bottom: 6px; }
            .member-ratings .rating-filter { padding-bottom: 25px; }
            .member-ratings .rating-photo-card { overflow: visible; }
            .member-ratings .rating-photo-clip { border-radius: inherit; }
            .member-ratings .rating-peek { height: 23px; }
            .member-ratings .rating-overlay-top { top: 0; padding-top: 20px; }
            .member-ratings .rating-name-row { align-items: center; }
            .member-ratings .rating-nav-arrow { display: flex; width: 44px; height: 44px; border-radius: 9999px; background: #FFFFFF; }
            .member-ratings .rating-mobile-rate { margin-top: 15px; }
            .member-ratings .rating-history-col { margin-top: 42px; }
            .member-ratings .rating-pagination-dots { right: 33px; top: 50%; transform: translateY(-50%); gap: 7px; }
            .member-ratings .rating-dot { width: 15px; height: 15px; }
        }
        @media (max-width: 1279px) {
            .member-ratings .rating-history-col { max-width: 510px; margin-left: auto; margin-right: auto; }
        }
        @media (min-width: 1280px) {
            .member-ratings { display: grid; grid-template-columns: 510px 310px; column-gap: 27px; margin-left: -4px; }
        }
    </style>
</div>
