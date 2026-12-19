<?php

declare(strict_types=1);

namespace Icphp\Installer\Generate;

use Icphp\Installer\Project\ManagedHashes;
use Icphp\Installer\Project\ProjectState;

/** Puts generated files on disk without overwriting anything the user owns. */
final readonly class ProjectWriter
{
    public function __construct(private ComposerMerger $merger = new ComposerMerger()) {}

    /**
     * Writes `$files` under `$directory` and `.icphp.json` last. Returns what happened to each file and
     * the state to remember (hashes of the managed files as they are now).
     *
     * @return array{results: list<WriteResult>, state: ProjectState}
     */
    public function write(string $directory, FileList $files, ProjectState $state): array
    {
        $hashes = $state->hashes;
        $results = [];

        foreach ($files->all() as $file) {
            $target = $directory . '/' . $file->path;
            $existing = is_file($target) ? $this->read($target) : null;

            [$status, $content] = match ($file->kind) {
                FileKind::Seed => $existing === null ? [WriteStatus::Created, $file->content] : [WriteStatus::Kept, null],
                FileKind::Merged => $this->mergedFile($file, $existing),
                FileKind::Managed => $this->managedFile($file, $existing, $hashes->get($file->path)),
            };

            if ($content !== null) {
                $destination = $status === WriteStatus::Conflict ? $target . '.icphp-new' : $target;
                $this->put($destination, $content, $file->executable);
            }
            if ($file->kind === FileKind::Managed && $status !== WriteStatus::Conflict) {
                $hashes = $hashes->with($file->path, $file->content);
            }
            $results[] = new WriteResult($file->path, $status);
        }

        $final = $state->withHashes($hashes);
        $this->put($directory . '/' . ProjectState::FILE, $final->toJson(), false);

        return ['results' => $results, 'state' => $final];
    }

    /** @return array{WriteStatus, ?string} */
    private function mergedFile(GeneratedFile $file, ?string $existing): array
    {
        if ($existing === null) {
            return [WriteStatus::Created, $file->content];
        }
        $merged = $this->merger->merge($existing, $file->content);

        return $merged === $existing ? [WriteStatus::Unchanged, null] : [WriteStatus::Updated, $merged];
    }

    /** @return array{WriteStatus, ?string} */
    private function managedFile(GeneratedFile $file, ?string $existing, ?string $recordedHash): array
    {
        if ($existing === null) {
            return [WriteStatus::Created, $file->content];
        }
        if ($existing === $file->content) {
            return [WriteStatus::Unchanged, null];
        }
        // Untouched since the installer wrote it: safe to replace. Otherwise keep the user's edits.
        if ($recordedHash !== null && ManagedHashes::hash($existing) === $recordedHash) {
            return [WriteStatus::Updated, $file->content];
        }

        return [WriteStatus::Conflict, $file->content];
    }

    private function read(string $path): string
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException(sprintf('Cannot read %s.', $path));
        }

        return $content;
    }

    private function put(string $path, string $content, bool $executable): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0o755, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Cannot create directory %s.', $directory));
        }
        if (file_put_contents($path, $content) === false) {
            throw new \RuntimeException(sprintf('Cannot write %s.', $path));
        }
        if ($executable) {
            chmod($path, 0o755);
        }
    }
}
