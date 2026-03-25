<?php

declare(strict_types=1);

function getConnection(): mysqli
{
    $host = "bcraltitd5bdlnblfesx-mysql.services.clever-cloud.com";
    $user = "u1pmy66afotzmqpp";
    $pass = "d9H4YWaxlebh6TenSqy7";
    $dbname = "bcraltitd5bdlnblfesx";
    $port = 3306;

    $conn = mysqli_connect($host, $user, $pass, $dbname, $port);



    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    return $conn;
}
