# Telegram Channel Search Platform

Telegram 频道搜索平台 - 自动收录、热门排行、广告管理

## 功能特性

- ✅ Telegram Bot 轮询模式 (getUpdates)
- ✅ 自动收录频道（提交 → 审核 → 入库）
- ✅ 搜索系统（热度排序 + 广告置顶）
- ✅ 广告系统（搜索广告、列表广告）
- ✅ Bot 按钮动态配置
- ✅ 后台管理（频道、用户、广告、按钮、设置）
- ✅ 安装向导（首次访问自动引导）
- ✅ Redis 缓存（热门搜索、热门频道）
- ✅ 进程守护（Supervisor）

## 环境要求

- PHP 8.0+
- MySQL 8.0+
- Redis
- Supervisor

## 目录结构

```
├── app/
│   ├── Bot/           # Bot 主逻辑
│   ├── Controller/    # 控制器
│   ├── Model/         # 数据模型
│   ├── Service/       # 业务逻辑
│   └── View/          # 视图模板
├── config/            # 配置文件
├── core/              # 框架核心
├── database/          # SQL 初始化脚本
├── logs/              # 日志目录
├── public/            # Web 入口
│   ├── admin/         # 后台管理
│   ├── install/       # 安装向导
│   └── index.php      # 前台首页
├── scripts/           # 定时任务 & Bot
├── supervisor/       # Supervisor 配置
└── assets/            # 静态资源
```

## 快速开始

### 1. 上传代码到服务器

```bash
git clone <repo> /var/www/telegram-channel-search
cd /var/www/telegram-channel-search
```

### 2. 设置权限

```bash
chmod -R 755 storage logs
chown -R www-data:www-data /var/www/telegram-channel-search
```

### 3. 访问安装向导

打开浏览器访问 `http://your-domain/install/`

按步骤完成安装：
1. 环境检测
2. 数据库配置
3. 管理员设置
4. 完成

### 4. 配置 Bot

编辑 `config/bot.php`，填入 Telegram Bot Token：

```php
<?php
return [
    'token' => 'YOUR_BOT_TOKEN_HERE',
    'bot_name' => 'ChannelSearchBot',
    'search_limit' => 20,
    'rate_limit_seconds' => 5,
];
```

### 5. 启动 Bot

```bash
# 直接运行（测试用）
php scripts/bot.php

# 使用 Supervisor（生产环境）
supervisorctl reread
supervisorctl update
supervisorctl start tg-channel-search-bot
```

## Bot 命令

| 命令 | 说明 |
|------|------|
| `/start` | 开始使用 |
| `/help` | 帮助信息 |
| `/search <关键词>` | 搜索频道 |
| `/add` | 提交频道 |
| `/list` | 热门频道 |
| `/cancel` | 取消当前操作 |

## 后台功能

- **数据概览**：统计频道、用户、搜索、广告数据
- **频道管理**：审核、编辑、删除频道
- **用户管理**：查看、禁用、删除用户
- **广告管理**：创建、编辑广告投放
- **按钮配置**：动态配置 Bot 键盘按钮
- **系统设置**：Bot、Redis、其他系统配置

## 安全特性

- PDO 预处理语句防 SQL 注入
- XSS 防注入（htmlspecialchars）
- CSRF 防护
- 会话防劫持（指纹验证、自动过期）
- 频率限制防刷
- password_hash/verify 登录

## 后期扩展

预留接口支持：
- VIP 系统
- 多语言
- AI 自动分类
- 用户投稿
- API 开放接口

## 许可证

MIT