<?php
require_once __DIR__ . '/auth.php';

requireAuthenticatedUser();
header('Location: ../quizz.php');
exit;
