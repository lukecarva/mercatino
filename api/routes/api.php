<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // -------------------------------------------------------------------------
    // Sprint 0 — Auth
    // -------------------------------------------------------------------------
    Route::prefix('auth')->middleware('throttle:auth')->group(function () {
        Route::post('register',       [\App\Http\Controllers\Api\V1\Auth\RegisterController::class, '__invoke']);
        Route::post('login',          [\App\Http\Controllers\Api\V1\Auth\LoginController::class, '__invoke']);
        Route::post('forgot-password',[\App\Http\Controllers\Api\V1\Auth\ForgotPasswordController::class, '__invoke']);
        Route::post('reset-password', [\App\Http\Controllers\Api\V1\Auth\ResetPasswordController::class, '__invoke']);
    });

    // -------------------------------------------------------------------------
    // Sprint 1 — Catálogo público (sem autenticação)
    // -------------------------------------------------------------------------
    Route::get('categories',         [\App\Http\Controllers\Api\V1\PublicCategoryController::class, 'index']);
    Route::get('hero-categories',    [\App\Http\Controllers\Api\V1\HeroCategoryController::class, 'index']);
    Route::get('topbar-messages',    [\App\Http\Controllers\Api\V1\TopbarMessageController::class, 'index']);
    Route::get('brands',             [\App\Http\Controllers\Api\V1\PublicBrandController::class, 'index']);
    Route::get('products',           [\App\Http\Controllers\Api\V1\PublicProductController::class, 'index']);
    Route::get('products/{slug}',    [\App\Http\Controllers\Api\V1\PublicProductController::class, 'show']);
    Route::get('stores/{slug}',          [\App\Http\Controllers\Api\V1\PublicStoreController::class, 'show']);
    Route::get('stores/{slug}/products', [\App\Http\Controllers\Api\V1\PublicStoreController::class, 'products']);
    Route::get('stores/{slug}/reviews',  [\App\Http\Controllers\Api\V1\ReviewController::class, 'storeReviews']);

    // -------------------------------------------------------------------------
    // Sprint 2 — Webhook (sem autenticação)
    // -------------------------------------------------------------------------
    Route::post('webhooks/mercadopago', [\App\Http\Controllers\Api\V1\WebhookController::class, 'mercadoPago']);

    // -------------------------------------------------------------------------
    // Sprint 3 — Planos (público)
    // -------------------------------------------------------------------------
    Route::get('plans', [\App\Http\Controllers\Api\V1\PublicPlanController::class, 'index']);

    // -------------------------------------------------------------------------
    // Arquivos sensíveis (disco privado) — acesso por URL assinada temporária.
    // -------------------------------------------------------------------------
    Route::middleware('signed')->group(function () {
        Route::get('files/dispute-evidence/{evidence}', [\App\Http\Controllers\Api\V1\SecureFileController::class, 'disputeEvidence'])
            ->name('files.dispute-evidence');
        Route::get('files/product-proof/{proof}', [\App\Http\Controllers\Api\V1\SecureFileController::class, 'productProof'])
            ->name('files.product-proof');
    });

    // -------------------------------------------------------------------------
    // Rotas autenticadas
    // -------------------------------------------------------------------------
    Route::middleware('auth:sanctum')->group(function () {

        // Sprint 0 — Auth
        Route::post('auth/logout', [\App\Http\Controllers\Api\V1\Auth\LogoutController::class, '__invoke']);
        Route::get('me',           [\App\Http\Controllers\Api\V1\Auth\MeController::class, 'show']);
        Route::put('me',           [\App\Http\Controllers\Api\V1\Auth\MeController::class, 'update']);
        Route::put('me/password',  [\App\Http\Controllers\Api\V1\Auth\MeController::class, 'updatePassword']);

        // Sprint 2 — Endereços
        Route::get('me/addresses',                   [\App\Http\Controllers\Api\V1\AddressController::class, 'index']);
        Route::post('me/addresses',                  [\App\Http\Controllers\Api\V1\AddressController::class, 'store']);
        Route::put('me/addresses/{id}',              [\App\Http\Controllers\Api\V1\AddressController::class, 'update']);
        Route::post('me/addresses/{id}/default',     [\App\Http\Controllers\Api\V1\AddressController::class, 'setDefault']);
        Route::delete('me/addresses/{id}',           [\App\Http\Controllers\Api\V1\AddressController::class, 'destroy']);

        // Sprint 2 — Carrinho
        Route::get('cart',                      [\App\Http\Controllers\Api\V1\CartController::class, 'index']);
        Route::post('cart/items',               [\App\Http\Controllers\Api\V1\CartController::class, 'addItem']);
        Route::delete('cart/items/{productId}', [\App\Http\Controllers\Api\V1\CartController::class, 'removeItem']);
        Route::post('cart/coupon',              [\App\Http\Controllers\Api\V1\CartController::class, 'applyCoupon']);
        Route::delete('cart/coupon',            [\App\Http\Controllers\Api\V1\CartController::class, 'removeCoupon']);

        // Sprint 2 — Frete
        Route::post('shipping/quote', [\App\Http\Controllers\Api\V1\ShippingController::class, 'quote']);

        // Sprint 2 — Checkout e Pedidos
        Route::post('checkout',                               [\App\Http\Controllers\Api\V1\CheckoutController::class, '__invoke']);
        Route::get('orders',                                  [\App\Http\Controllers\Api\V1\OrderController::class, 'index']);
        Route::get('orders/{code}',                           [\App\Http\Controllers\Api\V1\OrderController::class, 'show']);
        Route::get('payment-status/{code}',                   [\App\Http\Controllers\Api\V1\OrderController::class, 'paymentStatus']);
        Route::post('orders/{code}/simulate-payment',         [\App\Http\Controllers\Api\V1\OrderController::class, 'simulatePayment']);
        Route::post('sub-orders/{id}/confirm-receipt',        [\App\Http\Controllers\Api\V1\OrderController::class, 'confirmReceipt']);
        Route::post('orders/{code}/dispute',                  [\App\Http\Controllers\Api\V1\OrderController::class, 'openDispute']);

        // Sprint 1 — Favoritos (produtos)
        Route::get('favorites',               [\App\Http\Controllers\Api\V1\FavoriteController::class, 'index']);
        Route::post('favorites/{productId}',  [\App\Http\Controllers\Api\V1\FavoriteController::class, 'store']);
        Route::delete('favorites/{productId}',[\App\Http\Controllers\Api\V1\FavoriteController::class, 'destroy']);

        // Marcas favoritas
        Route::get('brands/favorites',            [\App\Http\Controllers\Api\V1\BrandFavoriteController::class, 'index']);
        Route::post('brands/{brand}/favorite',    [\App\Http\Controllers\Api\V1\BrandFavoriteController::class, 'store']);
        Route::delete('brands/{brand}/favorite',  [\App\Http\Controllers\Api\V1\BrandFavoriteController::class, 'destroy']);

        // Sprint 4 — Chat
        Route::get('conversations',                            [\App\Http\Controllers\Api\V1\ConversationController::class, 'index']);
        Route::post('conversations',                           [\App\Http\Controllers\Api\V1\ConversationController::class, 'store']);
        Route::get('conversations/{id}/messages',              [\App\Http\Controllers\Api\V1\ConversationController::class, 'messages']);
        Route::post('conversations/{id}/messages',             [\App\Http\Controllers\Api\V1\ConversationController::class, 'sendMessageToConversation']);

        // Sprint 4 — Ofertas
        Route::post('products/{id}/offers',  [\App\Http\Controllers\Api\V1\OfferController::class, 'store']);
        Route::get('offers/{id}',            [\App\Http\Controllers\Api\V1\OfferController::class, 'show']);
        Route::post('offers/{id}/accept',    [\App\Http\Controllers\Api\V1\OfferController::class, 'accept']);
        Route::post('offers/{id}/decline',   [\App\Http\Controllers\Api\V1\OfferController::class, 'decline']);

        // Sprint 4 — Avaliações (seller responde)
        Route::post('reviews/{id}/reply',    [\App\Http\Controllers\Api\V1\ReviewController::class, 'reply']);

        // Sprint 4 — Disputas
        Route::get('disputes/{id}',              [\App\Http\Controllers\Api\V1\DisputeController::class, 'show']);
        Route::post('disputes/{id}/messages',    [\App\Http\Controllers\Api\V1\DisputeController::class, 'addMessage']);
        Route::post('disputes/{id}/evidence',    [\App\Http\Controllers\Api\V1\DisputeController::class, 'addEvidence']);

        // Sprint 4 — Notificações
        Route::get('notifications',              [\App\Http\Controllers\Api\V1\NotificationController::class, 'index']);
        Route::post('notifications/read-all',    [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAllAsRead']);
        Route::post('notifications/{id}/read',   [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAsRead']);

        // Sprint 4 — Me: cupons e buscas salvas
        Route::get('me/coupons',                    [\App\Http\Controllers\Api\V1\CouponController::class, 'index']);
        Route::get('me/saved-searches',             [\App\Http\Controllers\Api\V1\SavedSearchController::class, 'index']);
        Route::post('me/saved-searches',            [\App\Http\Controllers\Api\V1\SavedSearchController::class, 'store']);
        Route::delete('me/saved-searches/{id}',     [\App\Http\Controllers\Api\V1\SavedSearchController::class, 'destroy']);

        // Vendedor: onboarding (virar vendedor) é acessível a qualquer usuário
        // autenticado — é o fluxo que atribui o papel 'seller'.
        Route::post('seller/onboarding', [\App\Http\Controllers\Api\V1\Seller\OnboardingController::class, '__invoke']);

        // Sprint 1 — Seller: demais rotas exigem o papel 'seller' (defesa em
        // profundidade; os controllers já escopam por auth()->user()->sellerProfile).
        Route::prefix('seller')->middleware('role:seller')->group(function () {
            Route::get('products',                          [\App\Http\Controllers\Api\V1\Seller\ProductController::class, 'index']);
            Route::get('products/{id}',                     [\App\Http\Controllers\Api\V1\Seller\ProductController::class, 'show']);
            Route::post('products',                         [\App\Http\Controllers\Api\V1\Seller\ProductController::class, 'store']);
            Route::put('products/{id}',                     [\App\Http\Controllers\Api\V1\Seller\ProductController::class, 'update']);
            Route::delete('products/{id}',                  [\App\Http\Controllers\Api\V1\Seller\ProductController::class, 'destroy']);
            Route::patch('products/{id}/status',            [\App\Http\Controllers\Api\V1\Seller\ProductStatusController::class, '__invoke']);
            Route::post('products/{id}/images',             [\App\Http\Controllers\Api\V1\Seller\ProductImageController::class, '__invoke']);
            Route::post('products/temp-images',             [\App\Http\Controllers\Api\V1\Seller\TempProductImageController::class, '__invoke']);
            Route::post('products/{id}/proofs',             [\App\Http\Controllers\Api\V1\Seller\ProductAuthenticityProofController::class, 'store']);
            Route::delete('products/{id}/proofs/{proofId}', [\App\Http\Controllers\Api\V1\Seller\ProductAuthenticityProofController::class, 'destroy']);

            // Sprint 3 — Assinatura, financeiro, métricas
            Route::get('subscription',                   [\App\Http\Controllers\Api\V1\Seller\SubscriptionController::class, 'show']);
            Route::post('subscription/upgrade',          [\App\Http\Controllers\Api\V1\Seller\SubscriptionController::class, 'upgrade']);
            Route::delete('subscription',                [\App\Http\Controllers\Api\V1\Seller\SubscriptionController::class, 'cancel']);
            Route::get('subscription/invoices',          [\App\Http\Controllers\Api\V1\Seller\SubscriptionController::class, 'invoices']);
            Route::get('balance',                        [\App\Http\Controllers\Api\V1\Seller\BalanceController::class, '__invoke']);
            Route::get('ledger',                         [\App\Http\Controllers\Api\V1\Seller\LedgerController::class, '__invoke']);
            Route::get('withdrawals',                    [\App\Http\Controllers\Api\V1\Seller\WithdrawalController::class, 'index']);
            Route::post('withdrawals',                   [\App\Http\Controllers\Api\V1\Seller\WithdrawalController::class, 'store']);
            Route::get('metrics',                        [\App\Http\Controllers\Api\V1\Seller\MetricsController::class, '__invoke']);

            // Perfil da loja (logo, banner, bio, store_name)
            Route::get('profile',                        [\App\Http\Controllers\Api\V1\Seller\ProfileController::class, 'show']);
            Route::patch('profile',                      [\App\Http\Controllers\Api\V1\Seller\ProfileController::class, 'update']);

            // Sprint 4 — Avaliações do vendedor
            Route::get('reviews',                        [\App\Http\Controllers\Api\V1\Seller\ReviewController::class, 'index']);

            // Sprint 2 — Pedidos do vendedor
            Route::get('orders',                         [\App\Http\Controllers\Api\V1\Seller\OrderController::class, 'index']);
            Route::put('sub-orders/{id}/ship',           [\App\Http\Controllers\Api\V1\Seller\OrderController::class, 'ship']);
        });

        // -------------------------------------------------------------------------
        // Sprint 5 — Admin (role:admin)
        // -------------------------------------------------------------------------
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::get('stats',    [\App\Http\Controllers\Api\V1\Admin\StatsController::class, '__invoke']);

            // Moderação de anúncios
            Route::get('products/pending',        [\App\Http\Controllers\Api\V1\Admin\ProductModerationController::class, 'pending']);
            Route::post('products/{id}/approve',  [\App\Http\Controllers\Api\V1\Admin\ProductModerationController::class, 'approve']);
            Route::post('products/{id}/reject',   [\App\Http\Controllers\Api\V1\Admin\ProductModerationController::class, 'reject']);

            // Planos
            Route::get('plans',         [\App\Http\Controllers\Api\V1\Admin\PlanController::class, 'index']);
            Route::patch('plans/{id}',  [\App\Http\Controllers\Api\V1\Admin\PlanController::class, 'update']);

            // Usuários
            Route::get('users',                    [\App\Http\Controllers\Api\V1\Admin\UserController::class, 'index']);
            Route::post('users/{id}/suspend',      [\App\Http\Controllers\Api\V1\Admin\UserController::class, 'suspend']);
            Route::post('users/{id}/activate',     [\App\Http\Controllers\Api\V1\Admin\UserController::class, 'activate']);

            // Disputas
            Route::get('disputes',               [\App\Http\Controllers\Api\V1\Admin\DisputeController::class, 'index']);
            Route::post('disputes/{id}/resolve', [\App\Http\Controllers\Api\V1\Admin\DisputeController::class, 'resolve']);

            // Saques
            Route::get('withdrawals',               [\App\Http\Controllers\Api\V1\Admin\WithdrawalController::class, 'index']);
            Route::post('withdrawals/{id}/process', [\App\Http\Controllers\Api\V1\Admin\WithdrawalController::class, 'process']);
            Route::post('withdrawals/{id}/fail',    [\App\Http\Controllers\Api\V1\Admin\WithdrawalController::class, 'fail']);

            // Vendedores
            Route::get('sellers',                          [\App\Http\Controllers\Api\V1\Admin\SellerController::class, 'index']);
            Route::post('sellers/{id}/verify-identity',    [\App\Http\Controllers\Api\V1\Admin\SellerController::class, 'verifyIdentity']);
        });
    });

});
