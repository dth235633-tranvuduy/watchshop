<div align="center">

# WatchShop

### Nền tảng thương mại điện tử kinh doanh đồng hồ trực tuyến

Ứng dụng web hỗ trợ khách hàng tìm kiếm, lựa chọn và đặt mua đồng hồ, đồng thời cung cấp hệ thống quản trị tập trung cho cửa hàng.

<p>
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Blade-Template-F7523F?style=for-the-badge&logo=laravel&logoColor=white" alt="Blade Template">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
</p>
<p>
  <img src="https://img.shields.io/badge/Vite-8-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite 8">
  <img src="https://img.shields.io/badge/SQLite-Database-003B57?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite">
  <img src="https://img.shields.io/badge/Eloquent-ORM-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Eloquent ORM">
  <img src="https://img.shields.io/badge/PHPUnit-12-3C9CD7?style=for-the-badge&logo=php&logoColor=white" alt="PHPUnit 12">
</p>

</div>

---

## Mục lục

- [Tổng quan](#tổng-quan)
- [Tính năng](#tính-năng)
- [Công nghệ đã sử dụng](#công-nghệ-đã-sử-dụng)
- [Yêu cầu hệ thống](#yêu-cầu-hệ-thống)
- [Cài đặt và khởi chạy](#cài-đặt-và-khởi-chạy)
- [Tài khoản và phân quyền](#tài-khoản-và-phân-quyền)
- [Hướng dẫn sử dụng](#hướng-dẫn-sử-dụng)
- [Cấu trúc dự án](#cấu-trúc-dự-án)
- [Mô hình dữ liệu](#mô-hình-dữ-liệu)
- [Các lệnh hỗ trợ dữ liệu](#các-lệnh-hỗ-trợ-dữ-liệu)
- [Ảnh chụp màn hình](#ảnh-chụp-màn-hình)
- [Kiểm thử và định dạng mã nguồn](#kiểm-thử-và-định-dạng-mã-nguồn)
- [Xử lý sự cố thường gặp](#xử-lý-sự-cố-thường-gặp)
- [Bảo mật khi triển khai](#bảo-mật-khi-triển-khai)
- [Giấy phép](#giấy-phép)

## Tổng quan

WatchShop mô phỏng quy trình bán đồng hồ trực tuyến:

1. Khách truy cập xem danh mục và thông tin chi tiết sản phẩm.
2. Khách lọc sản phẩm theo từ khóa, loại, thương hiệu và khoảng giá.
3. Khách thêm sản phẩm vào giỏ hàng, cập nhật số lượng và đặt hàng.
4. Người dùng đăng nhập để quản lý hồ sơ, đổi mật khẩu và theo dõi đơn hàng.
5. Quản trị viên quản lý dữ liệu cửa hàng và cập nhật trạng thái đơn hàng.

Ứng dụng sử dụng SQLite mặc định để đơn giản hóa việc cài đặt và phù hợp cho môi trường học tập, demo hoặc phát triển cục bộ. Có thể chuyển sang MySQL hoặc hệ quản trị cơ sở dữ liệu khác được Laravel hỗ trợ bằng cách điều chỉnh file môi trường.

## Công nghệ đã sử dụng

| Thành phần | Công nghệ |
|---|---|
| Ngôn ngữ lập trình | PHP 8.3+ |
| Backend framework | Laravel 13 |
| Giao diện | Blade Template, Tailwind CSS 4 |
| Build frontend | Vite 8 |
| Cơ sở dữ liệu | SQLite |
| ORM | Laravel Eloquent |
| Kiểm thử | PHPUnit 12 |
| Định dạng mã nguồn | Laravel Pint |
| Môi trường phát triển | Windows, WAMP/XAMPP, PHP CLI |

## Tính năng

### Dành cho khách hàng

- Trang chủ giới thiệu sản phẩm mới và thương hiệu.
- Danh sách sản phẩm có phân trang.
- Tìm kiếm theo tên và mô tả sản phẩm.
- Lọc theo loại sản phẩm, thương hiệu và khoảng giá; sắp xếp theo mới nhất hoặc giá tăng/giảm dần.
- Xem thông tin chi tiết, giá, giảm giá, đánh giá và thông số sản phẩm.
- Giỏ hàng lưu trong session:
  - Thêm sản phẩm.
  - Tăng, giảm hoặc xóa sản phẩm.
  - Kiểm tra số lượng tồn kho khi cập nhật.
- Đăng ký (bắt buộc số điện thoại, không trùng giữa các tài khoản), đăng nhập bằng **email hoặc số điện thoại** trong cùng một ô nhập, và đăng xuất.
- **Đăng nhập bằng Google** (Laravel Socialite, OAuth): tự tạo tài khoản ở lần đầu, tự gắn `google_id` cho tài khoản có sẵn trùng email; tài khoản bị khóa không đăng nhập được.
- **Quên mật khẩu qua email**: liên kết khôi phục gởi bằng Gmail SMTP (mật khẩu ứng dụng), nội dung email đã Việt hóa, liên kết hết hạn sau 60 phút.
- **Email xác nhận đặt hàng**: khách có tài khoản nhận email kèm bảng chi tiết đơn hàng ngay khi đặt hàng thành công (khách vãng lai không có email nên không gởi).
- Cập nhật thông tin cá nhân.
- Đổi mật khẩu.
- Đặt hàng với thông tin người nhận, số điện thoại, địa chỉ và ghi chú.
- Xem lịch sử đơn hàng, timeline trạng thái và thanh tiến trình giao hàng.
- Hủy đơn (khi chưa giao và chưa thanh toán). Đơn chuyển khoản: ngay sau khi đặt hàng, khách được chuyển tới màn hình thanh toán kiểu cổng thanh toán — mã VietQR kèm mã đơn và số tiền, nút sao chép số tài khoản/nội dung chuyển khoản, đồng hồ đếm ngược 15 phút — quét mã rồi bấm "Tôi đã chuyển khoản" ngay tại đó để báo shop (mã QR cũng có trong email xác nhận và trang tra cứu); đơn chỉ thành "Đã thanh toán" khi admin đối soát và xác nhận đã nhận tiền (admin cũng có thể báo chưa nhận được tiền để khách chuyển lại).
- Yêu cầu đổi/trả trong 7 ngày sau khi giao hàng; hoàn tiền về tài khoản ngân hàng đã cung cấp trong 2–5 ngày làm việc.
- Đánh giá sản phẩm đã mua, hiển thị ngay trên trang sản phẩm.
- Dùng mã giảm giá (voucher) theo đối tượng được admin quy định; mỗi tài khoản chỉ dùng mỗi mã 1 lần. Lượt dùng của mã được tính ngay khi đơn được tạo và trả lại khi đơn bị hủy, nên giới hạn tổng số lượt dùng của mã luôn có hiệu lực (kể cả với đơn COD).

### Dành cho khách vãng lai (không cần tài khoản)

- Xem và mua hàng như khách thông thường, đặt hàng ngay tại `/user/dat-hang` mà không cần đăng nhập.
- Tra cứu tình trạng đơn hàng bằng mã đơn + số điện thoại giao hàng tại `/tra-cuu-don-hang`.
- Tra cứu thời hạn bảo hành 5 năm bằng số điện thoại mua hàng tại `/tra-cuu-bao-hanh`.
- Đăng ký nhận thông báo khi sản phẩm hết hàng được nhập lại (ngay tại trang chi tiết sản phẩm); nếu đăng ký bằng email, hệ thống tự gởi email ngay khi phiếu nhập làm sản phẩm có hàng trở lại.
- Xem trang chính sách giao hàng, đổi trả và bảo hành tại `/chinh-sach`.
- Trang liên hệ `/lien-he` hiển thị kênh Zalo, Facebook và Gmail của chủ shop; chân trang có dải cam kết của shop và đủ 4 kênh Facebook, Instagram, TikTok, Zalo (cấu hình qua `CONTACT_*` trong `.env`).

### Dành cho nhân viên

Khu vực quản trị tại `/admin` mở cho tài khoản `role = staff` với phạm vi vận hành:

- Xử lý đơn hàng (xác nhận, giao hàng, hoàn tất), xác nhận thanh toán chuyển khoản và yêu cầu đổi/trả.
- Xem và xuất Excel được mọi trang quản trị: sản phẩm, danh mục, kho, nhà cung cấp, đơn hàng, tài khoản người dùng, voucher, banner, nhật ký hoạt động và đơn tuyển dụng — chỉ trừ thống kê doanh thu.
- Ẩn/hiện đánh giá của khách.
- **Không thêm/sửa/xóa được dữ liệu**: không tạo phiếu nhập kho, không thêm/sửa dữ liệu gốc (sản phẩm, loại máy, thương hiệu, chất liệu dây, phong cách, nhà cung cấp, tình trạng đơn, voucher, banner, tài khoản) và không xóa bất kỳ dữ liệu nào. Các nút Thêm/Sửa/Xóa và nút Tạo phiếu nhập vẫn hiển thị trên giao diện nhưng ở trạng thái khóa (không bấm được) đối với nhân viên, đồng thời route tương ứng bị chặn ở server; thông tin người nhận trên đơn hàng cũng chỉ xem, không sửa.
- Không xem được doanh thu: trang thống kê doanh thu và các số liệu doanh thu trên Dashboard chỉ dành cho quản trị viên.

### Dành cho quản trị viên

Khu vực quản trị nằm tại `/admin` và yêu cầu tài khoản có `role = admin` hoặc `staff` (xem thêm mục phân quyền).

- Dashboard quản trị (doanh thu chỉ hiển thị với `admin`).
- CRUD loại sản phẩm.
- CRUD thương hiệu.
- CRUD sản phẩm, bao gồm hình ảnh, tồn kho, giá, giảm giá và thông số kỹ thuật.
- CRUD nhà cung cấp ngay tại trang danh sách nhà cung cấp (tên không được trùng; xóa đi qua hộp thoại nhập lại mật khẩu và bị chặn nếu nhà cung cấp đã có phiếu nhập).
- Quản lý trạng thái đơn hàng.
- Xem, cập nhật và xóa đơn hàng. Đổi trạng thái đơn luôn đi kèm xử lý kho tương ứng: chuyển sang "Đã hủy" sẽ hoàn tồn kho và trả lượt voucher (đơn đã thanh toán không hủy được tại đây), mở lại đơn đã hủy sẽ trừ kho lại (chặn nếu kho không đủ); đơn COD chuyển sang "Đã giao" được tự ghi nhận đã thanh toán. Chỉ xóa được đơn đã hủy.
- Quản lý đổi/trả, kho hàng và phiếu nhập (giá bán tự tính từ giá nhập × 1.15).
- Quản lý voucher, banner trang chủ và nhật ký hoạt động.
- Thống kê doanh thu theo khoảng ngày tại `/admin/thong-ke`: doanh thu của shop được tính là phần **5%** trong công thức giá bán (giá bán = giá nhập × 1,15) — từ tổng tiền bán suy ngược ra tiền nhập (vốn) và thuế VAT 10%, phần còn lại là **doanh thu thực**; có bảng phân tách, biểu đồ doanh thu thực theo ngày và top sản phẩm theo doanh thu thực.
- Quản lý người dùng và vai trò (tạo tài khoản nhân viên, khóa/mở tài khoản).
- Xem hồ sơ ứng tuyển, cập nhật trạng thái và tải CV.
- **Nhập/xuất Excel ở mọi module quản trị:** các danh mục (loại máy, thương hiệu, nhà cung cấp, chất liệu dây, phong cách), phiếu nhập kho và đơn hàng đều nhập được từ file Excel — sau khi tải file lên, hệ thống hiện **toàn bộ dữ liệu để xem trước và chỉnh sửa trực tiếp** (sửa từng ô, xóa dòng), chỉ khi bấm **Xác nhận nhập** dữ liệu mới được lưu. Đơn hàng nhập từ Excel (mỗi dòng là một đơn với một sản phẩm, dành cho đơn bán ngoài kênh web) được xử lý như đơn đặt trên web: trừ tồn kho, ghi lịch sử, đơn giá để trống thì tự lấy giá đang bán trên web. Mọi danh sách đều xuất được ra Excel: sản phẩm, danh mục, phiếu nhập, đơn hàng, tài khoản, voucher, đánh giá, đổi/trả, đơn ứng tuyển, tình trạng, nhật ký hoạt động và thống kê doanh thu theo khoảng ngày đang lọc.
- **Trang Sản phẩm chỉ còn xuất Excel** (file xuất kèm cột **Nhà cung cấp** — nhà cung cấp của phiếu nhập gần nhất của từng sản phẩm, giá xuất ra đúng giá bán đang hiển thị): toàn bộ việc nhập hàng tập trung ở mục **Kho hàng**. Form thêm sản phẩm chỉ khai báo thông số (loại máy, thương hiệu, chất liệu dây, phong cách, mặt kính, độ chịu nước, mô tả, hình ảnh) — **không có ô giá bán và ô số lượng**: sản phẩm mới bắt đầu với tồn kho 0 và chưa có giá; giá bán, số lượng và nhà cung cấp đều chỉ đến từ phiếu nhập (giá bán = giá nhập × 1,15), form sửa sản phẩm cũng chỉ hiển thị giá/tồn để xem. Nhờ vậy giá và tồn không bao giờ lệch với chứng từ nhập. Tên nhà cung cấp chỉ hiển thị trong khu quản trị (admin/nhân viên), khách hàng không thấy ở bất kỳ trang nào. Trang Kho hàng có mục "Sản phẩm thiếu hàng — cần nhập thêm" (tồn dưới 3), và trang tạo phiếu nhập hiển thị sẵn các sản phẩm đó, bấm vào một sản phẩm là thêm ngay vào phiếu.

## Yêu cầu hệ thống

- PHP `8.3` trở lên.
- Composer.
- Node.js và npm.
- Git.
- Một trong các môi trường chạy PHP:
  - WAMP/XAMPP.
  - PHP built-in server.
  - Laravel Herd hoặc môi trường tương đương.

## Cài đặt và khởi chạy

### 1. Clone dự án

```bash
git clone https://github.com/dth235633-tranvuduy/watchshop.git
cd watchshop
```

### 2. Cài đặt dependency

```bash
composer install
npm install
```

### 3. Tạo file môi trường

Trên Windows PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Trên Command Prompt:

```bat
copy .env.example .env
php artisan key:generate
```

> **Cấu hình email và Google (tùy chọn):** để dùng "Quên mật khẩu", email xác nhận đơn hàng và "Đăng nhập bằng Google", điền vào `.env` các khóa `MAIL_USERNAME`/`MAIL_PASSWORD` (mật khẩu ứng dụng của Gmail, không phải mật khẩu đăng nhập Gmail) và `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET`/`GOOGLE_REDIRECT` (lấy từ Google Cloud Console; `GOOGLE_REDIRECT` phải trùng tuyệt đối với "Authorized redirect URI" đã khai báo, ví dụ `http://127.0.0.1:8080/watchshop/login/google/callback`). Đặt `APP_URL` đúng địa chỉ chạy web để liên kết trong email không bị sai.

### 4. Chuẩn bị cơ sở dữ liệu

Dự án đã cấu hình SQLite trong `.env.example`. Đảm bảo file `database/database.sqlite` tồn tại, sau đó chạy migration:

```bash
php artisan migrate
```

Nếu muốn tạo lại toàn bộ cơ sở dữ liệu trong môi trường phát triển:

```bash
php artisan migrate:fresh --seed
```

> `DatabaseSeeder` hiện tạo tài khoản mẫu `test@example.com` với mật khẩu `password` từ factory mặc định. Tài khoản này không có quyền quản trị nếu chưa được gán `role = admin`. Không sử dụng tài khoản mẫu trong môi trường production.

### 5. Build tài nguyên frontend

```bash
npm run build
```

### 6. Chạy ứng dụng

```bash
php artisan serve
```

Mở [http://127.0.0.1:8000](http://127.0.0.1:8000) trên trình duyệt.

Trong quá trình phát triển giao diện, có thể chạy Vite ở một terminal riêng:

```bash
npm run dev
```

### Cài đặt nhanh

Composer đã cung cấp script thiết lập tự động:

```bash
composer run setup
```

Lệnh này cài dependency, tạo `.env`, sinh `APP_KEY`, chạy migration, cài package frontend và build tài nguyên.

## Tài khoản và phân quyền

Hệ thống có 4 nhóm người dùng:

| Nhóm | Cách nhận diện | Quyền chính |
|---|---|---|
| Khách vãng lai | Chưa đăng nhập (không phải một `role` trong CSDL) | Xem sản phẩm, đặt hàng không cần tài khoản, tra cứu đơn hàng và bảo hành bằng số điện thoại |
| Khách hàng | `role = user` | Mọi quyền của khách vãng lai, cộng thêm lịch sử đơn, đổi/trả online, đánh giá sản phẩm, dùng voucher |
| Nhân viên | `role = staff` | Vào `/admin` xử lý đơn hàng, đổi/trả và đánh giá; xem + xuất Excel mọi trang trừ thống kê doanh thu; không tạo phiếu nhập, không thêm/sửa/xóa dữ liệu (các nút vẫn hiện nhưng bị khóa); không xem doanh thu |
| Quản trị viên | `role = admin` | Toàn quyền, gồm phân quyền tài khoản, voucher, banner, nhật ký hoạt động và thống kê doanh thu; mọi thao tác xóa đều phải nhập lại mật khẩu admin |

Phân quyền được chặn ở tầng route bằng middleware `role`: nhóm route `/admin` dùng `role:admin,staff`; các route chỉ dành cho admin (người dùng, voucher, banner, nhật ký, thống kê) được bọc thêm `role:admin`, và mọi route thêm/sửa dữ liệu gốc cùng toàn bộ thao tác xóa cũng chỉ dành cho admin. Giao diện cũng ẩn các mục tương ứng theo vai trò, nhưng lớp bảo vệ chính là middleware phía server.

**Xóa dữ liệu phải nhập lại mật khẩu:** mọi nút Xóa trong khu vực quản trị mở hộp thoại yêu cầu quản trị viên nhập lại mật khẩu của chính mình; mật khẩu đúng mới thực thi xóa (qua một endpoint xác nhận duy nhất), mật khẩu sai thì không xóa gì cả. Các đường dẫn xóa trực tiếp trước đây đã bị gỡ bỏ hoàn toàn.

## Hướng dẫn sử dụng

### Luồng mua hàng

1. Truy cập trang chủ hoặc `/san-pham`.
2. Tìm kiếm hoặc lọc sản phẩm.
3. Mở trang chi tiết sản phẩm.
4. Thêm sản phẩm vào `/gio-hang`.
5. Nhập thông tin giao hàng tại `/user/dat-hang` (không bắt buộc đăng nhập).
6. Khách có tài khoản theo dõi đơn tại `/user/don-hang`; khách vãng lai tra cứu tại `/tra-cuu-don-hang` bằng mã đơn + số điện thoại.

### Luồng quản trị

1. Đăng nhập bằng tài khoản có `role = admin`.
2. Truy cập `/admin`.
3. Khai báo loại sản phẩm và thương hiệu trước khi thêm sản phẩm.
4. Quản lý sản phẩm tại `/admin/sanpham`.
5. Theo dõi và cập nhật đơn hàng tại `/admin/donhang`.
6. Quản lý hồ sơ tuyển dụng tại `/admin/tuyendung`.

## Cấu trúc dự án

```text
app/
├── Console/Commands/       # Lệnh Artisan xử lý dữ liệu và hình ảnh
├── Http/Controllers/       # Controller frontend, user, admin và xác thực
├── Http/Middleware/        # Middleware phân quyền
└── Models/                 # Eloquent model

database/
├── migrations/             # Định nghĩa cấu trúc cơ sở dữ liệu
├── seeders/                # Dữ liệu khởi tạo và nhập dữ liệu
└── database.sqlite         # Cơ sở dữ liệu SQLite cục bộ

resources/
├── css/                    # CSS đầu vào
├── js/                     # JavaScript đầu vào
└── views/                  # Blade views frontend, user, admin và auth

routes/
└── web.php                # Route web của ứng dụng

storage/app/private/        # Hình ảnh sản phẩm, logo và CV không public
```

## Mô hình dữ liệu

Các bảng nghiệp vụ chính:

- `users`: tài khoản và vai trò người dùng (`user`, `staff`, `admin`).
- `loaisanpham`: loại sản phẩm.
- `hangsanxuat`: thương hiệu/nhà sản xuất.
- `sanpham`: thông tin, giá, tồn kho và hình ảnh sản phẩm.
- `tinhtrang`: danh mục trạng thái đơn hàng.
- `donhang`: thông tin đơn hàng và người nhận (`user_id` có thể trống với đơn của khách vãng lai).
- `donhang_chitiet`: các sản phẩm thuộc đơn hàng.
- `donhang_lichsu`: lịch sử thay đổi trạng thái của đơn hàng (timeline).
- `yeucaudoitra` và `yeucaudoitra_chitiet`: yêu cầu đổi/trả và chi tiết sản phẩm đổi/trả.
- `phieunhap` và `chitietphieunhap`: phiếu nhập kho và chi tiết.
- `dangky_hangve`: khách đăng ký nhận thông báo khi sản phẩm hết hàng được nhập lại.
- `vouchers`: mã giảm giá.
- `banners`: banner trang chủ do admin quản lý.
- `activity_logs`: nhật ký hoạt động trong khu vực quản trị.
- `don_ung_tuyens`: hồ sơ ứng tuyển và trạng thái xử lý.

Hình ảnh và CV được lưu trên private disk, sau đó được phục vụ qua các route có kiểm soát thay vì đặt trực tiếp trong thư mục public.

## Các lệnh hỗ trợ dữ liệu

### Điền thông số kỹ thuật còn thiếu cho sản phẩm

Điền chất liệu dây, mặt kính, độ chống nước, phong cách và mô tả cho các sản phẩm đang trống các trường này (không ghi đè dữ liệu đã có, trừ khi dùng `--force`):

```bash
php artisan watchshop:fill-product-info
```

### Làm tròn giá bán về nghìn đồng

Khắc phục các giá lẻ dạng `900.311 đ` trong dữ liệu mẫu, làm tròn về nghìn đồng chẵn gần nhất:

```bash
php artisan watchshop:round-prices --dry-run
php artisan watchshop:round-prices
```

### Gán ảnh có sẵn cho sản phẩm

Đặt ảnh vào `storage/app/private/import/anh-san-pham`, đặt tên file theo slug sản phẩm, sau đó chạy thử:

```bash
php artisan sanpham:import-images --dry-run
```

Nếu kết quả đúng, chạy lệnh ghi dữ liệu:

```bash
php artisan sanpham:import-images
```

### Tải ảnh sản phẩm từ URL

```bash
php artisan products:download-images
```

### Tải logo thương hiệu

```bash
php artisan brands:download-logos
```

Các lệnh tải dữ liệu bên ngoài cần kết nối mạng. Hãy kiểm tra nguồn ảnh, quyền sử dụng nội dung và kết quả tải trước khi dùng cho môi trường thật.

## Ảnh chụp màn hình

> Bổ sung ảnh chụp thật của ứng dụng đang chạy (trang chủ, chi tiết sản phẩm, giỏ hàng, đặt hàng, tra cứu đơn hàng, dashboard quản trị, quản lý đổi/trả) vào thư mục `docs/screenshots/` và chèn vào mục này trước khi nộp/bảo vệ.

## Kiểm thử và định dạng mã nguồn

Bộ kiểm thử tự động hiện có **180 test** (PHPUnit, chạy trên SQLite in-memory), bao phủ luồng đặt hàng của khách có tài khoản và khách vãng lai, xác nhận thanh toán chuyển khoản 2 phía (khách báo chuyển khoản — admin đối soát), đăng nhập bằng số điện thoại và bằng Google, khôi phục mật khẩu qua email, email xác nhận đơn hàng, phân quyền nhân viên/admin, voucher theo đối tượng, đổi/trả, nhập kho, nhập Excel qua bước xem trước/chỉnh sửa và xuất Excel ở mọi module quản trị, thông báo hàng về qua email, sắp xếp sản phẩm theo giá và trang liên hệ, cùng tính nhất quán giữa trạng thái đơn — tồn kho — lượt dùng voucher và việc tổng tiền đơn luôn khớp tổng các dòng chi tiết.

**Tìm chức năng trong mã nguồn:** mọi hàm trong `app/` đều có ghi chú chức năng bằng tiếng Việt ngay phía trên hàm; danh mục đầy đủ (hàm nào nằm ở đâu, làm gì) nằm tại `docs/danh-muc-chuc-nang.md` — chỉ cần `Ctrl + F` theo từ khóa như "hoàn kho", "voucher", "xem trước". Tổng quan mọi chức năng của website theo nhóm người dùng (đường dẫn, quyền, quy tắc nghiệp vụ) nằm tại `docs/chuc-nang-toan-he-thong.md`.

Chạy toàn bộ test:

```bash
php artisan test --compact
```

Hoặc:

```bash
composer test
```

Định dạng các file PHP đã thay đổi:

```bash
vendor/bin/pint --dirty --format agent
```

## Xử lý sự cố thường gặp

### Lỗi `No application encryption key has been specified`

Chạy:

```bash
php artisan key:generate
```

### Lỗi bảng hoặc cột chưa tồn tại

Kiểm tra cấu hình database trong `.env`, sau đó chạy:

```bash
php artisan migrate
```

Trong môi trường phát triển có thể dùng `php artisan migrate:fresh --seed`, nhưng lệnh này sẽ xóa toàn bộ dữ liệu hiện có.

### Giao diện không cập nhật hoặc lỗi manifest Vite

Chạy lại:

```bash
npm install
npm run build
```

### Hình ảnh không hiển thị

- Kiểm tra file có nằm trong `storage/app/private` hay không.
- Kiểm tra giá trị `hinhanh` trong bảng `sanpham`.
- Kiểm tra log tại `storage/logs/laravel.log`.
- Không đưa CV hoặc hình ảnh riêng tư vào thư mục public.

## Bảo mật khi triển khai

- Không commit file `.env`, `APP_KEY`, mật khẩu hoặc thông tin kết nối cơ sở dữ liệu.
- Đặt `APP_ENV=production` và `APP_DEBUG=false` trên production.
- Dùng mật khẩu mạnh cho tài khoản quản trị.
- Chỉ cấp quyền ghi cần thiết cho các thư mục `storage` và `bootstrap/cache`.
- Không sử dụng `migrate:fresh` trên production.
- Kiểm tra nguồn và giấy phép của hình ảnh tải từ bên ngoài.
- Sao lưu cơ sở dữ liệu trước các thao tác cập nhật dữ liệu lớn.

## Giấy phép

Dự án sử dụng framework Laravel, được phát hành theo [giấy phép MIT](https://opensource.org/licenses/MIT). Giấy phép và quyền sử dụng các tài nguyên sản phẩm, logo hoặc hình ảnh bên ngoài cần được kiểm tra riêng trước khi phát hành thương mại.
