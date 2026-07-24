# Contributing

Thank you for contributing to Inventory Intelligence Platform.

Copyright © 2026 As'ad Alisabeni.

## Before opening a pull request

1. Search existing issues and pull requests to avoid duplicate work.
2. Open an issue before starting a large feature, schema change, or domain-rule change.
3. Keep changes focused and preserve the immutable inventory ledger and audit trail.
4. Do not commit credentials, `.env` files, personal data, generated dependencies, or production database content.
5. Add or update tests for every behavior change.

## Local checks

Run these checks before submitting a pull request:

```powershell
composer validate --strict --no-check-publish
php artisan test
php artisan view:cache
npm.cmd run build
```

## Code expectations

- Follow the existing strict PHP typing and Laravel conventions.
- Keep authorization at HTTP/application boundaries and business invariants in domain services.
- Use database transactions and row locks for stock-affecting writes.
- Never edit or delete posted inventory ledger entries; create a reversal.
- Preserve three-decimal quantity precision and balanced journal entries.
- Include migrations that preserve existing production data.
- Write interface text in English.

## Contributor License Agreement

The project uses dual AGPL and commercial licensing. To preserve the project owner’s ability to provide both options, every contributor must accept the [Contributor License Agreement](CLA.md).

Include this exact statement in the pull request description:

> I have read and agree to the Inventory Intelligence Platform Contributor License Agreement in CLA.md, and I have the right to submit this contribution.

A pull request cannot be merged until the project maintainer records acceptance of the CLA. If you contribute on behalf of an employer or another organization, you must have authority to grant the rights described in the CLA.

## Security reports

Do not disclose exploitable vulnerabilities in a public issue. Contact the repository owner privately through GitHub before publishing details.

## License of contributions

Contributions accepted under the CLA may be distributed as part of this project under GNU AGPL-3.0-only and under separate commercial licenses. Contributors retain ownership of their contributions as described in the CLA.
