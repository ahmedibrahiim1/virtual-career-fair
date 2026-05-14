<?php
// ============================================================
// Virtual Career Fair — Public Entry Point
// z

// Autoload core files
define('ROOT_PATH', dirname(__DIR__));
require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/config/Database.php';
require_once ROOT_PATH . '/core/Model.php';
require_once ROOT_PATH . '/core/Controller.php';
require_once ROOT_PATH . '/core/Router.php';

// Start session
session_start();

// Instantiate router
$router = new Router();

// ---- AUTH ----
$router->get('/auth/login',        'AuthController@loginForm');
$router->post('/auth/login',       'AuthController@login');
$router->get('/auth/register',     'AuthController@registerForm');
$router->post('/auth/register',    'AuthController@register');
$router->post('/auth/logout',      'AuthController@logout');
$router->get('/auth/unauthorized', 'AuthController@unauthorized');
$router->get('/company/apply',     'CompanyController@applyForm');
$router->post('/company/apply',    'CompanyController@applySubmit');

// ---- DASHBOARD (redirect based on role) ----
$router->get('/',               'DashboardController@index');
$router->get('/dashboard',      'DashboardController@index');
$router->get('/notifications',  'DashboardController@notifications');

// ---- STUDENT ----
$router->get('/student/dashboard',                    'StudentController@dashboard');
$router->get('/student/profile',                      'StudentController@profile');
$router->post('/student/profile/update',              'StudentController@updateProfile');
$router->post('/student/resume/upload',               'StudentController@uploadResume');
$router->post('/student/resume/{id}/activate',        'StudentController@setActiveResume');
$router->post('/student/resume/{id}/delete',          'StudentController@deleteResume');
$router->post('/student/resume/{id}/rename',          'StudentController@renameResume');
$router->get('/student/fairs',                        'StudentController@fairs');
$router->get('/student/fair/{id}/booths',             'StudentController@booths');
$router->get('/student/booth/{id}',                   'StudentController@boothDetail');
$router->post('/student/booth/{id}/join-queue',       'StudentController@joinQueue');
$router->post('/student/booth/{id}/leave-queue',      'StudentController@leaveQueue');
$router->get('/student/session/check',                'StudentController@checkSession');
$router->get('/student/session/{id}',                 'StudentController@session');
$router->post('/student/session/{id}/message',        'StudentController@sendMessage');
$router->get('/student/session/{id}/messages',        'StudentController@getMessages');
$router->post('/student/session/{id}/feedback',       'StudentController@submitFeedback');
$router->get('/student/history',                      'StudentController@history');

// ---- RECRUITER ----
$router->get('/recruiter/dashboard',                   'RecruiterController@dashboard');
$router->get('/recruiter/booth/{id}/manage',           'RecruiterController@manageBooth');
$router->post('/recruiter/booth/{id}/queue-status',    'RecruiterController@updateQueueStatus');
$router->post('/recruiter/booth/{id}/next',            'RecruiterController@callNext');
$router->post('/recruiter/session/{id}/end',           'RecruiterController@endSession');
$router->post('/recruiter/session/{id}/extend',        'RecruiterController@extendSession');
$router->post('/recruiter/session/{id}/rate',          'RecruiterController@rateCandidate');
$router->get('/recruiter/candidates',                  'RecruiterController@candidates');
$router->post('/recruiter/invite/{id}',                'RecruiterController@sendInvitation');
$router->post('/recruiter/session/{id}/message',       'RecruiterController@sendMessage');
$router->get('/recruiter/session/{id}/messages',       'RecruiterController@getMessages');

// ---- ADMIN ----
$router->get('/admin/dashboard',           'AdminController@dashboard');
$router->get('/admin/users',               'AdminController@users');
$router->get('/admin/users/{id}/edit',     'AdminController@editUser');
$router->post('/admin/users/{id}/update',  'AdminController@updateUser');
$router->post('/admin/users/{id}/delete',  'AdminController@deleteUser');
$router->post('/admin/users/{id}/blacklist', 'AdminController@blacklistUser');
$router->get('/admin/companies',           'AdminController@companies');
$router->post('/admin/companies/{id}/approve', 'AdminController@approveCompany');
$router->post('/admin/companies/{id}/reject', 'AdminController@rejectCompany');
$router->get('/admin/events',              'AdminController@events');
$router->post('/admin/events/create',      'AdminController@createEvent');
$router->post('/admin/events/{id}/update', 'AdminController@updateEvent');
$router->post('/admin/events/{id}/delete', 'AdminController@deleteEvent');
$router->get('/admin/reports',             'AdminController@reports');
$router->get('/admin/audit',               'AdminController@auditLog');


// ---- ALUMNI ----
$router->get('/alumni/dashboard',           'AlumniController@dashboard');
$router->get('/alumni/profile',             'AlumniController@profile');
$router->post('/alumni/profile/update',     'AlumniController@updateProfile');
$router->post('/alumni/mentor/toggle',      'AlumniController@toggleMentor');
$router->get('/alumni/notifications',       'AlumniController@notifications');

// Dispatch
$router->dispatch();
