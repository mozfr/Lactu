<?php
// Included by the administration pages: only let the administrator in
if (!is_admin()) {
    header('Location: login.php');
    die();
}
