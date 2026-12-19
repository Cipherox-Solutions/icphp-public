<?php

declare(strict_types=1);

namespace Icphp\Installer\Console;

use Symfony\Component\Console\Application;

final class InstallerApplication extends Application
{
    public const string VERSION = '0.1.0';

    public static function create(): self
    {
        $application = new self('Ironclad PHP installer', self::VERSION);
        $application->addCommand(new NewCommand());
        $application->addCommand(new AddCommand());

        return $application;
    }
}
