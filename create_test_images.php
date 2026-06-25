<?php
// Créer des images de test pour les produits
for ($i = 1; $i <= 6; $i++) {
    $image = imagecreate(400, 300);
    $bg = imagecolorallocate($image, rand(100, 200), rand(100, 200), rand(100, 200));
    $text = imagecolorallocate($image, 255, 255, 255);
    imagefill($image, 0, 0, $bg);
    imagestring($image, 5, 150, 140, 'Product ' . $i, $text);
    imagejpeg($image, 'public/uploads/products/product_' . $i . '.jpg');
    imagedestroy($image);
}
echo 'Images créées avec succès';
