<?php

namespace LowTitleTests;

class FoundationBuildTest extends TestCase
{
    /**
     * Check actual archive bytes, raw modes and original packaging invariants.
     *
     * @return void
     */
    public function testDistributedArchiveMatchesScopedSources(): void
    {
        $root = dirname(__DIR__, 3);
        require_once $root . '/build/foundation/manifest.php';
        $provenance = json_decode(file_get_contents($root . '/build/foundation/provenance.json'), true);
        $path = $root . '/low_title/low_title.phar';
        $archive = new \Phar($path);
        $members = array_merge($provenance['members'], $provenance['new_members']);
        self::assertCount(count($members), $archive);
        self::assertSame($provenance['alias'], $archive->getAlias());
        self::assertSame($provenance['signature'], $archive->getSignature()['hash_type']);
        self::assertSame($provenance['metadata'], $archive->getMetadata());
        self::assertSame(file_get_contents($root . '/build/foundation/stub.php'), $archive->getStub());
        $rawModes = \lowTitlePharMemberModes($path);
        foreach ($members as $name => $original) {
            self::assertSame($original['permissions'], $rawModes[$name], $name);
            self::assertSame(file_get_contents($root . '/build/foundation/source/' . $name), $archive[$name]->getContent(), $name);
            self::assertSame($original['compressed'], $archive[$name]->isCompressed(), $name);
            self::assertSame($original['metadata'], $archive[$name]->getMetadata(), $name);
        }
        $stub = $archive->getStub();
        preg_match('/const LEN = ([0-9]+);/', $stub, $length);
        self::assertSame(strlen($stub), (int) $length[1]);
        self::assertStringContainsString('const L = false;', $archive['FluxCapacitor/FluxCapacitor.php']->getContent());
        $version = $archive['FluxCapacitor/Conduit/Version.php']->getContent();
        preg_match('/\$js = <<<' . "'JS'" . '\n(.*?)\nJS;/s', $version, $script);
        self::assertSame($provenance['original_license_js_sha256'], hash('sha256', $script[1]));
    }
}
