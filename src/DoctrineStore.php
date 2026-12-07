<?php

namespace Kabinet\Audit\Doctrine;

use Doctrine\ORM\QueryBuilder;
use Kabinet\Audit\Event;
use Kabinet\Audit\Store;
use Kabinet\Doctrine\Mapping;

/** `kabinet/audit`'s events as `AuditEvent` entities; the app's migrations create their table. */
final class DoctrineStore implements Store
{
    public function __construct(private readonly Mapping $mapping) {}

    public function append(Event $event, int $keep): void
    {
        $em = $this->mapping->em();
        $em->persist(AuditEvent::of($event));
        $em->flush();

        $oldest = $this->record($event->resource, $event->key)->select('e.id')->orderBy('e.id', 'DESC')
            ->setFirstResult($keep)->setMaxResults(1)->getQuery()->getOneOrNullResult();
        if ($oldest !== null) {
            $this->record($event->resource, $event->key)->delete()->andWhere('e.id <= :oldest')
                ->setParameter('oldest', $oldest['id'])->getQuery()->execute();
        }
    }

    public function events(string $resource, string $key): array
    {
        $rows = $this->record($resource, $key)->select('e')->orderBy('e.id', 'DESC')->getQuery()->getResult();

        return array_map(fn (AuditEvent $row) => $row->event(), $rows);
    }

    private function record(string $resource, string $key): QueryBuilder
    {
        return $this->mapping->em()->createQueryBuilder()->from(AuditEvent::class, 'e')
            ->where('e.resource = :resource', 'e.recordKey = :key')
            ->setParameter('resource', $resource)->setParameter('key', $key);
    }
}
