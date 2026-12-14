<?php

/**
 * Web Routes - TIF Hub
 */

use App\Core\Router;

/** @var Router $router */

// Auth & Unduh Aplikasi Android
$router->get('/download-app', 'AppDownloadController@download');
$router->get('/login',     'AuthController@showLogin',    ['guest']);
$router->post('/login',    'AuthController@login',        ['guest']);
$router->post('/logout',   'AuthController@logout',       ['auth']);
$router->get('/logout',    'AuthController@logout',       ['auth']);
$router->get('/change-password', 'ProfileController@redirectPasswordChange', ['student']);
$router->post('/change-password', 'ProfileController@redirectPasswordChange', ['student']);

// Student - Home
$router->get('/', 'HomeController@index', ['student']);

// Student - Projects (katalog = galeri)
$router->get('/projects',              'ProjectController@index', ['student']);
$router->get('/projects/{slug}',       'ProjectController@show',  ['student']);
$router->post('/projects/{id}/claim',  'ProjectController@claim', ['student']);
$router->get('/projects/{id}/edit',    'ProjectController@edit',  ['student']);
$router->post('/projects/{id}/update', 'ProjectController@update', ['student']);

// Student - Project War / Klaim Proyek
$router->get('/claims/select',  'ClaimController@select', ['student']);
$router->post('/claims',        'ClaimController@store',  ['student']);
$router->get('/claims/{id}',    'ClaimController@show',   ['student']);
$router->post('/profile/claims/{id}/link', 'ProfileController@linkClaimToGroup', ['student']);

// Student - Wishlist
$router->get('/wishlists',              'WishlistController@index',  ['student']);
$router->post('/wishlists/{id}/add',    'WishlistController@add',    ['student']);
$router->post('/wishlists/{id}/remove', 'WishlistController@remove', ['student']);
$router->post('/wishlists/{id}/claim',  'WishlistController@claim',  ['student']);

// Student - Profile
$router->get('/profile', 'ProfileController@index', ['student']);
$router->get('/pakta/view', 'ProfileController@viewIntegrity', ['student']);
$router->get('/pakta/download', 'ProfileController@downloadIntegrity', ['student']);
$router->post('/profile/avatar', 'ProfileController@updateAvatar', ['student']);
$router->post('/profile/avatar/remove', 'ProfileController@removeAvatar', ['student']);
$router->get('/profile/edit', 'ProfileController@edit', ['student']);
$router->post('/profile/group/name', 'ProfileController@updateGroupName', ['student']);
$router->post('/profile/group/create', 'ProfileController@createGroup', ['student']);
$router->post('/profile/update', 'ProfileController@update', ['student']);
$router->post('/profile/password', 'ProfileController@updatePassword', ['student']);
$router->get('/profile/students/search', 'ProfileController@searchStudents', ['student']);
$router->post('/profile/projects/{id}/members/add', 'ProfileController@addMember', ['student']);
$router->post('/profile/projects/{id}/members/remove', 'ProfileController@removeMember', ['student']);
$router->post('/profile/projects/{id}/members/update', 'ProfileController@updateMember', ['student']);
$router->post('/profile/members/manual', 'ProfileController@addManualMember', ['student']);
$router->post('/profile/projects/{id}/leave', 'ProfileController@leaveProject', ['student']);
$router->post('/profile/invitations', 'ProfileController@sendInvitation', ['student']);
$router->post('/profile/invitations/{id}/accept', 'ProfileController@acceptInvitation', ['student']);
$router->post('/profile/invitations/{id}/reject', 'ProfileController@rejectInvitation', ['student']);
$router->post('/profile/invitations/{id}/cancel', 'ProfileController@cancelInvitation', ['student']);
$router->post('/profile/group/leader', 'ProfileController@updateGroupLeader', ['student']);

// Student - Notifications
$router->get('/notifications', 'NotificationController@index', ['student']);
$router->post('/notifications/{id}/read', 'NotificationController@markAsRead', ['student']);
$router->post('/notifications/read-all', 'NotificationController@markAllAsRead', ['student']);
$router->get('/notifications/fetch', 'NotificationController@fetchDropdown', ['student']);

