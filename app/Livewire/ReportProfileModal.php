<?php

namespace App\Livewire;

use App\Models\Profile;
use App\Models\ProfileReport;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class ReportProfileModal extends Component
{
    use WithFileUploads;

    public bool $showModal = false;

    public ?int $profileId = null;

    public bool $submitted = false;

    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string|max:2000')]
    public string $message = '';

    #[Validate('nullable|image|max:5120')]
    public $screenshot = null;

    protected $listeners = ['show-report-modal' => 'show', 'hide-report-modal' => 'hide'];

    public function show($profileId): void
    {
        $this->profileId = (int) (is_array($profileId) ? ($profileId['profileId'] ?? null) : $profileId);
        $this->showModal = true;
        $this->submitted = false;
    }

    public function hide(): void
    {
        $this->showModal = false;
        $this->reset(['email', 'message', 'screenshot', 'submitted', 'profileId']);
        $this->resetErrorBag();
    }

    public function submit(): void
    {
        $throttleKey = 'report-profile|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]));

            return;
        }

        RateLimiter::hit($throttleKey, 300);

        $this->validate();

        $profile = $this->profileId ? Profile::find($this->profileId) : null;
        $user = auth()->user();
        $canReport = $profile && (
            ($profile->status === 'approved' && $profile->is_public)
            || ($user && (int) $profile->user_id === (int) $user->id)
            || ($user && $user->hasAnyRole(['admin', 'super_admin']))
        );

        // A public Livewire property can be altered independently of the
        // profile page. Recheck visibility before it enters member history.
        if (! $canReport) {
            $this->addError('email', __('front.profiles.detail_page.report_modal.invalid_profile'));

            return;
        }

        ProfileReport::create([
            'profile_id' => $this->profileId,
            'reporter_id' => auth()->id(),
            'email' => $this->email,
            'message' => $this->message,
            // Neveřejný disk: přílohy hlášení vidí jen administrace (audit M4).
            'screenshot_path' => $this->screenshot?->store('profile-reports', 'local'),
        ]);

        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.report-profile-modal');
    }
}
