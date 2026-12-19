<?php

declare(strict_types=1);

namespace Icphp\Installer\Console;

use Icphp\Installer\Generate\WriteResult;
use Icphp\Installer\Generate\WriteStatus;
use Symfony\Component\Console\Style\SymfonyStyle;

final readonly class Reporter
{
    public function __construct(private SymfonyStyle $io) {}

    /** @param list<WriteResult> $results */
    public function summarize(array $results): void
    {
        $counts = [];
        foreach ($results as $result) {
            $counts[$result->status->value] = ($counts[$result->status->value] ?? 0) + 1;
            // Created files are too many to list; changes to existing files are what the user must read.
            if (in_array($result->status, [WriteStatus::Updated, WriteStatus::Conflict], true)) {
                $this->io->writeln(sprintf(' <comment>%s</comment> %s', $result->status->value, $result->path));
            }
        }
        $parts = [];
        foreach ($counts as $status => $count) {
            $parts[] = sprintf('%d %s', $count, $status);
        }
        $this->io->writeln(implode(', ', $parts));

        foreach ($results as $result) {
            if ($result->status === WriteStatus::Conflict) {
                $this->io->warning(sprintf(
                    '%s was edited by hand. The new version is in %s.icphp-new; merge it, then delete that file.',
                    $result->path,
                    $result->path,
                ));
            }
        }
    }
}
