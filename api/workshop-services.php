<?php
require dirname(__DIR__).'/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$workshopId=(int)($_GET['workshop_id']??0);
$services=$workshopId?fetch_all("SELECT s.id,s.name,ws.price_min,ws.price_max,ws.duration_minutes FROM workshop_services ws JOIN services s ON s.id=ws.service_id WHERE ws.workshop_id=? AND ws.status='Active' AND s.status='Active' ORDER BY s.name",[$workshopId]):[];
echo json_encode(['services'=>$services],JSON_UNESCAPED_UNICODE);
