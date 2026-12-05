<div x-data x-cloak @keydown.escape.window="$store.reportedCase.close()">
    <div x-show="$store.reportedCase.isOpen"
        x-transition.opacity
        @click="$store.reportedCase.close()"
        class="fixed inset-0 z-[110] zs-modal-veil">
    </div>

    <div x-show="$store.reportedCase.isOpen"
        x-trap.inert="$store.reportedCase.isOpen"
        role="dialog" aria-modal="true" aria-labelledby="reported-case-title"
        x-transition.opacity
        @click.self="$store.reportedCase.close()"
        class="fixed inset-0 z-[110] flex items-start justify-center p-4 pt-24 overflow-y-auto">
        <div @click.stop
            class="relative w-[92vw] max-w-[600px] p-6 md:p-12"
            style="min-height:1323px;background:#FFFFFF;border-radius:24px;box-sizing:border-box;">

            <button type="button" @click="$store.reportedCase.close()" aria-label="{{ __('front.a11y.close') }}"
                style="position:absolute;right:35px;top:35px;width:35px;height:35px;border-radius:50%;background:#DD3888;border:none;display:flex;align-items:center;justify-content:center;">
                <x-icons name="cross" style="width:12px;height:12px;color:#FFFFFF;" />
            </button>

            <template x-if="$store.reportedCase.data">
                <div>
                    <div class="flex justify-center">
                        <x-icons name="TriangleAlert" style="width:40px;height:40px;color:#DD3888;" />
                    </div>

                    <h2 id="reported-case-title" class="text-center mt-4" style="font-family:'Poppins',sans-serif;font-weight:700;font-size:36px;color:#5C2D62;">
                        {{ __('front.account.member.block_reason') }}
                    </h2>
                    <h3 class="text-center mt-1" style="font-family:'Poppins',sans-serif;font-weight:700;font-size:24px;color:#DD3888;" x-text="$store.reportedCase.data.name"></h3>

                    <div class="mt-1" style="width:190px;height:30px;border-radius:8px;background:#FFFFFF;display:flex;align-items:center;justify-content:center;margin-left:auto;margin-right:auto;">
                        {{-- Each tile keeps its size and shows a dash when the
                             value is absent, rather than "null cm". --}}
                        <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:600;font-size:11px;color:#505050;" x-text="$store.reportedCase.data.location || '—'"></span>
                    </div>

                    <div class="flex gap-3 mt-1 justify-center">
                        <div style="width:91px;height:30px;border-radius:8px;background:#FFFFFF;display:flex;align-items:center;justify-content:center;">
                            <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:600;font-size:11px;color:#505050;" x-text="$store.reportedCase.data.height ? $store.reportedCase.data.height + ' cm' : '—'"></span>
                        </div>
                        <div style="width:91px;height:30px;border-radius:8px;background:#FFFFFF;display:flex;align-items:center;justify-content:center;">
                            <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:600;font-size:11px;color:#505050;" x-text="$store.reportedCase.data.age ? $store.reportedCase.data.age + ' {{ __('front.profiles.list.years') }}' : '—'"></span>
                        </div>
                    </div>

                    <div class="mt-4 mx-auto p-4 md:p-5" style="width:510px;max-width:100%;background:#F2F2F2;border-radius:15px;box-sizing:border-box;">
                        <div class="flex flex-col md:flex-row items-center md:items-stretch gap-4">
                            <div class="relative flex-shrink-0 w-[180px] h-[227px] md:w-[210px] md:h-[265px]" style="border-radius:15px;overflow:hidden;">
                                {{-- Real photo or a neutral placeholder; never a
                                     stock model image belonging to someone else. --}}
                                <img x-show="$store.reportedCase.data.image" :src="$store.reportedCase.data.image" alt="" class="w-full h-full object-cover" />
                                <div x-show="!$store.reportedCase.data.image" style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;background:#f6eef7;">
                                    <svg class="h-14 w-14" style="color:#d6c7dc;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <div class="absolute left-0 right-0 bottom-3 flex justify-center" style="gap:3px;">
                                    <template x-for="n in 5" :key="n">
                                        <span class="w-2.5 h-2.5 rounded-full bg-white flex items-center justify-center" style="box-shadow: 0 0 0 1px rgba(0,0,0,0.04);">
                                            <span class="w-1.5 h-1.5 rounded-full" :class="n === 1 ? 'bg-[#DD3888]' : 'bg-transparent'"></span>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <div class="w-full md:flex-1 space-y-2">
                                <template x-for="allegation in $store.reportedCase.data.allegations" :key="allegation">
                                    <div style="height:30px;border-radius:8px;background:#FFFFFF;display:flex;align-items:center;justify-content:center;">
                                        <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;font-size:11px;color:#505050;" x-text="allegation"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <p class="mt-4" style="font-family:'Poppins',sans-serif;font-weight:400;font-size:14px;color:#505050;" x-text="$store.reportedCase.data.reason"></p>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.store('reportedCase', {
            isOpen: false,
            data: null,
            open(payload) {
                this.data = payload;
                this.isOpen = true;
                document.body.style.overflow = 'hidden';
                document.body.classList.add('modal-open');
            },
            close() {
                this.isOpen = false;
                document.body.style.overflow = '';
                document.body.classList.remove('modal-open');
            }
        });
    });
</script>
