<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\ServiceProvider;
use Tests\TestCase;

/**
 * The configuration the site publishes for a package of the suite holds the
 * settings that package reads, no more and no fewer.
 *
 * A published copy is never rewritten · the package completes in memory what
 * the copy lacks, and ignores what it no longer reads, without a word. Nothing
 * breaks, and the copy stops saying what the package does. When a tag adds or
 * drops a setting, the copy is published again and the site's choices are put
 * back (README, « Les trois paquets »).
 *
 * The keys are read on the package's shape · a list, or a dictionary the
 * package leaves empty, belongs whole to the site, whatever it holds.
 */
final class ThePublishedConfigurationsFollowTheirPackagesTest extends TestCase
{
    public function test_each_copy_holds_every_setting_its_package_reads(): void
    {
        foreach ($this->publishedConfigurations() as $copy => [$tag, $package, $published]) {
            $missing = $this->differences($package, $published)['missing'];

            $this->assertSame([], $missing, $this->remedy($copy, $tag, 'lacks settings its package reads', $missing));
        }
    }

    public function test_no_copy_holds_a_setting_its_package_no_longer_reads(): void
    {
        foreach ($this->publishedConfigurations() as $copy => [$tag, $package, $published]) {
            $unread = $this->differences($package, $published)['unread'];

            $this->assertSame([], $unread, $this->remedy($copy, $tag, 'holds settings its package no longer reads', $unread));
        }
    }

    /**
     * The keys of the package the copy lacks, and the keys of the copy the
     * package does not declare.
     *
     * @param  array<array-key, mixed>  $package
     * @param  array<array-key, mixed>  $published
     * @return array{missing: list<string>, unread: list<string>}
     */
    private function differences(array $package, array $published, string $prefix = ''): array
    {
        $found = ['missing' => [], 'unread' => []];

        foreach ($package as $key => $default) {
            if (! array_key_exists($key, $published)) {
                $found['missing'][] = $prefix.$key;

                continue;
            }

            if ($this->isDictionary($default)) {
                $inner = $this->differences($default, is_array($published[$key]) ? $published[$key] : [], $prefix.$key.'.');

                $found['missing'] = [...$found['missing'], ...$inner['missing']];
                $found['unread'] = [...$found['unread'], ...$inner['unread']];
            }
        }

        foreach (array_keys(array_diff_key($published, $package)) as $key) {
            $found['unread'][] = $prefix.$key;
        }

        return $found;
    }

    /** @phpstan-assert-if-true array<array-key, mixed> $value */
    private function isDictionary(mixed $value): bool
    {
        return is_array($value) && $value !== [] && ! array_is_list($value);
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
