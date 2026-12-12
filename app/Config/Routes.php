<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// What the "+" windows edit (Category, Unit, Mode of procurement ... ): one list of kinds for all four routes below
$choiceKinds = 'category|unit|mode|delivery|payment|fund|purpose|reqpurpose|orderpurpose|supplier|place|quote|notedby|notedpos|poapprover|poapproverpos|reqposition|reqapprover|reqapproverpos';

// ------------------------------------------------------------
// Pages anybody can open (no login needed yet)
// ------------------------------------------------------------
$routes->get('/', 'Auth::index');
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::login');
$routes->post('logout', 'Auth::logout');
$routes->get('signup', 'Auth::signup');
$routes->post('signup', 'Auth::register');

// ------------------------------------------------------------
// Pages BOTH Admin and Staff can open (must be logged in)
// ------------------------------------------------------------
$routes->group('', ['filter' => 'auth'], static function ($routes) use ($choiceKinds) {
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('dashboard/low-print', 'Dashboard::lowPrint');        // every low item on paper, to check on the shelves

    // Requests
    $routes->get('requests', 'Requests::index');
    $routes->get('requests/create', 'Requests::create');
    $routes->get('requests/items', 'Requests::items');                 // every requested item in one list
    $routes->get('requests/items/print', 'Requests::itemsPrint');      // ...on the paper layout
    $routes->post('requests/save', 'Requests::save');
    // "+" on the form: the Category / Unit list (everyone can look and add; renaming and deleting are Admin only, below)
    $routes->get("requests/choices/({$choiceKinds})", 'Requests::choices/$1');
    $routes->post("requests/choices/({$choiceKinds})/add", 'Requests::addChoice/$1');
    $routes->get('requests/view/(:num)', 'Requests::view/$1');
    $routes->get('requests/print/(:num)', 'Requests::print/$1');         // paper-style Purchase Request
    $routes->get('requests/export', 'Requests::export');           // Excel report (Staff: their own)

    // Withdrawals (releasing items to someone)
    $routes->get('withdrawals', 'Withdrawals::index');
    $routes->get('withdrawals/create', 'Withdrawals::create');
    $routes->post('withdrawals/save', 'Withdrawals::save');
    $routes->get('withdrawals/view/(:num)', 'Withdrawals::view/$1');
    $routes->get('withdrawals/print/(:num)', 'Withdrawals::print/$1');   // paper release slip, to sign
    $routes->get('withdrawals/items', 'Withdrawals::items');       // every item withdrawn: who took it, when, why
    $routes->get('withdrawals/export', 'Withdrawals::export');     // Excel report (Staff: their own)
});

// ------------------------------------------------------------
// Pages ONLY the Admin can open
// ------------------------------------------------------------
$routes->group('', ['filter' => 'auth:admin'], static function ($routes) use ($choiceKinds) {
    // Rename / delete a Category or Unit (the "+" window on a new request)
    $routes->post("requests/choices/({$choiceKinds})/rename", 'Requests::renameChoice/$1');
    $routes->post("requests/choices/({$choiceKinds})/delete", 'Requests::deleteChoice/$1');

    // Stock items
    $routes->get('items', 'Items::index');
    $routes->get('items/edit/(:num)', 'Items::edit/$1');
    $routes->get('items/history/(:num)', 'Items::history/$1');   // every stock movement of one item, with the running count
    $routes->post('items/save', 'Items::save');
    $routes->post('items/delete/(:num)', 'Items::delete/$1');
    $routes->get('items/restock/(:num)', 'Items::restock/$1');   // add stock straight away
    $routes->post('items/restock', 'Items::saveRestock');

    // Purchase Orders
    $routes->get('orders', 'Orders::index');
    $routes->get('orders/create/(:num)', 'Orders::create/$1');
    $routes->post('orders/save', 'Orders::save');
    $routes->get('orders/view/(:num)', 'Orders::view/$1');
    $routes->get('orders/print/(:num)', 'Orders::print/$1');        // printable PO, laid out like a supplier quote
    $routes->get('orders/export', 'Orders::export');               // Excel report

    // Delivery receipts (the store's receipt for a delivery on a PO; does not change stock)
    $routes->get('delivery-receipts', 'DeliveryReceipts::index');
    $routes->get('delivery-receipts/create/(:num)', 'DeliveryReceipts::create/$1');   // (:num) = the purchase order
    $routes->post('delivery-receipts/save', 'DeliveryReceipts::save');
    $routes->get('delivery-receipts/view/(:num)', 'DeliveryReceipts::view/$1');
    $routes->get('delivery-receipts/print/(:num)', 'DeliveryReceipts::print/$1');
    $routes->get('delivery-receipts/export', 'DeliveryReceipts::export');             // Excel report

    // Acceptance (receiving a delivery)
    $routes->get('acceptance', 'Acceptance::index');
    $routes->get('acceptance/items', 'Acceptance::items');               // Supply Delivery Slip: every item delivered
    $routes->get('acceptance/items/print', 'Acceptance::itemsPrint');
    $routes->get('acceptance/create/(:num)', 'Acceptance::create/$1');
    $routes->post('acceptance/save', 'Acceptance::save');
    $routes->get('acceptance/view/(:num)', 'Acceptance::view/$1');
    $routes->get('acceptance/review/(:num)', 'Acceptance::review/$1');   // check for damaged goods, then add to stock
    $routes->post('acceptance/review', 'Acceptance::saveReview');
    $routes->get('acceptance/damage/(:num)', 'Acceptance::damageReport/$1');   // printable report of the damaged lines
    $routes->get('acceptance/export', 'Acceptance::export');       // Excel report

    // User accounts
    $routes->get('users', 'Users::index');
    $routes->get('users/create', 'Users::create');
    $routes->get('users/edit/(:num)', 'Users::edit/$1');
    $routes->post('users/save', 'Users::save');
    $routes->post('users/toggle/(:num)', 'Users::toggle/$1');
});
