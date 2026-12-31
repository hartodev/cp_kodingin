<?php

namespace App\Services\Market;

use App\Models\ActivityLog;
use App\Models\MarketLedger;
use App\Models\MarketOrder;
use App\Models\MarketProduct;
use App\Models\MarketSeller;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Services\Payment\PaymentException;
use App\Services\Payment\PaymentService;
use App\Support\DocumentNumber;
use App\Support\Money;
use App\Support\Rinova;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Rinova Market (W8.1).
 *   Seller daftar -> admin verifikasi -> seller unggah produk -> admin review -> tayang
 *   Pembeli bayar QRIS -> komisi platform dipotong -> sisa masuk saldo seller (ditahan N hari)
 */
class MarketService
{
    public const FILE_DISK = 'local';
    public const LINK_MINUTES = 10;
    public const SETTING_COMMISSION = 'market_commission_percent';
    public const SETTING_HOLD_DAYS = 'market_hold_days';

    public function __construct(private readonly PaymentService $payments) {}

    public static function commissionPercent(?MarketSeller $seller = null): int
    {
        if ($seller && $seller->commission_percent !== null) {
            return min(100, max(0, (int) $seller->commission_percent));
        }

        return min(100, max(0, (int) (Setting::get(self::SETTING_COMMISSION) ?? 10)));
    }

    public static function holdDays(): int
    {
        return min(60, max(0, (int) (Setting::get(self::SETTING_HOLD_DAYS) ?? 3)));
    }

    // ---------------------------------------------------------------- seller

    public function apply(User $user, array $data): MarketSeller
    {
        $existing = MarketSeller::where('user_id', $user->id)->first();
        if ($existing && in_array($existing->status, ['approved', 'suspended'], true)) {
            throw new RuntimeException('Akun ini sudah terdaftar sebagai seller.');
        }

        $seller = $existing ?? new MarketSeller(['user_id' => $user->id]);
        $seller->fill([
            'store_name'        => Str::limit(trim($data['store_name']), 120, ''),
            'description'       => trim((string) ($data['description'] ?? '')) ?: null,
            'phone'             => Str::limit(trim((string) ($data['phone'] ?? '')), 30, '') ?: null,
            'bank_name'         => Str::limit(trim((string) ($data['bank_name'] ?? '')), 60, '') ?: null,
            'bank_account_no'   => Str::limit(preg_replace('/\s+/', '', (string) ($data['bank_account_no'] ?? '')) ?? '', 40, '') ?: null,
            'bank_account_name' => Str::limit(trim((string) ($data['bank_account_name'] ?? '')), 120, '') ?: null,
            'status'            => 'pending',
            'admin_note'        => null,
        ]);
        if (! $seller->slug) {
            $seller->slug = Str::slug($seller->store_name) . '-' . Str::lower(Str::random(4));
        }
        $seller->save();

        ActivityLog::record('market.seller.apply', 'Pendaftaran seller ' . $seller->store_name, $seller, [], $user);

        return $seller;
    }

    public function reviewSeller(MarketSeller $seller, string $action, User $admin, ?string $note = null, ?int $commission = null): MarketSeller
    {
        $status = match ($action) {
            'approve' => 'approved',
            'reject'  => 'rejected',
            'suspend' => 'suspended',
            default   => throw new RuntimeException('Aksi tidak dikenal.'),
        };

        $seller->forceFill([
            'status'             => $status,
            'admin_note'         => $note ? Str::limit($note, 255, '') : null,
            'commission_percent' => $commission,
            'approved_at'        => $status === 'approved' ? ($seller->approved_at ?? now()) : $seller->approved_at,
            'approved_by'        => $status === 'approved' ? $admin->id : $seller->approved_by,
        ])->save();

        $user = $seller->user;
        if ($user && $status === 'approved' && ! $user->hasRole('seller')) {
            rescue(fn() => $user->assignRole('seller'), null, true);
        }

        Notification::create([
            'user_id' => $seller->user_id,
            'title'   => match ($status) {
                'approved'  => 'Toko Disetujui',
                'rejected'  => 'Pendaftaran Seller Ditolak',
                default     => 'Toko Dibekukan',
            },
            'message' => match ($status) {
                'approved'  => 'Toko ' . $seller->store_name . ' aktif. Silakan unggah produk pertamamu.',
                default     => 'Toko ' . $seller->store_name . ': ' . ($note ?: 'hubungi admin untuk info lebih lanjut.'),
            },
            'url'     => '/dashboard/market/seller',
        ]);

        ActivityLog::record('market.seller.' . $action, ucfirst($action) . ' seller ' . $seller->store_name, $seller, ['note' => $note], $admin);

        return $seller;
    }

