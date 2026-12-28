<?php

namespace App\Command;

use App\Entity\Brand;
use App\Entity\Category;
use App\Entity\Coupon;
use App\Entity\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-store',
    description: 'Populate the ichriTN store with diverse demo categories, brands, products, and coupons (idempotent; preserves user data).',
)]
final class SeedStoreCommand extends Command
{
    private const IMG = 'https://images.unsplash.com/%s?auto=format&fit=crop&w=900&q=80';

    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Seeding ichriTN Demo Store');

        $counts = ['categories' => 0, 'brands' => 0, 'products' => 0, 'updated' => 0, 'removed' => 0, 'coupons' => 0];

        // -----------------------------------------------------------------
        // 1. CATEGORIES (10)
        // -----------------------------------------------------------------
        $categoryData = [
            ['objects',    'Objects',           'Everyday essentials crafted with quiet intention.',             'photo-1490312278390-ab64016e0aa9'],
            ['wear',       'Wear',              'Relaxed, durable wardrobe staples made for movement.',        'photo-1529139574466-a303027c1d8b'],
            ['home',       'Home & Living',     'Thoughtful accents that warm up every room.',                 'photo-1616486338812-3dadae4b4ace'],
            ['outdoors',   'Outdoors & Travel', 'Packable gear and companions for the road ahead.',            'photo-1519608487953-e999c86e7455'],
            ['ceramics',   'Ceramics',          'Hand-thrown stoneware mugs, bowls, and serving pieces.',      'photo-1578749556568-bc2c40e68b61'],
            ['lighting',   'Lighting',          'Warm ambient lamps and sculptural desk fixtures.',            'photo-1507473885765-e6ed057f782c'],
            ['stationery', 'Stationery',        'Fountain-friendly notebooks, pens, and desk tools.',          'photo-1531346878377-a5be20888e57'],
            ['textiles',   'Soft Textiles',     'Washed linen throws, cushions, and organic cotton weaves.',   'photo-1540518614846-7eded433c457'],
            ['fragrance',  'Candles & Scents',  'Small-batch botanical soy candles, perfumes, and diffusers.', 'photo-1603006905003-be475563bc59'],
            ['audio',      'Desk & Audio',      'Clean-lined headphones, speakers, and workspace tech.',       'photo-1505740420928-5e560c06d30e'],
        ];

        $categories = [];
        $catRepo = $this->em->getRepository(Category::class);
        foreach ($categoryData as [$slug, $name, $desc, $photo]) {
            $cat = $catRepo->findOneBy(['slug' => $slug]) ?? $catRepo->findOneBy(['name' => $name]);
            if (!$cat) {
                $cat = (new Category())
                    ->setName($name)
                    ->setSlug($slug)
                    ->setDescription($desc)
                    ->setImage(sprintf(self::IMG, $photo));
                $this->em->persist($cat);
                $counts['categories']++;
            }
            $categories[$slug] = $cat;
        }
        $this->em->flush();

        // -----------------------------------------------------------------
        // 2. BRANDS (12) — rebrand tekpup-studio -> ichritn-studio if present
        // -----------------------------------------------------------------
        $brandRepo = $this->em->getRepository(Brand::class);
        if ($oldBrand = $brandRepo->findOneBy(['slug' => 'tekpup-studio'])) {
            $oldBrand->setName('ichriTN Studio')->setSlug('ichritn-studio')->setWebsite('https://ichritn.tn');
            $this->em->flush();
        }

