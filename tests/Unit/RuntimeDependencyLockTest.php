<?php

it('locks a patched version of :dataset', function (string $package, string $minimum, string $section = 'packages') {
    $lock = json_decode(file_get_contents(__DIR__.'/../../composer.lock'), true, flags: JSON_THROW_ON_ERROR);
    $versions = array_column($lock[$section], 'version', 'name');

    expect($versions)->toHaveKey($package);
    expect(version_compare(ltrim($versions[$package], 'v'), $minimum, '>='))
        ->toBeTrue("{$package} {$versions[$package]} is below the patched release {$minimum}.");
})->with([
    'Laravel framework' => ['laravel/framework', '12.77.0'],
    'Guzzle' => ['guzzlehttp/guzzle', '7.17.4'],
    'Guzzle PSR-7' => ['guzzlehttp/psr7', '2.13.4'],
    'CommonMark' => ['league/commonmark', '2.10.9'],
    'Carbon' => ['nesbot/carbon', '3.15.2'],
    'phpseclib' => ['phpseclib/phpseclib', '4.0.4'],
    'PKI framework' => ['spomky-labs/pki-framework', '1.6.4'],
    'JWT library' => ['web-token/jwt-library', '4.3.1'],
    'Symfony HTTP client' => ['symfony/http-client', '7.4.23'],
    'Symfony HTTP foundation' => ['symfony/http-foundation', '7.4.23'],
    'Symfony HTTP kernel' => ['symfony/http-kernel', '7.4.23'],
    'Symfony MIME' => ['symfony/mime', '7.4.22'],
    'Symfony routing' => ['symfony/routing', '7.4.23'],
    'Symfony YAML' => ['symfony/yaml', '7.4.23', 'packages-dev'],
]);
