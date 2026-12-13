<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Gedmo\Translatable\Entity\Repository\TranslationRepository;

/**
 * Gedmo translations, mapped exactly to the existing `ext_translations` table
 * (about 630k rows on live), so the schema does not change:
 *   - object_class is varchar(255) (Gedmo 3 uses 191)
 *   - foreign_key is an int (Gedmo uses varchar(64)); the old app forced this
 *     with a custom ClassMetadataFactory, which is gone
 *   - the unique key and the lookup index keep their names and column order
 * It doesn't extend Gedmo's AbstractTranslation because Doctrine can't change
 * an inherited column's type; Gedmo only needs these accessors.
 * object_class still holds the old "AppBundle\Entity\..." names; see
 * App\Doctrine\LegacyTranslatableListener.
 */
#[ORM\Entity(repositoryClass: TranslationRepository::class)]
#[ORM\Table(name: 'ext_translations')]
#[ORM\UniqueConstraint(name: 'lookup_unique_idx', columns: ['locale', 'object_class', 'field', 'foreign_key'])]
#[ORM\Index(name: 'translations_lookup_idx', columns: ['locale', 'object_class', 'foreign_key'])]
class Translation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected $id;

    #[ORM\Column(type: 'string', length: 8)]
    protected $locale;

    #[ORM\Column(name: 'object_class', type: 'string', length: 255)]
    protected $objectClass;

    #[ORM\Column(type: 'string', length: 32)]
    protected $field;

    #[ORM\Column(name: 'foreign_key', type: 'integer')]
    protected $foreignKey;

    #[ORM\Column(type: 'text', nullable: true)]
    protected $content;

    public function getId() { return $this->id; }
    public function getLocale() { return $this->locale; }
    public function setLocale($locale) { $this->locale = $locale; return $this; }
    public function getObjectClass() { return $this->objectClass; }
    public function setObjectClass($objectClass) { $this->objectClass = $objectClass; return $this; }
    public function getField() { return $this->field; }
    public function setField($field) { $this->field = $field; return $this; }
    public function getForeignKey() { return $this->foreignKey; }
    public function setForeignKey($foreignKey) { $this->foreignKey = $foreignKey; return $this; }
    public function getContent() { return $this->content; }
    public function setContent($content) { $this->content = $content; return $this; }
}
