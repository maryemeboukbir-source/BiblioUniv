<?php
require_once __DIR__ . '/../../includes/admin_common.php';

requireAdminAccess();
header('Location: ' . BASE_URL . 'pages/admin/dashboard.php');
exit;
