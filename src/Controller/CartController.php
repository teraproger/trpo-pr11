<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Model\Product;
use App\Repository\ProductRepository;
use App\Service\CartService;

final class CartController
{
    public function __construct(
        private View $view,
        private Request $request,
        private CartService $cart,
        private ProductRepository $products,
        private Session $session
    ) {
    }

    public function show(): void
    {
        $items = $this->cart->items();

        if (empty($items)) {
            $this->view->render('cart-empty', ['title' => 'Корзина']);
            return;
        }

        $this->view->render('cart', [
            'title' => 'Корзина',
            'items' => $items,
            'total' => Product::formatMoney($this->cart->total()),
        ]);
    }

    public function add(): void
    {
        $id = $this->positiveInt($this->request->input('product_id'));
        $quantity = $this->positiveInt($this->request->input('qty', '1'));
        $product = $id === null ? null : $this->products->find($id);

        if ($product === null || $quantity === null || !$this->cart->add($id, $quantity)) {
            $this->session->flash('error', 'Не удалось добавить товар в корзину.');
        } else {
            $this->session->flash('success', 'Товар «' . $product->getName() . '» добавлен в корзину.');
        }

        $this->redirect('/cart');
    }

    public function update(): void
    {
        $id = $this->positiveInt($this->request->input('product_id'));
        $quantity = $this->positiveInt($this->request->input('qty'));

        if ($id === null || $quantity === null || !$this->cart->setQuantity($id, $quantity)) {
            $this->session->flash('error', 'Количество должно быть целым числом больше нуля.');
        } else {
            $this->session->flash('success', 'Количество обновлено.');
        }

        $this->redirect('/cart');
    }

    public function remove(): void
    {
        $id = $this->positiveInt($this->request->input('product_id'));

        if ($id === null || !$this->cart->remove($id)) {
            $this->session->flash('error', 'Такой позиции в корзине нет.');
        } else {
            $this->session->flash('success', 'Товар удалён из корзины.');
        }

        $this->redirect('/cart');
    }

    /** Положительное целое из строки или null. */
    private function positiveInt(mixed $value): ?int
    {
        if (!is_string($value) || !ctype_digit($value) || (int) $value < 1) {
            return null;
        }

        return (int) $value;
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url, true, 302);
    }
}
