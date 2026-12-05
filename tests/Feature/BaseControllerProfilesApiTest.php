<?php

namespace Tests\Feature;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Základní Controller nese výpis profilů pro API (getProfiles). Vybíral sloupec
 * `gender` z tabulky profiles, ale pohlaví se přesunulo na uživatele, takže
 * dotaz padal na neexistujícím sloupci.
 */
class BaseControllerProfilesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_profile_listing_reads_gender_from_the_user(): void
    {
        $user = User::factory()->create(['gender' => 'female']);
        Profile::factory()->create(['user_id' => $user->id, 'status' => 'approved', 'is_public' => true]);

        $controller = new class extends Controller {};

        $payload = $controller->getProfiles(Request::create('/api/profiles', 'GET'))->getData(true);

        $this->assertCount(1, $payload['data']);
        $this->assertSame('female', $payload['data'][0]['gender']);
    }
}
