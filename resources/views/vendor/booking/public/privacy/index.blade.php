{{-- What the booking does with the data it collects · the head of the
     reservation, then one sheet · the site's copy, whose cookies part names
     the site's own audience measure. --}}
@push('head')
    @include('booking::public.partials.head')
@endpush

@php
    $years = $privacy->keptForYears.' '.($privacy->keptForYears === 1 ? 'an' : 'ans');
@endphp

<x-booking::page area="public" :title="$bookingTitle">
    <main class="fb-public-wide">
        <section aria-labelledby="fb-privacy-heading">
            <x-booking::public.booking.page-head :establishment="$establishment" :line="$whereWeReceive"
                title="Politique de confidentialité" heading-id="fb-privacy-heading" />

            <div class="fb-public-card fb-doc">
                {{-- Who answers for the data --}}
                <section class="fb-doc-part" aria-labelledby="fb-controller">
                    <h2 class="fb-doc-title" id="fb-controller">Qui est responsable de vos données</h2>

                    <p class="fb-doc-text">
                        {{ $privacy->establishmentName }}@if ($privacy->seat), {{ $privacy->seat }},@endif
                        est responsable des données que vous confiez en réservant un rendez-vous sur ce site.
                    </p>
                </section>

                {{-- What is collected --}}
                <section class="fb-doc-part" aria-labelledby="fb-collected">
                    <h2 class="fb-doc-title" id="fb-collected">Ce que nous recueillons</h2>

                    <ul class="fb-doc-list">
                        <li class="fb-doc-list-item">votre nom et votre prénom ;</li>
                        <li class="fb-doc-list-item">votre numéro de téléphone et votre adresse e-mail ;</li>
                        @if ($privacy->collectsAHomeAddress)
                            <li class="fb-doc-list-item">votre adresse, pour un rendez-vous à domicile ;</li>
                        @endif
                        <li class="fb-doc-list-item">vos rendez-vous : leur date, les prestations choisies et la personne qui vous reçoit ;</li>
                        <li class="fb-doc-list-item">ce que vous écrivez dans « Informations complémentaires » ;</li>
                        <li class="fb-doc-list-item">l’adresse de votre connexion, sous une forme qui ne permet pas de vous reconnaître, le temps de limiter les abus.</li>
                    </ul>
                </section>

                {{-- Why --}}
                <section class="fb-doc-part" aria-labelledby="fb-purposes">
                    <h2 class="fb-doc-title" id="fb-purposes">Pourquoi</h2>

                    <ul class="fb-doc-list">
                        <li class="fb-doc-list-item">préparer et tenir votre rendez-vous ;</li>
                        <li class="fb-doc-list-item">vous envoyer une confirmation, un message si votre rendez-vous change{{ $privacy->sendsReminders ? ', et un rappel avant la date' : '' }} ;</li>
                        <li class="fb-doc-list-item">vous reconnaître quand vous revenez, grâce à votre numéro de téléphone ;</li>
                        <li class="fb-doc-list-item">vous donner accès à vos rendez-vous par un lien personnel, valable {{ $privacy->linkLifetimeDays }} {{ $privacy->linkLifetimeDays === 1 ? 'jour' : 'jours' }}.</li>
                    </ul>

                    <p class="fb-doc-text">
                        Ces données sont nécessaires au service que vous demandez. Elles ne servent à aucune publicité, et ne sont ni vendues ni cédées.
                    </p>
                </section>

                {{-- Who receives them --}}
                <section class="fb-doc-part" aria-labelledby="fb-recipients">
                    <h2 class="fb-doc-title" id="fb-recipients">Qui y a accès</h2>

                    <p class="fb-doc-text">
                        {{ $privacy->establishmentName }} et son équipe. L’hébergeur du site et le service qui envoie les e-mails les traitent pour son compte, et pour rien d’autre.
                    </p>

                    @if ($privacy->sendsTextMessages)
                        <p class="fb-doc-text">
                            Si nous vous envoyons un SMS, votre numéro est transmis au service qui l’envoie, pour cet envoi seulement.
                        </p>
                    @endif

                    @if ($privacy->checksHomeAddresses)
                        <p class="fb-doc-text">
                            Pour un rendez-vous à domicile, votre adresse est transmise au service public de géolocalisation de l’IGN, pour vérifier qu’elle est dans notre zone de déplacement.
                        </p>
                    @endif
                </section>

                {{-- How long --}}
                <section class="fb-doc-part" aria-labelledby="fb-retention">
                    <h2 class="fb-doc-title" id="fb-retention">Combien de temps</h2>

                    <p class="fb-doc-text">
                        Tant que vous êtes client, puis {{ $years }} après votre dernier rendez-vous. Elles sont ensuite supprimées. Vous pouvez demander leur suppression plus tôt.
                    </p>

                    <p class="fb-doc-text">
                        Si l’établissement a bloqué pour vous la réservation en ligne, une empreinte de votre numéro et de votre adresse e-mail est gardée tant que dure ce blocage, puis {{ $years }} après la suppression de vos données. Elle ne permet pas de les retrouver, et sert seulement à refuser une nouvelle réservation en ligne faite avec eux.
                    </p>
                </section>

                {{-- Rights --}}
                <section class="fb-doc-part" aria-labelledby="fb-rights">
                    <h2 class="fb-doc-title" id="fb-rights">Vos droits</h2>

                    <p class="fb-doc-text">
                        Vous pouvez consulter vos données, les corriger, les faire supprimer, en limiter l’usage, vous opposer à leur traitement ou en recevoir une copie.
                        @if ($privacy->email)
                            Écrivez à <a class="fb-public-inline" href="mailto:{{ $privacy->email }}">{{ $privacy->email }}</a>.
                        @elseif ($privacy->phone)
                            {{ \Falcon\Booking\Services\Web\Text\PhoneCallService::within('Appelez le '.$privacy->phone.'.', $privacy->phone) }}
                        @endif
                    </p>

                    <p class="fb-doc-text">
                        Si vous estimez que vos droits ne sont pas respectés, vous pouvez adresser une réclamation à la CNIL, sur <a class="fb-public-inline" href="https://www.cnil.fr" target="_blank" rel="noopener noreferrer">www.cnil.fr</a>.
                    </p>
                </section>

                {{-- Cookies --}}
                <section class="fb-doc-part" aria-labelledby="fb-cookies">
                    <h2 class="fb-doc-title" id="fb-cookies">Cookies</h2>

                    <p class="fb-doc-text">
                        La réservation ne dépose que les cookies nécessaires à son fonctionnement : celui qui garde votre session ouverte sur vos rendez-vous, et celui qui protège les formulaires. Le site y ajoute un cookie de mesure d’audience propre au site, gardé treize mois au plus, sans aucun tiers. Vous pouvez désactiver cette mesure depuis les <a class="fb-public-inline" href="{{ route('legal') }}#cookies">mentions légales</a> du site.
                    </p>
                </section>
            </div>
        </section>

        @include('booking::public.partials.footer', ['currentPage' => 'privacy'])
    </main>
</x-booking::page>
