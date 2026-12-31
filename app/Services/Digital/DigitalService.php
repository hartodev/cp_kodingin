<?php

namespace App\Services\Digital;

use App\Models\ActivityLog;
use App\Models\DigitalOrder;
use App\Models\DigitalProduct;
use App\Models\Notification;
use App\Models\Payment;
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
 * Rinova Digital (W7.1).
 *   saveProduct() : admin menyimpan produk + cover (public) + file (local, privat)
 *   buy()         : gratis -> langsung lunas; berbayar -> QRIS (purpose "digital")
 *   download()    : hanya pemilik order lunas; dicatat jumlah unduhan
 *   signedUrl()   : link unduh sementara (10 menit) untuk aplikasi mobile
 */
class DigitalService
{
    public const FILE_DISK = 'local';
    public const LINK_MINUTES = 10;

    public function __construct(private readonly PaymentService $payments) {}

    public function saveProduct(DigitalProduct $product, array $data, ?UploadedFile $cover, ?UploadedFile $file, User $admin): DigitalProduct
    {
        $product->fill([
            'title'       => Str::limit(trim($data['title']), 191, ''),
            'category'    => $data['category'],
            'summary'     => ($s = trim((string) ($data['summary'] ?? ''))) !== '' ? Str::limit($s, 255, '') : null,
            'description' => ($d = trim((string) ($data['description'] ?? ''))) !== '' ? $d : null,
            'version'     => ($v = trim((string) ($data['version'] ?? ''))) !== '' ? Str::limit($v, 30, '') : null,
            'price'       => max(0, (int) ($data['price'] ?? 0)),
            'status'      => $data['status'],
        ]);

        if (! $product->exists) {
            $product->slug = Str::slug($product->title) . '-' . Str::lower(Str::random(5));
            $product->created_by = $admin->id;
        }

        if ($cover) {
            $old = $product->cover;
            $product->cover = $cover->store('digital/covers', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        if ($file) {
            $old = $product->file_path;
            $product->file_path = $file->store('digital/files', self::FILE_DISK);
            $product->file_name = Str::limit(preg_replace('/[^A-Za-z0-9._\- ]+/', '', $file->getClientOriginalName()) ?: 'file', 191, '');
            $product->file_size = (int) $file->getSize();
            if ($old) {
                Storage::disk(self::FILE_DISK)->delete($old);
            }
        }

        if ($product->status === 'active' && ! $product->file_path) {
            throw new RuntimeException('Unggah file produk dulu sebelum mengaktifkan penjualan.');
        }
        if (! $product->isFree() && $product->price < PaymentService::MIN_AMOUNT) {
            throw new RuntimeException('Harga minimal ' . Money::format(PaymentService::MIN_AMOUNT) . ', atau 0 untuk gratis.');
        }

        $product->save();
        ActivityLog::record('digital.product', 'Simpan produk digital ' . $product->title, $product, ['price' => $product->price], $admin);

        return $product;
    }

    /**
     * @return array{0: DigitalOrder, 1: ?Payment} payment null bila gratis atau sudah dimiliki
     * @throws RuntimeException|PaymentException
     */
    public function buy(User $user, DigitalProduct $product): array
    {
        if (! Rinova::lineEnabled('digital') || $product->status !== 'active' || ! $product->file_path) {
            throw new RuntimeException('Produk ini sedang tidak tersedia.');
        }

        if ($owned = $product->ownedBy($user)) {
            return [$owned, null];
        }

        if ($product->isFree()) {
            return [$this->createPaidFree($user, $product), null];
        }

        $pending = DigitalOrder::ownedBy($user->id)->where('digital_product_id', $product->id)->where('status', 'pending')->latest('id')->first();
        if ($pending && ($active = $this->activePayment($pending))) {
            return [$pending, $active];
        }

        if (! $this->payments->client()->configured()) {
            throw new PaymentException('Pembayaran QRIS belum tersedia. Coba lagi nanti.');
        }

        $order = DigitalOrder::create([
            'number'             => DocumentNumber::next('DGT'),
            'user_id'            => $user->id,
            'digital_product_id' => $product->id,
            'product_title'      => $product->title,
            'price'              => (int) $product->price,
            'status'             => 'pending',
        ]);

        try {
            $payment = $this->payments->create([
                'user'        => $user,
                'line'        => 'digital',
                'purpose'     => 'digital',
                'amount'      => (int) $product->price,
                'description' => Str::limit($product->title, 120, ''),
                'payable'     => $order,
                'items'       => [['product' => $product->slug]],
            ]);
        } catch (PaymentException $e) {
            $order->forceFill(['status' => 'cancelled'])->save();
            throw $e;
        }

        return [$order, $payment];
    }

    public function activePayment(DigitalOrder $order): ?Payment
    {
        return $order->payments()
            ->where('status', Payment::PENDING)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    /** Lunas (dari handler pembayaran). Aman diulang. */
    public function markPaid(DigitalOrder $order): bool
    {
        if (! in_array($order->status, ['pending', 'cancelled'], true)) {
            return false;
        }

        $order->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        DigitalProduct::whereKey($order->digital_product_id)->increment('sales_count');

        Notification::create([
            'user_id' => $order->user_id,
            'title'   => 'Produk Siap Diunduh',
            'message' => $order->product_title . ' sudah bisa diunduh dari Produk Digital Saya.',
            'url'     => '/dashboard/digital',
        ]);

        ActivityLog::record('digital.paid', 'Order digital ' . $order->number . ' lunas', $order, ['price' => $order->price]);

        return true;
    }

    public function download(DigitalOrder $order): StreamedResponse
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

    public function signedUrl(DigitalOrder $order): string
    {
        return URL::temporarySignedRoute('digital.download.signed', now()->addMinutes(self::LINK_MINUTES), ['order' => $order->id]);
    }

    private function createPaidFree(User $user, DigitalProduct $product): DigitalOrder
    {
        $order = DigitalOrder::create([
            'number'             => DocumentNumber::next('DGT'),
            'user_id'            => $user->id,
            'digital_product_id' => $product->id,
            'product_title'      => $product->title,
            'price'              => 0,
            'status'             => 'pending',
        ]);
        $this->markPaid($order);

        return $order->fresh();
    }
}