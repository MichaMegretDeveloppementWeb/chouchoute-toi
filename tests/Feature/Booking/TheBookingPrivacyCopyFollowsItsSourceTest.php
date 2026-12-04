<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use Tests\TestCase;

/**
 * The site keeps its own copy of booking's privacy page, to name its audience
 * measure · the rest of the copy is booking's text, word for word, so a tag of
 * booking that changes its page makes this fail, and the copy is read again.
 */
final class TheBookingPrivacyCopyFollowsItsSourceTest extends TestCase
{
    /** What the copy writes in place of booking's text, each with what booking writes there. */
    private const array WHAT_THE_COPY_ADDS = [
        "reservation, then one sheet · the site's copy, whose cookies part names\n     the site's own audience measure. --}}" => 'reservation, then one sheet. --}}',
        ' Le site y ajoute un cookie de mesure d’audience propre au site, gardé treize mois au plus, sans aucun tiers. Vous pouvez désactiver cette mesure depuis les <a class="fb-public-inline" href="{{ route(\'legal\') }}#cookies">mentions légales</a> du site.' => ' Aucun ne sert à vous suivre.',
    ];

    public function test_the_copy_is_bookings_page_with_the_sites_measure_added(): void
    {
        $copy = $this->read(resource_path('views/vendor/booking/public/privacy/index.blade.php'));
        $source = $this->read(base_path('vendor/falcon/booking/resources/views/public/privacy/index.blade.php'));

        foreach (self::WHAT_THE_COPY_ADDS as $added => $original) {
            $this->assertSame(1, substr_count($copy, $added), 'La copie ne porte plus ce qu’elle ajoute à booking : '.$added);
            $copy = str_replace($added, $original, $copy);
        }

        $this->assertSame($source, $copy, 'La page de confidentialité de booking a changé depuis que le site l’a copiée · relisez la copie, et reprenez-y ce qui a changé.');
    }

    private function read(string $path): string
    {
        return str_replace("\r\n", "\n", (string) file_get_contents($path));
    }
}