    // ---------------------------------------------------------------- produk

    public function saveProduct(MarketSeller $seller, MarketProduct $product, array $data, ?UploadedFile $cover, ?UploadedFile $file, bool $submit): MarketProduct
    {
        if (! $seller->isApproved()) {
            throw new RuntimeException('Toko belum aktif.');
        }
        if ($product->exists && (int) $product->market_seller_id !== (int) $seller->id) {
            throw new RuntimeException('Produk bukan milik toko ini.');
        }

        $price = (int) ($data['price'] ?? 0);
        if ($price < PaymentService::MIN_AMOUNT) {
            throw new RuntimeException('Harga minimal ' . Money::format(PaymentService::MIN_AMOUNT) . '.');
        }

        $product->fill([
            'title'       => Str::limit(trim($data['title']), 191, ''),
            'category'    => $data['category'],
            'summary'     => trim((string) ($data['summary'] ?? '')) ?: null,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'demo_url'    => trim((string) ($data['demo_url'] ?? '')) ?: null,
            'version'     => trim((string) ($data['version'] ?? '')) ?: null,
            'price'       => $price,
        ]);
        if (! $product->exists) {
            $product->market_seller_id = $seller->id;
            $product->slug = Str::slug($product->title) . '-' . Str::lower(Str::random(5));
            $product->status = 'draft';
        }

        if ($cover) {
            $old = $product->cover;
            $product->cover = $cover->store('market/covers', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }
        if ($file) {
            $old = $product->file_path;
            $product->file_path = $file->store('market/files', self::FILE_DISK);
            $product->file_name = Str::limit(preg_replace('/[^A-Za-z0-9._\- ]+/', '', $file->getClientOriginalName()) ?: 'file', 191, '');
            $product->file_size = (int) $file->getSize();
            if ($old) {
                Storage::disk(self::FILE_DISK)->delete($old);
            }
        }

        // Produk yang sudah tayang lalu diubah wajib direview ulang.
        if ($submit || ($product->exists && $product->status === 'approved' && $product->isDirty())) {
            if (! $product->file_path) {
                throw new RuntimeException('Unggah file produk sebelum mengajukan review.');
            }
            $product->status = 'review';
            $product->review_note = null;
        }

        $product->save();

        return $product;
    }

    public function reviewProduct(MarketProduct $product, bool $approve, User $admin, ?string $note = null): MarketProduct
    {
        if (! in_array($product->status, ['review', 'approved', 'rejected'], true)) {
            throw new RuntimeException('Produk ini belum diajukan untuk review.');
        }

        $product->forceFill([
            'status'      => $approve ? 'approved' : 'rejected',
            'review_note' => $note ? Str::limit($note, 255, '') : null,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ])->save();

        Notification::create([
            'user_id' => $product->seller->user_id,
            'title'   => $approve ? 'Produk Tayang' : 'Produk Ditolak',
            'message' => $product->title . ($approve ? ' sudah tayang di marketplace.' : ' ditolak: ' . ($note ?: 'lihat catatan admin.')),
            'url'     => '/dashboard/market/seller',
        ]);

        ActivityLog::record('market.product.' . ($approve ? 'approved' : 'rejected'), 'Review produk ' . $product->title, $product, ['note' => $note], $admin);

        return $product;
    }

    // ---------------------------------------------------------------- order

    /** @return array{0: MarketOrder, 1: ?Payment} */
    public function buy(User $user, MarketProduct $product): array
    {
        if (! Rinova::lineEnabled('market') || ! $product->isListed()) {
            throw new RuntimeException('Produk ini sedang tidak tersedia.');
        }
        if ((int) $product->seller->user_id === (int) $user->id) {
            throw new RuntimeException('Tidak bisa membeli produk dari toko sendiri.');
        }
        if ($owned = $product->ownedBy($user)) {
            return [$owned, null];
        }

        $pending = MarketOrder::ownedBy($user->id)->where('market_product_id', $product->id)->where('status', 'pending')->latest('id')->first();
        if ($pending && ($active = $this->activePayment($pending))) {
            return [$pending, $active];
        }

        if (! $this->payments->client()->configured()) {
            throw new PaymentException('Pembayaran QRIS belum tersedia. Coba lagi nanti.');
        }

        $percent = self::commissionPercent($product->seller);
        $commission = (int) round($product->price * $percent / 100);

        $order = MarketOrder::create([
            'number'             => DocumentNumber::next('MKT'),
            'user_id'            => $user->id,
            'market_seller_id'   => $product->market_seller_id,
            'market_product_id'  => $product->id,
            'product_title'      => $product->title,
            'price'              => (int) $product->price,
            'commission_percent' => $percent,
            'commission_amount'  => $commission,
            'seller_amount'      => (int) $product->price - $commission,
            'status'             => 'pending',
        ]);

        try {
            $payment = $this->payments->create([
                'user'        => $user,
                'line'        => 'market',
                'purpose'     => 'market',
                'amount'      => (int) $product->price,
                'description' => Str::limit($product->title, 120, ''),
                'payable'     => $order,
                'items'       => [['product' => $product->slug, 'seller' => $product->seller->slug]],
            ]);
        } catch (PaymentException $e) {
            $order->forceFill(['status' => 'cancelled'])->save();
            throw $e;
        }

        return [$order, $payment];
    }

    public function activePayment(MarketOrder $order): ?Payment
    {
        return $order->payments()
            ->where('status', Payment::PENDING)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    /** Lunas: saldo seller bertambah (ditahan sesuai pengaturan). Aman diulang. */
    public function markPaid(MarketOrder $order): bool
    {
        if (! in_array($order->status, ['pending', 'cancelled'], true)) {
            return false;
        }

        $order->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        MarketProduct::whereKey($order->market_product_id)->increment('sales_count');

        if ($order->market_seller_id && $order->seller_amount > 0
            && ! MarketLedger::where('source_type', $order->getMorphClass())->where('source_id', $order->id)->where('type', 'credit')->exists()) {
            MarketLedger::create([
                'market_seller_id' => $order->market_seller_id,
                'type'             => 'credit',
                'amount'           => $order->seller_amount,
                'source_type'      => $order->getMorphClass(),
                'source_id'        => $order->id,
                'description'      => 'Penjualan ' . $order->number . ' (' . $order->product_title . '), komisi ' . $order->commission_percent . '%',
                'available_at'     => now()->addDays(self::holdDays()),
            ]);
        }

        Notification::create(['user_id' => $order->user_id, 'title' => 'Pembelian Berhasil',
            'message' => $order->product_title . ' sudah bisa diunduh dari Pembelian Market.', 'url' => '/dashboard/market/purchases']);
        if ($order->seller) {
            Notification::create(['user_id' => $order->seller->user_id, 'title' => 'Produk Terjual',
                'message' => $order->product_title . ' terjual. Saldo +' . Money::format($order->seller_amount) . '.', 'url' => '/dashboard/market/seller']);
        }

        ActivityLog::record('market.paid', 'Order market ' . $order->number . ' lunas', $order, ['price' => $order->price, 'commission' => $order->commission_amount]);

        return true;
    }

    /** Dana pembeli dikembalikan: saldo seller dikurangi kembali. */
    public function markRefunded(MarketOrder $order): void
    {
        if ($order->status !== 'paid') {
            return;
        }

        $order->forceFill(['status' => 'refunded'])->save();
        if ($order->market_seller_id && $order->seller_amount > 0) {
            MarketLedger::create([
                'market_seller_id' => $order->market_seller_id,
                'type'             => 'debit',
                'amount'           => $order->seller_amount,
                'source_type'      => $order->getMorphClass(),
                'source_id'        => $order->id,
                'description'      => 'Refund ' . $order->number,
            ]);
        }
    }

    public function download(MarketOrder $order): StreamedResponse
    {
        $product = $order->product;
        if ($order->status !== 'paid' || ! $product || ! $product->file_path || ! Storage::disk(self::FILE_DISK)->exists($product->file_path)) {
            abort(404, 'File tidak tersedia.');
        }

        DB::transaction(function () use ($order, $product) {
            $order->forceFill(['downloads' => $order->downloads + 1, 'last_download_at' => now()])->save();
            $product->increment('downloads_count');
        });

        return Storage::disk(self::FILE_DISK)->download($product->file_path, $product->file_name ?: basename($product->file_path));
    }

    public function signedUrl(MarketOrder $order): string
    {
        return URL::temporarySignedRoute('market.download.signed', now()->addMinutes(self::LINK_MINUTES), ['order' => $order->id]);
    }
}