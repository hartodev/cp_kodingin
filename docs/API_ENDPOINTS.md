# RINOVA API v1 - daftar endpoint

Dibuat otomatis oleh `php artisan rinova:api-docs`. Jangan diedit manual.

- Base URL produksi: `https://kodinginyuk.my.id/api/v1`
- Login: `POST /api/v1/auth/login` -> token Sanctum. Kirim `Authorization: Bearer <token>` dan `Accept: application/json`.
- Waktu di respons: ISO 8601 UTC. Tampilkan dalam WIB (Asia/Jakarta) di aplikasi.
- Uang: integer rupiah, tanpa desimal.
- Endpoint webhook hanya untuk Midtrans/Digiflazz, tidak dipanggil dari aplikasi.
- Total endpoint: 171

## Admin (`admin`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/admin/applications` | api.v1.admin.applications.index | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications` | api.v1.admin.applications.store | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}` | api.v1.admin.applications.destroy | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}` | api.v1.admin.applications.show | Bearer token | 120,1 |
| PUT | `/api/v1/admin/applications/{application}` | api.v1.admin.applications.update | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/assets` | api.v1.admin.applications.assets.index | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/assets` | api.v1.admin.applications.assets.store | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}/assets/{asset}` | api.v1.admin.applications.assets.destroy | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/branding` | api.v1.admin.applications.branding.assign | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}/branding/{branding}` | api.v1.admin.applications.branding.remove | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/data-sources` | api.v1.admin.applications.data-sources.index | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/data-sources` | api.v1.admin.applications.data-sources.store | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}/data-sources/{dataSource}` | api.v1.admin.applications.data-sources.destroy | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/data-sources/{dataSource}` | api.v1.admin.applications.data-sources.show | Bearer token | 120,1 |
| PUT | `/api/v1/admin/applications/{application}/data-sources/{dataSource}` | api.v1.admin.applications.data-sources.update | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}/icon` | api.v1.admin.applications.icon.clear | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/layouts` | api.v1.admin.applications.layouts.index | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/layouts` | api.v1.admin.applications.layouts.store | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/layouts/sources` | api.v1.admin.applications.layouts.sources | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}/layouts/{layout}` | api.v1.admin.applications.layouts.destroy | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/layouts/{layout}` | api.v1.admin.applications.layouts.show | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/layouts/{layout}/discard` | api.v1.admin.applications.layouts.discard | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/layouts/{layout}/duplicate` | api.v1.admin.applications.layouts.duplicate | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/layouts/{layout}/freeze` | api.v1.admin.applications.layouts.freeze | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/layouts/{layout}/save` | api.v1.admin.applications.layouts.save | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/layouts/{layout}/toggle` | api.v1.admin.applications.layouts.toggle | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/layouts/{layout}/versions/{version}/restore` | api.v1.admin.applications.layouts.restore | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/navigation` | api.v1.admin.applications.navigation.index | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/navigation` | api.v1.admin.applications.navigation.store | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}/navigation/{navigationMenu}` | api.v1.admin.applications.navigation.destroy | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/navigation/{navigationMenu}` | api.v1.admin.applications.navigation.show | Bearer token | 120,1 |
| PUT | `/api/v1/admin/applications/{application}/navigation/{navigationMenu}` | api.v1.admin.applications.navigation.update | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/publications` | api.v1.admin.applications.publications.index | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/publications/{platform}/preview` | api.v1.admin.applications.publications.preview | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/publications/{platform}/publish` | api.v1.admin.applications.publications.publish | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/publications/{publication}` | api.v1.admin.applications.publications.show | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/publications/{publication}/rollback` | api.v1.admin.applications.publications.rollback | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/templates` | api.v1.admin.applications.templates.index | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/templates` | api.v1.admin.applications.templates.store | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}/templates/{template}` | api.v1.admin.applications.templates.destroy | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/templates/{template}` | api.v1.admin.applications.templates.show | Bearer token | 120,1 |
| PUT | `/api/v1/admin/applications/{application}/templates/{template}` | api.v1.admin.applications.templates.update | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/templates/{template}/discard` | api.v1.admin.applications.templates.discard | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/templates/{template}/duplicate` | api.v1.admin.applications.templates.duplicate | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/templates/{template}/freeze` | api.v1.admin.applications.templates.freeze | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/templates/{template}/toggle` | api.v1.admin.applications.templates.toggle | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/templates/{template}/use` | api.v1.admin.applications.templates.use | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/templates/{template}/versions/{version}/restore` | api.v1.admin.applications.templates.restore | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/themes` | api.v1.admin.applications.themes.index | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/themes` | api.v1.admin.applications.themes.store | Bearer token | 120,1 |
| DELETE | `/api/v1/admin/applications/{application}/themes/{theme}` | api.v1.admin.applications.themes.destroy | Bearer token | 120,1 |
| GET | `/api/v1/admin/applications/{application}/themes/{theme}` | api.v1.admin.applications.themes.show | Bearer token | 120,1 |
| PUT | `/api/v1/admin/applications/{application}/themes/{theme}` | api.v1.admin.applications.themes.update | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/themes/{theme}/default` | api.v1.admin.applications.themes.default | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/themes/{theme}/discard` | api.v1.admin.applications.themes.discard | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/themes/{theme}/freeze` | api.v1.admin.applications.themes.freeze | Bearer token | 120,1 |
| POST | `/api/v1/admin/applications/{application}/themes/{theme}/versions/{version}/restore` | api.v1.admin.applications.themes.restore | Bearer token | 120,1 |
| GET | `/api/v1/admin/catalog/components` | api.v1.admin.catalog.components | Bearer token | 120,1 |
| GET | `/api/v1/admin/catalog/components/{key}` | api.v1.admin.catalog.component | Bearer token | 120,1 |
| GET | `/api/v1/admin/catalog/data-endpoints` | api.v1.admin.catalog.data-endpoints | Bearer token | 120,1 |
| GET | `/api/v1/admin/catalog/meta` | api.v1.admin.catalog.meta | Bearer token | 120,1 |

## App (`app`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/app/{appKey}/{platform}/branding` | api.v1.app.branding | publik | 120,1 |
| GET | `/api/v1/app/{appKey}/{platform}/config` | api.v1.app.config | publik | 120,1 |
| GET | `/api/v1/app/{appKey}/{platform}/layouts/{page}` | api.v1.app.layouts.show | publik | 120,1 |
| GET | `/api/v1/app/{appKey}/{platform}/navigation` | api.v1.app.navigation | publik | 120,1 |
| GET | `/api/v1/app/{appKey}/{platform}/theme` | api.v1.app.theme | publik | 120,1 |
| GET | `/api/v1/app/{appKey}/{platform}/version` | api.v1.app.version | publik | 120,1 |

