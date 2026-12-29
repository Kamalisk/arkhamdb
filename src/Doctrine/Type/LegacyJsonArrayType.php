<?php

namespace App\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * The DBAL 2 "json_array" type, removed in DBAL 3: JSON in a LONGTEXT (not a
 * MySQL JSON column), and NULL/empty read back as []. Used by pack.reprint_packs.
 */
class LegacyJsonArrayType extends Type
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getClobTypeDeclarationSQL($column);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): mixed
    {
        return $value === null ? null : json_encode($value, JSON_PRESERVE_ZERO_FRACTION);
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): mixed
    {
        if ($value === null || $value === '') {
            return [];
        }
        $value = is_resource($value) ? stream_get_contents($value) : $value;

        return json_decode($value, true);
    }
}
