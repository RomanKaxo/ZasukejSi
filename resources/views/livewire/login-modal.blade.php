<div x-data="{ show: false, closing: false }"
    x-on:show-login-modal.window="closing = false; show = true; $wire.show()"
    x-on:hide-login-modal.window="show = false; closing = false"
    x-init="$watch('show', v => { document.body.style.overflow = v ? 'hidden' : ''; if (v) { document.body.classList.add('modal-open') } else { document.body.classList.remove('modal-open') } ; window.dispatchEvent(new CustomEvent('modal-visibility-changed', { detail: { open: v } })); })"
    x-on:keydown.escape.window="if (show) { closing = true; show = false; $wire.hide() }">
    <!-- Login Modal -->
    <div x-show="show"
        x-trap.inert="show"
        role="dialog" aria-modal="true" aria-labelledby="login-modal-title"
        x-transition.opacity.duration.300ms
        x-cloak
        class="login-modal-scope fixed inset-0 z-50 flex items-center justify-center p-1 sm:p-2 md:p-4">

        {{-- Scoped to .login-modal-scope so these rules don't leak into register/reset modals, which reuse the same class names (.form-field, .modal-container, .modal-btn-primary, ...) --}}
        <style>
            /* Use max-width approach: form fills available width but is capped */
            .login-modal-scope .form-container {
                width: 100%;
                max-width: 520px;
                height: 353px;
            }
            /* default modal size set in CSS so media queries can reliably override */
            .login-modal-scope .modal-container { width:600px !important; max-width:600px !important; height:810px !important; border-radius:24px; overflow:hidden; background:white; box-sizing:border-box; box-shadow:0 8px 30px rgba(0,0,0,0.12); transform:translateY(30px); }
            @media (max-width: 480px) {
                .login-modal-scope .form-container { max-width: 280px; height: 337px; }
                .login-modal-scope .modal-container { width: auto !important; max-width:95% !important; }
            }
            @media (max-width: 480px) {
                .login-modal-scope .modal-container { width: auto !important; max-width:95% !important; }
            }
            /* form fields and primary/outline buttons fill available width but are capped */
            .login-modal-scope .form-field { width: 100%; max-width: 460px; height:50px; }
            .login-modal-scope .modal-btn-primary, .login-modal-scope .modal-btn-outline { width: 100%; max-width: 460px; }
            .login-modal-scope .modal-btn-primary { height:60px; }
            /* Figma field border is #E6E6E6 (a shared class painted it #E5E7EB). */
            .login-modal-scope .form-field { border-color:#E6E6E6 !important; }

            @media (max-width: 480px) {
                .login-modal-scope .form-container { width:280px !important; max-width:280px !important; height:337px !important; }
                .login-modal-scope .form-field { max-width: 240px !important; }
                .login-modal-scope .modal-btn-primary, .login-modal-scope .modal-btn-outline { max-width: 240px !important; height:50px !important; }
                /* register button slightly wider */
                .login-modal-scope .modal-btn-outline.register-btn { max-width:245px !important; }
                .login-modal-scope .modal-container { width: auto !important; max-width:95% !important; }
                .login-modal-scope .modal-title, .login-modal-scope .modal-subtitle { font-size:28px !important; line-height:1.05 !important; }
                .login-modal-scope .modal-close-btn { top:20px !important; right:20px !important; }
                .login-modal-scope .register-cta { margin-top:55px !important; }
                .login-modal-scope .modal-btn-primary { margin-top:18px !important; }
                .login-modal-scope .modal-subtitle { margin-bottom:32px !important; }
            }
            /* Exact mobile modal size (320x711) when screen is small */
            /* Force exact mobile modal size for typical mobile widths */
            @media (max-width: 480px) {
                .login-modal-scope .modal-container { width:320px !important; max-width:320px !important; height:711px !important; }
            }
            /* Figma home-23 (1920): card 600x808 at y 92 (5px right of centre),
               close 40px in, title glyph 108px down, grey panel 350px tall
               starting at +217, fields 94px apart, button 4px under the link,
               "Ještě se neznáme?" glyph at +635, outline button 60px tall. */
            @media (min-width: 768px) {
                .login-modal-scope .modal-container { height:808px !important; transform:translate(5px,-2px); }
                .login-modal-scope .modal-close-btn { top:40px !important; right:40px !important; }
                .login-modal-scope .modal-header { margin-top:-45px !important; padding-bottom:7px; }
                /* pass 2 (home-23): the "Login" line 1px lower, subtitle unchanged. */
                .login-modal-scope .modal-title { position:relative; top:1px; }
                .login-modal-scope form.form-container { height:350px !important; padding-top:34px !important; padding-left:35px !important; }
                .login-modal-scope .modal-btn-primary { margin-top:6px !important; }
                .login-modal-scope form.form-container > div.text-left { margin-top:-10px; }
                .login-modal-scope form.form-container + div { margin-top:59px !important; }
                .login-modal-scope .register-cta { margin-bottom:14px !important; }
                .login-modal-scope .modal-btn-outline.register-btn { height:60px !important; }
                /* pass 1 overlay (home-23): the grey panel is 511px wide at x+49 of the card
                   with fields 26px in, 353px tall from y+216; labels sit 3px lower
                   and 3px further in; the content column is centred ~4px right of
                   the card centre; the CTA block starts 5px higher. */
                .login-modal-scope .modal-header { padding-bottom:8px; position:relative; left:3.5px; }
                .login-modal-scope form.form-container { width:511px !important; height:353px !important; margin-left:9px !important; padding-left:26px !important; padding-right:25px !important; }
                .login-modal-scope form.form-container .form-label { position:relative; left:3px; top:3px; }
                .login-modal-scope form.form-container > div.text-left { margin-top:-11px; margin-bottom:0 !important; padding-left:2px; }
                .login-modal-scope .modal-btn-primary { margin-top:18.5px !important; }
                .login-modal-scope form.form-container + div { margin-top:55px !important; position:relative; left:4.5px; }
                .login-modal-scope form.form-container + div > :first-child { margin-bottom:14.5px !important; }
            }
            /* Figma phone 360 px-9 (360x1087): card 711 tall centred (1px up),
               close 21px down, grey panel 181px down with 57px to the first
               field, 240px fields 94px apart. */
            @media (max-width: 480px) {
                .login-modal-scope .modal-container { transform: translateY(-1px); }
                .login-modal-scope .modal-close-btn { top:21px !important; }
                .login-modal-scope .modal-header { margin-top:-22px !important; }
                .login-modal-scope .modal-subtitle { margin-bottom:35px !important; }
                .login-modal-scope form.form-container { padding:31px 20px 20px !important; }
                .login-modal-scope form.form-container .form-label { margin-bottom:3px !important; }
                .login-modal-scope form.form-container > div:has(> input[type=email]) { padding-bottom:10px; }
                .login-modal-scope form.form-container .form-label { margin-left:4px !important; }
                .login-modal-scope form.form-container > div.text-left { margin-top:-8px; }
                .login-modal-scope .modal-btn-primary { margin-top:20px !important; }
                .login-modal-scope .register-cta { margin-top:58px !important; margin-bottom:17px !important; }
                /* pass 1 overlay (phone 360 px-9): subtitle 3px lower, fields
                   4px under the label and 94px apart, button 6.5px lower, the
                   CTA block sits 3px left of centre with its heading 1px higher. */
                .login-modal-scope .modal-subtitle { margin-top:3px !important; margin-bottom:32px !important; }
                .login-modal-scope form.form-container .form-label { margin-bottom:7px !important; }
                .login-modal-scope form.form-container > div:has(> input[type=email]) { padding-bottom:8px; }
                .login-modal-scope .modal-btn-primary { margin-top:20.5px !important; }
                .login-modal-scope form.form-container + div { position:relative; left:-3px; }
                .login-modal-scope .register-cta { margin-top:57px !important; margin-bottom:18px !important; }
            }
            /* pass 3: the card and the grey form are pinned to Figma heights; with the
               "wrong credentials" box or a field message the button fell out of the
               form and onto "Ještě se neznáme?". Only then let them grow. */
            .login-modal-scope form.form-container:has(.form-alert, .form-error) { height:auto !important; }
            .login-modal-scope .modal-container:has(.form-alert, .form-error) { height:auto !important; padding-bottom:40px; }
        </style>

        <!-- Modal Backdrop -->
        <div class="modal-backdrop"
            @click="closing = true; show = false; $wire.hide()"></div>

        <!-- Modal Content -->
        <div class="modal-container">
            <!-- Close Button -->
            <button type="button" @click="closing = true; show = false; $wire.hide()"
                aria-label="{{ __('auth.close') }}"
                class="modal-close-btn" style="width:35px;height:35px;border-radius:50%;display:flex;align-items:center;justify-content:center;position:absolute;right:35px;top:35px;background:#DD3888;border:none">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="#ffffff" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>

            <!-- Content inner (shift down) -->
            <div style="padding-top:85px;">
            <!-- Header -->
            <div class="modal-header" style="margin-top:-30px;">
                <h2 class="modal-title" id="login-modal-title">{{ __('auth.login.title') }}</h2>
                <h2 class="modal-subtitle">{{ __('auth.login.subtitle') }}</h2>
            </div>

            <!-- Form -->
            <form wire:submit="authenticate" class="form-container" style="width:520px;height:353px;background:#F2F2F2;border-radius:15px;padding:24px;box-sizing:border-box;margin:0 auto;">
                <!-- Login Error -->
                @error('login')
                <div class="form-alert" style="display:flex;align-items:flex-start;gap:8px;background:#FDEDF3;border:1px solid #F3B8D2;color:#B2265A;border-radius:10px;padding:10px 12px;margin-bottom:14px;font-family:'Poppins',sans-serif;font-weight:500;font-size:13px;line-height:1.4;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" style="flex-shrink:0;margin-top:2px;">
                        <circle cx="12" cy="12" r="10" fill="#DD3888"/>
                        <path d="M12 7v6" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round"/>
                        <circle cx="12" cy="16.2" r="1.1" fill="#FFFFFF"/>
                    </svg>
                    <span>{{ $message }}</span>
                </div>
                @enderror
                <!-- Username Field -->
                <div>
                    <label for="login-email" class="form-label" style="font-family:'Poppins',sans-serif;font-weight:400;font-size:13px;color:#505050">{{ __('auth.login.username_label') }}</label>
                    <input wire:model="email"
                        id="login-email"
                        type="email"
                        autocomplete="username"
                        required
                        class="form-field {{ $errors->has('email') || $errors->has('login') ? 'form-field-error' : '' }}"
                        style="background:#FFFFFF;border-radius:8px;border:2px solid #E6E6E6;padding:12px 14px;box-sizing:border-box;">
                    @error('email')
                    <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password Field -->
                <div>
                    <label for="login-password" class="form-label" style="font-family:'Poppins',sans-serif;font-weight:400;font-size:13px;color:#505050">{{ __('auth.login.password_label') }}</label>
                    <input wire:model="password"
                        id="login-password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="form-field {{ $errors->has('password') || $errors->has('login') ? 'form-field-error' : '' }}"
                        style="background:#FFFFFF;border-radius:8px;border:2px solid #E6E6E6;padding:12px 14px;box-sizing:border-box;">
                    @error('password')
                    <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Forgot Password -->
                <div class="text-left">
                    <button type="button" 
                        @click="show = false; $wire.hide(); $dispatch('show-reset-modal')"
                        class="text-xs sm:text-sm text-gray-500 hover:text-gray-700"
                        style="font-family:'Poppins',sans-serif;font-weight:400;font-size:11px;text-decoration:underline;color:#5C5C5C;margin-left:8px">
                        {{ __('auth.login.forgot_password') }}
                    </button>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                    wire:loading.attr="disabled"
                    wire:target="authenticate"
                    x-bind:disabled="closing"
                    class="modal-btn-primary"
                    style="border-radius:8px;background:#DD3888;border:none;display:flex;align-items:center;justify-content:center;margin-top:12px;">
                    <span wire:loading.remove wire:target="authenticate" style="font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF">{{ __('auth.login.login_button') }}</span>
                    <span wire:loading wire:target="authenticate" style="font-family:'Poppins',sans-serif;font-weight:600;font-size:16px;color:#FFFFFF">{{ __('auth.login.logging_in') }}</span>
                </button>
            </form>

            <!-- Register Section -->
            <div class="mt-4 sm:mt-6 md:mt-8 text-center px-2 sm:px-4 md:px-6">
                <p class="text-sm sm:text-base md:text-lg font-semibold text-secondary mb-2 sm:mb-3 md:mb-4 register-cta" style="font-family:'Poppins',sans-serif;font-weight:700;font-size:20px;color:#5C2D62">{{ __('auth.unknown_text') }}</p>
                <button type="button"
                    @click="show = false; $wire.hide(); $dispatch('show-register-modal')"
                    x-bind:disabled="closing"
                    class="modal-btn-outline register-btn"
                    style="border-radius:15px;border:1px solid #DD3888;background:transparent;color:#DD3888;font-size:16px;font-family:'Poppins',sans-serif;font-weight:600;display:flex;margin:0 auto;box-sizing:border-box;align-items:center;justify-content:center;text-align:center;">
                    {{ __('auth.switch_to_register') }}
                </button>
            </div>
            </div>
        </div>
    </div>
</div>
