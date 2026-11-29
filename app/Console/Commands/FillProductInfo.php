<?php

namespace App\Console\Commands;

use App\Models\SanPham;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Bổ sung thông số kỹ thuật + mô tả còn thiếu cho sản phẩm.
 *
 * Nhận diện theo dòng sản phẩm (HydroConquest, Ocean Star, Iconic...)
 * rồi đến thương hiệu, cuối cùng là bộ thông số mặc định — để trang
 * chi tiết không còn hiện "Đang cập nhật". Mặc định chỉ điền trường
 * đang trống, không ghi đè dữ liệu admin đã nhập (trừ khi --force).
 */
class FillProductInfo extends Command
{
    protected $signature = 'watchshop:fill-product-info {--force : Ghi đè cả những trường đã có dữ liệu}';

    protected $description = 'Bổ sung chất liệu dây, mặt kính, độ chịu nước, phong cách và mô tả còn thiếu cho sản phẩm';

    /** @var array<int, array{keywords: array<int, string>, specs: array<string, string>, mota: string}> */
    private array $lineRules = [
        [
            'keywords' => ['hydroconquest'],
            'specs' => [
                'chatlieuday' => 'Thép không gỉ 316L',
                'matkinh' => 'Kính Sapphire chống phản chiếu',
                'dochieunuoc' => '300 mét (30 ATM)',
                'phongcach' => 'Thể thao sang trọng',
            ],
            'mota' => '{ten} thuộc dòng HydroConquest — mẫu đồng hồ lặn biểu tượng của Longines với vành bezel ceramic xoay một chiều, mặt số chải tia sang trọng và khả năng chống nước tới 300 mét. Vỏ và dây thép không gỉ 316L kết hợp kính sapphire chống phản chiếu mang lại độ bền vượt trội, phù hợp cả khi đi biển lẫn phối cùng trang phục công sở lịch lãm.',
        ],
        [
            'keywords' => ['ocean star'],
            'specs' => [
                'chatlieuday' => 'Thép không gỉ 316L',
                'matkinh' => 'Kính Sapphire chống phản chiếu',
                'dochieunuoc' => '200 mét (20 ATM)',
                'phongcach' => 'Thể thao',
            ],
            'mota' => '{ten} thuộc dòng Ocean Star của Mido — thiết kế lấy cảm hứng từ biển cả với khả năng chống nước 200 mét, kính sapphire chống phản chiếu và vỏ thép không gỉ 316L chắc chắn. Đây là lựa chọn lý tưởng cho quý ông yêu thích phong cách thể thao, khỏe khoắn nhưng vẫn giữ nét lịch lãm.',
        ],
        [
            'keywords' => ['iconic'],
            'specs' => [
                'chatlieuday' => 'Thép không gỉ 316L',
                'matkinh' => 'Kính khoáng cứng',
                'dochieunuoc' => '30 mét (3 ATM)',
                'phongcach' => 'Sang trọng',
            ],
            'mota' => '{ten} thuộc dòng Iconic Link của Daniel Wellington — thiết kế tối giản đặc trưng Thụy Điển với dây thép mắt xích sang trọng, mặt số thanh lịch và dễ phối đồ trong mọi hoàn cảnh, từ công sở đến dạo phố.',
        ],
        [
            'keywords' => ['dapper'],
            'specs' => [
                'chatlieuday' => 'Dây da thật',
                'matkinh' => 'Kính khoáng cứng',
                'dochieunuoc' => '30 mét (3 ATM)',
                'phongcach' => 'Sang trọng',
            ],
            'mota' => '{ten} thuộc dòng Dapper của Daniel Wellington — phong cách cổ điển thanh lịch với dây da thật mềm mại, mặt số tối giản và kim chỉ giờ tinh tế, là điểm nhấn hoàn hảo cho quý ông yêu thích sự lịch lãm.',
        ],
        [
            'keywords' => ['petite'],
            'specs' => [
                'chatlieuday' => 'Thép không gỉ dạng lưới',
                'matkinh' => 'Kính khoáng cứng',
                'dochieunuoc' => '30 mét (3 ATM)',
                'phongcach' => 'Thời trang',
            ],
            'mota' => '{ten} thuộc dòng Petite của Daniel Wellington — dây lưới thép không gỉ ôm tay mềm mại, mặt số tối giản tinh tế, dễ dàng kết hợp với mọi phong cách thời trang hằng ngày.',
        ],
    ];

