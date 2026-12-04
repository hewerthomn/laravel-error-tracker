<?php

use Hewerthomn\ErrorTracker\Models\Event;
use Hewerthomn\ErrorTracker\Models\Issue;
use Hewerthomn\ErrorTracker\Models\IssueTrend;
use Hewerthomn\ErrorTracker\Services\ErrorTrackerManager;
use Hewerthomn\ErrorTracker\Services\IssueStatusService;
use Hewerthomn\ErrorTracker\Tests\TestCase;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $postgresPort = getenv('ERROR_TRACKER_TEST_POSTGRES_PORT');

    config(['database.connections.tracker_test' => $postgresPort === false
        ? ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]
        : [
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'port' => (int) $postgresPort,
            'database' => 'error_tracker_test',
            'username' => 'error_tracker_test',
            'password' => 'error_tracker_test',
            'search_path' => 'tracker_test_'.bin2hex(random_bytes(8)),
            'prefix' => '',
        ],
    ]);

    $connection = DB::connection('tracker_test');

    if ($connection->getDriverName() === 'pgsql') {
        $connection->statement('CREATE SCHEMA '.$connection->getConfig('search_path'));
    }

    /** @var TestCase $this */
    $this->artisan('migrate', ['--database' => 'tracker_test'])->assertSuccessful();
});

afterEach(function () {
    $connection = DB::connection('tracker_test');

    if ($connection->getDriverName() === 'pgsql') {
        $connection->statement('DROP SCHEMA IF EXISTS '.$connection->getConfig('search_path').' CASCADE');
    }

    DB::purge('tracker_test');
});

dataset('tracker connection modes', [
    'configured tracker connection' => ['error-tracker.database.connection'],
    'default connection' => ['database.default'],
]);

function failAfterUpdatingTrend(): void
{
    IssueTrend::updated(function (IssueTrend $trend) {
        expect(Event::query()->where('issue_id', $trend->issue_id)->count())->toBe($trend->events_count);

        throw new RuntimeException('Controlled trend update failure');
    });
}

it('rolls back a new issue, event and trend when updating trends fails', function (string $connectionSetting) {
    config([$connectionSetting => 'tracker_test']);
    expect(DB::connection('tracker_test')->transactionLevel())->toBe(0);
    failAfterUpdatingTrend();

    expect(fn () => app(ErrorTrackerManager::class)->record(new RuntimeException('New capture')))
        ->toThrow(RuntimeException::class, 'Controlled trend update failure');

    expect(DB::connection('tracker_test')->transactionLevel())->toBe(0)
        ->and(Issue::query()->count())->toBe(0)
        ->and(Event::query()->count())->toBe(0)
        ->and(IssueTrend::query()->count())->toBe(0);
})->with('tracker connection modes');

it('preserves the existing issue, event and trend when updating trends fails', function (string $connectionSetting) {
    config([$connectionSetting => 'tracker_test']);
    /** @var TestCase $this */
    $this->travelTo(now()->startOfHour()->addMinute());
    $manager = app(ErrorTrackerManager::class);
    $throwable = new RuntimeException('Repeated capture');
    $first = $manager->record($throwable);
    $resolved = app(IssueStatusService::class)->resolve($first->issue, 'Already investigated');
    $issueBefore = $resolved->getRawOriginal();
    $eventBefore = $first->event->getRawOriginal();
    $trendBefore = IssueTrend::query()->sole()->getRawOriginal();

    $this->travel(1)->second();
    expect(DB::connection('tracker_test')->transactionLevel())->toBe(0);
    failAfterUpdatingTrend();

    expect(fn () => $manager->record($throwable, ['level' => 'warning']))
        ->toThrow(RuntimeException::class, 'Controlled trend update failure');

    expect(DB::connection('tracker_test')->transactionLevel())->toBe(0)
        ->and(Issue::query()->sole()->getRawOriginal())->toBe($issueBefore)
        ->and(Event::query()->sole()->getRawOriginal())->toBe($eventBefore)
        ->and(IssueTrend::query()->sole()->getRawOriginal())->toBe($trendBefore);
})->with('tracker connection modes');

it('commits issue, event and trend to the same connection', function (string $connectionSetting) {
    config([$connectionSetting => 'tracker_test']);

    $result = app(ErrorTrackerManager::class)->record(new RuntimeException('Successful capture'));
    $tracker = DB::connection('tracker_test');
    $other = DB::connection('testbench');

    expect(DB::getDefaultConnection())->toBe($connectionSetting === 'database.default' ? 'tracker_test' : 'testbench')
        ->and($tracker->transactionLevel())->toBe(0)
        ->and($tracker->table('error_tracker_issues')->sole()->id)->toBe($result->issue->id)
        ->and($tracker->table('error_tracker_events')->sole()->id)->toBe($result->event->id)
        ->and($tracker->table('error_tracker_issue_trends')->sole()->events_count)->toBe(1)
        ->and($other->table('error_tracker_issues')->count())->toBe(0)
        ->and($other->table('error_tracker_events')->count())->toBe(0)
        ->and($other->table('error_tracker_issue_trends')->count())->toBe(0);
})->with('tracker connection modes');