## Akun dan login (`auth`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| POST | `/api/v1/auth/forgot-password` | api.v1.auth.forgot-password | publik | 5,1 |
| POST | `/api/v1/auth/login` | api.v1.auth.login | publik | 10,1 |
| POST | `/api/v1/auth/logout` | api.v1.auth.logout | Bearer token |  |
| POST | `/api/v1/auth/logout-all` | api.v1.auth.logout-all | Bearer token |  |
| GET | `/api/v1/auth/me` | api.v1.auth.me | Bearer token |  |
| POST | `/api/v1/auth/register` | api.v1.auth.register | publik | 5,1 |
| POST | `/api/v1/auth/reset-password` | api.v1.auth.reset-password | publik | 5,1 |

## Blog (`blog`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/blog` | api.v1.content.blog.index | publik | 120,1 |
| GET | `/api/v1/blog/categories` | api.v1.content.blog.categories | publik | 120,1 |
| DELETE | `/api/v1/blog/comments/{comment}` | api.v1.content.blog.comments.destroy | Bearer token | 120,1 |
| GET | `/api/v1/blog/{slug}` | api.v1.content.blog.show | publik | 120,1 |
| GET | `/api/v1/blog/{slug}/comments` | api.v1.content.blog.comments.index | publik | 120,1 |
| POST | `/api/v1/blog/{slug}/comments` | api.v1.content.blog.comments.store | Bearer token | 10,1 |

