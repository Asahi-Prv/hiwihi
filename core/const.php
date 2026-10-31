<?php

declare(strict_types=1);

/**
 * アプリ全体で使う定数。
 */

// ページ名
const PAGE_ABOUT = 'about';
const PAGE_LOGIN = 'login';
const PAGE_LOGOUT = 'logout';
const PAGE_TIMELINE = 'timeline';
const PAGE_TWEET = 'tweet';
const PAGE_USER = 'user';
const PAGE_SIGNUP = 'signup';
const PAGE_PASS_REMINDER = 'pass_reminder';
const PAGE_RESET_PASSWORD = 'reset_password';
const PAGE_SETTINGS = 'settings';

// リクエストキー
const KEY_NAME = 'name';
const KEY_EMAIL = 'email';
const KEY_CHARID = 'char_id';
const KEY_PASSWORD = 'password';
const KEY_LOGINID = 'login_id';
const KEY_BIO = 'bio';
const KEY_ICON = 'icon';
const KEY_TOKEN = '_token';

// ユーザーIDとして予約する名前（ルーティングや紛らわしいもの）
const RESERVED_CHAR_IDS = [
    'about',
    'admin',
    'administrator',
    'ajax',
    'api',
    'css',
    'guest',
    'guest01',
    'guest02',
    'guest03',
    'help',
    'hiwihi',
    'img',
    'include',
    'index',
    'js',
    'login',
    'logout',
    'master',
    'official',
    'pass_reminder',
    'reset_password',
    'root',
    'settings',
    'signup',
    'support',
    'system',
    'timeline',
    'tweet',
    'uploads',
    'user',
];
