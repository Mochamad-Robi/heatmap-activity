<?php

namespace App\Support;

use RuntimeException;

/**
 * Captcha gambar lokal (tanpa layanan eksternal). Butuh ekstensi PHP "gd".
 * Kode disimpan di session sebagai hash, berlaku 5 menit, dan hanya bisa dipakai sekali.
 */
class Captcha
{
    private const CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O, 1/I
    private const LENGTH = 5;
    private const TTL_SECONDS = 300;
    private const SESSION_KEY = 'login_captcha';

    public static function generate(): string
    {
        $code = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
        }

        session()->put(self::SESSION_KEY, [
            'hash' => self::hash($code),
            'expires_at' => time() + self::TTL_SECONDS,
        ]);

        return $code;
    }

    /** Cek input lalu hapus kode dari session (sekali pakai). */
    public static function check(?string $input): bool
    {
        $data = session()->pull(self::SESSION_KEY);

        if (! is_array($data) || time() > ($data['expires_at'] ?? 0)) {
            return false;
        }

        return hash_equals($data['hash'], self::hash(strtoupper(trim((string) $input))));
    }

    public static function png(string $code): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('Ekstensi PHP "gd" belum aktif. Aktifkan lewat Laragon: Menu → PHP → Extensions → gd.');
        }

        // Gambar kecil dulu, lalu diperbesar agar huruf sedikit buram dan sulit dibaca bot.
        $small = imagecreatetruecolor(100, 26);
        imagefilledrectangle($small, 0, 0, 100, 26, imagecolorallocate($small, 248, 250, 252));

        foreach (str_split($code) as $i => $char) {
            $color = imagecolorallocate($small, random_int(20, 110), random_int(20, 110), random_int(20, 110));
            imagestring($small, 5, 8 + $i * 18 + random_int(-2, 2), random_int(2, 9), $char, $color);
        }

        $width = 200;
        $height = 52;
        $image = imagecreatetruecolor($width, $height);
        imagecopyresampled($image, $small, 0, 0, 0, 0, $width, $height, 100, 26);

        for ($i = 0; $i < 6; $i++) {
            $line = imagecolorallocate($image, random_int(120, 200), random_int(120, 200), random_int(120, 200));
            imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $line);
        }
        for ($i = 0; $i < 350; $i++) {
            $dot = imagecolorallocate($image, random_int(100, 220), random_int(100, 220), random_int(100, 220));
            imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), $dot);
        }

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();

        imagedestroy($small);
        imagedestroy($image);

        return $png;
    }

    private static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}