<?php
/**
 * Конфигурация бота
 */

// Токен от @BotFather
$botToken = '8212359042:AAESrIjZC1cgydeGwxbCnLbdZ0XiSuroMPc';

// ID администратора (твой Telegram ID)
$adminId = '615528360';

// URL сайта
$siteUrl = 'https://мояолекма.рф';

// Конфигурация
if (!defined('BOT_CONFIG')) {
    define('BOT_CONFIG', [
        'bot_token' => $botToken,
        'admin_id' => $adminId,
        'site_url' => $siteUrl
    ]);
}
