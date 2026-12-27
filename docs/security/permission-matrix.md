# Permission Matrix — Khalo E-commerce

Three application roles govern all access: `customer`, `admin`, and `owner`.

| Permission | Customer | Admin | Owner |
|---|:---:|:---:|:---:|
| Browse & search products | ✓ | ✓ | ✓ |
| Purchase products / checkout | ✓ | — | — |
| Manage personal profile | ✓ | ✓ | ✓ |
| Manage own saved addresses | ✓ | — | — |
| View personal orders | ✓ | — | — |
| Cancel own `awaiting_approval` orders | ✓ | — | — |
| Manage products & variants | — | ✓ | ✓ |
| Manage inventory & adjustments | — | ✓ | ✓ |
| Approve / reject / advance orders | — | ✓ | ✓ |
| Cancel eligible orders (pre-dispatch) | — | ✓ | ✓ |
| Manage customers | — | ✓ | ✓ |
| Provision / manage administrators | — | — | ✓ |
| Manage store settings | — | — | ✓ |
| Review security audit history | — | — | ✓ |

## Enforcement Notes

- Administrative accounts cannot be created via public registration.
- Administrators and Owners require MFA before accessing administrative routes.
- Suspended accounts are blocked immediately and have active sessions invalidated (TC-19).
- Submitted orders cannot be deleted by any role via the admin UI (TC-22).
