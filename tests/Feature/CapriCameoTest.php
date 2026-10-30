<?php

namespace Tests\Feature;

use Tests\TestCase;

class CapriCameoTest extends TestCase
{
    public function test_capri_can_show_up_on_the_fun_pages(): void
    {
        foreach (['/', '/now', '/terminal'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('window.CAPRI_MODEL', false)
                ->assertSee('models\/capri.glb', false);
        }
    }

    public function test_the_terminal_lets_her_haunt_it(): void
    {
        $this->get('/terminal')
            ->assertSee('window.CAPRI_CONFIG', false)
            ->assertSee('capri:appear', false);
    }

    public function test_the_model_is_public_and_the_old_page_is_gone(): void
    {
        $this->assertFileExists(public_path('models/capri.glb'));
        $this->get('/capri')->assertNotFound();
    }
}
