<?php
/**
 * Telegram Bot 主类
 * PHP 5.6+ 兼容
 */

namespace App\Bot;

use Core\Database;
use Core\Cache;
use Core\Logger;

class TelegramBot
{
    private $token;
    private $config;
    private $offset = 0;
    private $updateInterval = 1;
    private $running = false;

    const COMMAND_PREFIX = '/';

    public function __construct($token, $config = [])
    {
        $this->token = $token;

        // 先用配置文件作为基础
        $this->config = array_merge([
            'bot_name' => 'ChannelSearchBot',
            'search_limit' => 20,
            'rate_limit_seconds' => 5,
        ], $config);

        // 如果配置文件里 search_limit 是默认值(20)，尝试从数据库读取
        $dbSearchLimit = Database::fetchColumn("SELECT setting_value FROM settings WHERE setting_key = 'search_limit'");
        $dbRateLimit = Database::fetchColumn("SELECT setting_value FROM settings WHERE setting_key = 'rate_limit_seconds'");

        // 只有当配置文件的值等于默认值时，才用数据库的值覆盖
        // 这样管理员在后台修改后就能生效
        if ($dbSearchLimit !== null && (int)($this->config['search_limit']) === 20) {
            $this->config['search_limit'] = (int)$dbSearchLimit;
        }
        if ($dbRateLimit !== null && (int)($this->config['rate_limit_seconds']) === 5) {
            $this->config['rate_limit_seconds'] = (int)$dbRateLimit;
        }
    }

    public function run()
    {
        $this->running = true;
        Logger::info('Bot 已启动');

        while ($this->running) {
            try {
                $updates = $this->getUpdates();
                foreach ($updates as $update) {
                    $this->handleUpdate($update);
                }
                sleep($this->updateInterval);
            } catch (\Throwable $e) {
                Logger::exception($e, 'Bot轮询异常');
                sleep(5);
            }
        }
    }

    public function stop()
    {
        $this->running = false;
        Logger::info('Bot 已停止');
    }

    private function getUpdates()
    {
        $url = "https://api.telegram.org/bot{$this->token}/getUpdates";
        $params = [
            'offset' => $this->offset,
            'timeout' => 30,
            'allowed_updates' => 'message,callback_query'
        ];
        $response = $this->httpGet($url, $params);
        if (!isset($response['ok']) || !$response['ok']) {
            Logger::error('Telegram API 错误', ['response' => $response]);
            return [];
        }
        return isset($response['result']) ? $response['result'] : [];
    }

    private function handleUpdate($update)
    {
        if (isset($update['update_id'])) {
            $this->offset = $update['update_id'] + 1;
        }
        if (isset($update['message'])) {
            $this->handleMessage($update['message']);
        }
        if (isset($update['callback_query'])) {
            $this->handleCallback($update['callback_query']);
        }
    }

    private function handleMessage($message)
    {
        $chatId = isset($message['chat']['id']) ? $message['chat']['id'] : 0;
        $text = isset($message['text']) ? $message['text'] : '';
        $userId = isset($message['from']['id']) ? $message['from']['id'] : 0;

        Logger::bot("收到消息", ['chat_id' => $chatId, 'text' => $text, 'user_id' => $userId]);

        $from = isset($message['from']) ? $message['from'] : [];
        $this->updateUser($from);

        // 检查是否发送了频道链接/用户名（自动收录）
        if (!empty($text) && strpos($text, self::COMMAND_PREFIX) !== 0) {
            $channelData = $this->parseChannelInput($text);
            if ($channelData['username'] || $channelData['chat_id']) {
                $this->handleChannelSubmission($chatId, $userId, $text);
                return;
            }
        }

        // 检查用户状态（等待输入频道）
        $state = $this->getUserState($userId);
        $stateVal = isset($state['state']) ? $state['state'] : '';
        if ($state && $stateVal === 'awaiting_channel' && !empty($text)) {
            $this->handleChannelSubmission($chatId, $userId, $text);
            return;
        }

        // 解析命令
        if (strpos($text, self::COMMAND_PREFIX) === 0) {
            $this->handleCommand($chatId, $text, $userId);
        } else {
            $this->handleSearch($chatId, $text, $userId);
        }
    }

