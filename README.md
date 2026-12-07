# kabinet/audit-doctrine

`kabinet/audit` on Doctrine ORM: the audit log's events as `AuditEvent` entities.

## Requirements

- PHP 8.3+
- `kabinet/doctrine` 0.1 (Doctrine ORM 3.3+)

## Install

```sh
composer require kabinet/audit-doctrine
```

On Symfony, `kabinet/symfony` maps the entity and binds `Kabinet\Audit\Store` to `DoctrineStore` once this
package is installed. Add the `kabinet_audit_events` table to your migrations (`doctrine:migrations:diff`). Then
enable the log as `kabinet/audit` shows.

## License

MIT. See [LICENSE](LICENSE).
