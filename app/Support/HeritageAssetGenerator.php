<?php

namespace App\Support;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;

class HeritageAssetGenerator
{
    public static function generateCategoryImage(string $slug, string $title, string $subtitle = 'MILAD 2 ABAD'): string
    {
        $path = "categories/{$slug}.svg";
        $safeTitle = htmlspecialchars(mb_strimwidth($title, 0, 28, '...'), ENT_XML1, 'UTF-8');
        $safeSub = htmlspecialchars($subtitle, ENT_XML1, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" width="800" height="600">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#123B2A"/>
      <stop offset="100%" stop-color="#1B513B"/>
    </linearGradient>
    <pattern id="grid" width="60" height="60" patternUnits="userSpaceOnUse">
      <path d="M30 0 L60 30 L30 60 L0 30 Z" fill="none" stroke="#C5A15B" stroke-opacity="0.14" stroke-width="1"/>
    </pattern>
  </defs>
  <rect width="800" height="600" fill="url(#bg)"/>
  <rect width="800" height="600" fill="url(#grid)"/>
  <rect x="28" y="28" width="744" height="544" rx="18" fill="none" stroke="#C5A15B" stroke-opacity="0.55" stroke-width="2"/>
  <rect x="40" y="40" width="720" height="520" rx="12" fill="none" stroke="#C5A15B" stroke-opacity="0.25" stroke-width="1"/>
  <circle cx="400" cy="215" r="76" fill="#0D2C1F" stroke="#C5A15B" stroke-width="2.5"/>
  <path d="M400 155 L420 195 L462 195 L428 220 L442 260 L400 236 L358 260 L372 220 L338 195 L380 195 Z" fill="none" stroke="#C5A15B" stroke-width="2.5"/>
  <text x="400" y="345" text-anchor="middle" font-family="Georgia, serif" font-size="34" font-weight="bold" fill="#F8F6EF">{$safeTitle}</text>
  <line x1="280" y1="372" x2="520" y2="372" stroke="#C5A15B" stroke-width="1.5"/>
  <text x="400" y="406" text-anchor="middle" font-family="Arial, sans-serif" font-size="16" letter-spacing="4" fill="#C5A15B">{$safeSub}</text>
  <text x="400" y="510" text-anchor="middle" font-family="Arial, sans-serif" font-size="13" letter-spacing="2" fill="#F8F6EF" fill-opacity="0.65">PANYEPPEN HERITAGE STORE</text>
</svg>
SVG;

        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    public static function generateProductImage(string $slug, string $name, string $badge, int $variant = 1): string
    {
        $path = "products/{$slug}-{$variant}.svg";
        $safeName = htmlspecialchars(mb_strimwidth($name, 0, 30, '...'), ENT_XML1, 'UTF-8');
        $safeBadge = htmlspecialchars(mb_strtoupper($badge), ENT_XML1, 'UTF-8');

        $palettes = [
            1 => ['#F8F6EF', '#123B2A', '#1B513B', '#C5A15B'],
            2 => ['#123B2A', '#F8F6EF', '#C5A15B', '#E6D6AE'],
            3 => ['#EFECE2', '#1B513B', '#123B2A', '#B89146'],
        ];
        [$bg, $fg, $accentBg, $gold] = $palettes[$variant] ?? $palettes[1];

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 800" width="800" height="800">
  <defs>
    <pattern id="islamic-{$variant}" width="80" height="80" patternUnits="userSpaceOnUse">
      <circle cx="40" cy="40" r="24" fill="none" stroke="{$gold}" stroke-opacity="0.16" stroke-width="1"/>
      <path d="M40 8 L72 40 L40 72 L8 40 Z" fill="none" stroke="{$gold}" stroke-opacity="0.12" stroke-width="1"/>
    </pattern>
  </defs>
  <rect width="800" height="800" fill="{$bg}"/>
  <rect width="800" height="800" fill="url(#islamic-{$variant})"/>
  <rect x="36" y="36" width="728" height="728" rx="24" fill="none" stroke="{$gold}" stroke-opacity="0.55" stroke-width="2"/>
  <g transform="translate(400, 340)">
    <rect x="-150" y="-150" width="300" height="300" rx="28" fill="{$accentBg}" stroke="{$gold}" stroke-width="3"/>
    <circle cx="0" cy="-25" r="56" fill="none" stroke="{$gold}" stroke-width="2.5"/>
    <path d="M0 -65 L14 -32 L50 -32 L21 -10 L32 24 L0 4 L-32 24 L-21 -10 L-50 -32 L-14 -32 Z" fill="{$gold}" fill-opacity="0.22" stroke="{$gold}" stroke-width="2"/>
    <text x="0" y="72" text-anchor="middle" font-family="Georgia, serif" font-size="24" font-weight="bold" fill="#F8F6EF">1826 - 2026</text>
    <text x="0" y="102" text-anchor="middle" font-family="Arial, sans-serif" font-size="13" letter-spacing="3" fill="{$gold}">2 ABAD PANYEPPEN</text>
  </g>
  <rect x="260" y="545" width="280" height="34" rx="17" fill="{$gold}" fill-opacity="0.18" stroke="{$gold}" stroke-width="1"/>
  <text x="400" y="567" text-anchor="middle" font-family="Arial, sans-serif" font-size="13" font-weight="bold" letter-spacing="2" fill="{$fg}">{$safeBadge}</text>
  <text x="400" y="632" text-anchor="middle" font-family="Georgia, serif" font-size="30" font-weight="bold" fill="{$fg}">{$safeName}</text>
  <text x="400" y="672" text-anchor="middle" font-family="Arial, sans-serif" font-size="14" letter-spacing="2.5" fill="{$fg}" fill-opacity="0.7">OFFICIAL HERITAGE COLLECTION</text>
</svg>
SVG;

        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    public static function generateQrisImage(): string
    {
        $path = 'payment/qris-panyeppen.svg';
        $payload = '00020101021126610014COM.GO-JEK.WWW01189360091400002002000210ID202602000303UME51440014ID.CO.QRIS.WWW0215ID10260002002000303UME5204599953033605802ID5924PANYEPPEN HERITAGE STORE6009PAMEKASAN6105693516304A1B2';

        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel' => QRCode::ECC_M,
            'outputBase64' => false,
            'svgViewBoxSize' => 300,
        ]);

        $qrSvg = (new QRCode($options))->render($payload);
        Storage::disk('public')->put($path, $qrSvg);

        return $path;
    }

    public static function generatePaymentProofImage(
        string $directory,
        string $filename,
        string $title,
        string $subtitle,
        string $amountText,
        string $reference,
        string $dateText
    ): string {
        $path = trim($directory, '/').'/'.$filename;
        $safeTitle = htmlspecialchars($title, ENT_XML1, 'UTF-8');
        $safeSub = htmlspecialchars($subtitle, ENT_XML1, 'UTF-8');
        $safeAmount = htmlspecialchars($amountText, ENT_XML1, 'UTF-8');
        $safeRef = htmlspecialchars($reference, ENT_XML1, 'UTF-8');
        $safeDate = htmlspecialchars($dateText, ENT_XML1, 'UTF-8');

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 820" width="600" height="820">
  <rect width="600" height="820" fill="#F4F6F4"/>
  <rect x="40" y="40" width="520" height="740" rx="18" fill="#FFFFFF" stroke="#D7E0D9" stroke-width="2"/>
  <rect x="40" y="40" width="520" height="120" rx="18" fill="#13462E"/>
  <rect x="40" y="130" width="520" height="30" fill="#13462E"/>
  <circle cx="300" cy="160" r="34" fill="#C9A24D" stroke="#FFFFFF" stroke-width="4"/>
  <path d="M286 160 L296 170 L316 150" fill="none" stroke="#FFFFFF" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="300" y="92" text-anchor="middle" font-family="Arial, sans-serif" font-size="22" font-weight="bold" fill="#FFFFFF">{$safeTitle}</text>
  <text x="300" y="120" text-anchor="middle" font-family="Arial, sans-serif" font-size="13" fill="#E6D6AE">TRANSAKSI BERHASIL</text>
  <text x="300" y="232" text-anchor="middle" font-family="Arial, sans-serif" font-size="14" fill="#6B7280">{$safeSub}</text>
  <text x="300" y="282" text-anchor="middle" font-family="Georgia, serif" font-size="36" font-weight="bold" fill="#13462E">{$safeAmount}</text>
  <line x1="80" y1="322" x2="520" y2="322" stroke="#E5E7EB" stroke-dasharray="6 6" stroke-width="2"/>
  <text x="80" y="370" font-family="Arial, sans-serif" font-size="14" fill="#6B7280">Nomor Referensi</text>
  <text x="520" y="370" text-anchor="end" font-family="monospace" font-size="14" font-weight="bold" fill="#111827">{$safeRef}</text>
  <text x="80" y="420" font-family="Arial, sans-serif" font-size="14" fill="#6B7280">Tanggal &amp; Waktu</text>
  <text x="520" y="420" text-anchor="end" font-family="Arial, sans-serif" font-size="14" font-weight="bold" fill="#111827">{$safeDate}</text>
  <text x="80" y="470" font-family="Arial, sans-serif" font-size="14" fill="#6B7280">Penerima</text>
  <text x="520" y="470" text-anchor="end" font-family="Arial, sans-serif" font-size="14" font-weight="bold" fill="#111827">Panyeppen Heritage Store</text>
  <text x="80" y="520" font-family="Arial, sans-serif" font-size="14" fill="#6B7280">Status</text>
  <text x="520" y="520" text-anchor="end" font-family="Arial, sans-serif" font-size="14" font-weight="bold" fill="#059669">TERKIRIM / VALID</text>
  <line x1="80" y1="565" x2="520" y2="565" stroke="#E5E7EB" stroke-width="1.5"/>
  <rect x="80" y="600" width="440" height="90" rx="10" fill="#F8F6EF" stroke="#E6D6AE"/>
  <text x="300" y="638" text-anchor="middle" font-family="Arial, sans-serif" font-size="13" font-weight="bold" fill="#13462E">DOKUMEN SIMULASI BUKTI PEMBAYARAN</text>
  <text x="300" y="664" text-anchor="middle" font-family="Arial, sans-serif" font-size="12" fill="#6B7280">Milad 2 Abad PP. Miftahul Ulum Panyeppen (1826 - 2026)</text>
  <text x="300" y="742" text-anchor="middle" font-family="Arial, sans-serif" font-size="11" fill="#9CA3AF">Generated automatically by HeritageAssetGenerator</text>
</svg>
SVG;

        Storage::disk('local')->put($path, $svg);

        return $path;
    }
}