## Cart (`cart`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| DELETE | `/api/v1/cart` | api.v1.shop.cart.clear | Bearer token | 120,1 |
| GET | `/api/v1/cart` | api.v1.shop.cart.index | Bearer token | 120,1 |
| POST | `/api/v1/cart` | api.v1.shop.cart.store | Bearer token | 30,1 |
| DELETE | `/api/v1/cart/{course}` | api.v1.shop.cart.destroy | Bearer token | 120,1 |

## Katalog Academy (`catalog`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/catalog/courses` | api.v1.catalog.courses.index | publik | 120,1 |
| GET | `/api/v1/catalog/courses/{slug}` | api.v1.catalog.courses.show | publik | 120,1 |
| GET | `/api/v1/catalog/courses/{slug}/reviews` | api.v1.catalog.courses.reviews | publik | 120,1 |
| GET | `/api/v1/catalog/filters` | api.v1.catalog.filters | publik | 120,1 |

## Certificates (`certificates`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/certificates/{certificate}/pdf` | certificates.pdf | publik | 30,1 |

## Checkout (`checkout`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| POST | `/api/v1/checkout` | api.v1.shop.checkout | Bearer token | 10,1 |

## Contact (`contact`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| POST | `/api/v1/contact` | api.v1.content.contact | publik | 5,1 |

## Courses (`courses`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| DELETE | `/api/v1/courses/{course}/review` | api.v1.content.reviews.destroy | Bearer token | 120,1 |
| PUT | `/api/v1/courses/{course}/review` | api.v1.content.reviews.upsert | Bearer token | 10,1 |

## Data (`data`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/data/banners` | api.v1.data.banners | publik | 120,1 |
| POST | `/api/v1/data/contact` | api.v1.data.contact | publik | 5,1 |
| GET | `/api/v1/data/courses` | api.v1.data.courses | publik | 120,1 |
| GET | `/api/v1/data/faqs` | api.v1.data.faqs | publik | 120,1 |
| GET | `/api/v1/data/my-courses` | api.v1.data.my-courses | Bearer token | 120,1 |
| GET | `/api/v1/data/my-summary` | api.v1.data.my-summary | Bearer token | 120,1 |
| POST | `/api/v1/data/newsletter` | api.v1.data.newsletter | publik | 5,1 |
| GET | `/api/v1/data/notifications` | api.v1.data.notifications | Bearer token | 120,1 |
| GET | `/api/v1/data/testimonials` | api.v1.data.testimonials | publik | 120,1 |

## Rinova Digital (`digital`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/digital/library` | api.v1.digital.library | Bearer token | 120,1 |
| GET | `/api/v1/digital/orders/{order}/download-url` | api.v1.digital.orders.download-url | Bearer token | 30,1 |
| GET | `/api/v1/digital/products` | api.v1.digital.products.index | publik | 120,1 |
| GET | `/api/v1/digital/products/{slug}` | api.v1.digital.products.show | publik | 120,1 |
| POST | `/api/v1/digital/products/{slug}/buy` | api.v1.digital.products.buy | Bearer token | 10,1 |

## Faqs (`faqs`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/faqs` | api.v1.content.faqs | publik | 120,1 |

