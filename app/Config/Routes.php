<?php
namespace Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->get('/', 'Portal::home');
$routes->get('event/(:num)', 'Portal::event/$1');
$routes->get('login','Portal::login');
$routes->get('register','Portal::register');
$routes->post('login','Portal::authenticate');
$routes->post('register','Portal::signup');
$routes->post('logout','Portal::logout');
$routes->post('book','Portal::book');
$routes->get('orders','Portal::orders');
$routes->post('pay/(:num)','Portal::pay/$1');
$routes->get('manage','Portal::manage');
$routes->post('event/save','Portal::saveEvent');
$routes->post('ticket/save','Portal::saveTicket');
$routes->post('user/save','Portal::saveUser');
$routes->post('event/delete','Portal::deleteEvent');
$routes->post('ticket/delete','Portal::deleteTicket');
$routes->post('user/delete','Portal::deleteUser');
$routes->post('checkin','Portal::checkin');
$routes->get('report','Portal::report');
$routes->get("ticket/(:num)/pdf","Portal::ticketPdf/$1");
$routes->get("report/pdf","Portal::reportPdf");
