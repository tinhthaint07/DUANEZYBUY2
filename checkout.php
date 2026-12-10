<?php

require_once __DIR__ . '/app/Controllers/CheckoutController.php';

$controller = new CheckoutController($db);
$controller->index();