    private function handleCommand($chatId, $text, $userId)
    {
        $parts = explode(' ', $text, 2);
        $command = strtolower(trim($parts[0], '/'));
        $args = isset($parts[1]) ? $parts[1] : '';

        if (!$this->checkRateLimit($userId, $command)) {
            $this->sendMessage($chatId, '⏳ 操作太频繁，请稍后再试');
            return;
        }

        switch ($command) {
            case 'start':
                $this->cmdStart($chatId);
                break;
            case 'help':
                $this->cmdHelp($chatId);
                break;
            case 'search':
                $this->cmdSearch($chatId, $args, $userId);
                break;
            case 'add':
                $this->cmdAdd($chatId, $userId);
                break;
            case 'list':
                $this->cmdList($chatId, $args);
                break;
            case 'cancel':
                $this->cmdCancel($chatId, $userId);
                break;
            default:
                $this->sendMessage($chatId, "❓ 未知命令，输入 /help 查看帮助");
        }
    }

    private function handleSearch($chatId, $query, $userId)
    {
        $query = trim($query);
        if (empty($query)) {
            $this->sendMessage($chatId, "🔍 请输入搜索关键词");
            return;
        }
        $this->cmdSearch($chatId, $query, $userId);
    }

    private function cmdStart($chatId)
    {
        $msg = "欢迎使用 **频道搜索机器人** 🔍\n\n";
        $msg .= "/search 关键词 - 搜索频道\n";
        $msg .= "/add - 提交频道\n";
        $msg .= "/list - 热门频道\n";
        $msg .= "/help - 帮助\n\n";
        $msg .= "直接输入关键词也可以搜索！\n";
        $msg .= "发送频道链接或用户名可自动收录！";
        $this->sendMessage($chatId, $msg);
    }

    private function cmdHelp($chatId)
    {
        $msg = "📖 **使用帮助**\n\n";
        $msg .= "🔍 搜索频道 - 直接输入关键词\n";
        $msg .= "➕ 提交频道 - 发送链接即可自动收录\n";
        $msg .= "📋 热门频道 - 输入 /list";
        $this->sendMessage($chatId, $msg);
    }

