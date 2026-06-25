<?php

namespace App\Controller\Api;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/categories')]
#[IsGranted('ROLE_USER')]
class CategoryApiController extends AbstractController
{
    public function __construct(
        private CategoryRepository $categoryRepository
    ) {}

    #[Route('', name: 'api_categories_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $categories = $this->categoryRepository->findAll();

        return $this->json([
            'data' => $categories,
        ], 200, [], ['groups' => ['category:read', 'category:list']]);
    }
}
