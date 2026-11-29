<?php

namespace App\Console\Commands;

use App\Models\SanPham;
use Illuminate\Console\Command;

class RoundPrices extends Command
{
    protected $signature = 'watchshop:round-prices {--dry-run : Chỉ xem trước, không ghi vào cơ sở dữ liệu}';

    protected $description = 'Làm tròn giá bán sản phẩm về nghìn đồng chẵn (ví dụ 900.311 đ -> 900.000 đ)';

    /**
     * Làm tròn giá bán của mọi sản phẩm về bội số 1.000đ gần nhất.
     */
    public function handle(): int
    {
        $daSua = 0;

        SanPham::query()->orderBy('id')->each(function (SanPham $sanpham) use (&$daSua): void {
            $giaCu = (float) $sanpham->dongia;
            $giaMoi = round($giaCu / 1000) * 1000;

            if ($giaMoi === $giaCu || $giaCu <= 0) {
                return;
            }

            $this->line("{$sanpham->tensanpham}: ".number_format($giaCu, 0, ',', '.').' đ -> '.number_format($giaMoi, 0, ',', '.').' đ');

            if (! $this->option('dry-run')) {
                $sanpham->update(['dongia' => $giaMoi]);
            }

            $daSua++;
        });

        $this->info($this->option('dry-run')
            ? "Có {$daSua} sản phẩm sẽ được làm tròn giá (chưa ghi)."
            : "Đã làm tròn giá cho {$daSua} sản phẩm.");

        return self::SUCCESS;
    }
}
