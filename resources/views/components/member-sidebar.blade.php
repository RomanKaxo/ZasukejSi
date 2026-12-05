<div>
{{-- Mobile member navigation lives in the header menu. --}}

{{-- Sidebar --}}
<aside
    class="hidden md:block w-full md:w-[210px] md:relative bg-white"
>
    <!-- Navigation Menu -->
    <nav class="p-6 md:p-0" aria-label="{{ __('a11y.member_navigation') }}">
        {{-- Figma: 210×50 buttons on a 60 px pitch (10 px gap). --}}
        <ul class="space-y-[10px]">
            {{-- Ratings Section --}}
            <li>
                <a href="{{ route('account.member.ratings') }}"
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('account.member.ratings') ? 'active' : '' }}">
                    <svg class="w-[20px] h-[20px] mr-3" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M5.83464 17.5H14.168M10.0013 2.5V17.5M2.5013 5.83333H4.16797C5.83464 5.83333 8.33464 5 10.0013 4.16667C11.668 5 14.168 5.83333 15.8346 5.83333H17.5013M13.3346 13.3333L15.8346 6.66667L18.3346 13.3333C17.6096 13.875 16.7346 14.1667 15.8346 14.1667C14.9346 14.1667 14.0596 13.875 13.3346 13.3333ZM1.66797 13.3333L4.16797 6.66667L6.66797 13.3333C5.94297 13.875 5.06797 14.1667 4.16797 14.1667C3.26797 14.1667 2.39297 13.875 1.66797 13.3333Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    {{ __('front.account.member.ratings_nav') }}
                </a>
            </li>

            {{-- My Favorites Section --}}
            <li>
                <a href="{{ route('account.member.favorites') }}"
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('account.member.favorites') ? 'active' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    {{ __('front.account.member.favorites') }}
                </a>
            </li>

            {{-- Girls of the Month Section --}}
            <li>
                <a href="{{ route('account.member.girls-of-month') }}"
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('account.member.girls-of-month') ? 'active' : '' }}">
                    <svg class="w-[20px] h-[20px] mr-3" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6.66667 1.66675V5.00008M13.3333 1.66675V5.00008M2.5 8.33342H17.5M6.66667 11.6667H6.675M10 11.6667H10.0083M13.3333 11.6667H13.3417M6.66667 15.0001H6.675M10 15.0001H10.0083M13.3333 15.0001H13.3417M4.16667 3.33341H15.8333C16.7538 3.33341 17.5 4.07961 17.5 5.00008V16.6667C17.5 17.5872 16.7538 18.3334 15.8333 18.3334H4.16667C3.24619 18.3334 2.5 17.5872 2.5 16.6667V5.00008C2.5 4.07961 3.24619 3.33341 4.16667 3.33341Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    {{ __('front.account.member.girls_of_month') }}
                </a>
            </li>

            {{-- Girls Archive Section --}}
            <li>
                <a href="{{ route('account.member.archive') }}"
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('account.member.archive') ? 'active' : '' }}">
                    <svg class="w-[20px] h-[20px] mr-3" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M2.5 10C2.5 11.4834 2.93987 12.9334 3.76398 14.1668C4.58809 15.4001 5.75943 16.3614 7.12987 16.9291C8.50032 17.4968 10.0083 17.6453 11.4632 17.3559C12.918 17.0665 14.2544 16.3522 15.3033 15.3033C16.3522 14.2544 17.0665 12.918 17.3559 11.4632C17.6453 10.0083 17.4968 8.50032 16.9291 7.12987C16.3614 5.75943 15.4001 4.58809 14.1668 3.76398C12.9334 2.93987 11.4834 2.5 10 2.5C7.90329 2.50789 5.89081 3.32602 4.38333 4.78333L2.5 6.66667M6.66667 6.66667H2.5V2.5M10 5.83333V10L13.3333 11.6667" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    {{ __('front.account.member.archive') }}
                </a>
            </li>

            {{-- Reported Girls Section --}}
            <li>
                <a href="{{ route('account.member.reported') }}"
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('account.member.reported') ? 'active' : '' }}">
                    <svg class="w-[20px] h-[20px] mr-3" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M10.0007 7.50012V10.8335M10.0007 14.1668H10.0091M18.109 15.0001L11.4423 3.33344C11.297 3.07694 11.0862 2.8636 10.8314 2.71516C10.5767 2.56673 10.2872 2.48853 9.99234 2.48853C9.69752 2.48853 9.40797 2.56673 9.15324 2.71516C8.8985 2.8636 8.6877 3.07694 8.54234 3.33344L1.87567 15.0001C1.72874 15.2546 1.6517 15.5434 1.65235 15.8372C1.653 16.131 1.73132 16.4195 1.87938 16.6733C2.02744 16.9271 2.23996 17.1373 2.49542 17.2825C2.75088 17.4277 3.04018 17.5028 3.33401 17.5001H16.6673C16.9598 17.4998 17.2469 17.4226 17.5001 17.2762C17.7532 17.1298 17.9634 16.9193 18.1094 16.666C18.2555 16.4127 18.3324 16.1254 18.3323 15.833C18.3322 15.5406 18.2552 15.2533 18.109 15.0001Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    {{ __('front.account.member.reported') }}
                </a>
            </li>

            {{-- Předplatné patří do menu, ne jen do zeleného tlačítka dole:
                 tlačítko je reklama, kterou si člověk odbaví jednou, a pak
                 hledá v seznamu položku, která tam nebyla. Odsud se dostane
                 i k tomu, co už má koupené. --}}
            <li>
                <a href="{{ route('account.member.membership.index') }}"
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('account.member.membership.*') ? 'active' : '' }}">
                    <svg class="w-[20px] h-[20px] mr-3" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1.66602 6.66675H18.3327M4.16602 3.33341H15.8327C16.7532 3.33341 17.4993 4.07961 17.4993 5.00008V15.0001C17.4993 15.9206 16.7532 16.6667 15.8327 16.6667H4.16602C3.24554 16.6667 2.49935 15.9206 2.49935 15.0001V5.00008C2.49935 4.07961 3.24554 3.33341 4.16602 3.33341Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    {{ __('front.account.member.membership') }}
                </a>
            </li>

            {{-- User Settings Section --}}
            <li>
                <a href="{{ route('account.member.dashboard') }}"
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('account.member.dashboard') ? 'active' : '' }}">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    {{ __('front.account.member.settings') }}
                </a>
            </li>
            <li>
                <a href="{{ route('notifications.index') }}"
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                    <img src="{{ asset('images/icons/bell.svg') }}" class="w-5 h-5 mr-3" alt="">
                    {{ __('front.nav.notifications') }}
                </a>
            </li>
            {{-- Audit 1. 12. 2026 (Z6): smazání účtu (GDPR) z menu člena. --}}
            <li>
                <a href="{{ route('account.edit') }}" data-account-settings-link
                   class="nav-button !w-[210px] !h-[50px] !p-0 !px-4 !rounded-[8px] !border !border-[#E6E6E6] {{ request()->routeIs('account.edit') ? 'active' : '' }}">
                    <x-icons name="User" class="w-5 h-5 mr-3" />
                    {{ __('front.account.member.account_settings') }}
                </a>
            </li>
        </ul>

        <!-- Advert for Premium (hidden on mobile) -->
        {{-- home-6 (no membership) shows the advert, home-5 (active Premium)
             does not: selling Premium to someone who already has it is noise. --}}
        @unless(request()->routeIs('preview.*') || auth()->user()?->hasActiveMembership())
        <div class="relative hidden md:flex flex-col items-center" style="width:210px;height:224px;margin-top:80px;border-radius:15px;background:linear-gradient(180deg, #E6FEE6 0%, #FFFFFF 100%);box-shadow:0 4px 0 0 #DFF1E1;padding-top:20px;box-sizing:border-box;">
            <img src="{{ asset('images/wallet-front-premium 1.png') }}" alt="" width="78" height="78" class="absolute left-1/2 -translate-x-1/2" style="top:-40px;">

            <h3 style="width:150px;font-family:'Poppins',sans-serif;font-weight:700;font-size:24px;color:#A07613;text-align:center;line-height:1.1;margin-top:30px;">
                {{ __('front.account.sidebar.premium_title') }}
            </h3>

            <p style="width:175px;height:54px;font-family:'Poppins',sans-serif;font-weight:400;font-size:12px;color:#5C5C5C;text-align:center;margin-top:6px;">
                {{ __('front.account.sidebar.premium_description') }}
            </p>

            {{-- Was href="#". Goes to the membership plans, where the member can
                 actually buy Premium. --}}
            <a href="{{ route('account.member.membership.index') }}" style="width:159px;height:45px;border-radius:8px;background:#00B80F;display:flex;align-items:center;justify-content:center;font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF;text-decoration:none;margin-top:10px;">
                {{ __('front.account.sidebar.premium_button') }}
            </a>
        </div>
        @endunless
    </nav>
</aside>
</div>
