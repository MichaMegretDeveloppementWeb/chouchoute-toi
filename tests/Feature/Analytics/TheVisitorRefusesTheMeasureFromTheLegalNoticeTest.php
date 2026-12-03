<?php

declare(strict_types=1);

namespace Tests\Feature\Analytics;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The site measures its audience without asking, and anyone can refuse · from
 * the cookie section of the legal notice, by a form of the site's own posting
 * to analytics' route · the package gives the gesture, the site draws the
 * button. The booking's privacy notice, which the site copies, says the same.
 */
final class TheVisitorRefusesTheMeasureFromTheLegalNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_legal_notice_names_the_measure_cookie_and_offers_to_refuse_it(): void
    {
        $html = (string) $this->get(route('legal'))->assertOk()->getContent();

        $this->assertStringContainsString('un cookie de mesure', $html);
        $this->assertStringContainsString('gardé treize mois au plus, sans aucun tiers.', $html);
        $this->assertStringContainsString('Vous pouvez la désactiver ici :', $html);
        $this->assertStringContainsString('action="'.route('analytics.web.choice').'"', $html);
        $this->assertMatchesRegularExpression('/name="_token" value="[^"]+"/', $html);
        $this->assertStringContainsString('name="return" value="/mentions-legales"', $html);
        $this->assertStringContainsString('name="choice" value="refuse"', $html);
        $this->assertStringNotContainsString("Aucun cookie publicitaire, de suivi ou d'analyse n'est déposé", $html);
    }

    public function test_a_refusal_comes_back_to_the_legal_notice_which_offers_to_resume(): void
    {
        $this->post(route('analytics.web.choice'), ['choice' => 'refuse', 'return' => '/mentions-legales'])
            ->assertRedirect('/mentions-legales')
            ->assertCookie('fa_refused', '1', encrypted: false);

        $html = (string) $this->withUnencryptedCookie('fa_refused', '1')->get(route('legal'))->assertOk()->getContent();

        $this->assertStringContainsString('La mesure est désactivée sur ce navigateur.', $html);
        $this->assertStringContainsString('name="choice" value="resume"', $html);
        $this->assertStringNotContainsString('Vous pouvez la désactiver ici :', $html);
    }

    public function test_the_booking_privacy_notice_names_the_sites_measure_and_where_to_refuse_it(): void
    {
        $this->get(route('booking.public.privacy'))
            ->assertOk()
            ->assertSee('Le site y ajoute un cookie de mesure d’audience propre au site')
            ->assertSee('href="'.route('legal').'#cookies"', false)
            ->assertDontSee('Aucun ne sert à vous suivre.');
    }
}
