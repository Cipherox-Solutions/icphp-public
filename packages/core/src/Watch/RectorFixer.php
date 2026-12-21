<?php

declare(strict_types=1);

namespace Icphp\Core\Watch;

use Composer\Autoload\ClassLoader;
use Icphp\Core\Attribute\Mutable;
use Icphp\Core\Attribute\Open;
use Icphp\Core\Attribute\Throws;
use Icphp\Core\Generator\ClassInfo;
use Icphp\Core\Generator\ClassLikeKind;
use Icphp\Core\Generator\Config;
use Icphp\Core\Generator\GeneratorException;
use Icphp\Core\Generator\SourceScanner;
use Icphp\Core\Process\Process;
use Icphp\Core\StringList;
use Icphp\Core\Watch\Rector\FinalizeClassRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\ClassLike\AddVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanConstReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanStrictReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\NumericReturnTypeFromStrictScalarReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnNewRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictConstantReturnRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNativeCallRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictParamRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedCallRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedPropertyRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictScalarReturnsRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\Function_\AddFunctionVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\StmtsAwareInterface\SafeDeclareStrictTypesRector;

/**
 * Runs Rector's safe fixes on saved files: strict_types, native return types it can prove, final classes, and
 * readonly properties and classes. Files with a #[Mutable] class skip the readonly fixes; files with an open,
 * abstract or extended class or a trait skip the return types.
 */
final readonly class RectorFixer implements Fixer
{
    // Hand-picked: each adds a native type proven by the code and never writes a docblock.
    private const array TYPE_RULES = [
        AddVoidReturnTypeWhereNoReturnRector::class,
        AddFunctionVoidReturnTypeWhereNoReturnRector::class,
        AddClosureVoidReturnTypeWhereNoReturnRector::class,
        AddArrowFunctionReturnTypeRector::class,
        ReturnTypeFromReturnNewRector::class,
        ReturnTypeFromStrictTypedPropertyRector::class,
        ReturnTypeFromStrictTypedCallRector::class,
        ReturnTypeFromStrictNativeCallRector::class,
        ReturnTypeFromStrictParamRector::class,
        ReturnTypeFromStrictConstantReturnRector::class,
        BoolReturnTypeFromBooleanStrictReturnsRector::class,
        BoolReturnTypeFromBooleanConstReturnsRector::class,
        NumericReturnTypeFromStrictScalarReturnsRector::class,
        StringReturnTypeFromStrictScalarReturnsRector::class,
    ];

    public function __construct(private Config $config, private SourceScanner $scanner, private string $rectorBinary)
    {
    }

    public static function create(Config $config): self
    {
        $binary = $config->absolutePath('vendor/bin/rector');
        if (!is_file($binary)) {
            throw new \LogicException('watch needs Rector for its safe fixes: composer require --dev rector/rector');
        }

        return new self($config, new SourceScanner($config), $binary);
    }

    #[\Override]
    #[Throws(WatchException::class)]
    public function fix(string ...$files): void
    {
        if ($files === []) {
            return;
        }
        try {
            $scan = $this->scanner->scan();
        } catch (GeneratorException $problem) {
            throw WatchException::because($problem->getMessage(), $problem);
        }
        $extendedClasses = $scan->extendedClasses();
        $mutableFiles = new StringList();
        $overridableFiles = new StringList();
        foreach ($scan->classes as $class) {
            if ($class->hasAttribute(Mutable::class)) {
                $mutableFiles = $mutableFiles->with($class->file);
            }
            if (self::isOverridable($class, $extendedClasses)) {
                $overridableFiles = $overridableFiles->with($class->file);
            }
        }
        foreach ([true, false] as $readonly) {
            foreach ([true, false] as $types) {
                $group = new StringList();
                foreach ($files as $file) {
                    $path = str_replace('\\', '/', $file);
                    if ($mutableFiles->contains($path) !== $readonly && $overridableFiles->contains($path) !== $types) {
                        $group = $group->with($file);
                    }
                }
                $this->runRector($group, $extendedClasses, $readonly, $types);
            }
        }
    }

    /** A subclass may override its methods with other return types, so Rector must not narrow them. */
    private static function isOverridable(ClassInfo $class, StringList $extendedClasses): bool
    {
        return match ($class->kind) {
            ClassLikeKind::TraitKind => true,
            ClassLikeKind::ClassKind => $class->abstract || $class->hasAttribute(Open::class) || $extendedClasses->contains($class->name),
            ClassLikeKind::InterfaceKind, ClassLikeKind::EnumKind => false,
        };
    }

    #[Throws(WatchException::class)]
    private function runRector(StringList $files, StringList $extendedClasses, bool $readonly, bool $types): void
    {
        if ($files->isEmpty()) {
            return;
        }
        $temporary = tempnam(sys_get_temp_dir(), 'icphp-rector-');
        $configFile = $temporary . '.php';
        if ($temporary === false || !rename($temporary, $configFile) || file_put_contents($configFile, $this->rectorConfig($extendedClasses, $readonly, $types)) === false) {
            throw WatchException::because('Cannot write a temporary Rector config.');
        }
        try {
            $result = Process::run($this->config->root, new StringList(
                PHP_BINARY,
                $this->rectorBinary,
                'process',
                '--config=' . $configFile,
                '--no-progress-bar',
                '--no-diffs',
                ...$files->toArray(),
            ));
        } finally {
            unlink($configFile);
        }
        if ($result->exitCode !== 0) {
            throw WatchException::because("Rector failed:\n" . $result->output());
        }
    }

    /** The Composer autoloader that loaded core, so Rector can load FinalizeClassRector from any project. */
    private static function autoloader(): string
    {
        $loader = (new \ReflectionClass(ClassLoader::class))->getFileName();
        if ($loader === false) {
            throw new \LogicException('Cannot locate the Composer autoloader.');
        }

        return dirname($loader, 2) . '/autoload.php';
    }

    private function rectorConfig(StringList $extendedClasses, bool $readonly, bool $types): string
    {
        $rules = [SafeDeclareStrictTypesRector::class];
        if ($types) {
            $rules = [...$rules, ...self::TYPE_RULES];
        }
        if ($readonly) {
            $rules = [...$rules, ReadOnlyPropertyRector::class, ReadOnlyClassRector::class];
        }

        return sprintf(
            "<?php\n\nrequire_once %s;\n\nreturn \\Rector\\Config\\RectorConfig::configure()\n    ->withRules(%s)\n    ->withConfiguredRule(%s, %s);\n",
            var_export(self::autoloader(), true),
            var_export($rules, true),
            var_export(FinalizeClassRector::class, true),
            var_export($extendedClasses->toArray(), true),
        );
    }
}
