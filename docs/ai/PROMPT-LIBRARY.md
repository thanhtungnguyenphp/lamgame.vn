# Thư viện prompt AI For Game (bản seed ban đầu, T-018)

Tài liệu này được sinh từ `database/seeders/data/ai_prompt_library.php` để chủ dự án duyệt nội dung tiếng Việt. Dữ liệu thật nằm trong DB (`ai_prompt_templates`). Sau khi có API quản lý (T-019), sửa prompt qua API, không sửa file seed.

Quy ước:

- `{engine}` được thay bằng engine user đang chọn (chưa chọn thì là "[engine của bạn]").
- Phần trong `[ngoặc vuông]` là chỗ user tự điền. Khi chọn mẫu, phần đầu tiên được bôi chọn sẵn.
- ⭐ là prompt nổi bật, hiện ở màn hình chào (tối đa 3).
- Bản tiếng Đức chưa dịch, đang hiện bản tiếng Anh.

## Engine

| Slug | Tên | Ngôn ngữ |
|---|---|---|
| `unity` | Unity | C# |
| `godot4` | Godot 4 | GDScript |
| `unreal` | Unreal Engine | C++ / Blueprint |
| `cocos` | Cocos Creator | TypeScript |
| `phaser3` | Phaser 3 | JavaScript / TypeScript |
| `threejs` | Three.js | JavaScript / TypeScript |
| `defold` | Defold | Lua |
| `pygame` | Pygame | Python |

## 🐛 Sửa lỗi (`debug`)

### 1. Tìm và sửa lỗi trong script ⭐

`debug-script-error`. Có thông báo lỗi hoặc code chạy sai.

```text
Tôi dùng {engine}. Đoạn code dưới đây bị lỗi.
Hiện tượng: [mô tả điều xảy ra và điều bạn mong muốn]
Thông báo lỗi: [dán nguyên văn lỗi]

Hãy: 1) chỉ ra nguyên nhân, 2) đưa code đã sửa, 3) giải thích ngắn vì sao sửa như vậy.

Code:
[dán đoạn code liên quan]
```

### 2. Va chạm (collision) không hoạt động

`debug-collision`. Vật thể đi xuyên nhau hoặc không nhận sự kiện va chạm.

```text
Trong {engine}, [vật A] và [vật B] không va chạm với nhau (hoặc không nhận sự kiện va chạm).
Cách tôi thiết lập: [collider/body, layer/mask, kiểu rigidbody...]

Liệt kê các nguyên nhân thường gặp theo thứ tự nên kiểm tra, cách kiểm tra từng cái trong editor, và đoạn code mẫu bắt sự kiện va chạm đúng cách.
```

### 3. Giải thích một đoạn code

`debug-explain-code`. Đọc hiểu code của người khác hoặc source game đã mua.

```text
Giải thích đoạn code {engine} dưới đây cho người mới: nó làm gì, luồng chạy theo thứ tự nào, các biến quan trọng là gì, và chỗ nào dễ gây lỗi khi tôi sửa.

[dán code]
```

## 💻 Code gameplay (`gameplay`)

### 4. Script di chuyển và nhảy cho nhân vật ⭐

`gameplay-player-movement`. Platformer 2D: chạy, nhảy, nhảy 2 lần, coyote time.

```text
Viết script {engine} cho nhân vật platformer 2D: chạy trái/phải, nhảy, nhảy 2 lần, coyote time 0,1 giây và jump buffer.
Yêu cầu: tách các biến (tốc độ, lực nhảy, trọng lực) để chỉnh được trong editor, có comment ngắn, và hướng dẫn gắn script vào scene.
```

### 5. State machine cho nhân vật hoặc AI quái

`gameplay-state-machine`. Idle, đi tuần, đuổi theo, tấn công...

```text
Thiết kế và viết state machine bằng {engine} cho [nhân vật/quái] với các trạng thái: [ví dụ: đứng yên, đi tuần, đuổi theo, tấn công, chết].
Nêu điều kiện chuyển trạng thái, viết code dễ thêm trạng thái mới, và vẽ sơ đồ chuyển trạng thái bằng văn bản.
```

### 6. Hệ thống lưu và tải game

`gameplay-save-system`. Lưu tiến trình, cài đặt, nhiều slot.

```text
Viết hệ thống lưu/tải game bằng {engine} cho dữ liệu: [ví dụ: level, vàng, vật phẩm, cài đặt âm thanh].
Yêu cầu: lưu dạng JSON, hỗ trợ [số] slot, có phiên bản dữ liệu để nâng cấp sau này, xử lý file hỏng. Chạy trên [nền tảng].
```

