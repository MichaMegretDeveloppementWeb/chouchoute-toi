<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The site takes the three packages of the suite by their tags.
 *
 * A package linked from `packages/` for a moment of work installs on the
 * workstation and nowhere else · committed, the manifest and the lock would
 * send the server looking for a folder it does not have. Linking is a gesture
 * of the workshop, undone before any commit (README, « Travailler sur un
 * paquet »).
 */
final class ThePackagesComeFromTheirTagsTest extends TestCase
{
    private const array SUITE = ['falcon/analytics', 'falcon/booking', 'falcon/ui-kit'];

    public function test_the_manifest_declares_no_package_from_a_folder(): void
    {
        $manifest = $this->read('composer.json');

        $folders = array_values(array_filter(
            $manifest['repositories'] ?? [],
            static fn (array $repository): bool => ($repository['type'] ?? null) === 'path',
        ));

        $this->assertSame([], $folders, 'The manifest still takes a package from a folder.');
        $this->assertSame('stable', $manifest['minimum-stability'] ?? null, 'The manifest accepts development versions.');

        foreach (self::SUITE as $package) {
            $this->assertSame('^1.0', $manifest['require'][$package] ?? null, "{$package} is not required by its tags.");
        }
    }

    public function test_the_lock_holds_each_package_at_a_tag(): void
    {
        $locked = [];

        foreach ($this->read('composer.lock')['packages'] ?? [] as $package) {
            $locked[$package['name']] = $package;
        }

        foreach (self::SUITE as $name) {
            $package = $locked[$name] ?? self::fail("{$name} is not in the lock.");

            $this->assertMatchesRegularExpression('/^v\d+\.\d+\.\d+$/', $package['version'], "{$name} is locked at {$package['version']}, not at a tag.");
            $this->assertNotSame('path', $package['dist']['type'] ?? null, "{$name} is locked from a folder.");
        }
    }

    /** @return array<string, mixed> */
    private function read(string $file): array
    {
        $decoded = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/'.$file), true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : self::fail("{$file} is not an object.");
    }
}
