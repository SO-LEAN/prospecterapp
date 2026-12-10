<?php

declare(strict_types=1);

namespace App\Command;

use App\Bucket;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Recreates the files' and the private files' buckets empty (`make db`).
 */
#[AsCommand(name: 'app:bucket:recreate', description: 'Drop and create the S3 buckets of the files and the private files (destroys them)')]
final readonly class RecreateBucketCommand
{
    public function __construct(private Bucket $bucket, #[Target] private Bucket $privateBucket)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        foreach ([$this->bucket, $this->privateBucket] as $bucket) {
            $bucket->recreate();
            $io->success(sprintf('Bucket %s recreated.', $bucket->name));
        }

        return Command::SUCCESS;
    }
}
