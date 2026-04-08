<?php
require 'config/db.php';

if (isset($_SESSION['user_id'])) {
	if (($_SESSION['user_role'] ?? '') === 'admin') {
		header('Location: admin/index.php');
		exit;
	}

	header('Location: dashboard.php');
	exit;
}

header('Location: login.php');
exit;
