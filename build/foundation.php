<?php

require_once __DIR__ . '/foundation/manifest.php';

// Retain the shared tools/foundation/phar.php packaging process inside this checkout.
$root = dirname(__DIR__);
$source = __DIR__ . '/foundation';
$target = $root . '/low_title/low_title.phar';
$temporary = sys_get_temp_dir() . '/low-title-build-' . bin2hex(random_bytes(8));
mkdir($temporary, 0700);

try {
    $contents = $temporary . '/contents';
    mkdir($contents, 0700);
    $provenance = json_decode(file_get_contents($source . '/provenance.json'), true, 512, JSON_THROW_ON_ERROR);
    $members = array_merge($provenance['members'], isset($provenance['new_members']) ? $provenance['new_members'] : array());
    $expected = array();
    foreach ($members as $name => $original) {
        if ($original['compressed'] || $original['metadata'] !== null) {
            throw new RuntimeException('Unexpected original member packaging: ' . $name);
        }
        $bytes = file_get_contents($source . '/source/' . $name);
        if (!is_dir(dirname($contents . '/' . $name))) {
            mkdir(dirname($contents . '/' . $name), 0700, true);
        }
        file_put_contents($contents . '/' . $name, $bytes);
        chmod($contents . '/' . $name, $original['permissions']);
        $expected[$name] = hash('sha256', $bytes);
    }

    $archive = new Phar($temporary . '/low_title.phar', FilesystemIterator::CURRENT_AS_FILEINFO | FilesystemIterator::KEY_AS_FILENAME, 'low_title.phar');
    $archive->buildFromDirectory($contents);
    $stub = file_get_contents($source . '/stub.php');
    if (!preg_match('/\bconst LEN = ([0-9]+);/', $stub, $length) || (int) $length[1] !== strlen($stub)) {
        throw new RuntimeException('Extraction stub manifest offset does not match its byte length.');
    }
    $archive->setStub($stub);
    $archive->setSignatureAlgorithm(Phar::SHA1);

    if ($archive->getAlias() !== $provenance['alias'] || $archive->getStub() !== $stub || count($archive) !== count($expected) || $archive->getMetadata() !== $provenance['metadata']) {
        throw new RuntimeException('Foundation archive layout verification failed.');
    }
    foreach ($expected as $name => $digest) {
        $member = $archive[$name];
        if (hash('sha256', $member->getContent()) !== $digest || ($member->getPerms() & 0777) !== $members[$name]['permissions'] || $member->isCompressed() || $member->getMetadata() !== null) {
            throw new RuntimeException('Foundation archive member verification failed: ' . $name);
        }
    }
    unset($archive);
    $rawModes = lowTitlePharMemberModes($temporary . '/low_title.phar');
    foreach ($members as $name => $original) {
        if ($rawModes[$name] !== $original['permissions']) {
            throw new RuntimeException('Stored Foundation member mode changed: ' . $name);
        }
    }
    rename($temporary . '/low_title.phar', $target);
    echo hash_file('sha256', $target) . "  low_title/low_title.phar\n";
} finally {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isDir()) {
            rmdir($file->getPathname());
            continue;
        }
        unlink($file->getPathname());
    }
    rmdir($temporary);
}
