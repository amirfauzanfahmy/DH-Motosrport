<?php
require __DIR__ . '/includes/bootstrap.php';
if (!request_method('POST')) { http_response_code(405); exit('Method not allowed.'); }
verify_csrf();
logout_user();
session_start();flash('success','You have been signed out.');redirect('index.php');
