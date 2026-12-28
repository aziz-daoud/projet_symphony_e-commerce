<?php
namespace App\Controller;

use App\Entity\Brand;
use App\Entity\Category;
use App\Entity\Coupon;
use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use App\Service\ImageUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin', name: 'admin_')]
final class AdminController extends AbstractController
{
    /* =====================================================================
       DASHBOARD
    ===================================================================== */

    #[Route('', name: 'dashboard')]
    public function dashboard(EntityManagerInterface $em): Response
    {
        $revenue = $em->createQuery(
            'SELECT COALESCE(SUM(o.total), 0) FROM App\Entity\Order o WHERE o.status <> :cancelled'
        )->setParameter('cancelled', 'cancelled')->getSingleScalarResult();

        return $this->render('admin/dashboard.html.twig', [
            'orders'    => $em->getRepository(Order::class)->findBy([], ['createdAt' => 'DESC'], 8),
            'products'  => $em->getRepository(Product::class)->count([]),
            'customers' => $em->getRepository(User::class)->count([]),
            'pending'   => $em->getRepository(Order::class)->count(['status' => 'pending']),
            'revenue'   => $revenue,
            'brands'    => $em->getRepository(Brand::class)->count([]),
            'coupons'   => $em->getRepository(Coupon::class)->count(['isActive' => true]),
        ]);
    }

    /* =====================================================================
       PRODUCTS — full CRUD with image upload
    ===================================================================== */

    #[Route('/products', name: 'products')]
    public function products(EntityManagerInterface $em): Response
    {
        return $this->render('admin/products.html.twig', [
            'products'   => $em->getRepository(Product::class)->findBy([], ['createdAt' => 'DESC']),
            'categories' => $em->getRepository(Category::class)->findBy([]),
            'brands'     => $em->getRepository(Brand::class)->findBy(['isActive' => true]),
        ]);
    }

