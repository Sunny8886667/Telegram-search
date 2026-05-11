-- Telegram 频道搜索平台 - 数据库初始化
-- charset: utf8mb4
-- collation: utf8mb4_unicode_ci

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- 表1: 频道表
-- ----------------------------
DROP TABLE IF EXISTS `channels`;
CREATE TABLE `channels` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '自增ID',
    `chat_id` VARCHAR(50) DEFAULT NULL COMMENT 'Telegram Chat ID',
    `type` TINYINT UNSIGNED DEFAULT 0 COMMENT '类型: 0未知 1频道 2群组 3Bot 4个人',
    `title` VARCHAR(255) NOT NULL COMMENT '频道标题',
    `username` VARCHAR(100) DEFAULT NULL COMMENT '频道用户名',
    `description` TEXT DEFAULT NULL COMMENT '频道描述',
    `avatar_url` VARCHAR(500) DEFAULT NULL COMMENT '头像URL',
    `member_count` INT UNSIGNED DEFAULT 0 COMMENT '成员数',
    `category` VARCHAR(50) DEFAULT 'other' COMMENT '分类',
    `status` TINYINT UNSIGNED DEFAULT 0 COMMENT '状态: 0待审核 1正常 2拒绝 3禁用',
    `is_verified` TINYINT UNSIGNED DEFAULT 0 COMMENT '是否认证',
    `badge` VARCHAR(50) DEFAULT NULL COMMENT '频道标签: verified=已验证|guaranteed=平台担保|suspicious=涉嫌欺诈|blocked=已封禁',
    `is_ad` TINYINT UNSIGNED DEFAULT 0 COMMENT '是否广告',
    `ad_position` TINYINT UNSIGNED DEFAULT 0 COMMENT '广告位置',
    `submit_user_id` BIGINT UNSIGNED DEFAULT 0 COMMENT '提交用户ID',
    `submit_username` VARCHAR(100) DEFAULT NULL COMMENT '提交用户名',
    `submit_time` DATETIME DEFAULT NULL COMMENT '提交时间',
    `approved_time` DATETIME DEFAULT NULL COMMENT '审核时间',
    `approved_by` BIGINT UNSIGNED DEFAULT 0 COMMENT '审核人ID',
    `view_count` BIGINT UNSIGNED DEFAULT 0 COMMENT '浏览次数',
    `click_count` BIGINT UNSIGNED DEFAULT 0 COMMENT '点击次数',
    `search_score` INT UNSIGNED DEFAULT 0 COMMENT '搜索权重分',
    `last_update_time` DATETIME DEFAULT NULL COMMENT '最后更新时间',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_category` (`category`),
    INDEX `idx_search_score` (`search_score` DESC),
    INDEX `idx_view_count` (`view_count` DESC),
    INDEX `idx_click_count` (`click_count` DESC),
    INDEX `idx_submit_time` (`submit_time`),
    INDEX `idx_chat_id` (`chat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='频道表';

-- ----------------------------
-- 表2: 用户表
-- ----------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '自增ID',
    `user_id` BIGINT UNSIGNED NOT NULL UNIQUE COMMENT 'Telegram User ID',
    `username` VARCHAR(100) DEFAULT NULL COMMENT '用户名',
    `first_name` VARCHAR(100) DEFAULT NULL COMMENT '名字',
    `last_name` VARCHAR(100) DEFAULT NULL COMMENT '姓氏',
    `language_code` VARCHAR(10) DEFAULT NULL COMMENT '语言',
    `is_bot` TINYINT UNSIGNED DEFAULT 0 COMMENT '是否机器人',
    `search_count` INT UNSIGNED DEFAULT 0 COMMENT '搜索次数',
    `last_search_time` DATETIME DEFAULT NULL COMMENT '最后搜索时间',
    `add_channel_count` INT UNSIGNED DEFAULT 0 COMMENT '提交频道数',
    `status` TINYINT UNSIGNED DEFAULT 1 COMMENT '状态: 0禁用 1正常',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';

-- ----------------------------
-- 表3: 管理员表
-- ----------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '自增ID',
    `username` VARCHAR(50) NOT NULL UNIQUE COMMENT '用户名',
    `password` VARCHAR(255) NOT NULL COMMENT '密码Hash',
    `nickname` VARCHAR(100) DEFAULT NULL COMMENT '昵称',
    `role` VARCHAR(20) DEFAULT 'admin' COMMENT '角色: admin/superadmin',
    `last_login_time` DATETIME DEFAULT NULL COMMENT '最后登录时间',
    `last_login_ip` VARCHAR(50) DEFAULT NULL COMMENT '最后登录IP',
    `login_count` INT UNSIGNED DEFAULT 0 COMMENT '登录次数',
    `status` TINYINT UNSIGNED DEFAULT 1 COMMENT '状态: 0禁用 1正常',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员表';

