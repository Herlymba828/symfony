<?php

namespace App\Controller\Api;

use App\Entity\Product;
use App\Entity\Tenant;
use App\Entity\User;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/products')]
#[IsGranted('ROLE_USER')]
class ProductApiController extends AbstractController
{
    public function __construct(
        private ProductRepository $productRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer
    ) {}

    #[Route('', name: 'api_products_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 20);
        $search = $request->query->get('search', '');

        /** @var User $user */
        $user = $this->getUser();
        /** @var Tenant $tenant */
        $tenant = $user->getTenant();

        $result = $this->productRepository->findPaginated($page, $limit, $search, $tenant);

        return $this->json([
            'data' => $result['products'],
            'total' => $result['total'],
            'page' => $result['page'],
            'limit' => $result['limit'],
            'totalPages' => $result['pages']
        ], Response::HTTP_OK, [], ['groups' => ['product:read']]);
    }

    #[Route('/{id}', name: 'api_products_show', methods: ['GET'])]
    public function show(Product $product): JsonResponse
    {
        return $this->json($product, Response::HTTP_OK, [], ['groups' => ['product:read']]);
    }

    #[Route('', name: 'api_products_create', methods: ['POST'])]
    #[IsGranted('ROLE_MANAGER')]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        /** @var User $user */
        $user = $this->getUser();
        /** @var Tenant $tenant */
        $tenant = $user->getTenant();

        $product = new Product();
        $product->setName($data['name'] ?? '');
        $product->setDescription($data['description'] ?? '');
        $product->setPrice($data['price'] ?? 0.0);
        $product->setQuantity($data['quantity'] ?? 0);
        $product->setTenant($tenant);
        $product->setCreatedAt(new \DateTimeImmutable());
        $product->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($product);
        $this->entityManager->flush();

        return $this->json($product, Response::HTTP_CREATED, [], ['groups' => ['product:read']]);
    }

    #[Route('/{id}', name: 'api_products_update', methods: ['PUT'])]
    #[IsGranted('ROLE_MANAGER')]
    public function update(Request $request, Product $product): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (isset($data['name'])) {
            $product->setName($data['name']);
        }
        if (isset($data['description'])) {
            $product->setDescription($data['description']);
        }
        if (isset($data['price'])) {
            $product->setPrice($data['price']);
        }
        if (isset($data['quantity'])) {
            $product->setQuantity($data['quantity']);
        }

        $product->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        return $this->json($product, Response::HTTP_OK, [], ['groups' => ['product:read']]);
    }

    #[Route('/{id}', name: 'api_products_delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_MANAGER')]
    public function delete(Product $product): JsonResponse
    {
        $this->entityManager->remove($product);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