    #[Route('/products/save', name: 'product_save', methods: ['POST'])]
    public function productSave(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger,
        ImageUploadService $uploader
    ): Response {
        if (!$this->isCsrfTokenValid('product', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $id      = $request->request->getInt('id');
        $product = $id ? $em->getRepository(Product::class)->find($id) : new Product();
        if (!$product) throw $this->createNotFoundException();

        $isNew    = $product->getId() === null;
        $category = $em->getRepository(Category::class)->find($request->request->getInt('category'));
        $brandId  = $request->request->getInt('brand');
        $brand    = $brandId ? $em->getRepository(Brand::class)->find($brandId) : null;
        $name     = trim($request->request->getString('name'));
        $price    = $request->request->getString('price');
        $stock    = $request->request->getInt('stock');

        // Validation
        if (!$name || !$category || !is_numeric($price) || (float)$price < 0 || $stock < 0) {
            $this->addFlash('error', 'Please check the product name, category, price and stock.');
            return $this->redirectToRoute('admin_products');
        }

        // Handle uploaded image
        $imageFile = $request->files->get('image_file');
        if ($imageFile) {
            try {
                // Delete old image if replacing
                if ($product->getImage() && !str_starts_with($product->getImage(), 'http')) {
                    $uploader->delete($product->getImage());
                }
                $filename = $uploader->upload($imageFile);
                $product->setImage($filename);
            } catch (\RuntimeException $e) {
                $this->addFlash('error', $e->getMessage());
                return $this->redirectToRoute('admin_products');
            }
        } elseif ($isNew) {
            // For new products without upload, use an image URL if provided
            $imageUrl = trim($request->request->getString('image_url'));
            $product->setImage($imageUrl ?: '');
        }
        // For existing products without a new upload, keep current image

        $comparePrice = $request->request->getString('compare_price');
        $slug = strtolower($slugger->slug($name)) . '-' . ($product->getId() ?? bin2hex(random_bytes(3)));

        $product
            ->setName($name)
            ->setSlug($slug)
            ->setCategory($category)
            ->setBrand($brand)
            ->setDescription(trim($request->request->getString('description')))
            ->setPrice((float)$price)
            ->setCompareAtPrice($comparePrice !== '' ? (float)$comparePrice : null)
            ->setStock($stock)
            ->setIsActive($request->request->getBoolean('active'))
            ->setIsFeatured($request->request->getBoolean('featured'));

        $em->persist($product);
        $em->flush();

        // Fix slug to include real ID now that we have it
        if ($isNew) {
            $product->setSlug(strtolower($slugger->slug($name)) . '-' . $product->getId());
            $em->flush();
        }

        $this->addFlash('success', 'Product saved successfully.');
        return $this->redirectToRoute('admin_products');
    }

    #[Route('/products/{id}/edit', name: 'product_edit', methods: ['GET'])]
    public function productEdit(Product $product, EntityManagerInterface $em): Response
    {
        return $this->render('admin/product_edit.html.twig', [
            'product'    => $product,
            'categories' => $em->getRepository(Category::class)->findBy([]),
            'brands'     => $em->getRepository(Brand::class)->findBy(['isActive' => true]),
        ]);
    }

    #[Route('/products/{id}/delete', name: 'product_delete', methods: ['POST'])]
    public function productDelete(Product $product, Request $request, EntityManagerInterface $em, ImageUploadService $uploader): Response
    {
        if (!$this->isCsrfTokenValid('delete-product' . $product->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        // Delete associated image file
        $uploader->delete($product->getImage());
        $em->remove($product);
        $em->flush();
        $this->addFlash('success', 'Product deleted.');
        return $this->redirectToRoute('admin_products');
    }

    /* =====================================================================
       CATEGORIES — full CRUD
    ===================================================================== */

    #[Route('/categories', name: 'categories')]
    public function categories(EntityManagerInterface $em): Response
    {
        return $this->render('admin/categories.html.twig', [
            'categories' => $em->getRepository(Category::class)->findBy([]),
        ]);
    }

    #[Route('/categories/save', name: 'category_save', methods: ['POST'])]
    public function categorySave(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        if (!$this->isCsrfTokenValid('category', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $id   = $request->request->getInt('id');
        $cat  = $id ? $em->getRepository(Category::class)->find($id) : new Category();
        if (!$cat) throw $this->createNotFoundException();

        $name = trim($request->request->getString('name'));
        if (!$name) {
            $this->addFlash('error', 'Category name is required.');
            return $this->redirectToRoute('admin_categories');
        }

        $cat
            ->setName($name)
            ->setSlug(strtolower($slugger->slug($name)) . ($cat->getId() ? '' : '-' . bin2hex(random_bytes(2))))
            ->setDescription(trim($request->request->getString('description')) ?: null)
            ->setImage(trim($request->request->getString('image')) ?: null);

        $em->persist($cat);
        $em->flush();
        $this->addFlash('success', $id ? 'Category updated.' : 'Category created.');
        return $this->redirectToRoute('admin_categories');
    }

    #[Route('/categories/{id}/delete', name: 'category_delete', methods: ['POST'])]
    public function categoryDelete(Category $category, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete-category' . $category->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        // Check for products in this category
        $count = $em->getRepository(Product::class)->count(['category' => $category]);
        if ($count > 0) {
            $this->addFlash('error', "Cannot delete — {$count} product(s) are still in this category. Reassign or delete them first.");
            return $this->redirectToRoute('admin_categories');
        }
        $em->remove($category);
        $em->flush();
        $this->addFlash('success', 'Category deleted.');
        return $this->redirectToRoute('admin_categories');
    }

    /* =====================================================================
       BRANDS — full CRUD
    ===================================================================== */

    #[Route('/brands', name: 'brands')]
    public function brands(EntityManagerInterface $em): Response
    {
        return $this->render('admin/brands.html.twig', [
            'brands' => $em->getRepository(Brand::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/brands/save', name: 'brand_save', methods: ['POST'])]
    public function brandSave(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        if (!$this->isCsrfTokenValid('brand', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $id    = $request->request->getInt('id');
        $brand = $id ? $em->getRepository(Brand::class)->find($id) : new Brand();
        if (!$brand) throw $this->createNotFoundException();

        $name = trim($request->request->getString('name'));
        if (!$name) {
            $this->addFlash('error', 'Brand name is required.');
            return $this->redirectToRoute('admin_brands');
        }

        $brand
            ->setName($name)
            ->setSlug(strtolower($slugger->slug($name)) . ($brand->getId() ? '' : '-' . bin2hex(random_bytes(2))))
            ->setDescription(trim($request->request->getString('description')) ?: null)
            ->setWebsite(trim($request->request->getString('website')) ?: null)
            ->setLogo(trim($request->request->getString('logo')) ?: null)
            ->setIsActive($request->request->getBoolean('active', true));

        $em->persist($brand);
        $em->flush();
        $this->addFlash('success', $id ? 'Brand updated.' : 'Brand created.');
        return $this->redirectToRoute('admin_brands');
    }

    #[Route('/brands/{id}/delete', name: 'brand_delete', methods: ['POST'])]
    public function brandDelete(Brand $brand, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete-brand' . $brand->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        // Unlink products from this brand (set to null)
        $products = $em->getRepository(Product::class)->findBy(['brand' => $brand]);
        foreach ($products as $p) { $p->setBrand(null); }
        $em->remove($brand);
        $em->flush();
        $this->addFlash('success', 'Brand deleted.');
        return $this->redirectToRoute('admin_brands');
    }

    /* =====================================================================
       COUPONS — full CRUD
    ===================================================================== */

    #[Route('/coupons', name: 'coupons')]
    public function coupons(EntityManagerInterface $em): Response
    {
        return $this->render('admin/coupons.html.twig', [
            'coupons' => $em->getRepository(Coupon::class)->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/coupons/save', name: 'coupon_save', methods: ['POST'])]
    public function couponSave(Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('coupon', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $id     = $request->request->getInt('id');
        $coupon = $id ? $em->getRepository(Coupon::class)->find($id) : new Coupon();
        if (!$coupon) throw $this->createNotFoundException();

        $code  = strtoupper(trim($request->request->getString('code')));
        $value = $request->request->getString('discount_value');
        $type  = $request->request->getString('discount_type');

        if (!$code || !is_numeric($value) || (float)$value <= 0) {
            $this->addFlash('error', 'Please provide a valid coupon code and positive discount value.');
            return $this->redirectToRoute('admin_coupons');
        }

        $expires = $request->request->getString('expires_at');
        $expiresAt = $expires ? new \DateTimeImmutable($expires) : null;

        $limit  = $request->request->getString('usage_limit');
        $minAmt = $request->request->getString('min_order');

        $coupon
            ->setCode($code)
            ->setDiscountType(in_array($type, [Coupon::TYPE_PERCENT, Coupon::TYPE_FIXED], true) ? $type : Coupon::TYPE_PERCENT)
            ->setDiscountValue((float)$value)
            ->setMinOrderAmount($minAmt !== '' ? (float)$minAmt : null)
            ->setUsageLimit($limit !== '' ? (int)$limit : null)
            ->setExpiresAt($expiresAt)
            ->setIsActive($request->request->getBoolean('active', true));

        $em->persist($coupon);
        $em->flush();
        $this->addFlash('success', $id ? 'Coupon updated.' : 'Coupon created.');
        return $this->redirectToRoute('admin_coupons');
    }

    #[Route('/coupons/{id}/delete', name: 'coupon_delete', methods: ['POST'])]
    public function couponDelete(Coupon $coupon, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete-coupon' . $coupon->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $em->remove($coupon);
        $em->flush();
        $this->addFlash('success', 'Coupon deleted.');
        return $this->redirectToRoute('admin_coupons');
    }

    /* =====================================================================
       ORDERS
    ===================================================================== */

    #[Route('/orders', name: 'orders')]
    public function orders(EntityManagerInterface $em): Response
    {
        return $this->render('admin/orders.html.twig', [
            'orders' => $em->getRepository(Order::class)->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/orders/{id}/status', name: 'order_status', methods: ['POST'])]
    public function orderStatus(Order $order, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('status' . $order->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $status = $request->request->getString('status');
        if (in_array($status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
            $order->setStatus($status);
        }
        $em->flush();
        $this->addFlash('success', 'Order status updated.');
        return $this->redirectToRoute('admin_orders');
    }

    /* =====================================================================
       CUSTOMERS
    ===================================================================== */

    #[Route('/customers', name: 'customers')]
    public function customers(EntityManagerInterface $em): Response
    {
        return $this->render('admin/customers.html.twig', [
            'customers' => $em->getRepository(User::class)->findBy([], ['createdAt' => 'DESC']),
        ]);
    }
}
