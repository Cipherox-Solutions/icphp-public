<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

/** Composer constraints written into generated projects. One place to bump. */
final class Versions
{
    public const string PHP = '^8.4';
    /** The PHP minor of the generated Docker image. */
    public const string RUNTIME_PHP = '8.4';
    public const string ICPHP = '^0.2';
    public const string SYMFONY = '^7.4 || ^8.0';
    public const string PEST = '^4.0';
    public const string PHPUNIT = '^12.0';
    public const string PHPSTAN = '^2.1';
    public const string RECTOR = '^2.0';
    public const string PINT = '^1.20';
    public const string PHPCS = '^3.11';
    public const string SLEVOMAT = '^8.15';
    public const string VALINOR = '^2.0';
    public const string AMP = '^3.1';
    public const string DOCTRINE_ORM = '^3.5';
    public const string DOCTRINE_DBAL = '^4.2';
    public const string DOCTRINE_MIGRATIONS = '^3.9';
    public const string CYCLE_ORM = '^2.9';
    public const string CYCLE_DATABASE = '^2.11';
    public const string CYCLE_MIGRATIONS = '^4.2';
    public const string CYCLE_ANNOTATED = '^4.2';
    public const string CYCLE_SCHEMA_BUILDER = '^2.10';
    public const string MONGODB_ODM = '^2.11';
    public const string PHP_PARSER = '^5.4';
    public const string EXTENSION_INSTALLER = '^1.4';
    public const string PHPSTAN_STRICT_RULES = '^2.0';
    public const string ERGEBNIS_RULES = '^2.19';
    public const string SHIPMONK_RULES = '^4.0';
    public const string PHPSTAN_DOCTRINE = '^2.0';

    /** Composer resolves for the image's PHP, not the PHP running composer (newer ones break dev tools' constraints). */
    public static function platformPhp(): string
    {
        return self::RUNTIME_PHP . '.99';
    }

    private function __construct() {}
}