    private function cmdSearch($chatId, $query, $userId)
    {
        if (empty($query)) {
            $this->sendMessage($chatId, "🔍 请输入搜索关键词");
            return;
        }

        $cacheKey = 'search:' . md5(mb_strtolower(trim($query)));
        $cached = Cache::get($cacheKey);

        if ($cached) {
            $ads = $cached['ads'] ?? [];
            $taggedChannels = $cached['tagged'] ?? [];
            $results = $cached['results'] ?? [];
        } else {
            $startTime = microtime(true);
            $ads = $this->getActiveAds('search');
            $taggedChannels = Database::fetchAll(
                "SELECT id, title, username, type, badge, member_count FROM channels WHERE status = 1 AND badge IS NOT NULL AND badge != '' ORDER BY search_score DESC LIMIT 5"
            );

            $searchLike = '%' . $this->escapeLike($query) . '%';
            $sql = "SELECT * FROM channels WHERE status = 1 AND (title LIKE ? OR username LIKE ? OR description LIKE ?) ORDER BY search_score DESC, view_count DESC LIMIT ?";
            $params = [$searchLike, $searchLike, $searchLike, $this->config['search_limit']];
            $results = Database::fetchAll($sql, $params);

            Cache::set($cacheKey, [
                'ads' => $ads,
                'tagged' => $taggedChannels,
                'results' => $results,
            ], 300);
        }

        $responseTime = isset($startTime) ? (int)((microtime(true) - $startTime) * 1000) : 0;
        if ($responseTime > 0) {
            $this->logSearch($userId, $query, count($results), $responseTime);
        }

        $msg = "🔍 **搜索结果：**「{$query}」 找到 " . count($results) . " 个频道\n\n";

        // 合并显示推荐频道和标签频道（去重，一行一个）
        $shownIds = [];
        $pinnedCount = 0;

        if (!empty($ads)) {
            foreach ($ads as $ad) {
                $title = isset($ad['title']) && $ad['title'] ? $ad['title'] : (isset($ad['username']) ? $ad['username'] : '频道');
                $username = isset($ad['username']) ? $ad['username'] : '';
                if ($username) {
                    $msg .= "📢 推广：[{$title}](https://t.me/{$username})\n";
                } else {
                    $msg .= "📢 {$title}\n";
                }
                $shownIds[] = isset($ad['channel_id']) ? $ad['channel_id'] : (isset($ad['id']) ? $ad['id'] : 0);
                $pinnedCount++;
            }
        }

        if (!empty($taggedChannels)) {
            foreach ($taggedChannels as $tc) {
                $tcId = isset($tc['id']) ? $tc['id'] : 0;
                if ($tcId > 0 && in_array($tcId, $shownIds)) continue;
                $tTitle = isset($tc['title']) && $tc['title'] ? $tc['title'] : (isset($tc['username']) ? $tc['username'] : '频道');
                $tUsername = isset($tc['username']) ? $tc['username'] : '';
                $badgeLabel = ['verified' => '✅ 已认证', 'guaranteed' => '💰 平台担保', 'suspicious' => '⚠️ 涉嫌欺诈', 'blocked' => '🚫 已封禁'];
                $badgeText = isset($badgeLabel[$tc['badge']]) ? $badgeLabel[$tc['badge']] . ' ' : '';
                if ($tUsername) {
                    $msg .= "{$badgeText}[{$tTitle}](https://t.me/{$tUsername})\n";
                } else {
                    $msg .= "{$badgeText}{$tTitle}\n";
                }
                $shownIds[] = $tcId;
                $pinnedCount++;
            }
        }

        if ($pinnedCount > 0) {
            $msg .= "━━━━━━━━━━━━\n\n";
        }

        if (empty($results)) {
            $this->sendMessage($chatId, $msg . "🔍 未找到相关频道，输入 /add 提交");
            return;
        }

        foreach ($results as $i => $ch) {
            $title = isset($ch['title']) && $ch['title'] ? $ch['title'] : (isset($ch['username']) ? $ch['username'] : '未知');
            $username = isset($ch['username']) ? $ch['username'] : '';
            $type = isset($ch['type']) ? $ch['type'] : 1;
            $typeIcon = [1 => '📢', 2 => '👥', 3 => '🤖', 4 => '👤'];
            $typeText = [1 => '频道', 2 => '群组', 3 => 'Bot', 4 => '个人'];
            $icon = isset($typeIcon[$type]) ? $typeIcon[$type] : '📢';
            $badge = isset($ch['badge']) ? $ch['badge'] : '';
            $badgeText = '';
            if ($badge === 'verified') $badgeText = ' ✅已认证';
            elseif ($badge === 'guaranteed') $badgeText = ' 💰平台担保';
            elseif ($badge === 'suspicious') $badgeText = ' ⚠️涉嫌欺诈';
            elseif ($badge === 'blocked') $badgeText = ' 🚫已封禁';

            $msg .= "{$icon} " . ($i + 1) . ". [{$title}](https://t.me/{$username}){$badgeText}\n";
        }
        $msg .= "\n💡 发送频道链接可自动收录";

        // 从数据库读取配置的按钮
        $replyMarkup = $this->getReplyMarkup();
        $options = empty($replyMarkup) ? [] : ['reply_markup' => json_encode($replyMarkup)];
        $this->sendMessage($chatId, $msg, $options);
    }