// Admin
$router->get('/admin', 'AdminController@dashboard', ['admin']);
$router->get('/admin/profile', 'AdminController@profile', ['admin']);
$router->get('/admin/profile/password', 'AdminController@profilePasswordPage', ['admin']);
$router->get('/admin/profile/avatar', 'AdminController@profileAvatarPage', ['admin']);
$router->get('/admin/profile/edit', 'AdminController@profileEdit', ['admin']);
$router->post('/admin/profile/update', 'AdminController@profileUpdate', ['admin']);
$router->post('/admin/profile/password', 'AdminController@profilePasswordUpdate', ['admin']);
$router->post('/admin/profile/avatar', 'AdminController@profileAvatarUpdate', ['admin']);
$router->post('/admin/profile/avatar/remove', 'AdminController@profileAvatarRemove', ['admin']);

// Admin - Students
$router->get('/admin/students',              'AdminController@students',       ['admin']);
$router->get('/admin/students/create',       'AdminController@studentCreate',  ['admin']);
$router->post('/admin/students',             'AdminController@studentStore',    ['admin']);
$router->get('/admin/students/import',        'AdminController@studentImport',  ['admin']);
$router->get('/admin/students/import/template','AdminController@studentImportTemplate', ['admin']);
$router->post('/admin/students/import/preview','AdminController@studentImportPreview', ['admin']);
$router->post('/admin/students/import/confirm','AdminController@studentImportConfirm', ['admin']);
$router->get('/admin/students/import/result', 'AdminController@studentImportResult', ['admin']);
$router->get('/admin/students/import/report', 'AdminController@studentImportReport', ['admin']);
$router->get('/admin/students/{id}',          'AdminController@studentShow',    ['admin']);
$router->get('/admin/students/{id}/edit',    'AdminController@studentEdit',    ['admin']);
$router->post('/admin/students/{id}',        'AdminController@studentUpdate',   ['admin']);
$router->post('/admin/students/{id}/reset-password', 'AdminController@studentResetPassword', ['admin']);
$router->post('/admin/students/{id}/delete', 'AdminController@studentDelete',  ['admin']);
$router->post('/admin/students/{id}/activate', 'AdminController@studentActivate', ['admin']);

// Admin - Academic period
$router->get('/admin/academic-settings', 'AdminController@academicSettings', ['admin']);
$router->post('/admin/academic-settings', 'AdminController@academicSettingsUpdate', ['admin']);

// Admin - Projects
$router->get('/admin/projects',              'AdminController@projects',       ['admin']);
$router->get('/admin/projects/create',       'AdminController@projectCreate',  ['admin']);
$router->post('/admin/projects',             'AdminController@projectStore',   ['admin']);
$router->get('/admin/projects/{id}/edit',    'AdminController@projectEdit',    ['admin']);
$router->post('/admin/projects/{id}',        'AdminController@projectUpdate',  ['admin']);
$router->post('/admin/projects/{id}/delete', 'AdminController@projectDelete',  ['admin']);

// Admin - Project War
$router->get('/admin/war',                    'AdminController@war',              ['admin']);
$router->post('/admin/war',                   'AdminController@warUpdate',        ['admin']);
$router->post('/admin/war/pakta/upload',      'AdminController@integrityUpload',  ['admin']);
$router->post('/admin/war/pakta/{id}/publish','AdminController@integrityPublish', ['admin']);
$router->post('/admin/war/pakta/{id}/unpublish','AdminController@integrityUnpublish', ['admin']);
$router->post('/admin/war/pakta/{id}/delete', 'AdminController@integrityDelete',  ['admin']);
$router->get('/admin/pakta/view/{id}',        'AdminController@integrityView',    ['admin']);
$router->get('/admin/claims',                 'AdminController@claims',           ['admin']);
$router->get('/admin/claims/{id}',            'AdminController@claimShow',        ['admin']);
$router->get('/admin/violations',             'AdminController@violations',       ['admin']);
$router->post('/admin/violations/{id}/review','AdminController@violationReview',  ['admin']);