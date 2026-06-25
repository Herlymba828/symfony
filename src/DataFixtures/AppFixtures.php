<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Product;
use App\Entity\Category;
use App\Entity\StockMovement;
use App\Entity\AuditLog;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Fixtures de données de démonstration.
 *
 * Peuple la base de données avec un jeu de données réaliste pour
 * les environnements de développement et de recette :
 *
 *   - 2 utilisateurs (admin + user standard)
 *   - 15 catégories couvrant l'ensemble du catalogue
 *   - ~120 produits répartis sur les catégories avec marque/modèle optionnels
 *   - 2 à 5 mouvements de stock aléatoires par produit (IN/OUT/ADJUSTMENT/RETURN)
 *   - 1 à 3 entrées d'audit par produit avec auteur et horodatage aléatoires
 *
 * Usage : php bin/console doctrine:fixtures:load
 */
class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    /**
     * @param UserPasswordHasherInterface $passwordHasher Service de hachage des mots de passe
     */
    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    /**
     * Charge toutes les fixtures dans la base de données.
     *
     * L'ordre de création est important :
     *   1. Utilisateurs (référencés par les mouvements et logs)
     *   2. Catégories (référencées par les produits)
     *   3. Produits (référencés par les mouvements et logs)
     *   4. Mouvements de stock (calcul de quantité cumulé dans la boucle)
     *   5. Entrées d'audit
     *   6. flush() unique en fin de chargement
     *
     * @param ObjectManager $manager Gestionnaire Doctrine pour la persistance
     */
    public function load(ObjectManager $manager): void
    {
        // Créer un utilisateur admin
        $admin = new User();
        $admin->setEmail('admin@symphony.com');
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $admin->setRoles(['ROLE_ADMIN', 'ROLE_USER']);
        $manager->persist($admin);

        // Créer un utilisateur standard
        $user = new User();
        $user->setEmail('user@symphony.com');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'user123'));
        $user->setRoles(['ROLE_USER']);
        $manager->persist($user);

        // Créer des catégories
        $categories = [
            'Électronique' => 'Appareils électroniques et accessoires',
            'Vêtements' => 'Vêtements et accessoires de mode',
            'Alimentation' => 'Produits alimentaires et boissons',
            'Maison' => 'Articles pour la maison et décoration',
            'Sports' => 'Équipements et accessoires sportifs',
            'Beauté' => 'Produits de beauté et soins personnels',
            'Livres' => 'Livres, papeterie et fournitures de bureau',
            'Jouets' => 'Jouets et jeux pour enfants',
            'Automobile' => 'Accessoires automobiles et entretien',
            'Jardin' => 'Jardinage et extérieur',
            'Santé' => 'Produits de santé et bien-être',
            'Musique' => 'Instruments de musique et audio',
            'Animaux' => 'Produits pour animaux de compagnie',
            'Bébé' => 'Articles pour bébé et puériculture',
            'High-Tech' => 'Gadgets et technologies avancées'
        ];

        $categoryEntities = [];
        foreach ($categories as $name => $description) {
            $category = new Category();
            $category->setName($name);
            $category->setSlug(strtolower(str_replace(' ', '-', $name)));
            $category->setDescription($description);
            $category->setActive(true);
            $manager->persist($category);
            $categoryEntities[$name] = $category;
        }

        // Créer des produits avec différentes caractéristiques
        $products = [
            // Électronique
            ['name' => 'iPhone 15 Pro', 'description' => 'Smartphone Apple avec puce A17 Pro, écran Super Retina XDR 6.1"', 'price' => 1229.00, 'quantity' => 45, 'category' => 'Électronique', 'brand' => 'Apple', 'model' => 'A3101'],
            ['name' => 'MacBook Pro 14"', 'description' => 'Ordinateur portable Apple avec puce M3 Pro, 18 Go RAM, 512 Go SSD', 'price' => 2499.00, 'quantity' => 12, 'category' => 'Électronique', 'brand' => 'Apple', 'model' => 'Mac14,3'],
            ['name' => 'AirPods Pro 2', 'description' => 'Écouteurs Bluetooth Apple avec réduction de bruit active', 'price' => 279.00, 'quantity' => 78, 'category' => 'Électronique', 'brand' => 'Apple', 'model' => 'MTJV3'],
            ['name' => 'Samsung Galaxy S24', 'description' => 'Smartphone Android avec écran AMOLED 6.2", 256 Go', 'price' => 899.00, 'quantity' => 32, 'category' => 'Électronique', 'brand' => 'Samsung', 'model' => 'SM-S921B'],
            ['name' => 'iPad Air 5', 'description' => 'Tablette Apple avec puce M1, écran 10.9", 64 Go', 'price' => 649.00, 'quantity' => 28, 'category' => 'Électronique', 'brand' => 'Apple', 'model' => 'A2588'],
            ['name' => 'Sony WH-1000XM5', 'description' => 'Casque audio sans fil avec réduction de bruit active', 'price' => 349.00, 'quantity' => 55, 'category' => 'Électronique', 'brand' => 'Sony', 'model' => 'WH-1000XM5'],
            ['name' => 'GoPro Hero 12', 'description' => 'Caméra action 4K, étanche, stabilisation avancée', 'price' => 399.00, 'quantity' => 18, 'category' => 'Électronique', 'brand' => 'GoPro', 'model' => 'CHDHX-501'],
            ['name' => 'Nintendo Switch OLED', 'description' => 'Console de jeux portable avec écran OLED 7"', 'price' => 319.00, 'quantity' => 22, 'category' => 'Électronique', 'brand' => 'Nintendo', 'model' => 'HAC-001'],
            
            // Vêtements
            ['name' => 'T-shirt Premium', 'description' => 'T-shirt en coton bio, coupe ajustée, disponible en plusieurs couleurs', 'price' => 29.99, 'quantity' => 150, 'category' => 'Vêtements', 'brand' => 'Uniqlo', 'model' => 'UT-Cotton'],
            ['name' => 'Jean Slim Fit', 'description' => 'Jean denim stretch, coupe slim fit, taille standard', 'price' => 79.99, 'quantity' => 85, 'category' => 'Vêtements', 'brand' => 'Levi\'s', 'model' => '511'],
            ['name' => 'Veste en cuir', 'description' => 'Veste en cuir véritable, coupe classique, plusieurs tailles', 'price' => 199.99, 'quantity' => 35, 'category' => 'Vêtements', 'brand' => 'Zara', 'model' => 'Leather-Jacket'],
            ['name' => 'Robe d\'été', 'description' => 'Robe légère en coton, motifs floraux, coupe fluide', 'price' => 59.99, 'quantity' => 65, 'category' => 'Vêtements', 'brand' => 'H&M', 'model' => 'Summer-Dress'],
            ['name' => 'Pull en laine', 'description' => 'Pull en laine mérinos, chaud et doux, col rond', 'price' => 89.99, 'quantity' => 42, 'category' => 'Vêtements', 'brand' => 'Uniqlo', 'model' => 'Merino-Wool'],
            ['name' => 'Baskets Sport', 'description' => 'Baskets légères avec semelle amortissante, respirantes', 'price' => 79.99, 'quantity' => 95, 'category' => 'Vêtements', 'brand' => 'Nike', 'model' => 'Air-Max'],
            ['name' => 'Sac à main', 'description' => 'Sac à main en cuir synthétique, plusieurs compartiments', 'price' => 49.99, 'quantity' => 58, 'category' => 'Vêtements', 'brand' => 'Michael Kors', 'model' => 'MK-Tote'],
            ['name' => 'Ceinture cuir', 'description' => 'Ceinture en cuir véritable, boucle métallique, plusieurs tailles', 'price' => 34.99, 'quantity' => 120, 'category' => 'Vêtements', 'brand' => 'Hermès', 'model' => 'Belt-Classic'],
            
            // Alimentation
            ['name' => 'Café en grains', 'description' => 'Café arabica premium, torréfaction moyenne, 1kg', 'price' => 24.99, 'quantity' => 200, 'category' => 'Alimentation'],
            ['name' => 'Huile d\'olive vierge', 'description' => 'Huile d\'olive extra vierge, première pression à froid, 500ml', 'price' => 18.50, 'quantity' => 95, 'category' => 'Alimentation'],
            ['name' => 'Thé vert bio', 'description' => 'Thé vert biologique, 100 sachets, origine Japon', 'price' => 14.99, 'quantity' => 180, 'category' => 'Alimentation'],
            ['name' => 'Chocolat noir', 'description' => 'Chocolat noir 70% cacao, tablette 100g, origine Équateur', 'price' => 5.99, 'quantity' => 250, 'category' => 'Alimentation'],
            ['name' => 'Pâtes italiennes', 'description' => 'Pâtes de blé dur, format spaghetti, 500g', 'price' => 3.49, 'quantity' => 300, 'category' => 'Alimentation'],
            ['name' => 'Miel de montagne', 'description' => 'Miel pur de montagne, 500g, récolté en France', 'price' => 12.99, 'quantity' => 85, 'category' => 'Alimentation'],
            ['name' => 'Vin rouge', 'description' => 'Vin rouge AOC Bordeaux, millésime 2020, 75cl', 'price' => 19.99, 'quantity' => 150, 'category' => 'Alimentation'],
            ['name' => 'Fromage affiné', 'description' => 'Fromage au lait cru, affiné 6 mois, 200g', 'price' => 8.99, 'quantity' => 75, 'category' => 'Alimentation'],
            
            // Maison
            ['name' => 'Lampe LED design', 'description' => 'Lampe de bureau LED avec variateur d\'intensité, design moderne', 'price' => 89.99, 'quantity' => 35, 'category' => 'Maison'],
            ['name' => 'Coussin décoratif', 'description' => 'Coussin en velours, 40x40cm, plusieurs motifs disponibles', 'price' => 34.99, 'quantity' => 60, 'category' => 'Maison'],
            ['name' => 'Tapis salon', 'description' => 'Tapis en laine, 160x230cm, motifs géométriques', 'price' => 149.99, 'quantity' => 20, 'category' => 'Maison'],
            ['name' => 'Miroir mural', 'description' => 'Miroir rond avec cadre en bois, diamètre 80cm', 'price' => 79.99, 'quantity' => 28, 'category' => 'Maison'],
            ['name' => 'Plante artificielle', 'description' => 'Plante artificielle realistic, pot inclus, hauteur 60cm', 'price' => 39.99, 'quantity' => 45, 'category' => 'Maison'],
            ['name' => 'Horloge murale', 'description' => 'Horloge murale minimaliste, mouvement silencieux, 40cm', 'price' => 29.99, 'quantity' => 65, 'category' => 'Maison'],
            ['name' => 'Candle set', 'description' => 'Set de 3 bougies parfumées, cire de soja, 40h chacune', 'price' => 24.99, 'quantity' => 90, 'category' => 'Maison'],
            ['name' => 'Organisateur cuisine', 'description' => 'Organisateur en bambou, 3 niveaux, pour épices et bocaux', 'price' => 19.99, 'quantity' => 110, 'category' => 'Maison'],
            
            // Sports
            ['name' => 'Vélo de course', 'description' => 'Vélo de route carbone, 22 vitesses, cadre léger', 'price' => 1299.00, 'quantity' => 8, 'category' => 'Sports', 'brand' => 'Cannondale', 'model' => 'SuperSix'],
            ['name' => 'Haltères réglables', 'description' => 'Set d\'haltères 2-20kg, ajustables par incréments de 2kg', 'price' => 199.99, 'quantity' => 25, 'category' => 'Sports', 'brand' => 'Nike', 'model' => 'Pro-Set'],
            ['name' => 'Tapis de yoga premium', 'description' => 'Tapis de yoga antidérapant, 6mm d\'épaisseur, 180x60cm', 'price' => 49.99, 'quantity' => 110, 'category' => 'Sports', 'brand' => 'Lululemon', 'model' => 'The-Mat'],
            ['name' => 'Ballon de football', 'description' => 'Ballon de football professionnel, taille 5, cuir synthétique', 'price' => 29.99, 'quantity' => 75, 'category' => 'Sports', 'brand' => 'Adidas', 'model' => 'Teamgeist'],
            ['name' => 'Raquette de tennis', 'description' => 'Raquette de tennis carbone, poids 285g, équilibre neutre', 'price' => 149.99, 'quantity' => 18, 'category' => 'Sports', 'brand' => 'Wilson', 'model' => 'Pro-Staff'],
            ['name' => 'Montre sport', 'description' => 'Montre connectée GPS, cardiofréquencemètre, étanche', 'price' => 199.99, 'quantity' => 32, 'category' => 'Sports', 'brand' => 'Garmin', 'model' => 'Forerunner'],
            ['name' => 'Sac de sport', 'description' => 'Sac de sport spacieux, compartiment pour chaussures, 45L', 'price' => 44.99, 'quantity' => 68, 'category' => 'Sports', 'brand' => 'Under Armour', 'model' => 'Duffel'],
            ['name' => 'Gourde isotherme', 'description' => 'Gourde isotherme 750ml, garde froid 24h, inox', 'price' => 19.99, 'quantity' => 200, 'category' => 'Sports', 'brand' => 'Thermos', 'model' => 'Hydration'],
            
            // Beauté
            ['name' => 'Sérum visage', 'description' => 'Sérum anti-âge à l\'acide hyaluronique, 30ml', 'price' => 39.99, 'quantity' => 95, 'category' => 'Beauté'],
            ['name' => 'Crème hydratante', 'description' => 'Crème hydratante pour peau normale, 50ml', 'price' => 24.99, 'quantity' => 120, 'category' => 'Beauté'],
            ['name' => 'Palette maquillage', 'description' => 'Palette de 12 ombres à paupières, textures mates et satinées', 'price' => 34.99, 'quantity' => 65, 'category' => 'Beauté'],
            ['name' => 'Rouge à lèvres', 'description' => 'Rouge à lèvres longue tenue, finish mat, 12 nuances', 'price' => 18.99, 'quantity' => 180, 'category' => 'Beauté'],
            ['name' => 'Parfum floral', 'description' => 'Eau de parfum 50ml, notes florales et boisées', 'price' => 59.99, 'quantity' => 45, 'category' => 'Beauté'],
            ['name' => 'Brosse cheveux', 'description' => 'Brosse à cheveux en bois, poils naturels, pour tous types', 'price' => 14.99, 'quantity' => 150, 'category' => 'Beauté'],
            ['name' => 'Kit soin homme', 'description' => 'Kit de rasage complet, crème et après-rasage', 'price' => 29.99, 'quantity' => 85, 'category' => 'Beauté'],
            ['name' => 'Huile corporelle', 'description' => 'Huile sèche pour le corps, absorption rapide, 100ml', 'price' => 22.99, 'quantity' => 110, 'category' => 'Beauté'],
            
            // Livres
            ['name' => 'Roman best-seller', 'description' => 'Roman contemporain, 400 pages, format poche', 'price' => 14.99, 'quantity' => 200, 'category' => 'Livres'],
            ['name' => 'Guide cuisine', 'description' => 'Livre de recettes gastronomiques, 250 recettes illustrées', 'price' => 29.99, 'quantity' => 75, 'category' => 'Livres'],
            ['name' => 'BD classique', 'description' => 'Bandes dessinée classique, album couleur, 48 pages', 'price' => 12.99, 'quantity' => 150, 'category' => 'Livres'],
            ['name' => 'Carnet notes', 'description' => 'Carnet de notes à spirale, 100 pages, ligné', 'price' => 4.99, 'quantity' => 300, 'category' => 'Livres'],
            ['name' => 'Stylo plume', 'description' => 'Stylo plume avec cartouche, corps en métal', 'price' => 19.99, 'quantity' => 85, 'category' => 'Livres'],
            ['name' => 'Organisateur bureau', 'description' => 'Organisateur de bureau en bois, 5 compartiments', 'price' => 24.99, 'quantity' => 65, 'category' => 'Livres'],
            ['name' => 'Lampe lecture', 'description' => 'Lampe de lecture LED flexible, clip-on', 'price' => 15.99, 'quantity' => 120, 'category' => 'Livres'],
            ['name' => 'Marque-page set', 'description' => 'Set de 10 marque-pages magnétiques, motifs variés', 'price' => 9.99, 'quantity' => 180, 'category' => 'Livres'],
            
            // Jouets
            ['name' => 'Lego Technic', 'description' => 'Set Lego Technic, 500 pièces, véhicule motorisé', 'price' => 49.99, 'quantity' => 35, 'category' => 'Jouets'],
            ['name' => 'Poupée collection', 'description' => 'Poupée collection avec accessoires, 30cm', 'price' => 34.99, 'quantity' => 45, 'category' => 'Jouets'],
            ['name' => 'Voiture télécommandée', 'description' => 'Voiture télécommandée, vitesse 25km/h, batterie incluse', 'price' => 59.99, 'quantity' => 28, 'category' => 'Jouets'],
            ['name' => 'Puzzle 1000 pièces', 'description' => 'Puzzle paysage, 1000 pièces, dimensions 68x48cm', 'price' => 19.99, 'quantity' => 95, 'category' => 'Jouets'],
            ['name' => 'Jeu de société', 'description' => 'Jeu de stratégie familial, 2-6 joueurs, 8+', 'price' => 29.99, 'quantity' => 65, 'category' => 'Jouets'],
            ['name' => 'Peluche géante', 'description' => 'Peluche ours en peluche, 60cm, doux et lavable', 'price' => 24.99, 'quantity' => 55, 'category' => 'Jouets'],
            ['name' => 'Crayons colorés', 'description' => 'Set de 24 crayons de couleur, bois certifié FSC', 'price' => 8.99, 'quantity' => 200, 'category' => 'Jouets'],
            ['name' => 'Kit sciences', 'description' => 'Kit d\'expériences scientifiques, 10 expériences, 8+', 'price' => 24.99, 'quantity' => 40, 'category' => 'Jouets'],
            
            // Automobile
            ['name' => 'Kit lavage auto', 'description' => 'Kit complet lavage auto, shampoing, chiffons, accessoires', 'price' => 29.99, 'quantity' => 85, 'category' => 'Automobile'],
            ['name' => 'Chargeur batterie', 'description' => 'Chargeur de batterie automatique 12V, 6A', 'price' => 49.99, 'quantity' => 45, 'category' => 'Automobile'],
            ['name' => 'Compresseur portable', 'description' => 'Compresseur d\'air portable, gonflage pneus, LED', 'price' => 34.99, 'quantity' => 65, 'category' => 'Automobile'],
            ['name' => 'Support téléphone', 'description' => 'Support téléphone voiture, aimant, ventouse', 'price' => 14.99, 'quantity' => 150, 'category' => 'Automobile'],
            ['name' => 'Caméra recul', 'description' => 'Caméra de recul HD, écran 4.3", vision nocturne', 'price' => 79.99, 'quantity' => 38, 'category' => 'Automobile'],
            ['name' => 'Organisateur coffre', 'description' => 'Organisateur de coffre pliable, 3 compartiments', 'price' => 24.99, 'quantity' => 95, 'category' => 'Automobile'],
            ['name' => 'Essuie-glaces', 'description' => 'Paire d\'essuie-glaces universels, taille 40cm', 'price' => 19.99, 'quantity' => 180, 'category' => 'Automobile'],
            ['name' => 'Kit réparation pneu', 'description' => 'Kit de réparation pneu sans soudure, 10 mèches', 'price' => 16.99, 'quantity' => 120, 'category' => 'Automobile'],
            
            // Jardin
            ['name' => 'Tondeuse électrique', 'description' => 'Tondeuse à gazon électrique, 32cm, bac 35L', 'price' => 149.99, 'quantity' => 15, 'category' => 'Jardin'],
            ['name' => 'Arrosoir design', 'description' => 'Arrosoir en métal, 5L, bec long, design vintage', 'price' => 24.99, 'quantity' => 85, 'category' => 'Jardin'],
            ['name' => 'Set outils jardin', 'description' => 'Set de 4 outils jardin, manches bois, étui inclus', 'price' => 34.99, 'quantity' => 65, 'category' => 'Jardin'],
            ['name' => 'Bac fleurs', 'description' => 'Bac à fleurs en résine, 60cm, couleur anthracite', 'price' => 29.99, 'quantity' => 55, 'category' => 'Jardin'],
            ['name' => 'Grill barbecue', 'description' => 'Barbecue charbon portable, 45cm, avec couvercle', 'price' => 79.99, 'quantity' => 28, 'category' => 'Jardin'],
            ['name' => 'Chaise pliante', 'description' => 'Chaise de jardin pliante, acier, textilène', 'price' => 19.99, 'quantity' => 120, 'category' => 'Jardin'],
            ['name' => 'Éclairage solaire', 'description' => 'Set de 4 lampes solaires jardin, LED automatique', 'price' => 29.99, 'quantity' => 95, 'category' => 'Jardin'],
            ['name' => 'Tente de camping', 'description' => 'Tente 3 places, imperméable, facile à monter', 'price' => 89.99, 'quantity' => 35, 'category' => 'Jardin'],
            
            // Santé
            ['name' => 'Tensiomètre', 'description' => 'Tensiomètre automatique brassard, mémoire 60 mesures', 'price' => 49.99, 'quantity' => 65, 'category' => 'Santé'],
            ['name' => 'Thermètre digital', 'description' => 'Thermètre médical digital, affichage rapide, waterproof', 'price' => 14.99, 'quantity' => 150, 'category' => 'Santé'],
            ['name' => 'Kit premiers secours', 'description' => 'Trousse premiers secours, 120 pièces, étanche', 'price' => 24.99, 'quantity' => 85, 'category' => 'Santé'],
            ['name' => 'Orthèse lombaire', 'description' => 'Ceinture lombaire support, taille réglable', 'price' => 29.99, 'quantity' => 75, 'category' => 'Santé'],
            ['name' => 'Masque relaxation', 'description' => 'Masque relaxation yeux chauffant, aromathérapie', 'price' => 19.99, 'quantity' => 95, 'category' => 'Santé'],
            ['name' => 'Balance connectée', 'description' => 'Balance impédancemètre Bluetooth, 10 données', 'price' => 39.99, 'quantity' => 55, 'category' => 'Santé'],
            ['name' => 'Pilulier hebdo', 'description' => 'Pilulier hebdomadaire, 7 compartiments, étiquetés', 'price' => 8.99, 'quantity' => 200, 'category' => 'Santé'],
            ['name' => 'Bracelet magnétique', 'description' => 'Bracelet magnétique thérapie, acrylique, ajustable', 'price' => 12.99, 'quantity' => 120, 'category' => 'Santé'],
            
            // Musique
            ['name' => 'Guitare acoustique', 'description' => 'Guitare acoustique débutant, kit complet inclus', 'price' => 149.99, 'quantity' => 18, 'category' => 'Musique'],
            ['name' => 'Clavier portable', 'description' => 'Clavier portable 61 touches, alimentation incluse', 'price' => 99.99, 'quantity' => 25, 'category' => 'Musique'],
            ['name' => 'Micro USB', 'description' => 'Micro USB dynamique, stand inclus, câble 3m', 'price' => 29.99, 'quantity' => 65, 'category' => 'Musique'],
            ['name' => 'Enceinte Bluetooth', 'description' => 'Enceinte Bluetooth portable, 20W, étanche IPX7', 'price' => 49.99, 'quantity' => 85, 'category' => 'Musique'],
            ['name' => 'Casque studio', 'description' => 'Casque studio monitoring, câble détachable', 'price' => 79.99, 'quantity' => 35, 'category' => 'Musique'],
            ['name' => 'Métronome numérique', 'description' => 'Métronome numérique, affichage LED, pendule visuel', 'price' => 24.99, 'quantity' => 55, 'category' => 'Musique'],
            ['name' => 'Stand guitare', 'description' => 'Stand guitare pliable, caoutchouc protection', 'price' => 14.99, 'quantity' => 95, 'category' => 'Musique'],
            ['name' => 'Accordeur chromatique', 'description' => 'Accordeur chromatique clip-on, écran LCD', 'price' => 12.99, 'quantity' => 110, 'category' => 'Musique'],
            
            // Animaux
            ['name' => 'Panier chien', 'description' => 'Panier pour chien, orthopédique, taille M', 'price' => 34.99, 'quantity' => 65, 'category' => 'Animaux'],
            ['name' => 'Litière chat', 'description' => 'Bac à litière pour chat, avec pelle, 40x30cm', 'price' => 24.99, 'quantity' => 85, 'category' => 'Animaux'],
            ['name' => 'Griffoir chat', 'description' => 'Griffoir en sisal, 90cm, plusieurs plateformes', 'price' => 59.99, 'quantity' => 35, 'category' => 'Animaux'],
            ['name' => 'Collier GPS', 'description' => 'Collier GPS pour chien, géolocalisation, app', 'price' => 79.99, 'quantity' => 28, 'category' => 'Animaux'],
            ['name' => 'Aquarium complet', 'description' => 'Kit aquarium 60L, filtre, éclairage LED', 'price' => 89.99, 'quantity' => 18, 'category' => 'Animaux'],
            ['name' => 'Croquettes premium', 'description' => 'Sac croquettes chien adulte, 15kg, premium', 'price' => 49.99, 'quantity' => 120, 'category' => 'Animaux'],
            ['name' => 'Jouet interactif', 'description' => 'Jouet interactif pour chat, laser automatique', 'price' => 19.99, 'quantity' => 95, 'category' => 'Animaux'],
            ['name' => 'Brossage animal', 'description' => 'Brosse démêlante pour chiens et chats', 'price' => 14.99, 'quantity' => 150, 'category' => 'Animaux'],
            
            // Bébé
            ['name' => 'Poussette compacte', 'description' => 'Poussette compacte pliable, 3 roues, panier', 'price' => 149.99, 'quantity' => 22, 'category' => 'Bébé'],
            ['name' => 'Siège auto', 'description' => 'Siège auto groupe 1, 9-18kg, isofix', 'price' => 129.99, 'quantity' => 18, 'category' => 'Bébé'],
            ['name' => 'Lit bébé', 'description' => 'Lit bébé en bois, dimensions 60x120cm, barreaux', 'price' => 199.99, 'quantity' => 12, 'category' => 'Bébé'],
            ['name' => 'Biberon set', 'description' => 'Set de 3 biberons en verre, 240ml, tétine silicone', 'price' => 24.99, 'quantity' => 95, 'category' => 'Bébé'],
            ['name' => 'Couverture bébé', 'description' => 'Couverture bébé en coton bio, 100x80cm', 'price' => 19.99, 'quantity' => 110, 'category' => 'Bébé'],
            ['name' => 'Table à langer', 'description' => 'Table à langer pliable, rangements inclus', 'price' => 79.99, 'quantity' => 35, 'category' => 'Bébé'],
            ['name' => 'Baignoire bébé', 'description' => 'Baignoire bébé avec support, pliable', 'price' => 34.99, 'quantity' => 55, 'category' => 'Bébé'],
            ['name' => 'Veilleuse bébé', 'description' => 'Veilleuse LED avec projecteur étoiles, musique', 'price' => 24.99, 'quantity' => 85, 'category' => 'Bébé'],
            
            // High-Tech
            ['name' => 'Drone 4K', 'description' => 'Drone avec caméra 4K, stabilisation, 25min vol', 'price' => 299.99, 'quantity' => 15, 'category' => 'High-Tech', 'brand' => 'DJI', 'model' => 'Mini-3-Pro'],
            ['name' => 'Montre connectée', 'description' => 'Smartwatch Android, écran AMOLED, GPS', 'price' => 199.99, 'quantity' => 35, 'category' => 'High-Tech', 'brand' => 'Samsung', 'model' => 'Galaxy-Watch'],
            ['name' => 'Enceinte connectée', 'description' => 'Enceinte connectée Alexa, audio 360°', 'price' => 129.99, 'quantity' => 45, 'category' => 'High-Tech', 'brand' => 'Amazon', 'model' => 'Echo-Dot'],
            ['name' => 'Caméra sécurité', 'description' => 'Caméra WiFi intérieur, 1080p, vision nocturne', 'price' => 79.99, 'quantity' => 65, 'category' => 'High-Tech', 'brand' => 'Ring', 'model' => 'Indoor-Cam'],
            ['name' => 'Projecteur portable', 'description' => 'Projecteur portable LED, 1080p, 2000 lumens', 'price' => 249.99, 'quantity' => 18, 'category' => 'High-Tech', 'brand' => 'Anker', 'model' => 'Nebula'],
            ['name' => 'VR Headset', 'description' => 'Casque VR autonome, 6DoF, 2560x1440', 'price' => 399.99, 'quantity' => 12, 'category' => 'High-Tech', 'brand' => 'Meta', 'model' => 'Quest-3'],
            ['name' => 'Hub USB-C', 'description' => 'Hub USB-C 7 ports, HDMI, USB 3.0, SD card', 'price' => 49.99, 'quantity' => 95, 'category' => 'High-Tech', 'brand' => 'Anker', 'model' => 'USB-C-Hub'],
            ['name' => 'Power bank', 'description' => 'Batterie externe 20000mAh, fast charge, USB-C', 'price' => 34.99, 'quantity' => 150, 'category' => 'High-Tech', 'brand' => 'Anker', 'model' => 'PowerCore']
        ];

        $productEntities = [];
        foreach ($products as $index => $productData) {
            $product = new Product();
            $product->setName($productData['name']);
            $product->setDescription($productData['description']);
            $product->setPrice($productData['price']);
            $product->setQuantity($productData['quantity']);
            $product->setCategory($categoryEntities[$productData['category']]);
            $product->setCreatedAt(new \DateTimeImmutable());
            $product->setUpdatedAt(new \DateTimeImmutable());
            
            // Ajouter la marque si définie
            if (isset($productData['brand'])) {
                $product->setBrand($productData['brand']);
            }
            
            // Ajouter le modèle si défini
            if (isset($productData['model'])) {
                $product->setModel($productData['model']);
            }
            
            // Ajouter un nom d'image fictif pour certains produits
            if ($index < 30) {
                $product->setImageFilename('product_' . (($index % 6) + 1) . '.jpg');
            }
            
            $manager->persist($product);
            $productEntities[] = $product;
        }

        // Créer des mouvements de stock
        $movementTypes = ['IN', 'OUT', 'ADJUSTMENT', 'RETURN'];
        $reasons = ['Réception fournisseur', 'Vente client', 'Inventaire', 'Retour client', 'Correction stock'];
        
        foreach ($productEntities as $index => $product) {
            $numMovements = rand(2, 5);
            $currentQuantity = $product->getQuantity();
            for ($i = 0; $i < $numMovements; $i++) {
                $movement = new StockMovement();
                $movement->setProduct($product);
                $quantity = rand(1, 20);
                $movement->setQuantity($quantity);
                $movement->setPreviousQuantity($currentQuantity);
                
                $type = $movementTypes[array_rand($movementTypes)];
                $movement->setType($type);
                
                // Calculer la nouvelle quantité selon le type
                if ($type === 'IN' || $type === 'RETURN') {
                    $currentQuantity += $quantity;
                } elseif ($type === 'OUT') {
                    $currentQuantity = max(0, $currentQuantity - $quantity);
                } else {
                    $currentQuantity = rand(0, 100);
                }
                
                $movement->setNewQuantity($currentQuantity);
                $movement->setReason($reasons[array_rand($reasons)]);
                $movement->setCreatedAt(new \DateTimeImmutable('now - ' . rand(1, 30) . ' days'));
                $movement->setUser($i % 2 === 0 ? $admin : $user);
                $manager->persist($movement);
            }
        }

        // Créer des logs d'audit
        $actions = ['create', 'update', 'delete'];
        foreach ($productEntities as $index => $product) {
            $numLogs = rand(1, 3);
            for ($i = 0; $i < $numLogs; $i++) {
                $log = new AuditLog();
                $log->setEntityType('Product');
                $log->setEntityId($product->getId());
                $log->setAction($actions[array_rand($actions)]);
                $log->setChanges(json_encode(['name' => $product->getName()]));
                $log->setCreatedAt(new \DateTimeImmutable('now - ' . rand(1, 15) . ' days'));
                $log->setUserId($i % 2 === 0 ? (string)$admin->getId() : (string)$user->getId());
                $log->setUserEmail($i % 2 === 0 ? $admin->getEmail() : $user->getEmail());
                $log->setIpAddress('127.0.0.1');
                $manager->persist($log);
            }
        }

        $manager->flush();
    }
}
