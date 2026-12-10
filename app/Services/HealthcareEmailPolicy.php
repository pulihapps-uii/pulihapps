<?php

namespace App\Services;

class HealthcareEmailPolicy
{
    /**
     * BR-01 & FR-01: Validasi ketat email Akun Google layanan kesehatan.
     * Menolak seluruh domain email umum (@gmail.com, @yahoo.com, dll.).
     *
     * @return array{ok: bool, email?: string, domain?: string, title?: string, message?: string}
     */
    public function validate(string $rawEmail): array
    {
        $email = mb_strtolower(trim($rawEmail));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok' => false,
                'title' => 'Format alamat email tidak valid',
                'message' => 'Masukkan alamat email Akun Google yang benar.',
            ];
        }

        // Mode daftar email khusus: jika ADMIN_ALLOWED_EMAILS diisi, HANYA email tersebut yang diizinkan
        $allowedEmails = config('pulih.allowed_admin_emails', []);
        if (! empty($allowedEmails)) {
            if (in_array($email, $allowedEmails, true)) {
                return [
                    'ok' => true,
                    'email' => $email,
                    'domain' => substr(strrchr($email, '@') ?: '', 1),
                ];
            }

            return [
                'ok' => false,
                'title' => 'Akses Ditolak — Akun Google Tidak Terdaftar sebagai Admin',
                'message' => "Akun Google \"{$email}\" tidak memiliki izin akses Panel Administrasi. Hanya akun resmi admin yang terdaftar (".implode(', ', $allowedEmails).') yang diperbolehkan masuk.',
            ];
        }

        $domain = substr(strrchr($email, '@') ?: '', 1);
        $blocked = config('pulih.blocked_public_domains', []);

        if (in_array($domain, $blocked, true)) {
            return [
                'ok' => false,
                'title' => 'Akses Ditolak — Email Pribadi/Umum Tidak Diizinkan',
                'message' => "Akun Google \"{$email}\" menggunakan domain email umum (@{$domain}). Sesuai aturan keamanan layanan kesehatan (BR-01), hanya email resmi fasilitas kesehatan (misalnya @puskesmassukamaju.go.id atau @dinkes.go.id) yang diperbolehkan masuk.",
            ];
        }

        $allowed = array_map('mb_strtolower', config('pulih.allowed_admin_domains', []));
        $isWhitelisted = in_array($domain, $allowed, true);
        $isOfficialHealthDomain = (bool) preg_match('/\.(go\.id|kesehatan\.id|ac\.id)$/', $domain)
            || (bool) preg_match('/(puskesmas|dinkes|kemkes|rsud|klinik|faskes|kesehatan)/', $domain);

        if (! $isWhitelisted && ! $isOfficialHealthDomain) {
            return [
                'ok' => false,
                'title' => 'Domain Email Belum Terdaftar sebagai Faskes Resmi',
                'message' => "Domain @{$domain} tidak termasuk domain resmi layanan kesehatan. Gunakan Akun Google dengan domain resmi fasilitas kesehatan.",
            ];
        }

        return [
            'ok' => true,
            'email' => $email,
            'domain' => $domain,
        ];
    }
}