    private function getReplyMarkup()
    {
        $buttons = Database::fetchAll("SELECT * FROM bot_buttons WHERE is_visible = 1 ORDER BY sort_order ASC");
        if (empty($buttons)) return null;

        $keyboard = [];
        foreach ($buttons as $btn) {
            if ($btn['button_type'] === 'url') {
                $keyboard[] = ['text' => $btn['button_text'], 'url' => $btn['button_value']];
            } elseif ($btn['button_type'] === 'command') {
                $keyboard[] = ['text' => $btn['button_text'], 'callback_data' => 'cmd:' . ltrim($btn['button_value'], '/')];
            }
        }

        if (empty($keyboard)) return null;
        return ['inline_keyboard' => array_chunk($keyboard, 2)];
    }

    private function cmdAdd($chatId, $userId)
    {
        $msg = "➕ **提交频道**\n\n请发送频道链接或用户名\n\n格式：\n• https://t.me/xxx\n• @xxx\n• xxx";
        $this->sendMessage($chatId, $msg);
        $this->setUserState($userId, 'awaiting_channel');
    }

    private function cmdList($chatId, $args = '')
    {
        $page = max(1, (int)$args ?: 1);
        $limit = 10;
        $offset = ($page - 1) * $limit;

        // 获取推荐频道
        $ads = $this->getActiveAds('list');

        // 获取带标签的频道
        $taggedChannels = Database::fetchAll(
            "SELECT id, title, username, type, badge, member_count FROM channels WHERE status = 1 AND badge IS NOT NULL AND badge != '' ORDER BY search_score DESC LIMIT 5"
        );

        $channels = Database::fetchAll(
            "SELECT * FROM channels WHERE status = 1 ORDER BY search_score DESC, view_count DESC LIMIT ? OFFSET ?",
            [$limit, $offset]
        );

        if (empty($channels) && empty($ads) && empty($taggedChannels)) {
            $this->sendMessage($chatId, "📋 暂无热门频道");
            return;
        }

        $msg = "📋 **热门频道**\n\n";

        // 合并显示推荐频道和标签频道（去重，一行一个）
        $shownIds = [];
        $pinnedCount = 0;

        if (!empty($ads)) {
            foreach ($ads as $ad) {
                $title = isset($ad['title']) && $ad['title'] ? $ad['title'] : (isset($ad['username']) ? $ad['username'] : '频道');
                $username = isset($ad['username']) ? $ad['username'] : '';
                if ($username) {
                    $msg .= "📢 推广：[{$title}](https://t.me/{$username})\n";
                } else {
                    $msg .= "📢 {$title}\n";
                }
                $shownIds[] = isset($ad['channel_id']) ? $ad['channel_id'] : (isset($ad['id']) ? $ad['id'] : 0);
                $pinnedCount++;
            }
        }

        if (!empty($taggedChannels)) {
            foreach ($taggedChannels as $tc) {
                $tcId = isset($tc['id']) ? $tc['id'] : 0;
                if ($tcId > 0 && in_array($tcId, $shownIds)) continue;
                $tTitle = isset($tc['title']) && $tc['title'] ? $tc['title'] : (isset($tc['username']) ? $tc['username'] : '频道');
                $tUsername = isset($tc['username']) ? $tc['username'] : '';
                $badgeLabel = ['verified' => '✅ 已认证', 'guaranteed' => '💰 平台担保', 'suspicious' => '⚠️ 涉嫌欺诈', 'blocked' => '🚫 已封禁'];
                $badgeText = isset($badgeLabel[$tc['badge']]) ? $badgeLabel[$tc['badge']] . ' ' : '';
                if ($tUsername) {
                    $msg .= "{$badgeText}[{$tTitle}](https://t.me/{$tUsername})\n";
                } else {
                    $msg .= "{$badgeText}{$tTitle}\n";
                }
                $shownIds[] = $tcId;
                $pinnedCount++;
            }
        }

        if ($pinnedCount > 0) {
            $msg .= "━━━━━━━━━━━━\n\n";
        }

        $msg .= "📊 **最新热门**\n";

        foreach ($channels as $i => $ch) {
            $title = isset($ch['title']) && $ch['title'] ? $ch['title'] : (isset($ch['username']) ? $ch['username'] : '未知');
            $username = isset($ch['username']) ? $ch['username'] : '';
            if ($username) {
                $msg .= ($offset + $i + 1) . ". [{$title}](https://t.me/{$username})\n";
            } else {
                $msg .= ($offset + $i + 1) . ". {$title}\n";
            }
        }
        $msg .= "\n💡 发送频道链接可自动收录";

        // 使用后台配置的按钮
        $replyMarkup = $this->getReplyMarkup();
        $options = empty($replyMarkup) ? [] : ['reply_markup' => json_encode($replyMarkup)];
        $this->sendMessage($chatId, $msg, $options);
    }

