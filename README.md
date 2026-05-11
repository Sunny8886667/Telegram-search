# Telegram-search
# Telegram 频道搜索平台

> 公开频道/群组/机器人收录与搜索平台，支持 Bot 管理、广告投放、后台审核。

---

## 程序功能

### 核心功能
- **Bot 搜索** — 关键词搜索已收录的 Telegram 频道/群组/机器人，按热度排序
- **自动收录** — 用户发送频道链接或用户名，Bot 自动抓取并进入审核流程
- **热门排行** — 展示当前热门/推荐频道
- **广告系统** — 搜索结果置顶推广广告，支持搜索广告和列表广告
- **后台管理** — 频道审核、用户管理、广告管理、按钮配置、系统设置

### Bot 命令
| 命令 | 说明 |
|------|------|
| `/start` | 开始使用 |
| `/help` | 帮助信息 |
| `/search <关键词>` | 搜索频道 |
| `/add` | 提交频道 |
| `/list` | 热门频道 |
| `/cancel` | 取消当前操作 |

### 频道标签
| 标签 | 说明 |
|------|------|
| ✅ 已认证 | 已通过官方认证的频道 |
| 💰 平台担保 | 平台担保频道，交易更安全 |
| ⚠️ 涉嫌欺诈 | 涉嫌欺诈，请谨慎交易 |
| 🚫 已封禁 | 已被封禁的频道 |

### 后台功能
- **数据概览** — 频道总数、用户总数、今日搜索、热门关键词
- **频道管理** — 审核、编辑、删除、标签管理
- **用户管理** — 封禁、删除用户
- **广告管理** — 创建/编辑搜索广告和列表广告
- **按钮配置** — 动态配置 Bot 内联键盘按钮（URL 跳转或命令触发）
- **系统设置** — Bot Token、搜索数量限制、频率限制、Redis 缓存配置

---

## 安装环境

| 环境 | 版本要求 |
|------|---------|
| PHP | ≥ 8.0 |
| MySQL | ≥ 8.0（推荐 MariaDB 10.3+） |
| Redis | ≥ 5.0（用于热门搜索/热门频道缓存） |
| Web 服务器 | Nginx 或 Apache |
| Supervisor | 用于 Bot 进程守护 |

> **注意：** Bot 需要 24 小时长期运行，请使用 `supervisor` 或 `systemd` 守护进程，避免 SSH 断开后 Bot 掉线。

---

## 安装步骤

### 1. 上传代码到服务器

将项目文件上传到网站目录，例如：
```
/www/wwwroot/your-domain/
```

### 2. 设置目录权限

```bash
chmod -R 755 /www/wwwroot/your-domain/
chmod -R 777 /www/wwwroot/your-domain/logs/
chmod -R 777 /www/wwwroot/your-domain/config/
```

### 3. 访问安装向导

浏览器打开：
```
http://your-domain/install/
```

按页面引导完成安装：
1. 环境检测 → 2. 数据库配置 → 3. 管理员设置 → 4. 完成

### 4. 配置 Bot

安装完成后编辑 `config/bot.php`，填入 Telegram Bot Token：

```php
<?php
return [
    'token' => '你的Bot_Token',
    'bot_name' => 'ChannelSearchBot',
    'search_limit' => 20,
    'rate_limit_seconds' => 5,
];
```

### 5. 配置 Web 服务器

**Nginx 示例：**
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
location /admin {
    try_files $uri $uri/ /admin/index.php?$query_string;
}
location ~ \.php$ {
    fastcgi_pass 127.0.0.1:9000;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

**Apache（public/.htaccess 已配置 URL 重写）**

### 6. 启动 Bot（Supervisor 守护）

复制 Supervisor 配置并加载：
```bash
cp supervisor/bot.conf /etc/supervisor/conf.d/telegram-bot.conf
supervisorctl reread
supervisorctl update
supervisorctl start telegram-bot
```

或手动后台运行：
```bash
cd /www/wwwroot/your-domain
nohup php scripts/bot.php > /www/wwwlogs/telegram-bot.log 2>&1 &
```

### 7. 设置 Bot Webhook（如需生产环境）

推荐使用 `getUpdates` 轮询模式（脚本默认方式），如需使用 Webhook 模式请参考 Telegram 官方文档配置。

---

## 目录结构

```
├── app/
│   └── Bot/
│       └── TelegramBot.php    # Bot 核心逻辑
├── config/
│   ├── bot.php                # Bot 配置（Token 等）
│   ├── database.php           # 数据库配置
│   └── redis.php              # Redis 配置
├── core/                     # 框架核心类
├── database/
│   └── init.sql               # 数据库初始化脚本
├── logs/                      # 日志目录
├── public/                    # Web 入口
│   ├── admin/                 # 后台管理
│   ├── install/               # 安装向导
│   ├── docs.php               # 使用文档
│   └── index.php              # 前台搜索
├── scripts/
│   └── bot.php                # Bot 启动入口
└── supervisor/
    └── bot.conf               # Supervisor 配置
```

---

## 安全说明

- 数据库操作使用 PDO 预处理语句，防止 SQL 注入
- 输出使用 `htmlspecialchars`，防止 XSS
- 后台登录会话带指纹验证和自动过期
- 搜索频率限制，防止刷接口

---

## 技术支持

如有安装或使用问题，请联系 Telegram：[@Bill_999](https://t.me/Bill_999)

---

## 许可证

MIT
