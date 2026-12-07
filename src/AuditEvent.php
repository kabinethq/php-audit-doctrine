<?php

namespace Kabinet\Audit\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\Mapping as ORM;
use Kabinet\Audit\Event;
use Kabinet\Change;

/** A row of `kabinet/audit` (`DoctrineStore`): mapped only when the app has the plugin. */
#[ORM\Entity, ORM\Table(name: 'kabinet_audit_events'), ORM\Index(columns: ['resource', 'record_key', 'id'])]
class AuditEvent
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'bigint')]
    public ?int $id = null;

    private function __construct(
        #[ORM\Column] public string $resource,
        /** Keys as the protocol has them: opaque strings, whatever the record's key column is. */
        #[ORM\Column] public string $recordKey,
        #[ORM\Column] public string $type,
        #[ORM\Column(nullable: true)] public ?string $action,
        /** Who it was when they made the change: a rename or a deletion later doesn't rewrite history. */
        #[ORM\Column(nullable: true)] public ?string $userId,
        #[ORM\Column(nullable: true)] public ?string $userName,
        /** In UTC: the column keeps no zone. */
        #[ORM\Column(type: 'datetime_immutable')] public DateTimeImmutable $at,
        #[ORM\Column(type: 'json')] public array $changes,
    ) {}

    public static function of(Event $event): self
    {
        $at = $event->at->setTimezone(new DateTimeZone('UTC'));

        return new self($event->resource, $event->key, $event->type->value, $event->action, $event->userId, $event->userName, $at, $event->changes);
    }

    public function event(): Event
    {
        return new Event(
            resource: $this->resource,
            key: $this->recordKey,
            type: Change::from($this->type),
            action: $this->action,
            userId: $this->userId,
            userName: $this->userName,
            // Doctrine reads the column in PHP's default zone; it was written in UTC.
            at: new DateTimeImmutable($this->at->format('Y-m-d H:i:s'), new DateTimeZone('UTC')),
            changes: $this->changes,
            id: (string) $this->id,
        );
    }
}