    private function cmdCancel($chatId, $userId)
    {
        $this->clearUserState($userId);
        $this->sendMessage($chatId, "已取消当前操作");
    }

    private function handleChannelSubmission($chatId, $userId, $input)
    {
        $this->clearUserState($userId);
        $channelData = $this->parseChannelInput($input);

        if (!$channelData['username'] && !$channelData['chat_id']) {
            $this->sendMessage($chatId, "❌ 无法识别频道信息\n\n请发送正确的格式：\n• https://t.me/xxx\n• @xxx\n• xxx");
            return;
        }

        // 检查是否已存在
        $exists = null;
        if ($channelData['username']) {
            $exists = Database::fetch("SELECT id, status FROM channels WHERE username = ?", [$channelData['username']]);
        } elseif ($channelData['chat_id']) {
            $exists = Database::fetch("SELECT id, status FROM channels WHERE chat_id = ?", [$channelData['chat_id']]);
        }

        if ($exists) {
            $statusText = [0 => '待审核', 1 => '已收录', 2 => '已拒绝', 3 => '已禁用'];
            $status = isset($exists['status']) ? $exists['status'] : 0;
            $statusStr = isset($statusText[$status]) ? $statusText[$status] : '未知';
            $this->sendMessage($chatId, "⚠️ 该频道已在数据库中，状态：" . $statusStr);
            return;
        }

        // 获取频道信息（私人邀请链接无法获取）
        $channelInfo = ['chat_id' => null, 'title' => null, 'username' => null, 'description' => null, 'member_count' => 0, 'type' => 1];

        // 如果是私人邀请链接（join/xxx格式），无法通过API获取信息
        $isPrivateInvite = isset($channelData['username']) && strpos($channelData['username'], 'join/') === 0;

        if (!$isPrivateInvite) {
            $channelInfo = $this->getTelegramChannelInfo($channelData);
            // 如果API返回了type，使用API的type
            if (isset($channelInfo['type']) && $channelInfo['type'] > 0) {
                $channelData['type'] = $channelInfo['type'];
            }
        }

        // 构建频道数据
        $title = isset($channelInfo['title']) && $channelInfo['title'] ? $channelInfo['title'] : null;
        $username = isset($channelInfo['username']) && $channelInfo['username'] ? $channelInfo['username'] : (isset($channelData['username']) ? $channelData['username'] : null);
        $type = isset($channelData['type']) ? $channelData['type'] : 1;

        // 如果是私人邀请链接，用输入的原始文本作为标题
        if (!$title) {
            if ($isPrivateInvite) {
                $title = '私人群组 (' . $channelData['username'] . ')';
            } elseif ($channelData['username']) {
                $title = '@' . $channelData['username'];
            } elseif ($channelData['chat_id']) {
                $title = '私有频道 (' . $channelData['chat_id'] . ')';
            } else {
                $title = '未知';
            }
        }


        // 检查自动审核设置
        $autoReview = Database::fetchColumn("SELECT setting_value FROM settings WHERE setting_key = 'channel_review_auto'");
        $status = ($autoReview === '1' || $autoReview === 'true') ? 1 : 0;

        $data = [
            'chat_id' => isset($channelInfo['chat_id']) && $channelInfo['chat_id'] ? $channelInfo['chat_id'] : (isset($channelData['chat_id']) ? $channelData['chat_id'] : null),
            'type' => $type,
            'title' => $title,
            'username' => $username,
            'description' => isset($channelInfo['description']) ? $channelInfo['description'] : null,
            'member_count' => isset($channelInfo['member_count']) ? $channelInfo['member_count'] : 0,
            'submit_user_id' => $userId,
            'submit_time' => date('Y-m-d H:i:s'),
            'status' => $status,
            'search_score' => 0
        ];

        Database::insert('channels', $data);
        $typeName = $this->getEntityTypeName($type);
        $reviewText = ($status === 1) ? '已自动通过审核，可直接搜索' : '管理员审核后即可搜索到';
        $this->sendMessage($chatId, "✅ {$typeName}「{$title}」已提交！\n{$reviewText}");
    }

