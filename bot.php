<?php
/**
 * Telegram Bot для myaolekma.rf
 * PHP версия для shared-хостинга
 */

require_once __DIR__ . '/config/config.php';

// Получаем данные от Telegram
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['message']) && !isset($data['callback_query'])) {
    http_response_code(200);
    exit('OK');
}

// Логирование
$logFile = __DIR__ . '/bot.log';
file_put_contents($logFile, date('Y-m-d H:i:s') . " " . $input . "\n", FILE_APPEND);

// Обработка сообщений
if (isset($data['message'])) {
    $message = $data['message'];
    $chatId = $message['chat']['id'];
    $text = $message['text'] ?? '';
    $userName = $message['from']['first_name'] ?? 'друг';
    
    // Команда /start
    if ($text === '/start') {
        sendStartMessage($chatId, $userName);
    }
    // Главное меню
    elseif ($text === '📝 Добавить на сайт') {
        showAddMenu($chatId);
    }
    elseif ($text === '📢 Реклама') {
        showAdvertising($chatId);
    }
    elseif ($text === '🤝 Сотрудничество') {
        showPartnership($chatId);
    }
    elseif ($text === '🔐 Моя организация') {
        showClaimAccess($chatId);
    }
    elseif ($text === '💬 Обратная связь') {
        showFeedback($chatId);
    }
    elseif ($text === '❓ FAQ') {
        showFAQ($chatId);
    }
    elseif ($text === '🏠 Главное меню') {
        sendStartMessage($chatId, $userName);
    }
    // Обработка текста (если пользователь в режиме заполнения)
    else {
        handleUserInput($chatId, $text, $userName);
    }
}

// Обработка inline кнопок
elseif (isset($data['callback_query'])) {
    $query = $data['callback_query'];
    $chatId = $query['message']['chat']['id'];
    $data = $query['data'];
    
    handleCallback($chatId, $data);
}

http_response_code(200);
echo 'OK';

// ============ ФУНКЦИИ ============

function sendStartMessage($chatId, $userName) {
    $text = "👋 Привет, {$userName}!\n\n" .
            "Я помогу вам разместить информацию на сайте *мояолекма.рф* — справочнике по Олёкминскому району.\n\n" .
            "Выберите, чем я могу помочь:";
    
    $keyboard = [
        'keyboard' => [
            ['📝 Добавить на сайт'],
            ['📢 Реклама', '🤝 Сотрудничество'],
            ['🔐 Моя организация', '💬 Обратная связь'],
            ['❓ FAQ']
        ],
        'resize_keyboard' => true
    ];
    
    sendMessage($chatId, $text, $keyboard);
}

function showAddMenu($chatId) {
    $text = "📝 *Что хотите добавить на сайт?*\n\n" .
            "Выберите тип контента:";
    
    $keyboard = [
        'inline_keyboard' => [
            [
                ['text' => '🏢 Организацию', 'callback_data' => 'add:organization'],
                ['text' => '📰 Новость', 'callback_data' => 'add:news']
            ],
            [
                ['text' => '🛠 Услугу', 'callback_data' => 'add:service'],
                ['text' => '📋 Объявление', 'callback_data' => 'add:ad']
            ],
            [
                ['text' => '🏠 Дом/недвижимость', 'callback_data' => 'add:house']
            ],
            [
                ['text' => '❌ Отмена', 'callback_data' => 'cancel']
            ]
        ]
    ];
    
    sendMessage($chatId, $text, $keyboard);
}

function handleCallback($chatId, $data) {
    if (strpos($data, 'add:') === 0) {
        $type = substr($data, 4);
        showAddOptions($chatId, $type);
    }
    elseif ($data === 'self_register') {
        $text = "🔗 *Зарегистрируйтесь самостоятельно*\n\n" .
                "Перейдите на сайт и заполните форму:\n" .
                BOT_CONFIG['site_url'] . "/add\n\n" .
                "После регистрации вы сможете управлять своими объявлениями в личном кабинете.";
        sendMessage($chatId, $text, getMainMenu());
    }
    elseif ($data === 'via_admin') {
        startAdminForm($chatId);
    }
    elseif ($data === 'cancel') {
        sendMessage($chatId, "❌ Отменено", getMainMenu());
    }
}

function showAddOptions($chatId, $type) {
    $types = [
        'organization' => 'организацию',
        'news' => 'новость',
        'service' => 'услугу',
        'ad' => 'объявление',
        'house' => 'дом/недвижимость'
    ];
    
    $typeName = $types[$type] ?? 'контент';
    
    $text = "✅ Вы выбрали: *{$typeName}*\n\n" .
            "Как вы хотите добавить информацию?";
    
    $keyboard = [
        'inline_keyboard' => [
            [
                ['text' => '📝 Самостоятельно', 'callback_data' => 'self_register'],
                ['text' => '👨‍💼 Через админа', 'callback_data' => 'via_admin']
            ],
            [
                ['text' => '❌ Отмена', 'callback_data' => 'cancel']
            ]
        ]
    ];
    
    sendMessage($chatId, $text, $keyboard);
}

function startAdminForm($chatId) {
    // Сохраняем состояние в сессии (в файле)
    setUserState($chatId, 'waiting_name');
    
    $text = "👨‍💼 *Добавление через администратора*\n\n" .
            "Я задам вам несколько вопросов, а администратор разместит информацию на сайте.\n\n" .
            "*Шаг 1/5:* Введите название (организации, услуги, объявления):";
    
    sendMessage($chatId, $text);
}

