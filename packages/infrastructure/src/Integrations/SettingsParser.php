<?php

declare(strict_types=1);

namespace Icphp\Infrastructure\Integrations;

use CuyZ\Valinor\Mapper\MappingError;
use CuyZ\Valinor\Mapper\TreeMapper;
use CuyZ\Valinor\MapperBuilder;
use Icphp\Core\StringList;

/**
 * Maps the env variables under a prefix onto a settings class with Valinor. Problems name the env key
 * and the error code only, so secrets never reach logs or the console.
 */
final readonly class SettingsParser
{
    private TreeMapper $mapper;

    public function __construct()
    {
        $this->mapper = new MapperBuilder()->allowScalarValueCasting()->allowSuperfluousKeys()->mapper();
    }

    public function parse(Env $env, string $prefix, string $settingsClass): ParsedSettings
    {
        if (!class_exists($settingsClass)) {
            throw new \InvalidArgumentException(sprintf('Settings class "%s" does not exist.', $settingsClass));
        }
        $section = $env->section($prefix);
        if ($section->count() === 0) {
            return new ParsedSettings(new IntegrationStatus(IntegrationState::Missing, new StringList()), null);
        }
        try {
            $settings = $this->mapper->map($settingsClass, $section->toArray());
        } catch (MappingError $error) {
            $problems = new StringList();
            foreach ($error->messages() as $message) {
                $problems = $problems->with(sprintf('%s%s: %s', $prefix, Env::upperSnake($message->path()), $message->code()));
            }

            return new ParsedSettings(new IntegrationStatus(IntegrationState::Invalid, $problems), null);
        }
        if (!is_object($settings)) {
            throw new \LogicException(sprintf('Mapping "%s" gave no object.', $settingsClass));
        }

        return new ParsedSettings(IntegrationStatus::configured(), $settings);
    }
}
