<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Participation;
use App\Models\Product;
use App\Models\Redemption;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

final class RedemptionService
{
    /**
     * Exchanges a participation's credits for one unit of a product.
     *
     * Both the participation and the product rows are locked, so two
     * concurrent requests can neither redeem twice nor oversell stock.
     */
    public function redeem(User $user, Product $product): Redemption
    {
        return DB::transaction(function () use ($user, $product) {
            /** @var Participation|null $participation */
            $participation = $user->participation()
                ->where('finished_interaction', true)
                ->where('trash_weight', '>=', config('botirecicla.min_weight_for_redemption'))
                ->lockForUpdate()
                ->first();

            if ($participation === null) {
                throw new BusinessRuleException(
                    'Nenhuma participação elegível encontrada para o id informado. Por favor, verifique.',
                    Response::HTTP_NOT_FOUND,
                );
            }

            if ($participation->redeemed_credit) {
                throw new BusinessRuleException('Usuário já resgatou um produto.');
            }

            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ((int) $participation->credit < $product->credit) {
                throw new BusinessRuleException('Créditos insuficientes para este produto.', Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if ($product->availableQuantity() < 1) {
                throw new BusinessRuleException('Produto indisponível.');
            }

            $redemption = Redemption::create([
                'fk_user_id' => $user->id,
                'fk_product_id' => $product->id,
                'fk_participation_id' => $participation->id,
                'qtd' => 1,
            ]);

            $participation->update(['redeemed_credit' => true]);

            Log::info('Product redeemed.', [
                'redemption_id' => $redemption->id,
                'participation_id' => $participation->id,
                'product_id' => $product->id,
            ]);

            return $redemption;
        });
    }
}
