<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $guarded = ['id'];

    public function getLocalizedDescriptionAttribute(): string
    {
        $description = (string) $this->description;

        if ($description === 'Admin berhasil login.') {
            return __('dashboard.activity_login');
        }

        if ($description === 'Admin berhasil logout.') {
            return __('dashboard.activity_logout');
        }

        if (preg_match('/^Status Banner "(.*)" diubah menjadi (Aktif|Draft)\.$/u', $description, $matches)) {
            return __('dashboard.activity_status_changed', [
                'item' => $matches[1],
                'status' => $matches[2] === 'Aktif'
                    ? __('common.active')
                    : __('common.draft'),
            ]);
        }

        if (preg_match('/^(Banner|Berita|Materi video|Tempat bimbel) "(.*)" berhasil (ditambahkan|diperbarui|dihapus)\.$/u', $description, $matches)) {
            $module = match ($matches[1]) {
                'Banner' => __('dashboard.activity_modules.banner'),
                'Berita' => __('dashboard.activity_modules.news'),
                'Materi video' => __('dashboard.activity_modules.video'),
                'Tempat bimbel' => __('dashboard.activity_modules.tutoring'),
            };
            $action = match ($matches[3]) {
                'ditambahkan' => 'created',
                'diperbarui' => 'updated',
                'dihapus' => 'deleted',
            };

            return __("dashboard.activity_{$action}", [
                'module' => $module,
                'item' => $matches[2],
            ]);
        }

        return $description;
    }
}