## Belajar (kursus saya) (`learn`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/learn/certificates` | api.v1.learn.certificates | Bearer token | 120,1 |
| GET | `/api/v1/learn/courses/{course}` | api.v1.learn.courses.show | Bearer token | 120,1 |
| GET | `/api/v1/learn/courses/{course}/certificate` | api.v1.learn.courses.certificate | Bearer token | 120,1 |
| GET | `/api/v1/learn/courses/{course}/discussions` | api.v1.learn.courses.discussions.index | Bearer token | 120,1 |
| POST | `/api/v1/learn/courses/{course}/discussions` | api.v1.learn.courses.discussions.store | Bearer token | 10,1 |
| GET | `/api/v1/learn/courses/{course}/lessons/{lesson}` | api.v1.learn.courses.lessons.show | Bearer token | 120,1 |
| POST | `/api/v1/learn/courses/{course}/lessons/{lesson}/progress` | api.v1.learn.courses.lessons.progress | Bearer token | 60,1 |
| DELETE | `/api/v1/learn/discussion-replies/{reply}` | api.v1.learn.discussions.replies.destroy | Bearer token | 120,1 |
| POST | `/api/v1/learn/discussion-replies/{reply}/answer` | api.v1.learn.discussions.replies.answer | Bearer token | 120,1 |
| DELETE | `/api/v1/learn/discussions/{thread}` | api.v1.learn.discussions.destroy | Bearer token | 120,1 |
| GET | `/api/v1/learn/discussions/{thread}` | api.v1.learn.discussions.show | Bearer token | 120,1 |
| POST | `/api/v1/learn/discussions/{thread}/replies` | api.v1.learn.discussions.replies.store | Bearer token | 20,1 |
| GET | `/api/v1/learn/my-courses` | api.v1.learn.my-courses | Bearer token | 120,1 |

## Rinova Market (`market`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/market/orders/{order}/download-url` | api.v1.market.orders.download-url | Bearer token | 30,1 |
| GET | `/api/v1/market/products` | api.v1.market.products.index | publik | 120,1 |
| GET | `/api/v1/market/products/{slug}` | api.v1.market.products.show | publik | 120,1 |
| POST | `/api/v1/market/products/{slug}/buy` | api.v1.market.products.buy | Bearer token | 10,1 |
| GET | `/api/v1/market/purchases` | api.v1.market.purchases | Bearer token | 120,1 |

## Me (`me`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| DELETE | `/api/v1/me` | api.v1.me.destroy | Bearer token | 5,1 |
| GET | `/api/v1/me` | api.v1.me.show | Bearer token | 60,1 |
| PUT | `/api/v1/me` | api.v1.me.update | Bearer token | 60,1 |
| DELETE | `/api/v1/me/avatar` | api.v1.me.avatar.delete | Bearer token | 60,1 |
| POST | `/api/v1/me/avatar` | api.v1.me.avatar.upload | Bearer token | 10,1 |
| PUT | `/api/v1/me/password` | api.v1.me.password | Bearer token | 60,1 |

## Notifications (`notifications`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/notifications` | api.v1.content.notifications.index | Bearer token | 120,1 |
| DELETE | `/api/v1/notifications/read` | api.v1.content.notifications.destroy-read | Bearer token | 120,1 |
| POST | `/api/v1/notifications/read-all` | api.v1.content.notifications.read-all | Bearer token | 120,1 |
| GET | `/api/v1/notifications/unread-count` | api.v1.content.notifications.count | Bearer token | 120,1 |
| DELETE | `/api/v1/notifications/{notification}` | api.v1.content.notifications.destroy | Bearer token | 120,1 |
| POST | `/api/v1/notifications/{notification}/read` | api.v1.content.notifications.read | Bearer token | 120,1 |

## Orders (`orders`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/orders` | api.v1.shop.orders.index | Bearer token | 120,1 |
| GET | `/api/v1/orders/{order}` | api.v1.shop.orders.show | Bearer token | 120,1 |
| POST | `/api/v1/orders/{order}/cancel` | api.v1.shop.orders.cancel | Bearer token | 120,1 |
| POST | `/api/v1/orders/{order}/pay` | api.v1.shop.orders.pay | Bearer token | 10,1 |
| POST | `/api/v1/orders/{order}/verification` | api.v1.shop.orders.verification | Bearer token | 6,1 |

