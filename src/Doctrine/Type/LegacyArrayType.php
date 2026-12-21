<?php

namespace App\Doctrine\Type;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * The DBAL 2/3 "array" type (PHP serialize() in a LONGTEXT), removed in DBAL 4.
 * Used by user.roles and the oauth2_client columns. Same storage as before.
 */
class LegacyArrayType extends Type
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getClobTypeDeclarationSQL($column);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): mixed
    {
        return serialize($value);
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): mixed
    {
        if ($value === null) {
            return null;
        }
        $value = is_resource($value) ? stream_get_contents($value) : $value;
        $result = @unserialize($value, ['allowed_classes' => false]);
        if ($result === false && $value !== 'b:0;') {
            throw new \UnexpectedValueException('Could not unserialize an "array" column value.');
        }

        return $result;
    }
}
