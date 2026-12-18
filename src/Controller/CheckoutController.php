<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Model\Product;
use App\Repository\DeliveryRepository;
use App\Repository\OrderRepository;
use App\Service\CartService;
use App\Service\OrderService;
use App\Validator\OrderValidator;
use RuntimeException;

final class CheckoutController
{
    public function __construct(
        private View $view,
        private Request $request,
        private Session $session,
        private CartService $cart,
        private DeliveryRepository $deliveries,
        private OrderValidator $validator,
        private OrderService $orderService,
        private OrderRepository $orders
    ) {
    }

    /** GET /checkout — показать форму. */
    public function form(): void
    {
        if (empty($this->cart->items())) {
            $this->session->flash('error', 'Корзина пуста: добавьте товары перед оформлением заказа.');
            $this->redirect('/cart');
            return;
        }

        $this->renderForm([], [], null, 200);
    }

    /** POST /checkout — проверить данные и создать заказ. */
    public function submit(): void
    {
        if (empty($this->cart->items())) {
            $this->session->flash('error', 'Корзина пуста: добавьте товары перед оформлением заказа.');
            $this->redirect('/cart');
            return;
        }

        $input = [
            'name' => trim((string) $this->request->input('name', '')),
            'email' => trim((string) $this->request->input('email', '')),
            'address' => trim((string) $this->request->input('address', '')),
            'delivery' => trim((string) $this->request->input('delivery', '')),
        ];

        $errors = $this->validator->validate($input);
        if (!empty($errors)) {
            $this->renderForm($input, $errors, null, 422);
            return;
        }

        try {
            $order = $this->orderService->place($input);
        } catch (RuntimeException $e) {
            $this->renderForm($input, [], 'Не удалось сохранить заказ. Попробуйте позже.', 500);
            return;
        }

        $this->session->set('last_order_id', $order->getId());
        $this->redirect('/order/' . $order->getId());
    }

    /** GET /order/{id} — страница подтверждения (только для последнего заказа этой сессии). */
    public function success(string $id): void
    {
        $order = ctype_digit($id) && (int) $id === $this->session->get('last_order_id')
            ? $this->orders->find((int) $id)
            : null;

        if ($order === null) {
            $this->view->render('404', ['title' => 'Заказ не найден'], 404);
            return;
        }

        $this->view->render('order-success', [
            'title' => 'Заказ оформлен',
            'order' => $order,
            'total' => Product::formatMoney($order->getTotal()),
        ]);
    }

    private function renderForm(array $old, array $errors, ?string $formError, int $status): void
    {
        $items = $this->cart->items();

        $this->view->render('checkout', [
            'title' => 'Оформление заказа',
            'items' => $items,
            'cartTotal' => Product::formatMoney($this->cart->total()),
            'deliveries' => $this->deliveries->all(),
            'old' => $old,
            'errors' => $errors,
            'formError' => $formError,
        ], $status);
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url, true, 302);
    }
}
