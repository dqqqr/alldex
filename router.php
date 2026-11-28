<?php

// Router for the PHP built-in server: php -S localhost:8000 router.php
// The built-in server ignores .htaccess, so the same blocking rules are written here.

$path = rawurldecode(parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH));

if(preg_match("#^/(storage|database|libs)(/|$)#i", $path) || preg_match("#/\.#", $path) || preg_match("#\.(sql|md)$#i", $path) || preg_match("#^/files/.*\.php#i", $path) || $path === "/router.php"){
    http_response_code(404);
    echo "404 Not Found";
    return true;
}

return false;
