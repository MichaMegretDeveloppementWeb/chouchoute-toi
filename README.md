# Chouchoute-toi

Le site d'Amandine David-Cruz, technicienne en extensions de cils à domicile
sur le bassin lémanique. Vitrine publique, prise de rendez-vous en ligne et
back-office.

Laravel 13, PHP 8.5, Livewire 4, Tailwind 4, Vite.

## Démarrer

Le site est servi par Herd sur https://chouchoute-toi.test. Il n'y a rien à
lancer pour l'afficher.

```bash
composer setup     # dépendances, .env, clé, migrations, lien du stockage, build
npm run dev        # rechargement à chaud pendant qu'on travaille
```

Les trois paquets viennent de dépôts GitHub privés : Composer a besoin d'un
jeton qui les lit, réglé une fois sur le poste, jamais dans le projet. Le
serveur en demande un aussi, le jour de la mise en ligne.

```bash
composer config --global --auth github-oauth.github.com VOTRE_JETON
```

## Les trois paquets

L'essentiel des écrans ne vit pas ici. Le projet assemble trois paquets
maison, pris par leurs étiquettes (`^1.0`) sur leurs dépôts GitHub :

| Paquet | Ce qu'il apporte |
|---|---|
| `falcon/ui-kit` | le design system : composants Blade, thème clair et sombre |
| `falcon/booking` | la réservation, l'agenda, le catalogue des prestations |
| `falcon/analytics` | la mesure d'audience et le module marketing |

Chacun sait dire si son installation tient debout :

```bash
php artisan booking:check
php artisan analytics:check
php artisan ui-kit:check
```

Ces trois commandes valent d'être lancées après une mise à jour de paquet.
Presque tout ce qu'elles vérifient échoue en silence : un import oublié laisse
des écrans sans style, un collecteur non posé ne mesure rien, et rien nulle
part ne s'en plaint.

`config/booking.php` et `config/analytics.php` sont les fichiers que livrent
les paquets, à quelques choix du site près, chacun commenté à sa ligne. Le kit
tourne sur ses réglages par défaut et n'a pas de fichier ici. Quand une
nouvelle version d'un paquet ajoute ou retire un réglage,
`ThePublishedConfigurationsFollowTheirPackagesTest` échoue et nomme la clé.
Republiez alors le fichier, puis remettez les choix du site, que
`git diff` montre :

```bash
php artisan vendor:publish --tag=booking-config --force
```

## Ce qui appartient à l'hôte

Les six pages publiques (accueil, prestations, à propos, avis, contact,
mentions légales), le graphe de données structurées du site, la coquille du
back-office dans laquelle les écrans des paquets viennent se poser, et la
grille tarifaire dans `config/tarifs.php`.

L'identité de l'entreprise vit dans `config/entreprise.php`, lue par
`App\Services\SiteGraphService` qui en fait le graphe de données structurées.
Le pied de page écrit encore le téléphone et l'adresse de courriel à la main :
les changer ici ne les change pas là.

## Travailler dessus

```bash
composer test      # la suite
composer analyse   # PHPStan
npm run build      # après toute mise à jour de paquet
```

Le `npm run build` n'est pas facultatif après un `composer update` d'un
paquet : votre feuille a été fabriquée en lisant ses vues telles qu'elles
étaient au dernier build.

Les paquets ont leur propre chaîne, à lancer depuis leur dossier et jamais
depuis ici, leurs dépendances n'étant pas les nôtres :

```bash
cd packages/falcon-booking && composer qa
```

### Travailler sur un paquet

Chaque paquet se développe dans `packages/`, dans son propre dépôt. Pour voir
une modification d'un paquet dans le site, liez-le le temps du travail ·

```bash
composer config repositories.falcon-booking path packages/falcon-booking
composer config minimum-stability dev
composer update falcon/booking
```

**Avant tout commit, revenez aux étiquettes** · un lien laissé ferait chercher
au serveur un dossier qu'il n'a pas, et `ThePackagesComeFromTheirTagsTest` le
refuse ·

```bash
git checkout composer.json composer.lock
composer install
php artisan vendor:publish --tag=laravel-assets --force
```

Une modification d'un paquet arrive dans le site par l'étiquette suivante de ce
paquet.

## Documentation

- [`docs/structure-fichiers.md`](docs/structure-fichiers.md) : où va quoi,
  contrôleurs, vues, partials
- [`docs/assets-vite.md`](docs/assets-vite.md) : une page, une feuille, un
  point d'entrée
- [`docs/back-office.md`](docs/back-office.md) : la coquille partagée et
  comment y accrocher un paquet