## 📝 Ý tưởng và GDD (`design`)

### 7. GDD một trang ⭐

`design-one-page-gdd`. Chốt ý tưởng thành tài liệu ngắn để bắt tay làm.

```text
Lập GDD một trang cho game [thể loại] trên [nền tảng], ý tưởng: [mô tả 1-2 câu].
Gồm: core loop, 3 tính năng chính, tiến trình người chơi, cách kiếm tiền, đối tượng người chơi, và phạm vi MVP làm được trong [số] tuần bởi [số] người. Trình bày bằng tiêu đề và gạch đầu dòng.
```

### 8. Cải thiện core loop

`design-core-loop`. Game chơi nhanh chán, người chơi không quay lại.

```text
Core loop hiện tại của game tôi: [mô tả]. Người chơi thường bỏ sau [thời gian/level].
Phân tích vì sao loop này nhanh chán và đề xuất 5 thay đổi cụ thể (ưu tiên thay đổi rẻ, làm nhanh), mỗi thay đổi nêu kỳ vọng tác động và cách đo.
```

### 9. Ý tưởng level và độ khó tăng dần

`design-level-ideas`. Lên danh sách màn chơi có nhịp độ hợp lý.

```text
Game [thể loại] của tôi có các cơ chế: [liệt kê]. Đề xuất [số] level đầu tiên: mỗi level giới thiệu hoặc kết hợp cơ chế nào, mục tiêu, độ khó (1-10), và điểm nhấn. Đảm bảo người chơi mới học dần, không bị quá tải.
```

## ⚖️ Cân bằng game (`balance`)

### 10. Cân bằng bảng chỉ số

`balance-stats-table`. Vũ khí, nhân vật hoặc quái mạnh yếu chênh lệch.

```text
Đây là bảng chỉ số [vũ khí/nhân vật/quái] trong game của tôi:
[dán bảng]

Chỉ ra chỗ mất cân bằng (kèm phép tính DPS hoặc giá trị/giá tiền), đề xuất bảng giá trị mới và giải thích nguyên tắc cân bằng đã dùng.
```

### 11. Công thức kinh nghiệm và level

`balance-level-curve`. Bao lâu thì lên level, chỉ số tăng thế nào.

```text
Thiết kế công thức kinh nghiệm cần để lên level 1 đến [level tối đa] cho game [thể loại], mục tiêu: level [x] sau khoảng [thời gian chơi]. Đưa công thức, bảng 10 mốc tiêu biểu, và công thức tăng chỉ số theo level. Có thể dùng được trong {engine}.
```

### 12. Cân bằng kinh tế trong game

`balance-economy`. Vàng, tài nguyên bị lạm phát hoặc thiếu.

```text
Kinh tế game của tôi: nguồn thu [liệt kê nguồn vàng/tài nguyên và lượng mỗi lần], nơi tiêu [liệt kê và giá]. Vấn đề: [ví dụ: người chơi dư vàng sau 2 giờ].
Phân tích dòng tiền vào/ra theo thời gian chơi và đề xuất điều chỉnh cụ thể kèm số liệu.
```

## 🚀 Tối ưu hiệu năng (`performance`)

### 13. Game tụt FPS

`performance-fps-drop`. Giật lag ở một cảnh hoặc trên máy yếu.

```text
Game {engine} của tôi tụt FPS khi [tình huống], thiết bị [tên máy/cấu hình], FPS khoảng [số].
Liệt kê nguyên nhân khả dĩ theo thứ tự nên kiểm tra, cách đo bằng profiler của {engine}, và cách sửa cho từng nguyên nhân.
```

### 14. Giảm dung lượng bản build

`performance-build-size`. File APK/web quá nặng.

```text
Bản build {engine} cho [Android/iOS/Web] của tôi nặng [số] MB, mục tiêu dưới [số] MB. Game có [mô tả: số ảnh, âm thanh, font...].
Đưa danh sách việc cần làm theo mức tiết kiệm từ nhiều đến ít, kèm cách làm cụ thể trong {engine}.
```

### 15. Object pooling cho đạn và hiệu ứng

`performance-object-pool`. Tạo/xóa đối tượng liên tục gây giật.

```text
Viết hệ thống object pool bằng {engine} cho [đạn/hiệu ứng/quái], khoảng [số] đối tượng cùng lúc. Có hàm lấy/trả đối tượng, tự mở rộng khi thiếu, reset trạng thái khi tái sử dụng, và ví dụ dùng khi bắn đạn.
```

## 📖 Cốt truyện và nội dung (`narrative`)