        $brandData = [
            ['ichritn-studio',  'ichriTN Studio',  'Our in-house line of considered everyday objects.',           'https://ichritn.tn'],
            ['nord-atelier',    'Nord Atelier',    'Scandinavian-inspired minimalism for modern homes.',         'https://nordatelier.example'],
            ['carthage-clay',   'Carthage Clay',   'Tunisian artisanal stoneware and glazed ceramics.',          'https://carthageclay.example'],
            ['sidi-linen',      'Sidi Linen',      'Breathable Mediterranean linen and woven home textiles.',    'https://sidilinen.example'],
            ['medina-craft',    'Medina Craft',    'Heritage leatherwork and hand-stitched travel goods.',      'https://medinacraft.example'],
            ['solis-light',     'Solis Light',     'Architectural task lamps and warm ambient lighting.',        'https://solislight.example'],
            ['kuro-paper',      'Kuro Paper',      'Archival Japanese-milled paper and precision deskware.',     'https://kuropaper.example'],
            ['terra-living',    'Terra Living',    'Sustainable timber, rattan, and tactile home accents.',      'https://terraliving.example'],
            ['lumen-sound',     'Lumen Sound',     'Acoustic clarity wrapped in understated industrial design.', 'https://lumensound.example'],
            ['atlas-goods',     'Atlas Goods',     'Weather-ready packs, bottles, and outdoor carry.',           'https://atlasgoods.example'],
            ['vela-botanicals', 'Vela Botanicals', 'Natural soy wax candles infused with citrus and cedar.',     'https://velabotanicals.example'],
            ['forma-design',    'Forma Design',    'Functional watches, eyewear, and refined daily carry.',      'https://formadesign.example'],
        ];

        $brands = [];
        foreach ($brandData as [$slug, $name, $desc, $website]) {
            $brand = $brandRepo->findOneBy(['slug' => $slug]) ?? $brandRepo->findOneBy(['name' => $name]);
            if (!$brand) {
                $brand = (new Brand())
                    ->setName($name)
                    ->setSlug($slug)
                    ->setDescription($desc)
                    ->setWebsite($website)
                    ->setIsActive(true);
                $this->em->persist($brand);
                $counts['brands']++;
            }
            $brands[$slug] = $brand;
        }
        $this->em->flush();

        // -----------------------------------------------------------------
        // 3. RETIRE NEAR-DUPLICATE DEMO SLUGS (only if not in any order/cart)
        // -----------------------------------------------------------------
        $retiredSlugs = [
            'analog-chronograph-edition',
            'sunday-morning-espresso-set',
            'reference-acoustic-headphones',
            'polarized-coastal-shades',
            'linen-pleated-bedside-lamp',
            'cordless-portable-lantern',
            'hardcover-sketch-journal',
            'weekly-desk-planner-pad',
            'walnut-pen-rest-set',
            'neroli-amber-glass-candle',
            'brass-candle-snuffer-trimmer',
        ];
        $prodRepo = $this->em->getRepository(Product::class);
        foreach ($retiredSlugs as $oldSlug) {
            $oldProd = $prodRepo->findOneBy(['slug' => $oldSlug]);
            if ($oldProd) {
                $inOrder = (int) $this->em->createQuery('SELECT COUNT(oi.id) FROM App\Entity\OrderItem oi WHERE oi.product = :p')
                    ->setParameter('p', $oldProd)->getSingleScalarResult();
                $inCart = (int) $this->em->createQuery('SELECT COUNT(ci.id) FROM App\Entity\CartItem ci WHERE ci.product = :p')
                    ->setParameter('p', $oldProd)->getSingleScalarResult();
                if ($inOrder === 0 && $inCart === 0) {
                    $this->em->remove($oldProd);
                    $counts['removed']++;
                }
            }
        }
        $this->em->flush();