function handleUserInput($chatId, $text, $userName) {
    $state = getUserState($chatId);
    
    if (!$state) {
        sendStartMessage($chatId, $userName);
        return;
    }
    
    $data = getUserData($chatId);
    
    switch ($state) {
        case 'waiting_name':
            $data['name'] = $text;
            setUserData($chatId, $data);
            setUserState($chatId, 'waiting_description');
            sendMessage($chatId, "*Шаг 2/5:* Введите описание:");
            break;
            
        case 'waiting_description':
            $data['description'] = $text;
            setUserData($chatId, $data);
            setUserState($chatId, 'waiting_contacts');
            sendMessage($chatId, "*Шаг 3/5:* Введите контактные данные (телефон, email):");
            break;
            
        case 'waiting_contacts':
            $data['contacts'] = $text;
            setUserData($chatId, $data);
            setUserState($chatId, 'waiting_address');
            sendMessage($chatId, "*Шаг 4/5:* Введите адрес (или напишите 'нет')");
            break;
            
        case 'waiting_address':
            $data['address'] = $text;
            setUserData($chatId, $data);
            setUserState($chatId, 'waiting_photo');
            
            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '📎 Прикрепить фото', 'callback_data' => 'send_photo'],
                        ['text' => '⏭ Пропустить', 'callback_data' => 'skip_photo']
                    ]
                ]
            ];
            
            sendMessage($chatId, "*Шаг 5/5:* Хотите прикрепить фото?", $keyboard);
            break;
            
        case 'waiting_feedback':
            // Отправляем обратную связь админу
            sendToAdmin("💬 *Обратная связь*\n\n" .
                       "От: {$userName}\n" .
                       "ID: {$chatId}\n\n" .
                       "Сообщение:\n{$text}");
            
            clearUserState($chatId);
            sendMessage($chatId, "✅ Спасибо! Ваше сообщение отправлено администратору.", getMainMenu());
            break;
    }
}

function showAdvertising($chatId) {
    $text = "📢 *Реклама на сайте*\n\n" .
            "Мы предлагаем:\n" .
            "• Баннеры на главной странице\n" .
            "• Рекламные статьи\n" .
            "• Продвижение организаций\n\n" .
            "Оставьте заявку — администратор свяжется с вами.";
    
    setUserState($chatId, 'waiting_advertising');
    sendMessage($chatId, $text);
    sendMessage($chatId, "Опишите, какую рекламу хотите разместить:");
}

function showPartnership($chatId) {
    $text = "🤝 *Сотрудничество*\n\n" .
            "Мы открыты для предложений о партнёрстве:\n" .
            "• Информационное сотрудничество\n" .
            "• Техническая поддержка\n" .
            "• Другие предложения\n\n" .
            "Опишите ваше предложение:";
    
    setUserState($chatId, 'waiting_partnership');
    sendMessage($chatId, $text);
}

function showClaimAccess($chatId) {
    $text = "🔐 *Получение доступа к организации*\n\n" .
            "Если ваша организация уже есть на сайте, вы можете получить права на управление.\n\n" .
            "Введите название организации как она указана на сайте:";
    
    setUserState($chatId, 'waiting_claim_org');
    sendMessage($chatId, $text);
}

function showFeedback($chatId) {
    $text = "💬 *Обратная связь*\n\n" .
            "Есть вопросы, замечания или предложения?\n" .
            "Напишите нам — мы обязательно ответим!";
    
    setUserState($chatId, 'waiting_feedback');
    sendMessage($chatId, $text);
}

function showFAQ($chatId) {
    $text = "❓ *Частые вопросы*\n\n" .
            "*Как добавить организацию?*\n" .
            "Нажмите '📝 Добавить на сайт' → выберите тип → следуйте инструкциям.\n\n" .
            "*Сколько стоит размещение?*\n" .
            "Базовое размещение бесплатно. Реклама — по тарифам.\n\n" .
            "*Как долго модерируется?*\n" .
            "Обычно в течение 24 часов.\n\n" .
            "Есть другие вопросы? Напишите в 'Обратную связь'!";
    
    sendMessage($chatId, $text, getMainMenu());
}

// ============ ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ============

function sendMessage($chatId, $text, $keyboard = null) {
    $data = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'Markdown'
    ];
    
    if ($keyboard) {
        if (isset($keyboard['keyboard'])) {
            $data['reply_markup'] = json_encode($keyboard);
        } else {
            $data['reply_markup'] = json_encode($keyboard);
        }
    }
    
    $url = "https://api.telegram.org/bot" . BOT_CONFIG['bot_token'] . "/sendMessage";
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = curl_exec($ch);
    curl_close($ch);
    
    return $result;
}

function sendToAdmin($text) {
    sendMessage(BOT_CONFIG['admin_id'], $text);
}

function getMainMenu() {
    return [
        'keyboard' => [
            ['📝 Добавить на сайт'],
            ['📢 Реклама', '🤝 Сотрудничество'],
            ['🔐 Моя организация', '💬 Обратная связь'],
            ['❓ FAQ']
        ],
        'resize_keyboard' => true
    ];
}

// Работа с сессиями (через файлы)
function getUserState($chatId) {
    $file = __DIR__ . '/data/state_' . $chatId . '.txt';
    return file_exists($file) ? file_get_contents($file) : null;
}

function setUserState($chatId, $state) {
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($dir . '/state_' . $chatId . '.txt', $state);
}

function clearUserState($chatId) {
    $file = __DIR__ . '/data/state_' . $chatId . '.txt';
    if (file_exists($file)) unlink($file);
    
    $dataFile = __DIR__ . '/data/data_' . $chatId . '.json';
    if (file_exists($dataFile)) unlink($dataFile);
}

function getUserData($chatId) {
    $file = __DIR__ . '/data/data_' . $chatId . '.json';
    if (file_exists($file)) {
        return json_decode(file_get_contents($file), true) ?: [];
    }
    return [];
}

function setUserData($chatId, $data) {
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($dir . '/data_' . $chatId . '.json', json_encode($data));
}
