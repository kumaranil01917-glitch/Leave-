<?php
// --- CONFIGURATION ---
define('BOT_TOKEN', '7971542540:AAFhGNVttcaYujACg1AXiam8lzLk57U4f4U');
define('OWNER_ID', 7204275439);
define('OWNER_USERNAME', 'TG_KANHIYA');
define('CHANNEL_LINK', 'https://t.me/+ieqg8W8ajtRlZTg1');

// --- DATABASE FILE (JSON) ---
$dbFile = 'data.json';

// --- READ INCOMING UPDATE ---
$content = file_get_contents("php://input");
$update = json_decode($content, true);

if (!$update) {
    echo "Bot is working. Set Webhook to this URL.";
    exit;
}

// --- HELPER FUNCTION: SEND REQUEST ---
function apiRequest($method, $parameters) {
    $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/" . $method;
    $headers = ["Content-Type: application/json"];
    
    $handle = curl_init($url);
    curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($handle, CURLOPT_POST, true);
    curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($parameters));
    curl_setopt($handle, CURLOPT_HTTPHEADER, $headers);
    
    $result = curl_exec($handle);
    curl_close($handle);
    return json_decode($result, true);
}

// --- HELPER: UPDATE STATS ---
function updateStats($type) {
    global $dbFile;
    if (!file_exists($dbFile)) {
        file_put_contents($dbFile, json_encode(['removed' => 0, 'users' => []]));
    }
    $data = json_decode(file_get_contents($dbFile), true);
    
    if ($type == 'ban') {
        $data['removed'] = ($data['removed'] ?? 0) + 1;
    }
    
    file_put_contents($dbFile, json_encode($data));
    return $data['removed'];
}

// --- 1. HANDLE CHAT MEMBER UPDATES (Leave -> Ban) ---
if (isset($update['chat_member'])) {
    $chatMember = $update['chat_member'];
    $newStatus = $chatMember['new_chat_member']['status'];
    $user = $chatMember['new_chat_member']['user'];
    $chat = $chatMember['chat'];

    // Agar User LEAVE hua (status = left)
    if ($newStatus == 'left') {
        // Check karo ki ye bot khud to nahi hai
        if ($user['id'] != 7971542540) { // Bot ID hardcoded for safety
            
            // BAN USER
            $ban = apiRequest('banChatMember', [
                'chat_id' => $chat['id'],
                'user_id' => $user['id']
            ]);

            if ($ban['ok']) {
                $totalRemoved = updateStats('ban');
                
                // OWNER KO NOTIFY KARO
                apiRequest('sendMessage', [
                    'chat_id' => OWNER_ID,
                    'text' => "🚨 **Member Removed**\n\n👤 Name: " . $user['first_name'] . "\n📢 Channel: " . $chat['title'] . "\n✅ Status: Banned\n📊 Total Removed: " . $totalRemoved,
                    'parse_mode' => 'Markdown'
                ]);
            } else {
                // Agar Ban fail hua (Shayad bot admin nahi hai)
                apiRequest('sendMessage', [
                    'chat_id' => OWNER_ID,
                    'text' => "⚠️ **Ban Failed** for " . $user['first_name'] . "\nReason: Bot ko Admin banakar 'Ban Users' permission do!"
                ]);
            }
        }
    }
}

// --- 2. HANDLE JOIN REQUEST (Auto DM) ---
if (isset($update['chat_join_request'])) {
    $req = $update['chat_join_request'];
    $userId = $req['from']['id'];

    // Send DM
    apiRequest('sendMessage', [
        'chat_id' => $userId,
        'text' => "👋 **WELCOME TO MY CHANNEL**\n\nEXCLUSIVE CONTENT :- Link Click Karein 👇\n\n" . CHANNEL_LINK
    ]);
}

// --- 3. HANDLE COMMANDS (/start, /stats) ---
if (isset($update['message'])) {
    $message = $update['message'];
    $chatId = $message['chat']['id'];
    $text = $message['text'] ?? '';

    // START COMMAND
    if (strpos($text, '/start') === 0) {
        $welcomeText = "👋 **Wᴇʟᴄᴏᴍᴇ Tᴏ Aᴜᴛᴏ Lᴇᴀᴠᴇ & Rᴇᴍᴏᴠᴇ Bᴏᴛ!**\n\n" .
                       "🤖 I automatically secure your Channel/Group.\n" .
                       "If someone leaves, I **Remove (Ban)** them.\n\n" .
                       "⚙️ **How To Use:**\n" .
                       "1️⃣ Add me as Admin\n" .
                       "2️⃣ Give 'Ban Users' Permission\n\n" .
                       "👇 Tap buttons below:";

        $keyboard = [
            'inline_keyboard' => [
                [
                    ['text' => '➕ Add to Channel', 'url' => "https://t.me/BotUsername?startchannel=true&admin=post_messages+edit_messages+delete_messages+invite_users+ban_users"],
                    ['text' => '➕ Add to Group', 'url' => "https://t.me/BotUsername?startgroup=true&admin=post_messages+edit_messages+delete_messages+invite_users+ban_users"]
                ],
                [
                    ['text' => '👑 Owner', 'url' => "https://t.me/" . OWNER_USERNAME]
                ],
                [
                    ['text' => '❓ Help', 'callback_data' => 'help_cmd']
                ]
            ]
        ];

        apiRequest('sendMessage', [
            'chat_id' => $chatId,
            'text' => $welcomeText,
            'parse_mode' => 'Markdown',
            'reply_markup' => $keyboard
        ]);
    }

    // STATS COMMAND (Only for Owner)
    if (strpos($text, '/stats') === 0 && $message['from']['id'] == OWNER_ID) {
        // Read JSON file
        if (file_exists($dbFile)) {
            $data = json_decode(file_get_contents($dbFile), true);
            $count = $data['removed'] ?? 0;
        } else {
            $count = 0;
        }

        apiRequest('sendMessage', [
            'chat_id' => $chatId,
            'text' => "📊 **BOT STATISTICS**\n\n🚫 Total Members Removed/Banned: **" . $count . "**",
            'parse_mode' => 'Markdown'
        ]);
    }
}

// --- 4. HANDLE CALLBACK QUERY (Help Button) ---
if (isset($update['callback_query'])) {
    $callback = $update['callback_query'];
    
    if ($callback['data'] == 'help_cmd') {
        apiRequest('answerCallbackQuery', ['callback_query_id' => $callback['id']]);
        apiRequest('sendMessage', [
            'chat_id' => $callback['message']['chat']['id'],
            'text' => "❓ **Help:**\n\nBas mujhe Channel me add karo aur **Full Admin** bana do. Agar koi leave karega to main use Ban kar dunga."
        ]);
    }
}
?>
