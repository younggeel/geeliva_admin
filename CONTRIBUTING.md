# How we work on Geeliva

## Branches

| Branch | What it is | Who changes it |
|---|---|---|
| `main` | Exactly what is live for customers, vendors and drivers. | Only by merging `develop` after testing. Never commit here directly. |
| `develop` | The testing branch. Everything that is finished but not yet released. | By merging feature branches. |
| `feature/<short-name>` | One new feature or change, e.g. `feature/refund-reasons`. | The person building it. |
| `fix/<short-name>` | A bug fix, e.g. `fix/cart-total`. | The person fixing it. |
| `hotfix/<short-name>` | An urgent fix for something broken in live. Starts from `main`. | Only when live is broken. |

## Building a feature

```
git switch develop
git pull
git switch -c feature/<short-name>
# ...work and commit...
git push -u origin feature/<short-name>
```

Then open a pull request on GitHub **into `develop`** (not `main`). Someone other than the author reviews it before merging.

## Releasing

1. Test `develop` (see "Testing" below).
2. Open a pull request from `develop` into `main` and merge it.
3. Release from `main` only (store build, website upload or `firebase deploy`).
4. Write down what was released and when in the pull request.

## Urgent live fix

```
git switch main
git pull
git switch -c hotfix/<short-name>
```

Merge it into `main`, release, then merge `main` back into `develop` so the fix is not lost.

## Testing safely

There is no separate test database: test builds use the **live** Firebase project (`geeliva-9eeaa`). That means:

- Use test accounts only, never real customers', vendors' or drivers' accounts.
- Pay only with Cash on Delivery or the smallest possible Mobile Money amount, and refund or cancel test orders straight away.
- Put `TEST` in the name or note of every test order, store, product or coupon, and delete them after testing.
- Never send push notifications, emails or broadcasts to "all users" from a test build.
- Never deploy Firestore rules or Cloud Functions from `develop` or a feature branch. Deploy only from `main`.
- Never commit secrets: `.env`, `serviceAccountKey.json`, `credentials.json`, keystores, API keys.

## This project: admin panel (Laravel)

- **Test locally:** needs PHP 8.2 or newer. Run `composer install`, then `php artisan serve`, and open the address it prints. The local admin uses the live Firebase data, so follow the safety rules above.
- **Staff roles by department:** see [docs/DEPARTMENTS.md](docs/DEPARTMENTS.md).
- **Release:** after merging into `main`, put `main` on the admin server. If a release adds department roles, run `php artisan roles:departments` once on the server.