    /** @var array<string, array<string, string>> */
    private array $brandSpecs = [
        'longines' => ['chatlieuday' => 'Thép không gỉ 316L', 'matkinh' => 'Kính Sapphire', 'dochieunuoc' => '30 mét (3 ATM)', 'phongcach' => 'Sang trọng'],
        'mido' => ['chatlieuday' => 'Thép không gỉ 316L', 'matkinh' => 'Kính Sapphire chống phản chiếu', 'dochieunuoc' => '100 mét (10 ATM)', 'phongcach' => 'Thể thao sang trọng'],
        'tissot' => ['chatlieuday' => 'Thép không gỉ 316L', 'matkinh' => 'Kính Sapphire', 'dochieunuoc' => '100 mét (10 ATM)', 'phongcach' => 'Sang trọng'],
        'omega' => ['chatlieuday' => 'Thép không gỉ 316L', 'matkinh' => 'Kính Sapphire', 'dochieunuoc' => '150 mét (15 ATM)', 'phongcach' => 'Sang trọng'],
        'seiko' => ['chatlieuday' => 'Thép không gỉ 316L', 'matkinh' => 'Kính Hardlex', 'dochieunuoc' => '100 mét (10 ATM)', 'phongcach' => 'Thể thao'],
        'orient' => ['chatlieuday' => 'Thép không gỉ 316L', 'matkinh' => 'Kính Sapphire', 'dochieunuoc' => '50 mét (5 ATM)', 'phongcach' => 'Sang trọng'],
        'citizen' => ['chatlieuday' => 'Thép không gỉ 316L', 'matkinh' => 'Kính khoáng cứng', 'dochieunuoc' => '100 mét (10 ATM)', 'phongcach' => 'Thể thao sang trọng'],
        'casio' => ['chatlieuday' => 'Dây nhựa cao cấp', 'matkinh' => 'Kính khoáng cứng', 'dochieunuoc' => '200 mét (20 ATM)', 'phongcach' => 'Thể thao'],
        'daniel wellington' => ['chatlieuday' => 'Thép không gỉ 316L', 'matkinh' => 'Kính khoáng cứng', 'dochieunuoc' => '30 mét (3 ATM)', 'phongcach' => 'Thời trang'],
        'fossil' => ['chatlieuday' => 'Dây da thật', 'matkinh' => 'Kính khoáng cứng', 'dochieunuoc' => '50 mét (5 ATM)', 'phongcach' => 'Thời trang'],
        'michael kors' => ['chatlieuday' => 'Thép không gỉ mạ PVD', 'matkinh' => 'Kính khoáng cứng', 'dochieunuoc' => '50 mét (5 ATM)', 'phongcach' => 'Thời trang'],
        'calvin klein' => ['chatlieuday' => 'Thép không gỉ', 'matkinh' => 'Kính khoáng cứng', 'dochieunuoc' => '30 mét (3 ATM)', 'phongcach' => 'Thời trang'],
    ];

    /** @var array<string, string> */
    private array $defaultSpecs = [
        'chatlieuday' => 'Thép không gỉ',
        'matkinh' => 'Kính khoáng cứng',
        'dochieunuoc' => '30 mét (3 ATM)',
        'phongcach' => 'Thời trang',
    ];

    private string $defaultMota = '{ten} chính hãng {hang} tại WatchShop — thiết kế tinh tế, chất liệu cao cấp và độ hoàn thiện tỉ mỉ trong từng chi tiết. Sản phẩm được bảo hành chính hãng 5 năm, cam kết đền 20 lần nếu phát hiện hàng giả, miễn phí vận chuyển cho đơn từ 1.000.000 đ.';

    /**
     * Điền các thông số kỹ thuật còn trống của sản phẩm (chỉ điền ô trống, không ghi đè dữ liệu đã có).
     */
    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $updated = 0;
        $skipped = 0;

        SanPham::with(['HangSanXuat', 'LoaiSanPham'])->chunkById(100, function ($products) use ($force, &$updated, &$skipped): void {
            foreach ($products as $sp) {
                [$specs, $mota] = $this->resolveInfo($sp);

                $changed = false;
                foreach ($specs as $field => $value) {
                    if ($force || blank($sp->{$field})) {
                        if ($sp->{$field} !== $value) {
                            $sp->{$field} = $value;
                            $changed = true;
                        }
                    }
                }
                if ($force || blank($sp->motasanpham)) {
                    $text = str_replace(['{ten}', '{hang}'], [$sp->tensanpham, $sp->HangSanXuat->tenhang ?? ''], $mota);
                    if ($sp->motasanpham !== $text) {
                        $sp->motasanpham = $text;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $sp->save();
                    $updated++;
                } else {
                    $skipped++;
                }
            }
        });

        $this->info("Đã bổ sung thông tin cho {$updated} sản phẩm; bỏ qua {$skipped} sản phẩm đã đầy đủ.");

        return self::SUCCESS;
    }

    /**
     * @return array{0: array<string, string>, 1: string}
     */
    private function resolveInfo(SanPham $sp): array
    {
        $haystack = Str::lower(($sp->HangSanXuat->tenhang ?? '').' '.$sp->tensanpham);

        foreach ($this->lineRules as $rule) {
            foreach ($rule['keywords'] as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return [$rule['specs'], $rule['mota']];
                }
            }
        }

        foreach ($this->brandSpecs as $brand => $specs) {
            if (str_contains($haystack, $brand)) {
                return [$specs, $this->defaultMota];
            }
        }

        return [$this->defaultSpecs, $this->defaultMota];
    }
}