    private function parseChannelInput($input)
    {
        $result = ['username' => null, 'chat_id' => null, 'type' => 0];
        $input = trim($input);

        // @username 格式
        if (strpos($input, '@') === 0) {
            $username = trim(substr($input, 1));
            if ($this->isValidUsername($username)) {
                $result['username'] = $username;
                $result['type'] = $this->guessEntityType($username);
            }
        }
        // t.me/ 链接
        elseif (strpos($input, 't.me/') !== false) {
            // 私人邀请链接 t.me/join/xxxxx
            if (preg_match('/t\.me\/join\/([^\/\?\s]+)/i', $input, $matches)) {
                $result['username'] = 'join/' . $matches[1];
                $result['type'] = 2; // 群组
            }
            // 私有频道/群组消息链接 t.me/c/123456/789
            elseif (preg_match('/t\.me\/c\/(\d+)/i', $input, $matches)) {
                $result['chat_id'] = '-' . $matches[1];
                $result['type'] = $this->guessEntityTypeFromChatId('-' . $matches[1]);
            }
            // 普通链接 t.me/username 或 t.me/+xxx (待确认的私有链接)
            elseif (preg_match('/t\.me\/([^\/\?\s]+)/i', $input, $matches)) {
                $username = ltrim($matches[1], '+');
                if ($this->isValidUsername($username)) {
                    $result['username'] = $username;
                    $result['type'] = $this->guessEntityType($username);
                }
            }
        }
        // 纯用户名（无@前缀）
        elseif ($this->isValidUsername($input)) {
            // 避免将普通搜索词误判为频道收录
            // 检测是否为常见英文词/拼音/缩写（不带@或t.me/的情况下）
            if ($this->isCommonSearchTerm($input)) {
                return $result;
            }
            $result['username'] = $input;
            $result['type'] = $this->guessEntityType($input);
        }

        return $result;
    }

    private function isCommonSearchTerm(string $input): bool
    {
        // 常见英文词、拼音、缩写（不带@或t.me/时视为搜索词而非频道名）
        $common = [
            // 常见英文词
            'tv','vip','pro','max','min','new','hot','top','free','live',
            'news','music','movie','game','chat','info','buy','sell','job',
            'tech','web','net','org','com','biz','app','dev','io','ai',
            'iptv','btc','eth','usdt','nft','dao','nba','cba','qq','wx',
            // 常见拼音
            'dian','zan','jie','shi','dao','shou','ji','kan','bo','ting',
            'you','wo','ta','men','hao','zai','wei','zhuan','qu','kan',
            // 常见两字词
            '电影','电视','音乐','新闻','游戏','聊天','信息','论坛',
            '视频','直播','搜索','推荐','频道','群组','机器人',
        ];
        $lower = strtolower($input);
        return in_array($lower, $common, true);
    }

