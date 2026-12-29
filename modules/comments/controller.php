<?php

if (isset($_POST['toggle'])) {
    $db->prepare('UPDATE comments SET approved=1-approved WHERE id=?')->execute([(int) $_POST['toggle']]);
    redirectTo('page=comments');
}