        // -----------------------------------------------------------------
        // 4. DIVERSE PRODUCTS (60 unique items, 6 per category, unique photos)
        // [slug, name, categorySlug, brandSlug, price, compareAtPrice, stock, featured, photoId, description]
        // -----------------------------------------------------------------
        $productData = [
            // Objects (6)
            ['minimalist-field-watch',    'Minimalist Field Watch',       'objects',    'forma-design',    245.00, 290.00,  9, true,  'photo-1523275335684-37898b6baf30', 'Brushed 38mm stainless steel case with sapphire crystal and vegetable-tanned leather strap.'],
            ['retro-instant-camera',      'Retro Instant Camera',         'objects',    'ichritn-studio',  385.00, 420.00,  4, true,  'photo-1526170375885-4d8ecf77b99f', 'Compact analog instant camera with glass lens, auto-exposure, and warm flash for tangible memories.'],
            ['acetate-sun-frames',        'Acetate Sun Frames',           'objects',    'forma-design',    145.00, null,   14, false, 'photo-1572635196237-14b3f281503f', 'Hand-finished Italian cellulose acetate sunglasses with polarized UV400 lenses.'],
            ['classic-automatic-timepiece','Heritage Leather Timepiece',  'objects',    'forma-design',    310.00, null,    7, false, 'photo-1524805444758-089113d48a6d', 'Slim dress watch with domed mineral glass, Roman indices, and stitched calfskin strap.'],
            ['matte-stoneware-tray',      'Matte Stoneware Catchall',     'objects',    'ichritn-studio',   42.00, null,   28, false, 'photo-1490312278390-ab64016e0aa9', 'Minimalist entryway tray for keys, watches, and daily pocket essentials.'],
            ['botanical-skincare-elixir', 'Botanical Facial Mist',        'objects',    'vela-botanicals',  56.00, 68.00,  22, false, 'photo-1556228453-efd6c1ff04f6', 'Hydrating rosewater and neroli facial mist bottled in UV-protective frosted glass.'],

            // Wear (6)
            ['heavyweight-cotton-tee',    'Heavyweight Cotton Tee',       'wear',       'ichritn-studio',   54.00, null,   35, false, 'photo-1521572163474-6864f9cf17ab', '260gsm combed organic cotton t-shirt with a boxy everyday drape and reinforced collar.'],
            ['tailored-linen-overshirt',  'Tailored Linen Overshirt',     'wear',       'sidi-linen',      165.00, 195.00, 12, true,  'photo-1591047139829-d91aecb6caea', 'Breathable stone-washed Tunisian linen overshirt with corozo nut buttons and dual chest pockets.'],
            ['everyday-canvas-tote',      'Everyday Canvas Tote',         'wear',       'medina-craft',     72.00, null,   24, false, 'photo-1544816155-12df9643f363', '16oz unbleached cotton canvas tote with riveted leather handles and an interior key pocket.'],
            ['court-leather-sneakers',    'Court Leather Sneakers',       'wear',       'atlas-goods',     260.00, 310.00, 11, true,  'photo-1542291026-7eec264c27ff', 'Low-profile full-grain leather sneakers built on a cushioned natural rubber cupsole.'],
            ['merino-knit-pullover',      'Merino Knit Pullover',         'wear',       'nord-atelier',    190.00, null,    8, false, 'photo-1576566588028-4147f3842f27', 'Fine-gauge extra-soft merino wool crewneck designed for effortless layering across seasons.'],
            ['structured-leather-handbag','Structured Crossbody Bag',     'wear',       'medina-craft',    230.00, 270.00,  6, false, 'photo-1584917865442-de89df76afd3', 'Hand-stitched saddle-leather crossbody bag with solid brass clasp and suede lining.'],

            // Home & Living (6)
            ['nordic-lounge-armchair',    'Nordic Lounge Armchair',       'home',       'nord-atelier',    480.00, 550.00,  3, true,  'photo-1586023492125-27b2c045efd7', 'Solid ash wood frame paired with textured bouclé upholstery for quiet reading corners.'],
            ['velvet-modular-sofa-cushion','Mid-Century Accent Sofa',     'home',       'terra-living',    890.00, null,    2, false, 'photo-1555041469-a586c61ea9bc', 'Deep-seated velvet-linen two-seater sofa with tapered walnut legs and removable cushions.'],
            ['ceramic-pour-over-carafe',  'Ceramic Pour-Over Carafe',     'home',       'carthage-clay',    95.00, null,   15, false, 'photo-1602143407151-7111542de6e8', 'Ribbed stoneware dripper and matching 600ml server for clean, balanced filter coffee.'],
            ['handwoven-storage-basket',  'Woven Rattan Dining Chair',    'home',       'terra-living',    265.00, 310.00,  6, false, 'photo-1503602642458-232111445657', 'Handcrafted bentwood and natural cane stool-chair built for kitchens and studios.'],
            ['terracotta-planter-pot',    'Terracotta Monstera Planter',  'home',       'carthage-clay',    64.00, null,   18, false, 'photo-1485955900006-10f4d324d411', 'Breathable unglazed clay planter with drainage saucer for indoor greenery.'],
            ['oak-console-sideboard',     'Minimal Oak Side Table',       'home',       'nord-atelier',    320.00, 360.00,  5, false, 'photo-1538688525198-9b88f6f53126', 'Kiln-dried solid European oak side table with mortise-and-tenon joinery.'],

            // Outdoors & Travel (6)
            ['weatherproof-daypack-22l',  'Weatherproof Daypack 22L',     'outdoors',   'atlas-goods',     215.00, 250.00, 13, true,  'photo-1553062407-98eeb64c6a62', 'Water-resistant waxed canvas backpack with padded 16-inch laptop sleeve and brass hardware.'],
            ['insulated-trail-flask',     'Insulated Trail Flask 750ml',  'outdoors',   'atlas-goods',      58.00, null,   30, false, 'photo-1519608487953-e999c86e7455', 'Double-wall vacuum-insulated stainless steel bottle keeping drinks cold for 24h or hot for 12h.'],
            ['runner-trail-shoes',        'Runner Trail Shoes',           'outdoors',   'atlas-goods',     275.00, null,    7, false, 'photo-1491553895911-0055eca6402d', 'Lightweight breathable mesh trail runners with high-traction lugged outsoles.'],
            ['leather-weekender-duffel',  'Leather Weekender Duffel',     'outdoors',   'medina-craft',    440.00, null,    2, false, 'photo-1548036328-c9fa89d128fa', 'Full-grain Tunisian leather cabin bag with detachable shoulder strap and cotton twill lining.'],
            ['aviator-travel-sunglasses', 'Metal Frame Travel Shades',    'outdoors',   'forma-design',    135.00, 160.00, 16, false, 'photo-1511499767150-a48a237f0083', 'Featherweight titanium wire-rim sunglasses engineered for bright Mediterranean road trips.'],
            ['canvas-commuter-satchel',   'Canvas Commuter Messenger',    'outdoors',   'medina-craft',    155.00, null,   10, false, 'photo-1547949003-9792a18a2601', 'Crossbody waxed cotton messenger bag sized for daily commutes and weekend markets.'],

            // Ceramics (6)
            ['speckled-stoneware-mug',    'Speckled Stoneware Mug',       'ceramics',   'carthage-clay',    34.00, null,   42, false, 'photo-1514228742587-6b1558fcca3d', '320ml wheel-thrown mug finished in raw speckled clay and satin oat glaze.'],
            ['fluted-ceramic-vase',       'Fluted Ceramic Vase',          'ceramics',   'carthage-clay',    78.00, 92.00,  10, false, 'photo-1578749556568-bc2c40e68b61', 'Tall sculptural stoneware vase designed for dried botanicals or fresh seasonal stems.'],
            ['deep-ramen-bowl-pair',      'Ceramic Latte Cup & Saucer',   'ceramics',   'carthage-clay',    48.00, null,   20, false, 'photo-1514432324607-a09d9b4aefdd', 'Wide-mouth artisan ceramic cup ideal for morning flat whites and pour-over coffee.'],
            ['artisan-tea-pitcher',       'Artisan Espresso Pouring Cup', 'ceramics',   'nord-atelier',     52.00, null,   15, false, 'photo-1495474472287-4d71bcdd2085', 'Glazed stoneware coffee vessel with precision rim and heat-retaining thick walls.'],
            ['minimal-serving-platter',   'Minimal Serving Platter',      'ceramics',   'carthage-clay',    92.00, null,    0, false, 'photo-1509440159596-0249088772ff', '34cm oval ceramic platter with raised rim for effortless table hosting and sourdough loaves.'],
            ['succulent-ceramic-duo',     'Glazed Ceramic Planter Trio',  'ceramics',   'terra-living',     66.00, 79.00,  14, false, 'photo-1463320726281-696a485928c7', 'Set of three matte-glazed ceramic pots tailored for herbs, cacti, and tabletop succulents.'],

            // Lighting (6)
            ['brass-articulated-desk-lamp','Brass Articulated Desk Lamp', 'lighting',   'solis-light',     235.00, 275.00,  8, true,  'photo-1507473885765-e6ed057f782c', 'Counterbalanced brushed brass task lamp with warm 2700K dimmable LED bulb included.'],
            ['opal-glass-table-globe',    'Opal Glass Table Globe',       'lighting',   'solis-light',     175.00, null,   12, false, 'photo-1513506003901-1e6a229e2d15', 'Mouth-blown frosted opal glass sphere resting on a weighted travertine base.'],
            ['architectural-pendant-light','Architectural Pendant Shade', 'lighting',   'solis-light',     210.00, 245.00,  9, false, 'photo-1540932239986-30128078f3c5', 'Spun aluminum ceiling pendant with matte powder-coat finish and warm interior diffuser.'],
            ['minimal-studio-floor-lamp', 'Minimal Studio Floor Lamp',    'lighting',   'nord-atelier',    340.00, null,    5, false, 'photo-1513694203232-719a280e022f', 'Slender matte-black steel floor lamp casting soft indirect light across living rooms.'],
            ['warm-bedside-table-lamp',   'Warm Bedside Table Lamp',      'lighting',   'nord-atelier',    148.00, null,   14, false, 'photo-1524758631624-e2822e304c36', 'Soft-diffusing fabric shade paired with a turned ash wood stem for calm evenings.'],
            ['amber-filament-accent-lamp','Amber Filament Accent Lamp',   'lighting',   'solis-light',     115.00, 135.00, 16, false, 'photo-1616486338812-3dadae4b4ace', 'Compact tabletop accent lamp with exposed warm spiral filament and rotary dimmer.'],

            // Stationery (6)
            ['layflat-dotted-notebook',   'Lay-Flat Dotted Notebook A5',  'stationery', 'kuro-paper',       32.00, null,   45, false, 'photo-1531346878377-a5be20888e57', '192 pages of 120gsm acid-free cream paper with thread-bound lay-flat spine.'],
            ['hardcover-linen-book-set',  'Hardcover Archival Journal',   'stationery', 'kuro-paper',       46.00, null,   26, false, 'photo-1544716278-ca5e3f4abd8c', 'Linen-bound blank journal built for fountain pen ink, graphite, and daily sketches.'],
            ['machined-brass-pen',        'Machined Solid Brass Pen',     'stationery', 'kuro-paper',       65.00, 78.00,  18, false, 'photo-1517686469429-8bdb88b9f907', 'Precision-turned solid brass rollerball that develops a rich personal patina over time.'],
            ['ergonomic-wireless-mouse',  'Minimalist Wireless Mouse',    'stationery', 'ichritn-studio',   89.00, null,   19, false, 'photo-1527864550417-7fd91fc51a46', 'Whisper-quiet optical desk mouse with anodized scroll wheel and USB-C fast charging.'],
            ['mechanical-desk-keyboard',  'Compact Mechanical Keyboard',  'stationery', 'ichritn-studio',  225.00, 260.00,  7, false, 'photo-1587829741301-dc798b83add3', '75% wireless mechanical keyboard with tactile switches and PBT dye-sub keycaps.'],
            ['artisan-linen-folio',       'Saddle Leather Portfolio',     'stationery', 'medina-craft',    118.00, null,   11, false, 'photo-1590874103328-eac38a683ce7', 'Slim A4 document sleeve in vegetable-tanned leather for notebooks and tablets.'],

            // Soft Textiles (6)
            ['washed-linen-throw-blanket','Washed Linen Throw Blanket',   'textiles',   'sidi-linen',      135.00, 160.00, 14, false, 'photo-1540518614846-7eded433c457', 'Generous 140x200cm pure European flax throw, garment-washed for immediate softness.'],
            ['organic-waffle-bath-towel', 'Organic Cotton Bed Set',       'textiles',   'sidi-linen',      185.00, null,   12, false, 'photo-1493663284031-b7e3aefcae8e', 'Breathable stone-washed percale duvet cover and two pillowcases in warm ivory.'],
            ['textured-boucle-cushion',   'Knit Merino Throw Pillow',     'textiles',   'nord-atelier',     74.00, null,   16, false, 'photo-1512436991641-6745cdb1723f', '45x45cm tactile woven cushion cover with concealed brass zip and feather insert.'],
            ['striped-fouta-beach-sheet', 'Artisan Striped Fouta',        'textiles',   'sidi-linen',       46.00, null,   33, false, 'photo-1434389677669-e08b4cac3105', 'Traditional Tunisian hand-loomed cotton fouta with hand-knotted fringes.'],
            ['linen-apron-olive',         'Heavy Linen Studio Apron',     'textiles',   'sidi-linen',       68.00, 80.00,  21, false, 'photo-1567401893414-76b7b1e5a7a5', 'Cross-back Japanese-style linen apron with deep utility pockets for kitchen or studio.'],
            ['ribbed-cotton-hoodie',      'Brushed Fleece Lounge Hoodie', 'textiles',   'ichritn-studio',  120.00, null,   15, false, 'photo-1556905055-8f358a7a47b2', '420gsm organic cotton fleece hoodie garment-dyed in muted earth tones.'],

            // Candles & Scents (6)
            ['fig-cedar-soy-candle',      'Fig & Cedarwood Soy Candle',   'fragrance',  'vela-botanicals',  48.00, null,   27, false, 'photo-1603006905003-be475563bc59', '220g hand-poured soy wax candle with wild Mediterranean fig, warm cedar, and vetiver.'],
            ['amber-apothecary-candle',   'Amber Apothecary Candle',      'fragrance',  'vela-botanicals',  52.00, 64.00,  19, false, 'photo-1602874801007-bd458bb1b8b6', 'Bright Tunisian orange blossom and bergamot in a reusable amber apothecary jar.'],
            ['citrus-neroli-eau-de-parfum','Citrus & Neroli Eau de Parfum','fragrance', 'vela-botanicals', 165.00, null,   14, true,  'photo-1541643600914-78b084683601', 'Small-batch unisex fragrance blending Tunisian neroli, green mandarin, and white musk.'],
            ['cedar-vetiver-cologne',     'Cedar & Vetiver Extrait',      'fragrance',  'vela-botanicals', 195.00, 230.00,  9, false, 'photo-1594035910387-fea47794261f', 'Woody aromatic parfum aged in small batches with Atlas cedar and smoked vetiver.'],
            ['sandalwood-serum-oil',      'Sandalwood Botanical Oil',     'fragrance',  'vela-botanicals',  78.00, null,   18, false, 'photo-1585386959984-a4155224a1ad', 'Cold-pressed jojoba and sandalwood body oil with calming herbal notes.'],
            ['bergamot-hand-balm',        'Bergamot & Shea Hand Balm',    'fragrance',  'vela-botanicals',  38.00, null,   30, false, 'photo-1522335789203-aabd1fc54bc9', 'Rich, fast-absorbing botanical hand cream scented with Calabrian bergamot.'],

            // Desk & Audio (6)
            ['studio-wireless-headphones','Studio Wireless Headphones',   'audio',      'lumen-sound',     340.00, 395.00,  8, true,  'photo-1505740420928-5e560c06d30e', 'Active noise-cancelling over-ear headphones with 35-hour battery life and memory foam pads.'],
            ['compact-fabric-speaker',    'Compact Fabric Desk Speaker',  'audio',      'lumen-sound',     185.00, 215.00, 11, false, 'photo-1545454675-3531b543be5d', 'Warm 20W desktop Bluetooth speaker wrapped in acoustic woven textile.'],
            ['true-wireless-earbuds',     'True Wireless Earbuds Pro',    'audio',      'lumen-sound',     195.00, null,   16, false, 'photo-1590658268037-6bf12165a8df', 'Pocket-sized wireless earbuds with hybrid ANC and brushed aluminum charging case.'],
            ['anodized-headphone-stand',  'Acoustic Over-Ear Monitors',   'audio',      'lumen-sound',     265.00, null,    6, false, 'photo-1546435770-a3e426bf472b', 'Open-back reference headphones tuned for warm midrange detail and studio comfort.'],
            ['minimal-hi-fi-bookshelf',   'Bookshelf Hi-Fi Monitor',      'audio',      'lumen-sound',     420.00, 475.00,  4, false, 'photo-1587017539504-67cfbddac569', 'Bi-amplified studio monitor with silk-dome tweeter and matte acoustic cabinet.'],
            ['woven-desk-charging-pad',   'Woven Linen Charging Valet',   'audio',      'ichritn-studio',   94.00, null,   15, false, 'photo-1529139574466-a303027c1d8b', '15W Qi wireless charging pad paired with a linen-lined tray for earbuds and keys.'],
        ];

