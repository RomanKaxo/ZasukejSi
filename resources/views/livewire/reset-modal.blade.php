<div x-data="{ show: false, closing: false }"
    x-on:show-reset-modal.window="closing = false; show = true; $wire.show()"
    x-on:hide-reset-modal.window="show = false; closing = false"
    x-init="$watch('show', v => { document.body.style.overflow = v ? 'hidden' : ''; if (v) { document.body.classList.add('modal-open') } else { document.body.classList.remove('modal-open') } ; window.dispatchEvent(new CustomEvent('modal-visibility-changed', { detail: { open: v } })); })"
    x-on:keydown.escape.window="if (show) { closing = true; show = false; $wire.hide() }">
    <!-- Reset Password Modal -->
    <div x-show="show"
        x-trap.inert="show"
        role="dialog" aria-modal="true" aria-labelledby="reset-modal-title"
        x-transition.opacity.duration.300ms
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-1 sm:p-2 md:p-4 reset-modal-wrap">

        <!-- Modal Backdrop -->
        <div class="modal-backdrop"
            @click="closing = true; show = false; $wire.hide()"></div>

        <style>
            .reset-modal-wrap .form-container { width:100%; max-width:520px; height:233px; margin-bottom:0; padding-bottom:0; position:absolute; left:50%; bottom:80px; transform:translateX(-50%); }
            .reset-modal-wrap .form-field { width:100%; max-width:460px; height:50px; }
            .reset-modal-wrap .modal-btn-primary, .reset-modal-wrap .modal-btn-secondary { width:100%; max-width:460px; }
            .reset-modal-wrap .modal-btn-primary { height:60px; margin:0 !important; padding:0 !important; }
            .reset-modal-wrap .modal-title { width:247px; height:80px; font-size:36px; margin:0 auto; margin-top:40px; text-align:center; }
            .reset-modal-wrap .form-container { padding-top:30px !important; }
            .reset-modal-wrap .modal-container { width:600px !important; max-width:600px !important; height:530px !important; border-radius:24px; overflow:hidden; background:white; box-sizing:border-box; padding-bottom:0 !important; margin-bottom:0 !important; }
            @media (max-width:480px) {
                .reset-modal-wrap .modal-container { width:320px !important; max-width:320px !important; height:711px !important; }
                .reset-modal-wrap .form-container { width:280px !important; max-width:280px !important; height:337px !important; }
                .reset-modal-wrap .form-field { max-width:240px !important; }
                .reset-modal-wrap .modal-btn-primary, .reset-modal-wrap .modal-btn-secondary { max-width:240px !important; height:50px !important; }
                .reset-modal-wrap .modal-title, .reset-modal-wrap .modal-subtitle { font-size:28px !important; line-height:1.05 !important; }
                .reset-modal-wrap .modal-close-btn { top:20px !important; right:20px !important; }
                .reset-modal-wrap .modal-btn-primary { margin-top:18px !important; }
                .reset-modal-wrap .modal-subtitle { margin-bottom:32px !important; }
            }
        </style>

        <!-- Modal Content -->
        <div class="modal-container">
            <!-- Close Button -->
            <button type="button" @click="closing = true; show = false; $wire.hide()"
                aria-label="{{ __('auth.close') }}"
                class="modal-close-btn" style="width:35px;height:35px;border-radius:50%;display:flex;align-items:center;justify-content:center;position:absolute;right:35px;top:35px;background:#DD3888;border:none">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#ffffff" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>

            @if(!$emailSent)
            <!-- Header -->
            <div class="modal-header">
                <h2 class="modal-title" id="reset-modal-title">{{ __('auth.reset.subtitle') }}</h2>
            </div>

            <!-- Form -->
            <form wire:submit="sendResetLink" class="form-container">
                <!-- Reset Error -->
                @error('reset')
                <div class="form-alert" role="alert">
                    {{ $message }}
                </div>
                @enderror

                <!-- Email Field -->
                <div>
                    <label for="reset-email" class="form-label">{{ __('auth.reset.email_label') }}</label>
                    <input wire:model="email"
                        id="reset-email"
                        autocomplete="email"
                        type="email"
                        required
                        class="form-field {{ $errors->has('email') ? 'form-field-error' : '' }}">
                    @error('email')
                    <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Submit Button -->
                <button type="submit"
                    wire:loading.attr="disabled"
                    wire:target="sendResetLink"
                    x-bind:disabled="closing"
                    class="modal-btn-primary">
                    <span wire:loading.remove wire:target="sendResetLink">{{ __('auth.reset.send_button') }}</span>
                    <span wire:loading wire:target="sendResetLink">{{ __('auth.reset.sending') }}</span>
                </button>
            </form>

            @else
            <!-- Success State -->
            <div class="text-center">
                <!-- Success Icon -->
                <div class="modal-success-icon">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6 md:w-7 md:h-7 lg:w-8 lg:h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>

                <!-- Success Message -->
                <h2 id="reset-modal-title" class="text-xl sm:text-2xl md:text-3xl font-bold text-secondary mb-2 sm:mb-3 md:mb-4">{{ __('auth.reset.success_title') }}</h2>
                <p class="text-gray-600 mb-4 sm:mb-6 md:mb-8 text-xs sm:text-sm md:text-base lg:text-lg leading-relaxed">{{ __('auth.reset.success_message') }}</p>

                <!-- Action Buttons -->
                <div class="space-y-2 sm:space-y-2.5 md:space-y-3">
                    <button type="button"
                        @click="show = false; closing = false"
                        wire:click="backToLogin"
                        x-bind:disabled="closing"
                        class="modal-btn-primary">
                        {{ __('auth.reset.back_to_login') }}
                    </button>
                    
                    <button type="button"
                        @click="closing = true; show = false; $wire.hide()"
                        x-bind:disabled="closing"
                        class="modal-btn-secondary">
                        {{ __('auth.reset.close') }}
                    </button>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
