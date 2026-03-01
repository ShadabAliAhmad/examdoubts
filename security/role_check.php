<?php
function checkPermission($permission)
{
    if (!isset($_SESSION['permissions'])) {
        return false;
    }

    if (in_array('ALL', $_SESSION['permissions'])) {
        return true;
    }

    return in_array($permission, $_SESSION['permissions']);
}
