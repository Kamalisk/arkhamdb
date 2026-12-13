<?php

namespace App\Doctrine;

use Doctrine\Persistence\ObjectManager;
use Gedmo\Translatable\Mapping\Event\TranslatableAdapter;
use Gedmo\Translatable\TranslatableListener;

/**
 * Gedmo stores the entity class name in ext_translations.object_class. All
 * existing rows say "AppBundle\Entity\Card" etc., from the Symfony 3.4 app.
 * This listener reads and writes those old names for the new App\Entity
 * classes, so the translation table needs no UPDATE and the old and new app
 * can share one database.
 *
 * To drop this class later: run
 *   UPDATE ext_translations SET object_class = REPLACE(object_class, 'AppBundle\\Entity\\', 'App\\Entity\\');
 * and remove the stof_doctrine_extensions.class.translatable setting.
 */
class LegacyTranslatableListener extends TranslatableListener
{
    private const NEW_PREFIX = 'App\\Entity\\';
    private const OLD_PREFIX = 'AppBundle\\Entity\\';

    public function getConfiguration(ObjectManager $objectManager, $class)
    {
        $config = parent::getConfiguration($objectManager, $class);
        if (isset($config['useObjectClass']) && str_starts_with($config['useObjectClass'], self::NEW_PREFIX)) {
            $config['useObjectClass'] = self::OLD_PREFIX.substr($config['useObjectClass'], strlen(self::NEW_PREFIX));
        }

        return $config;
    }

    public function getTranslationClass(TranslatableAdapter $ea, $class)
    {
        // callers pass useObjectClass (the old name) here; the translation
        // class is configured on the new class name
        if (str_starts_with($class, self::OLD_PREFIX)) {
            $class = self::NEW_PREFIX.substr($class, strlen(self::OLD_PREFIX));
        }

        return parent::getTranslationClass($ea, $class);
    }
}
