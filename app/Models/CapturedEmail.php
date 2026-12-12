<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CapturedEmail extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'sender_address',
        'subject',
        'message_content',
        'imap_uid',
        'imap_account',
        'imap_folder',
        'imap_uidvalidity',
        'message_id',
        'received_at',
        'is_read',
        'is_starred',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'is_read' => 'boolean',
        'is_starred' => 'boolean',
    ];

    public function scopeVisibleTo(\Illuminate\Database\Eloquent\Builder $query, User $viewer): void
    {
        if (in_array($viewer->role, ['superadmin', 'admin'], true)) {
            return;
        }

        $viewerPartner = Partner::query()
            ->select(['id', 'partner_role', 'business_id'])
            ->where('user_id', $viewer->id)
            ->first();

        $allowedUserIds = [$viewer->id];

        if ($viewerPartner) {
            $parentRoles = app(\App\Services\MainAccountMode::class)->teamParentRoles();

            if (in_array($viewerPartner->effectiveRole(), $parentRoles, true)) {
                // Direct children (Household workers, Business Owners under Mitra, or Commercial workers under Business Owner)
                $directChildUserIds = Partner::query()
                    ->whereNotNull('user_id')
                    ->where('mitra_parent_id', $viewerPartner->id)
                    ->whereIn('partner_role', [Partner::ROLE_WORKER, Partner::ROLE_BUSINESS_OWNER])
                    ->pluck('user_id')
                    ->all();

                $allowedUserIds = array_merge($allowedUserIds, $directChildUserIds);

                // Business Owner: also include all workers linked to their business_id / owned businesses
                if ($viewerPartner->isBusinessOwner()) {
                    $bizIds = Business::query()
                        ->where('owner_partner_id', $viewerPartner->id)
                        ->pluck('id')
                        ->all();

                    if ($viewerPartner->business_id) {
                        $bizIds[] = $viewerPartner->business_id;
                    }

                    $bizIds = array_values(array_unique(array_filter($bizIds)));
                    if (! empty($bizIds)) {
                        $bizWorkerUserIds = Partner::query()
                            ->whereNotNull('user_id')
                            ->whereIn('business_id', $bizIds)
                            ->pluck('user_id')
                            ->all();
                        $allowedUserIds = array_merge($allowedUserIds, $bizWorkerUserIds);
                    }
                }

                // Mitra: also include all Business Owners and Commercial workers under businesses managed by this Mitra
                if ($viewerPartner->isMitra()) {
                    $managedBizIds = Business::query()
                        ->where('mitra_partner_id', $viewerPartner->id)
                        ->pluck('id')
                        ->all();

                    if (! empty($managedBizIds)) {
                        $commercialUserIds = Partner::query()
                            ->whereNotNull('user_id')
                            ->whereIn('business_id', $managedBizIds)
                            ->pluck('user_id')
                            ->all();
                        $allowedUserIds = array_merge($allowedUserIds, $commercialUserIds);
                    }
                }
            }
        }

        $query->whereIn('user_id', array_values(array_unique($allowedUserIds)));
    }

    public function getSanitizedContentAttribute()
    {
        if (!$this->message_content) {
            return '';
        }
        
        try {
            // Pastikan string adalah UTF-8 yang valid
            $content = mb_convert_encoding($this->message_content, 'UTF-8', 'UTF-8');

            // Batasi ukuran sebelum regex untuk mencegah ReDoS / memory exhaustion
            $wasTruncated = false;
            if (strlen($content) > 500000) {
                $content = substr($content, 0, 500000);
                $wasTruncated = true;
            }

            // Hapus tag script, javascript: URI, dan data:image URI sebagai lapisan pertahanan ekstra (defense-in-depth)
            // Walaupun iframe sandbox sudah memblokir eksekusi JS.
            $content = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $content);
            $content = preg_replace('/\b(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1=$2#$2', $content);
            $content = preg_replace('/\bsrc\s*=\s*(["\'])\s*data:image\/[^"\']*\1/i', 'src=$1#$1', $content);

            if ($wasTruncated) {
                $content .= '<p><em>[Pesan terpotong karena ukuran terlalu besar]</em></p>';
            }

            // Cek apakah email hanya berisi teks murni tanpa tag HTML sama sekali
            if (strip_tags($content) === $content) {
                $content = '<div style="font-family: sans-serif; font-size: 14px; white-space: pre-wrap; word-wrap: break-word; padding: 16px; color: #333;">' . htmlspecialchars($content) . '</div>';
            }

            // Injeksi tag <base target="_blank"> agar link terbuka di tab baru, bukan terjebak di dalam iframe
            // (CSP pemblokir gambar telah dihapus sesuai permintaan agar desain email tetap utuh dan rapi)
            $headTags = '<base target="_blank">';
            
            if (stripos($content, '<head>') !== false) {
                $content = preg_replace('/<head>/i', '<head>' . $headTags, $content, 1);
            } else if (stripos($content, '<html>') !== false) {
                $content = preg_replace('/<html>/i', '<html><head>' . $headTags . '</head>', $content, 1);
            } else {
                $content = '<head>' . $headTags . '</head>' . $content;
            }

            return $content;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Email content formatting failed: " . $e->getMessage());
            $safeContent = mb_convert_encoding($this->message_content, 'UTF-8', 'UTF-8');
            return '<div style="padding: 16px;">' . nl2br(htmlentities(strip_tags($safeContent))) . '</div>';
        }
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
