<?php

/**
 * T-018: initial AI For Game prompt library. Seeded by AiPromptLibrarySeeder (upsert by slug).
 *
 * Every prompt follows: context, task, constraints, output format.
 * {engine} is replaced with the engine the user picked; [brackets] are parts the user fills in.
 * German (de) falls back to English until translated.
 */
return [
    'engines' => [
        ['slug' => 'unity',   'name' => 'Unity',         'language' => 'C#',                      'prompt_hint' => 'The user develops with Unity. Unless asked otherwise, give C# code for Unity 2022 LTS or newer (MonoBehaviour, ScriptableObject, new Input System when relevant) and use Unity editor terms.'],
        ['slug' => 'godot4',  'name' => 'Godot 4',       'language' => 'GDScript',                'prompt_hint' => 'The user develops with Godot 4. Unless asked otherwise, give GDScript 2.0 code for Godot 4.x (typed variables, @export, @onready, CharacterBody2D/3D) and use Godot editor terms. Do not use Godot 3 APIs.'],
        ['slug' => 'unreal',  'name' => 'Unreal Engine', 'language' => 'C++ / Blueprint',         'prompt_hint' => 'The user develops with Unreal Engine 5. Unless asked otherwise, give C++ (UCLASS/UPROPERTY/UFUNCTION) and say how to do the same in Blueprint when it is simpler.'],
        ['slug' => 'cocos',   'name' => 'Cocos Creator', 'language' => 'TypeScript',              'prompt_hint' => 'The user develops with Cocos Creator 3.x. Unless asked otherwise, give TypeScript components (@ccclass, @property) and use Cocos Creator editor terms.'],
        ['slug' => 'phaser3', 'name' => 'Phaser 3',      'language' => 'JavaScript / TypeScript', 'prompt_hint' => 'The user develops with Phaser 3. Unless asked otherwise, give modern JavaScript (ES modules, Scene classes, Arcade Physics) for Phaser 3.60 or newer.'],
        ['slug' => 'threejs', 'name' => 'Three.js',      'language' => 'JavaScript / TypeScript', 'prompt_hint' => 'The user develops with Three.js. Unless asked otherwise, give modern JavaScript (ES modules, current Three.js API) and mention performance on mobile browsers.'],
        ['slug' => 'defold',  'name' => 'Defold',        'language' => 'Lua',                     'prompt_hint' => 'The user develops with Defold. Unless asked otherwise, give Lua scripts using Defold messages and game objects, and use Defold editor terms.'],
        ['slug' => 'pygame',  'name' => 'Pygame',        'language' => 'Python',                  'prompt_hint' => 'The user develops with Pygame. Unless asked otherwise, give Python 3 code for pygame 2 (or pygame-ce) with a clear game loop.'],
    ],

    'categories' => [
        ['slug' => 'debug',        'icon' => '🐛', 'name' => ['vi' => 'Sửa lỗi',               'en' => 'Debugging',            'de' => 'Fehlersuche']],
        ['slug' => 'gameplay',     'icon' => '💻', 'name' => ['vi' => 'Code gameplay',         'en' => 'Gameplay code',        'de' => 'Gameplay-Code']],
        ['slug' => 'design',       'icon' => '📝', 'name' => ['vi' => 'Ý tưởng và GDD',        'en' => 'Ideas and GDD',        'de' => 'Ideen und GDD']],
        ['slug' => 'balance',      'icon' => '⚖️', 'name' => ['vi' => 'Cân bằng game',         'en' => 'Game balance',         'de' => 'Balancing']],
        ['slug' => 'performance',  'icon' => '🚀', 'name' => ['vi' => 'Tối ưu hiệu năng',      'en' => 'Performance',          'de' => 'Performance']],
        ['slug' => 'narrative',    'icon' => '📖', 'name' => ['vi' => 'Cốt truyện và nội dung', 'en' => 'Story and content',   'de' => 'Story und Inhalte']],
        ['slug' => 'monetization', 'icon' => '💰', 'name' => ['vi' => 'Kiếm tiền',             'en' => 'Monetization',         'de' => 'Monetarisierung']],
        ['slug' => 'publishing',   'icon' => '📣', 'name' => ['vi' => 'Phát hành và ASO',      'en' => 'Publishing and ASO',   'de' => 'Veröffentlichung und ASO']],
    ],

    'prompts' => [
        // ---------- debug ----------
        [
            'slug' => 'debug-script-error', 'category' => 'debug', 'is_featured' => true,
            'title' => ['vi' => 'Tìm và sửa lỗi trong script', 'en' => 'Find and fix a script error'],
            'description' => ['vi' => 'Có thông báo lỗi hoặc code chạy sai.', 'en' => 'You have an error message or code that misbehaves.'],
            'body' => [
                'vi' => "Tôi dùng {engine}. Đoạn code dưới đây bị lỗi.\nHiện tượng: [mô tả điều xảy ra và điều bạn mong muốn]\nThông báo lỗi: [dán nguyên văn lỗi]\n\nHãy: 1) chỉ ra nguyên nhân, 2) đưa code đã sửa, 3) giải thích ngắn vì sao sửa như vậy.\n\nCode:\n[dán đoạn code liên quan]",
                'en' => "I use {engine}. The code below has a bug.\nWhat happens: [describe what happens and what you expected]\nError message: [paste the exact error]\n\nPlease: 1) find the cause, 2) give the fixed code, 3) briefly explain the fix.\n\nCode:\n[paste the relevant code]",
            ],
        ],
        [
            'slug' => 'debug-collision', 'category' => 'debug',
            'title' => ['vi' => 'Va chạm (collision) không hoạt động', 'en' => 'Collision does not work'],
            'description' => ['vi' => 'Vật thể đi xuyên nhau hoặc không nhận sự kiện va chạm.', 'en' => 'Objects pass through each other or no collision event fires.'],
            'body' => [
                'vi' => "Trong {engine}, [vật A] và [vật B] không va chạm với nhau (hoặc không nhận sự kiện va chạm).\nCách tôi thiết lập: [collider/body, layer/mask, kiểu rigidbody...]\n\nLiệt kê các nguyên nhân thường gặp theo thứ tự nên kiểm tra, cách kiểm tra từng cái trong editor, và đoạn code mẫu bắt sự kiện va chạm đúng cách.",
                'en' => "In {engine}, [object A] and [object B] do not collide (or no collision event fires).\nMy setup: [colliders/bodies, layers/masks, rigidbody type...]\n\nList the usual causes in the order I should check them, how to check each one in the editor, and a sample of correct collision handling code.",
            ],
        ],
        [
            'slug' => 'debug-explain-code', 'category' => 'debug',
            'title' => ['vi' => 'Giải thích một đoạn code', 'en' => 'Explain a piece of code'],
            'description' => ['vi' => 'Đọc hiểu code của người khác hoặc source game đã mua.', 'en' => 'Understand someone else\'s code or a source game you bought.'],
            'body' => [
                'vi' => "Giải thích đoạn code {engine} dưới đây cho người mới: nó làm gì, luồng chạy theo thứ tự nào, các biến quan trọng là gì, và chỗ nào dễ gây lỗi khi tôi sửa.\n\n[dán code]",
                'en' => "Explain the {engine} code below for a beginner: what it does, the order it runs in, the key variables, and where it is easy to break when I change it.\n\n[paste code]",
            ],
        ],

        // ---------- gameplay ----------
        [
            'slug' => 'gameplay-player-movement', 'category' => 'gameplay', 'is_featured' => true,
            'title' => ['vi' => 'Script di chuyển và nhảy cho nhân vật', 'en' => 'Player movement and jump script'],
            'description' => ['vi' => 'Platformer 2D: chạy, nhảy, nhảy 2 lần, coyote time.', 'en' => '2D platformer: run, jump, double jump, coyote time.'],
            'body' => [
                'vi' => "Viết script {engine} cho nhân vật platformer 2D: chạy trái/phải, nhảy, nhảy 2 lần, coyote time 0,1 giây và jump buffer.\nYêu cầu: tách các biến (tốc độ, lực nhảy, trọng lực) để chỉnh được trong editor, có comment ngắn, và hướng dẫn gắn script vào scene.",
                'en' => "Write a {engine} script for a 2D platformer character: run left/right, jump, double jump, 0.1 s coyote time and jump buffering.\nRequirements: expose speed, jump force and gravity so they can be tuned in the editor, add short comments, and explain how to attach it in the scene.",
            ],
        ],
        [
            'slug' => 'gameplay-state-machine', 'category' => 'gameplay',
            'title' => ['vi' => 'State machine cho nhân vật hoặc AI quái', 'en' => 'State machine for a character or enemy AI'],
            'description' => ['vi' => 'Idle, đi tuần, đuổi theo, tấn công...', 'en' => 'Idle, patrol, chase, attack...'],
            'body' => [
                'vi' => "Thiết kế và viết state machine bằng {engine} cho [nhân vật/quái] với các trạng thái: [ví dụ: đứng yên, đi tuần, đuổi theo, tấn công, chết].\nNêu điều kiện chuyển trạng thái, viết code dễ thêm trạng thái mới, và vẽ sơ đồ chuyển trạng thái bằng văn bản.",
                'en' => "Design and write a state machine in {engine} for [character/enemy] with these states: [e.g. idle, patrol, chase, attack, dead].\nList the transition conditions, write code that makes adding states easy, and draw the state diagram in text.",
            ],
        ],
        [
            'slug' => 'gameplay-save-system', 'category' => 'gameplay',
            'title' => ['vi' => 'Hệ thống lưu và tải game', 'en' => 'Save and load system'],
            'description' => ['vi' => 'Lưu tiến trình, cài đặt, nhiều slot.', 'en' => 'Save progress, settings, multiple slots.'],
            'body' => [
                'vi' => "Viết hệ thống lưu/tải game bằng {engine} cho dữ liệu: [ví dụ: level, vàng, vật phẩm, cài đặt âm thanh].\nYêu cầu: lưu dạng JSON, hỗ trợ [số] slot, có phiên bản dữ liệu để nâng cấp sau này, xử lý file hỏng. Chạy trên [nền tảng].",
                'en' => "Write a save/load system in {engine} for: [e.g. level, gold, items, audio settings].\nRequirements: JSON format, [number] slots, a data version for future migrations, and handling of corrupted files. Target platform: [platform].",
            ],
        ],

        // ---------- design ----------
        [
            'slug' => 'design-one-page-gdd', 'category' => 'design', 'is_featured' => true,
            'title' => ['vi' => 'GDD một trang', 'en' => 'One-page GDD'],
            'description' => ['vi' => 'Chốt ý tưởng thành tài liệu ngắn để bắt tay làm.', 'en' => 'Turn an idea into a short document you can build from.'],
            'body' => [
                'vi' => "Lập GDD một trang cho game [thể loại] trên [nền tảng], ý tưởng: [mô tả 1-2 câu].\nGồm: core loop, 3 tính năng chính, tiến trình người chơi, cách kiếm tiền, đối tượng người chơi, và phạm vi MVP làm được trong [số] tuần bởi [số] người. Trình bày bằng tiêu đề và gạch đầu dòng.",
                'en' => "Write a one-page GDD for a [genre] game on [platform]. Idea: [1-2 sentences].\nInclude: core loop, 3 key features, player progression, monetization, target players, and an MVP scope that [number] people can build in [number] weeks. Use headings and bullet points.",
            ],
        ],
        [
            'slug' => 'design-core-loop', 'category' => 'design',
            'title' => ['vi' => 'Cải thiện core loop', 'en' => 'Improve the core loop'],
            'description' => ['vi' => 'Game chơi nhanh chán, người chơi không quay lại.', 'en' => 'The game gets boring fast and players do not come back.'],
            'body' => [
                'vi' => "Core loop hiện tại của game tôi: [mô tả]. Người chơi thường bỏ sau [thời gian/level].\nPhân tích vì sao loop này nhanh chán và đề xuất 5 thay đổi cụ thể (ưu tiên thay đổi rẻ, làm nhanh), mỗi thay đổi nêu kỳ vọng tác động và cách đo.",
                'en' => "My game's current core loop: [describe]. Players usually quit after [time/level].\nAnalyse why this loop gets boring and suggest 5 concrete changes (cheap, quick ones first), each with the expected impact and how to measure it.",
            ],
        ],
        [
            'slug' => 'design-level-ideas', 'category' => 'design',
            'title' => ['vi' => 'Ý tưởng level và độ khó tăng dần', 'en' => 'Level ideas with a difficulty curve'],
            'description' => ['vi' => 'Lên danh sách màn chơi có nhịp độ hợp lý.', 'en' => 'Plan a list of levels with good pacing.'],
            'body' => [
                'vi' => "Game [thể loại] của tôi có các cơ chế: [liệt kê]. Đề xuất [số] level đầu tiên: mỗi level giới thiệu hoặc kết hợp cơ chế nào, mục tiêu, độ khó (1-10), và điểm nhấn. Đảm bảo người chơi mới học dần, không bị quá tải.",
                'en' => "My [genre] game has these mechanics: [list]. Propose the first [number] levels: which mechanic each one introduces or combines, the goal, difficulty (1-10) and the highlight. New players should learn gradually without overload.",
            ],
        ],

        // ---------- balance ----------
        [
            'slug' => 'balance-stats-table', 'category' => 'balance',
            'title' => ['vi' => 'Cân bằng bảng chỉ số', 'en' => 'Balance a stats table'],
            'description' => ['vi' => 'Vũ khí, nhân vật hoặc quái mạnh yếu chênh lệch.', 'en' => 'Weapons, characters or enemies are uneven.'],
            'body' => [
                'vi' => "Đây là bảng chỉ số [vũ khí/nhân vật/quái] trong game của tôi:\n[dán bảng]\n\nChỉ ra chỗ mất cân bằng (kèm phép tính DPS hoặc giá trị/giá tiền), đề xuất bảng giá trị mới và giải thích nguyên tắc cân bằng đã dùng.",
                'en' => "Here is the [weapon/character/enemy] stats table of my game:\n[paste table]\n\nPoint out the imbalances (with DPS or value-per-cost maths), propose a new table and explain the balancing rules you used.",
            ],
        ],
        [
            'slug' => 'balance-level-curve', 'category' => 'balance',
            'title' => ['vi' => 'Công thức kinh nghiệm và level', 'en' => 'XP and level curve'],
            'description' => ['vi' => 'Bao lâu thì lên level, chỉ số tăng thế nào.', 'en' => 'How long a level takes and how stats grow.'],
            'body' => [
                'vi' => "Thiết kế công thức kinh nghiệm cần để lên level 1 đến [level tối đa] cho game [thể loại], mục tiêu: level [x] sau khoảng [thời gian chơi]. Đưa công thức, bảng 10 mốc tiêu biểu, và công thức tăng chỉ số theo level. Có thể dùng được trong {engine}.",
                'en' => "Design the XP needed for levels 1 to [max level] in a [genre] game, aiming for level [x] after about [play time]. Give the formula, a table of 10 milestones, and a stat growth formula per level that I can use in {engine}.",
            ],
        ],
        [
            'slug' => 'balance-economy', 'category' => 'balance',
            'title' => ['vi' => 'Cân bằng kinh tế trong game', 'en' => 'Balance the in-game economy'],
            'description' => ['vi' => 'Vàng, tài nguyên bị lạm phát hoặc thiếu.', 'en' => 'Gold or resources inflate or run short.'],
            'body' => [
                'vi' => "Kinh tế game của tôi: nguồn thu [liệt kê nguồn vàng/tài nguyên và lượng mỗi lần], nơi tiêu [liệt kê và giá]. Vấn đề: [ví dụ: người chơi dư vàng sau 2 giờ].\nPhân tích dòng tiền vào/ra theo thời gian chơi và đề xuất điều chỉnh cụ thể kèm số liệu.",
                'en' => "My game economy: sources [list gold/resource sources and amounts], sinks [list and prices]. Problem: [e.g. players have too much gold after 2 hours].\nAnalyse the inflow/outflow over play time and propose concrete changes with numbers.",
            ],
        ],

        // ---------- performance ----------
        [
            'slug' => 'performance-fps-drop', 'category' => 'performance',
            'title' => ['vi' => 'Game tụt FPS', 'en' => 'The game drops FPS'],
            'description' => ['vi' => 'Giật lag ở một cảnh hoặc trên máy yếu.', 'en' => 'Stutter in a scene or on low-end devices.'],
            'body' => [
                'vi' => "Game {engine} của tôi tụt FPS khi [tình huống], thiết bị [tên máy/cấu hình], FPS khoảng [số].\nLiệt kê nguyên nhân khả dĩ theo thứ tự nên kiểm tra, cách đo bằng profiler của {engine}, và cách sửa cho từng nguyên nhân.",
                'en' => "My {engine} game drops FPS when [situation], on [device/specs], around [number] FPS.\nList the likely causes in the order to check, how to measure each with the {engine} profiler, and how to fix each one.",
            ],
        ],
        [
            'slug' => 'performance-build-size', 'category' => 'performance',
            'title' => ['vi' => 'Giảm dung lượng bản build', 'en' => 'Reduce build size'],
            'description' => ['vi' => 'File APK/web quá nặng.', 'en' => 'The APK or web build is too large.'],
            'body' => [
                'vi' => "Bản build {engine} cho [Android/iOS/Web] của tôi nặng [số] MB, mục tiêu dưới [số] MB. Game có [mô tả: số ảnh, âm thanh, font...].\nĐưa danh sách việc cần làm theo mức tiết kiệm từ nhiều đến ít, kèm cách làm cụ thể trong {engine}.",
                'en' => "My {engine} build for [Android/iOS/Web] is [number] MB; the target is under [number] MB. The game has [describe: images, audio, fonts...].\nGive a to-do list ordered by savings, with the exact steps in {engine}.",
            ],
        ],
        [
            'slug' => 'performance-object-pool', 'category' => 'performance',
            'title' => ['vi' => 'Object pooling cho đạn và hiệu ứng', 'en' => 'Object pooling for bullets and effects'],
            'description' => ['vi' => 'Tạo/xóa đối tượng liên tục gây giật.', 'en' => 'Creating and destroying objects causes stutter.'],
            'body' => [
                'vi' => "Viết hệ thống object pool bằng {engine} cho [đạn/hiệu ứng/quái], khoảng [số] đối tượng cùng lúc. Có hàm lấy/trả đối tượng, tự mở rộng khi thiếu, reset trạng thái khi tái sử dụng, và ví dụ dùng khi bắn đạn.",
                'en' => "Write an object pool in {engine} for [bullets/effects/enemies], about [number] objects at once. Include get/release, growing when empty, resetting state on reuse, and an example of using it when firing.",
            ],
        ],

        // ---------- narrative ----------
        [
            'slug' => 'narrative-story-outline', 'category' => 'narrative',
            'title' => ['vi' => 'Dàn ý cốt truyện', 'en' => 'Story outline'],
            'description' => ['vi' => 'Thế giới, nhân vật chính, các hồi truyện.', 'en' => 'World, main character, story acts.'],
            'body' => [
                'vi' => "Viết dàn ý cốt truyện cho game [thể loại], bối cảnh [mô tả], giọng văn [ví dụ: hài hước/u tối]. Gồm: thế giới, nhân vật chính và mục tiêu, phản diện, 3 hồi truyện gắn với tiến trình gameplay, và cái kết. Ngắn gọn, mỗi phần tối đa 5 dòng.",
                'en' => "Write a story outline for a [genre] game set in [setting], tone [e.g. funny/dark]. Include: the world, the hero and their goal, the antagonist, 3 acts tied to gameplay progression, and the ending. Keep each part to 5 lines max.",
            ],
        ],
        [
            'slug' => 'narrative-npc-dialogue', 'category' => 'narrative',
            'title' => ['vi' => 'Hội thoại NPC', 'en' => 'NPC dialogue'],
            'description' => ['vi' => 'Lời thoại có lựa chọn, dễ đưa vào game.', 'en' => 'Branching lines that are easy to put in the game.'],
            'body' => [
                'vi' => "Viết hội thoại giữa người chơi và NPC [tên, tính cách] trong tình huống [mô tả]. Có 2-3 lựa chọn trả lời dẫn tới kết quả khác nhau. Trình bày dạng JSON (id, speaker, text, choices[] có next_id) để tôi đưa vào {engine}.",
                'en' => "Write a dialogue between the player and NPC [name, personality] in this situation: [describe]. Give 2-3 reply choices leading to different outcomes. Output JSON (id, speaker, text, choices[] with next_id) so I can load it in {engine}.",
            ],
        ],
        [
            'slug' => 'narrative-item-descriptions', 'category' => 'narrative',
            'title' => ['vi' => 'Tên và mô tả vật phẩm', 'en' => 'Item names and descriptions'],
            'description' => ['vi' => 'Đặt tên vũ khí, kỹ năng, vật phẩm có chất riêng.', 'en' => 'Distinctive names for weapons, skills and items.'],
            'body' => [
                'vi' => "Đặt tên và viết mô tả 1 câu cho [số] [vũ khí/kỹ năng/vật phẩm] trong game [thể loại], bối cảnh [mô tả]. Mỗi mục có: tên, độ hiếm, mô tả, chỉ số gợi ý. Trình bày dạng bảng.",
                'en' => "Name and write a one-line description for [number] [weapons/skills/items] in a [genre] game set in [setting]. Each entry: name, rarity, description, suggested stats. Use a table.",
            ],
        ],

        // ---------- monetization ----------
        [
            'slug' => 'monetization-plan', 'category' => 'monetization',
            'title' => ['vi' => 'Kế hoạch kiếm tiền cho game', 'en' => 'Monetization plan'],
            'description' => ['vi' => 'Quảng cáo, mua trong game, hay bán trả phí.', 'en' => 'Ads, in-app purchases or premium.'],
            'body' => [
                'vi' => "Game của tôi: [thể loại], [nền tảng], người chơi chủ yếu ở [thị trường], một phiên chơi khoảng [thời gian].\nĐề xuất mô hình kiếm tiền phù hợp (quảng cáo, IAP, premium hoặc kết hợp), vị trí đặt quảng cáo/gói bán không làm phiền người chơi, giá gợi ý, và chỉ số cần theo dõi.",
                'en' => "My game: [genre], [platform], players mainly in [market], a session lasts about [time].\nSuggest a suitable model (ads, IAP, premium or a mix), where to place ads/offers without annoying players, suggested prices, and the metrics to track.",
            ],
        ],
        [
            'slug' => 'monetization-rewarded-ads', 'category' => 'monetization',
            'title' => ['vi' => 'Tích hợp quảng cáo có thưởng', 'en' => 'Integrate rewarded ads'],
            'description' => ['vi' => 'Xem quảng cáo nhận thưởng, đúng chính sách.', 'en' => 'Watch an ad for a reward, policy-compliant.'],
            'body' => [
                'vi' => "Hướng dẫn tích hợp quảng cáo có thưởng [AdMob/Unity Ads/khác] vào game {engine} trên [Android/iOS]: các bước cài SDK, code hiện quảng cáo và trao thưởng chỉ khi xem xong, xử lý khi không tải được quảng cáo, và các lỗi chính sách thường gặp.",
                'en' => "Explain how to add rewarded ads with [AdMob/Unity Ads/other] to my {engine} game on [Android/iOS]: SDK setup steps, code that shows the ad and grants the reward only after completion, handling ad load failures, and common policy mistakes.",
            ],
        ],
        [
            'slug' => 'monetization-iap-shop', 'category' => 'monetization',
            'title' => ['vi' => 'Thiết kế cửa hàng trong game', 'en' => 'Design the in-game shop'],
            'description' => ['vi' => 'Gói vật phẩm, giá, ưu đãi lần đầu.', 'en' => 'Bundles, prices, first-purchase offers.'],
            'body' => [
                'vi' => "Thiết kế cửa hàng trong game [thể loại] với tiền tệ [tên]. Đề xuất 5-7 gói bán (nội dung, giá theo USD và VND, giá trị so với gói rẻ nhất), ưu đãi lần mua đầu, và cách trình bày để người chơi dễ chọn. Tránh thiết kế pay-to-win.",
                'en' => "Design the shop for a [genre] game with currency [name]. Propose 5-7 bundles (contents, price in USD, value compared with the cheapest bundle), a first-purchase offer, and a layout that makes choosing easy. Avoid pay-to-win.",
            ],
        ],

        // ---------- publishing ----------
        [
            'slug' => 'publishing-store-listing', 'category' => 'publishing',
            'title' => ['vi' => 'Mô tả cửa hàng và từ khóa (ASO)', 'en' => 'Store listing and keywords (ASO)'],
            'description' => ['vi' => 'Tiêu đề, mô tả ngắn, mô tả dài cho Google Play/App Store.', 'en' => 'Title, short and long description for Google Play/App Store.'],
            'body' => [
                'vi' => "Viết nội dung trang Google Play cho game [tên], thể loại [thể loại], điểm nổi bật: [liệt kê].\nGồm: tiêu đề (tối đa 30 ký tự), mô tả ngắn (tối đa 80 ký tự), mô tả dài 4 đoạn có gạch đầu dòng, và 10 từ khóa nên nhắm. Viết bằng [tiếng Việt/tiếng Anh].",
                'en' => "Write the Google Play listing for [name], a [genre] game. Highlights: [list].\nInclude: title (max 30 characters), short description (max 80 characters), a 4-paragraph long description with bullet points, and 10 target keywords. Language: [language].",
            ],
        ],
        [
            'slug' => 'publishing-launch-checklist', 'category' => 'publishing',
            'title' => ['vi' => 'Checklist trước khi phát hành', 'en' => 'Pre-launch checklist'],
            'description' => ['vi' => 'Không quên bước nào khi đưa game lên store.', 'en' => 'Do not miss a step when shipping to a store.'],
            'body' => [
                'vi' => "Lập checklist phát hành game {engine} lên [Google Play/App Store/Steam/web]: kỹ thuật (build, ký app, kích thước, quyền), nội dung store (ảnh, video, chính sách quyền riêng tư), test, phân tích và theo dõi lỗi, và việc cần làm trong tuần đầu sau phát hành.",
                'en' => "Make a launch checklist for a {engine} game on [Google Play/App Store/Steam/web]: technical (build, signing, size, permissions), store assets (screenshots, video, privacy policy), testing, analytics and crash reporting, and what to do in the first week after launch.",
            ],
        ],
        [
            'slug' => 'publishing-trailer-script', 'category' => 'publishing',
            'title' => ['vi' => 'Kịch bản trailer 30 giây', 'en' => '30-second trailer script'],
            'description' => ['vi' => 'Video giới thiệu cho store và mạng xã hội.', 'en' => 'A video for the store page and social media.'],
            'body' => [
                'vi' => "Viết kịch bản trailer 30 giây cho game [tên], thể loại [thể loại], điểm hấp dẫn nhất: [mô tả]. Chia theo từng 3-5 giây: cảnh quay gameplay, chữ trên màn hình, âm thanh. 3 giây đầu phải giữ chân người xem. Có thêm bản cắt 15 giây cho TikTok/Reels.",
                'en' => "Write a 30-second trailer script for [name], a [genre] game. Its biggest hook: [describe]. Break it into 3-5 second beats: gameplay shot, on-screen text, audio. The first 3 seconds must hook viewers. Add a 15-second cut for TikTok/Reels.",
            ],
        ],
    ],
];
