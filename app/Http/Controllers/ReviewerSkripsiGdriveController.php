<?php

namespace App\Http\Controllers;

use App\Models\PendaftaranSkripsi;
use App\Models\ReviewDetail;
use App\Models\ReviewerAssignment;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ReviewerSkripsiGdriveController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!Auth::check()) return redirect()->route('login');
            $userRole = Auth::user()->role->role ?? null;
            if ($userRole !== 'reviewer') {
                abort(403, 'Unauthorized access. Anda tidak memiliki akses sebagai reviewer.');
            }
            return $next($request);
        });
    }

    /** Form review untuk pendaftaran yang dikirim via Google Drive */
    public function review($id)
    {
        $pendaftaran = PendaftaranSkripsi::with(['mahasiswa.user', 'dokumen', 'reviewDetails'])
            ->where('reviewer_id', Auth::id())
            ->findOrFail($id);

        // Update status assignment
        ReviewerAssignment::where('pendaftaran_id', $id)
            ->where('pendaftaran_type', 'skripsi')
            ->update([
                'status'     => 'in_progress',
                'started_at' => now(),
            ]);

        $reviewMap = [];
        foreach ($pendaftaran->reviewDetails as $review) {
            $reviewMap[$review->jenis_dokumen] = $review;
        }

        return view('reviewer.review-skripsi-gdrive', compact('pendaftaran', 'reviewMap'));
    }

    /** Submit review — logika sama dengan submitSkripsiReview, dipisah agar mandiri */
    public function submitReview(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'reviews' => 'required|array',
                'reviews.*.status' => 'required|in:valid,invalid,reupload',
                'reviews.*.komentar' => 'nullable|string',
                'overall_notes' => 'nullable|string',
            ]);

            $pendaftaran = PendaftaranSkripsi::findOrFail($id);

            // Validasi: invalid/reupload wajib komentar
            foreach ($request->reviews as $jenisDokumen => $review) {
                if (in_array($review['status'], ['invalid', 'reupload']) && empty($review['komentar'])) {
                    return redirect()->back()
                        ->with('error', 'Dokumen ' . ucfirst(str_replace('_', ' ', $jenisDokumen)) .
                            " membutuhkan komentar karena statusnya {$review['status']}.")
                        ->withInput();
                }
            }

            foreach ($request->reviews as $jenisDokumen => $review) {
                ReviewDetail::updateOrCreate(
                    [
                        'pendaftaran_id'   => $pendaftaran->id,
                        'pendaftaran_type' => PendaftaranSkripsi::class,
                        'jenis_dokumen'    => $jenisDokumen,
                        'reviewer_id'      => Auth::id(),
                    ],
                    [
                        'status'   => $review['status'],
                        'komentar' => $review['komentar'] ?? null,
                    ]
                );
            }

            if ($request->overall_notes) {
                $pendaftaran->update(['reviewer_notes' => $request->overall_notes]);
            }

            // Update status berdasarkan review
            $reviewDetails = $pendaftaran->reviewDetails;
            $hasReupload = $reviewDetails->contains('status', 'reupload');
            $hasInvalid  = $reviewDetails->contains('status', 'invalid');
            $allValid    = !$hasReupload && !$hasInvalid;

            if ($allValid) {
                $pendaftaran->update(['status' => 'approved']);
            } elseif ($hasReupload) {
                $pendaftaran->update(['status' => 'revision']);
            } else {
                $pendaftaran->update(['status' => 'rejected']);
            }

            NotificationService::reviewResult($pendaftaran, 'skripsi');

            // Update assignment
            ReviewerAssignment::updateOrCreate(
                [
                    'pendaftaran_id'   => $id,
                    'pendaftaran_type' => 'skripsi',
                ],
                [
                    'reviewer_id'  => Auth::id(),
                    'status'       => 'completed',
                    'completed_at' => now(),
                ]
            );

            $message = $pendaftaran->status == 'approved'
                ? '✅ Semua link dokumen valid. Pendaftaran disetujui untuk lanjut sidang.'
                : '📝 Review telah disimpan. Mahasiswa akan melakukan perbaikan.';

            return redirect()->route('reviewer.dashboard')->with('success', $message);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->withErrors($e->validator)->withInput();
        } catch (\Exception $e) {
            Log::error('Review GDrive submit error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }
}
