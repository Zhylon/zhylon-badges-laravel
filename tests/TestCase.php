<?php

namespace Zhylon\BadgesLaravel\Tests;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Zhylon\BadgesLaravel\Facades\Badges;
use Illuminate\Database\Schema\Blueprint;
use Orchestra\Testbench\TestCase as Orchestra;
use Zhylon\BadgesLaravel\BadgesServiceProvider;
use Zhylon\BadgesLaravel\Tests\Fixtures\Member;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function getPackageProviders($app): array
    {
        return [
            BadgesServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'Badges' => Badges::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('zbadges.key', 'secret-key');
    }

    /**
     * Three members, two of them verified.
     */
    protected function createMembers(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->boolean('verified');
        });

        foreach ([true, true, false] as $verified) {
            Member::query()->create(['verified' => $verified]);
        }
    }
}