### 16. Dàn ý cốt truyện

`narrative-story-outline`. Thế giới, nhân vật chính, các hồi truyện.

```text
Viết dàn ý cốt truyện cho game [thể loại], bối cảnh [mô tả], giọng văn [ví dụ: hài hước/u tối]. Gồm: thế giới, nhân vật chính và mục tiêu, phản diện, 3 hồi truyện gắn với tiến trình gameplay, và cái kết. Ngắn gọn, mỗi phần tối đa 5 dòng.
```

### 17. Hội thoại NPC

`narrative-npc-dialogue`. Lời thoại có lựa chọn, dễ đưa vào game.

```text
Viết hội thoại giữa người chơi và NPC [tên, tính cách] trong tình huống [mô tả]. Có 2-3 lựa chọn trả lời dẫn tới kết quả khác nhau. Trình bày dạng JSON (id, speaker, text, choices[] có next_id) để tôi đưa vào {engine}.
```

### 18. Tên và mô tả vật phẩm

`narrative-item-descriptions`. Đặt tên vũ khí, kỹ năng, vật phẩm có chất riêng.

```text
Đặt tên và viết mô tả 1 câu cho [số] [vũ khí/kỹ năng/vật phẩm] trong game [thể loại], bối cảnh [mô tả]. Mỗi mục có: tên, độ hiếm, mô tả, chỉ số gợi ý. Trình bày dạng bảng.
```

## 💰 Kiếm tiền (`monetization`)

### 19. Kế hoạch kiếm tiền cho game

`monetization-plan`. Quảng cáo, mua trong game, hay bán trả phí.

```text
Game của tôi: [thể loại], [nền tảng], người chơi chủ yếu ở [thị trường], một phiên chơi khoảng [thời gian].
Đề xuất mô hình kiếm tiền phù hợp (quảng cáo, IAP, premium hoặc kết hợp), vị trí đặt quảng cáo/gói bán không làm phiền người chơi, giá gợi ý, và chỉ số cần theo dõi.
```

### 20. Tích hợp quảng cáo có thưởng

`monetization-rewarded-ads`. Xem quảng cáo nhận thưởng, đúng chính sách.

```text
Hướng dẫn tích hợp quảng cáo có thưởng [AdMob/Unity Ads/khác] vào game {engine} trên [Android/iOS]: các bước cài SDK, code hiện quảng cáo và trao thưởng chỉ khi xem xong, xử lý khi không tải được quảng cáo, và các lỗi chính sách thường gặp.
```

### 21. Thiết kế cửa hàng trong game

`monetization-iap-shop`. Gói vật phẩm, giá, ưu đãi lần đầu.

```text
Thiết kế cửa hàng trong game [thể loại] với tiền tệ [tên]. Đề xuất 5-7 gói bán (nội dung, giá theo USD và VND, giá trị so với gói rẻ nhất), ưu đãi lần mua đầu, và cách trình bày để người chơi dễ chọn. Tránh thiết kế pay-to-win.
```

## 📣 Phát hành và ASO (`publishing`)

### 22. Mô tả cửa hàng và từ khóa (ASO)

`publishing-store-listing`. Tiêu đề, mô tả ngắn, mô tả dài cho Google Play/App Store.

```text
Viết nội dung trang Google Play cho game [tên], thể loại [thể loại], điểm nổi bật: [liệt kê].
Gồm: tiêu đề (tối đa 30 ký tự), mô tả ngắn (tối đa 80 ký tự), mô tả dài 4 đoạn có gạch đầu dòng, và 10 từ khóa nên nhắm. Viết bằng [tiếng Việt/tiếng Anh].
```

### 23. Checklist trước khi phát hành

`publishing-launch-checklist`. Không quên bước nào khi đưa game lên store.

```text
Lập checklist phát hành game {engine} lên [Google Play/App Store/Steam/web]: kỹ thuật (build, ký app, kích thước, quyền), nội dung store (ảnh, video, chính sách quyền riêng tư), test, phân tích và theo dõi lỗi, và việc cần làm trong tuần đầu sau phát hành.
```

### 24. Kịch bản trailer 30 giây

`publishing-trailer-script`. Video giới thiệu cho store và mạng xã hội.

```text
Viết kịch bản trailer 30 giây cho game [tên], thể loại [thể loại], điểm hấp dẫn nhất: [mô tả]. Chia theo từng 3-5 giây: cảnh quay gameplay, chữ trên màn hình, âm thanh. 3 giây đầu phải giữ chân người xem. Có thêm bản cắt 15 giây cho TikTok/Reels.
```