-- ----------------------------
-- 表4: 广告表
-- ----------------------------
DROP TABLE IF EXISTS `ads`;
CREATE TABLE `ads` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '自增ID',
    `channel_id` BIGINT UNSIGNED NOT NULL COMMENT '关联频道ID',
    `ad_type` VARCHAR(20) NOT NULL DEFAULT 'search' COMMENT '广告类型: search/list/banner',
    `position` TINYINT UNSIGNED DEFAULT 1 COMMENT '展示位置',
    `title` VARCHAR(255) DEFAULT NULL COMMENT '广告标题',
    `start_date` DATE DEFAULT NULL COMMENT '开始日期',
    `end_date` DATE DEFAULT NULL COMMENT '结束日期',
    `view_limit` BIGINT UNSIGNED DEFAULT 0 COMMENT '展示上限',
    `click_limit` BIGINT UNSIGNED DEFAULT 0 COMMENT '点击上限',
    `view_count` BIGINT UNSIGNED DEFAULT 0 COMMENT '已展示次数',
    `click_count` BIGINT UNSIGNED DEFAULT 0 COMMENT '已点击次数',
    `daily_view_limit` INT UNSIGNED DEFAULT 0 COMMENT '每日展示上限',
    `daily_click_limit` INT UNSIGNED DEFAULT 0 COMMENT '每日点击上限',
    `status` TINYINT UNSIGNED DEFAULT 1 COMMENT '状态: 0禁用 1投放中 2暂停',
    `created_by` BIGINT UNSIGNED DEFAULT 0 COMMENT '创建人',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_channel_id` (`channel_id`),
    INDEX `idx_ad_type` (`ad_type`),
    INDEX `idx_status` (`status`),
    INDEX `idx_dates` (`start_date`, `end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='广告表';

-- ----------------------------
-- 表5: 搜索日志表
-- ----------------------------
DROP TABLE IF EXISTS `search_logs`;
CREATE TABLE `search_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '自增ID',
    `user_id` BIGINT UNSIGNED DEFAULT 0 COMMENT '搜索用户ID',
    `keyword` VARCHAR(255) NOT NULL COMMENT '搜索关键词',
    `result_count` INT UNSIGNED DEFAULT 0 COMMENT '结果数量',
    `response_time` INT UNSIGNED DEFAULT 0 COMMENT '响应时间(ms)',
    `search_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_keyword` (`keyword`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_search_time` (`search_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='搜索日志表';

-- ----------------------------
-- 表6: 按钮配置表
-- ----------------------------
DROP TABLE IF EXISTS `bot_buttons`;
CREATE TABLE `bot_buttons` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '自增ID',
    `button_key` VARCHAR(50) NOT NULL UNIQUE COMMENT '按钮标识',
    `button_text` VARCHAR(100) NOT NULL COMMENT '按钮文字',
    `button_type` VARCHAR(20) NOT NULL DEFAULT 'command' COMMENT '类型: command/callback/url',
    `button_value` VARCHAR(255) NOT NULL COMMENT '按钮值/链接',
    `sort_order` INT UNSIGNED DEFAULT 0 COMMENT '排序',
    `is_visible` TINYINT UNSIGNED DEFAULT 1 COMMENT '是否显示',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_sort` (`sort_order`),
    INDEX `idx_visible` (`is_visible`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='按钮配置表';

-- ----------------------------
-- 表7: 系统设置表
-- ----------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '自增ID',
    `setting_key` VARCHAR(100) NOT NULL UNIQUE COMMENT '配置键',
    `setting_value` TEXT DEFAULT NULL COMMENT '配置值',
    `setting_type` VARCHAR(20) DEFAULT 'string' COMMENT '类型: string/int/json/boolean',
    `description` VARCHAR(255) DEFAULT NULL COMMENT '说明',
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE INDEX `idx_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统设置表';

-- ----------------------------
-- 初始化默认按钮配置
-- ----------------------------
INSERT INTO `bot_buttons` (`button_key`, `button_text`, `button_type`, `button_value`, `sort_order`, `is_visible`) VALUES
('btn_search', '🔍 搜索频道', 'command', '/search', 1, 1),
('btn_add', '➕ 添加频道', 'command', '/add', 2, 1),
('btn_list', '📋 热门频道', 'command', '/list', 3, 1),
('btn_help', '❓ 帮助', 'command', '/help', 4, 1);

-- ----------------------------
-- 初始化默认系统设置
-- ----------------------------
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('site_name', 'Telegram频道搜索', 'string', '网站名称'),
('bot_name', 'Channel Search Bot', 'string', 'Bot名称'),
('search_limit', '20', 'int', '每次搜索返回数量'),
('ad_search_count', '3', 'int', '搜索结果广告展示数'),
('rate_limit_seconds', '5', 'int', '搜索频率限制(秒)'),
('channel_review_auto', '0', 'boolean', '是否自动审核提交'),
('cache_hot_search_ttl', '300', 'int', '热门搜索缓存时间(秒)'),
('cache_hot_channel_ttl', '600', 'int', '热门频道缓存时间(秒)');

SET FOREIGN_KEY_CHECKS = 1;