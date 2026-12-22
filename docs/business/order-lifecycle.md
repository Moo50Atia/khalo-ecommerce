# Order Lifecycle — Khalo E-commerce

## Approved Lifecycle Flow

```text
Customer submits order
        │
        ▼
awaiting_approval (في انتظار الموافقة)
   ├── Customer cancels ──► canceled (تم الإلغاء)
   ├── Admin rejects    ──► rejected (تم رفض الطلب)
   └── Admin approves   ──► preparing (جاري التجهيز)
                               ├── Admin cancels ──► canceled (تم الإلغاء)
                               └── Admin marks   ──► ready_for_delivery (جاهز للتوصيل)
                                                        ├── Admin cancels ──► canceled (تم الإلغاء)
                                                        └── Admin marks   ──► shipped (تم الشحن)
                                                                                 └── delivered (تم التسليم)
```

## Status Reference

| Status Key | Arabic Display | Customer Cancel | Admin Cancel |
|---|---|:---:|:---:|
| `awaiting_approval` | في انتظار الموافقة | Yes | Yes |
| `preparing` | جاري التجهيز | No | Yes |
| `ready_for_delivery` | جاهز للتوصيل | No | Yes |
| `shipped` | تم الشحن | No | No |
| `delivered` | تم التسليم | No | No |
| `canceled` | تم الإلغاء | No | No |
| `rejected` | تم رفض الطلب | No | No |

## Governance

- Every status transition is recorded in `order_status_history` with actor, timestamp, and optional/required reason.
- Submitted orders cannot be permanently deleted through the administration panel (TC-22).
- Delivery statuses (`ready_for_delivery`, `shipped`, `delivered`) are manually updated by administrators in Phase 1.
