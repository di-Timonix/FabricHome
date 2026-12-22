<?php
/** @var $exception \Exception */
$rawCode = (int)($exception->getCode() ?: 404);
$statusCode = ($rawCode >= 400 && $rawCode <= 599) ? $rawCode : 500;
http_response_code($statusCode);
?>

<h3><?php echo htmlspecialchars((string)$statusCode, ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($exception->getMessage() ?: 'Page not found', ENT_QUOTES, 'UTF-8'); ?></h3>

