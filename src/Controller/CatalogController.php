<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\View;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;

final class CatalogController
{
    private const SORTS = [
        'name' => 'По названию',
        'price' => 'Сначала дешёвые',
        'price_desc' => 'Сначала дорогие',
    ];

    public function __construct(
        private View $view,
        private Request $request,
        private ProductRepository $products,
        private CategoryRepository $categories
    ) {
    }

    public function index(): void
    {
        // Параметры из query string обрабатываем здесь, до представления.
        $categoryId = $this->readCategory($this->request->query('category', ''));
        $sort = $this->readSort($this->request->query('sort', ''));

        $items = $this->products->search($categoryId, $sort);

        $this->view->render('catalog', [
            'title' => 'Каталог',
            'items' => $items,
            'categoryNames' => $this->categoryNames(),
            'categoryLinks' => $this->buildCategoryLinks($categoryId, $sort),
            'sortLinks' => $this->buildSortLinks($categoryId, $sort),
        ]);
    }

    public function show(string $id): void
    {
        $product = ctype_digit($id) ? $this->products->find((int) $id) : null;

        if ($product === null) {
            $this->view->render('product-not-found', ['title' => 'Товар не найден'], 404);
            return;
        }

        $category = $this->categories->find($product->getCategoryId());

        $this->view->render('product', [
            'title' => $product->getName(),
            'product' => $product,
            'categoryName' => $category ? $category->getName() : 'Без категории',
        ]);
    }

    private function readCategory(mixed $value): ?int
    {
        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }

    private function readSort(mixed $value): string
    {
        return is_string($value) && isset(self::SORTS[$value]) ? $value : 'name';
    }

    /** @return array<int, string> */
    private function categoryNames(): array
    {
        $names = [];
        foreach ($this->categories->all() as $category) {
            $names[$category->getId()] = $category->getName();
        }

        return $names;
    }

    private function buildUrl(?int $categoryId, string $sort): string
    {
        $query = [];
        if ($categoryId !== null) {
            $query['category'] = $categoryId;
        }
        $query['sort'] = $sort;

        return '/catalog?' . http_build_query($query);
    }

    private function buildCategoryLinks(?int $selected, string $sort): array
    {
        $links = [['title' => 'Все', 'url' => $this->buildUrl(null, $sort), 'active' => $selected === null]];
        foreach ($this->categories->all() as $category) {
            $links[] = [
                'title' => $category->getName(),
                'url' => $this->buildUrl($category->getId(), $sort),
                'active' => $selected === $category->getId(),
            ];
        }

        return $links;
    }

    private function buildSortLinks(?int $categoryId, string $sort): array
    {
        $links = [];
        foreach (self::SORTS as $key => $title) {
            $links[] = ['title' => $title, 'url' => $this->buildUrl($categoryId, $key), 'active' => $key === $sort];
        }

        return $links;
    }
}
