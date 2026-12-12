<?php

namespace App\Mcp\Tools;

use App\Services\WhatsAppNotificationService;

class SendWaTool extends BaseTool
{
    public function getName(): string
    {
        return 'send_wa';
    }

    public function getDescription(): string
    {
        return 'Kirim pesan teks WhatsApp instan ke nomor HP (otomatis diubah ke kode negara).';
    }

    public function getParameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'phone' => ['type' => 'string', 'description' => 'Nomor HP tujuan (misal: 089536...)'],
                'message' => ['type' => 'string', 'description' => 'Isi pesan teks yang ingin dikirimkan']
            ],
            'required' => ['phone', 'message']
        ];
    }

    public function getRequiredPermission(): string
    {
        return 'mcp.critical';
    }

    public function execute(array $args, array $client)
    {
        $phone = $args['phone'] ?? null;
        $message = $args['message'] ?? null;

        if (!$phone || !$message) {
            throw new \Exception("Parameter phone dan message wajib diisi.");
        }

        $waService = app(WhatsAppNotificationService::class);
        $response = $waService->sendMessage($phone, $message);

        $isSuccess = ($response['status'] ?? null) === 'success';

        return [
            'status' => $isSuccess ? 'success' : ($response['status'] ?? 'error'),
            'message' => $isSuccess
                ? 'Pesan WA berhasil dikirim'
                : ($response['message'] ?? 'Gagal mengirim pesan WA'),
            'gateway_response' => $response,
        ];
    }
}
