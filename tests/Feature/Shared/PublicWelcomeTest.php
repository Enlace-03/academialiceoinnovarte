<?php

declare(strict_types=1);

namespace Tests\Feature\Shared;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Páginas públicas del inicio (fase 1): Modelo pedagógico y Misión y visión.
 */
class PublicWelcomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_sees_the_pedagogical_model_page(): void
    {
        $this->get(route('welcome'))
            ->assertOk()
            ->assertSeeText('El arte de soñar y crear para transformar')
            ->assertSeeText('abre caminos para aprender, imaginar y transformar.')
            ->assertSeeText('Contenido educativo');
    }

    public function test_a_guest_sees_the_mission_and_vision_page(): void
    {
        $this->get(route('welcome.mission'))
            ->assertOk()
            ->assertSeeText('Misión y visión')
            ->assertSeeText('cada niño descubre que aprender puede ser una gran aventura.')
            ->assertSeeText('soñamos con una escuela que inspire a aprender');
    }

    public function test_each_page_marks_only_its_own_link_as_current(): void
    {
        foreach (['welcome', 'welcome.mission'] as $page) {
            $html = $this->get(route($page))->getContent();

            $this->assertSame(1, substr_count($html, 'aria-current="page"'));
            $this->assertMatchesRegularExpression('~href="'.preg_quote(route($page), '~').'"\s+aria-current="page"~', $html);
        }
    }

    public function test_the_four_role_buttons_lead_to_login(): void
    {
        $html = $this->get(route('welcome.mission'))->getContent();

        preg_match('~<nav[^>]*aria-label="Ingresar según tu rol">(.*?)</nav>~s', $html, $roles);
        preg_match_all('~<a href="([^"]*)"~', $roles[1] ?? '', $links);

        $this->assertSame(array_fill(0, 4, route('login')), $links[1]);
    }

    public function test_an_authenticated_user_is_redirected_from_both_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('welcome'))->assertRedirect();
        $this->get(route('welcome.mission'))->assertRedirect();
    }

    public function test_a_social_network_without_url_is_not_shown(): void
    {
        config(['innovartec.socials' => [
            ['label' => 'Instagram', 'icon' => 'social-instagram.svg', 'url' => 'https://example.com/ig'],
            ['label' => 'TikTok', 'icon' => 'social-tiktok.svg', 'url' => null],
        ]]);

        $this->get(route('welcome'))
            ->assertSee('aria-label="Instagram"', false)
            ->assertDontSee('TikTok');
    }

    public function test_the_mission_video_is_shown_with_its_poster(): void
    {
        config(['innovartec.mission_video' => 'videos/mision.mp4']);

        $this->get(route('welcome.mission'))
            ->assertSee('<video', false)
            ->assertSee(asset('videos/mision.mp4'), false)
            ->assertSee('poster="'.asset('images/innovartec/video-mision-portada.webp').'"', false);
    }

    public function test_the_login_page_greets_and_links_back_to_the_welcome_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('¡Qué alegría verte!')
            ->assertSee('placeholder="Escribe tu correo o tu usuario"', false)
            ->assertSee('href="'.route('welcome').'"', false);
    }

    public function test_without_a_mission_video_only_the_poster_is_shown(): void
    {
        config(['innovartec.mission_video' => null]);

        $this->get(route('welcome.mission'))
            ->assertDontSee('<video', false)
            ->assertSee(asset('images/innovartec/video-mision-portada.webp'), false);
    }
}
