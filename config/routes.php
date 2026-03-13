<?php
/**
 * Конфігурація маршрутів додатку
 * Система автоматичного нагадування про події
 */

return [
    // Головна сторінка
    ''                    => ['DashboardController', 'index'],
    'dashboard'           => ['DashboardController', 'index'],

    // Аутентифікація
    'login'               => ['AuthController', 'login'],
    'register'            => ['AuthController', 'register'],
    'logout'              => ['AuthController', 'logout'],
    'profile'             => ['AuthController', 'profile'],
    'profile/update'      => ['AuthController', 'updateProfile'],
    'profile/password'    => ['AuthController', 'changePassword'],

    // Події
    'events'              => ['EventController', 'index'],
    'events/create'       => ['EventController', 'create'],
    'events/store'        => ['EventController', 'store'],
    'events/show'         => ['EventController', 'show'],
    'events/edit'         => ['EventController', 'edit'],
    'events/update'       => ['EventController', 'update'],
    'events/delete'       => ['EventController', 'delete'],
    'events/search'       => ['EventController', 'search'],
    'events/export'       => ['EventController', 'exportIcal'],
    'events/calendar'     => ['EventController', 'calendar'],

    // Категорії
    'categories'          => ['CategoryController', 'index'],
    'categories/store'    => ['CategoryController', 'store'],
    'categories/update'   => ['CategoryController', 'update'],
    'categories/delete'   => ['CategoryController', 'delete'],

    // Нагадування
    'reminders'           => ['ReminderController', 'index'],
    'reminders/store'     => ['ReminderController', 'store'],
    'reminders/delete'    => ['ReminderController', 'delete'],
    'reminders/mark-read' => ['ReminderController', 'markRead'],
    'reminders/mark-all-read' => ['ReminderController', 'markAllRead'],

    // API (для AJAX-запитів)
    'api/events'          => ['ApiController', 'events'],
    'api/events/upcoming' => ['ApiController', 'upcoming'],
    'api/notifications'   => ['ApiController', 'notifications'],
    'api/statistics'      => ['ApiController', 'statistics'],
    'api/calendar-data'   => ['ApiController', 'calendarData'],

    // Адміністрування
    'admin'               => ['AdminController', 'index'],
    'admin/users'         => ['AdminController', 'users'],
    'admin/users/toggle'  => ['AdminController', 'toggleUser'],
    'admin/users/delete'  => ['AdminController', 'deleteUser'],
    'admin/events'        => ['AdminController', 'events'],
    'admin/statistics'    => ['AdminController', 'statistics'],
    'admin/logs'          => ['AdminController', 'logs'],
];
