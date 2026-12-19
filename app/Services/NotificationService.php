<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\PendaftaranSkripsi;
use App\Models\PendaftaranMetodologi;
use App\Models\ReviewerAssignment;
use App\Models\User;

class NotificationService
{
    public static function send(int $userId, array $data): void
    {
        Notification::create([
            'user_id'  => $userId,
            'type'     => $data['type'] ?? 'info',
            'title'    => $data['title'],
            'message'  => $data['message'],
            'link'     => $data['link'] ?? null,
            'data'     => isset($data['data']) ? json_encode($data['data']) : null,
            'is_read'  => false,
        ]);
    }

    public static function sendToAdmins(array $data): void
    {
        $admins = User::whereHas('role', fn($q) => $q->where('role', 'admin'))->get();
        foreach ($admins as $admin) {
            self::send($admin->id, $data);
        }
    }

    public static function isGdrive($pendaftaran): bool
    {
        return $pendaftaran->dokumen->whereNotNull('link_url')->where('link_url', '!=', '')->count() > 0;
    }

    /* ============================================================
     * PENDAFTARAN BARU
     * ============================================================ */
    public static function newSkripsi(PendaftaranSkripsi $p): void
    {
        $nama = $p->mahasiswa->user->name ?? 'Mahasiswa';
        $npm  = $p->mahasiswa->npm ?? '-';

        // ke mahasiswa
        self::send($p->mahasiswa->user_id, [
            'type'    => 'pendaftaran_skripsi',
            'title'   => 'Pendaftaran Skripsi Berhasil Dikirim',
            'message' => 'Pendaftaran sidang skripsi Anda telah terkirim dan menunggu review.',
            'link'    => route('mahasiswa.show-skripsi', $p->id),
        ]);

        // ke admin
        self::sendToAdmins([
            'type'    => 'pendaftaran_skripsi_baru',
            'title'   => 'Pendaftaran Skripsi Baru',
            'message' => "Mahasiswa {$nama} ({$npm}) telah mendaftar sidang skripsi.",
            'link'    => route('admin.pendaftaran.skripsi.show', $p->id),
            'data'    => ['npm' => $npm, 'nama' => $nama],
        ]);
    }

    public static function newMetodologi(PendaftaranMetodologi $p): void
    {
        $nama = $p->mahasiswa->user->name ?? 'Mahasiswa';
        $npm  = $p->mahasiswa->npm ?? '-';

        self::send($p->mahasiswa->user_id, [
            'type'    => 'pendaftaran_metodologi',
            'title'   => 'Pendaftaran Metodologi Berhasil Dikirim',
            'message' => 'Pendaftaran ujian metodologi Anda telah terkirim dan menunggu review.',
            'link'    => route('mahasiswa.show-metodologi', $p->id),
        ]);

        self::sendToAdmins([
            'type'    => 'pendaftaran_metodologi_baru',
            'title'   => 'Pendaftaran Metodologi Baru',
            'message' => "Mahasiswa {$nama} ({$npm}) telah mendaftar ujian metodologi.",
            'link'    => route('admin.pendaftaran.metodologi.show', $p->id),
            'data'    => ['npm' => $npm, 'nama' => $nama],
        ]);
    }

    /* ============================================================
     * ASSIGN REVIEWER
     * ============================================================ */
    public static function reviewerAssigned(ReviewerAssignment $assignment, $pendaftaran, string $type): void
    {
        $reviewerId = $assignment->reviewer_id;
        $mahasiswa  = $pendaftaran->mahasiswa;
        $nama       = $mahasiswa->user->name ?? 'Mahasiswa';
        $npm        = $mahasiswa->npm ?? '-';
        $isGdrive   = $type === 'skripsi' ? self::isGdrive($pendaftaran) : false;

        $reviewLink = $type === 'skripsi'
            ? ($isGdrive ? route('reviewer.skripsi-gdrive.review', $pendaftaran->id) : route('reviewer.skripsi.review', $pendaftaran->id))
            : route('reviewer.metodologi.review', $pendaftaran->id);

        // ke reviewer
        self::send($reviewerId, [
            'type'    => 'tugas_review',
            'title'   => 'Tugas Review Baru',
            'message' => "Anda ditugaskan mereview pendaftaran {$type} mahasiswa {$nama} ({$npm}).",
            'link'    => $reviewLink,
        ]);

        // ke mahasiswa
        $showLink = $type === 'skripsi'
            ? route('mahasiswa.show-skripsi', $pendaftaran->id)
            : route('mahasiswa.show-metodologi', $pendaftaran->id);

        self::send($mahasiswa->user_id, [
            'type'    => 'sedang_direview',
            'title'   => 'Pendaftaran Sedang Direview',
            'message' => "Pendaftaran {$type} Anda sedang direview oleh reviewer.",
            'link'    => $showLink,
        ]);
    }

