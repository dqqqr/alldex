<?php

// Change profile photo: JPG/PNG only, max 2 MB, random file name, image is re-created with GD.

session_start([
    "cookie_httponly" => true,
    "cookie_samesite" => "Lax",
    "use_strict_mode" => true,
]);

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: /profile.php");
    exit;
}

if(!isset($_SESSION["user"])){
    header("Location: /login.php");
    exit;
}

if(!hash_equals($_SESSION["csrf_token"] ?? "", (string) ($_POST["csrf_token"] ?? ""))){
    $_SESSION["error"] = "Your form has expired. Please try again.";
    header("Location: /profile.php");
    exit;
}

$user = $_SESSION["user"];

// PHP 8.1+ throws an exception when the connection fails, so catch it instead of checking for false
try {
    $conn = mysqli_connect("localhost", "root", "", "alldex");
} catch (mysqli_sql_exception $ex) {
    error_log("Database connection failed: " . $ex->getMessage());
    die("Database Error");
}

$photo = $_FILES["photo"] ?? null;

if(!is_array($photo) || $photo["error"] !== UPLOAD_ERR_OK){
    $_SESSION["error"] = "Please choose a photo to upload.";
    header("Location: /profile.php");
    exit;
}

if($photo["size"] > 2 * 1024 * 1024){
    $_SESSION["error"] = "Photo must be at most 2 MB.";
    header("Location: /profile.php");
    exit;
}

// Check the real content of the file, not only the extension
$photoExt = strtolower(pathinfo($photo["name"], PATHINFO_EXTENSION));
$photoMime = mime_content_type($photo["tmp_name"]);

if(!in_array($photoExt, ["png", "jpg", "jpeg"]) || !in_array($photoMime, ["image/png", "image/jpeg"]) || !getimagesize($photo["tmp_name"])){
    $_SESSION["error"] = "Photo must be a JPG or PNG image.";
    header("Location: /profile.php");
    exit;
}

$storedName = bin2hex(random_bytes(16)) . ($photoMime === "image/png" ? ".png" : ".jpg");
$target = __DIR__ . "/../files/avatars/" . $storedName;

// Re-create the image with GD, this removes any code hidden inside the file
if($photoMime === "image/png"){
    $image = imagecreatefrompng($photo["tmp_name"]);
    imagesavealpha($image, true);
    $saved = $image && imagepng($image, $target);
} else {
    $image = imagecreatefromjpeg($photo["tmp_name"]);
    $saved = $image && imagejpeg($image, $target, 90);
}

if(!$saved){
    $_SESSION["error"] = "Photo could not be saved.";
    header("Location: /profile.php");
    exit;
}

$photoPath = "/files/avatars/" . $storedName;

$stmt = mysqli_prepare($conn, "UPDATE users SET profile_photo_path = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
mysqli_stmt_bind_param($stmt, "si", $photoPath, $user["id"]);
mysqli_stmt_execute($stmt);

// Delete the old photo
if(!empty($user["profile_photo_path"]) && preg_match("#^/files/avatars/[a-f0-9]{32}\.(jpg|png)$#", $user["profile_photo_path"])){
    @unlink(__DIR__ . "/.." . $user["profile_photo_path"]);
}

$_SESSION["user"]["profile_photo_path"] = $photoPath;

$_SESSION["success"] = "Your profile photo has been changed.";
header("Location: /profile.php");
exit;
