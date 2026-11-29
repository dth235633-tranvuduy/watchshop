<?php

// Bản sao của lang/vi/validation.php: giao diện của WatchShop hoàn toàn bằng
// tiếng Việt, nên thông báo kiểm tra dữ liệu luôn hiển thị tiếng Việt kể cả
// khi file .env cũ còn để APP_LOCALE=en. Khi APP_LOCALE=vi, thư mục lang/vi
// sẽ được dùng thay thế với cùng nội dung.

return [

    /*
    |--------------------------------------------------------------------------
    | Dòng ngôn ngữ kiểm tra dữ liệu (Validation)
    |--------------------------------------------------------------------------
    |
    | Các thông báo lỗi hiển thị cho người dùng khi dữ liệu nhập vào không
    | hợp lệ. Biến :attribute được thay bằng tên thân thiện trong mục
    | "attributes" ở cuối file.
    |
    */

    'accepted' => ':attribute phải được chấp nhận.',
    'active_url' => ':attribute không phải là một URL hợp lệ.',
    'after' => ':attribute phải là ngày sau :date.',
    'after_or_equal' => ':attribute phải là ngày từ :date trở đi.',
    'alpha' => ':attribute chỉ được chứa chữ cái.',
    'alpha_dash' => ':attribute chỉ được chứa chữ cái, số, dấu gạch ngang và gạch dưới.',
    'alpha_num' => ':attribute chỉ được chứa chữ cái và số.',
    'array' => ':attribute phải là một danh sách.',
    'before' => ':attribute phải là ngày trước :date.',
    'before_or_equal' => ':attribute phải là ngày đến :date trở lại.',
    'between' => [
        'array' => ':attribute phải có từ :min đến :max mục.',
        'file' => ':attribute phải có dung lượng từ :min đến :max kilobyte.',
        'numeric' => ':attribute phải nằm trong khoảng :min đến :max.',
        'string' => ':attribute phải có từ :min đến :max ký tự.',
    ],
    'boolean' => ':attribute phải là đúng hoặc sai.',
    'confirmed' => ':attribute xác nhận không khớp.',
    'date' => ':attribute không phải là ngày hợp lệ.',
    'date_format' => ':attribute không đúng định dạng :format.',
    'different' => ':attribute và :other phải khác nhau.',
    'digits' => ':attribute phải gồm :digits chữ số.',
    'digits_between' => ':attribute phải gồm từ :min đến :max chữ số.',
    'dimensions' => ':attribute có kích thước hình ảnh không hợp lệ.',
    'distinct' => ':attribute bị trùng giá trị.',
    'email' => ':attribute phải là địa chỉ email hợp lệ.',
    'ends_with' => ':attribute phải kết thúc bằng một trong các giá trị: :values.',
    'exists' => ':attribute đã chọn không tồn tại.',
    'file' => ':attribute phải là một tệp.',
    'filled' => ':attribute không được để trống.',
    'gt' => [
        'array' => ':attribute phải có nhiều hơn :value mục.',
        'file' => ':attribute phải lớn hơn :value kilobyte.',
        'numeric' => ':attribute phải lớn hơn :value.',
        'string' => ':attribute phải dài hơn :value ký tự.',
    ],
    'gte' => [
        'array' => ':attribute phải có ít nhất :value mục.',
        'file' => ':attribute phải từ :value kilobyte trở lên.',
        'numeric' => ':attribute phải từ :value trở lên.',
        'string' => ':attribute phải có ít nhất :value ký tự.',
    ],
    'image' => ':attribute phải là tệp hình ảnh.',
    'in' => ':attribute đã chọn không hợp lệ.',
    'in_array' => ':attribute không tồn tại trong :other.',
    'integer' => ':attribute phải là số nguyên.',
    'ip' => ':attribute phải là địa chỉ IP hợp lệ.',
    'ipv4' => ':attribute phải là địa chỉ IPv4 hợp lệ.',
    'ipv6' => ':attribute phải là địa chỉ IPv6 hợp lệ.',
    'json' => ':attribute phải là chuỗi JSON hợp lệ.',
    'lt' => [
        'array' => ':attribute phải có ít hơn :value mục.',
        'file' => ':attribute phải nhỏ hơn :value kilobyte.',
        'numeric' => ':attribute phải nhỏ hơn :value.',
        'string' => ':attribute phải ngắn hơn :value ký tự.',
    ],
    'lte' => [
        'array' => ':attribute không được có nhiều hơn :value mục.',
        'file' => ':attribute không được lớn hơn :value kilobyte.',
        'numeric' => ':attribute không được lớn hơn :value.',
        'string' => ':attribute không được dài hơn :value ký tự.',
    ],
    'max' => [
        'array' => ':attribute không được có nhiều hơn :max mục.',
        'file' => ':attribute không được lớn hơn :max kilobyte.',
        'numeric' => ':attribute không được lớn hơn :max.',
        'string' => ':attribute không được dài hơn :max ký tự.',
    ],
    'mimes' => ':attribute phải là tệp có định dạng: :values.',
    'mimetypes' => ':attribute phải là tệp có định dạng: :values.',
    'min' => [
        'array' => ':attribute phải có ít nhất :min mục.',
        'file' => ':attribute phải có dung lượng ít nhất :min kilobyte.',
        'numeric' => ':attribute phải ít nhất là :min.',
        'string' => ':attribute phải có ít nhất :min ký tự.',
    ],
    'not_in' => ':attribute đã chọn không hợp lệ.',
    'not_regex' => ':attribute có định dạng không hợp lệ.',
    'numeric' => ':attribute phải là một số.',
    'present' => ':attribute phải được cung cấp.',
    'regex' => ':attribute có định dạng không hợp lệ.',
    'required' => ':attribute không được để trống.',
    'required_if' => ':attribute không được để trống khi :other là :value.',
    'required_unless' => ':attribute không được để trống trừ khi :other thuộc :values.',
    'required_with' => ':attribute không được để trống khi có :values.',
    'required_with_all' => ':attribute không được để trống khi có :values.',
    'required_without' => ':attribute không được để trống khi không có :values.',
    'required_without_all' => ':attribute không được để trống khi không có bất kỳ :values nào.',
    'same' => ':attribute và :other phải giống nhau.',
    'size' => [
        'array' => ':attribute phải chứa đúng :size mục.',
        'file' => ':attribute phải có dung lượng đúng :size kilobyte.',
        'numeric' => ':attribute phải bằng :size.',
        'string' => ':attribute phải gồm đúng :size ký tự.',
    ],
    'starts_with' => ':attribute phải bắt đầu bằng một trong các giá trị: :values.',
    'string' => ':attribute phải là chuỗi ký tự.',
    'timezone' => ':attribute phải là múi giờ hợp lệ.',
    'unique' => ':attribute đã tồn tại.',
    'uploaded' => ':attribute tải lên thất bại.',
    'url' => ':attribute có định dạng không hợp lệ.',

    'custom' => [
        //
    ],

    /*
    |--------------------------------------------------------------------------
    | Tên thân thiện của các trường dữ liệu
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'name' => 'Họ tên',
        'email' => 'Email',
        'password' => 'Mật khẩu',
        'password_confirmation' => 'Xác nhận mật khẩu',
        'phone' => 'Số điện thoại',
        'file' => 'Tệp đính kèm',
        'hinhanh' => 'Hình ảnh',
        'tensanpham' => 'Tên sản phẩm',
        'loaisanpham_id' => 'Loại máy',
        'hangsanxuat_id' => 'Thương hiệu',
        'chatlieuday' => 'Chất liệu dây',
        'phongcach' => 'Phong cách',
        'matkinh' => 'Mặt kính',
        'dochieunuoc' => 'Độ chịu nước',
        'mota' => 'Mô tả',
        'motasanpham' => 'Mô tả',
        'giamgia' => 'Giảm giá',
        'danhgia' => 'Đánh giá',
        'soluong' => 'Số lượng',
        'dongia' => 'Đơn giá',
        'dongianhap' => 'Đơn giá nhập',
        'nhacungcap_id' => 'Nhà cung cấp',
        'sanpham_id' => 'Sản phẩm',
        'ngaynhap' => 'Ngày nhập',
        'ghichu' => 'Ghi chú',
        'tenloai' => 'Tên loại',
        'tenhang' => 'Tên thương hiệu',
        'tennhacungcap' => 'Tên nhà cung cấp',
        'sodienthoai' => 'Số điện thoại',
        'diachi' => 'Địa chỉ',
        'tennguoinhan' => 'Tên người nhận',
        'dienthoaigiaohang' => 'Số điện thoại giao hàng',
        'diachigiaohang' => 'Địa chỉ giao hàng',
        'phuongthucthanhtoan' => 'Phương thức thanh toán',
        'tinhtrang' => 'Tình trạng',
        'lydo' => 'Lý do',
        'ma' => 'Mã',
        'tieude' => 'Tiêu đề',
        'noidung' => 'Nội dung',
        'tungay' => 'Từ ngày',
        'denngay' => 'Đến ngày',
        'from_date' => 'Từ ngày',
        'to_date' => 'Đến ngày',
        'status' => 'Trạng thái',
        'payment' => 'Thanh toán',
    ],

];