    /* ============================================================
     * HASIL REVIEW (approved / revision / rejected)
     * ============================================================ */
    public static function reviewResult($pendaftaran, string $type): void
    {
        $status    = $pendaftaran->status;
        $mahasiswa = $pendaftaran->mahasiswa;
        $userId    = $mahasiswa->user_id;
        $isGdrive  = $type === 'skripsi' ? self::isGdrive($pendaftaran) : false;

        if ($status === 'approved') {
            $title   = "Pendaftaran {$type} Disetujui";
            $message = "Selamat! Pendaftaran {$type} Anda telah disetujui. Silakan menunggu jadwal dari admin.";
            $link    = $type === 'skripsi'
                ? route('mahasiswa.show-skripsi', $pendaftaran->id)
                : route('mahasiswa.show-metodologi', $pendaftaran->id);
            $typeNotif = 'approved';
        } elseif ($status === 'revision') {
            $title   = "Perlu Revisi Dokumen {$type}";
            $message = "Reviewer meminta perbaikan dokumen. Silakan " .
                ($isGdrive ? 'perbarui link Google Drive' : 'upload ulang dokumen') .
                ' yang ditandai revisi.';
            $link    = $type === 'skripsi'
                ? ($isGdrive ? route('mahasiswa.skripsi-gdrive.edit', $pendaftaran->id) : route('mahasiswa.edit-skripsi', $pendaftaran->id))
                : route('mahasiswa.daftar-metodologi');
            $typeNotif = 'revision';
        } else {
            $title   = "Pendaftaran {$type} Ditolak";
            $message = "Pendaftaran {$type} Anda ditolak. Silakan cek catatan reviewer.";
            $link    = $type === 'skripsi'
                ? route('mahasiswa.show-skripsi', $pendaftaran->id)
                : route('mahasiswa.show-metodologi', $pendaftaran->id);
            $typeNotif = 'rejected';
        }

        self::send($userId, [
            'type'    => $typeNotif,
            'title'   => $title,
            'message' => $message,
            'link'    => $link,
        ]);
    }

    /* ============================================================
     * REVISI DIKIRIM ULANG MAHASISWA
     * ============================================================ */
    public static function revisionSubmitted($pendaftaran, string $type): void
    {
        $reviewerId = $pendaftaran->reviewer_id;
        $nama       = $pendaftaran->mahasiswa->user->name ?? '';
        $npm        = $pendaftaran->mahasiswa->npm ?? '';
        $isGdrive   = $type === 'skripsi' ? self::isGdrive($pendaftaran) : false;

        $reviewLink = $type === 'skripsi'
            ? ($isGdrive ? route('reviewer.skripsi-gdrive.review', $pendaftaran->id) : route('reviewer.skripsi.review', $pendaftaran->id))
            : route('reviewer.metodologi.review', $pendaftaran->id);

        $payload = [
            'type'    => 'revisi_dikirim',
            'title'   => "Revisi {$type} Dikirim",
            'message' => "Mahasiswa {$nama} ({$npm}) telah mengirim revisi dokumen {$type}. Mohon review kembali.",
            'link'    => $reviewLink,
        ];

        if ($reviewerId) {
            self::send($reviewerId, $payload);
        } else {
            self::sendToAdmins($payload);
        }
    }
}
