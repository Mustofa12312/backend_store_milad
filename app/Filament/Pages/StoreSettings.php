<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class StoreSettings extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Laporan & Sistem';

    protected static ?string $navigationLabel = 'Pengaturan Toko & PO';

    protected static ?string $title = 'Pengaturan Panyeppen Heritage Store';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected string $view = 'filament.pages.store-settings';

    public string $store_name = '';

    public string $store_tagline = '';

    public string $store_whatsapp = '';

    public string $store_email = '';

    public string $store_address = '';

    public string $pickup_location_info = '';

    public string $shipping_flat_rate = '25000';

    public string $payment_expiry_hours = '24';

    public string $qris_merchant_name = '';

    public string $bank_accounts_json = '[]';

    public string $po_default_dp_percentage = '50';

    public string $po_terms = '';

    public bool $order_tracking_enabled = true;

    public bool $whatsapp_checkout_enabled = true;

    public bool $qris_enabled = true;

    public bool $promo_banner_enabled = false;

    public string $promo_banner_label = '';

    public string $promo_banner_text = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole([UserRole::SUPER_ADMIN]) ?? false;
    }

    public function mount(): void
    {
        $this->store_name = (string) Setting::getValue('store_name', 'Panyeppen Heritage Store');
        $this->store_tagline = (string) Setting::getValue('store_tagline', 'Celebrating Two Centuries of Heritage.');
        $this->store_whatsapp = (string) Setting::getValue('store_whatsapp', '');
        $this->store_email = (string) Setting::getValue('store_email', '');
        $this->store_address = (string) Setting::getValue('store_address', '');
        $this->pickup_location_info = (string) Setting::getValue('pickup_location_info', '');
        $this->shipping_flat_rate = (string) Rupiah::format(Setting::getValue('shipping_flat_rate', '0'));
        $this->payment_expiry_hours = (string) Setting::getValue('payment_expiry_hours', '24');
        $this->qris_merchant_name = (string) Setting::getValue('qris_merchant_name', '');
        $this->bank_accounts_json = (string) Setting::getValue('bank_accounts', '[]');
        $this->po_default_dp_percentage = (string) Setting::getValue('po_default_dp_percentage', '50');
        $this->po_terms = (string) Setting::getValue('po_terms', '');
        $this->order_tracking_enabled = filter_var(Setting::getValue('order_tracking_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $this->whatsapp_checkout_enabled = filter_var(Setting::getValue('whatsapp_checkout_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $this->qris_enabled = filter_var(Setting::getValue('qris_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $this->promo_banner_enabled = filter_var(Setting::getValue('promo_banner_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        $this->promo_banner_label = (string) Setting::getValue('promo_banner_label', '');
        $this->promo_banner_text = (string) Setting::getValue('promo_banner_text', '');
    }

    /** The field shows 25.000, the rules need 25000. */
    protected function prepareForValidation($attributes): array
    {
        $attributes['shipping_flat_rate'] = Rupiah::parse($attributes['shipping_flat_rate'] ?? null);

        return parent::prepareForValidation($attributes);
    }

    public function save(): void
    {
        $this->validate([
            'store_name' => ['required', 'string', 'max:150'],
            'store_whatsapp' => ['required', 'string', 'max:30'],
            'store_email' => ['nullable', 'email', 'max:150'],
            'shipping_flat_rate' => ['required', 'numeric', 'min:0'],
            'payment_expiry_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'bank_accounts_json' => ['required', 'json'],
            'po_default_dp_percentage' => ['required', 'numeric', 'min:1', 'max:100'],
        ]);

        Setting::setValue('store_name', $this->store_name, 'general');
        Setting::setValue('store_tagline', $this->store_tagline, 'general');
        Setting::setValue('store_whatsapp', $this->store_whatsapp, 'general');
        Setting::setValue('store_email', $this->store_email, 'general');
        Setting::setValue('store_address', $this->store_address, 'general');
        Setting::setValue('pickup_location_info', $this->pickup_location_info, 'fulfillment');
        Setting::setValue('shipping_flat_rate', (string) Rupiah::parse($this->shipping_flat_rate), 'fulfillment');
        Setting::setValue('payment_expiry_hours', $this->payment_expiry_hours, 'payment');
        Setting::setValue('qris_merchant_name', $this->qris_merchant_name, 'payment');
        Setting::setValue('bank_accounts', $this->bank_accounts_json, 'payment');
        Setting::setValue('po_default_dp_percentage', $this->po_default_dp_percentage, 'procurement');
        Setting::setValue('po_terms', $this->po_terms, 'procurement');
        Setting::setValue('order_tracking_enabled', $this->order_tracking_enabled ? '1' : '0', 'general');
        Setting::setValue('whatsapp_checkout_enabled', $this->whatsapp_checkout_enabled ? '1' : '0', 'payment');
        Setting::setValue('qris_enabled', $this->qris_enabled ? '1' : '0', 'payment');
        Setting::setValue('promo_banner_enabled', $this->promo_banner_enabled ? '1' : '0', 'general');
        Setting::setValue('promo_banner_label', $this->promo_banner_label, 'general');
        Setting::setValue('promo_banner_text', $this->promo_banner_text, 'general');

        Cache::forget('public_store_config');

        Notification::make()->title('Pengaturan toko & pengadaan PO berhasil disimpan')->success()->send();
    }
}