    private function isValidUsername($username)
    {
        // 用户名: 5-32字符，字母开头，可包含数字和下划线
        // Bot用户名通常以 bot 结尾
        if (preg_match('/^[a-zA-Z][\w]{3,30}$/', $username)) {
            return true;
        }
        return false;
    }

    private function guessEntityType($username)
    {
        // 根据用户名规则推测类型
        if (substr($username, -3) === 'bot') {
            return 3; // Bot
        }
        return 1; // 默认频道
    }

    private function guessEntityTypeFromChatId($chatId)
    {
        // 根据chat_id规则推测类型
        if (strpos($chatId, '-100') === 0) {
            return 1; // 频道或群组
        } elseif (strpos($chatId, '-1') === 0) {
            return 2; // 群组
        }
        return 0;
    }

    private function getEntityTypeName($type)
    {
        $names = [0 => '未知', 1 => '频道', 2 => '群组', 3 => 'Bot', 4 => '个人'];
        return isset($names[$type]) ? $names[$type] : '未知';
    }

    private function getTelegramChannelInfo($channelData)
    {
        $info = ['chat_id' => null, 'title' => null, 'username' => null, 'description' => null, 'member_count' => 0, 'type' => 1];

        if (!isset($channelData['username']) || !$channelData['username']) {
            return $info;
        }

        try {
            $url = "https://api.telegram.org/bot{$this->token}/getChat";
            $response = $this->httpGet($url, ['chat_id' => '@' . $channelData['username']]);
            if (isset($response['ok']) && $response['ok'] && isset($response['result'])) {
                $chat = $response['result'];
                $type = isset($chat['type']) ? $chat['type'] : '';

                // Telegram API type: private, group, supergroup, channel
                if ($type === 'channel') {
                    $info['type'] = 1;
                } elseif ($type === 'group' || $type === 'supergroup') {
                    $info['type'] = 2;
                } elseif ($type === 'private') {
                    $info['type'] = 4;
                }

                $info['chat_id'] = isset($chat['id']) ? (string)$chat['id'] : null;
                $info['title'] = isset($chat['title']) ? $chat['title'] : (isset($chat['first_name']) ? $chat['first_name'] : null);
                $info['username'] = isset($chat['username']) ? $chat['username'] : null;
                $info['description'] = isset($chat['description']) ? $chat['description'] : null;
                $info['member_count'] = isset($chat['member_count']) ? (int)$chat['member_count'] : 0;
            }
        } catch (\Throwable $e) {
            Logger::error('获取频道信息失败', ['error' => $e->getMessage()]);
        }

        return $info;
    }

    private function handleCallback($query)
    {
        $chatId = isset($query['message']['chat']['id']) ? $query['message']['chat']['id'] : 0;
        $data = isset($query['data']) ? $query['data'] : '';
        $callbackId = isset($query['id']) ? $query['id'] : '';

        $this->answerCallback($callbackId);

        $parts = explode(':', $data);
        $action = isset($parts[0]) ? $parts[0] : '';

        if ($action === 'cmd') {
            $command = isset($parts[1]) ? ltrim($parts[1], '/') : '';
            $userId = isset($query['from']['id']) ? $query['from']['id'] : 0;
            if ($command === 'add') {
                $this->cmdAdd($chatId, $userId);
            } elseif ($command === 'list') {
                $this->cmdList($chatId);
            } elseif ($command === 'help') {
                $this->cmdHelp($chatId);
            } elseif ($command === 'search') {
                $this->sendMessage($chatId, "🔍 请输入搜索关键词");
            }
        }
    }

    private function getActiveAds($type)
    {
        $today = date('Y-m-d');
        return Database::fetchAll(
            "SELECT c.* FROM channels c INNER JOIN ads a ON c.id = a.channel_id WHERE a.ad_type = ? AND a.status = 1 AND (a.start_date IS NULL OR a.start_date <= ?) AND (a.end_date IS NULL OR a.end_date >= ?) AND (a.view_limit = 0 OR a.view_count < a.view_limit) ORDER BY a.position ASC LIMIT 5",
            [$type, $today, $today]
        );
    }