        foreach ($productData as [$slug, $name, $catSlug, $brandSlug, $price, $comparePrice, $stock, $featured, $photo, $desc]) {
            $existing = $prodRepo->findOneBy(['slug' => $slug]);
            $imgUrl = sprintf(self::IMG, $photo);
            if ($existing) {
                if ($existing->getName() !== $name || $existing->getImage() !== $imgUrl) {
                    $existing
                        ->setName($name)
                        ->setCategory($categories[$catSlug])
                        ->setBrand($brands[$brandSlug])
                        ->setPrice($price)
                        ->setCompareAtPrice($comparePrice)
                        ->setStock($stock)
                        ->setIsFeatured($featured)
                        ->setImage($imgUrl)
                        ->setDescription($desc);
                    $counts['updated']++;
                }
                continue;
            }
            $product = (new Product())
                ->setName($name)
                ->setSlug($slug)
                ->setCategory($categories[$catSlug])
                ->setBrand($brands[$brandSlug])
                ->setPrice($price)
                ->setCompareAtPrice($comparePrice)
                ->setStock($stock)
                ->setIsActive(true)
                ->setIsFeatured($featured)
                ->setImage($imgUrl)
                ->setDescription($desc);

            $this->em->persist($product);
            $counts['products']++;
        }
        $this->em->flush();

