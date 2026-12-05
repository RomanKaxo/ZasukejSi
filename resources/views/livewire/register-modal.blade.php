<div x-data="{ show: false, closing: false, expanded: false, selectedGender: null, emailValue: '', emailHasAt: false }"
    x-on:show-register-modal.window="show = true; $wire.show()"
    x-on:hide-register-modal.window="show = false; closing = false; expanded = false"
    x-init="$watch('show', v => { document.body.style.overflow = v ? 'hidden' : ''; if (v) { document.body.classList.add('modal-open') } else { document.body.classList.remove('modal-open'); selectedGender = null; expanded = false; } ; window.dispatchEvent(new CustomEvent('modal-visibility-changed', { detail: { open: v } })); }); $watch('selectedGender', value => { $wire.set('gender', value ? value : '') })"
    x-on:keydown.escape.window="if (show) { closing = true; show = false; $wire.hide() }">
    <!-- Registration Modal -->
    <div x-show="show"
        x-trap.inert="show"
        role="dialog" aria-modal="true" aria-labelledby="register-modal-title"
        x-transition.opacity.duration.300ms
        x-cloak
        class="register-modal-scope fixed inset-0 z-50 flex items-center justify-center p-1 sm:p-2 md:p-4">

        <!-- Modal Backdrop -->
        <div class="modal-backdrop"
            @click="closing = true; show = false; $wire.hide()"></div>

        {{-- Scoped to .register-modal-scope so these rules don't leak into login/reset modals, which reuse the same class names (.form-error, .form-container, .modal-container, ...) --}}
        <style>
            .register-modal-scope .form-container { width:100%; max-width:520px; height:353px; }
            .register-modal-scope .form-container form { display:flex; flex-direction:column; gap:10px; align-items:flex-start; }
            .register-modal-scope .form-container form > div { width:460px !important; max-width:460px !important; height:84px !important; display:flex; flex-direction:column; justify-content:center; gap:6px; box-sizing:border-box; position:relative; }
            .register-modal-scope .form-label { font-family: 'Poppins', sans-serif; font-weight:400; font-size:13px; color:#505050; text-align:left; margin-left:8px; margin-bottom:0px; }
            .register-modal-scope .form-field { width:460px !important; max-width:460px !important; height:50px !important; background:#FFFFFF !important; border:2px solid #E6E6E6 !important; border-radius:8px !important; padding:10px 12px !important; box-sizing:border-box; transition: border-color 120ms ease, box-shadow 120ms ease; }
            .register-modal-scope .form-field:focus, .register-modal-scope .form-field:focus-visible { border-color:#DD3888 !important; box-shadow:none !important; outline:none !important; }
            .register-modal-scope .form-field-error { border-color: #D80027 !important; }
            .register-modal-scope .form-error { font-family:'Poppins',sans-serif; font-weight:400; font-size:13px; color:#D80027; position:absolute; right:8px; top:8px; margin:0; }
            /* pass 3: on a phone the label line has no room for the message (it ran over
               "Vymyslete si heslo do platformy"), so it goes under the field. */
            @media (max-width: 767px) { .register-modal-scope .form-error { position:static; margin:4px 0 0 8px; text-align:left; } }
            @media (max-width: 480px) {
                /* the phone layout pins rows and the card to Figma heights; only while a message shows let them grow */
                .register-modal-scope .form-container.inline-register form > div:has(> .form-error:not([x-cloak]):not([style*="none"])) { height:auto !important; min-height:84px; }
                .register-modal-scope .form-container.inline-register:has(.form-error:not([x-cloak]):not([style*="none"])) { height:auto !important; }
                .register-modal-scope .modal-container.register-step1.expanded:has(.form-error:not([x-cloak]):not([style*="none"])) { height:auto !important; }
            }
            .register-modal-scope .modal-btn-primary, .register-modal-scope .modal-btn-outline { width:100%; max-width:460px; }
            .register-modal-scope .modal-btn-primary { height:60px; }
            .register-modal-scope .modal-container { width:600px !important; max-width:600px !important; height:810px !important; border-radius:24px; overflow:hidden; background:white; box-sizing:border-box; transition: width 200ms ease, height 200ms ease; }
            .register-modal-scope .modal-container { max-height: min(800px, 92vh) !important; overflow-y: auto !important; overflow-x: hidden !important; scrollbar-width: none; -ms-overflow-style: none; }
            .register-modal-scope .modal-container::-webkit-scrollbar { display: none; }

            /* Register step 1: smaller modal */
            .register-modal-scope .modal-container.register-step1 { height:427px !important; }
            /* Expanded desktop register modal */
            .register-modal-scope .modal-container.register-step1.expanded { width:600px !important; max-width:600px !important; height:947px !important; }
            .register-modal-scope .modal-container.register-step1 .modal-header { margin-top:44px !important; }
            /* Figma home-22 (1920): title glyph 3px higher, cards 4px lower,
               card text 29px in, close 40px from the top/right edge. */
            @media (min-width: 768px) {
                .register-modal-scope .modal-container.register-step1 .modal-header { margin-top:41px !important; }
                .register-modal-scope .modal-container.register-step1 .gender-options { padding-top:7px; }
                .register-modal-scope .gender-option { padding:21px 20px 15px 29px !important; }
                /* pass 1: chevron circle 30px from the card's right edge, centred on the card (home-22). */
                .register-modal-scope .modal-container.register-step1 .gender-option { padding-right:29px !important; }
                .register-modal-scope .modal-container.register-step1 .gender-icon { position:relative; top:-3px; }
                .register-modal-scope .modal-close-btn { top:40px !important; right:40px !important; }
            }

            /* Register success step */
            .register-modal-scope .modal-container.register-success {
                width:600px !important;
                max-width:600px !important;
                height:480px !important;
                border-radius:24px !important;
            }
            .register-modal-scope .modal-container.register-success .modal-header {
                margin-top:44px !important;
                margin-bottom:24px !important;
            }
            .register-modal-scope .register-success-card {
                width:520px;
                height:227px;
                border-radius:15px;
                background:#F2F2F2;
                margin:0 auto;
                display:flex;
                flex-direction:column;
                align-items:center;
                justify-content:flex-start;
                box-sizing:border-box;
                padding-top:38px;
            }
            .register-modal-scope .register-success-icon {
                width:36px;
                height:36px;
                display:block;
                margin-bottom:18px;
            }
            .register-modal-scope .register-success-title {
                margin:0;
                width:255px;
                max-width:255px;
                height:60px;
                text-align:center;
                font-family:'Poppins', sans-serif;
                font-weight:700;
                font-size:18px;
                line-height:1.22;
                color:#5C5C5C;
            }
            .register-modal-scope .register-success-message {
                margin:16px 0 0 0;
                width:326px;
                max-width:326px;
                height:54px;
                text-align:center;
                font-family:'Poppins', sans-serif;
                font-weight:400;
                font-size:11px;
                line-height:1.45;
                color:#5C5C5C;
            }

            /* Gender option styles */
            .register-modal-scope .gender-option { width:520px; height:100px; border-radius:15px; background:#FFFFFF; box-shadow:0 5px 15px rgba(92,45,98,0.20); display:flex; align-items:center; justify-content:space-between; padding:18px 20px; box-sizing:border-box; margin:0 auto; border:1px solid rgba(0,0,0,0.02); transition: transform 160ms ease, opacity 160ms ease; position:relative; z-index:50; }
            .register-modal-scope .gender-icon { background:#F2F2F2 !important; transition: background-color 220ms cubic-bezier(.2,.9,.3,1); }
            .register-modal-scope .gender-icon.active { background:#DD3888 !important; color:#FEFEFE !important; }
            .register-modal-scope .gender-icon svg { stroke:#DD3888; transform:rotate(0deg); transform-origin:center; transition: transform 220ms cubic-bezier(.2,.9,.3,1), stroke 220ms cubic-bezier(.2,.9,.3,1); }
            .register-modal-scope .modal-container.register-step1.expanded .gender-icon.active svg { stroke:#FEFEFE !important; transform:rotate(180deg); }
            .register-modal-scope .gender-option > .flex { width:100%; }
            .register-modal-scope .gender-options { display:flex; flex-direction:column; align-items:center; gap:10px; }
            .register-modal-scope .gender-title { font-family:'Poppins',sans-serif; font-size:20px; color:#5C2D62; margin:0; font-weight:700; }
            .register-modal-scope .gender-subtitle { font-family:'Poppins',sans-serif; font-size:13px; color:#A6A6A6; margin:0; font-weight:400; }
            .register-modal-scope .gender-icon { width:40px !important; height:40px !important; border-radius:50% !important; display:flex; align-items:center; justify-content:center; }

            @media (max-width:480px) {
                .register-modal-scope .modal-container { width:320px !important; max-width:320px !important; height:711px !important; }
                .register-modal-scope form[wire\:submit] { margin-top:12px !important; }
                .register-modal-scope .consent-text { font-size:9px !important; }
                /* Register step 1 specific mobile sizing */
                .register-modal-scope .modal-container.register-step1 { width:320px !important; max-width:320px !important; height:342px !important; }
                /* When a gender option is expanded (clicked) enlarge modal to show more content */
                .register-modal-scope .modal-container.register-step1.expanded { width:320px !important; max-width:320px !important; height:895px !important; }
                .register-modal-scope .modal-container.register-success {
                    width:320px !important;
                    max-width:320px !important;
                    height:468px !important;
                    border-radius:24px !important;
                }
                .register-modal-scope .register-success-card {
                    width:280px !important;
                    max-width:280px !important;
                    height:263px !important;
                    border-radius:15px !important;
                    background:#EBF8EC !important;
                    padding-top:28px !important;
                }
                .register-modal-scope .register-success-title {
                    width:255px !important;
                    max-width:255px !important;
                    height:60px !important;
                    font-family:'Poppins', sans-serif !important;
                    font-weight:700 !important;
                    font-size:18px !important;
                    color:#5C5C5C !important;
                }
                .register-modal-scope .register-success-message {
                    width:195px !important;
                    max-width:195px !important;
                    height:54px !important;
                    font-family:'Poppins', sans-serif !important;
                    font-weight:400 !important;
                    font-size:11px !important;
                    color:#5C5C5C !important;
                }
                .register-modal-scope .form-container { width:280px !important; max-width:280px !important; height:337px !important; }
                .register-modal-scope .form-container form > div { width:240px !important; max-width:240px !important; height:74px !important; }
                .register-modal-scope .form-field { max-width:240px !important; height:50px !important; width:240px !important; }
                .register-modal-scope .modal-btn-primary, .register-modal-scope .modal-btn-outline { max-width:240px !important; height:50px !important; }
                /* Gender option mobile size inside register step 1 */
                .register-modal-scope .modal-container.register-step1 .gender-option { width:280px !important; max-width:280px !important; height:80px !important; border-radius:15px !important; }
                .register-modal-scope .modal-title, .register-modal-scope .modal-subtitle { font-size:28px !important; line-height:1.05 !important; }
                .register-modal-scope .modal-close-btn { top:20px !important; right:20px !important; }
                .register-modal-scope .modal-btn-primary { margin-top:18px !important; }
                .register-modal-scope .modal-subtitle { margin-bottom:32px !important; }
                .register-modal-scope .register-cta { margin-top:55px !important; }
                /* On mobile, for registration step, add bottom spacing under header */
                .register-modal-scope .modal-container.register-step1 .modal-header { margin-bottom:40px !important; }
            }
            /* Inline register form shown under a selected gender on desktop */
            .register-modal-scope .form-container.inline-register { width:520px !important; max-width:520px !important; height:645px !important; background:#F2F2F2; border-radius:15px; padding:24px; box-sizing:border-box; margin:12px auto; transition: opacity 160ms ease, transform 160ms ease; transform: translateY(-50px); position:relative; z-index:10; }
            .register-modal-scope .form-container.inline-register > form { margin-top:75px !important; }
            .register-modal-scope .consent-text { font-family:'Poppins',sans-serif; font-weight:400; font-size:11px; color:#5C5C5C; margin-top:0px; text-align:left; margin-left:8px; width:440px !important; height:54px !important; box-sizing:border-box; }
            /* Lift primary register button slightly in register modal only */
            .register-modal-scope .modal-container.register-step1 .modal-btn-primary,
            .register-modal-scope .modal-container.register-step1 .form-container.inline-register .modal-btn-primary {
                margin-top: -18px !important;
                margin-bottom: 12px !important;
            }
            @media (max-width:480px) {
                .register-modal-scope .form-container.inline-register { width:280px !important; max-width:280px !important; height:520px !important; }
                .register-modal-scope .form-container.inline-register > form { margin-top:12px !important; }
                .register-modal-scope .form-container.inline-register { height:633px !important; }
                .register-modal-scope .modal-container.register-step1.expanded .modal-header { margin-top:57px !important; }
                .register-modal-scope .gender-icon svg { width:20px !important; height:20px !important; } /* pass 2: chevron 12x7 like desktop (phone 360 px-6, -8) */
            }
                    /* Figma phone 360 px-6 (360x730): card 7px above centre, close 21px
               from the top, title glyph 89px and card text 177px down, text 31px in. */
            @media (max-width: 480px) {
                .register-modal-scope .modal-container.register-step1:not(.expanded) { transform: translateY(-7px); }
                .register-modal-scope .modal-container.register-step1 .modal-header { margin-top:64px !important; margin-bottom:38px !important; }
                .register-modal-scope .modal-container.register-step1 .gender-option { padding-left:29px !important; }
                .register-modal-scope .modal-container.register-step1 .modal-close-btn { top:20px !important; }
                /* pass 1 overlay (phone 360 px-6): card top at 188 (6px above
                   centre), cards start 340, 18px option titles. */
                .register-modal-scope .modal-container.register-step1:not(.expanded) { transform: translateY(-6px); }
                .register-modal-scope .modal-container.register-step1 .modal-header { margin-top:63px !important; margin-bottom:35.6px !important; }
                .register-modal-scope .modal-container.register-step1 .gender-title { font-size:18px; }
                .register-modal-scope .modal-container.register-step1:not(.expanded) .gender-option .text-left { position:relative; top:1.5px; }
            }
            /* Expanded choice (phone 360 px-8): back arrow in a grey 35px
               circle 20px from the corner, chevron stays a grey circle. */
            .register-modal-scope .register-expanded-back { position:absolute; left:20px; top:21px; width:35px; height:35px; border-radius:999px; background:#F2F2F2; display:flex; align-items:center; justify-content:center; border:none; z-index:60; }
            .register-modal-scope .register-expanded-subtitle { color:#DD3888; }
            .register-modal-scope .modal-container.register-step1.expanded .gender-icon.active { background:#F2F2F2 !important; }
            .register-modal-scope .modal-container.register-step1.expanded .gender-icon.active svg { stroke:#DD3888 !important; transform:none !important; }
            /* phone 360 px-8 (expanded "Jsem žena", 360x1087): card 886 tall,
               fields 94px apart with the label flush at 11px from the field
               edge, 10/15 consent text, 240x50 button with 16px text. */
            @media (max-width: 480px) {
                .register-modal-scope .modal-container.register-step1.expanded { height:886px !important; max-height:calc(100vh - 20px) !important; }
                .register-modal-scope .form-container.inline-register > form { margin-top:12px !important; }
                .register-modal-scope .form-container.inline-register { height:633px !important; }
                .register-modal-scope .modal-container.register-step1.expanded .modal-header { margin-top:57px !important; }
                .register-modal-scope .gender-icon svg { width:20px !important; height:20px !important; } /* pass 2: chevron 12x7 like desktop (phone 360 px-6, -8) */
                .register-modal-scope .form-container.inline-register .form-label { margin-left:4px !important; }
                .register-modal-scope .form-container.inline-register > form { height:auto !important; }
                .register-modal-scope .form-container.inline-register form > div { height:84px !important; }
                .register-modal-scope .form-container.inline-register form > div.consent-text, .register-modal-scope .form-container.inline-register form > div.pt-2 { height:auto !important; }
                .register-modal-scope .form-container.inline-register > form > * { flex-shrink:0; }
                .register-modal-scope .form-container.inline-register { padding-left:20px !important; padding-right:20px !important; }
                .register-modal-scope .consent-text { font-size:10px !important; line-height:15px !important; width:222px !important; height:auto !important; margin-left:11px !important; }
                .register-modal-scope .modal-container.register-step1.expanded .form-container.inline-register .modal-btn-primary { font-size:16px !important; height:50px !important; margin-top:9px !important; }
                .register-modal-scope .form-container.inline-register form > div.consent-text { width:222px !important; max-width:222px !important; }
            }
            /* pass 1 overlay (phone 360 px-8): card 895 tall (96..991), close and
               back 20px down, subtitle 3px lower, the form block 6px lower with
               labels 1.5px further from the field and the button 2px closer. */
            @media (max-width: 480px) {
                .register-modal-scope .modal-container.register-step1.expanded { height:895px !important; }
                .register-modal-scope .modal-container.register-step1.expanded .modal-close-btn,
                .register-modal-scope .register-expanded-back { top:19px !important; }
                /* pass 2: card 1.5px higher (Figma 278..357), its text 1px lower, form unchanged, subtitle and close 1px higher. */
                .register-modal-scope .modal-container.register-step1.expanded .modal-header { margin-top:62px !important; margin-bottom:35.1px !important; }
                .register-modal-scope .modal-container.register-step1.expanded .gender-option .text-left { position:relative; top:1px; }
                .register-modal-scope .modal-container.register-step1.expanded .register-expanded-subtitle { margin-top:2px; }
                .register-modal-scope .form-container.inline-register { height:639px !important; }
                .register-modal-scope .form-container.inline-register > form { margin-top:20.5px !important; }
                .register-modal-scope .form-container.inline-register .form-label { margin-bottom:1.5px; }
                .register-modal-scope .form-container.inline-register form > div.consent-text { width:224px !important; max-width:224px !important; }
                .register-modal-scope .modal-container.register-step1.expanded .form-container.inline-register .modal-btn-primary { margin-top:8.5px !important; }
            }
            /* pass 1 overlay (phone 360 px-7, success): card 7px below centre,
               close 20px in with the 20px cross, title 86px down, subtitle 3px
               lower, green card at +184 with the icon 33px into it. */
            @media (max-width: 480px) {
                .register-modal-scope .modal-container.register-success { transform: translateY(7px); }
                .register-modal-scope .modal-container.register-success .modal-close-btn { top:20px !important; right:20px !important; }
                .register-modal-scope .modal-container.register-success .modal-header { margin-top:62px !important; margin-bottom:36.2px !important; }
                .register-modal-scope .modal-container.register-success .modal-subtitle { margin-top:3px; margin-bottom:0 !important; }
                .register-modal-scope .register-success-card { padding-top:32.8px !important; }
                .register-modal-scope .register-success-title { margin-top:-7.5px !important; line-height:23px !important; }
                .register-modal-scope .register-success-message { margin-top:-2px !important; line-height:17px !important; height:auto !important; }
            }
        </style>

        <!-- Modal Content -->
        <div class="modal-container pb-4 sm:pb-5 md:pb-7 @if($currentStep === 1) register-step1 @endif @if($currentStep === 3) register-success @endif" x-bind:class="{ 'expanded': expanded }">
            <!-- Step Back Button (only on step 2, hide on success step) -->
            @if($currentStep === 2)
            <button type="button" wire:click="previousStep"
                aria-label="{{ __('auth.register.back') }}"
                class="modal-back-btn">
                <svg class="w-3 h-3 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
            </button>
            @endif

            <!-- Close Button (hide on success step or show with different behavior) -->
            @if($currentStep !== 3)
            <button type="button" @click="expanded = false; closing = true; show = false; $wire.hide()"
                aria-label="{{ __('auth.close') }}"
                class="modal-close-btn" style="width:35px;height:35px;border-radius:50%;display:flex;align-items:center;justify-content:center;position:absolute;right:35px;top:35px;background:#DD3888;border:none">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#ffffff" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
            @else
            <button type="button" @click="expanded = false; closing = true; show = false; $wire.hide()"
                aria-label="{{ __('auth.close') }}"
                class="modal-close-btn" style="width:35px;height:35px;border-radius:50%;display:flex;align-items:center;justify-content:center;position:absolute;right:35px;top:35px;background:#DD3888;border:none">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#ffffff" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
            @endif

            @if($currentStep === 1)
            <!-- Step 1: Gender Selection -->
            <div class="text-center">
                <!-- Header -->
                <div class="modal-header">
                    <h2 class="modal-title" id="register-modal-title">{{ __('auth.register.title') }}</h2>
                    {{-- phone 360 px-8: once a choice is open the heading gets
                         its pink second line and a back arrow top-left. --}}
                    <h2 class="modal-subtitle register-expanded-subtitle" x-show="expanded && selectedGender === 'female'" x-cloak>{{ __('auth.register.subtitle_female') }}</h2>
                    <h2 class="modal-subtitle register-expanded-subtitle" x-show="expanded && selectedGender === 'male'" x-cloak>{{ __('auth.register.subtitle_male') }}</h2>
                </div>
                <button type="button" x-show="expanded" x-cloak
                    @click="expanded = false; selectedGender = null"
                    aria-label="{{ __('auth.register.back') }}"
                    class="register-expanded-back">
                    <svg width="7" height="11" viewBox="0 0 7 11" fill="none" aria-hidden="true"><path d="M6 1L1.5 5.5L6 10" stroke="#DD3888" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>

                <!-- Gender Options -->
                <div class="gender-options">
                    <!-- Female Option -->
                    <button x-show="selectedGender === null || selectedGender === 'female'" x-cloak @click="selectedGender === 'female' && expanded ? (expanded = false, selectedGender = null) : (expanded = true, selectedGender = 'female')" type="button"
                        class="gender-option {{ $gender === 'female' ? 'border-primary-500' : 'border-gray-200' }}">
                        <div class="flex items-center justify-between">
                            <div class="text-left">
                                <h3 class="gender-title">{{ __('auth.register.gender_selection.female_title') }}</h3>
                                <p class="gender-subtitle">{{ __('auth.register.gender_selection.female_subtitle') }}</p>
                            </div>
                            <div class="flex items-center">
                                <span x-bind:class="{ 'active': selectedGender === 'female' }" class="gender-icon bg-gray-100 flex items-center justify-center">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 text-primary transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </button>

                    <!-- Inline form shown under selected gender (desktop) -->
                    <div x-show="selectedGender === 'female'" x-cloak class="form-container inline-register"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 transform -translate-y-1 scale-98"
                        x-transition:enter-end="opacity-100 transform translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0">
                        <form wire:submit="register">
                            <div>
                                <label for="register-female-name" class="form-label">{{ __('auth.register.form.username_label') }}</label>
                                <input id="register-female-name" autocomplete="nickname" wire:model="name" type="text" required class="form-field {{ $errors->has('name') ? 'form-field-error' : '' }}">
                                @error('name')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="register-female-email" class="form-label">{{ __('auth.register.form.email_label') }}</label>
                                <input id="register-female-email" autocomplete="email" wire:model="email" type="email" required
                                    @input="emailValue = $event.target.value; emailHasAt = emailValue.includes('@')"
                                    class="form-field {{ $errors->has('email') ? 'form-field-error' : '' }}" x-bind:class="{ 'form-field-error': (emailValue.length > 0 && !emailHasAt) || {{ $errors->has('email') ? 'true' : 'false' }} }">
                                @error('email')<p class="form-error">{{ $message }}</p>@else<p x-show="emailValue.length > 0 && !emailHasAt" class="form-error" x-cloak>{{ __('auth.register.form.email_invalid') }}</p>@enderror
                            </div>
                            <div>
                                <label for="register-female-password" class="form-label">{{ __('auth.register.form.password_create_label') }}</label>
                                <input id="register-female-password" autocomplete="new-password" wire:model="password" type="password" required class="form-field {{ $errors->has('password') ? 'form-field-error' : '' }}">
                                @error('password')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="register-female-password-confirmation" class="form-label">{{ __('auth.register.form.password_confirmation_label') }}</label>
                                <input id="register-female-password-confirmation" autocomplete="new-password" wire:model="password_confirmation" type="password" required class="form-field {{ $errors->has('password_confirmation') ? 'form-field-error' : '' }}">
                                @error('password_confirmation')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="consent-text">
                                <x-legal-text key="registration_consent" />
                            </div>
                            <div class="pt-2">
                                <button type="submit" wire:loading.attr="disabled" wire:target="register" class="modal-btn-primary">
                                    <span wire:loading.remove wire:target="register">{{ __('auth.register.register_button') }}</span>
                                    <span wire:loading wire:target="register">{{ __('auth.register.creating') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Male Option -->
                    <button x-show="selectedGender === null || selectedGender === 'male'" x-cloak @click="selectedGender === 'male' && expanded ? (expanded = false, selectedGender = null) : (expanded = true, selectedGender = 'male')" type="button"
                        x-transition:enter="transition ease-out duration-160"
                        x-transition:enter-start="opacity-0 transform scale-98"
                        x-transition:enter-end="opacity-100 transform scale-100"
                        x-transition:leave="transition ease-in duration-120"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="gender-option {{ $gender === 'male' ? 'border-primary-500' : 'border-gray-200' }}">
                        <div class="flex items-center justify-between">
                            <div class="text-left">
                                <h3 class="gender-title">{{ __('auth.register.gender_selection.male_title') }}</h3>
                                <p class="gender-subtitle">{{ __('auth.register.gender_selection.male_subtitle') }}</p>
                            </div>
                            <div class="flex items-center">
                                <span x-bind:class="{ 'active': selectedGender === 'male' }" class="gender-icon bg-gray-100 flex items-center justify-center">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 text-primary transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </button>
                    <!-- Inline form for male option (shows under male) -->
                    <div x-show="selectedGender === 'male'" x-cloak class="form-container inline-register"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 transform -translate-y-1 scale-98"
                        x-transition:enter-end="opacity-100 transform translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0">
                        <form wire:submit="register">
                            <div>
                                <label for="register-male-name" class="form-label">{{ __('auth.register.form.username_label') }}</label>
                                <input id="register-male-name" autocomplete="nickname" wire:model="name" type="text" required class="form-field {{ $errors->has('name') ? 'form-field-error' : '' }}">
                                @error('name')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="register-male-email" class="form-label">{{ __('auth.register.form.email_label') }}</label>
                                <input id="register-male-email" autocomplete="email" wire:model="email" type="email" required
                                    @input="emailValue = $event.target.value; emailHasAt = emailValue.includes('@')"
                                    class="form-field {{ $errors->has('email') ? 'form-field-error' : '' }}" x-bind:class="{ 'form-field-error': (emailValue.length > 0 && !emailHasAt) || {{ $errors->has('email') ? 'true' : 'false' }} }">
                                @error('email')<p class="form-error">{{ $message }}</p>@else<p x-show="emailValue.length > 0 && !emailHasAt" class="form-error" x-cloak>{{ __('auth.register.form.email_invalid') }}</p>@enderror
                            </div>
                            <div>
                                <label for="register-male-password" class="form-label">{{ __('auth.register.form.password_create_label') }}</label>
                                <input id="register-male-password" autocomplete="new-password" wire:model="password" type="password" required class="form-field {{ $errors->has('password') ? 'form-field-error' : '' }}">
                                @error('password')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="register-male-password-confirmation" class="form-label">{{ __('auth.register.form.password_confirmation_label') }}</label>
                                <input id="register-male-password-confirmation" autocomplete="new-password" wire:model="password_confirmation" type="password" required class="form-field {{ $errors->has('password_confirmation') ? 'form-field-error' : '' }}">
                                @error('password_confirmation')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="consent-text">
                                <x-legal-text key="registration_consent" />
                            </div>
                            <div class="pt-2">
                                <button type="submit" wire:loading.attr="disabled" wire:target="register" class="modal-btn-primary">
                                    <span wire:loading.remove wire:target="register">{{ __('auth.register.register_button') }}</span>
                                    <span wire:loading wire:target="register">{{ __('auth.register.creating') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                @error('gender')
                <p class="form-error mt-4">{{ $message }}</p>
                @enderror
            </div>

            @elseif($currentStep === 2)
            <!-- Step 2: Registration Form -->
            <div>
                <!-- Header -->
                <div class="modal-header">
                    <h2 class="modal-title" id="register-modal-title">{{ __('auth.register.title') }}</h2>
                    <h2 class="modal-subtitle">
                        @if($gender === 'female')
                            {{ __('auth.register.subtitle_female') }}
                        @elseif($gender === 'male')
                            {{ __('auth.register.subtitle_male') }}
                        @endif
                    </h2>
                </div>

                <!-- Form -->
                <form wire:submit="register" class="form-container space-y-2 sm:space-y-2.5 md:space-y-3">
                    <!-- Registration Error -->
                    @error('registration')
                    <div class="form-alert" role="alert">
                        {{ $message }}
                    </div>
                    @enderror
                    <!-- Name -->
                    <div>
                        <label for="register-step2-name" class="form-label">{{ __('auth.register.form.username_label') }}</label>
                        <input id="register-step2-name" autocomplete="nickname" wire:model="name"
                            type="text"
                            required
                            class="form-field {{ $errors->has('name') ? 'form-field-error' : '' }}">
                        @error('name')
                        <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="register-step2-email" class="form-label">{{ __('auth.register.form.email_label') }}</label>
                        <input id="register-step2-email" autocomplete="email" wire:model="email"
                            type="email"
                            required
                            @input="emailValue = $event.target.value; emailHasAt = emailValue.includes('@')"
                            class="form-field {{ $errors->has('email') ? 'form-field-error' : '' }}" x-bind:class="{ 'form-field-error': (emailValue.length > 0 && !emailHasAt) || {{ $errors->has('email') ? 'true' : 'false' }} }">
                        @error('email')<p class="form-error">{{ $message }}</p>@else<p x-show="emailValue.length > 0 && !emailHasAt" class="form-error" x-cloak>{{ __('auth.register.form.email_invalid') }}</p>@enderror
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="register-step2-password" class="form-label">{{ __('auth.register.form.password_create_label') }}</label>
                        <input id="register-step2-password" autocomplete="new-password" wire:model="password"
                            type="password"
                            required
                            class="form-field {{ $errors->has('password') ? 'form-field-error' : '' }}">
                        @error('password')
                        <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="register-step2-password-confirmation" class="form-label">{{ __('auth.register.form.password_confirmation_label') }}</label>
                        <input id="register-step2-password-confirmation" autocomplete="new-password" wire:model="password_confirmation"
                            type="password"
                            required
                            class="form-field {{ $errors->has('password_confirmation') ? 'form-field-error' : '' }}">
                        @error('password_confirmation')
                        <p class="form-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Terms -->
                    <div class="consent-text">
                        <x-legal-text key="registration_consent" />
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2 sm:pt-3">
                        <button type="submit"
                            wire:loading.attr="disabled"
                            wire:target="register"
                            x-bind:disabled="closing"
                            class="modal-btn-primary">
                            <span wire:loading.remove wire:target="register">{{ __('auth.register.register_button') }}</span>
                            <span wire:loading wire:target="register">{{ __('auth.register.creating') }}</span>
                        </button>
                    </div>
                </form>
            </div>

            @elseif($currentStep === 3)
            <!-- Step 3: Success Message -->
            <div class="text-center">
                <div class="modal-header">
                    <h2 class="modal-title" id="register-modal-title">{{ __('auth.register.title') }}</h2>
                    <h2 class="modal-subtitle">
                        @if($gender === 'female')
                            {{ __('auth.register.subtitle_female') }}
                        @elseif($gender === 'male')
                            {{ __('auth.register.subtitle_male') }}
                        @endif
                    </h2>
                </div>

                <div class="register-success-card">
                    <img src="{{ asset('images/icons/MailCheck.svg') }}" alt="" class="register-success-icon">
                    <p class="register-success-title">{{ __('auth.register.success.title') }}</p>
                    <p class="register-success-message">{{ __('auth.register.success.message', ['email' => $this->maskedEmail]) }}</p>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>