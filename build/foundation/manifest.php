<?php

/**
 * Read stored permission bits without Phar's read-only runtime projection.
 *
 * @param string $path Archive filename.
 * @return array<string, int> Member modes indexed by archive path.
 * @throws RuntimeException When the PHAR manifest is malformed.
 */
function lowTitlePharMemberModes($path)
{
    $bytes = file_get_contents($path);
    if (!preg_match('/__HALT_COMPILER\(\);\s*\?>\r?\n/', $bytes, $marker, PREG_OFFSET_CAPTURE)) {
        throw new RuntimeException('PHAR stub boundary missing.');
    }
    $offset = $marker[0][1] + strlen($marker[0][0]);
    $number = static function () use (&$offset, $bytes) {
        if ($offset + 4 > strlen($bytes)) {
            throw new RuntimeException('Truncated PHAR manifest.');
        }
        $value = unpack('Vvalue', substr($bytes, $offset, 4))['value'];
        $offset += 4;
        return $value;
    };
    $length = $number();
    $end = $offset + $length;
    $count = $number();
    $offset += 6;
    $aliasLength = $number();
    $offset += $aliasLength;
    $metadataLength = $number();
    $offset += $metadataLength;
    $modes = array();
    for ($index = 0; $index < $count; $index++) {
        $nameLength = $number();
        $name = substr($bytes, $offset, $nameLength);
        $offset += $nameLength;
        if ($offset + 24 > $end) {
            throw new RuntimeException('Truncated PHAR member.');
        }
        $member = unpack('Vsize/Vtime/Vcompressed/Vcrc/Vflags/Vmetadata', substr($bytes, $offset, 24));
        $offset += 24 + $member['metadata'];
        $modes[$name] = $member['flags'] & 0777;
    }
    if ($offset !== $end) {
        throw new RuntimeException('PHAR manifest length mismatch.');
    }
    return $modes;
}
