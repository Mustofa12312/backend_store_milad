<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * QRIS payloads follow EMV MPM: a flat list of tag (2 digits) + length (2 digits) + value,
 * closed by tag 63 holding a CRC16-CCITT checksum.
 */
class Qris
{
    private const TAG_INITIATION = '01';

    private const TAG_AMOUNT = '54';

    private const TAG_CRC = '63';

    /** Tip and convenience fee tags. They would let the paid amount differ from the invoice. */
    private const TAGS_FEE = ['55', '56', '57'];

    /**
     * @return array<string, string> tag => value
     *
     * @throws InvalidArgumentException with a message that can be shown to the admin
     */
    public static function parseStatic(string $payload): array
    {
        $tags = self::parse($payload);

        if (strtoupper($tags[self::TAG_CRC] ?? '') !== self::crc(substr($payload, 0, -4))) {
            throw new InvalidArgumentException('Checksum QRIS tidak cocok. Kode mungkin terpotong atau salah salin.');
        }

        $merchantAccounts = array_filter(
            array_keys($tags),
            fn ($tag) => (int) $tag >= 26 && (int) $tag <= 51
        );

        if (($tags['00'] ?? '') !== '01' || ($tags['53'] ?? '') !== '360' || ($tags['58'] ?? '') !== 'ID' || ! $merchantAccounts) {
            throw new InvalidArgumentException('Kode QR ini bukan QRIS merchant Indonesia.');
        }

        if (($tags[self::TAG_INITIATION] ?? '11') === '12' || isset($tags[self::TAG_AMOUNT])) {
            throw new InvalidArgumentException('Ini QRIS dinamis yang hanya berlaku sekali. Gunakan QRIS statis (tanpa nominal) dari penyedia Anda.');
        }

        return $tags;
    }

    /** Turn a static QRIS into a dynamic one that carries the exact amount in rupiah. */
    public static function withAmount(string $staticPayload, int $amount): string
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal QRIS harus lebih besar dari 0.');
        }

        $tags = self::parseStatic($staticPayload);
        unset($tags[self::TAG_CRC]);
        foreach (self::TAGS_FEE as $tag) {
            unset($tags[$tag]);
        }

        $tags[self::TAG_INITIATION] = '12';
        $tags[self::TAG_AMOUNT] = (string) $amount;
        ksort($tags, SORT_STRING);

        $body = '';
        foreach ($tags as $tag => $value) {
            $body .= sprintf('%02d%02d%s', $tag, strlen($value), $value);
        }
        $body .= self::TAG_CRC.'04';

        return $body.self::crc($body);
    }

    /** @return array<string, string> */
    private static function parse(string $payload): array
    {
        $tags = [];
        $offset = 0;
        $total = strlen($payload);

        while ($offset < $total) {
            $header = substr($payload, $offset, 4);
            if (! preg_match('/^\d{4}$/', $header)) {
                throw new InvalidArgumentException('Kode QR ini bukan QRIS yang valid.');
            }

            $length = (int) substr($header, 2);
            $value = substr($payload, $offset + 4, $length);
            if (strlen($value) !== $length) {
                throw new InvalidArgumentException('Kode QRIS tidak lengkap atau terpotong.');
            }

            $tags[substr($header, 0, 2)] = $value;
            $offset += 4 + $length;
        }

        return $tags;
    }

    /** CRC16-CCITT (poly 0x1021, init 0xFFFF) as four uppercase hex digits. */
    private static function crc(string $data): string
    {
        $crc = 0xFFFF;
        foreach (str_split($data) as $char) {
            $crc ^= ord($char) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) & 0xFFFF : ($crc << 1) & 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
