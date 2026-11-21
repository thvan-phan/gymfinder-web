# Kịch bản thuyết trình + demo GYMFINDER (từng trang)

**Thời lượng gợi ý:** ~14–17 phút  
(giới thiệu + vấn đề–giải pháp ~4–5’ · demo từng trang ~9–10’ · kết ~1’)

**URL demo:** [https://gymfinder-wed.up.railway.app](https://gymfinder-wed.up.railway.app)  


| Vai trò | Email                | Mật khẩu   |
| ------- | -------------------- | ---------- |
| Admin   | `u01@gymfinder.test` | `password` |
| User    | `u02@gymfinder.test` | `password` |


> Chuẩn bị 2 tab: (1) ẩn danh **Guest**, (2) sẵn sàng login **User** / **Admin**.  
> Bên dưới demo theo **từng trang** (path tương đối sau domain Railway).

---

## 1. Mở đầu – Giới thiệu đề tài (~1 phút)

**Lời nói:**

> Thưa thầy/cô và các bạn,  
> Nhóm em xin trình bày đề tài **GYMFINDER — Hệ thống tìm kiếm và đánh giá phòng tập & huấn luyện viên cá nhân tại TP. Hồ Chí Minh**.  
> sản phẩm là **website** chạy được (local / Railway), có phân quyền Guest–User–Admin, kiểm duyệt nội dung và Trợ lý AI bổ trợ.

---



## 2. Vấn đề bài toán (~1,5–2 phút)

**Lời nói:**

> **Nhu cầu thực tế:** Ở TP.HCM, NHIỀU NGƯỜI MUỐN TÌM KIẾM, so sánh **khu vực, giá, loại hình** **tiện ích**, và đặc biệt là **đánh giá thực tế**. Nhiều người còn tìm **PT** theo chuyên môn, kinh nghiệm, phù hợp mục tiêu cá nhân.  
> Hiện thông tin phòng tập và PT thường rải trên mạng xã hội, trang review rời rạc hoặc kênh quảng cáo từng cơ sở. Người dùng phải **tự tổng hợp, đối chiếu thủ công**. Nó sẽ gây ra  
>
> 1. Thông tin **không đồng nhất**, khó tin cậy.
> 2. **Khó lọc** theo tiêu chí thật: quận/huyện, khoảng giá, tiện ích, chuyên môn, điểm đánh giá.
> 3. **Khó theo dõi** nơi đã quan tâm 

> ***Khoảng trống so với thị trường:** Đã có nền tảng **đặt lịch / thanh toán** dịch vụ thể thao, nhưng không phải ai cũng cần hệ thống giao dịch phức tạp ngay từ đầu. Nhiều người trước hết chỉ cần kênh **tra cứu – so sánh – đánh giá tập trung**, rồi **tự liên hệ** cơ sở qua SĐT công bố.*
>
>

---



## 3. Giải pháp áp dụng website (~2 phút)

**Lời nói:**

> Nhóm giải quyết bằng cách **xây dựng website GYMFINDER** — định hướng sản phẩm là **tra cứu và đánh giá**

> **Giải pháp trên website gồm các lớp:**

> **(1) Cổng công khai (Guest)** — trang chủ, danh sách, chi tiết gym/PT; lọc–sắp xếp; chỉ hiện bản ghi **active**.  
> **(2) Soft-gate** — yêu thích / Liên hệ / hồ sơ → modal CTA đăng nhập; Guest **không** có `data-phone` trong HTML.  
> **(3) Cổng User** — yêu thích, đánh giá **chờ duyệt**, hồ sơ, chat AI lưu phiên.  
> **(4) Cổng Admin** — soft-hide gym/PT; duyệt review; danh mục; **xóa cứng gym** chỉ khi hết HLV liên kết (vì PT bắt buộc có phòng); **HLV / danh mục** xóa cứng được (gỡ link).  
> **(5) Trợ lý AI** — Groq + catalog CSDL, tối đa 5 id/loại, không bịa ngoài hệ thống.

> **Công nghệ (một câu):** PHP SSR + Bootstrap 5, MySQL (Railway), REST API, session/CSRF, Docker trên Railway.

> Tiếp theo em xin **demo từng trang** trên Railway.

---



## 4. Demo từng trang – User Portal (Guest → User)



### 4.1 Trang chủ — `/` hoặc `/index.php`

**Thao tác:** Mở tab ẩn danh. Chỉ hero, gym/HLV nổi bật. Card HLV: một nút **Xem hồ sơ**.

**Nói:** Đây là cổng vào — dữ liệu nổi bật lấy từ bản ghi active.

---



### 4.2 Tìm phòng tập — `/pages/gyms/search.php`

**Thao tác:** Lọc quận / giá / đặc điểm / tiện ích → sắp xếp → mở 1 phòng.

**Nói:** Giải quyết “khó lọc tiêu chí” — thông tin tập trung trên một trang danh sách.

---



### 4.3 Chi tiết phòng tập — `/pages/gyms/detail.php?id=…`

**Thao tác (Guest):**

1. Xem mô tả, ảnh, giá, tiện ích, HLV liên kết, đánh giá đã duyệt.
2. Bấm **tim** → `#authRequiredModal`.
3. Bấm **Liên hệ** → cùng soft-gate; Inspect: **không** có `data-phone`.

**Nói:** Khách vẫn xem được; thao tác thành viên và SĐT bị soft-gate.

---



### 4.4 Tìm huấn luyện viên — `/pages/trainers/index.php`

**Thao tác:** Lọc chuyên môn / khu vực / phòng tập → mở 1 HLV.

**Nói:** PT trong hệ thống **bắt buộc gắn phòng** (chưa có PT tự do) — listing chỉ hiện HLV còn liên kết phòng active.

---



### 4.5 Chi tiết HLV — `/pages/trainers/detail.php?id=…`

**Thao tác:** Xem hồ sơ, chuyên môn, phòng liên kết; thử tim / Liên hệ (Guest → soft-gate).

---



### 4.6 Đăng nhập — `/pages/auth/login.php`

**Thao tác:** Login `u02@gymfinder.test` / `password`.

**Nói (tuỳ hỏi):** Còn đăng ký, quên MK OTP, Google OAuth — không cần demo hết nếu thiếu thời gian.

---



### 4.7 Chi tiết lại (đã login) — gym/HLV detail

**Thao tác:**

1. **Liên hệ** → modal SĐT: sao chép / gọi.
2. Bấm **tim** → lưu yêu thích.
3. Gửi **đánh giá** → nói rõ trạng thái **chờ duyệt** (pending).

**Nói:** Sau login mới mở SĐT; đánh giá có kiểm duyệt để chống spam.

---



### 4.8 Yêu thích — `/pages/user/favorites.php`

**Thao tác:** Mở danh sách đã tim (gym / HLV).

---



### 4.9 Hồ sơ User — `/pages/user/profile.php` *(tuỳ chọn, ~20”)*

**Thao tác:** Chỉ nhanh cập nhật tên / avatar.

---



### 4.10 Trợ lý AI — widget góc trang hoặc `/pages/ai/chat.php`

**Thao tác:**

1. *“Gym Quận 7 dưới 500k”* → ≤ **5 card** gym.
2. *“Gợi ý phòng tập và PT Yoga”* → có thể cả hai loại, mỗi bên ≤ 5.
3. *“Liệt kê hết…”* → vẫn chọn lọc + hướng trang tìm.
4. *“Có đặt lịch không?”* → FAQ phạm vi, **không** card bịa.
5. Nhắc: Guest = lịch sử theo tab; User = lưu nhiều phiên.

**Nói:** AI bổ trợ ngôn ngữ tự nhiên trên catalog active — harness chống bịa; không thay trang search.

---



### 4.11 FAQ — `/pages/legal/faq.php` *(tuỳ chọn)*

**Thao tác:** Mở nhanh 1–2 câu về phạm vi / AI / liên hệ.

---



## 5. Demo từng trang – Admin Portal

> Đăng xuất User → login `u01@gymfinder.test` / `password` → vào `/admin/`.



### 5.1 Dashboard — `/admin/pages/dashboard.php`

**Thao tác:** Chỉ các chỉ số tổng quan (gym, HLV, review, user…).

---



### 5.2 Kiểm duyệt đánh giá — `/admin/pages/reviews.php`

**Thao tác:** Duyệt / từ chối (từ chối có lý do) bản pending vừa tạo ở bước User.

**Nói:** Đóng vòng “đóng góp có kiểm soát”.

---



### 5.3 Quản lý phòng tập — `/admin/pages/gyms.php`

**Thao tác:**

1. **Tạm ẩn** một gym → tab Guest không còn thấy; **kích hoạt lại**.
2. Thử **xóa** gym còn HLV → nút/chặn: phải **gỡ HLV** (hoặc xóa HLV) trước.
3. (Giải thích) Gym không HLV mới xóa cứng được.

**Nói (quan trọng nếu thầy hỏi):**

> Phòng có thể 0–nhiều PT; **một PT bắt buộc gắn ít nhất một phòng**. Nếu xóa cứng phòng đang là nơi gắn duy nhất của PT thì PT mất liên kết → trái quy tắc. Vì vậy xóa gym **bắt buộc hết HLV liên kết**; còn muốn ẩn tạm thì dùng soft-hide.

---



### 5.4 Quản lý HLV — `/admin/pages/trainers.php`

**Thao tác:** Soft-hide một HLV; hoặc **xóa cứng** HLV (được phép ngay — hệ thống gỡ `gym_trainers`).

**Nói:** Xóa HLV không phá phòng tập; chỉ gỡ liên kết của HLV đó.

---



### 5.5 Danh mục — `/admin/pages/categories.php`

**Thao tác (chọn 1–2 tab):** loại phòng / tiện ích / đặc điểm / chuyên môn / khu vực.

**Nói ngắn:**

> Xóa loại–tiện ích–đặc điểm–chuyên môn: **xóa cứng + gỡ link** (phòng/HLV mất tag, bản ghi chính vẫn còn).  
> **Khu vực:** chỉ xóa khi không còn gym/HLV dùng (FK bắt buộc).

---



### 5.6 Người dùng — `/admin/pages/users.php` *(tuỳ chọn)*

**Thao tác:** Chỉ khóa / mở khóa user (vd. giải thích `u25` nếu có sẵn).

---



## 6. Kết thúc (~1 phút)

**Lời kết:**

> Tóm lại: **vấn đề** là thông tin gym/PT phân tán, khó lọc–so sánh–đánh giá có kiểm soát; nhiều người chưa cần booking ngay.  
> **Giải pháp** là website GYMFINDER: từng trang Guest/User/Admin như vừa demo, soft-gate + bảo vệ SĐT, đánh giá kiểm duyệt, soft-hide, ràng buộc xóa gym vì PT bắt buộc có phòng, và AI gợi ý bám catalog (Groq).  
> Em xin cảm ơn thầy/cô và các bạn; nhóm sẵn sàng trả lời câu hỏi.

---



## Phụ lục – Câu hỏi thường gặp


| Thầy hỏi                 | Trả lời gợi ý                                                                         |
| ------------------------ | ------------------------------------------------------------------------------------- |
| Vấn đề lớn nhất?         | Thông tin phân tán → website tập trung lọc–so sánh–đánh giá có kiểm duyệt tại TP.HCM. |
| Vì sao không booking?    | Nhiều user cần tra cứu trước; ngoài MVP đồ án.                                        |
| Soft-gate khác redirect? | Giữ trang + modal CTA; Guest không in SĐT.                                            |
| AI có bịa gym?           | Không — chỉ id catalog active; tối đa 5/loại.                                         |
| Sao gym không xóa tự do? | PT bắt buộc có phòng; xóa gym khi còn HLV (nhất là HLV 1 phòng) sẽ orphan PT.         |
| Sao HLV xóa được?        | Chỉ gỡ link; phòng vẫn còn.                                                           |
| Xóa tiện ích thì sao?    | Phòng mất tag tiện ích; không mất phòng.                                              |
| Khu vực xóa được không?  | Được nếu không còn ai dùng; đang dùng thì chặn.                                       |
| Local vs Railway?        | Hai DB tách; demo dùng URL Railway.                                                   |


---



## Checklist trước demo

- [ ] Railway + AI key OK  
- [ ] Login `u01` / `u02`  
- [ ] Tab Guest ẩn danh  
- [ ] Có sẵn 1 gym + 1 HLV active để mở detail  
- [ ] (Tuỳ chọn) 1 review pending để Admin duyệt  

---



## Bản đồ trang nhanh (in mang theo)


| #   | Trang           | Path                             |
| --- | --------------- | -------------------------------- |
| 1   | Trang chủ       | `/`                              |
| 2   | Tìm phòng tập   | `/pages/gyms/search.php`         |
| 3   | Chi tiết gym    | `/pages/gyms/detail.php?id=`     |
| 4   | Tìm HLV         | `/pages/trainers/index.php`      |
| 5   | Chi tiết HLV    | `/pages/trainers/detail.php?id=` |
| 6   | Đăng nhập       | `/pages/auth/login.php`          |
| 7   | Yêu thích       | `/pages/user/favorites.php`      |
| 8   | Hồ sơ User      | `/pages/user/profile.php`        |
| 9   | Trợ lý AI       | `/pages/ai/chat.php`             |
| 10  | FAQ             | `/pages/legal/faq.php`           |
| 11  | Admin Dashboard | `/admin/pages/dashboard.php`     |
| 12  | Duyệt đánh giá  | `/admin/pages/reviews.php`       |
| 13  | Quản lý gym     | `/admin/pages/gyms.php`          |
| 14  | Quản lý HLV     | `/admin/pages/trainers.php`      |
| 15  | Danh mục        | `/admin/pages/categories.php`    |
| 16  | Users           | `/admin/pages/users.php`         |


