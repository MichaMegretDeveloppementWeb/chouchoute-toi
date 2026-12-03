<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\ServiceProvider;
use Tests\TestCase;

/**
 * The configuration the site publishes for a package of the suite holds the
 * settings that package reads, no more and no fewer, in the shape it reads them.
 *
 * A published copy is never rewritten · the package completes in memory what
 * the copy lacks, and ignores what it no longer reads, without a word. Nothing
 * breaks, and the copy stops saying what the package does. When a tag adds,
 * drops or reshapes a setting, the copy is published again and the site's
 * choices are put back (README, « Les trois paquets »).
 *
 * The shapes are read as the kit completes them · a dictionary is compared key
 * by key · a list, or an empty default, belongs whole to the site · a value
 * takes a value or null · a null default names no shape. A setting the package
 * reads under two shapes, the copy writing the other one, is named in
 * OTHER_SHAPES with its reason.
 */
final class ThePublishedConfigurationsFollowTheirPackagesTest extends TestCase
{
    /**
     * The settings a copy writes in another shape than its package's default,
     * which the package reads too, keyed by the tag that publishes the copy.
     *
     * @var array<string, array<string, string>>
     */
    private const array OTHER_SHAPES = [
        'analytics-config' => [
            'periods' => 'analytics reads a list of days, or a table of their labels',
        ],
    ];

    public function test_each_copy_holds_every_setting_its_package_reads(): void
    {
        foreach ($this->publishedConfigurations() as $copy => [$tag, $package, $published]) {
            $missing = $this->differences($package, $published, $tag)['missing'];

            $this->assertSame([], $missing, $this->remedy($copy, $tag, 'lacks settings its package reads', $missing));
        }
    }

    public function test_no_copy_holds_a_setting_its_package_no_longer_reads(): void
    {
        foreach ($this->publishedConfigurations() as $copy => [$tag, $package, $published]) {
            $unread = $this->differences($package, $published, $tag)['unread'];

            $this->assertSame([], $unread, $this->remedy($copy, $tag, 'holds settings its package no longer reads', $unread));
        }
    }

    public function test_no_copy_holds_a_setting_in_another_shape_than_its_package(): void
    {
        $compared = [];

        foreach ($this->publishedConfigurations() as $copy => [$tag, $package, $published]) {
            $compared[] = $tag;
            $reshaped = $this->differences($package, $published, $tag)['reshaped'];

            $this->assertSame([], $reshaped, $this->remedy($copy, $tag, 'holds settings in another shape than its package', $reshaped)
                ."\nA shape the package reads too, chosen by the site, goes in OTHER_SHAPES with its reason.");

            foreach (self::OTHER_SHAPES[$tag] ?? [] as $path => $reason) {
                $this->assertFalse(
                    $this->fits(Arr::get($package, $path), Arr::get($published, $path)),
                    "{$copy}: {$path} is listed in OTHER_SHAPES ({$reason}), and its shape no longer differs · take it off the list.",
                );
            }
        }

        $this->assertSame([], array_values(array_diff(array_keys(self::OTHER_SHAPES), $compared)), 'OTHER_SHAPES names a copy the site no longer publishes.');
    }

    /**
     * The keys of the package the copy lacks, the keys of the copy the package
     * does not declare, and the settings whose shape differs from the package's.
     *
     * @param  array<array-key, mixed>  $package
     * @param  array<array-key, mixed>  $published
     * @return array{missing: list<string>, unread: list<string>, reshaped: list<string>}
     */
    private function differences(array $package, array $published, string $tag, string $prefix = ''): array
    {
        $found = ['missing' => [], 'unread' => [], 'reshaped' => []];
        $otherShapes = self::OTHER_SHAPES[$tag] ?? [];

        foreach ($package as $key => $default) {
            $path = $prefix.$key;

            if (! array_key_exists($key, $published)) {
                $found['missing'][] = $path;

                continue;
            }

            $value = $published[$key];

            if (! array_key_exists($path, $otherShapes) && ! $this->fits($default, $value)) {
                $found['reshaped'][] = "{$path} ({$this->shapeOf($default)} in the package, {$this->shapeOf($value)} in the copy)";

                continue;
            }

            if ($this->isDictionary($default) && is_array($value)) {
                $inner = $this->differences($default, $value, $tag, $path.'.');

                $found['missing'] = [...$found['missing'], ...$inner['missing']];
                $found['unread'] = [...$found['unread'], ...$inner['unread']];
                $found['reshaped'] = [...$found['reshaped'], ...$inner['reshaped']];
            }
        }

        foreach (array_keys(array_diff_key($published, $package)) as $key) {
            $found['unread'][] = $prefix.$key;
        }

        return $found;
    }

    /**
     * Whether the copy's value has a shape the package's default accepts, as
     * the kit completes it.
     */
    private function fits(mixed $default, mixed $value): bool
    {
        $copy = $this->shapeOf($value);

        return match ($this->shapeOf($default)) {
            'null' => true,
            'a value' => $copy === 'a value' || $copy === 'null',
            'empty' => is_array($value),
            'a list' => $copy === 'a list' || $copy === 'empty',
            default => $copy === 'a dictionary' || $copy === 'empty',
        };
    }

    /** What a setting is, in the words the messages use. */
    private function shapeOf(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            ! is_array($value) => 'a value',
            $value === [] => 'empty',
            array_is_list($value) => 'a list',
            default => 'a dictionary',
        };
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $value */
    private function isDictionary(mixed $value): bool
    {
        return $this->shapeOf($value) === 'a dictionary';
    }

    /**
     * Each configuration file a package of the suite lets the site publish and
     * the site did publish, keyed by the path of its copy, with its tag.
     *
     * Read in the framework's registry rather than guessed: the package decides
     * where its copy lands. A file the site never published runs on the
     * package's defaults, and has nothing to prove here.
     *
     * @return array<string, array{string, array<array-key, mixed>, array<array-key, mixed>}>
     */
    private function publishedConfigurations(): array
    {
        $suite = realpath(base_path('vendor/falcon'));

        if ($suite === false) {
            self::fail('vendor/falcon is not installed.');
        }

        $found = [];

        foreach (ServiceProvider::publishableGroups() as $tag) {
            foreach (ServiceProvider::pathsToPublish(null, $tag) as $source => $target) {
                $source = realpath($source);

                if ($source === false
                    || ! str_starts_with($source, $suite.DIRECTORY_SEPARATOR)
                    || ! str_starts_with($target, config_path().DIRECTORY_SEPARATOR)
                    || ! is_file($target)) {
                    continue;
                }

                $copy = str_replace(base_path().DIRECTORY_SEPARATOR, '', $target);
                $found[$copy] = [$tag, $this->settingsIn($source), $this->settingsIn($target)];
            }
        }

        $this->assertNotSame([], $found, 'No published configuration of the suite was compared · the test proves nothing in this state.');

        return $found;
    }

    /** @return array<array-key, mixed> */
    private function settingsIn(string $file): array
    {
        $settings = require $file;

        return is_array($settings) ? $settings : self::fail("{$file} does not return an array.");
    }

    /** @param list<string> $keys */
    private function remedy(string $copy, string $tag, string $problem, array $keys): string
    {
        return "{$copy} {$problem}: ".implode(', ', $keys).".\n"
            ."Publish it again with `php artisan vendor:publish --tag={$tag} --force`, then put back "
            .'the choices of the site, which `git diff` shows (README, « Les trois paquets »).';
    }
}