## Pembayaran QRIS (`payments`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/payments` | api.v1.payments.index | Bearer token | 120,1 |
| POST | `/api/v1/payments/midtrans/notify` | api.v1.payments.midtrans.notify | webhook (server ke server) | 120,1 |
| GET | `/api/v1/payments/{payment}` | api.v1.payments.show | Bearer token | 120,1 |
| POST | `/api/v1/payments/{payment}/check` | api.v1.payments.check | Bearer token | 12,1 |

## Portfolios (`portfolios`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/portfolios` | api.v1.content.portfolios | publik | 120,1 |

## Rinova Pay (PPOB) (`ppob`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/ppob/catalog` | api.v1.ppob.catalog | publik | 120,1 |
| POST | `/api/v1/ppob/digiflazz/webhook` | api.v1.ppob.digiflazz.webhook | webhook (server ke server) | 240,1 |
| GET | `/api/v1/ppob/products` | api.v1.ppob.products | publik | 120,1 |
| GET | `/api/v1/ppob/transactions` | api.v1.ppob.transactions.index | Bearer token | 120,1 |
| POST | `/api/v1/ppob/transactions` | api.v1.ppob.transactions.store | Bearer token | 10,1 |
| GET | `/api/v1/ppob/transactions/{transaction}` | api.v1.ppob.transactions.show | Bearer token | 120,1 |

## Keranjang dan checkout Academy (`shop`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/shop/summary` | api.v1.shop.summary | Bearer token | 120,1 |

## Info situs dan branding (`site`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/site` | api.v1.content.site | publik | 120,1 |

## Rinova Tech (`tech`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| POST | `/api/v1/tech/invoices/{invoice}/pay` | api.v1.tech.invoices.pay | Bearer token | 10,1 |
| GET | `/api/v1/tech/projects` | api.v1.tech.projects.index | Bearer token | 120,1 |
| GET | `/api/v1/tech/projects/{project}` | api.v1.tech.projects.show | Bearer token | 120,1 |

## Testimonials (`testimonials`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/testimonials` | api.v1.content.testimonials | publik | 120,1 |

## Saldo (wallet) (`wallet`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/wallet` | api.v1.wallet.show | Bearer token | 120,1 |
| GET | `/api/v1/wallet/mutations` | api.v1.wallet.mutations | Bearer token | 120,1 |
| GET | `/api/v1/wallet/topups` | api.v1.wallet.topups.index | Bearer token | 120,1 |
| POST | `/api/v1/wallet/topups` | api.v1.wallet.topups.store | Bearer token | 120,1 |
| GET | `/api/v1/wallet/withdrawals` | api.v1.wallet.withdrawals.index | Bearer token | 120,1 |
| POST | `/api/v1/wallet/withdrawals` | api.v1.wallet.withdrawals.store | Bearer token | 120,1 |
| POST | `/api/v1/wallet/withdrawals/{withdrawal}/cancel` | api.v1.wallet.withdrawals.cancel | Bearer token | 120,1 |

## Wishlist (`wishlist`)

| Metode | Path | Nama rute | Akses | Batas |
|---|---|---|---|---|
| GET | `/api/v1/wishlist` | api.v1.shop.wishlist.index | Bearer token | 120,1 |
| DELETE | `/api/v1/wishlist/{course}` | api.v1.shop.wishlist.destroy | Bearer token | 120,1 |
| POST | `/api/v1/wishlist/{course}/move-to-cart` | api.v1.shop.wishlist.move | Bearer token | 120,1 |
| POST | `/api/v1/wishlist/{course}/toggle` | api.v1.shop.wishlist.toggle | Bearer token | 30,1 |
