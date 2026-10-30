<?php

namespace Tests\Feature;

use App\Support\DeployInfo;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FunPackTest extends TestCase
{
    private string $deployFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->deployFile = storage_path('app/deploy.json');
        File::delete($this->deployFile);
    }

    protected function tearDown(): void
    {
        File::delete($this->deployFile);
        parent::tearDown();
    }

    public function test_now_and_terminal_pages_load(): void
    {
        $this->get('/now')->assertOk()->assertSee('Now')->assertSee('data-fun-toggle', false);
        $this->get('/terminal')->assertOk()->assertSee('guest@izwansalim:~$')->assertSee('mohdizwansalim@gmail.com');
    }

    public function test_unknown_pages_get_the_custom_404(): void
    {
        $this->get('/this-does-not-exist')
            ->assertNotFound()
            ->assertSee('This page got pushed on a Friday.')
            ->assertSee('/this-does-not-exist');
    }

    public function test_the_homepage_has_the_toggle_and_scripts(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-fun-toggle', false)
            ->assertSee('fun/fun.js', false)
            ->assertSee('fun/fun.css', false)
            ->assertSee('Old-school players know: ↑ ↑ ↓ ↓ …')
            ->assertDontSee('data-fun-badge', false); // no deploy record yet
    }

    public function test_the_deploy_badge_appears_once_the_deploy_record_exists(): void
    {
        File::put($this->deployFile, json_encode(['sha' => '647e5b6', 'deployed_at' => '2026-10-30T03:00:00Z']));

        $this->get('/')->assertOk()->assertSee('data-fun-badge', false)->assertSee('647e5b6');
    }

    public function test_deploy_info_is_defensive_about_the_file(): void
    {
        File::put($this->deployFile, json_encode(['sha' => '"><zz>abc123def', 'deployed_at' => '2026-10-30T03:00:00Z']));
        $info = new DeployInfo;
        $this->assertSame('abc123d', $info->sha(), 'only hex characters survive');
        $this->assertTrue($info->onFriday());
        $this->assertSame('Asia/Kuala_Lumpur', $info->at()->timezoneName);

        File::put($this->deployFile, '{not json');
        $this->assertFalse((new DeployInfo)->exists());
    }
}
