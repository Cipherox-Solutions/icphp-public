<?php

declare(strict_types=1);

namespace Icphp\Jobs;

use Symfony\Component\Messenger\Bridge\Redis\Transport\RedisTransportFactory;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;
use Symfony\Component\Messenger\Transport\TransportInterface;

/** Redis streams through phpredis, one stream per queue: "icphp.jobs.<queue>", consumer group "icphp". */
final readonly class RedisQueues implements QueueTransports
{
    private string $consumer;

    public function __construct(#[\SensitiveParameter] private string $dsn)
    {
        if (preg_match('#^rediss?://#', $dsn) !== 1) {
            throw new \InvalidArgumentException('RedisQueues needs a redis:// or rediss:// DSN.');
        }
        $this->consumer = sprintf('%s-%d', gethostname(), getmypid());
    }

    #[\Override]
    public function forQueue(string $queue): TransportInterface
    {
        return new RedisTransportFactory()->createTransport(
            $this->dsn,
            ['stream' => 'icphp.jobs.' . $queue, 'group' => 'icphp', 'consumer' => $this->consumer],
            new PhpSerializer(),
        );
    }
}