    private function logSearch($userId, $keyword, $resultCount, $responseTime)
    {
        Database::insert('search_logs', [
            'user_id' => $userId,
            'keyword' => $keyword,
            'result_count' => $resultCount,
            'response_time' => $responseTime,
            'search_time' => date('Y-m-d H:i:s')
        ]);
    }

    private function updateUser($user)
    {
        if (empty($user) || !isset($user['id'])) {
            return;
        }

        $userId = $user['id'];

        try {
            $exists = Database::fetch("SELECT id FROM users WHERE user_id = ?", [$userId]);

            $data = [
                'user_id' => $userId,
                'username' => isset($user['username']) && $user['username'] ? $user['username'] : null,
                'first_name' => isset($user['first_name']) && $user['first_name'] ? $user['first_name'] : null,
                'last_name' => isset($user['last_name']) && $user['last_name'] ? $user['last_name'] : null,
                'language_code' => isset($user['language_code']) && $user['language_code'] ? $user['language_code'] : null,
                'is_bot' => (isset($user['is_bot']) && $user['is_bot']) ? 1 : 0,
            ];

            if ($exists) {
                Database::update('users', $data, 'user_id = ?', [$userId]);
            } else {
                Database::insert('users', $data);
            }
        } catch (\Throwable $e) {
            Logger::error('更新用户失败', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }
    }

    private function checkRateLimit($userId, $command)
    {
        $key = "rate_limit:{$userId}:{$command}";
        $lastTime = Cache::get($key);
        if ($lastTime && (time() - $lastTime) < $this->config['rate_limit_seconds']) {
            return false;
        }
        Cache::set($key, time(), $this->config['rate_limit_seconds'] + 1);
        return true;
    }

    private function setUserState($userId, $state)
    {
        Cache::set("user_state:{$userId}", ['state' => $state, 'time' => time()], 300);
    }

    private function getUserState($userId)
    {
        return Cache::get("user_state:{$userId}");
    }

    private function clearUserState($userId)
    {
        Cache::delete("user_state:{$userId}");
    }

    private function sendMessage($chatId, $text, $options = [])
    {
        $url = "https://api.telegram.org/bot{$this->token}/sendMessage";
        $params = array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'Markdown',
            'disable_web_page_preview' => true
        ], $options);

        $response = $this->httpPost($url, $params);

        if (!isset($response['ok']) || !$response['ok']) {
            Logger::error('发送消息失败', ['chat_id' => $chatId, 'response' => $response]);
            if (isset($response['error_code']) && $response['error_code'] == 400) {
                $params['parse_mode'] = null;
                $response = $this->httpPost($url, $params);
                if (isset($response['ok']) && $response['ok']) {
                    return true;
                }
            }
            return false;
        }
        return true;
    }

    private function answerCallback($callbackId, $text = '')
    {
        $url = "https://api.telegram.org/bot{$this->token}/answerCallbackQuery";
        $params = ['callback_query_id' => $callbackId];
        if ($text) {
            $params['text'] = $text;
        }
        $this->httpPost($url, $params);
    }

    private function httpGet($url, $params = [])
    {
        $ch = curl_init();
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_SSL_VERIFYPEER => true
        ]);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($error) {
            Logger::error('CURL GET 错误', ['url' => $url, 'error' => $error]);
            return ['ok' => false, 'error' => $error];
        }
        return json_decode($response, true) ?: ['ok' => false];
    }

    private function httpPost($url, $data = [])
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => true
        ]);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($error) {
            Logger::error('CURL POST 错误', ['url' => $url, 'error' => $error]);
            return ['ok' => false, 'error' => $error];
        }
        return json_decode($response, true) ?: ['ok' => false];
    }

    private function escapeLike($str)
    {
        return str_replace(['%', '_'], ['\\%', '\\_'], $str);
    }
}