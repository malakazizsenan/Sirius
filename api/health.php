<?php require __DIR__.'/bootstrap.php';echo json_encode(['ok'=>true,'database'=>true,'groq_configured'=>GROQ_API_KEY!=='','model'=>GROQ_MODEL],JSON_UNESCAPED_UNICODE);
