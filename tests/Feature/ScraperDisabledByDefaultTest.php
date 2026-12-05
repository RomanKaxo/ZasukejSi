<?php

namespace Tests\Feature;

use App\Models\ScrapeSource;
use App\Services\Scraping\HttpFetcher;
use App\Services\Scraping\ScraperGate;
use App\Services\Scraping\ScrapeRunner;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/**
 * Audit v5, R20: scraper cizích webů je bez výslovného zapnutí vypnutý.
 * Testy nic nestahují: kde by scraper běžel, je Http::fake bez jediného požadavku.
 */
class ScraperDisabledByDefaultTest extends TestCase
{
    use RefreshDatabase;

    private function source(): ScrapeSource
    {
        return ScrapeSource::create([
            'name' => 'Test',
            'slug' => 'test',
            'base_url' => 'https://example.test',
            'adapter' => 'generic',
            'is_enabled' => true,
            'schedule_hours' => 6,
            'settings' => ['crawl_delay' => 0, 'listing_path' => '/list', 'respect_robots' => false],
        ]);
    }

    public function test_the_shipped_default_is_off(): void
    {
        // phpunit.xml zapíná scraper pro ostatní testy, proto se výchozí hodnota čte ze souborů.
        $this->assertStringContainsString("env('SCRAPER_ENABLED', false)", file_get_contents(config_path('scraper.php')));
        $this->assertMatchesRegularExpression('/^SCRAPER_ENABLED=false$/m', file_get_contents(base_path('.env.example')));
    }

    public function test_a_closed_gate_blocks_runs_and_requests(): void
    {
        config(['scraper.enabled' => false]);
        Http::fake();
        $source = $this->source();

        foreach ([
            fn () => app(ScrapeRunner::class)->run($source),
            fn () => app(ScrapeRunner::class)->ingestHtml($source, 'https://example.test/a', '<html></html>'),
            fn () => app(HttpFetcher::class)->get($source, 'https://example.test/a'),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Zavřený vypínač musí zastavit scraper.');
            } catch (RuntimeException $e) {
                $this->assertSame(ScraperGate::MESSAGE, $e->getMessage());
            }
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('scrape_runs', 0);
    }

    public function test_commands_refuse_to_run_when_closed(): void
    {
        config(['scraper.enabled' => false]);
        Http::fake();
        $this->source();

        foreach (['scrape:run test', 'scrape:due --force', 'scrape:verify', 'scrape:import'] as $command) {
            $this->assertSame(1, Artisan::call($command), $command);
            $this->assertStringContainsString('Scraper je vypnutý', Artisan::output());
        }

        Http::assertNothingSent();
    }

    public function test_the_scheduler_skips_scraping_when_closed(): void
    {
        $due = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains($event->command, 'scrape:due') || str_contains($event->command, 'scrape:verify'));

        $this->assertCount(2, $due);

        config(['scraper.enabled' => false]);
        $due->each(fn ($event) => $this->assertFalse($event->filtersPass($this->app), $event->command));

        config(['scraper.enabled' => true]);
        $due->each(fn ($event) => $this->assertTrue($event->filtersPass($this->app), $event->command));
    }
}
