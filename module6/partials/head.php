<?php
/** partials/head.php - <head> + assets.  Vars: $m6['title'] */
$m6v = static fn(string $f): string => (string)(@filemtime(dirname(__DIR__, 2) . '/' . $f) ?: time());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
    <title>StitchShe Administration Console<?php echo !empty($m6['title']) ? ' - ' . htmlspecialchars((string)$m6['title'], ENT_QUOTES, 'UTF-8') : ''; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Open+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Roboto+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://www.optimizecdn.com/directory/cdn/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="shell.css?v=<?php echo $m6v('shell.css'); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="module6/shell-sidebar.css?v=<?php echo $m6v('module6/shell-sidebar.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.15/theme/material-darker.min.css">
    <link rel="stylesheet" href="module6/module6.css?v=<?php echo $m6v('module6/module6.css'); ?>">
</head>
