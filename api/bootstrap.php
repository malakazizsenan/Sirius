<?php
session_start(); header('Content-Type: application/json; charset=utf-8');
require_once __DIR__.'/../src/SessionRepository.php'; require_once __DIR__.'/../src/AssessmentEngine.php'; require_once __DIR__.'/../src/RecommendationEngine.php'; require_once __DIR__.'/../src/AIController.php';
try { Database::init(); } catch(Throwable $e){ http_response_code(500); echo json_encode(['error'=>'تعذر الاتصال بقاعدة البيانات. أنشئ قاعدة sirius واستورد sql/schema.sql ثم حاول مرة أخرى.']); exit; }
function body(): array { $x=json_decode(file_get_contents('php://input'),true); return is_array($x)?$x:[]; }
function currentSession(): ?array { $id=$_SESSION['sirius_session_id']??null; return $id?SessionRepository::get($id):null; }
