<?php
if (isset($id) && ctype_digit((string)$id)) {
    $idInt = (int)$id;
    $res = mysqli_query($conn, "SELECT * FROM db WHERE id = $idInt LIMIT 1");
    if ($res && ($row = $res->fetch_assoc())) {
        foreach ($row as $key => $value) {
            $$key = $value;
        }
    }
}
?>
