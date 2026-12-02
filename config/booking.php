<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Integration
    |--------------------------------------------------------------------------
    |
    | Decided once, by the developer installing the package. Everything here
    | describes how the package mounts inside its host, never how the business
    | behaves. Business settings live in the database and are edited from the
    | interface: see the "settings" section at the bottom for their seed values.
    |
    */

    'admin' => [
        'route_prefix' => 'admin/agenda',

        // Routes are registered outside the host's own groups, so this stack
        // must include the session middleware. Whatever is listed here is also
        // registered as Livewire persistent middleware, otherwise it would not
        // apply to component updates. `auth.session` closes a session whose
        // password changed elsewhere, as on the site's own screens.
        'middleware' => ['web', 'auth:admin', 'auth.session'],

        // The guard the screens run behind, used to name the actor of a change
        // in the audit journal. Null falls back to the application's default
        // guard, which is rarely the right one for a back office.
        'guard' => 'admin',

        // Extra middleware for one branch of the ability tree, keyed by ability
        // name (e.g. ['booking.settings' => ['password.confirm']]). Every
        // screen of that branch takes it after the door and its ability, and
        // every click on those screens replays it. Empty, no screen takes more
        // than the door. Who may open or do what is not set here: see
        // docs/autorisation.md.
        'middleware_for' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | The accounts of the team
    |--------------------------------------------------------------------------
    |
    | The host's class that creates the accounts the team signs in with, and
    | follows what becomes of them · it implements
    | Falcon\Booking\Contracts\Admin\Account\ProvidesAccounts, see
    | docs/autorisation.md. While no class answers to this name, nothing
    | changes: a fiche gives no access, and no screen speaks of one. Null turns
    | them off, whatever exists.
    |
    */
    'accounts' => 'App\Booking\Accounts',

    /*
    |--------------------------------------------------------------------------
    | The roles of the team
    |--------------------------------------------------------------------------
    |
    | The host's class that declares its roles and what each opens in booking ·
    | it implements Falcon\Booking\Contracts\Authorization\DeclaresRoles, see
    | docs/autorisation.md. While no class answers to this name, every
    | signed-in account opens what the rules leave open. Once one does, an
    | account whose role it does not declare opens nothing of booking.
    |
    | The role is read in this column of the signed-in account · a host may
    | share one role between its packages, or give each package its own.
    |
    */
    'roles' => 'App\Booking\Roles',

    'roles_column' => 'role',

    /*
    |--------------------------------------------------------------------------
    | The shell around each area
    |--------------------------------------------------------------------------
    |
    | One key per area, named after it. The value is a Blade COMPONENT — a
    | screen opens it as a tag and fills its slot, so name it the way you would
    | write it: 'layout.admin' for <x-layout.admin>. Null uses the package's own
    | shell.
    |
    | The back office's carries the package's own sidebar: a host whose back
    | office has its own names it here. The public page's is drawn whole · an
    | establishment with no website has only that page.
    |
    | There is no section to name any more. A component layout has a slot, and a
    | slot cannot be missed the way a section name could.
    |
    */
    'layouts' => [
        // The back office takes the site's own shell, with its sidebar and its
        // account. The public pages take the site's too · its header, its
        // footer, its face and its colours, set in `css/web/booking.css`.
        'admin' => 'layout.admin',
        'public' => 'layout.booking',
    ],

    /*
    | The public page, the one clients see. The package routes it itself, since
    | an establishment with no website has only this page, and everything below
    | lets a host take over one level without touching another.
    */
    'public' => [
        // Where the page answers. Changed once, at installation: an address is
        // what one changes least willingly, every shared link and bookmark
        // dying at the first rename.
        'route_prefix' => 'reservation',

        // No `auth` here, unlike the back office: this page is the one place
        // the package speaks to someone who has no account.
        'middleware' => ['web'],

        // False stops the package registering its public routes at all, for a
        // host that would rather mount the views under routes of its own. The
        // page then answers nowhere until it does.
        'routes' => true,

        // How a client is recognised on their own space. A configuration key
        // and not a setting: recognising someone is a design decision, not a
        // button in an administration screen. `magic_link` sends an address by
        // e-mail that exchanges for a session, so there is nothing to create
        // and no password to store. Another strategy joins as a second
        // implementation of `Contracts\Web\Client\IdentifiesTheClient`, and only
        // the chosen one is mounted.
        'identification' => 'magic_link',

        // How many days a link stays open. It can open a client's whole
        // space, so it expires · an e-mail that carries one mints it fresh, and
        // a client whose link died goes through "retrouver mes rendez-vous".
        'link_lifetime_days' => 30,
    ],

    /*
    | There is nothing to set for the assets, and that is the point.
    |
    | The package compiles its sheet, its two scripts and its sheet of flags,
    | ships them already compiled, and `vendor:publish` lays a copy in your
    | public directory. You
    | import nothing, scan none of the package's views, and install no build
    | dependency.
    |
    | The one thing to do, at every deployment:
    |
    |     php artisan vendor:publish --tag=laravel-assets --force
    |
    | Without it the screens raise, naming the command, rather than silently
    | serving a stale sheet.
    |
    | Where the copy lands is set at the kit, `ui.assets.path`, for the whole
    | suite at once.
    */

    'seo' => [
        // When the host already describes its business in JSON-LD, put its @id
        // here: the package then emits no business node of its own, its
        // `Service` nodes point at that entity instead, and a place at the
        // seat's address is that entity rather than a second one. Two
        // competing establishments on one page make the result worse, not
        // richer. A value leading with `#` is read on the application's root,
        // `url('/')`. Only useful when the funnel renders into the host's own
        // layout, which then carries the host's description.
        'business_entity_id' => '#business',

        // The same for the host's `WebSite`: the package then declares none,
        // and its page is part of the host's site.
        'website_entity_id' => '#website',

        // The page title, for every public page. The entry's page name is
        // « Réserver en ligne ».
        'title_pattern' => ':page · :business',
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | Two disks, and they are not interchangeable. One is public because a logo
    | only means something displayed; the other is private because it holds
    | photographs of people.
    |
    */

    /*
    | The establishment's own media: logo, cover, gallery.
    |
    | The package declares this disk itself, from its ServiceProvider, so the
    | host never has to touch `config/filesystems.php`. Its only chore is one
    | `php artisan storage:link`. Naming another disk here sends everything
    | elsewhere, S3 for instance; the package declares its own only when the
    | name is free, never over an existing one.
    */
    'media' => [
        'disk' => env('BOOKING_MEDIA_DISK', 'booking_media'),

        // What a phone photograph weighs, the server making its sizes itself.
        'max_size_kb' => 8192,
    ],

    /*
    | A client's attachments.
    |
    | The disk is private and stays private: these are photographs of people,
    | and a public path is a link that outlives any check on rights. The
    | download goes through a route, behind the same guard as the screens.
    */
    'attachments' => [
        'disk' => env('BOOKING_ATTACHMENTS_DISK', 'local'),

        // What a phone photograph weighs today, with room to spare.
        'max_size_kb' => 8192,
    ],

    /*
    | Telephone numbers, stored in E.164.
    |
    | libphonenumber judges them, against the numbering plan of every country:
    | whether a number exists, whether it is a mobile, and how it is written.
    |
    | `default_country` is the country the field opens on, and the one whose
    | numbers show in their national form · the others show their dialling
    | code. Out of `countries`, the first country listed takes its place, and
    | `booking:check` says so.
    |
    | `countries` only says which countries the field offers, by their ISO
    | code, in this order · their name, flag and dialling code come from the
    | code. A number from any other country is still accepted when it is typed
    | with its dialling code. Add a country to the field by adding its code · a
    | code the library does not know is left out, and `booking:check` names it.
    */
    'phone' => [
        'default_country' => env('BOOKING_PHONE_COUNTRY', 'FR'),

        'countries' => ['FR', 'BE', 'CH', 'LU', 'MC', 'DE', 'IT', 'ES', 'PT', 'GB', 'NL', 'AT', 'IE', 'PL', 'RO', 'MA', 'DZ', 'TN', 'US', 'CA'],
    ],

    /*
    | Whether the radius of the home visits is checked, as the crow flies.
    |
    | True: the starting point is located when the home visits screen is saved,
    | and each address is located against it · out of the radius, a booking
    | online is refused and the counter is warned. The address goes to the
    | public geocoding service of the IGN, which the privacy page says, and the
    | server needs an outgoing HTTPS connection to data.geopf.fr.
    |
    | False: the radius is only said, as before, and no address leaves.
    */
    'home_visits' => [
        'check_radius' => env('BOOKING_CHECK_TRAVEL_RADIUS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Operations
    |--------------------------------------------------------------------------
    |
    | What belongs to the deployment rather than to the establishment: where
    | errors go, whether the scheduled tasks are hooked, and who hosts the site.
    |
    */

    /*
    | Where the package writes its errors.
    |
    | Null by default: the package writes where the application already writes,
    | so a host that centralises to an external service is not fragmented
    | without having asked for it.
    |
    | The package also registers a channel named "booking", to
    | storage/logs/booking.log, which it is enough to name here to use. It never
    | overwrites a channel of the same name already defined by the host.
    */
    'logging' => [
        'channel' => env('BOOKING_LOG_CHANNEL'),

        // The level of the shipped channel, when that is the one named above.
        // "notice" and not "error": it is the level of the functional audit,
        // and raising it would make the traceability disappear.
        'level' => env('BOOKING_LOG_LEVEL', 'notice'),

        // How many days the shipped channel keeps its files.
        'days' => (int) env('BOOKING_LOG_DAYS', 90),
    ],

    /*
    | The package hooks its own tasks onto Laravel's scheduler, so a host has
    | one cron line to write and nothing else. `schedule:list` then shows what
    | runs and when.
    |
    |     * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
    |
    | False unhooks them, for a host that would rather call them on its own
    | terms · `booking:remind` and `booking:send-messages` every quarter of an
    | hour, `booking:forget-clients --force` every night. The commands stay
    | registered either way.
    */
    'scheduler' => [
        'enabled' => true,
    ],

    /*
    | The legal notice, the part that belongs to the deployment. Everything else
    | on that page is a setting; the web host is not, being a property of the
    | server, and moving from one host to another is settled in the repository.
    |
    | The mention is mandatory as soon as a site is open to the public, and
    | `booking:check` claims it when it is missing. The name alone makes the
    | block appear; address and phone complete what the law asks.
    */
    'legal' => [
        // The site is hosted by Hostinger, the same for every environment.
        // The phone is the one Hostinger declares to the RIPE registry: its
        // own legal pages publish none.
        'host' => [
            'name' => 'Hostinger International Ltd',
            'address' => '61 Lordou Vironos Street, 6023 Larnaca, Chypre',
            'phone' => '+370 645 03378',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Business settings
    |--------------------------------------------------------------------------
    |
    | Seed values, and nothing more. No business code reads this section: it
    | reads the settings accessor, which falls back here only while a setting
    | has never been given a value. Changing a value here after install has no
    | effect on a running instance, which is exactly the intent.
    |
    | It doubles as the list of settable keys: the accessor refuses any key it
    | does not find here, which is what stops a typo creating a phantom setting.
    |
    */

    'settings' => [

        'business' => [
            'name' => null,

            /*
            | The registered office, and not a place where clients are received.
            | The address of an appointment always belongs to its location, so
            | these three keys serve the legal notice; a location form offers to
            | copy them over, a copy and never a link.
            |
            | For a sole trader this is often their home or a mail forwarding
            | address, which is why the public page does not show it.
            */
            'address' => null,
            'postal_code' => null,
            'city' => null,

            'phone' => null,
            'email' => null,

            // What the establishment is, to a search engine. `LocalBusiness`
            // is the general answer and is never wrong; the details screen
            // offers the others, taken from `Enums\Seo\BusinessType`. A beauty
            // salon, a dental practice and a garage all take appointments, and
            // the package cannot guess which one it serves.
            //
            // Chouchoute toi is a beauty salon, and says so from the start: a
            // rebuilt installation seeds this rather than the generic answer.
            'seo_type' => 'BeautySalon',

            // What the establishment says about itself, at the top of its page.
            // Plain text: line breaks become paragraphs and nothing else is
            // interpreted. No extra dependency, no injection surface, and a
            // page that cannot be broken.
            'description' => null,

            /*
            | What clients must know before coming, which is not what the
            | description says: an obligation, a house rule, a warning about
            | prices. It is contractual, hence its places, the funnel's modal,
            | the confirmation and the reminder. A thousand characters at most,
            | because it appears at the moment someone wants to finish.
            |
            | The switch commands all of it, page, funnel and e-mails, so a
            | seasonal notice can stay written while it stops being shown.
            */
            'visit_notice' => null,
            'visit_notice_shown' => false,

            // The face of the establishment on its public page. Null is a
            // normal case: the page then carries its own neutral drawing rather
            // than a demonstration logo. The path is relative to the
            // `media.disk` disk and never a URL, so the disk can change without
            // the stored value moving.
            'logo_path' => null,

            // The banner image. A setting like the logo because there is only
            // one; the gallery has a table of its own, since it carries an
            // order.
            'cover_path' => null,

            /*
            | The legal notice. All null, and null is a normal case: a missing
            | line does not appear on the page, rather than a "SIRET" label
            | above nothing, which would say something false.
            |
            | `legal_name` and `legal_publisher` fall back on the name when
            | empty. That fallback lives in `LegalNoticeData` and not here: a
            | default frozen at install would not follow a change of name.
            |
            | The registered office is `business.address` above, and the web
            | host is under `legal.host`. Neither belongs here.
            */
            'legal_name' => null,
            'legal_form' => null,
            'legal_siret' => null,
            'legal_registry' => null,
            'legal_capital' => null,
            'legal_vat' => null,
            'legal_publisher' => null,
            'legal_insurer' => null,
            'legal_insurance_area' => null,
            'legal_mediator' => null,
            'legal_mediator_url' => null,
        ],

        /*
        | Who the establishment warns, and about what · the client, by e-mail
        | and by text message, then the team.
        |
        | `recipients` is a list of addresses and not of accounts · it is
        | written on the Notifications screen, whoever has an account.
        */
        'notifications' => [
            // Whether text messages are sent at all, the switch of the SMS card
            // of the Notifications screen. Off, nothing offers a text, nothing
            // sends one, and the reminders by text wait: an appointment keeps
            // its own, which leaves once texts are on again. On, texts still
            // need an SMS account set up on the same card.
            'texts' => true,

            // What the client hears, and by which channel. No text message
            // leaves while texts are off or no SMS account is set up on the
            // Notifications screen, nor to a number that does not receive texts.
            'client' => [
                // What they do themselves online: the e-mail always leaves, it
                // carries the link to move or cancel; a text message joins it
                // where these say so.
                'online' => [
                    'booked' => ['sms' => false],
                    'moved' => ['sms' => false],
                    'cancelled' => ['sms' => false],
                ],

                // What the establishment does from the administration: the
                // boxes a gesture opens on, and what a gesture without boxes
                // sends. A visit given to another client is a cancellation for
                // the one it leaves and a booking for the one it goes to.
                'admin' => [
                    // Unticked by e-mail here: the establishment confirms by
                    // phone, and ticks the box when the client wants the message.
                    'booked' => ['email' => false, 'sms' => false],
                    // Moved, or a change of what the client knows of it.
                    'changed' => ['email' => true, 'sms' => false],
                    // Cancelled, or deleted.
                    'cancelled' => ['email' => true, 'sms' => false],
                ],
            ],

            // Told of what clients do online, never of what is done on the
            // agenda.
            'recipients' => [],

            // The practitioners of the visit, at the address on their record:
            // of what a client does online, and of what another member does on
            // the agenda, never of their own gesture, recognised by the
            // address of the account signed in. Without an address, or
            // archived, they are not warned.
            'notify_practitioner' => true,

            // What the team hears of, online and on the agenda alike.
            'on_booked' => true,
            'on_moved' => true,
            'on_cancelled' => true,
        ],

        'reminders' => [
            // How an appointment is reminded, read when it is registered: by
            // e-mail, by text message, both or neither · the choice its form
            // opens on, and the value of one booked online. Each appointment
            // then keeps its own, whatever these become afterwards. A text the
            // client's number cannot receive goes by e-mail instead, for an
            // appointment booked online; none goes while no SMS account is set
            // up on the Notifications screen.
            'email' => true,
            'sms' => false,

            // Should stay below the minimum booking notice, otherwise a share
            // of appointments can never be reminded: the reminder time has
            // already passed when they are booked. Nothing forbids it, nothing
            // warns of it.
            'lead_hours' => 24,
        ],

        // Slots land on the step, counted from the opening of their window.
        'slot' => [
            'granularity_minutes' => 15,
        ],

        // The buffer of the last appointment of a window may spill past its
        // closing: there is no one after it to make room for.
        'buffer' => [
            'default_minutes' => 15,
        ],

        'booking_window' => [
            'minimum_notice_hours' => 24,
            'horizon_days' => 90,
        ],

        'client_rules' => [
            'cancellation_notice_hours' => 24,

            // Never longer than the cancellation notice: a client who cannot
            // move an appointment cancels it instead, and the slot is lost.
            'reschedule_notice_hours' => 24,
            'max_reschedules' => 1,
        ],

        'lifecycle' => [

            // Two facts the package writes, and no business setting: declared
            // so the repository accepts them, and left out of
            // `BookingSettingsSeeder::MANDATORY` because seeding them would
            // claim something happened.
            //
            // When a scheduled task of the package last finished · it exists
            // because `booking:check` has to answer "is the cron running".
            'scheduler_seen_at' => null,

            // The refusals of the public pages that carried the mark of a
            // proxy the host does not declare, over the last seven days ·
            // read by `booking:check` and by the planning.
            'proxy_refusals' => null,
        ],
    ],
];
