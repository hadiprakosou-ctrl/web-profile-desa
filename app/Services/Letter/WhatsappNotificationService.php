<?php

namespace App\Services\Letter;

use App\Enums\LetterApplicationStatus;
use App\Models\LetterApplication;
use App\Models\VillageProfile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsappNotificationService
{
    public function composeMessage(LetterApplication $application): string
    {
        $application->loadMissing('letterType');
        $village = VillageProfile::current();
        $officeName = $village?->official_name ?? 'Pemerintah Desa Satriamekar';
        $letterName = $application->letterType?->name ?? 'Surat Keterangan';

        return match ($application->status) {
            LetterApplicationStatus::Submitted => implode("\n", [
                "Yth. {$application->applicant_name},",
                "Pengajuan *{$letterName}* ({$application->registration_number}) di *{$officeName}* telah kami terima.",
                'Petugas akan memeriksa pengajuan Anda dan menghubungi melalui WhatsApp setelah surat disetujui dan siap diambil.',
            ]),
            LetterApplicationStatus::RevisionRequested => implode("\n", array_filter([
                "Yth. {$application->applicant_name},",
                "Pengajuan *{$letterName}* ({$application->registration_number}) di *{$officeName}* memerlukan perbaikan atau kelengkapan berkas.",
                filled($application->admin_note) ? 'Catatan perbaikan: '.trim((string) $application->admin_note) : null,
                'Silakan kirimkan perbaikan berkas atau konfirmasi ke petugas pelayanan desa agar proses dapat dilanjutkan.',
            ])),
            LetterApplicationStatus::Approved, LetterApplicationStatus::ReadyForPickup, LetterApplicationStatus::Completed => implode("\n", array_filter([
                "Yth. {$application->applicant_name},",
                "Pengajuan *{$letterName}* Anda ({$application->registration_number}) telah *DISETUJUI* oleh *{$officeName}*.",
                $application->official_letter_number ? "Nomor Surat: *{$application->official_letter_number}*" : null,
                "Silakan datang ke Kantor {$officeName} pada jam pelayanan dengan membawa KTP asli untuk mengambil surat Anda.",
                filled($application->admin_note) ? 'Catatan petugas: '.trim((string) $application->admin_note) : null,
            ])),
            LetterApplicationStatus::Rejected => implode("\n", [
                "Yth. {$application->applicant_name},",
                "Mohon maaf, pengajuan *{$letterName}* ({$application->registration_number}) belum dapat disetujui oleh *{$officeName}*.",
                'Alasan penolakan: '.($application->rejection_reason ?: 'Tidak memenuhi ketentuan verifikasi desa.'),
            ]),
            default => implode("\n", [
                "Yth. {$application->applicant_name},",
                "Pembaruan pengajuan *{$letterName}* ({$application->registration_number}) dari *{$officeName}*: *{$application->status->label()}*.",
            ]),
        };
    }

    /**
     * @return array{driver: string, status: string, message: string, wa_url: ?string}
     */
    public function dispatchOrPrepare(LetterApplication $application): array
    {
        $message = $this->composeMessage($application);
        $waUrl = $application->whatsappHref($message);
        $driver = (string) config('desa.letters.whatsapp_driver', 'manual_link');
        $endpoint = trim((string) config('desa.letters.whatsapp_endpoint', ''));
        $token = trim((string) config('desa.letters.whatsapp_token', ''));

        if ($driver === 'webhook_gateway' && $endpoint !== '' && $token !== '') {
            try {
                $response = Http::timeout((int) config('desa.letters.whatsapp_timeout', 10))
                    ->withToken($token)
                    ->acceptJson()
                    ->post($endpoint, [
                        'to' => $application->whatsapp_number,
                        'message' => $message,
                        'registration_number' => $application->registration_number,
                        'status' => $application->status->value,
                    ]);

                if ($response->successful()) {
                    $application->update([
                        'wa_notification_status' => 'sent_gateway',
                        'wa_notified_at' => now(),
                    ]);

                    return [
                        'driver' => 'webhook_gateway',
                        'status' => 'sent_gateway',
                        'message' => $message,
                        'wa_url' => $waUrl,
                    ];
                }

                Log::warning('Pengiriman WhatsApp gateway mengembalikan status gagal.', [
                    'registration_number' => $application->registration_number,
                    'http_status' => $response->status(),
                ]);
            } catch (Throwable $e) {
                Log::warning('Pengiriman WhatsApp gateway gagal: '.$e->getMessage(), [
                    'registration_number' => $application->registration_number,
                ]);
            }

            $application->update(['wa_notification_status' => 'failed']);

            return [
                'driver' => 'webhook_gateway',
                'status' => 'failed',
                'message' => $message,
                'wa_url' => $waUrl,
            ];
        }

        return [
            'driver' => 'manual_link',
            'status' => 'ready_manual',
            'message' => $message,
            'wa_url' => $waUrl,
        ];
    }
}
