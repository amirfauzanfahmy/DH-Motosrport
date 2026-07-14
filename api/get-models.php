<?php
require dirname(__DIR__).'/includes/bootstrap.php';header('Content-Type: application/json; charset=utf-8');$makeId=(int)($_GET['make_id']??0);echo json_encode(['models'=>$makeId?fetch_all('SELECT id,name FROM vehicle_models WHERE vehicle_make_id=? ORDER BY name',[$makeId]):[]],JSON_UNESCAPED_UNICODE);
