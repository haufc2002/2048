# EP Proof Capture (WordPress Plugin)

Plugin chụp ảnh chứng cứ theo workflow kiểu app giao hàng.

## Tính năng

- Chụp ảnh trực tiếp bằng camera điện thoại/laptop (WebRTC).
- Cho phép chọn **nhiều danh mục ảnh** cho mỗi ảnh chứng cứ.
- Tạo nhanh danh mục mới ngay trong màn hình chụp.
- Thêm ghi chú nghiệp vụ.
- Tùy chọn đính kèm GPS.
- Lưu ảnh + metadata thành custom post type `ep_proof` để quản trị trong WP Admin.
- Có trang **thư viện xem lại ảnh** với tìm kiếm, lọc danh mục, phân trang, và xem ảnh lớn.

## Cài đặt

1. Copy thư mục `wp-proof-capture` vào `wp-content/plugins/`.
2. Kích hoạt plugin **EP Proof Capture**.
3. Tạo trang và thêm shortcode chụp ảnh:

```text
[ep_proof_capture]
```

4. Tạo thêm trang xem lại ảnh:

```text
[ep_proof_gallery]
```

## Gợi ý mở rộng

- Bắt buộc ít nhất 1 danh mục ảnh trước khi lưu.
- Đồng bộ ảnh chứng cứ với đơn hàng WooCommerce (theo order_id).
- Watermark thời gian + tọa độ trực tiếp lên ảnh trước khi upload.
