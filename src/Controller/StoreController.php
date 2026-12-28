<?php
namespace App\Controller;

use App\Entity\Address;
use App\Entity\Brand;
use App\Entity\Category;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use App\Service\CartService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class StoreController extends AbstractController
{
    #[Route('/', name: 'store_home')]
    public function home(EntityManagerInterface $em): Response
    {
        $productRepo = $em->getRepository(Product::class);
        $offers = $productRepo->createQueryBuilder('p')
            ->andWhere('p.isActive = true')
            ->andWhere('p.compareAtPrice IS NOT NULL')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults(4)
            ->getQuery()
            ->getResult();

        return $this->render('store/home.html.twig', [
            'products'   => $productRepo->findBy(['isActive' => true], ['createdAt' => 'DESC'], 8),
            'featured'   => $productRepo->findBy(['isActive' => true, 'isFeatured' => true], ['createdAt' => 'DESC'], 8),
            'offers'     => $offers,
            'categories' => $em->getRepository(Category::class)->findBy([], ['id' => 'ASC'], 8),
            'brands'     => $em->getRepository(Brand::class)->findBy(['isActive' => true], ['name' => 'ASC'], 12),
        ]);
    }

    #[Route('/shop', name: 'store_catalog')]
    public function catalog(Request $request, EntityManagerInterface $em): Response
    {
        $qb = $em->getRepository(Product::class)
            ->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->leftJoin('p.brand', 'b')
            ->addSelect('c', 'b')
            ->andWhere('p.isActive = true');

        $q        = trim($request->query->getString('q'));
        $category = $request->query->getString('category');
        $brand    = $request->query->getString('brand');

        if ($q !== '') {
            $qb->andWhere('LOWER(p.name) LIKE LOWER(:q) OR LOWER(p.description) LIKE LOWER(:q)')
               ->setParameter('q', '%' . $q . '%');
        }
        if ($category !== '') {
            $qb->andWhere('c.slug = :category')->setParameter('category', $category);
        }
        if ($brand !== '') {
            $qb->andWhere('b.slug = :brand')->setParameter('brand', $brand);
        }

        $sort = $request->query->getString('sort', 'newest');
        $qb->orderBy(
            match ($sort) {
                'price_asc'  => 'p.price',
                'price_desc' => 'p.price',
                'name'       => 'p.name',
                default      => 'p.createdAt',
            },
            match ($sort) {
                'price_asc'  => 'ASC',
                'price_desc' => 'DESC',
                'name'       => 'ASC',
                default      => 'DESC',
            }
        );
        $qb->setMaxResults(60);

        return $this->render('store/catalog.html.twig', [
            'products'         => $qb->getQuery()->getResult(),
            'categories'       => $em->getRepository(Category::class)->findBy([]),
            'brands'           => $em->getRepository(Brand::class)->findBy(['isActive' => true], ['name' => 'ASC']),
            'q'                => $q,
            'selectedCategory' => $category,
            'selectedBrand'    => $brand,
            'sort'             => $sort,
        ]);
    }

    #[Route('/product/{slug}', name: 'store_product')]
    public function product(string $slug, EntityManagerInterface $em): Response
    {
        $product = $em->getRepository(Product::class)->findOneBy(['slug' => $slug, 'isActive' => true]);
        if (!$product) {
            throw $this->createNotFoundException();
        }
        return $this->render('store/product.html.twig', [
            'product' => $product,
            'related' => $em->getRepository(Product::class)->findBy(['category' => $product->getCategory(), 'isActive' => true], ['createdAt' => 'DESC'], 4),
        ]);
    }

    #[Route('/cart', name: 'store_cart')]
    public function cart(CartService $cart): Response
    {
        return $this->render('store/cart.html.twig', [
            'items'    => $cart->items(),
            'subtotal' => $cart->subtotal(),
            'coupon'   => $cart->getAppliedCoupon(),
            'discount' => $cart->discountAmount(),
        ]);
    }

    #[Route('/cart/add/{id}', name: 'store_cart_add', methods: ['POST'])]
    public function add(Product $product, Request $request, CartService $cart): Response
    {
        if (!$this->isCsrfTokenValid('add' . $product->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $cart->add($product->getId(), $request->request->getInt('quantity', 1));
            $this->addFlash('success', $product->getName() . ' added to your bag.');
        } catch (ConflictHttpException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        $referer = $request->headers->get('referer');
        if ($request->request->getBoolean('stay') && $referer) {
            $sep = str_contains($referer, '?') ? '&' : '?';
            return $this->redirect(preg_replace('/([?&])bag=open(&|$)/', '$1', $referer) . $sep . 'bag=open');
        }
        return $this->redirectToRoute('store_cart');
    }

    #[Route('/cart/update/{id}', name: 'store_cart_update', methods: ['POST'])]
    public function update(int $id, Request $request, CartService $cart): Response
    {
        if ($this->isCsrfTokenValid('update' . $id, $request->request->getString('_token'))) {
            try {
                $cart->change($id, $request->request->getInt('quantity'));
            } catch (ConflictHttpException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }
        return $this->redirectToRoute('store_cart');
    }

    #[Route('/cart/remove/{id}', name: 'store_cart_remove', methods: ['POST'])]
    public function remove(int $id, Request $request, CartService $cart): Response
    {
        if ($this->isCsrfTokenValid('remove' . $id, $request->request->getString('_token'))) {
            $cart->remove($id);
        }
        $referer = $request->headers->get('referer');
        if ($request->request->getBoolean('stay') && $referer) {
            $sep = str_contains($referer, '?') ? '&' : '?';
            return $this->redirect(preg_replace('/([?&])bag=open(&|$)/', '$1', $referer) . $sep . 'bag=open');
        }
        return $this->redirectToRoute('store_cart');
    }

    #[Route('/cart/coupon/apply', name: 'store_coupon_apply', methods: ['POST'])]
    public function applyCoupon(Request $request, CartService $cart): Response
    {
        if (!$this->isCsrfTokenValid('coupon_apply', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $coupon = $cart->applyCoupon($request->request->getString('code'));
            $this->addFlash('success', 'Coupon ' . $coupon->getCode() . ' applied (' . $coupon->getLabel() . ' off).');
        } catch (ConflictHttpException $e) {
            $this->addFlash('error', $e->getMessage());
        }
        return $this->redirectToRoute('store_cart');
    }

    #[Route('/cart/coupon/remove', name: 'store_coupon_remove', methods: ['POST'])]
    public function removeCoupon(Request $request, CartService $cart): Response
    {
        if ($this->isCsrfTokenValid('coupon_remove', $request->request->getString('_token'))) {
            $cart->removeCoupon();
            $this->addFlash('success', 'Coupon removed.');
        }
        return $this->redirectToRoute('store_cart');
    }

    #[Route('/checkout', name: 'store_checkout', methods: ['GET', 'POST'])]
    public function checkout(
        Request $request,
        #[CurrentUser] ?User $user,
        CartService $cart,
        EntityManagerInterface $em
    ): Response {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $items = $cart->items();
        if (!$items) {
            $this->addFlash('error', 'Your bag is empty.');
            return $this->redirectToRoute('store_cart');
        }

        $data   = ['address' => '', 'city' => '', 'postalCode' => '', 'country' => 'Tunisia'];
        $errors = [];

        if ($request->isMethod('POST')) {
            $data = [
                'address'    => trim($request->request->getString('address')),
                'city'       => trim($request->request->getString('city')),
                'postalCode' => trim($request->request->getString('postalCode')),
                'country'    => trim($request->request->getString('country')),
            ];
            foreach (['address', 'city', 'postalCode', 'country'] as $field) {
                if ($data[$field] === '') {
                    $errors[$field] = 'This field is required.';
                }
            }
            if (!$errors) {
                if (!$this->isCsrfTokenValid('checkout', $request->request->getString('_token'))) {
                    throw $this->createAccessDeniedException();
                }
                try {
                    $order = $cart->checkout($user, $data);
                    return $this->redirectToRoute('store_confirmation', ['number' => $order->getOrderNumber()]);
                } catch (ConflictHttpException $e) {
                    $this->addFlash('error', $e->getMessage());
                }
            }
        }

        return $this->render('store/checkout.html.twig', [
            'items'     => $items,
            'subtotal'  => $cart->subtotal(),
            'coupon'    => $cart->getAppliedCoupon(),
            'discount'  => $cart->discountAmount(),
            'addresses' => $em->getRepository(Address::class)->findBy(['user' => $user]),
            'data'      => $data,
            'errors'    => $errors,
        ]);
    }

    #[Route('/order/{number}', name: 'store_confirmation')]
    public function confirmation(string $number, #[CurrentUser] ?User $user, EntityManagerInterface $em): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        $order = $em->getRepository(Order::class)->findOneBy(['orderNumber' => $number, 'user' => $user]);
        if (!$order) {
            throw $this->createNotFoundException();
        }
        $lines = $em->getRepository(OrderItem::class)->findBy(['order' => $order]);
        return $this->render('store/confirmation.html.twig', ['order' => $order, 'lines' => $lines]);
    }

    #[Route('/account', name: 'store_account')]
    public function account(#[CurrentUser] ?User $user, EntityManagerInterface $em): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        return $this->render('store/account.html.twig', [
            'orders'    => $em->getRepository(Order::class)->findBy(['user' => $user], ['createdAt' => 'DESC']),
            'addresses' => $em->getRepository(Address::class)->findBy(['user' => $user]),
        ]);
    }

    #[Route('/account/profile', name: 'store_profile_update', methods: ['POST'])]
    public function updateProfile(Request $request, #[CurrentUser] ?User $user, EntityManagerInterface $em): Response
    {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if (!$this->isCsrfTokenValid('profile', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $fullName = trim($request->request->getString('fullName'));
        if ($fullName === '') {
            $this->addFlash('error', 'Full name cannot be empty.');
            return $this->redirectToRoute('store_account');
        }
        $user->setFullName($fullName);
        $em->flush();
        $this->addFlash('success', 'Profile updated.');
        return $this->redirectToRoute('store_account');
    }

    #[Route('/account/addresses', name: 'store_address_add', methods: ['POST'])]
    public function addAddress(
        Request $request,
        #[CurrentUser] ?User $user,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }
        if (!$this->isCsrfTokenValid('address', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $address = (new Address())
            ->setUser($user)
            ->setLabel(trim($request->request->getString('label')))
            ->setRecipient(trim($request->request->getString('recipient')))
            ->setStreet(trim($request->request->getString('street')))
            ->setCity(trim($request->request->getString('city')))
            ->setPostalCode(trim($request->request->getString('postalCode')))
            ->setCountry(trim($request->request->getString('country')) ?: 'Tunisia');

        $violations = $validator->validate($address);
        if (count($violations) > 0) {
            $this->addFlash('error', 'Please complete all required address fields.');
            return $this->redirectToRoute('store_account');
        }

        $em->persist($address);
        $em->flush();
        $this->addFlash('success', 'Address saved.');
        return $this->redirectToRoute('store_account');
    }

    #[Route('/account/addresses/{id}/delete', name: 'store_address_delete', methods: ['POST'])]
    public function deleteAddress(Address $address, Request $request, #[CurrentUser] ?User $user, EntityManagerInterface $em): Response
    {
        if (!$user || $address->getUser()?->getId() !== $user->getId()) {
            throw $this->createAccessDeniedException();
        }
        if (!$this->isCsrfTokenValid('delete-address' . $address->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $em->remove($address);
        $em->flush();
        $this->addFlash('success', 'Address removed.');
        return $this->redirectToRoute('store_account');
    }
}
