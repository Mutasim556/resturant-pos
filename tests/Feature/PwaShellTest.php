<?php

it('serves valid PWA manifest, service worker, and offline fallback', function (): void {
    $manifestPath = public_path('manifest.webmanifest');
    $swPath = public_path('sw.js');
    $offlinePath = public_path('offline.html');

    expect(file_exists($manifestPath))->toBeTrue();
    expect(file_exists($swPath))->toBeTrue();
    expect(file_exists($offlinePath))->toBeTrue();

    $manifest = json_decode(file_get_contents($manifestPath), true);
    expect($manifest['name'])->toBe('Restaurant POS & Administration');
    expect($manifest['display'])->toBe('standalone');

    $sw = file_get_contents($swPath);
    expect($sw)->toContain('/build/assets/');
    expect($sw)->toContain("request.method !== 'GET'");
    expect($sw)->toContain('/offline.html');
});