        // -----------------------------------------------------------------
        // 5. COUPONS (6) — rebrand TEKPUP20 -> ICHRITN20 if unused
        // -----------------------------------------------------------------
        $couponRepo = $this->em->getRepository(Coupon::class);
        if ($oldCoupon = $couponRepo->findOneBy(['code' => 'TEKPUP20'])) {
            $oldCoupon->setCode('ICHRITN20');
            $this->em->flush();
        }

        $couponData = [
            ['WELCOME15', Coupon::TYPE_PERCENT, 15.00,  80.00, null, '+6 months', true],
            ['ICHRITN20', Coupon::TYPE_FIXED,   20.00, 120.00, null, '+6 months', true],
            ['SUMMER10',  Coupon::TYPE_PERCENT, 10.00,  null,   100, '+3 months', true],
            ['FREESHIP',  Coupon::TYPE_FIXED,    8.00,  50.00,  200, '+6 months', true],
            ['VIP25',     Coupon::TYPE_PERCENT, 25.00, 250.00,   25, '+2 months', true],
            ['ARCHIVE50', Coupon::TYPE_FIXED,   50.00, 100.00,   10, '-10 days',  true],
        ];

        foreach ($couponData as [$code, $type, $value, $minOrder, $limit, $expiresOffset, $active]) {
            if ($couponRepo->findOneBy(['code' => $code])) {
                continue;
            }
            $coupon = (new Coupon())
                ->setCode($code)
                ->setDiscountType($type)
                ->setDiscountValue($value)
                ->setMinOrderAmount($minOrder)
                ->setUsageLimit($limit)
                ->setExpiresAt(new \DateTimeImmutable($expiresOffset))
                ->setIsActive($active);

            $this->em->persist($coupon);
            $counts['coupons']++;
        }
        $this->em->flush();

        $io->success(sprintf(
            'ichriTN seed complete: +%d categories, +%d brands, +%d products (%d updated, %d retired duplicates removed), +%d coupons.',
            $counts['categories'],
            $counts['brands'],
            $counts['products'],
            $counts['updated'],
            $counts['removed'],
            $counts['coupons']
        ));

        return Command::SUCCESS;
    }
}
