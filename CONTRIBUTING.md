# Contributing

Contributions are welcome. Before opening a pull request run `composer codestyle` (Rector, Pint, PHPStan level 8 with strict rules) and `composer test`; see [docs/testing.md](docs/testing.md).

- Include a regression test for every bug fix and update the Markdown examples when the public API changes.
- Follow the conventions in [AGENTS.md](AGENTS.md): `declare(strict_types=1)`, readonly value objects, one error type (`JumboException`) with a `Reason`, no suppressions without a reason.
- Keep the wire details exact, and stay anonymous and read-only. Do not add a login, a mutation, the mobile app API, introspection, or any way around a block or bot challenge. Do not add browser-like user agents or Jumbo's own client names.
- This package is for personal, low-volume use. Do not add features aimed at bulk collection or commercial use.
- `golden/` is shared with the other language ports and must stay byte-identical. Change it only for an intended change, with `composer golden`, and say so in the pull request.
- Never commit real personal data or credentials. Fixtures are public anonymous captures and must not be edited or re-recorded in a pull request.
- Error messages must never contain response bodies, headers, upstream error messages or stack traces.
- Do not add comments that restate code, and no em-dashes in text.
